<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbots', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('api_key')->unique();
            $table->enum('mode', ['ai', 'live', 'hybrid'])->default('ai');
            $table->text('system_prompt')->nullable();
            $table->string('welcome_message')->default('Merhaba! Size nasıl yardımcı olabilirim?');
            $table->json('handoff_trigger_phrases')->nullable();
            $table->string('offline_message')->default('Şu an çevrimdışıyız, en kısa sürede dönüş yapacağız.');
            $table->string('widget_color')->default('#6366f1');
            $table->enum('widget_position', ['bottom-right', 'bottom-left'])->default('bottom-right');
            $table->string('widget_title')->default('Asistan');
            $table->json('allowed_domains')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('owner_email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbots');
    }
};
