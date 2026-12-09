<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\ClassScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jadwal pertemuan kelas (tabel class_schedules).
 */
#[Fillable(['class_id', 'day', 'start_time', 'end_time', 'meeting_link'])]
class ClassSchedule extends Model implements CodedModel
{
    /** @use HasFactory<ClassScheduleFactory> */
    use HasCodedId, HasFactory;

    /** Nilai kolom day (bagian 4). Tampilan: Senin s.d. Sabtu. */
    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '11';
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
