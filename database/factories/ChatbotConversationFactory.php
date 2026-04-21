<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ChatbotConversationFactory extends Factory
{
    protected $model = ChatbotConversation::class;

    public function definition(): array
    {
        return [
            'chatbot_id'    => ChatbotFactory::new(),
            'session_id'    => (string) Str::uuid(),
            'status'        => 'bot',
            'visitor_ip'    => $this->faker->ipv4(),
            'visitor_ua'    => $this->faker->userAgent(),
            'message_count' => 0,
            'unread_agent'  => 0,
        ];
    }

    public function open(): static
    {
        return $this->state(['status' => 'open']);
    }

    public function closed(): static
    {
        return $this->state(['status' => 'closed']);
    }

    public function withAgent(): static
    {
        return $this->state(['status' => 'agent', 'handled_by' => 'Admin']);
    }
}
