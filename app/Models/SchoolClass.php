<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas (tabel classes). Bukan "Class" karena kata itu tercadang di PHP.
 */
#[Fillable(['name', 'teacher_id', 'leaderboard_enabled'])]
class SchoolClass extends Model implements CodedModel
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasCodedId, HasFactory;

    protected $table = 'classes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leaderboard_enabled' => 'boolean',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '10';
    }

    /** Guru pengampu kelas ini (dipakai SchoolClassPolicy). */
    public function isTaughtBy(User $user): bool
    {
        return $this->teacher()->is($user);
    }

    /** Siswa terdaftar di kelas ini (dipakai SchoolClassPolicy). */
    public function hasStudent(User $user): bool
    {
        return $this->students()->whereKey($user->id)->exists();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_student', 'class_id', 'student_id')->withTimestamps();
    }

    /**
     * @return HasMany<ClassSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class, 'class_id');
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'class_id');
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'class_id');
    }

    /**
     * @return HasMany<Quiz, $this>
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'class_id');
    }

    /**
     * @return HasMany<PointLog, $this>
     */
    public function pointLogs(): HasMany
    {
        return $this->hasMany(PointLog::class, 'class_id');
    }
}
