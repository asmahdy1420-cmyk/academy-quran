<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Actions\SaveSubject;
use Modules\Curriculum\Actions\PublishVersion;
use Modules\Curriculum\Actions\SaveNode;
use Modules\Curriculum\Actions\SaveProgram;
use Modules\Curriculum\Models\Program;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\People\Contracts\PeopleApi;
use Modules\Platform\Actions\Plans\ChangeAcademyPlan;
use Modules\Platform\Models\Academy;
use Modules\Platform\Models\SaasPlan;
use Modules\Quran\Database\Seeders\DemoHifzSeeder;
use Modules\Quran\Database\Seeders\DemoMistakesSeeder;
use Modules\Quran\Database\Seeders\DemoQuranPlansSeeder;
use Modules\Quran\Database\Seeders\DemoQuranSeeder;
use Modules\Scheduling\Actions\ApplyAttendanceDeadlines;
use Modules\Scheduling\Actions\EnrollStudent;
use Modules\Scheduling\Actions\Groups\CreateGroup;
use Modules\Scheduling\Actions\Groups\JoinGroup;
use Modules\Scheduling\Actions\RecordParticipantJoin;
use Modules\Scheduling\Contracts\DTOs\NewGroup;
use Modules\Scheduling\Domain\Models\Session;
use Modules\SharedKernel\Audit\AuditActor;
use Modules\SharedKernel\Plans\Feature;
use Modules\SharedKernel\Tenancy\TenantContext;

