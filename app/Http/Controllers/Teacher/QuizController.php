<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreQuizRequest;
use App\Http\Requests\Teacher\UpdateQuizRequest;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Kelola kuis oleh guru pengampu (FR-27, FR-29, FR-36, FR-43).
 */
class QuizController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        $quizzes = $schoolClass->quizzes()->withCount(['questions', 'attempts'])->latest()->get();

        return view('teacher.quizzes.index', compact('schoolClass', 'quizzes'));
    }

    public function create(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.quizzes.create', compact('schoolClass'));
    }

    public function store(StoreQuizRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('teach', $schoolClass);

        $quiz = $schoolClass->quizzes()->create($request->validated());

        return redirect()->route('teacher.quizzes.show', $quiz)
            ->with('success', 'Kuis berhasil dibuat. Tambahkan soalnya.');
    }

    public function show(Quiz $quiz): View
    {
        Gate::authorize('teach', $quiz->schoolClass);

        $quiz->load('questions');

        return view('teacher.quizzes.show', [
            'quiz' => $quiz,
            'locked' => $quiz->hasAttempts(),
        ]);
    }

    public function edit(Quiz $quiz): View
    {
        Gate::authorize('teach', $quiz->schoolClass);

        return view('teacher.quizzes.edit', [
            'quiz' => $quiz,
            'locked' => $quiz->hasAttempts(),
        ]);
    }

    public function update(UpdateQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('teach', $quiz->schoolClass);

        $quiz->update($request->validated());

        return redirect()->route('teacher.quizzes.show', $quiz)->with('success', 'Kuis berhasil diperbarui.');
    }

    /**
     * Hapus kuis beserta XP-nya, lalu hitung ulang total XP siswa yang pernah mengerjakan (FR-43, D-12).
     */
    public function destroy(Quiz $quiz, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('teach', $quiz->schoolClass);

        $schoolClass = $quiz->schoolClass;
        $userIds = $quiz->attempts()->pluck('student_id');

        DB::transaction(function () use ($quiz, $userIds, $gamification) {
            $quiz->delete();
            $gamification->recalculateTotals($userIds);
        });

        return redirect()->route('teacher.classes.quizzes.index', $schoolClass)
            ->with('success', 'Kuis berhasil dihapus.');
    }

    /**
     * Hasil kuis seluruh siswa di kelas (FR-36). Pengerjaan yang waktunya habis diselesaikan dulu (FR-63).
     */
    public function results(Quiz $quiz): View
    {
        Gate::authorize('teach', $quiz->schoolClass);

        $quiz->finalizeExpiredAttempts();

        $students = $quiz->schoolClass->students()->orderBy('users.name')->get();
        $attempts = $quiz->attempts()->get()->keyBy('student_id');

        return view('teacher.quizzes.results', compact('quiz', 'students', 'attempts'));
    }
}
