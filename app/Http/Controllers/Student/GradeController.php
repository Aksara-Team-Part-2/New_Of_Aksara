<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Rapor nilai tugas dan kuis siswa (FR-25).
 */
class GradeController extends Controller
{
    public function report(Request $request): View
    {
        $studentId = $request->user()?->id;
        $classes = $request->user()?->enrollments()->with('quizzes')->orderBy('name')->get();

        $classes?->flatMap->quizzes->each(fn (Quiz $quiz) => $quiz->finalizeExpiredAttempts());

        $classes?->load([
            'assignments.submissions' => fn ($query) => $query->where('student_id', $studentId),
            'quizzes.attempts' => fn ($query) => $query->where('student_id', $studentId),
        ]);

        return view('student.grades.report', compact('classes'));
    }
}
