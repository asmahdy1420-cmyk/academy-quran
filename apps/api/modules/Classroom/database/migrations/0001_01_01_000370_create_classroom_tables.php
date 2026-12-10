<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

/*
 * The class page (lite: the platform's tables, without recordings or
 * webhooks): the academy's settings, a room per lesson opened, and each
 * teacher's own meeting link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classroom_settings', function (Blueprint $table) {
            $table->tenant();
            $table->string('provider', 10)->default('external');
            $table->string('recording', 10)->default('off');
            $table->string('recording_media', 10)->default('by_age');
            $table->unsignedSmallInteger('recording_days')->default(30);
            $table->boolean('recording_family')->default(true);
            $table->boolean('recording_teacher')->default(true);
            $table->string('student_camera', 16)->default('on');
            $table->timestampsTz();

            $table->primary('academy_id');
        });
        TenantTable::enableRls('classroom_settings');

        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('session_id');
            $table->string('provider', 10);
            $table->string('name', 120);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();

            $table->tenantKey();
            $table->unique(['academy_id', 'session_id']);
            $table->tenantForeign('session_id', 'sessions')->cascadeOnDelete();
        });
        TenantTable::enableRls('rooms');

        Schema::create('meeting_links', function (Blueprint $table) {
            $table->tenant();
            $table->uuid('teacher_id');
            $table->string('url', 500);
            $table->timestampsTz();

            $table->primary(['academy_id', 'teacher_id']);
            $table->tenantForeign('teacher_id', 'users')->cascadeOnDelete();
        });
        TenantTable::enableRls('meeting_links');
    }

    public function down(): void
    {
        foreach (['meeting_links', 'rooms', 'classroom_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
