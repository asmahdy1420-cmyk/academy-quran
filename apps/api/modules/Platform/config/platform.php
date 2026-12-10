<?php

// The app's own settings (lite version of the platform's config/platform.php).
return [
    // Academies resolve by subdomain of this host ({slug}.<domain>).
    'domain' => env('PLATFORM_DOMAIN', 'quran.test'),
    // Local only: the academy for plain localhost (ignored unless APP_ENV=local).
    'dev_academy' => env('PLATFORM_DEV_ACADEMY'),
    // One academy on the app's own host, when academy subdomains have no DNS; any environment.
    'home_academy' => env('PLATFORM_HOME_ACADEMY'),

    'ai' => [
        // demo: hears what a recording's .txt beside it says (never in production); off: nothing listens.
        'driver' => env('AI_DRIVER', 'elevenlabs'),
        'daily_cap' => (int) env('AI_DAILY_CAP', 500),
        'speech' => [
            'key' => env('ELEVENLABS_API_KEY'),
            'base_url' => env('ELEVENLABS_API_BASE', 'https://api.elevenlabs.io'),
            'model' => env('ELEVENLABS_STT_MODEL', 'scribe_v2'),
            'zero_retention' => (bool) env('ELEVENLABS_ZERO_RETENTION', false),
            'timeout' => (int) env('ELEVENLABS_TIMEOUT', 25),
        ],
    ],

    // The mobile app: the oldest version still served (an older one asks to be updated) and its store pages.
    'app' => [
        'min_version' => env('APP_MIN_VERSION', '1.0.0'),
        'android_url' => env('APP_ANDROID_URL'),
        'ios_url' => env('APP_IOS_URL'),
    ],
    'reserved_slugs' => ['www', 'api', 'app', 'admin', 'console', 'static', 'cdn', 'mail', 'status', 'docs'],
];
