<?php

use App\Enums\EscrowStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escrows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('session_id');
            $table->uuid('payer_wallet_id');
            $table->uuid('payee_wallet_id');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default(EscrowStatus::Pending->value);
            $table->timestamp('held_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->decimal('released_amount', 12, 2)->nullable();
            $table->uuid('dispute_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->foreign('session_id')
                ->references('id')
                ->on('sessions')
                ->onDelete('cascade');

            $table->foreign('payer_wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('cascade');

            $table->foreign('payee_wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('cascade');

            $table->foreign('dispute_id')
                ->references('id')
                ->on('disputes')
                ->onDelete('set null');

            $table->index('session_id');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrows');
    }
};
