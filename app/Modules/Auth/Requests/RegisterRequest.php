<?php

namespace App\Modules\Auth\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'email', 'unique:users,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'role'                  => ['sometimes', 'string', 'in:user,organizer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique'          => 'This email address is already registered.',
            'password.confirmed'    => 'The password confirmation does not match.',
            'password.min'          => 'The password must be at least 8 characters.',
            'role.in'               => 'Role must be one of: user, organizer.',
        ];
    }
}
