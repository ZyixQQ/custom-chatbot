<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->date('date');
            $table->integer('total_conversations')->default(0);
            $table->integer('total_messages')->default(0);
            $table->integer('unique_visitors')->default(0);
            $table->integer('avg_response_time_ms')->default(0);
            $table->integer('bot_handled')->default(0);
            $table->integer('agent_handled')->default(0);
            $table->timestamps();

            $table->unique(['chatbot_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_analytics');
    }
};
