<?php

use App\Enums\UserStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email', 255)->unique();
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('display_name', 100);
            $table->string('avatar_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('timezone')->default('UTC');
            $table->string('locale', 10)->default('en');
            $table->string('status')->default(UserStatus::Pending->value);
            $table->timestamp('email_verified_at')->nullable();
            $table->decimal('reputation_score', 5, 2)->default(0.00);
            $table->unsignedInteger('total_sessions_taught')->default(0);
            $table->unsignedInteger('total_sessions_learned')->default(0);
            $table->rememberToken();
            $table->timestamps();

            $table->index('status');
            $table->index('reputation_score');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
