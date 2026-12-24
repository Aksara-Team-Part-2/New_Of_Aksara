<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\MonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Dashboard guru: kiriman yang belum dinilai, tugas berjalan, siswa yang perlu perhatian, dan kelasnya.
 */
class DashboardController extends Controller
{
    public function index(Request $request, MonitoringService $monitoring): View
    {
        /** @var User $teacher */
        $teacher = $request->user();
        $classes = $teacher->teaches()->withCount(['students', 'quizzes'])->orderBy('name')->get();

        $ungraded = fn (): Builder => Submission::query()
            ->whereNull('grade')
            ->whereHas('assignment', fn (Builder $query) => $query->whereIn('class_id', $classes->modelKeys()));

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'classes' => $classes,
            'ungradedCount' => $ungraded()->count(),
            'ungraded' => $ungraded()->with(['student', 'assignment.schoolClass'])->oldest('submitted_at')->take(5)->get(),
            'gradable' => Assignment::query()
                ->with('schoolClass')
                ->withCount(['submissions', 'submissions as ungraded_count' => fn (Builder $query) => $query->whereNull('grade')])
                ->whereIn('class_id', $classes->modelKeys())
                ->has('submissions')
                ->latest('deadline')
                ->take(50)
                ->get(),
            'assignments' => Assignment::query()
                ->with(['schoolClass' => fn ($query) => $query->withCount('students')])
                ->withCount('submissions')
                ->whereIn('class_id', $classes->modelKeys())
                ->where('deadline', '>=', now())
                ->orderBy('deadline')
                ->take(5)
                ->get(),
            'attention' => $classes
                ->map(fn (SchoolClass $class) => ['class' => $class, 'students' => $monitoring->studentsNeedingAttention($class)])
                ->filter(fn (array $row) => $row['students']->isNotEmpty()),
        ]);
    }
}
