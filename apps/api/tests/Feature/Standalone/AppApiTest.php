<?php

use App\Http\Api\LessonRows;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase;
use Modules\Identity\Models\User;
use Modules\People\Contracts\PeopleApi;
use Modules\Scheduling\Domain\Models\Session;
use Tests\Support\EnrolledStudent;

uses(EnrolledStudent::class);

/*
 * Rattil's own endpoints for the portal and the app: the academy's look, a teacher's week, a family's learners and
 * lessons (with the signed class page link once it opens).
 */

beforeEach(function () {
    $this->enrolStudentOnPlan();
    $this->guardian = User::query()->findOrFail(app(PeopleApi::class)->guardiansOf($this->student->id)[0]);
    $this->sessions = Session::query()->where('enrollment_id', $this->booked->enrollmentId)->orderBy('starts_at')->get(['id', 'starts_at'])->all();
    $this->clearTenant();
});

afterEach(fn () => CarbonImmutable::setTestNow());

function appApiAs(User $user): TestCase
{
    app('auth')->forgetGuards();
    test()->flushHeaders();
    $token = test()->withHeader('X-Academy', 'noor')->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'password', 'device_name' => 'phone'])->json('token');

    return test()->withHeader('X-Academy', 'noor')->withToken($token);
}

it('gives the apps the academy\'s look before sign-in', function () {
    $this->withHeader('X-Academy', 'noor')->getJson('/api/v1/branding')->assertOk()
        ->assertJsonStructure(['data', 'time_format', 'modules', 'app' => ['min_version']]);
});

it('lists a teacher\'s week with its count and minutes, and refuses anyone else', function () {
    appApiAs($this->teacher)->getJson('/api/v1/teacher/lessons?from=2026-10-05&days=7')->assertOk()
        ->assertJsonPath('from', '2026-10-05')->assertJsonPath('to', '2026-10-11')
        ->assertJsonPath('count', 2)->assertJsonPath('minutes', 60)
        ->assertJsonPath('data.0.id', $this->sessions[0]->id)
        ->assertJsonPath('data.0.with', $this->student->name)->assertJsonPath('data.0.join.open', false);
    appApiAs($this->guardian)->getJson('/api/v1/teacher/lessons')->assertForbidden();
});

it('lists a learner\'s lessons for them and their guardian, with the class page once it opens', function () {
    appApiAs($this->guardian)->getJson('/api/v1/family/learners')->assertOk()->assertJsonPath('data.0.id', $this->student->id);
    appApiAs($this->guardian)->getJson("/api/v1/family/lessons?learner_id={$this->student->id}")->assertOk()
        ->assertJsonPath('learner.name', $this->student->name)->assertJsonCount(16, 'data')
        ->assertJsonPath('data.0.with', $this->teacher->name)->assertJsonPath('data.0.join.url', null);
    appApiAs($this->guardian)->getJson("/api/v1/family/lessons?learner_id={$this->other->id}")->assertForbidden();

    CarbonImmutable::setTestNow(CarbonImmutable::parse($this->sessions[0]->starts_at)->subMinutes(LessonRows::OPENS_BEFORE - 1));
    $join = appApiAs($this->student)->getJson('/api/v1/family/lessons')->assertOk()->json('data.0.join');
    expect($join['open'])->toBeTrue()->and($join['url'])->toContain("/class/{$this->sessions[0]->id}");
    // The link itself lets the student in, with no sign-in on the web.
    app('auth')->forgetGuards();
    $this->flushHeaders();
    $this->withHeader('X-Academy', 'noor')->get(substr($join['url'], strpos($join['url'], '/class/')))->assertOk();
    appApiAs($this->student)->getJson('/api/v1/family/lessons?when=past')->assertOk()->assertJsonCount(0, 'data');
});

it('tells the apps where to listen for live updates', function () {
    appApiAs($this->student)->getJson('/api/v1/realtime')->assertOk()->assertJsonStructure(['data' => ['enabled', 'channel']]);
});
