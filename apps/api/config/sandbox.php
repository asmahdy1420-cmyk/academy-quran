<?php

/*
 * Self-serve sandboxes (App\Sandbox): anyone on the landing page asks with their email and gets, by email only, an
 * academy of their own filled with the demo, with accounts nobody else knows. Once per address, ever. It works for
 * exactly ttl_hours from the moment it was handed out, then it is refused and deleted.
 */
return [
    // Off: POST /api/v1/public/sandbox answers 404 (live sandboxes keep working until they expire).
    'enabled' => (bool) env('SANDBOX_ENABLED', true),
    // Hours after it was handed out before a sandbox is refused and deleted (fixed: using it does not extend it).
    'ttl_hours' => (int) env('SANDBOX_TTL_HOURS', 24),
    // New sandboxes a visitor's address may ask for in an hour.
    'rate_per_hour' => (int) env('SANDBOX_RATE_PER_HOUR', 3),
    // Fresh one-click links (POST /api/v1/public/sandbox/enter) an address may ask for in an hour.
    'enter_rate_per_hour' => (int) env('SANDBOX_ENTER_RATE_PER_HOUR', 120),
    // Sandboxes alive at once (requests still being prepared count), beyond which new ones are refused until some expire.
    'max_live' => (int) env('SANDBOX_MAX_LIVE', 300),
    // Ready-made sandboxes kept waiting; 0 seeds each on request. Seeding one takes ~15 s of a worker, handing out a
    // ready one ~1 s: measured, 100 requests in the same second were all emailed within 14 s from a pool of 100 with
    // 4 workers, but needed 3.5 min from a pool of 10 with 8 workers. A burst bigger than the pool waits for seeding.
    'pool_size' => (int) env('SANDBOX_POOL_SIZE', 100),
    // The queue the email jobs (App\Sandbox\Jobs\SendSandboxAccess) and the pool's seeding run on.
    'queue' => env('SANDBOX_QUEUE', 'sandbox'),
    // The visitor's address must have a domain that takes mail (MX or A records). Off only for offline tests.
    'email_dns' => (bool) env('SANDBOX_EMAIL_DNS', true),
    // A request still being prepared after this many minutes is given up (its email may be used again).
    'pending_minutes' => 30,
    // Where people write for a live demo (shown in the email).
    'contact_email' => env('SANDBOX_CONTACT_EMAIL', 'rattil@progma.tech'),
    // Cloudflare Turnstile on the request (App\Sandbox\Turnstile). No secret: not checked (local development).
    'turnstile' => [
        'secret' => env('TURNSTILE_SECRET_KEY'),
        // The widget's hosts allowed (comma-separated, e.g. rattil.progma.tech); empty: any.
        'hostnames' => env('TURNSTILE_HOSTNAMES', ''),
        'timeout' => 5,
    ],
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
