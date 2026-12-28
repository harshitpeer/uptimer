<?php

namespace App\Http\Requests;

use App\Models\Workspace;
use App\Services\InstanceSettings;
use App\Services\Monitoring\BlockedTargetException;
use App\Services\Monitoring\TargetGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creates and edits monitors, from the app and from the API. Edits may send
 * only the fields that change.
 */
class MonitorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $url = trim((string) $this->input('url'));

        if ($url !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $this->merge(['url' => 'https://'.$url]);
        }
    }

    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('post') ? 'required' : 'sometimes';
        $minimum = app(InstanceSettings::class)->minInterval();

        return [
            'name' => [$presence, 'string', 'min:2', 'max:60'],
            'url' => ['bail', $presence, 'string', 'max:2048', $this->isMonitorable()],
            'group' => ['sometimes', 'nullable', 'string', 'max:40'],
            'interval' => ['sometimes', 'integer', "min:{$minimum}", 'max:86400'],
            'threshold_ms' => ['sometimes', 'nullable', 'integer', 'between:100,10000'],
            'channels' => ['sometimes', 'array', 'list'],
            'channels.*' => ['string', 'distinct', Rule::in($this->workspace()->integrations()->pluck('type'))],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.*' => 'Give your monitor a name between 2 and 60 characters.',
            'url.required' => 'Enter a URL, like https://example.com/health.',
            'channels.*.in' => 'Connect that alert channel under Integrations first.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        $values = $this->safe()->except('group');

        if ($this->has('group')) {
            $values['group_name'] = $this->validated('group');
        }

        return $values;
    }

    /**
     * An existing monitor's own workspace, whichever one the user has open.
     */
    private function workspace(): Workspace
    {
        return $this->route('monitor')?->workspace ?? $this->user()->workspace;
    }

    private function isMonitorable(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $parts = parse_url((string) $value);
            $scheme = strtolower($parts['scheme'] ?? '');

            if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host']) || preg_match('/[\s<>"]/', $value)) {
                $fail('Enter a valid URL, like https://example.com/health.');

                return;
            }

            $guard = app(TargetGuard::class);

            if ($guard->isRestricted($this->workspace())) {
                try {
                    $guard->publicAddresses($parts['host']);
                } catch (BlockedTargetException $exception) {
                    // A name that doesn't resolve yet is a fair thing to monitor.
                    if ($exception->getMessage() !== 'DNS lookup failed') {
                        $fail($exception->getMessage().'.');
                    }
                }
            }
        };
    }
}
