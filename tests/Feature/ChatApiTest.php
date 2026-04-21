<?php

namespace Tests\Feature;

use App\AI\Contracts\ChatProviderContract;
use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_init_returns_session_and_welcome_message(): void
    {
        $chatbot = Chatbot::factory()->aiMode()->create([
            'welcome_message' => 'Merhaba, test botu!',
        ]);

        $response = $this->postJson("/api/chat/{$chatbot->api_key}/init");

        $response->assertStatus(200)
            ->assertJsonStructure(['session_id', 'welcome_message', 'mode'])
            ->assertJsonFragment(['welcome_message' => 'Merhaba, test botu!'])
            ->assertJsonFragment(['mode' => 'ai']);

        $this->assertNotNull($response->json('session_id'));
    }

    public function test_message_returns_ai_reply(): void
    {
        $this->mock(ChatProviderContract::class, function ($mock) {
            $mock->shouldReceive('complete')->once()->andReturn('Test AI yanıtı');
        });

        $chatbot      = Chatbot::factory()->aiMode()->create();
        $conversation = ChatbotConversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'status'     => 'bot',
        ]);

        $response = $this->postJson("/api/chat/{$chatbot->api_key}", [
            'session_id' => $conversation->session_id,
            'message'    => 'Merhaba',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['reply' => 'Test AI yanıtı'])
            ->assertJsonFragment(['waiting' => false]);
    }

    public function test_live_mode_returns_waiting_true(): void
    {
        $chatbot      = Chatbot::factory()->liveMode()->create();
        $conversation = ChatbotConversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'status'     => 'open',
        ]);

        $response = $this->postJson("/api/chat/{$chatbot->api_key}", [
            'session_id' => $conversation->session_id,
            'message'    => 'Merhaba',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['reply' => null])
            ->assertJsonFragment(['waiting' => true]);
    }

    public function test_invalid_api_key_returns_404(): void
    {
        $response = $this->postJson('/api/chat/invalid-key-that-does-not-exist/init');

        $response->assertStatus(404);
    }

    public function test_inactive_chatbot_returns_404(): void
    {
        $chatbot = Chatbot::factory()->inactive()->create();

        $response = $this->postJson("/api/chat/{$chatbot->api_key}/init");

        $response->assertStatus(404);
    }

    public function test_closed_conversation_returns_422(): void
    {
        $chatbot      = Chatbot::factory()->aiMode()->create();
        $conversation = ChatbotConversation::factory()->closed()->create([
            'chatbot_id' => $chatbot->id,
        ]);

        $response = $this->postJson("/api/chat/{$chatbot->api_key}", [
            'session_id' => $conversation->session_id,
            'message'    => 'Merhaba',
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Conversation is closed']);
    }

    public function test_poll_returns_new_messages_after_id(): void
    {
        $chatbot      = Chatbot::factory()->aiMode()->create();
        $conversation = ChatbotConversation::factory()->create([
            'chatbot_id' => $chatbot->id,
        ]);

        $msg = $conversation->messages()->create([
            'chatbot_id' => $chatbot->id,
            'role'       => 'bot',
            'content'    => 'Bot yanıtı',
        ]);

        $response = $this->getJson(
            "/api/chat/{$chatbot->api_key}/poll?session_id={$conversation->session_id}&after=0"
        );

        $response->assertStatus(200)
            ->assertJsonFragment(['content' => 'Bot yanıtı'])
            ->assertJsonFragment(['closed' => false]);
    }

    public function test_hybrid_handoff_trigger_changes_status(): void
    {
        $this->mock(ChatProviderContract::class, function ($mock) {
            $mock->shouldReceive('complete')->once()->andReturn('Sizi bir temsilciye bağlıyorum.');
        });

        $chatbot = Chatbot::factory()->hybridMode()->create([
            'handoff_trigger_phrases' => ['temsilci', 'insan'],
        ]);

        $conversation = ChatbotConversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'status'     => 'bot',
        ]);

        $response = $this->postJson("/api/chat/{$chatbot->api_key}", [
            'session_id' => $conversation->session_id,
            'message'    => 'bir temsilci ile konuşmak istiyorum',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['handoff_triggered' => true])
            ->assertJsonFragment(['waiting' => true]);

        $this->assertDatabaseHas('chatbot_conversations', [
            'id'     => $conversation->id,
            'status' => 'open',
        ]);
    }

    public function test_rate_limiting_returns_429_after_limit(): void
    {
        $chatbot = Chatbot::factory()->aiMode()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->postJson("/api/chat/{$chatbot->api_key}/init");
        }

        $response = $this->postJson("/api/chat/{$chatbot->api_key}/init");

        $response->assertStatus(429);
    }

    public function test_message_strips_html_tags(): void
    {
        $this->mock(ChatProviderContract::class, function ($mock) {
            $mock->shouldReceive('complete')->once()->andReturn('Yanıt');
        });

        $chatbot      = Chatbot::factory()->aiMode()->create();
        $conversation = ChatbotConversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'status'     => 'bot',
        ]);

        $this->postJson("/api/chat/{$chatbot->api_key}", [
            'session_id' => $conversation->session_id,
            'message'    => '<script>alert("xss")</script>Merhaba',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'conversation_id' => $conversation->id,
            'role'            => 'user',
            'content'         => 'Merhaba',
        ]);
    }
}
