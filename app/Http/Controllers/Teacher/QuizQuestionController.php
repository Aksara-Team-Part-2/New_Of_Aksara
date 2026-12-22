<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreQuizQuestionRequest;
use App\Http\Requests\Teacher\UpdateQuizQuestionRequest;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Kelola soal pilihan ganda (FR-28). Soal dikunci setelah kuis dikerjakan (FR-29), lewat QuizPolicy@editQuestions.
 */
class QuizQuestionController extends Controller
{
    public function create(Quiz $quiz): View
    {
        Gate::authorize('editQuestions', $quiz);

        return view('teacher.questions.create', compact('quiz'));
    }

    public function store(StoreQuizQuestionRequest $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('editQuestions', $quiz);

        $quiz->questions()->create($request->validated());

        return redirect()->route('teacher.quizzes.show', $quiz)->with('success', 'Soal berhasil ditambahkan.');
    }

    public function edit(QuizQuestion $question): View
    {
        Gate::authorize('editQuestions', $question->quiz);

        return view('teacher.questions.edit', compact('question'));
    }

    public function update(UpdateQuizQuestionRequest $request, QuizQuestion $question): RedirectResponse
    {
        Gate::authorize('editQuestions', $question->quiz);

        $question->update($request->validated());

        return redirect()->route('teacher.quizzes.show', $question->quiz)->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(QuizQuestion $question): RedirectResponse
    {
        Gate::authorize('editQuestions', $question->quiz);

        $quiz = $question->quiz;
        $question->delete();

        return redirect()->route('teacher.quizzes.show', $quiz)->with('success', 'Soal berhasil dihapus.');
    }
}
