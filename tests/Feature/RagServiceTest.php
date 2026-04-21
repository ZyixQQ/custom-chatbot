<?php

namespace Tests\Feature;

use App\AI\Drivers\KeywordEmbeddingDriver;
use App\Models\Chatbot;
use App\Models\ChatbotChunk;
use App\Models\ChatbotSource;
use App\Services\RagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class RagServiceTest extends TestCase
{
    use RefreshDatabase;

    private RagService $rag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rag = new RagService(new KeywordEmbeddingDriver());
    }

    public function test_chunk_text_splits_correctly(): void
    {
        $words = array_fill(0, 1000, 'kelime');
        $text  = implode(' ', $words);

        $chunks = $this->rag->chunkText($text, 500, 50);

        $this->assertGreaterThanOrEqual(2, count($chunks));

        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(500, str_word_count($chunk));
        }
    }

    public function test_chunk_text_with_overlap_has_shared_words(): void
    {
        $words  = array_map(fn ($i) => "kelime{$i}", range(1, 20));
        $text   = implode(' ', $words);
        $chunks = $this->rag->chunkText($text, 10, 3);

        $this->assertGreaterThan(1, count($chunks));

        $firstChunkWords = explode(' ', $chunks[0]);
        $lastOfFirst     = array_slice($firstChunkWords, -3);
        $secondChunk     = $chunks[1];

        foreach ($lastOfFirst as $word) {
            $this->assertStringContainsString($word, $secondChunk);
        }
    }

    public function test_chunk_text_returns_empty_for_blank_input(): void
    {
        $chunks = $this->rag->chunkText('   ', 500, 50);
        $this->assertEmpty($chunks);
    }

    public function test_cosine_similarity_returns_one_for_identical_vectors(): void
    {
        $ref = new ReflectionMethod($this->rag, 'cosineSimilarity');
        $ref->setAccessible(true);

        $score = $ref->invoke($this->rag, [1.0, 0.5, 0.3], [1.0, 0.5, 0.3]);

        $this->assertEqualsWithDelta(1.0, $score, 0.0001);
    }

    public function test_cosine_similarity_returns_zero_for_orthogonal_vectors(): void
    {
        $ref = new ReflectionMethod($this->rag, 'cosineSimilarity');
        $ref->setAccessible(true);

        $score = $ref->invoke($this->rag, [1.0, 0.0], [0.0, 1.0]);

        $this->assertEqualsWithDelta(0.0, $score, 0.0001);
    }

    public function test_cosine_similarity_returns_zero_for_empty_vectors(): void
    {
        $ref = new ReflectionMethod($this->rag, 'cosineSimilarity');
        $ref->setAccessible(true);

        $this->assertEquals(0.0, $ref->invoke($this->rag, [], [1.0, 0.5]));
        $this->assertEquals(0.0, $ref->invoke($this->rag, [1.0], []));
    }

    public function test_keyword_search_returns_relevant_chunks(): void
    {
        $chatbot = Chatbot::factory()->aiMode()->create();
        $source  = ChatbotSource::factory()->create(['chatbot_id' => $chatbot->id]);

        ChatbotChunk::create([
            'chatbot_id'  => $chatbot->id,
            'source_id'   => $source->id,
            'chunk_index' => 0,
            'content'     => 'Laravel PHP framework harika bir araçtır.',
        ]);

        ChatbotChunk::create([
            'chatbot_id'  => $chatbot->id,
            'source_id'   => $source->id,
            'chunk_index' => 1,
            'content'     => 'Python ile veri bilimi yapılabilir.',
        ]);

        $results = $this->rag->findRelevantChunks($chatbot, 'Laravel framework', 5);

        $this->assertNotEmpty($results);
        $this->assertStringContainsString('Laravel', $results[0]);
    }

    public function test_delete_chunks_removes_source_chunks(): void
    {
        $chatbot = Chatbot::factory()->aiMode()->create();
        $source  = ChatbotSource::factory()->create(['chatbot_id' => $chatbot->id]);

        ChatbotChunk::create([
            'chatbot_id'  => $chatbot->id,
            'source_id'   => $source->id,
            'chunk_index' => 0,
            'content'     => 'Silinecek içerik.',
        ]);

        $this->assertDatabaseCount('chatbot_chunks', 1);

        $this->rag->deleteChunks($source);

        $this->assertDatabaseCount('chatbot_chunks', 0);
    }
}
