<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Carbon\CarbonInterface;
use Database\Factories\QuizAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pengerjaan kuis oleh siswa (tabel quiz_attempts).
 *
 * Tanggal berupa CarbonImmutable (AppServiceProvider memakai Date::use), jadi tipenya ditulis CarbonInterface.
 *
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $submitted_at
 */
#[Fillable(['quiz_id', 'student_id', 'score', 'started_at', 'submitted_at'])]
class QuizAttempt extends Model implements CodedModel
{
    /** @use HasFactory<QuizAttemptFactory> */
    use HasCodedId, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '32';
    }

    /** Waktu habis yang dilihat siswa: waktu mulai + durasi kuis (D-11). */
    public function endsAt(): CarbonInterface
    {
        return $this->started_at->copy()->addMinutes($this->quiz->duration_minutes);
    }

    /** Batas akhir menurut server: waktu habis + toleransi jaringan (D-29). */
    public function deadline(): CarbonInterface
    {
        return $this->endsAt()->addSeconds((int) config('aksara.quiz.submit_tolerance_seconds'));
    }

    public function isFinished(): bool
    {
        return $this->submitted_at !== null;
    }

    public function isWithinTime(CarbonInterface $at): bool
    {
        return $at->lessThanOrEqualTo($this->deadline());
    }

    /**
     * Hitung skor dari jawaban yang tersimpan, lalu tandai pengerjaan selesai.
     */
    public function finish(CarbonInterface $at): void
    {
        /** @var array<int, string> $answers */
        $answers = $this->answers()->pluck('choice', 'quiz_question_id')->all();

        $this->forceFill([
            'score' => $this->quiz->calculateScore($answers),
            'submitted_at' => $at,
        ])->save();
    }

    /**
     * Bila belum selesai dan waktunya sudah habis: skor dari jawaban tersimpan, tanpa XP (D-31).
     * Mengembalikan true bila pengerjaan baru saja diselesaikan.
     */
    public function finalizeIfExpired(): bool
    {
        if ($this->isFinished() || $this->isWithinTime(now())) {
            return false;
        }

        $this->finish($this->deadline());

        return true;
    }

    /** Skor mencapai batas tuntas kuis (D-02). */
    public function isPassed(): bool
    {
        return $this->score !== null && $this->score >= $this->quiz->passing_score;
    }

    /** Semua jawaban benar (D-01). */
    public function isPerfect(): bool
    {
        return $this->score === 100;
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasMany<QuizAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }

    /**
     * @return HasOne<PointLog, $this>
     */
    public function pointLog(): HasOne
    {
        return $this->hasOne(PointLog::class);
    }
}
