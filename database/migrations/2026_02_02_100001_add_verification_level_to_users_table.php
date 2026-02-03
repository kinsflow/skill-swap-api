<?php

use App\Enums\VerificationLevel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('verification_level')->default(VerificationLevel::Unverified->value)->after('email_verified_at');
            
            $table->index('verification_level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['verification_level']);
            $table->dropColumn('verification_level');
        });
    }
};
