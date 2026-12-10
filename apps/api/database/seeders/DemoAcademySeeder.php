<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Actions\SaveSubject;
use Modules\Curriculum\Actions\PublishVersion;
use Modules\Curriculum\Actions\SaveNode;
use Modules\Curriculum\Actions\SaveProgram;
use Modules\Curriculum\Contracts\CurriculumApi;
use Modules\Curriculum\Models\Program;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\Learning\Actions\ReviewHomework;
use Modules\Learning\Actions\SubmitHomework;
use Modules\Learning\Actions\SubmitSessionReport;
use Modules\Learning\Models\Homework;
use Modules\Learning\Models\SessionReport;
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
 * A demo academy's people and history (Arabic first): its owner, four
 * teachers of the Quran, learners with their own courses and a halaqa, three
 * weeks of lessons held (both sides joined, closed by the attendance sweep)
 * and three to come, today's among them; then the Quran's own demo (programs,
 * plans, recorded lessons, an exam passed with its certificate) once the
 * server has the Quran's text.
 *
 * The fixed demo ("demo", DatabaseSeeder) has its accounts at demo.test, every
 * password "password". A sandbox (App\Sandbox) gets the same academy with its
 * accounts at a domain of its own and passwords nobody else knows. The Quran's
 * demo seeders find the people by config('demo.email_domain'), set here while
 * the academy is filled.
 */
final class DemoAcademySeeder extends Seeder
{
    public const DOMAIN = 'demo.test';

    public const PASSWORD = 'password';

    /** This demo's version: the fixed demo made with an older one is made again (DemoCatchUpSeeder). */
    public const VERSION = 2;

    /** The accounts a visitor is handed, one for each area: the office, a teacher, a guardian, a student. */
    public const ROLES = ['owner' => 'owner', 'teacher' => 'nour', 'guardian' => 'yousef.guardian', 'student' => 'yousef'];

    /** Each learner: name, birth date, timezone, their teacher, and the weekdays (ISO) of their lessons. */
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

    /** What the teachers write to the learner after a lesson, in turn. */
    private const NOTES = [
        'تلاوة جميلة وحفظ متقن، بارك الله فيك. ركّز على مدّ المنفصل.',
        'حفظ جيد، وتحتاج إلى مراجعة الآيات الأخيرة مرة أخرى قبل الحصة القادمة.',
        'أحسنت في المراجعة اليوم، وانتبه لمخارج الحروف الحلقية.',
        'تقدّم واضح هذا الأسبوع. استمر على ورد المراجعة اليومي.',
        'ممتاز! أتقنت المقطع كاملًا دون أخطاء.',
    ];

    /** What a teacher writes when the learner did not come. */
    private const ABSENCE = 'غاب الطالب عن الحصة دون إشعار مسبق، وتواصلنا مع ولي الأمر للاطمئنان.';

    /** Who missed a lesson, and which of theirs (counted from 1): the rest came every time. */
    private const ABSENT = ['fahd' => 3, 'layan' => 2];

    /** Where the accounts of the academy being filled end. */
    private string $domain = self::DOMAIN;

    /** @var array<string, string> each account's password (plain or already hashed), by key; the rest get */
    private array $passwords = [];

    private string $others = self::PASSWORD;

    /** The demo account $key's email at the academy being filled (the fixed demo's outside of that). */
    public static function email(string $key): string
    {
        return $key.'@'.config('demo.email_domain', self::DOMAIN);
    }

    /** A new academy on the first plan with the Quran (else the default, with the Quran switched on). */
    public static function createAcademy(array $attributes, string $reason = 'The demo academy'): Academy
    {
        $academy = Academy::query()->create($attributes + ['default_timezone' => 'Asia/Riyadh', 'default_locale' => 'ar']);
        $plan = SaasPlan::query()->whereJsonContains('features', Feature::Quran->value)->orderBy('sort')->first()
            ?? SaasPlan::default() ?? SaasPlan::query()->firstOrFail();
        AuditActor::use(new AuditActor('system', null, null));
        try {
            app(ChangeAcademyPlan::class)->handle($academy->id, $plan->id, $reason, [],
                in_array(Feature::Quran->value, (array) $plan->features, true) ? [] : [Feature::Quran->value]);
        } finally {
            AuditActor::forget();
        }

        return $academy;
    }

