<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->enum('type', ['url', 'pdf', 'text']);
            $table->string('title');
            $table->longText('content')->nullable();
            $table->string('source_url')->nullable();
            $table->string('file_path')->nullable();
            $table->enum('status', ['pending', 'processing', 'ready', 'failed'])->default('pending');
            $table->integer('chunk_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_sources');
    }
};
