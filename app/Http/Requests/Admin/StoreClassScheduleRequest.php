<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\ClassSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassScheduleRequest extends FormRequest
{
    use IndonesianMessages;

    /** Izin diperiksa lewat middleware peran dan Gate::authorize() di controller. */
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
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'day' => ['required', Rule::in(ClassSchedule::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'meeting_link' => ['nullable', 'string', 'url:http,https', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'class_id' => 'Kelas',
            'day' => 'Hari',
            'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai',
            'meeting_link' => 'Tautan pertemuan',
        ];
    }
}
