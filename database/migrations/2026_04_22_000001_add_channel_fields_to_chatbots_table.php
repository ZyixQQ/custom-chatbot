<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbots', function (Blueprint $table) {
            // WhatsApp Cloud API
            $table->string('wa_phone_number_id')->nullable()->after('language');
            $table->text('wa_access_token')->nullable()->after('wa_phone_number_id');
            $table->string('wa_verify_token')->nullable()->after('wa_access_token');

            // Telegram Bot
            $table->string('tg_bot_token')->nullable()->after('wa_verify_token');
        });
    }

    public function down(): void
    {
        Schema::table('chatbots', function (Blueprint $table) {
            $table->dropColumn(['wa_phone_number_id', 'wa_access_token', 'wa_verify_token', 'tg_bot_token']);
        });
    }
};
