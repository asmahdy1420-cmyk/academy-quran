<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->string('name_ar', 120);
            $table->string('name_en', 120);
            $table->string('kind', 10)->default('general');        // general | quran
            $table->string('quran_track', 10)->nullable();         // hifz | tilawa | talqin | noorani
            $table->timestampsTz();
            $table->tenantKey();
        });
        DB::statement("alter table subjects add constraint subjects_kind check (
            (kind = 'general' and quran_track is null)
            or (kind = 'quran' and quran_track in ('hifz', 'tilawa', 'talqin', 'noorani')))");
        TenantTable::enableRls('subjects');
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
