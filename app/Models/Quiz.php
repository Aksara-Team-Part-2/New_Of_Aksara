<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kuis (tabel quizzes).
 */
#[Fillable(['class_id', 'title', 'duration_minutes', 'passing_score'])]
class Quiz extends Model implements CodedModel
{
    /** @use HasFactory<QuizFactory> */
    use HasCodedId, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'passing_score' => 'integer',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '30';
    }

    /** Sudah ada pengerjaan, sehingga soal dan durasi dikunci (D-12). */
    public function hasAttempts(): bool
    {
        return $this->attempts()->exists();
    }

    /**
     * Skor = pembulatan(benar / jumlah seluruh soal x 100). Soal tanpa jawaban dihitung salah (D-10, D-31).
     *
     * @param  array<int, string>  $answers  id soal => pilihan siswa (A-D)
     */
    public function calculateScore(array $answers): int
    {
        $questions = $this->questions()->get(['id', 'answer']);

        if ($questions->isEmpty()) {
            return 0;
        }

        $correct = $questions
            ->filter(fn (QuizQuestion $question) => ($answers[$question->id] ?? null) === $question->answer)
            ->count();

        return (int) round($correct / $questions->count() * 100);
    }

    /** Selesaikan semua pengerjaan kuis ini yang waktunya sudah habis (D-31). */
    public function finalizeExpiredAttempts(): void
    {
        $this->attempts()
            ->whereNull('submitted_at')
            ->get()
            ->each(fn (QuizAttempt $attempt) => $attempt->finalizeIfExpired());
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return HasMany<QuizQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
