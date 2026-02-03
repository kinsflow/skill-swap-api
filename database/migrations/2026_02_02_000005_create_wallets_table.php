<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->decimal('available_balance', 12, 2)->default(0.00);
            $table->decimal('escrowed_balance', 12, 2)->default(0.00);
            $table->decimal('lifetime_earned', 12, 2)->default(0.00);
            $table->decimal('lifetime_spent', 12, 2)->default(0.00);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
