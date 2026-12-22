<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\Badge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBadgeRequest extends FormRequest
{
    use IndonesianMessages;

    /** Pemicu yang wajib punya nilai syarat (FR-38). */
    public const TRIGGERS_WITH_VALUE = [Badge::TRIGGER_XP_THRESHOLD, Badge::TRIGGER_ON_TIME_COUNT];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:150'],
            'trigger_type' => ['required', Rule::in(Badge::TRIGGERS)],
            'requirement_value' => ['nullable', 'integer', 'between:1,65535',
                Rule::requiredIf(in_array($this->input('trigger_type'), self::TRIGGERS_WITH_VALUE, true))],
            'icon' => $this->iconRules(true),
        ];
    }

    /**
     * Ikon png/jpg/webp, maks. 512 KB, dari config (D-48). SVG ditolak.
     *
     * @return array<int, string>
     */
    protected function iconRules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'image',
            'mimes:'.implode(',', (array) config('aksara.uploads.badge_icon.mimes')),
            'max:'.config('aksara.uploads.badge_icon.max_kb')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama badge',
            'description' => 'Deskripsi',
            'trigger_type' => 'Jenis pemicu',
            'requirement_value' => 'Nilai syarat',
            'icon' => 'Ikon',
        ];
    }
}
