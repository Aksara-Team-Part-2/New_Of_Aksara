<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:70'],
            'email' => ['required', 'string', 'email', 'max:80', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([User::ROLE_TEACHER, User::ROLE_STUDENT])],
            'password' => ['required', 'string', Password::default()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'role' => 'Peran',
            'password' => 'Kata sandi',
        ];
    }
}
