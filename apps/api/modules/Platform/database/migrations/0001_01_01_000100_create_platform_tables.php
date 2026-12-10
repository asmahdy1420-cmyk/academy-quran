<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

/*
 * The academies (tenants), the plans they are on and their AI helper switches:
 * the platform's tables of the same names, with only the columns this app uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->citext('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('status', 20)->default('active');
            $table->string('default_timezone', 64)->default('UTC');
            $table->string('default_locale', 5)->default('ar');
            $table->string('time_format', 3)->default('h12');
            $table->char('base_currency', 3)->default('USD');
            $table->char('country', 2)->nullable();
            // Branding: {"primary": "#0F4C5C", "logo_path": "..."}
            $table->jsonb('settings')->default('{}');
            $table->timestampsTz();
        });
        TenantTable::enableRls('academies', 'id');

        Schema::create('saas_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->citext('code')->unique();
            $table->string('name_ar', 80);
            $table->string('name_en', 80);
            $table->integer('max_teachers')->nullable();
            $table->integer('max_active_students')->nullable();
            $table->integer('video_minutes')->nullable();
            $table->integer('storage_mb')->nullable();
            $table->integer('ai_uses')->nullable();
            $table->jsonb('features')->default('[]');               // SharedKernel\Plans\Feature values
            $table->bigInteger('price_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->boolean('is_default')->default(false);
            $table->smallInteger('sort')->default(0);
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("alter table saas_plans add constraint saas_plans_features check (jsonb_typeof(features) = 'array')");

        Schema::create('saas_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->foreignUuid('plan_id')->constrained('saas_plans')->restrictOnDelete();
            $table->jsonb('limits')->default('{}');
            $table->jsonb('features_on')->default('[]');
            $table->jsonb('features_off')->default('[]');
            $table->text('reason')->nullable();
            $table->uuid('changed_by')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement('create unique index saas_subscriptions_one_current on saas_subscriptions (academy_id) where ended_at is null');

        $now = now();
        foreach ([['basic', 'الأساسية', 'Basic', ['ai'], true, 1], ['pro', 'الاحتراف', 'Pro', ['ai', 'groups', 'curriculum'], false, 2]] as [$code, $ar, $en, $features, $default, $sort]) {
            DB::table('saas_plans')->insert([
                'id' => (string) Str::uuid7(), 'code' => $code, 'name_ar' => $ar, 'name_en' => $en, 'features' => json_encode($features),
                'is_default' => $default, 'sort' => $sort, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        DB::statement('alter table saas_plans enable row level security');
        DB::statement('alter table saas_plans force row level security');
        TenantTable::enableRls('saas_subscriptions');
        DB::statement('revoke insert, update, delete on saas_subscriptions from lms_app');

        Schema::create('ai_settings', function (Blueprint $table) {
            $table->tenant();
            $table->boolean('recitation_check')->default(false);
            $table->jsonb('disabled')->default('[]');
            $table->uuid('updated_by')->nullable();
            $table->timestampsTz();
            $table->primary('academy_id');
        });
        TenantTable::enableRls('ai_settings');

        Schema::create('ai_usage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->string('feature', 40);
            $table->string('provider', 20);
            $table->string('model', 80);
            $table->unsignedInteger('audio_seconds')->default(0);
            $table->string('outcome', 20);
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['academy_id', 'created_at']);
        });
        TenantTable::enableRls('ai_usage');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage');
        Schema::dropIfExists('ai_settings');
        Schema::dropIfExists('saas_subscriptions');
        Schema::dropIfExists('saas_plans');
        Schema::dropIfExists('academies');
    }
};
