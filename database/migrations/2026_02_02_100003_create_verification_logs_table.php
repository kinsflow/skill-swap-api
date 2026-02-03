<?php

use App\Enums\VerificationEvent;
use App\Enums\VerificationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('verification_token_id')->nullable();
            $table->string('event');
            $table->string('type'); // email or phone
            $table->string('identifier', 255); // Email or phone number
            $table->boolean('success');
            $table->string('failure_reason', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('verification_token_id')->references('id')->on('verification_tokens')->onDelete('set null');
            
            $table->index(['user_id', 'type']);
            $table->index(['identifier', 'type']);
            $table->index('event');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_logs');
    }
};
