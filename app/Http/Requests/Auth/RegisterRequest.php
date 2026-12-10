<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => strtolower(trim($this->input('email'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::min(12),
                function (
                    string $attribute,
                    mixed $value,
                    Closure $fail
                ): void {
                    if (strlen($value) > 72 ||
                        str_contains($value, "\0")) {
                        $fail('The password must not exceed 72 bytes or contain null bytes.');
                    }
                },
            ],

            'role' => ['missing'],

            'id' => ['missing'],

            'email_verified_at' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'password.confirmed' => 'Password confirmation does not match.',
            'role.missing' => 'User roles cannot be specified during registration.',
        ];
    }
}