<?php

namespace Database\Factories;

use App\Models\Chatbot;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ChatbotFactory extends Factory
{
    protected $model = Chatbot::class;

    public function definition(): array
    {
        return [
            'name'            => $this->faker->words(2, true) . ' Bot',
            'api_key'         => (string) Str::uuid(),
            'mode'            => $this->faker->randomElement(['ai', 'live', 'hybrid']),
            'system_prompt'   => 'Sen yardımcı bir asistansın.',
            'welcome_message' => 'Merhaba! Size nasıl yardımcı olabilirim?',
            'offline_message' => 'Şu an çevrimdışıyız.',
            'widget_color'    => '#' . $this->faker->hexColor(),
            'widget_position' => 'bottom-right',
            'widget_title'    => 'Asistan',
            'is_active'       => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function aiMode(): static
    {
        return $this->state(['mode' => 'ai']);
    }

    public function liveMode(): static
    {
        return $this->state(['mode' => 'live']);
    }

    public function hybridMode(): static
    {
        return $this->state(['mode' => 'hybrid']);
    }
}
