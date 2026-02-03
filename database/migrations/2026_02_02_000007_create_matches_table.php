<?php

use App\Enums\MatchAction;
use App\Enums\MatchStatus;
use App\Enums\MatchType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('requester_id');
            $table->uuid('provider_id');
            $table->uuid('skill_id');
            $table->decimal('match_score', 5, 4)->default(0.0000);
            $table->string('match_type');
            $table->string('status')->default(MatchStatus::Pending->value);
            $table->string('requester_action')->nullable();
            $table->string('provider_action')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->foreign('requester_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('provider_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('skill_id')
                ->references('id')
                ->on('skills')
                ->onDelete('cascade');

            $table->index(['requester_id', 'status']);
            $table->index(['provider_id', 'status']);
            $table->index('skill_id');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
