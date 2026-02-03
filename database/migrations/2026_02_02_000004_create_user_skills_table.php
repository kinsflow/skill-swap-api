<?php

use App\Enums\ProficiencyLevel;
use App\Enums\UserSkillType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_skills', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('skill_id');
            $table->string('type'); // offer or request
            $table->string('proficiency_level');
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('years_experience')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('skill_id')
                ->references('id')
                ->on('skills')
                ->onDelete('cascade');

            $table->unique(['user_id', 'skill_id', 'type']);
            $table->index(['skill_id', 'type', 'is_active']);
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skills');
    }
};
