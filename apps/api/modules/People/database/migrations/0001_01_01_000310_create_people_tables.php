<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

/* Who follows which student, and each student's age (the platform's tables, the columns this app uses). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_student', function (Blueprint $table) {
            $table->tenant();
            $table->uuid('guardian_id');
            $table->uuid('student_id');
            $table->string('relationship', 20)->default('parent');
            $table->boolean('is_primary')->default(true);
            $table->boolean('receives_reports')->default(true);
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['academy_id', 'guardian_id', 'student_id']);
            $table->tenantForeign('guardian_id', 'users')->cascadeOnDelete();
            $table->tenantForeign('student_id', 'users')->cascadeOnDelete();
        });
        TenantTable::enableRls('guardian_student');

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->tenant();
            $table->uuid('user_id');
            $table->date('birth_date')->nullable();
            $table->string('stage', 10)->nullable();
            $table->timestampsTz();
            $table->primary(['academy_id', 'user_id']);
            $table->tenantForeign('user_id', 'users')->cascadeOnDelete();
        });
        TenantTable::enableRls('student_profiles');

        // A change about a student is heard by them and by each of their guardians (the live screens).
        DB::statement(<<<'SQL'
            create or replace function lms_notify_family(topic text, academy uuid, student uuid) returns void language plpgsql as $$
            declare
                guardian uuid;
            begin
                if student is null then
                    return;
                end if;
                perform pg_notify('lms_live', topic || ':' || student);
                for guardian in select guardian_id from guardian_student where academy_id = academy and student_id = student loop
                    perform pg_notify('lms_live', topic || ':' || guardian);
                end loop;
            end
            $$
        SQL);
    }

    public function down(): void
    {
        DB::statement('drop function if exists lms_notify_family(text, uuid, uuid)');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('guardian_student');
    }
};
