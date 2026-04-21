<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('source_id')->constrained('chatbot_sources')->cascadeOnDelete();
            $table->integer('chunk_index');
            $table->text('content');
            $table->json('embedding')->nullable();
            $table->integer('token_count')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_chunks');
    }
};
