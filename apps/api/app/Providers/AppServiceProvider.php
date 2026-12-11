<?php

namespace App\Providers;

use App\Http\Api\SandboxController;
use App\Http\Controllers\SandboxEnterController;
use App\Mail\HostingerMailTransport;
use App\Mail\RecipientGuard;
use App\Sandbox\Sandboxes;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Platform\Ai\DemoSpeechToText;
use Modules\SharedKernel\Ai\SpeechToText;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Sandboxes::class);

        // A sandbox never reaches a paid speech provider: its recitation checks hear the demo's words.
        $this->app->extend(SpeechToText::class, fn (SpeechToText $speech, $app) => $app->make(Sandboxes::class)->current() ? new DemoSpeechToText : $speech);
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

        // Self-serve sandboxes (App\Sandbox): made from the landing page with no academy yet; entered on the sandbox's own host.
        Route::prefix('api/v1/public')->middleware('api')->group(function () {
            Route::post('sandbox', [SandboxController::class, 'store'])->name('sandbox.create');
            Route::post('sandbox/enter', [SandboxController::class, 'enter'])->name('sandbox.enter-link');
            Route::post('sandbox/status', [SandboxController::class, 'status'])->name('sandbox.status');
        });
        Route::middleware(['web', 'tenant'])->group(function () {
            Route::get('sandbox/enter', [SandboxEnterController::class, 'enter'])->name('sandbox.enter');
            Route::post('sandbox/switch/{role}', [SandboxEnterController::class, 'switch'])->name('sandbox.switch');
        });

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
