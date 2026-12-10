<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('subject_id');
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('status', 10)->default('active');
            $table->timestampsTz();
            $table->tenantKey();
            $table->tenantForeign('subject_id', 'subjects');
        });
        TenantTable::enableRls('programs');

        Schema::create('curriculum_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('program_id');
            $table->unsignedInteger('version');
            $table->string('status', 10);                          // draft | published | retired
            $table->timestampTz('published_at')->nullable();
            $table->uuid('published_by')->nullable();
            $table->timestampsTz();
            $table->tenantKey();
            $table->tenantForeign('program_id', 'programs')->cascadeOnDelete();
        });
        TenantTable::enableRls('curriculum_versions');

        Schema::create('curriculum_nodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('version_id');
            $table->uuid('parent_id')->nullable();
            $table->string('kind', 10);                            // level | unit | lesson
            $table->unsignedInteger('ordinal');
            $table->string('title_ar');
            $table->string('title_en');
            $table->text('objectives')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedSmallInteger('est_sessions')->default(1);
            $table->string('mastery_rule', 20)->default('mastered_once');
            // Kept for the Quran's passages migration, which reads the lessons' old {kind: quran} texts from it.
            $table->jsonb('text_source')->nullable();
            $table->timestampsTz();
            $table->tenantKey();
            $table->tenantForeign('version_id', 'curriculum_versions')->cascadeOnDelete();
            $table->tenantForeign('parent_id', 'curriculum_nodes')->cascadeOnDelete();
        });
        TenantTable::enableRls('curriculum_nodes');
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_nodes');
        Schema::dropIfExists('curriculum_versions');
        Schema::dropIfExists('programs');
    }
};
