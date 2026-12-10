<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Self-serve sandboxes (App\Sandbox): an academy made for a visitor from the landing page, filled with the demo.
 * Waiting in the pool until claimed; then refused and deleted ttl hours after its last signed-in request.
 * The fixed demo academy ("demo") is not one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academies', function (Blueprint $table) {
            $table->boolean('is_sandbox')->default(false);
            $table->timestampTz('sandbox_claimed_at')->nullable();
            $table->timestampTz('sandbox_last_access_at')->nullable();
            // What the visitor gave, if anything: {name, email, lang}. Deleted with the sandbox.
            $table->jsonb('sandbox_contact')->nullable();
            $table->index(['is_sandbox', 'sandbox_claimed_at', 'sandbox_last_access_at'], 'academies_sandbox_index');
        });
    }

    public function down(): void
    {
        Schema::table('academies', function (Blueprint $table) {
            $table->dropIndex('academies_sandbox_index');
            $table->dropColumn(['is_sandbox', 'sandbox_claimed_at', 'sandbox_last_access_at', 'sandbox_contact']);
        });
    }
};
