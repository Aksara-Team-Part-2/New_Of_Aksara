<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\QuizAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jawaban siswa per soal (tabel quiz_answers).
 */
#[Fillable(['quiz_attempt_id', 'quiz_question_id', 'choice'])]
class QuizAnswer extends Model implements CodedModel
{
    /** @use HasFactory<QuizAnswerFactory> */
    use HasCodedId, HasFactory;

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '33';
    }

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function quizAttempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class);
    }

    /**
     * @return BelongsTo<QuizQuestion, $this>
     */
    public function quizQuestion(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class);
    }
}
