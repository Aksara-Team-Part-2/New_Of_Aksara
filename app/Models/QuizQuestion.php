<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\QuizQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Soal kuis pilihan ganda (tabel quiz_questions).
 */
#[Fillable(['quiz_id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer'])]
class QuizQuestion extends Model implements CodedModel
{
    /** @use HasFactory<QuizQuestionFactory> */
    use HasCodedId, HasFactory;

    /** Nilai pilihan jawaban (bagian 4). */
    public const CHOICES = ['A', 'B', 'C', 'D'];

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '31';
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return HasMany<QuizAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
