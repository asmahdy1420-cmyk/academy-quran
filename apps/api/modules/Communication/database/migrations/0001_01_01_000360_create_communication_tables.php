<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SharedKernel\Tenancy\Database\TenantTable;

/*
 * Notifications (lite): the inbox row per person, with the platform's
 * columns, and the academy's own wording of each template. Outside channels
 * (email, WhatsApp, push) are not part of this product yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->tenant();
            $table->uuid('user_id');
            $table->string('template_key', 80);
            $table->string('category', 20);
            $table->string('title', 200);
            $table->text('body');
            $table->jsonb('action')->default('{}');      // where the app opens: {"screen": "report", "id": "…"}
            $table->string('dedupe_key', 160)->nullable();
            $table->boolean('urgent')->default(false);
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at');

            $table->tenantKey();
            $table->index(['academy_id', 'user_id', 'created_at']);
            $table->tenantForeign('user_id', 'users')->cascadeOnDelete();
        });
        DB::statement('create unique index notifications_once on notifications (academy_id, user_id, dedupe_key) where dedupe_key is not null');
        DB::statement('create index notifications_unread on notifications (academy_id, user_id) where read_at is null');
        TenantTable::enableRls('notifications');

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->tenant();
            $table->string('template_key', 80);
            $table->string('locale', 5);
            $table->string('title', 200);
            $table->text('body');
            $table->uuid('updated_by')->nullable();
            $table->timestampsTz();

            $table->primary(['academy_id', 'template_key', 'locale']);
        });
        TenantTable::enableRls('notification_templates');

        // The bell and the apps refresh when a person's inbox changes ("inbox:{user}" on the live channel).
        DB::statement(<<<'SQL'
            create or replace function lms_inbox_changed() returns trigger language plpgsql as $$
            begin
                if tg_op = 'DELETE' then
                    perform pg_notify('lms_live', 'inbox:' || old.user_id);
                else
                    perform pg_notify('lms_live', 'inbox:' || new.user_id);
                end if;
                return null;
            end
            $$
        SQL);
        DB::statement('create trigger notifications_live_changed after insert or update or delete on notifications for each row execute function lms_inbox_changed()');
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('notifications');
        DB::statement('drop function if exists lms_inbox_changed()');
    }
};
