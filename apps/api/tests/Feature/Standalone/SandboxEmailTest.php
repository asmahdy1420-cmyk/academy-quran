<?php

use App\Mail\RecipientGuard;
use App\Mail\SandboxAccessMail;
use App\Sandbox\Actions\ClaimSandbox;
use App\Sandbox\EmailClaims;
use App\Sandbox\Jobs\SendSandboxAccess;
use App\Sandbox\Turnstile;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Modules\Platform\Models\Academy;
use Modules\Platform\Models\SaasPlan;
use Modules\SharedKernel\Tenancy\TenantContext;
use Symfony\Component\Mime\Email;

/*
 * Sandboxes by email only (App\Sandbox\EmailClaims, Jobs\SendSandboxAccess, App\Mail\SandboxAccessMail): the answer
 * carries no secret, the email carries everything, each address gets one sandbox ever, the cap counts requests still
 * being prepared, a lost email gives the address back, and Turnstile is checked before anything else is spent.
 */

beforeEach(function () {
    SaasPlan::query()->create(['code' => 'pro', 'name_ar' => 'الاحتراف', 'name_en' => 'Pro', 'max_teachers' => 75, 'max_active_students' => 1000,
        'features' => ['quran', 'groups', 'curriculum']]);
    config(['sandbox.enabled' => true, 'sandbox.pool_size' => 0, 'sandbox.rate_per_hour' => 10, 'sandbox.max_live' => 50, 'sandbox.ttl_hours' => 24,
        'sandbox.email_dns' => false, 'sandbox.turnstile.secret' => null, 'sandbox.turnstile.hostnames' => '',
        'sandbox.landing_url' => 'https://rattil.example', 'queue.connections.sandbox' => ['driver' => 'sync']]);
    RateLimiter::clear('sandbox:create:'.sha1('127.0.0.1'));
});

afterEach(fn () => CarbonImmutable::setTestNow());

function askSandbox(array $body = []): TestResponse
{
    return test()->postJson('/api/v1/public/sandbox', $body + ['name' => 'Amina', 'email' => 'amina@example.com', 'lang' => 'en']);
}

function claimRows(): int
{
    return DB::connection('pgsql_platform')->table('sandbox_email_claims')->count();
}

/** @return list<SandboxAccessMail> */
function accessMails(): array
{
    $mails = [];
    Mail::assertSent(SandboxAccessMail::class, function (SandboxAccessMail $mail) use (&$mails) {
        $mails[] = $mail;

        return true;
    });

    return $mails;
}

it('answers only that the email was sent: no password, token or link', function () {
    Mail::fake();
    $response = askSandbox()->assertStatus(202)->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['data' => ['status' => 'sent', 'email' => 'a***@example.com', 'expected_minutes' => 2]]);

    $mail = accessMails()[0];
    $body = $response->getContent();
    expect($body)->not->toContain($mail->sandbox['token']);
    foreach ($mail->sandbox['accounts'] as $account) {
        expect($body)->not->toContain($account['password'])->and($body)->not->toContain($account['email']);
    }
});

