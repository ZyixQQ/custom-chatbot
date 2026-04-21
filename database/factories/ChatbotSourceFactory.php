<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\ChatbotSource;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatbotSourceFactory extends Factory
{
    protected $model = ChatbotSource::class;

    public function definition(): array
    {
        return [
            'chatbot_id' => ChatbotFactory::new(),
            'type'       => 'text',
            'title'      => $this->faker->sentence(4),
            'content'    => $this->faker->paragraphs(3, true),
            'status'     => 'ready',
            'chunk_count'=> 0,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function failed(): static
    {
        return $this->state(['status' => 'failed', 'error_message' => 'Test error']);
    }
}