    /**
     * Fills $academy (an empty one) with the demo, its accounts at $domain.
     *
     * @param  array<string, string>  $passwords  by account key (plain or hashed); every other account gets $others
     */
    public function fill(Academy $academy, string $domain = self::DOMAIN, array $passwords = [], string $others = self::PASSWORD): void
    {
        $this->domain = $domain;
        $this->passwords = $passwords;
        $this->others = $others;
        $this->setContainer(app());
        // Marked while filling, so lessons:sweep leaves its lessons to held() (SweepLessonsCommand).
        $academy->forceFill(['settings' => ['demo_filling' => true] + ($academy->settings ?? [])])->save();

        $before = config('demo.email_domain');
        config(['demo.email_domain' => $domain]);
        try {
            app(TenantContext::class)->run($academy->toTenantRef(), fn () => $this->academy());
        } finally {
            config(['demo.email_domain' => $before ?? self::DOMAIN]);
        }
        $settings = ['demo_version' => self::VERSION] + ($academy->settings ?? []);
        unset($settings['demo_filling']);
        $academy->forceFill(['settings' => $settings])->save();
    }

    /** The fixed demo ("demo"): every account at demo.test, every password "password". */
    public function fixedDemo(): Academy
    {
        $academy = self::createAcademy(['slug' => 'demo', 'name_ar' => 'أكاديمية النور للقرآن', 'name_en' => 'Al-Noor Quran Academy']);
        $this->fill($academy);

        return $academy;
    }

