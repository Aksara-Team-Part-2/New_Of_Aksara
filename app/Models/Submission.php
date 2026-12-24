<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Carbon\CarbonInterface;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Kiriman tugas siswa (tabel submissions).
 *
 * @property CarbonInterface $submitted_at
 */
#[Fillable(['assignment_id', 'student_id', 'file_path', 'grade', 'feedback', 'submitted_at'])]
class Submission extends Model implements CodedModel
{
    /** @use HasFactory<SubmissionFactory> */
    use HasCodedId, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '21';
    }

    /** Dikirim setelah deadline tugas. Tepat di detik deadline masih tepat waktu (D-07). */
    public function isLate(): bool
    {
        return $this->submitted_at->greaterThan($this->assignment->deadline);
    }

    /** Sudah diberi nilai guru, sehingga tidak bisa diganti atau dihapus siswa (D-30). */
    public function isGraded(): bool
    {
        return $this->grade !== null;
    }

    /**
     * @return BelongsTo<Assignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasOne<PointLog, $this>
     */
    public function pointLog(): HasOne
    {
        return $this->hasOne(PointLog::class);
    }
}
