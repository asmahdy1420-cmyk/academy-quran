<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('student_id');
            $table->uuid('subject_id');
            $table->uuid('teacher_id');
            $table->string('status', 20)->default('active');      // pending_payment | active | paused | ended
            $table->date('start_date');
            $table->uuid('program_id')->nullable();
            $table->uuid('curriculum_version_id')->nullable();
            $table->date('paused_from')->nullable();
            $table->date('paused_until')->nullable();
            $table->string('pause_reason')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('end_reason')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();
            $table->tenantKey();
            $table->index(['academy_id', 'student_id']);
            $table->index(['academy_id', 'teacher_id']);
            $table->tenantForeign('student_id', 'users');
            $table->tenantForeign('teacher_id', 'users');
            $table->tenantForeign('subject_id', 'subjects');
            $table->tenantForeign('program_id', 'programs');
            $table->tenantForeign('curriculum_version_id', 'curriculum_versions');
        });
        TenantTable::enableRls('enrollments');
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
