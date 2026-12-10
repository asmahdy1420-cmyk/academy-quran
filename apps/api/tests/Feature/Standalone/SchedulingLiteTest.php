<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Scheduling\Actions\ApplyAttendanceDeadlines;
use Modules\Scheduling\Actions\CancelSession;
use Modules\Scheduling\Actions\EnrollStudent;
use Modules\Scheduling\Actions\FinalizeSession;
use Modules\Scheduling\Actions\RecordParticipantJoin;
use Modules\Scheduling\Domain\Models\Session;
use Tests\Support\EnrolledStudent;
use Tests\Support\GroupLessons;

/*
 * The lite scheduling the Quran module stands on: a course books its weekly
 * lessons (a clash is left out, not double-booked), a halaqa seats its
 * students, and the attendance sweep closes each lesson from who joined.
 */

uses(EnrolledStudent::class);

it('books a course of weekly lessons and leaves out a time the teacher already teaches', function () {
    $booked = $this->enrolStudentOnPlan();
    expect($booked->sessions)->toBe(16)
        ->and(DB::table('enrollments')->where('id', $booked->enrollmentId)->value('status'))->toBe('active');

    // A second student at the same times with the same teacher: every one clashes.
    $other = Modules\Identity\Models\User::factory()->withRole(Modules\Identity\Enums\Role::Student)->create();
    $first = CarbonImmutable::parse('2026-10-06 18:00', 'Africa/Cairo');
    $again = app(EnrollStudent::class)->handle($other->id, $this->quran, $this->teacher->id, [$first, $first->addDay()], 30, $this->admin->id);
    expect($again->sessions)->toBe(1)->and($again->skippedDates)->toHaveCount(1);
});

it('closes a lesson from who joined: held, student absent, or left for review', function () {
    $this->enrolStudentOnPlan();
    [$held, $absent, $nobody] = Session::query()->orderBy('starts_at')->take(3)->get()->all();

    CarbonImmutable::setTestNow($held->starts_at->addMinute());
    app(RecordParticipantJoin::class)->handle($held, $this->teacher->id);
    app(RecordParticipantJoin::class)->handle($held->refresh(), $this->student->id);
    CarbonImmutable::setTestNow($absent->starts_at->addMinute());
    app(RecordParticipantJoin::class)->handle($absent, $this->teacher->id);

    CarbonImmutable::setTestNow($nobody->ends_at->addMinutes(11));
    app(ApplyAttendanceDeadlines::class)->handle();

    expect($held->refresh()->status->value)->toBe('completed')
        ->and($absent->refresh()->status->value)->toBe('student_absent')
        ->and($nobody->refresh()->status->value)->toBe('needs_review');
    expect(DB::table('session_participants')->where('session_id', $held->id)->where('user_id', $this->student->id)->value('outcome'))->toBe('attended');

    // The office closes the one left for review; a closed lesson stays closed.
    app(FinalizeSession::class)->handle($nobody->id, 'teacher_absent', $this->admin->id);
    expect($nobody->refresh()->status->value)->toBe('teacher_absent');
    expect(fn () => app(FinalizeSession::class)->handle($nobody->id, 'completed', $this->admin->id))->toThrow(ValidationException::class);
});

it('cancels a lesson still to come and frees its time', function () {
    $this->enrolStudentOnPlan();
    $lesson = Session::query()->orderBy('starts_at')->first();
    app(CancelSession::class)->handle($lesson->id, 'Eid', $this->admin->id);
    expect($lesson->refresh()->status->value)->toBe('cancelled');

    $other = Modules\Identity\Models\User::factory()->withRole(Modules\Identity\Enums\Role::Student)->create();
    $again = app(EnrollStudent::class)->handle($other->id, $this->quran, $this->teacher->id, [$lesson->starts_at], 30, $this->admin->id);
    expect($again->sessions)->toBe(1);
});
