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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_available')->default(true)->after('remember_token');
            $table->boolean('notify_new_conversation')->default(true)->after('is_available');
            $table->boolean('notify_new_message')->default(false)->after('notify_new_conversation');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_available', 'notify_new_conversation', 'notify_new_message']);
        });
    }
};