/**
 * The demo academy ("demo", Arabic first): its owner, four teachers of the
 * Quran, learners with their own courses and a halaqa, three weeks of
 * lessons held (both sides joined, closed by the attendance sweep) and
 * three to come, today's among them; then the Quran's own demo (programs,
 * plans, recorded lessons, an exam passed with its certificate) once the
 * server has the Quran's text. Every account's password is "password".
 *
 * Runs once: a server that already has the demo only catches up (DemoCatchUpSeeder).
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** Each learner: name, account, birth date, timezone, their teacher, and the weekdays (ISO) of their lessons. */
    private const LEARNERS = [
        'yousef' => ['يوسف خالد', '2015-03-14', 'Asia/Riyadh', 'nour', [7, 2, 4]],
        'hamza' => ['حمزة علي', '1998-09-02', 'Europe/London', 'nour', [1, 3]],
        'karim' => ['كريم سامي', '2014-11-20', 'Asia/Dubai', 'mahmoud', [6, 2]],
        'fahd' => ['فهد ناصر', '1990-01-05', 'Asia/Riyadh', 'sara', [7, 3]],
    ];

    /** The teachers: name, timezone. */
    private const TEACHERS = [
        'nour' => ['أ. نور الهدى', 'Africa/Cairo'],
        'mahmoud' => ['أ. محمود عبد الله', 'Africa/Cairo'],
        'sara' => ['أ. سارة إبراهيم', 'Asia/Riyadh'],
        'mona' => ['أ. منى يوسف', 'Africa/Cairo'],
    ];

    /** The Juz' Amma course's units and lessons (the lesson titles DemoQuranSeeder gives their surahs). */
    private const JUZ_AMMA = [
        ['قصار السور (١)', 'Short surahs (1)', ['الفاتحة', 'الناس والفلق', 'الإخلاص والمسد', 'النصر والكافرون']],
        ['قصار السور (٢)', 'Short surahs (2)', ['الكوثر والماعون', 'قريش والفيل', 'الهمزة والعصر', 'التكاثر والقارعة']],
    ];

    public function run(TenantContext $tenants): void
    {
        if (Academy::query()->where('slug', 'demo')->exists()) {
            $this->call(DemoCatchUpSeeder::class);

            return;
        }

        $academy = Academy::query()->create([
            'slug' => 'demo', 'name_ar' => 'أكاديمية النور للقرآن', 'name_en' => 'Al-Noor Quran Academy',
            'default_timezone' => 'Asia/Riyadh', 'default_locale' => 'ar',
        ]);
        $plan = SaasPlan::query()->whereJsonContains('features', Feature::Quran->value)->orderBy('sort')->first()
            ?? SaasPlan::default() ?? SaasPlan::query()->firstOrFail();
        AuditActor::use(new AuditActor('system', null, null));
        app(ChangeAcademyPlan::class)->handle($academy->id, $plan->id, 'The demo academy', [], in_array(Feature::Quran->value, (array) $plan->features, true) ? [] : [Feature::Quran->value]);
        AuditActor::forget();

        $tenants->run($academy->toTenantRef(), fn () => $this->academy());

        $this->command?->info('Seeded academy "demo". Sign in as owner@demo.test / '.self::PASSWORD);
    }

    private function academy(): void
    {
        $now = CarbonImmutable::now();
        $owner = $this->person('هالة منصور', 'owner', 'Asia/Riyadh', Role::Owner, Role::Admin);
        $teachers = [];
        foreach (self::TEACHERS as $key => [$name, $tz]) {
            $teachers[$key] = $this->person($name, $key, $tz, Role::Teacher);
        }
        $guardian = $this->person('خالد عمر', 'yousef.guardian', 'Asia/Riyadh', Role::Guardian);

        $subject = app(SaveSubject::class)->handle(null, 'تحفيظ القرآن', 'Quran memorisation', [], [], 'quran', 'hifz');
        $program = $this->juzAmma($subject->id, $owner->id);

        // Three weeks back: the courses start then, so their first lessons have been held.
        $start = $now->subWeeks(3)->startOfDay();
        CarbonImmutable::setTestNow($start);
        try {
            foreach (self::LEARNERS as $key => [$name, $born, $tz, $teacher, $days]) {
                $student = $this->person($name, $key, $tz, Role::Student);
                app(PeopleApi::class)->saveStudentProfile($student->id, CarbonImmutable::parse($born), null);
                if (in_array($key, ['yousef', 'karim'], true)) {
                    app(PeopleApi::class)->linkGuardian($guardian->id, $student->id, askConsent: false);
                }
                $times = array_map(fn (int $day) => ['weekday' => $day, 'start' => '17:00'], $days);
                // Today's lesson, for the teacher's "today" and the class page: Yousef's at the next hour.
                if ($key === 'yousef' && ! in_array($now->setTimezone('Africa/Cairo')->dayOfWeekIso, $days, true)) {
                    $times[] = ['weekday' => $now->setTimezone('Africa/Cairo')->dayOfWeekIso, 'start' => $now->setTimezone('Africa/Cairo')->addHour()->format('H:00')];
                }
                app(EnrollStudent::class)->weekly($student->id, $subject->id, $teachers[$teacher]->id, $times, 6, 30, $start, $owner->id, $program->id);
            }

            // A halaqa of two more learners with Mona, on Mondays and Wednesdays.
            $group = app(CreateGroup::class)->handle(new NewGroup(
                teacherId: $teachers['mona']->id, subjectId: $subject->id, sessionMinutes: 45,
                times: [['weekday' => 1, 'start' => '19:00'], ['weekday' => 3, 'start' => '19:00']],
                capacity: 8, startsOn: $start, name: 'حلقة الفجر', weeks: 6,
            ), $owner->id);
            foreach ([['عمر حسن', 'omar', '2013-06-01'], ['ليان أحمد', 'layan', '2012-02-17']] as [$name, $key, $born]) {
                $student = $this->person($name, $key, 'Africa/Cairo', Role::Student);
                app(PeopleApi::class)->saveStudentProfile($student->id, CarbonImmutable::parse($born), null);
                app(JoinGroup::class)->handle($group->id, $student->id, $owner->id);
            }
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->held($now);

        $this->call([DemoQuranSeeder::class, DemoHifzSeeder::class, DemoMistakesSeeder::class, DemoQuranPlansSeeder::class]);
    }

    /** Every lesson already over: the teacher and the learners came in on time, and the sweep closed it. */
    private function held(CarbonImmutable $now): void
    {
        $lessons = Session::query()->where('ends_at', '<', $now->subMinutes(11))->where('status', 'scheduled')->orderBy('starts_at')->get();
        try {
            foreach ($lessons as $lesson) {
                CarbonImmutable::setTestNow($lesson->starts_at->addMinute());
                app(RecordParticipantJoin::class)->handle($lesson, (string) $lesson->teacher_id);
                $students = DB::table('session_participants')->where('session_id', $lesson->id)->where('role', 'student')->where('is_active', true)->pluck('user_id');
                CarbonImmutable::setTestNow($lesson->starts_at->addMinutes(2));
                foreach ($students as $student) {
                    app(RecordParticipantJoin::class)->handle($lesson->refresh(), (string) $student);
                }
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
        // Once every join is in: lessons at the same time with other teachers must not be closed before theirs is recorded.
        app(ApplyAttendanceDeadlines::class)->handle();
    }

    private function juzAmma(string $subjectId, string $ownerId): Program
    {
        $program = app(SaveProgram::class)->handle(null, ['subject_id' => $subjectId, 'name_ar' => 'جزء عمّ', 'name_en' => "Juz' Amma"]);
        $version = $program->versions()->firstOrFail();
        foreach (self::JUZ_AMMA as [$ar, $en, $lessons]) {
            $unit = app(SaveNode::class)->handle($version, null, ['kind' => 'level', 'title_ar' => $ar, 'title_en' => $en]);
            foreach ($lessons as $title) {
                app(SaveNode::class)->handle($version, null, ['kind' => 'lesson', 'parent_id' => $unit->id, 'title_ar' => $title, 'est_sessions' => 2]);
            }
        }
        app(PublishVersion::class)->handle($version, $ownerId);

        return $program;
    }

    private function person(string $name, string $key, string $timezone, Role ...$roles): User
    {
        $user = User::query()->create([
            'name' => $name, 'email' => "{$key}@demo.test", 'password' => self::PASSWORD,
            'timezone' => $timezone, 'locale' => 'ar',
        ]);
        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }
}
