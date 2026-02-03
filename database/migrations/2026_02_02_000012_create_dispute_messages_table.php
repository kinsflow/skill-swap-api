<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('dispute_id');
            $table->uuid('user_id')->nullable();
            $table->string('from_type'); // initiator, respondent, system, admin
            $table->text('content');
            $table->json('attachments')->nullable();
            $table->timestamps();

            $table->foreign('dispute_id')
                ->references('id')
                ->on('disputes')
                ->onDelete('cascade');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->index('dispute_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_messages');
    }
};
