<?php

use App\Mail\RecipientGuard;
use App\Mail\SandboxAccessMail;
use App\Sandbox\Actions\ClaimSandbox;
use App\Sandbox\Actions\SeedSandbox;
use App\Sandbox\Jobs\FillSandboxPool;
use App\Sandbox\SandboxSignIn;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Models\User;
use Modules\Platform\Models\Academy;
use Modules\Platform\Models\SaasPlan;
use Modules\SharedKernel\Tenancy\TenantContext;
use Symfony\Component\Mime\Email;

/*
 * Self-serve sandboxes (App\Sandbox): the landing page's "Try it yourself" emails the visitor an academy of their own,
 * filled with the demo, with four accounts of its own; ttl hours after it was handed out (fixed) it is refused, and the
 * hourly prune deletes it with every row and file. The email side (claims, Turnstile, the mail) is SandboxEmailTest.
 */

beforeEach(function () {
    SaasPlan::query()->create(['code' => 'pro', 'name_ar' => 'الاحتراف', 'name_en' => 'Pro', 'max_teachers' => 75, 'max_active_students' => 1000,
        'features' => ['quran', 'groups', 'curriculum']]);
    config(['sandbox.enabled' => true, 'sandbox.pool_size' => 0, 'sandbox.rate_per_hour' => 3, 'sandbox.max_live' => 50, 'sandbox.ttl_hours' => 24,
        'sandbox.email_dns' => false, 'sandbox.turnstile.secret' => null, 'sandbox.landing_url' => 'https://rattil.example',
        'queue.connections.sandbox' => ['driver' => 'sync']]);
    RateLimiter::clear('sandbox:create:'.sha1('127.0.0.1'));
});

afterEach(fn () => CarbonImmutable::setTestNow());

/** A sandbox handed out, as the endpoint answers it. */
function claimedSandbox(): array
{
    $sandbox = app(ClaimSandbox::class)->handle(['lang' => 'ar']);
    app(TenantContext::class)->clear();

    return $sandbox;
}

/** The sandbox the last SandboxAccessMail handed out (Mail::fake), as ClaimSandbox answered it. */
function sentSandbox(): array
{
    $sent = null;
    Mail::assertSent(SandboxAccessMail::class, function (SandboxAccessMail $mail) use (&$sent) {
        $sent = $mail->sandbox;

        return true;
    });
    app(TenantContext::class)->clear();

    return $sent;
}

function sandboxAcademy(array $sandbox): Academy
{
    return Academy::query()->where('slug', $sandbox['academy']['slug'])->firstOrFail();
}

function sandboxRows(string $academyId, string $table): int
{
    return app(TenantContext::class)->run(Academy::query()->findOrFail($academyId)->toTenantRef(), fn () => DB::table($table)->count());
}

function sandboxLogin(array $sandbox, string $role): string
{
    $account = collect($sandbox['accounts'])->firstWhere('role', $role);
    app('auth')->forgetGuards();

    return (string) test()->withHeader('X-Academy', $sandbox['academy']['slug'])
        ->postJson('/api/v1/auth/login', ['login' => $account['email'], 'password' => $account['password'], 'device_name' => 'test'])
        ->assertOk()->json('token');
}

