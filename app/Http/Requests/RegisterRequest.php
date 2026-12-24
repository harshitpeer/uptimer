<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\InstanceSettings;
use App\Services\Timezones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(InstanceSettings $settings): bool
    {
        return $settings->registrationOpen();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            // The browser fills this in, so a name we don't know must not block sign-up.
            'timezone' => Timezones::current($this->input('timezone')),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
            'timezone' => ['nullable', 'timezone:all'],
        ];
    }
}
