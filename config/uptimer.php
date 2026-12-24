<?php

return [

    'version' => '1.2.0',

    /*
    | Where the source code lives. Shown in the footer, the landing page and the
    | user agent that Uptimer sends with every check.
    */
    'repository' => env('UPTIMER_REPOSITORY', 'https://github.com/harshitpeer/uptimer'),

    /*
    | Look for a new version on GitHub once a day and tell admins about it.
    */
    'update_check' => (bool) env('UPTIMER_UPDATE_CHECK', true),

    /*
    | Set by the Docker image, where updates come from rebuilding it.
    */
    'docker' => (bool) env('UPTIMER_DOCKER', false),

    /*
    | Uptimer opens on the login page. Turn this on to show the project's
    | landing page at "/" instead.
    */
    'landing_page' => (bool) env('UPTIMER_LANDING_PAGE', false),

    /*
    | Set this when a proxy or load balancer in front of Uptimer handles HTTPS:
    | its IP addresses separated by commas, or "*" to trust whatever connects.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    | How checks are made. The user agent and timeouts apply to every monitor.
    */
    'checks' => [
        'timeout' => (int) env('UPTIMER_CHECK_TIMEOUT', 10),
        'connect_timeout' => (int) env('UPTIMER_CONNECT_TIMEOUT', 5),
        'concurrency' => (int) env('UPTIMER_CONCURRENCY', 20),
        'keep_raw_days' => 3,
    ],

    /*
    | When a check turns into an alert.
    */
    'rules' => [
        'failures_before_down' => 3,
        'slow_before_degraded' => 2,
        'retry_seconds' => 30,
        'resolve_after_minutes' => 10,
        'ssl_warning_days' => [30, 14, 7],
    ],

    /*
    | Starting values for the limits an admin can change on the Admin page.
    */
    'defaults' => [
        'registration_open' => false,
        'workspace_limit' => 3,
        'monitor_limit' => 20,
        'min_interval' => 30,
        'history_days' => 180,
        'allow_private_targets' => false,
    ],

    'intervals' => [
        30 => 'Every 30 seconds',
        60 => 'Every 60 seconds',
        300 => 'Every 5 minutes',
        900 => 'Every 15 minutes',
        3600 => 'Every hour',
    ],

    'groups' => ['Core API', 'Web & apps', 'Infrastructure'],

];