    public function run(): void
    {
        // Only through fill(): DatabaseSeeder and App\Sandbox say which academy.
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
                // A lesson still to come today, for the teacher's "today" and the class page: Yousef's at the next
                // hour on a day without his; on his day once his lesson has begun, Hamza's.
                $cairo = $now->setTimezone('Africa/Cairo');
                $next = ['weekday' => $cairo->dayOfWeekIso, 'start' => $cairo->addHour()->format('H:00')];
                $yousefToday = in_array($cairo->dayOfWeekIso, self::LEARNERS['yousef'][4], true);
                if ($cairo->hour < 23 && (($key === 'yousef' && ! $yousefToday) || ($key === 'hamza' && $yousefToday && $cairo->hour >= 17))) {
                    $times[] = $next;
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

        $this->call([DemoQuranSeeder::class, DemoHifzSeeder::class, DemoQuranPlansSeeder::class]);

        $this->reports($now);
        // The mistakes notebook marks words in the lessons reported on.
        $this->call(DemoMistakesSeeder::class);
    }

    /**
     * The teachers' reports on the lessons held, written two hours after each, and homework from the last ones:
     * marked, handed in and waiting for the teacher, and one still to do. Each teacher's last lesson is left
     * for them to write. Only into an academy with no report written yet (DemoCatchUpSeeder runs it on every deploy).
     */
    public function reports(CarbonImmutable $now): void
    {
        if (SessionReport::query()->whereIn('status', ['submitted', 'reviewed'])->exists()) {
            return;
        }
        $due = SessionReport::query()->where('status', 'due')->orderBy('session_starts_at')->get();
        $last = $due->groupBy('teacher_id')->map(fn ($reports) => $reports->last()->session_id);
        $toWrite = $due->reject(fn (SessionReport $r) => $r->session_id === $last[$r->teacher_id])->groupBy('student_id');
        $lessons = [];
        try {
            foreach ($toWrite as $reports) {
                $count = $reports->count();
                foreach ($reports->values() as $k => $report) {
                    $nodes = $lessons[$report->enrollment_id] ??= $this->lessonsOf($report->enrollment_id);
                    $written = CarbonImmutable::parse($report->session_starts_at)->addHours(2);
                    CarbonImmutable::setTestNow($written->min($now));
                    if ($report->kind === 'absence') {
                        app(SubmitSessionReport::class)->handle($report, $report->teacher_id, ['absence_note' => self::ABSENCE]);

                        continue;
                    }
                    // The last four bring homework: one never handed in, one marked, one handed in, and one to do.
                    $homework = match ($count - $k) {
                        4 => ['title' => 'تلخيص أحكام النون الساكنة', 'instructions' => 'اكتب أمثلة من السورة على الإظهار والإخفاء.', 'accepts' => 'text', 'due_days' => 2],
                        3 => ['title' => 'مراجعة ما حُفظ اليوم', 'instructions' => 'اقرأ ما حفظته اليوم ثلاث مرات، واكتب الآيات التي تحتاج إلى تثبيت.', 'accepts' => 'text', 'due_days' => 3],
                        2 => ['title' => 'كتابة آيات السورة من الحفظ', 'instructions' => 'اكتب السورة من حفظك ثم قارنها بالمصحف.', 'accepts' => 'text', 'due_days' => 3],
                        1 => ['title' => 'تسميع المقطع الجديد', 'instructions' => 'سجّل تلاوتك للمقطع الجديد مرتين قبل الحصة القادمة.', 'accepts' => 'any', 'due_days' => 7],
                        default => null,
                    };
                    $report = app(SubmitSessionReport::class)->handle($report, $report->teacher_id, [
                        'engagement' => [5, 4, 5, 4, 5][$k % 5],
                        'overall' => [4, 5, 4, 3, 5][$k % 5],
                        'notes_for_student' => self::NOTES[$k % count(self::NOTES)],
                        'items' => $nodes === [] ? [] : [[
                            'node_id' => $nodes[min(intdiv($k, 2), count($nodes) - 1)],
                            'outcome' => $k === 3 ? 'needs_review' : ($k % 2 === 0 ? 'practiced' : 'mastered'),
                            'score' => [4, 5, 4, 3, 5][$k % 5],
                        ]],
                        'homework' => $homework,
                    ]);
                    $this->handIn($report->homework()->first(), $count - $k, $written, $now);
                }
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    /**
     * Homework from the fourth-last report was never handed in (missed once due); the third-last's is handed in a
     * day later and marked the day after; the second-last's is only handed in.
     */
    private function handIn(?Homework $homework, int $fromEnd, CarbonImmutable $written, CarbonImmutable $now): void
    {
        if ($homework === null || $fromEnd < 2) {
            return;
        }
        if ($fromEnd === 4) {
            $homework->forceFill(['status' => 'missed'])->save();

            return;
        }
        CarbonImmutable::setTestNow($written->addDay()->min($now->subHours(3)));
        app(SubmitHomework::class)->handle($homework, $homework->student_id, $fromEnd === 3
            ? 'قرأت ما حفظته ثلاث مرات. الآيتان الثالثة والرابعة تحتاجان إلى تثبيت.'
            : 'كتبت السورة من حفظي وراجعتها على المصحف، وأخطأت في كلمة واحدة وصححتها.', null);
        if ($fromEnd === 3) {
            CarbonImmutable::setTestNow($written->addDays(2)->min($now->subHour()));
            app(ReviewHomework::class)->handle($homework->refresh(), $homework->teacher_id, 5, 'أحسنت، ثبّت الآيتين بالتكرار قبل النوم.');
        }
    }

    /** @return list<string> the lessons of the course's program, in order (none for a course without one) */
    private function lessonsOf(?string $enrollmentId): array
    {
        $version = $enrollmentId === null ? null : app(EnrollmentApi::class)->find($enrollmentId)?->curriculumVersionId;

        return $version === null ? [] : array_map(fn ($node) => $node->id, app(CurriculumApi::class)->tree($version)->lessons());
    }

    /** Every lesson already over: the teacher and the learners came in on time (but for one lesson each of ABSENT), and the sweep closed it. */
    private function held(CarbonImmutable $now): void
    {
        $lessons = Session::query()->where('ends_at', '<', $now->subMinutes(11))->where('status', 'scheduled')->orderBy('starts_at')->get();
        $absent = DB::table('users')->whereIn('email', array_map(fn (string $key) => "{$key}@{$this->domain}", array_keys(self::ABSENT)))->pluck('email', 'id')
            ->map(fn (string $email) => self::ABSENT[strstr($email, '@', true)])->all();
        $seen = [];
        try {
            foreach ($lessons as $lesson) {
                CarbonImmutable::setTestNow($lesson->starts_at->addMinute());
                app(RecordParticipantJoin::class)->handle($lesson, (string) $lesson->teacher_id);
                $students = DB::table('session_participants')->where('session_id', $lesson->id)->where('role', 'student')->where('is_active', true)->pluck('user_id');
                CarbonImmutable::setTestNow($lesson->starts_at->addMinutes(2));
                foreach ($students as $student) {
                    $seen[$student] = ($seen[$student] ?? 0) + 1;
                    if (($absent[$student] ?? null) !== $seen[$student]) {
                        app(RecordParticipantJoin::class)->handle($lesson->refresh(), (string) $student);
                    }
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
            'name' => $name, 'email' => "{$key}@{$this->domain}", 'password' => $this->passwords[$key] ?? $this->others,
            'timezone' => $timezone, 'locale' => 'ar',
        ]);
        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }
}
