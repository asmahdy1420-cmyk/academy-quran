<?php

namespace Tests\Support;

use Carbon\CarbonImmutable;
use Modules\Catalog\Contracts\CatalogApi;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\People\Contracts\PeopleApi;
use Modules\Scheduling\Actions\EnrollStudent;
use Modules\Scheduling\Contracts\DTOs\EnrollmentBooked;

/**
 * Monday 5 October 2026, 10:00 in Cairo: an adult Quran student in London
 * on a course with a Cairo teacher, twice a week (Tuesdays and Saturdays,
 * 18:00 Cairo) for eight weeks, 30 minutes a lesson; a second teacher
 * (Riyadh) teaches in the academy too.
 */
trait EnrolledStudent
{
    protected function enrolStudentOnPlan(): EnrollmentBooked
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-05 07:00', 'UTC'));
        $this->academy = $this->actAsTenant($this->createAcademy(['slug' => 'noor']));
        $this->quran = app(CatalogApi::class)->createSubject('قرآن', 'Quran');
        $this->admin = User::factory()->withRole(Role::Admin)->create();
        $this->teacher = User::factory()->withRole(Role::Teacher)->create(['timezone' => 'Africa/Cairo']);
        $this->other = User::factory()->withRole(Role::Teacher)->create(['timezone' => 'Asia/Riyadh']);
        $this->student = User::factory()->withRole(Role::Student)->create(['timezone' => 'Europe/London']);
        $guardian = User::factory()->withRole(Role::Guardian)->create();
        app(PeopleApi::class)->saveStudentProfile($this->student->id, CarbonImmutable::parse('2004-05-01'), null);
        app(PeopleApi::class)->linkGuardian($guardian->id, $this->student->id);

        $times = [];
        foreach (['2026-10-06', '2026-10-10'] as $first) {
            for ($i = 0; $i < 8; $i++) {
                $times[] = CarbonImmutable::parse("{$first} 18:00", 'Africa/Cairo')->addWeeks($i);
            }
        }

        return $this->booked = app(EnrollStudent::class)->handle($this->student->id, $this->quran, $this->teacher->id, $times, 30, $this->admin->id);
    }
}
