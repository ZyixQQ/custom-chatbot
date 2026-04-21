<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->string('session_id')->unique();
            $table->enum('status', ['open', 'bot', 'agent', 'closed'])->default('open');
            $table->string('visitor_ip')->nullable();
            $table->text('visitor_ua')->nullable();
            $table->string('visitor_name')->nullable();
            $table->string('handled_by')->nullable();
            $table->integer('unread_agent')->default(0);
            $table->integer('message_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_conversations');
    }
};
