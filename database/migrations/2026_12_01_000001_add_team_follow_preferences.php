<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('fcm_tokens', function (Blueprint $table) {
            $table->json('favorite_team_ids')->nullable();
        });
        Schema::table('pertandingans', function (Blueprint $table) {
            $table->dateTime('reminder_for')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pertandingans', function (Blueprint $table) {
            $table->dropColumn('reminder_for');
        });
        Schema::table('fcm_tokens', function (Blueprint $table) {
            $table->dropColumn('favorite_team_ids');
        });
    }
};
