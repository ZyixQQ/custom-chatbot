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
        Schema::table('chatbot_sources', function (Blueprint $table) {
            $table->unsignedSmallInteger('refresh_hours')->nullable()->after('last_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_sources', function (Blueprint $table) {
            $table->dropColumn('refresh_hours');
        });
    }
};
