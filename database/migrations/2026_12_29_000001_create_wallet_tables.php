<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            // A wallet belongs to a player, or is a system wallet with a code.
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('code')->nullable()->unique();
            $table->bigInteger('balance')->default(0);
            $table->timestamps();
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('idempotency_key', 191)->unique();
            $table->string('description');
            $table->timestamp('created_at');
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            $table->timestamp('created_at');
            $table->index(['wallet_id', 'id']);
        });

        Schema::create('game_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('game', 40);
            $table->uuid('request_key');
            $table->string('choice', 20);
            $table->unsignedBigInteger('stake');
            $table->unsignedBigInteger('payout');
            $table->json('result');
            $table->timestamps();
            $table->unique(['user_id', 'request_key']);
            $table->index(['user_id', 'game', 'id']);
        });

        DB::table('wallets')->insert([
            ['code' => 'issuance', 'balance' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'casino', 'balance' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('game_rounds');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('wallets');
    }
};
