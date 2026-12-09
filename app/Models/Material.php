<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Materi kelas (tabel materials).
 */
#[Fillable(['class_id', 'title', 'description', 'file_path'])]
class Material extends Model implements CodedModel
{
    /** @use HasFactory<MaterialFactory> */
    use HasCodedId, HasFactory;

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '12';
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
