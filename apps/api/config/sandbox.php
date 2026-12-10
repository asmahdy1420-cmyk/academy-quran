<?php

/*
 * Self-serve sandboxes (App\Sandbox): anyone on the landing page gets an academy of their own, filled with the demo,
 * with accounts nobody else knows. It is deleted once nobody has signed in to it for ttl_hours.
 */
return [
    // Off: POST /api/v1/public/sandbox answers 404 (live sandboxes keep working until they expire).
    'enabled' => (bool) env('SANDBOX_ENABLED', true),
    // Hours since the last signed-in request before a sandbox is refused and deleted (sliding).
    'ttl_hours' => (int) env('SANDBOX_TTL_HOURS', 24),
    // New sandboxes a visitor's address may ask for in an hour.
    'rate_per_hour' => (int) env('SANDBOX_RATE_PER_HOUR', 3),
    // Fresh one-click links (POST /api/v1/public/sandbox/enter) an address may ask for in an hour.
    'enter_rate_per_hour' => (int) env('SANDBOX_ENTER_RATE_PER_HOUR', 120),
    // Sandboxes alive at once, beyond which new ones are refused until some expire.
    'max_live' => (int) env('SANDBOX_MAX_LIVE', 50),
    // Ready-made sandboxes kept waiting (seeding one takes seconds); 0 seeds each on request.
    'pool_size' => (int) env('SANDBOX_POOL_SIZE', 2),
    // A waiting sandbox older than this is replaced: its "today" (lessons, reviews) would have drifted.
    'pool_max_age_hours' => (int) env('SANDBOX_POOL_MAX_AGE_HOURS', 6),
    // Every sandbox's slug starts with this (its host is {slug}.{platform.domain}).
    'slug_prefix' => 'try-',
    // Its accounts: owner@{slug}.{email_domain}, and so on (never a real mailbox).
    'email_domain' => env('SANDBOX_EMAIL_DOMAIN', 'sandbox.test'),
    // Where an expired sandbox sends people for a new one.
    'landing_url' => env('SANDBOX_LANDING_URL', 'https://rattil.progma.tech'),
    // At most one "last access" write a sandbox per this many seconds.
    'touch_every' => 60,
    // How long the one-click sign-in link stays good (minutes, used once).
    'enter_minutes' => 15,
];