it('creates a sandbox academy of the demo with four accounts of its own', function () {
    Mail::fake();
    $this->postJson('/api/v1/public/sandbox', ['name' => 'زائر', 'email' => 'visitor@example.com', 'lang' => 'en'])->assertStatus(202);
    $data = sentSandbox();
    $academy = sandboxAcademy($data);

    expect($data['academy']['slug'])->toStartWith('try-')
        ->and($academy->is_sandbox)->toBeTrue()
        ->and($academy->default_locale)->toBe('en')
        ->and($academy->sandbox_contact)->toEqual(['name' => 'زائر', 'email' => 'visitor@example.com', 'lang' => 'en'])
        ->and($academy->sandbox_claimed_at)->not->toBeNull()
        ->and($data['urls']['admin'])->toBe("http://{$data['academy']['slug']}.lms.test/admin")
        ->and(collect($data['accounts'])->pluck('role')->all())->toBe(['owner', 'teacher', 'guardian', 'student'])
        ->and(collect($data['accounts'])->pluck('password')->unique())->toHaveCount(4)
        ->and($data['accounts'][0]['email'])->toBe("owner@{$data['academy']['slug']}.sandbox.test")
        ->and(CarbonImmutable::parse($data['expires_at'])->diffInHours(CarbonImmutable::now(), true))->toBeGreaterThan(23.9);

    // The visitor's contact is kept encrypted.
    $raw = (string) DB::connection('pgsql_platform')->table('academies')->where('id', $academy->id)->value('sandbox_contact');
    expect($raw)->not->toContain('visitor@example.com');

    // The whole demo, in this academy only: its owner, four teachers, a guardian, six learners, their lessons.
    expect(sandboxRows($academy->id, 'users'))->toBe(12)
        ->and(sandboxRows($academy->id, 'sessions'))->toBeGreaterThan(20);
    app(TenantContext::class)->run($academy->toTenantRef(), function () use ($data) {
        foreach ($data['accounts'] as $account) {
            $user = User::query()->where('email', $account['email'])->sole();
            expect(Hash::check($account['password'], $user->password))->toBeTrue()->and($user->locale)->toBe('en');
        }
        expect(User::query()->where('email', 'like', '%@demo.test')->exists())->toBeFalse();
    });

    // Each account signs in where it belongs.
    expect(sandboxLogin($data, 'guardian'))->not->toBe('');
});

it('hands out a sandbox from the pool and fills the pool again', function () {
    Mail::fake();
    config(['sandbox.pool_size' => 1]);
    FillSandboxPool::dispatchSync();
    $waiting = Academy::query()->where('is_sandbox', true)->whereNull('sandbox_claimed_at')->sole();

    $this->postJson('/api/v1/public/sandbox', ['email' => 'pool@example.com', 'lang' => 'ar'])->assertStatus(202);
    $data = sentSandbox();

    expect($data['academy']['slug'])->toBe($waiting->slug)->and($data['source'])->toBe('pool')
        ->and(FillSandboxPool::waiting())->toBe(1);
});

it('refuses a filled hidden field, too many requests from one address, and more than the live cap', function () {
    Mail::fake();
    $this->postJson('/api/v1/public/sandbox', ['email' => 'a@example.com', 'website' => 'http://spam.example'])->assertStatus(422)->assertJsonPath('code', 'sandbox-refused');
    expect(Academy::query()->where('is_sandbox', true)->exists())->toBeFalse();

    config(['sandbox.rate_per_hour' => 2]);
    RateLimiter::hit('sandbox:create:'.sha1('127.0.0.1'), 3600);
    RateLimiter::hit('sandbox:create:'.sha1('127.0.0.1'), 3600);
    $this->postJson('/api/v1/public/sandbox', ['email' => 'a@example.com', 'lang' => 'en'])->assertStatus(429)->assertHeader('Retry-After')
        ->assertJsonPath('code', 'sandbox-rate-limited');
    RateLimiter::clear('sandbox:create:'.sha1('127.0.0.1'));

    config(['sandbox.max_live' => 0]);
    $this->postJson('/api/v1/public/sandbox', ['email' => 'a@example.com', 'lang' => 'en'])->assertStatus(503)->assertJsonPath('code', 'sandbox-full');
    expect(Academy::query()->where('is_sandbox', true)->exists())->toBeFalse();
    Mail::assertNothingSent();

    config(['sandbox.enabled' => false]);
    $this->postJson('/api/v1/public/sandbox', ['email' => 'a@example.com'])->assertNotFound();
});

