<?php

use App\Enums\SessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('match_id')->nullable();
            $table->uuid('teacher_id');
            $table->uuid('learner_id');
            $table->uuid('skill_id');
            $table->string('status')->default(SessionStatus::Pending->value);
            $table->timestamp('scheduled_start');
            $table->timestamp('scheduled_end');
            $table->timestamp('actual_start')->nullable();
            $table->timestamp('actual_end')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('actual_duration_minutes')->nullable();
            $table->decimal('hourly_rate', 10, 2);
            $table->decimal('total_credits', 12, 2);
            $table->string('meeting_url')->nullable();
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->uuid('cancelled_by')->nullable();
            $table->timestamps();

            $table->foreign('match_id')
                ->references('id')
                ->on('matches')
                ->onDelete('set null');

            $table->foreign('teacher_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('learner_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('skill_id')
                ->references('id')
                ->on('skills')
                ->onDelete('cascade');

            $table->foreign('cancelled_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->index(['teacher_id', 'status']);
            $table->index(['learner_id', 'status']);
            $table->index('skill_id');
            $table->index('status');
            $table->index('scheduled_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
