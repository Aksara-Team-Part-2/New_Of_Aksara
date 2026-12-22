<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar kuis di kelas yang diikuti siswa, beserta status pengerjaannya.
 */
class QuizController extends Controller
{
    public function index(Request $request, SchoolClass $schoolClass): View
    {
        Gate::authorize('attend', $schoolClass);

        /** @var User $student */
        $student = $request->user();

        $quizzes = $schoolClass->quizzes()->withCount('questions')->latest()->get();
        $attempts = $student->attempts()->whereIn('quiz_id', $quizzes->modelKeys())->get()->keyBy('quiz_id');

        return view('student.quizzes.index', compact('schoolClass', 'quizzes', 'attempts'));
    }
}