it('emails every role with its account and working links, in the visitor\'s language', function () {
    Mail::fake();
    askSandbox(['name' => 'أمينة', 'email' => 'amina@example.com', 'lang' => 'ar', 'tz' => 'Europe/Istanbul'])->assertStatus(202);

    $mail = accessMails()[0];
    expect($mail->hasTo('amina@example.com'))->toBeTrue();
    $sandbox = $mail->sandbox;
    $html = $mail->render();
    $text = view('mail.sandbox-access-text', $mail->data())->render();
    $token = $sandbox['token'];

    expect($mail->envelope()->subject)->toBe('أكاديميتك التجريبية في رتّل جاهزة')
        ->and($html)->toContain('dir="rtl"')->and($html)->toContain('أمينة')->and($html)->toContain($sandbox['academy']['name'])
        ->and($html)->toContain('https://rattil.example/#try&amp;t='.$token)
        ->and($text)->toContain('https://rattil.example/#try&t='.$token)
        ->and($html)->toContain('rattil@progma.tech')->and($html)->toContain('https://rattil.example/#demo')
        ->and($html)->not->toContain('founder');
    foreach ($sandbox['accounts'] as $account) {
        expect($html)->toContain($account['email'])->and($html)->toContain($account['password'])
            ->and($html)->toContain('#try&amp;t='.$token.'&amp;role='.$account['role'])
            ->and($text)->toContain($account['password']);
    }

    // The links work: the landing page reads the token, then gets a one-click way in for each role.
    $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/public/sandbox/status', ['token' => $token])->assertOk()
        ->assertJsonPath('data.academy.name', $sandbox['academy']['name'])->assertJsonPath('data.expires_at', $sandbox['expires_at'])
        ->assertJsonPath('data.roles', ['owner', 'teacher', 'guardian', 'student'])->assertJsonMissingPath('data.token');
    $url = $this->postJson('/api/v1/public/sandbox/enter', ['token' => $token, 'role' => 'teacher'])->assertOk()->json('data.enter_url');
    $this->get($url)->assertRedirect("{$sandbox['urls']['base']}/teach");
    $this->postJson('/api/v1/public/sandbox/status', ['token' => 'nope'])->assertNotFound()->assertJsonPath('code', 'sandbox-unknown');

    // English, left to right.
    askSandbox(['email' => 'second@example.com', 'lang' => 'en'])->assertStatus(202);
    $en = accessMails()[1];
    expect($en->envelope()->subject)->toBe('Your Rattil demo academy is ready')->and($en->render())->toContain('dir="ltr"');
});

it('gives an address one sandbox ever: +tags, Gmail dots and googlemail too, and after the sandbox is deleted', function () {
    Mail::fake();
    askSandbox(['email' => 'Some.One@gmail.com'])->assertStatus(202);

    foreach (['someone@gmail.com', ' SOMEONE+trial@googlemail.com ', 's.o.m.e.o.n.e+x@gmail.com'] as $again) {
        askSandbox(['email' => $again])->assertStatus(409)->assertJsonPath('code', 'sandbox-email-used');
    }
    // Other domains keep their dots; +tags go everywhere.
    askSandbox(['email' => 'some.one@example.com'])->assertStatus(202);
    askSandbox(['email' => 'someone@example.com'])->assertStatus(202);
    askSandbox(['email' => 'some.one+2@example.com'])->assertStatus(409);
    expect(accessMails())->toHaveCount(3);

    // Kept as an HMAC only, never the address.
    $hashes = DB::connection('pgsql_platform')->table('sandbox_email_claims')->pluck('email_hash')->all();
    expect($hashes)->toContain(EmailClaims::hash('someone@gmail.com'))->and(implode(',', $hashes))->not->toContain('someone');

    // The sandboxes expire and are deleted; their addresses still had their trial.
    CarbonImmutable::setTestNow(CarbonImmutable::now()->addHours(25));
    $this->artisan('sandbox:prune')->assertSuccessful();
    expect(Academy::query()->where('is_sandbox', true)->count())->toBe(0);
    RateLimiter::clear('sandbox:create:'.sha1('127.0.0.1'));
    askSandbox(['email' => 'someone@gmail.com'])->assertStatus(409);
});

