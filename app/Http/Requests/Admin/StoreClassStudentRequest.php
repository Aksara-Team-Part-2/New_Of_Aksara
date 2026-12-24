<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassStudentRequest extends FormRequest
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
        /** @var SchoolClass $schoolClass */
        $schoolClass = $this->route('schoolClass');

        return [
            'student_ids' => ['required', 'array'],
            'student_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists('users', 'id')->where('role', User::ROLE_STUDENT),
                Rule::unique('class_student', 'student_id')->where('class_id', $schoolClass->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'student_ids' => 'Siswa',
            'student_ids.*' => 'Siswa',
        ];
    }
}