it('lasts exactly ttl hours from being handed out: using it never extends it', function () {
    $sandbox = claimedSandbox();
    $academy = sandboxAcademy($sandbox);
    $token = sandboxLogin($sandbox, 'guardian');
    $claimed = $academy->sandbox_claimed_at;

    // Used an hour before the end: noted for stats, but the end does not move.
    CarbonImmutable::setTestNow($claimed->addHours(23));
    Cache::flush();
    $this->withHeader('X-Academy', $academy->slug)->withToken($token)->getJson('/api/v1/family/learners')->assertOk();
    $academy->refresh();
    expect($academy->sandbox_claimed_at->equalTo($claimed))->toBeTrue()
        ->and($academy->sandbox_last_access_at?->greaterThan($claimed->addHours(22)))->toBeTrue();
    $this->postJson('/api/v1/public/sandbox/status', ['token' => $sandbox['token']])->assertOk()
        ->assertJsonPath('data.expires_at', $claimed->addHours(24)->toIso8601ZuluString());

    // A minute past the 24 hours: refused, though it was used an hour ago.
    CarbonImmutable::setTestNow($claimed->addHours(24)->addMinute());
    app('auth')->forgetGuards();
    $this->withHeader('X-Academy', $academy->slug)->withToken($token)->getJson('/api/v1/family/learners')->assertStatus(410);
    $this->flushHeaders();
    $this->postJson('/api/v1/public/sandbox/status', ['token' => $sandbox['token']])->assertStatus(410);
});

it('signs the office in once through the one-click link', function () {
    $sandbox = claimedSandbox();

    $owner = app(TenantContext::class)->run(sandboxAcademy($sandbox)->toTenantRef(), fn () => (string) User::query()->where('email', $sandbox['accounts'][0]['email'])->value('id'));

    $this->get($sandbox['enter_url'])->assertRedirect("{$sandbox['urls']['base']}/admin");
    expect((string) auth('web')->id())->toBe($owner);

    app('auth')->forgetGuards();
    $this->flushSession();
    $this->get($sandbox['enter_url'])->assertRedirect("{$sandbox['urls']['base']}/admin/login");
    $this->get(str_replace('signature=', 'signature=x', $sandbox['enter_url']))->assertRedirect("{$sandbox['urls']['base']}/admin/login");
});

it('refuses an expired sandbox everywhere, with the way back to the landing page', function () {
    config(['sandbox.landing_url' => 'https://rattil.example']);
    $sandbox = claimedSandbox();
    $academy = sandboxAcademy($sandbox);
    Academy::query()->whereKey($academy->id)->update(['sandbox_claimed_at' => CarbonImmutable::now()->subHours(25)]);
    $guardian = collect($sandbox['accounts'])->firstWhere('role', 'guardian');

    $this->withHeader('X-Academy', $academy->slug)->postJson('/api/v1/auth/login', ['login' => $guardian['email'], 'password' => $guardian['password'], 'device_name' => 'x'])
        ->assertStatus(410)->assertJsonPath('code', 'sandbox-expired')->assertJsonPath('landing_url', 'https://rattil.example');
    $this->flushHeaders();
    $this->withHeader('Accept-Language', 'ar')->get("{$sandbox['urls']['base']}/admin/login")->assertStatus(410)
        ->assertSee('انتهت مدة هذه النسخة التجريبية')->assertSee('https://rattil.example');
    $this->withHeader('Accept-Language', 'en')->get("{$sandbox['urls']['base']}/my/login")->assertStatus(410)->assertSee('This trial has expired');
    $this->get($sandbox['enter_url'])->assertStatus(410);

    // Still alive an hour earlier.
    Academy::query()->whereKey($academy->id)->update(['sandbox_claimed_at' => CarbonImmutable::now()->subHours(23)]);
    $this->get("{$sandbox['urls']['base']}/admin/login")->assertOk()->assertSee('أكاديمية تجريبية');
});

