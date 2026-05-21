<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_applications', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            
            $table->string('api_user_id')->nullable()->after('id');
            $table->string('email_address')->after('api_user_id');
            $table->string('phone')->nullable()->after('email_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_applications', function (Blueprint $table) {
            $table->dropColumn(['api_user_id', 'email_address', 'phone']);
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
        });
    }
};
