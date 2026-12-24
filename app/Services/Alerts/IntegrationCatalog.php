<?php

namespace App\Services\Alerts;

use App\Services\Alerts\Channels\DatadogChannel;
use App\Services\Alerts\Channels\DiscordChannel;
use App\Services\Alerts\Channels\EmailChannel;
use App\Services\Alerts\Channels\GoogleChatChannel;
use App\Services\Alerts\Channels\OpsgenieChannel;
use App\Services\Alerts\Channels\PagerDutyChannel;
use App\Services\Alerts\Channels\SlackChannel;
use App\Services\Alerts\Channels\SmsChannel;
use App\Services\Alerts\Channels\TeamsChannel;
use App\Services\Alerts\Channels\TelegramChannel;
use App\Services\Alerts\Channels\WebhookChannel;
use Illuminate\Validation\Rule;

/**
 * Every service Uptimer can alert, and what each one needs to connect.
 */
class IntegrationCatalog
{
    /**
     * @return array<string, array{
     *     name: string, tile: string, bg: string, fg: string, category: string, description: string,
     *     help: string, channel: class-string<Channel>,
     *     fields: array<string, array{label: string, placeholder?: string, secret?: bool, options?: array<string, string>, rules: list<mixed>}>
     * }>
     */
    public static function all(): array
    {
        $webhook = fn (string $placeholder): array => [
            'webhook_url' => ['label' => 'Webhook URL', 'placeholder' => $placeholder, 'secret' => true, 'rules' => ['required', 'url:https', 'max:2048']],
        ];

        return [
            'slack' => [
                'name' => 'Slack', 'tile' => '#', 'bg' => '#4A154B', 'fg' => '#ffffff', 'category' => 'alerting',
                'description' => 'Send downtime alerts and recoveries to any channel, with a button that takes you straight to acknowledge.',
                'help' => 'In Slack, create an app, turn on Incoming Webhooks, and add one to the channel you want.',
                'channel' => SlackChannel::class,
                'fields' => $webhook('https://hooks.slack.com/services/…'),
            ],
            'teams' => [
                'name' => 'Microsoft Teams', 'tile' => 'T', 'bg' => '#5059C9', 'fg' => '#ffffff', 'category' => 'alerting',
                'description' => 'Post adaptive cards to Teams channels so alerts land where the conversation already is.',
                'help' => 'In Teams, open the channel’s Workflows and pick “Post to a channel when a webhook request is received”.',
                'channel' => TeamsChannel::class,
                'fields' => $webhook('https://….logic.azure.com/workflows/…'),
            ],
            'discord' => [
                'name' => 'Discord', 'tile' => 'D', 'bg' => '#5865F2', 'fg' => '#ffffff', 'category' => 'alerting',
                'description' => 'Drop incident alerts into a community or team channel, with role mentions for on-call.',
                'help' => 'In Discord, open the channel’s settings, then Integrations, then Webhooks.',
                'channel' => DiscordChannel::class,
                'fields' => [
                    ...$webhook('https://discord.com/api/webhooks/…'),
                    'role_id' => ['label' => 'Role to mention (optional)', 'placeholder' => 'Role ID', 'rules' => ['nullable', 'regex:/^\d{5,25}$/']],
                ],
            ],
            'email' => [
                'name' => 'Email', 'tile' => '@', 'bg' => '#0B1A13', 'fg' => '#C8F169', 'category' => 'alerting',
                'description' => 'Reliable fallback alerts, sent to individuals, groups or distribution lists.',
                'help' => 'Separate addresses with commas. Mail goes out through the server set up during installation.',
                'channel' => EmailChannel::class,
                'fields' => [
                    'recipients' => ['label' => 'Send alerts to', 'placeholder' => 'you@example.com, team@example.com', 'rules' => ['required', 'string', 'max:1000', new EmailList]],
                ],
            ],
            'sms' => [
                'name' => 'SMS', 'tile' => 'SMS', 'bg' => '#DCEFE0', 'fg' => '#0A6B1B', 'category' => 'alerting',
                'description' => 'Text the on-call engineer when something breaks. Uses your own Twilio account.',
                'help' => 'You can find these in the Twilio console. Texts are sent for outages and escalations only.',
                'channel' => SmsChannel::class,
                'fields' => [
                    'account_sid' => ['label' => 'Account SID', 'placeholder' => 'AC…', 'rules' => ['required', 'regex:/^AC[0-9a-zA-Z]{32}$/']],
                    'auth_token' => ['label' => 'Auth token', 'secret' => true, 'rules' => ['required', 'string', 'max:100']],
                    'from' => ['label' => 'From number', 'placeholder' => '+15551234567', 'rules' => ['required', 'string', 'max:30']],
                    'to' => ['label' => 'Send texts to', 'placeholder' => '+15557654321', 'rules' => ['required', 'regex:/^\+\d{7,15}([\s,;]+\+\d{7,15})*$/']],
                ],
            ],
            'googlechat' => [
                'name' => 'Google Chat', 'tile' => 'GC', 'bg' => '#1A73E8', 'fg' => '#ffffff', 'category' => 'alerting',
                'description' => 'Send alerts to Google Chat spaces as cards that link to the incident.',
                'help' => 'In the Google Chat space, open Apps & integrations, then add a webhook.',
                'channel' => GoogleChatChannel::class,
                'fields' => $webhook('https://chat.googleapis.com/v1/spaces/…'),
            ],
            'telegram' => [
                'name' => 'Telegram', 'tile' => 'TG', 'bg' => '#229ED9', 'fg' => '#ffffff', 'category' => 'alerting',
                'description' => 'Instant messages to a Telegram group, topic or straight to the on-call engineer.',
                'help' => 'Create a bot with @BotFather, then add it to the group you want to alert.',
                'channel' => TelegramChannel::class,
                'fields' => [
                    'bot_token' => ['label' => 'Bot token', 'placeholder' => '123456:ABC…', 'secret' => true, 'rules' => ['required', 'regex:/^\d+:[\w-]+$/', 'max:100']],
                    'chat_id' => ['label' => 'Chat ID', 'placeholder' => '-1001234567890', 'rules' => ['required', 'regex:/^(-?\d+|@\w+)$/']],
                    'topic_id' => ['label' => 'Topic ID (optional)', 'rules' => ['nullable', 'regex:/^\d+$/']],
                ],
            ],
            'pagerduty' => [
                'name' => 'PagerDuty', 'tile' => 'PD', 'bg' => '#0B7A33', 'fg' => '#ffffff', 'category' => 'oncall',
                'description' => 'Trigger PagerDuty incidents automatically and resolve them the moment Uptimer sees recovery.',
                'help' => 'Add an Events API v2 integration to a PagerDuty service and paste its integration key.',
                'channel' => PagerDutyChannel::class,
                'fields' => [
                    'routing_key' => ['label' => 'Integration key', 'secret' => true, 'rules' => ['required', 'string', 'size:32']],
                ],
            ],
            'opsgenie' => [
                'name' => 'Opsgenie', 'tile' => 'OG', 'bg' => '#2684FF', 'fg' => '#ffffff', 'category' => 'oncall',
                'description' => 'Create Opsgenie alerts with priority mapping, and close them on recovery.',
                'help' => 'Add an API integration in Opsgenie and paste its key.',
                'channel' => OpsgenieChannel::class,
                'fields' => [
                    'api_key' => ['label' => 'API key', 'secret' => true, 'rules' => ['required', 'string', 'max:100']],
                    'region' => ['label' => 'Region', 'options' => ['us' => 'United States', 'eu' => 'Europe'], 'rules' => ['required', Rule::in(['us', 'eu'])]],
                ],
            ],
            'webhook' => [
                'name' => 'Webhook', 'tile' => '{ }', 'bg' => '#132A1F', 'fg' => '#C8F169', 'category' => 'automation',
                'description' => 'POST every alert to your own endpoint. Signed payloads and retries with backoff.',
                'help' => 'With a secret set, each request carries an X-Uptimer-Signature header: an HMAC SHA-256 of the body.',
                'channel' => WebhookChannel::class,
                'fields' => [
                    'webhook_url' => ['label' => 'Endpoint URL', 'placeholder' => 'https://example.com/hooks/uptimer', 'rules' => ['required', 'url:http,https', 'max:2048']],
                    'secret' => ['label' => 'Signing secret (optional)', 'secret' => true, 'rules' => ['nullable', 'string', 'max:200']],
                ],
            ],
            'zapier' => [
                'name' => 'Zapier', 'tile' => 'Z', 'bg' => '#FF4F00', 'fg' => '#ffffff', 'category' => 'automation',
                'description' => 'Connect thousands of apps without writing code: open tickets, update sheets, ping anyone.',
                'help' => 'Start a Zap with “Webhooks by Zapier” and the Catch Hook trigger.',
                'channel' => WebhookChannel::class,
                'fields' => $webhook('https://hooks.zapier.com/hooks/catch/…'),
            ],
            'datadog' => [
                'name' => 'Datadog', 'tile' => 'D', 'bg' => '#632CA6', 'fg' => '#ffffff', 'category' => 'automation',
                'description' => 'Stream uptime and response-time metrics to your Datadog dashboards and monitors.',
                'help' => 'Sends uptimer.up and uptimer.response_time after every check, and an event for every alert.',
                'channel' => DatadogChannel::class,
                'fields' => [
                    'api_key' => ['label' => 'API key', 'secret' => true, 'rules' => ['required', 'string', 'max:100']],
                    'site' => ['label' => 'Site', 'options' => self::DATADOG_SITES, 'rules' => ['required', Rule::in(array_keys(self::DATADOG_SITES))]],
                ],
            ],
        ];
    }

    private const DATADOG_SITES = [
        'datadoghq.com' => 'US1 (datadoghq.com)',
        'us3.datadoghq.com' => 'US3 (us3.datadoghq.com)',
        'us5.datadoghq.com' => 'US5 (us5.datadoghq.com)',
        'datadoghq.eu' => 'EU1 (datadoghq.eu)',
        'ap1.datadoghq.com' => 'AP1 (ap1.datadoghq.com)',
        'ap2.datadoghq.com' => 'AP2 (ap2.datadoghq.com)',
    ];

    /**
     * @return array<string, string> channel names keyed by type
     */
    public static function names(): array
    {
        return array_map(fn (array $integration): string => $integration['name'], self::all());
    }

    public static function channel(string $type): Channel
    {
        return app(self::all()[$type]['channel']);
    }
}