it('deletes expired sandboxes with every row and file, and nothing else', function () {
    $real = $this->createAcademy(['slug' => 'noor']);
    $live = claimedSandbox();
    $old = claimedSandbox();
    $oldAcademy = sandboxAcademy($old);
    Storage::disk('local')->put("academies/{$oldAcademy->id}/homework/x.txt", 'x');
    Academy::query()->whereKey($oldAcademy->id)->update(['sandbox_claimed_at' => CarbonImmutable::now()->subHours(25)]);
    // A sandbox never claimed, waiting for longer than the pool keeps one.
    $stale = app(SeedSandbox::class)->handle();
    Academy::query()->whereKey($stale->id)->update(['created_at' => CarbonImmutable::now()->subHours(7)]);

    $this->artisan('sandbox:prune')->assertSuccessful();

    expect(Academy::query()->pluck('slug')->sort()->values()->all())->toBe(collect(['noor', $live['academy']['slug']])->sort()->values()->all())
        ->and(Storage::disk('local')->exists("academies/{$oldAcademy->id}"))->toBeFalse();
    $owner = DB::connection('pgsql_platform');
    foreach (['users', 'sessions', 'enrollments', 'audit_logs', 'saas_subscriptions'] as $table) {
        expect($owner->table($table)->whereIn('academy_id', [$oldAcademy->id, $stale->id])->count())->toBe(0);
    }
    expect($owner->table('users')->where('academy_id', sandboxAcademy($live)->id)->count())->toBe(12);
    // The audit log is append-only again once the prune is done.
    expect(fn () => DB::connection('pgsql_owner')->statement("select set_config('app.tenant_id', ?, false)", [$real->id])
        && DB::connection('pgsql_owner')->table('audit_logs')->delete())->not->toThrow(Exception::class);
    expect(DB::connection('pgsql_owner')->selectOne("select tgenabled from pg_trigger where tgname = 'audit_logs_append_only'")->tgenabled)->toBe('O');

    // Its host now says it is gone instead of falling to another academy.
    $this->get("{$old['urls']['base']}/admin/login")->assertStatus(410);
});

it('sends no mail from a sandbox, and still does from a real academy', function () {
    $sandbox = claimedSandbox();
    $message = fn () => new MessageSending((new Email)->to('someone@example.com'));

    app(TenantContext::class)->run(sandboxAcademy($sandbox)->toTenantRef(), fn () => expect(app(RecipientGuard::class)->handle($message()))->toBeFalse());
    app(TenantContext::class)->run($this->createAcademy(['slug' => 'noor']), fn () => expect(app(RecipientGuard::class)->handle($message()))->toBeNull());
});

/** The id of the sandbox's demo account for $role. */
function sandboxUserId(array $sandbox, string $role): string
{
    $email = collect($sandbox['accounts'])->firstWhere('role', $role)['email'];

    return app(TenantContext::class)->run(sandboxAcademy($sandbox)->toTenantRef(), fn () => (string) User::query()->where('email', $email)->value('id'));
}

it('gives each role its own one-click way in, and a fresh one for the access token', function () {
    $sandbox = claimedSandbox();
    expect($sandbox['token'])->toHaveLength(48)
        ->and(sandboxAcademy($sandbox)->sandbox_token_hash)->toBe(hash('sha256', $sandbox['token']));

    // The link in the answer: straight onto the role's own panel.
    $this->get(collect($sandbox['accounts'])->firstWhere('role', 'teacher')['enter_url'])->assertRedirect("{$sandbox['urls']['base']}/teach");
    expect((string) auth('web')->id())->toBe(sandboxUserId($sandbox, 'teacher'));

    // Later, from the landing page: a fresh link for the guardian ends the teacher's session and signs the guardian in.
    $url = $this->postJson('/api/v1/public/sandbox/enter', ['token' => $sandbox['token'], 'role' => 'guardian'])
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('data.enter_url');
    $this->get($url)->assertRedirect("{$sandbox['urls']['base']}/my")->assertCookie(SandboxSignIn::COOKIE);
    expect((string) auth('web')->id())->toBe(sandboxUserId($sandbox, 'guardian'));

    $this->postJson('/api/v1/public/sandbox/enter', ['token' => 'not-the-token', 'role' => 'owner'])->assertNotFound()->assertJsonPath('code', 'sandbox-unknown');
    $this->postJson('/api/v1/public/sandbox/enter', ['token' => $sandbox['token'], 'role' => 'root'])->assertUnprocessable();

    Academy::query()->whereKey(sandboxAcademy($sandbox)->id)->update(['sandbox_claimed_at' => CarbonImmutable::now()->subHours(25)]);
    $this->postJson('/api/v1/public/sandbox/enter', ['token' => $sandbox['token'], 'role' => 'owner'])->assertStatus(410)->assertJsonPath('code', 'sandbox-expired');
});

