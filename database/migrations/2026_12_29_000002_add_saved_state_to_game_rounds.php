<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rounds', function (Blueprint $table) {
            $table->string('choice', 20)->nullable()->change();
            $table->string('status', 10)->default('finished');
            // "user:game" while a round is being played, so a player has one open round per game.
            $table->string('active_key', 80)->nullable()->unique();
            // Goes up with every move, so the same move cannot be played twice.
            $table->unsignedInteger('version')->default(0);
            $table->json('state')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('game_rounds', function (Blueprint $table) {
            $table->dropUnique(['active_key']);
            $table->dropColumn(['status', 'active_key', 'version', 'state']);
        });
    }
};
