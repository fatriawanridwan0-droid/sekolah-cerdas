<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'min:3', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['nullable', 'email', 'max:190'],
            'role' => ['required', 'in:admin,teacher'],
            'password' => ['required', 'string', 'min:10', 'max:100'],
        ];
    }
}
