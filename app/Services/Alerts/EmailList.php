<?php

namespace App\Services\Alerts;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EmailList implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (preg_split('/[\s,;]+/', (string) $value, flags: PREG_SPLIT_NO_EMPTY) as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $fail("“{$email}” isn’t a valid email address.");
            }
        }
    }
}
