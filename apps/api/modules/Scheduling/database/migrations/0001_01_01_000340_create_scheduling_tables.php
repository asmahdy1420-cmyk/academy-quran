<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

/*
 * Lessons (lite): the platform's sessions, participants and groups, with the
 * same column names, without billing, shifts or policies. The exclusion
 * constraint keeps anyone from being booked twice at once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('teacher_id');
            $table->uuid('subject_id');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('min_to_start')->nullable();
            $table->unsignedSmallInteger('session_minutes');
            $table->unsignedSmallInteger('sessions_per_week');
            $table->jsonb('times');                              // [{weekday: ISO 1-7, start: "H:i"}] on the anchor clock
            $table->string('anchor_tz', 64);
            $table->string('status', 10)->default('running');    // running | ended
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->string('name', 120)->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->tenantKey();
            $table->index(['academy_id', 'teacher_id', 'status']);
            $table->tenantForeign('teacher_id', 'users');
            $table->tenantForeign('subject_id', 'subjects');
        });
        DB::statement('alter table lesson_groups add constraint lesson_groups_capacity check (capacity between 2 and 40)');
        TenantTable::enableRls('lesson_groups');

        Schema::create('group_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('group_id');
            $table->uuid('enrollment_id');
            $table->uuid('student_id');
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->timestampsTz();

            $table->tenantKey();
            $table->index(['academy_id', 'group_id']);
            $table->tenantForeign('group_id', 'lesson_groups')->cascadeOnDelete();
            $table->tenantForeign('enrollment_id', 'enrollments');
            $table->tenantForeign('student_id', 'users');
        });
        DB::statement('create unique index group_members_one_live_student on group_members (academy_id, group_id, student_id) where left_on is null');
        TenantTable::enableRls('group_members');

        Schema::create('sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->string('type', 20)->default('regular');     // regular | makeup | extra | assessment
            $table->uuid('teacher_id');
            $table->uuid('subject_id');
            $table->uuid('enrollment_id')->nullable();          // a student's lesson
            $table->uuid('group_id')->nullable();               // a group's lesson
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status', 20)->default('scheduled');
            $table->string('anchor_tz', 64)->default('UTC');
            $table->jsonb('decision')->nullable();
            $table->string('cancel_reason', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->tenantKey();
            $table->index(['academy_id', 'starts_at']);
            $table->index(['academy_id', 'teacher_id', 'starts_at']);
            $table->index(['academy_id', 'enrollment_id', 'starts_at']);
            $table->index(['academy_id', 'group_id', 'starts_at']);
            $table->tenantForeign('teacher_id', 'users');
            $table->tenantForeign('subject_id', 'subjects');
            $table->tenantForeign('enrollment_id', 'enrollments');
            $table->tenantForeign('group_id', 'lesson_groups');
        });
        DB::statement('alter table sessions add constraint sessions_ends_after_start check (ends_at > starts_at)');
        DB::statement('alter table sessions add constraint sessions_course_or_group check (enrollment_id is null or group_id is null)');
        TenantTable::enableRls('sessions');

        Schema::create('session_participants', function (Blueprint $table) {
            $table->tenant();
            $table->uuid('session_id');
            $table->uuid('user_id');
            $table->string('role', 20);                         // teacher | student
            $table->boolean('is_active')->default(true);
            $table->uuid('enrollment_id')->nullable();
            $table->string('outcome', 10)->nullable();          // attended | absent | excused
            $table->timestampTz('first_join_at')->nullable();
            $table->timestampTz('last_left_at')->nullable();
            $table->unsignedInteger('attended_min')->default(0);
            $table->timestampsTz();

            $table->primary(['academy_id', 'session_id', 'user_id']);
            $table->index(['academy_id', 'user_id']);
            $table->tenantForeign('session_id', 'sessions')->cascadeOnDelete();
            $table->tenantForeign('user_id', 'users');
            $table->tenantForeign('enrollment_id', 'enrollments');
        });
        DB::statement('alter table session_participants add column block_period tstzrange not null');
        DB::statement(<<<'SQL'
            alter table session_participants add constraint session_participants_no_double_booking
            exclude using gist (academy_id with =, user_id with =, block_period with &&) where (is_active)
        SQL);
        TenantTable::enableRls('session_participants');
    }

    public function down(): void
    {
        Schema::dropIfExists('session_participants');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('lesson_groups');
    }
};
