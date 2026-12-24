<?php

namespace App\Http\Requests;

use App\Models\Workspace;
use App\Services\InstanceSettings;
use App\Services\Timezones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkspaceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'status_domain' => Str::lower(trim((string) $this->input('status_domain'))) ?: null,
            'timezone' => Timezones::current($this->input('timezone')) ?? $this->input('timezone'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $workspaceId = $this->user()->workspace->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'slug' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,28}[a-z0-9]$/', Rule::unique(Workspace::class)->ignore($workspaceId)],
            'default_interval' => ['required', 'integer', Rule::in(array_keys(app(InstanceSettings::class)->intervals()))],
            'timezone' => ['required', 'timezone:all'],
            'status_page_enabled' => ['required', 'boolean'],
            'status_domain' => [
                'nullable', 'string', 'max:255', 'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/',
                Rule::notIn([parse_url(config('app.url'), PHP_URL_HOST), $this->getHost()]),
                Rule::unique(Workspace::class)->ignore($workspaceId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Status page address must be 3–30 characters: lowercase letters, numbers and hyphens.',
            'slug.unique' => 'That status page address is taken.',
            'status_domain.regex' => 'Enter a domain on its own, like status.example.com.',
            'status_domain.not_in' => 'Use a different domain from the one Uptimer itself runs on.',
            'status_domain.unique' => 'Another workspace already uses that domain.',
        ];
    }
}
