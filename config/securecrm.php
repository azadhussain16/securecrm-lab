<?php

/*
|--------------------------------------------------------------------------
| SecureCRM Lab configuration
|--------------------------------------------------------------------------
|
| LAB_MODE controls whether the intentionally vulnerable Security Lab
| routes and behaviours are active.
|
|   safe       (default) – secure baseline only. No lab routes are
|                          registered and no insecure behaviour is enabled.
|   vulnerable           – explicit opt-in. Lab routes are registered and the
|                          individual weaknesses below may be toggled.
|
| Vulnerable mode refuses to start when APP_ENV=production, or when the
| request does not come from a loopback / private network address (see
| App\Lab\LabGuard).
|
*/

return [

    'lab_mode' => env('LAB_MODE', 'safe'),

    // Allow vulnerable mode to accept requests from these networks (CIDR).
    'lab_allowed_networks' => array_filter(explode(',', env(
        'LAB_ALLOWED_NETWORKS',
        '127.0.0.0/8,::1/128,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'
    ))),

    'demo_password' => env('DEMO_PASSWORD', 'Demo@12345'),

    // Show demo credentials on the login page.
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', true),

    // Mail and outbound integrations are mocked; nothing leaves the lab.
    'external_integrations' => false,

    // Base URL of the built-in, local-only mock "partner" service used by
    // the SSRF assessment point. Only hosts on this allow-list are fetched.
    'mock_service_hosts' => ['127.0.0.1', 'localhost', 'mock-service'],

    /*
    | Individual lab weakness toggles. These only take effect when
    | lab_mode = vulnerable. Setting one to false restores secure behaviour
    | for that specific case so a fix can be retested in isolation.
    */
    'vulns' => [
        'auth_weak_password_policy' => env('LAB_VULN_WEAK_PASSWORDS', true),
        'auth_user_enumeration' => env('LAB_VULN_USER_ENUM', true),
        'auth_no_rate_limit' => env('LAB_VULN_NO_LOGIN_THROTTLE', true),
        'auth_insecure_reset' => env('LAB_VULN_INSECURE_RESET', true),
        'auth_session_fixation' => env('LAB_VULN_SESSION_FIXATION', true),
        'auth_weak_logout' => env('LAB_VULN_WEAK_LOGOUT', true),
        'session_insecure_cookies' => env('LAB_VULN_INSECURE_COOKIES', true),
        'headers_missing' => env('LAB_VULN_MISSING_HEADERS', true),
        'cors_permissive' => env('LAB_VULN_PERMISSIVE_CORS', true),
        'verbose_errors' => env('LAB_VULN_VERBOSE_ERRORS', true),
        'open_redirect' => env('LAB_VULN_OPEN_REDIRECT', true),
    ],
];
