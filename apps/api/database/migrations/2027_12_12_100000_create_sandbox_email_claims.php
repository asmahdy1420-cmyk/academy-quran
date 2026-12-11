<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Sandboxes are handed out by email only, once per address ever (App\Sandbox\EmailClaims).
 *
 * sandbox_email_claims: platform-wide (no academy_id, no row-level security), one row per address that ever got (or
 * is getting) a sandbox, kept only as an HMAC of the normalized address under the app key. Never deleted with the
 * sandbox; a row is deleted only when its email could not be delivered, so the person may ask again.
 * status: pending (the job is preparing the sandbox and the email) or sent.
 *
 * academies.sandbox_contact (what the visitor gave: name, email, lang) is now kept encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sandbox_email_claims', function (Blueprint $table) {
            $table->id();
            $table->char('email_hash', 64)->unique();
            $table->string('status', 16)->default('pending');
            $table->char('lang', 2)->default('ar');
            // The sandbox handed out for it, as a plain value (not academy_id: PurgeSandbox empties every table with one,
            // and this row must outlive the sandbox).
            $table->uuid('sandbox_id')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampTz('sent_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
        });

        Schema::table('academies', function (Blueprint $table) {
            $table->text('sandbox_contact_encrypted')->nullable();
        });
        foreach (DB::table('academies')->whereNotNull('sandbox_contact')->get(['id', 'sandbox_contact']) as $row) {
            DB::table('academies')->where('id', $row->id)->update(['sandbox_contact_encrypted' => Crypt::encryptString((string) $row->sandbox_contact)]);
        }
        Schema::table('academies', function (Blueprint $table) {
            $table->dropColumn('sandbox_contact');
        });
        Schema::table('academies', function (Blueprint $table) {
            $table->renameColumn('sandbox_contact_encrypted', 'sandbox_contact');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sandbox_email_claims');
        Schema::table('academies', function (Blueprint $table) {
            $table->dropColumn('sandbox_contact');
        });
        Schema::table('academies', function (Blueprint $table) {
            $table->jsonb('sandbox_contact')->nullable();
        });
    }
};
