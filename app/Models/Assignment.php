<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Carbon\CarbonInterface;
use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tugas (tabel assignments).
 *
 * @property CarbonInterface $deadline
 */
#[Fillable(['class_id', 'title', 'description', 'deadline'])]
class Assignment extends Model implements CodedModel
{
    /** @use HasFactory<AssignmentFactory> */
    use HasCodedId, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '20';
    }

    /** Waktu sudah melewati deadline. Tepat di detik deadline belum lewat (D-07). */
    public function isPastDeadline(?CarbonInterface $at = null): bool
    {
        return ($at ?? now())->greaterThan($this->deadline);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
