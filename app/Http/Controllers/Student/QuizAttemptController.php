<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveAnswerRequest;
use App\Http\Requests\Student\SubmitQuizAttemptRequest;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Alur pengerjaan kuis oleh siswa (KONVENSI bagian 5, "Alur pengerjaan kuis").
 */
class QuizAttemptController extends Controller
{
    /** Mulai kuis: catat waktu mulai (FR-30). Tolak kuis tanpa soal (FR-31) dan pengerjaan kedua (FR-32). */
    public function start(Request $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('attend', $quiz->schoolClass);

        /** @var User $student */
        $student = $request->user();

        $existing = $student->attempts()->where('quiz_id', $quiz->id)->first();

        if ($existing !== null) {
            $redirect = redirect()->route('student.attempts.show', $existing);

            return $existing->isFinished()
                ? $redirect->with('error', 'Kuis ini sudah kamu kerjakan. Setiap kuis hanya bisa dikerjakan satu kali.')
                : $redirect;
        }

        if (! $quiz->questions()->exists()) {
            return back()->with('error', 'Kuis ini belum punya soal, jadi belum bisa dimulai.');
        }

        $attempt = $student->attempts()->create([
            'quiz_id' => $quiz->id,
            'started_at' => now(),
        ]);

        return redirect()->route('student.attempts.show', $attempt);
    }

    /** Buka kuis: selesaikan dulu bila waktu habis (FR-63), lalu tampilkan soal + jawaban tersimpan (FR-62) atau hasil. */
    public function show(QuizAttempt $attempt): View
    {
        Gate::authorize('view', $attempt);

        $attempt->finalizeIfExpired();
        $attempt->load('quiz.questions');

        if ($attempt->isFinished()) {
            return view('student.attempts.result', compact('attempt'));
        }

        return view('student.attempts.show', [
            'attempt' => $attempt,
            'savedAnswers' => $attempt->answers()->pluck('choice', 'quiz_question_id'),
        ]);
    }

    /** Simpan satu jawaban setiap siswa memilih, lewat fetch (FR-62). Ditolak bila lewat waktu (FR-34) atau sudah selesai. */
    public function saveAnswer(SaveAnswerRequest $request, QuizAttempt $attempt): JsonResponse
    {
        Gate::authorize('answer', $attempt);

        QuizAnswer::updateOrCreate(
            ['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $request->integer('quiz_question_id')],
            ['choice' => $request->string('choice')->toString()],
        );

        return response()->json(['saved' => true]);
    }

    /**
     * Kirim kuis. Dalam batas waktu: simpan jawaban terakhir, hitung skor, dan catat XP dalam satu transaksi (FR-35, FR-42).
     * Lewat batas waktu: diselesaikan dari jawaban tersimpan, tanpa XP (FR-34, FR-63).
     */
    public function submit(SubmitQuizAttemptRequest $request, QuizAttempt $attempt, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('view', $attempt);

        if ($attempt->isFinished()) {
            return redirect()->route('student.attempts.show', $attempt);
        }

        if (! $attempt->isWithinTime(now())) {
            $attempt->finalizeIfExpired();

            return redirect()->route('student.attempts.show', $attempt)
                ->with('error', 'Waktu sudah habis. Skor dihitung dari jawaban yang sempat tersimpan.');
        }

        DB::transaction(function () use ($request, $attempt, $gamification) {
            $this->saveFinalAnswers($attempt, (array) $request->validated('answers', []));
            $attempt->finish(now());
            $gamification->awardForQuizAttempt($attempt);
        });

        return redirect()->route('student.attempts.show', $attempt)->with('success', 'Kuis berhasil dikirim.');
    }

    /**
     * Jawaban dari form ikut disimpan, tetapi hanya untuk soal milik kuis ini.
     *
     * @param  array<int|string, string>  $answers
     */
    private function saveFinalAnswers(QuizAttempt $attempt, array $answers): void
    {
        $questionIds = $attempt->quiz->questions()->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($answers as $questionId => $choice) {
            if (in_array((int) $questionId, $questionIds, true)) {
                QuizAnswer::updateOrCreate(
                    ['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => (int) $questionId],
                    ['choice' => $choice],
                );
            }
        }
    }
}
