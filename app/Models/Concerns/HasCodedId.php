<?php

namespace App\Models\Concerns;

use App\Models\Contracts\CodedModel;
use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Model;

/**
 * Mengisi id secara otomatis saat data baru dibuat (D-52).
 * Model yang memakai trait ini wajib `implements CodedModel`.
 */
trait HasCodedId
{
    public static function bootHasCodedId(): void
    {
        static::creating(function (Model&CodedModel $model): void {
            if (! $model->getKey()) {
                $model->setAttribute($model->getKeyName(), app(CodeGenerator::class)->next($model));
            }
        });
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    abstract public function codePrefix(): string;

    public function codeDigits(): int
    {
        return 6;
    }
}
