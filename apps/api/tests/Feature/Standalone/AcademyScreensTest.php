<?php

use App\Actions\AddPerson;
use App\Filament\Academy\Pages\Groups;
use App\Filament\Academy\Pages\Lessons;
use App\Filament\Academy\Pages\Students;
use App\Filament\Academy\Pages\Teachers;
use App\Filament\Teacher\Pages\MyLessons;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Classroom\Models\MeetingLink;
use Modules\Scheduling\Domain\Models\Session;
use Tests\Support\EnrolledStudent;

uses(EnrolledStudent::class);

beforeEach(function () {
    $this->enrolStudentOnPlan();
    app()->setLocale('en');
});

it('adds a student with their guardian, and refuses an email already taken', function () {
    $student = app(AddPerson::class)->handle(['name' => 'Omar', 'email' => 'Omar@Example.test', 'password' => 'a-long-password', 'role' => 'student',
        'birth_date' => '2014-01-01', 'guardian_name' => 'Hasan', 'guardian_email' => 'hasan@example.test']);
    expect($student->email)->toBe('omar@example.test')->and($student->hasRole(Modules\Identity\Enums\Role::Student))->toBeTrue();
    $guardian = DB::table('users')->where('email', 'hasan@example.test')->first();
    expect($guardian)->not->toBeNull()
        ->and(DB::table('guardian_student')->where('guardian_id', $guardian->id)->where('student_id', $student->id)->exists())->toBeTrue();

    expect(fn () => app(AddPerson::class)->handle(['name' => 'Again', 'email' => 'omar@example.test', 'password' => 'a-long-password', 'role' => 'teacher']))
        ->toThrow(ValidationException::class);
});

it('shows the office its students, teachers, lessons and halaqat, and enrols from the students page', function () {
    Filament::setCurrentPanel('academy');
    $this->actingAs($this->admin);

    Livewire::test(Students::class)->assertOk()->assertSee($this->student->name)
        ->callTableAction('enrol', $this->student, ['teacher' => $this->other->id, 'days' => [1], 'time' => '09:00', 'minutes' => 45, 'weeks' => 2])
        ->assertHasNoTableActionErrors()->assertNotified('2 lessons booked.');
    Livewire::test(Teachers::class)->assertOk()->assertSee($this->teacher->name)->assertSee($this->other->name);
    Livewire::test(Lessons::class)->assertOk()->assertSee($this->teacher->name)->assertCanSeeTableRecords(Session::query()->where('teacher_id', $this->other->id)->get());
    Livewire::test(Groups::class)->assertOk()
        ->callAction('add', ['name' => 'Fajr halaqa', 'teacher' => $this->other->id, 'capacity' => 6, 'days' => [3], 'time' => '06:00', 'minutes' => 30, 'weeks' => 2])
        ->assertHasNoActionErrors();
    expect(DB::table('lesson_groups')->where('name', 'Fajr halaqa')->exists())->toBeTrue();
});

it('keeps the office screens from a teacher, and gives the teacher their lessons and meeting link', function () {
    Filament::setCurrentPanel('academy');
    $this->actingAs($this->teacher);
    expect(Students::canAccess())->toBeFalse()->and(Lessons::canAccess())->toBeFalse();

    Filament::setCurrentPanel('teach');
    Livewire::test(MyLessons::class)->assertOk()->assertSee($this->student->name)
        ->callAction('link', ['url' => 'https://meet.google.com/abc-defg-hij'])->assertHasNoActionErrors();
    expect(MeetingLink::query()->where('teacher_id', $this->teacher->id)->value('url'))->toBe('https://meet.google.com/abc-defg-hij');
});