it('never signs in to another academy with a sandbox\'s link', function () {
    $mine = claimedSandbox();
    $theirs = claimedSandbox();
    $link = collect($mine['accounts'])->firstWhere('role', 'owner')['enter_url'];

    // The same signed path on the other sandbox's host: refused, nobody signed in.
    $this->get(str_replace($mine['urls']['base'], $theirs['urls']['base'], $link))->assertRedirect("{$theirs['urls']['base']}/admin/login");
    expect(auth('web')->check())->toBeFalse();
});

it('switches role in one click inside a sandbox, for whoever entered it, and nowhere else', function () {
    $sandbox = claimedSandbox();
    $base = $sandbox['urls']['base'];

    // A stranger on the sandbox's host may not.
    $this->post("{$base}/sandbox/switch/owner")->assertForbidden();

    $this->get(collect($sandbox['accounts'])->firstWhere('role', 'guardian')['enter_url'])->assertRedirect("{$base}/my");
    $this->get("{$base}/my")->assertOk()->assertSee(__('sandbox.switch'))->assertSee(route('sandbox.switch', ['role' => 'owner']), false);
    // The wrong-account page offers the way straight in.
    $this->get("{$base}/teach")->assertForbidden()->assertSee(__('sandbox.enter_as.teacher'));

    $this->post("{$base}/sandbox/switch/owner")->assertRedirect("{$base}/admin");
    expect((string) auth('web')->id())->toBe(sandboxUserId($sandbox, 'owner'));
    $this->post("{$base}/sandbox/switch/student")->assertRedirect("{$base}/my");
    expect((string) auth('web')->id())->toBe(sandboxUserId($sandbox, 'student'));
    $this->post("{$base}/sandbox/switch/root")->assertForbidden();

    // Signed out, the cookie from entering still lets the visitor straight in from the sign-in page.
    auth('web')->logout();
    $academyId = (string) sandboxAcademy($sandbox)->id;
    $this->flushSession();
    $this->withCookie(SandboxSignIn::COOKIE, $academyId)->get("{$base}/teach/login")->assertOk()->assertSee(__('sandbox.enter_as.teacher'));
    $this->withCookie(SandboxSignIn::COOKIE, $academyId)->post("{$base}/sandbox/switch/teacher")->assertRedirect("{$base}/teach");

    // Another sandbox's cookie, or a real academy: no switching.
    $other = claimedSandbox();
    auth('web')->logout();
    $this->flushSession();
    $this->withCookie(SandboxSignIn::COOKIE, $academyId)->post("{$other['urls']['base']}/sandbox/switch/owner")->assertForbidden();
    $this->createAcademy(['slug' => 'noor']);
    $this->withCookie(SandboxSignIn::COOKIE, $academyId)->post('http://noor.lms.test/sandbox/switch/owner')->assertForbidden();
});

it('fills the whole product: written reports, homework in each state, and the family home\'s cards', function () {
    $sandbox = claimedSandbox();
    $academy = sandboxAcademy($sandbox);
    $by = fn (string $table, string $column) => app(TenantContext::class)->run($academy->toTenantRef(),
        fn () => DB::table($table)->selectRaw("{$column}, count(*) as n")->groupBy($column)->pluck('n', $column)->all());

    // Reports written on every lesson held but each teacher's last; homework marked, handed in, and to do.
    $reports = $by('session_reports', 'status');
    expect($reports['submitted'] ?? 0)->toBeGreaterThan(20)->and($reports['due'] ?? 0)->toBeGreaterThan(0)
        ->and(array_keys($by('homework', 'status')))->toEqualCanonicalizing(['assigned', 'submitted', 'reviewed', 'missed']);

    // The guardian's home: the next lessons, homework to do and the last report; the reports and homework pages too.
    $base = $sandbox['urls']['base'];
    $this->get(collect($sandbox['accounts'])->firstWhere('role', 'guardian')['enter_url'])->assertRedirect("{$base}/my");
    $this->get("{$base}/my")->assertOk()->assertSee(__('family.next.title'))->assertSee(__('learning::family.home.last_report'))
        ->assertDontSee(__('family.next.none'))->assertDontSee(__('learning::family.home.no_report'))->assertDontSee(__('learning::family.home.homework_none'));
    $this->get("{$base}/my/reports")->assertOk()->assertDontSee(__('learning::family.reports.none'));
    $this->get("{$base}/my/homework")->assertOk()->assertSee('تسميع المقطع الجديد');
});

