<?php

namespace App\Http\Requests;

use App\Enums\UpdateStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentUpdateRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(UpdateStatus::class)],
            'body' => ['required', 'string', 'max:2000'],
        ];
    }
}