it('lets only one of two requests for the same address win, held by the database', function () {
    $claims = app(EmailClaims::class);
    $first = $claims->claim('race@example.com', 'en');
    expect($first)->toBeInt()->and($claims->claim('RACE+2@example.com', 'en'))->toBe('used');

    // Even past the code, straight into the table: the unique index refuses the second row.
    expect(fn () => DB::connection('pgsql_platform')->table('sandbox_email_claims')->insert([
        'email_hash' => EmailClaims::hash('race@example.com'), 'status' => 'pending', 'lang' => 'en', 'created_at' => now(), 'updated_at' => now(),
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('counts requests still being prepared against the cap, and a refusal for room keeps nothing', function () {
    Queue::fake();
    config(['sandbox.max_live' => 1]);
    askSandbox(['email' => 'first@example.com'])->assertStatus(202);
    Queue::assertPushed(SendSandboxAccess::class, 1);

    // The first is not made yet, but it holds the only place.
    askSandbox(['email' => 'second@example.com'])->assertStatus(503)->assertJsonPath('code', 'sandbox-full');
    expect(claimRows())->toBe(1);

    // With room again, the refused address is still free.
    config(['sandbox.max_live' => 2]);
    askSandbox(['email' => 'second@example.com'])->assertStatus(202);
    expect(claimRows())->toBe(2);
});

it('gives the address back and deletes the sandbox when the email finally fails', function () {
    Queue::fake();
    askSandbox(['email' => 'unlucky@example.com'])->assertStatus(202);
    /** @var SendSandboxAccess $job */
    $job = Queue::pushed(SendSandboxAccess::class)->first();
    expect($job->backoff())->toBe([10, 30, 90])->and($job->tries)->toBe(4)
        ->and($job)->toBeInstanceOf(ShouldBeEncrypted::class);

    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP is down'));
    expect(fn () => app()->call([$job, 'handle']))->toThrow(RuntimeException::class);
    $claim = app(EmailClaims::class)->find($job->claimId);
    expect($claim->status)->toBe('pending')->and($claim->sandbox_id)->not->toBeNull();

    // A retry reuses the same sandbox.
    expect(fn () => app()->call([$job, 'handle']))->toThrow(RuntimeException::class);
    expect(Academy::query()->where('is_sandbox', true)->count())->toBe(1);

    $job->failed(new RuntimeException('SMTP is down'));
    expect(claimRows())->toBe(0)->and(Academy::query()->where('is_sandbox', true)->count())->toBe(0);

    // The address may ask again.
    expect(app(EmailClaims::class)->claim('unlucky@example.com', 'en'))->toBeInt();
});

it('sends the access email once, and a second run of the same request does nothing', function () {
    Mail::fake();
    Queue::fake();
    askSandbox(['email' => 'once@example.com'])->assertStatus(202);
    $job = Queue::pushed(SendSandboxAccess::class)->first();
    app()->call([$job, 'handle']);
    app()->call([$job, 'handle']);

    expect(accessMails())->toHaveCount(1)->and(Academy::query()->where('is_sandbox', true)->count())->toBe(1)
        ->and(app(EmailClaims::class)->find($job->claimId)->status)->toBe('sent');
});

it('lets the access email out of a sandbox, to its one recipient only, and still holds every other sandbox mail', function () {
    config(['mail.allowed_domains' => 'progma.tech']);
    $sandbox = app(ClaimSandbox::class)->handle(['lang' => 'en']);
    $academy = Academy::query()->where('slug', $sandbox['academy']['slug'])->firstOrFail();
    $guard = app(RecipientGuard::class);
    $marked = fn (string $to, string $markFor, array $bcc = []) => new MessageSending(tap((new Email)->to($to)->bcc(...$bcc), fn (Email $e) => $e->getHeaders()
        ->addTextHeader(SandboxAccessMail::HEADER, SandboxAccessMail::platformMark($markFor))));

    app(TenantContext::class)->run($academy->toTenantRef(), function () use ($guard, $marked) {
        // The platform's own email, even outside MAIL_ALLOWED_DOMAINS and inside a sandbox; its mark does not leave.
        $event = $marked('visitor@example.com', 'visitor@example.com');
        expect($guard->handle($event))->toBeNull()->and($event->message->getHeaders()->has(SandboxAccessMail::HEADER))->toBeFalse();
        // A mark for someone else, an extra recipient, or no mark: held back.
        expect($guard->handle($marked('stranger@example.com', 'visitor@example.com')))->toBeFalse()
            ->and($guard->handle($marked('visitor@example.com', 'visitor@example.com', ['x@example.com'])))->toBeFalse()
            ->and($guard->handle(new MessageSending((new Email)->to('visitor@example.com'))))->toBeFalse();
    });

    // Sent for real through the mailer: delivered.
    config(['mail.default' => 'array']);
    app(TenantContext::class)->clear();
    Mail::to('visitor@example.com')->send(new SandboxAccessMail($sandbox, 'V', 'https://rattil.example'));
    $sent = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1)->and($sent->first()->getOriginalMessage()->getHeaders()->has(SandboxAccessMail::HEADER))->toBeFalse();
});

it('checks Turnstile first: a failure spends neither the address nor the hourly allowance', function () {
    Mail::fake();
    config(['sandbox.turnstile.secret' => 'test-secret', 'sandbox.rate_per_hour' => 1]);

    $answer = fn () => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]);
    Http::fake([Turnstile::VERIFY_URL => function () use (&$answer) {
        return $answer();
    }]);
    askSandbox(['cf_turnstile_response' => 'bad'])->assertStatus(422)->assertJsonPath('code', 'captcha-failed');
    askSandbox()->assertStatus(422)->assertJsonPath('code', 'captcha-failed');
    Http::assertSent(fn ($request) => $request['secret'] === 'test-secret' && $request['response'] === 'bad' && $request['remoteip'] === '127.0.0.1');
    Http::assertSentCount(1);
    expect(claimRows())->toBe(0)->and(RateLimiter::attempts('sandbox:create:'.sha1('127.0.0.1')))->toBe(0);

    // Cloudflare unreachable (tried twice): refused the same way.
    $answer = fn () => throw new ConnectionException('timed out');
    askSandbox(['cf_turnstile_response' => 'ok'])->assertStatus(422)->assertJsonPath('code', 'captcha-failed');
    expect(claimRows())->toBe(0);

    // Solved on another site: refused when the hosts are set.
    config(['sandbox.turnstile.hostnames' => 'rattil.example']);
    $answer = fn () => Http::response(['success' => true, 'hostname' => 'evil.example']);
    askSandbox(['cf_turnstile_response' => 'ok'])->assertStatus(422);

    $answer = fn () => Http::response(['success' => true, 'hostname' => 'rattil.example']);
    askSandbox(['cf_turnstile_response' => 'ok'])->assertStatus(202);
    expect(claimRows())->toBe(1);
});

it('asks for a deliverable email, in the visitor\'s language', function () {
    Mail::fake();
    askSandbox(['email' => '', 'lang' => 'ar'])->assertStatus(422)->assertJsonPath('code', 'sandbox-invalid')
        ->assertJsonPath('detail', 'اكتب بريدك لنرسل إليك الدخول.');
    askSandbox(['email' => 'not-an-email', 'lang' => 'en'])->assertStatus(422)->assertJsonPath('detail', "Check the email address: we can't deliver to it.");

    // A domain with no mail records (.invalid never resolves).
    config(['sandbox.email_dns' => true]);
    askSandbox(['email' => 'someone@nowhere.invalid', 'lang' => 'en'])->assertStatus(422)->assertJsonPath('code', 'sandbox-invalid');
    expect(claimRows())->toBe(0);
});

it('normalizes and masks addresses', function () {
    expect(EmailClaims::normalize(' John.Doe+news@GoogleMail.com '))->toBe('johndoe@gmail.com')
        ->and(EmailClaims::normalize('john.doe+x@outlook.com'))->toBe('john.doe@outlook.com')
        ->and(EmailClaims::mask('amina@gmail.com'))->toBe('a***@gmail.com')
        ->and(EmailClaims::hash('A.Min.A@gmail.com'))->toBe(EmailClaims::hash('amina+1@googlemail.com'));
});