it('gives every role\'s pages real data: no empty section in a fresh sandbox', function () {
    $sandbox = claimedSandbox();
    $academy = sandboxAcademy($sandbox);
    $in = fn (callable $fn) => app(TenantContext::class)->run($academy->toTenantRef(), $fn);

    // The data behind the pages: a lesson today, absences with their notes, an exam booked, a learner behind his plan,
    // and marks in every hifz learner's notebook.
    expect($in(fn () => DB::table('sessions')->whereDate('starts_at', CarbonImmutable::now('Africa/Cairo')->toDateString())->count()))->toBeGreaterThan(0)
        ->and($in(fn () => DB::table('session_reports')->where('kind', 'absence')->count()))->toBeGreaterThan(0)
        ->and($in(fn () => DB::table('quran_exams')->where('status', 'booked')->count()))->toBeGreaterThan(0)
        ->and($in(fn () => DB::table('quran_exams')->where('status', 'passed')->count()))->toBeGreaterThan(0)
        ->and($in(fn () => DB::table('quran_certificates')->count()))->toBeGreaterThan(0);
    $learners = $in(fn () => DB::table('hifz_pages')->distinct()->pluck('student_id')->all());
    $marked = $in(fn () => DB::table('recitation_mistakes')->distinct()->pluck('student_id')->all());
    expect($learners)->not->toBeEmpty()->and(array_diff($learners, $marked))->toBe([]);

    $base = $sandbox['urls']['base'];
    $enter = function (string $role) use ($sandbox) {
        app('auth')->forgetGuards();
        $this->get(collect($sandbox['accounts'])->firstWhere('role', $role)['enter_url'])->assertRedirect();
    };

    // The office: its home is the academy's overview, with the Quran board under it, and nothing waits empty.
    $enter('owner');
    $this->get("{$base}/admin")->assertOk()->assertSee(__('academy.overview.title'))
        ->assertDontSee(__('quran::screens.home.behind.none'))->assertDontSee(__('academy.students.empty'));
    $this->get("{$base}/admin/quran/exams?tab=booked")->assertOk();

    // The teacher's day: today's lessons and the students' progress.
    $enter('teacher');
    $this->get("{$base}/teach")->assertOk()->assertSee(__('academy.teacher_home.title'))->assertDontSee(__('academy.my_lessons.empty'));

    // The family home, for the guardian and for the student: no greeting-only heading, only cards with data.
    foreach (['guardian', 'student'] as $role) {
        $enter($role);
        $this->get("{$base}/my")->assertOk()->assertSee(__('family.next.title'))->assertDontSee(__('family.next.none'))
            ->assertDontSee(__('learning::family.home.homework_none'));
    }
});

it('leaves a sandbox still in the pool to its seeding when sweeping lessons', function () {
    $pooled = app(SeedSandbox::class)->handle();
    app(TenantContext::class)->clear();
    $count = fn () => app(TenantContext::class)->run($pooled->toTenantRef(), fn () => DB::table('sessions')->where('status', 'scheduled')->count());
    $before = $count();

    CarbonImmutable::setTestNow(CarbonImmutable::now()->addWeeks(4));
    $this->artisan('lessons:sweep')->assertSuccessful();
    expect($count())->toBe($before);
});
