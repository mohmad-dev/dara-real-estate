<?php

return [
    'verification_interval_days' => (int) env('BROKERAGE_VERIFICATION_INTERVAL_DAYS', 1),
    'verification_interval_hours' => (int) env('BROKERAGE_VERIFICATION_INTERVAL_HOURS', 24),
    'phone_hmac_key' => (string) env('PHONE_HMAC_KEY', ''),
    'phone_reveal_rate_limit_per_minute' => (int) env('PHONE_REVEAL_RATE_LIMIT', 10),
    'public_form_rate_limit_per_minute' => (int) env('PUBLIC_FORM_RATE_LIMIT', 5),
    'csp_enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
    'analytics_script_url' => env('ANALYTICS_SCRIPT_URL'),
    'whatsapp_number' => (string) env('BROKERAGE_WHATSAPP_NUMBER', '201000000000'),
];
