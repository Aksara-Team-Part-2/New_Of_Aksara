<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Badge;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Dashboard siswa: XP, tugas yang belum dikumpulkan, kuis yang belum dikerjakan, dan kelasnya.
 */
class DashboardController extends Controller
{
    public function index(Request $request, GamificationService $gamification): View
    {
        /** @var User $student */
        $student = $request->user();

        // Kuis yang waktunya sudah habis diselesaikan dulu supaya tidak tampil sebagai "bisa dikerjakan" (D-31).
        $student->attempts()->whereNull('submitted_at')->get()->each(fn (QuizAttempt $attempt) => $attempt->finalizeIfExpired());

        $classes = $student->enrollments()->with('teacher')->orderBy('name')->get();

        $pending = fn (): Builder => Assignment::query()
            ->whereIn('class_id', $classes->modelKeys())
            ->whereDoesntHave('submissions', fn (Builder $query) => $query->where('student_id', $student->id));

        $assignments = $pending()->with('schoolClass')->where('deadline', '>=', now())->orderBy('deadline')->take(5)->get();

        $totalPoints = (int) $student->total_points;

        return view('student.dashboard', [
            'totalPoints' => $totalPoints,
            'student' => $student,
            'classes' => $classes,
            'assignments' => $assignments,
            'pointsNow' => $assignments->mapWithKeys(fn (Assignment $assignment) => [
                $assignment->id => $gamification->pointsForAssignment($assignment, now()),
            ]),
            'overdueCount' => $pending()->where('deadline', '<', now())->count(),
            'quizzes' => Quiz::query()
                ->with('schoolClass')
                ->withCount('questions')
                ->whereIn('class_id', $classes->modelKeys())
                ->has('questions')
                ->whereDoesntHave('attempts', fn (Builder $query) => $query->where('student_id', $student->id)->whereNotNull('submitted_at'))
                ->latest()
                ->take(5)
                ->get(),
            'latestBadges' => $student->badges()->orderByPivot('created_at', 'desc')->take(4)->get(),
            'nextBadge' => Badge::query()
                ->where('trigger_type', Badge::TRIGGER_XP_THRESHOLD)
                ->where('requirement_value', '>', $totalPoints)
                ->orderBy('requirement_value')
                ->first(),
        ]);
    }
}
