<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use App\Mail\HostingerMailTransport;
use App\Mail\RecipientGuard;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // System mail through the Hostinger Mail API (a mailbox-scoped token, no mailbox password on the server).
        Mail::extend('hostinger', fn (array $config) => new HostingerMailTransport(
            (string) ($config['token'] ?? ''),
            (string) ($config['mailbox'] ?? ''),
            (string) ($config['endpoint'] ?? 'https://api.mail.hostinger.com'),
        ));
        Event::listen(MessageSending::class, [RecipientGuard::class, 'handle']);

        // Times are immutable everywhere; the database and PHP both run in UTC.
        Date::use(CarbonImmutable::class);

        // Rattil's own API endpoints for the portal and the app (the modules mount theirs the same way).
        Route::prefix('api/v1')->middleware(['api', 'tenant', 'locale', 'timezone'])->group(base_path('routes/api.php'));

        // Catch lazy loading, silently discarded attributes and missing attributes in dev and tests.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Uploads through Livewire (the panels' file fields) may be as big as the server takes (50 MB, infra/deploy/php.ini);
        // each field still sets its own types and size (a lesson's video 50 MB, a PDF 20 MB). Set after Livewire merged its defaults.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:51200']]);

        // Behind a server's web server: trust the proxies it names, so links stay on https.
        $proxies = config('app.trusted_proxies');
        if (is_string($proxies) && $proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}
