<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateBadgeRequest extends StoreBadgeRequest
{
    /**
     * Sama dengan StoreBadgeRequest, tetapi ikon boleh tidak diganti.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), ['icon' => $this->iconRules(false)]);
    }
}
