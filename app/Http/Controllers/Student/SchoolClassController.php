<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Kelas yang diikuti siswa.
 */
class SchoolClassController extends Controller
{
    /** Banyaknya materi, tugas, dan kuis terbaru yang tampil di halaman kelas. */
    private const PREVIEW = 5;

    public function index(Request $request): View
    {
        return view('student.classes.index', [
            'classes' => $request->user()?->enrollments()->with('teacher')->orderBy('name')->get(),
        ]);
    }

    /** Materi, tugas, kuis, dan jadwal dalam satu halaman. */
    public function show(Request $request, SchoolClass $schoolClass, GamificationService $gamification): View
    {
        Gate::authorize('attend', $schoolClass);

        /** @var User $student */
        $student = $request->user();

        $assignments = $schoolClass->assignments()
            ->with(['submissions' => fn ($query) => $query->where('student_id', $student->id)])
            ->latest('deadline')
            ->take(self::PREVIEW)
            ->get();
        $quizzes = $schoolClass->quizzes()->withCount('questions')->has('questions')->latest()->take(self::PREVIEW)->get();

        return view('student.classes.show', [
            'schoolClass' => $schoolClass->load(['teacher', 'schedules'])->loadCount([
                'materials', 'assignments', 'quizzes' => fn ($query) => $query->has('questions'),
            ]),
            'materials' => $schoolClass->materials()->latest()->take(self::PREVIEW)->get(),
            'assignments' => $assignments,
            'pointsNow' => $assignments->mapWithKeys(fn (Assignment $assignment) => [
                $assignment->id => $gamification->pointsForAssignment($assignment, now()),
            ]),
            'quizzes' => $quizzes,
            'attempts' => $student->attempts()->whereIn('quiz_id', $quizzes->modelKeys())->get()->keyBy('quiz_id'),
        ]);
    }
}
