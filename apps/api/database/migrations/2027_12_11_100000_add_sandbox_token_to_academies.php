<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A sandbox's access token (App\Sandbox): handed to the visitor once, kept here only as its sha256, so the landing page
 * can ask for a fresh one-click sign-in link for any of its roles later (POST /api/v1/public/sandbox/enter).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academies', function (Blueprint $table) {
            $table->char('sandbox_token_hash', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('academies', function (Blueprint $table) {
            $table->dropColumn('sandbox_token_hash');
        });
    }
};
