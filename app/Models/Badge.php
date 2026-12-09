<?php

namespace App\Models;

use App\Models\Concerns\HasCodedId;
use App\Models\Contracts\CodedModel;
use Database\Factories\BadgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Master badge (tabel badges).
 */
#[Fillable(['name', 'description', 'icon_path', 'trigger_type', 'requirement_value'])]
class Badge extends Model implements CodedModel
{
    /** @use HasFactory<BadgeFactory> */
    use HasCodedId, HasFactory;

    public const TRIGGER_XP_THRESHOLD = 'xp_threshold';

    public const TRIGGER_ON_TIME_COUNT = 'on_time_count';

    public const TRIGGER_QUIZ_PASSED = 'quiz_passed';

    public const TRIGGER_PERFECT_QUIZ = 'perfect_quiz';

    public const TRIGGER_QUIZ_IMPROVED = 'quiz_improved';

    /** Lima jenis pemicu badge (D-14). */
    public const TRIGGERS = [
        self::TRIGGER_XP_THRESHOLD,
        self::TRIGGER_ON_TIME_COUNT,
        self::TRIGGER_QUIZ_PASSED,
        self::TRIGGER_PERFECT_QUIZ,
        self::TRIGGER_QUIZ_IMPROVED,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirement_value' => 'integer',
        ];
    }

    /** Awalan id (D-52). */
    public function codePrefix(): string
    {
        return '40';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badges')->withTimestamps();
    }
}
