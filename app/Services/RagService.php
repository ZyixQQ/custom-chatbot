<?php

namespace App\Services;

use App\AI\Contracts\EmbeddingProviderContract;
use App\Models\Chatbot;
use App\Models\ChatbotChunk;
use App\Models\ChatbotSource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use League\HTMLToMarkdown\HtmlConverter;
use Smalot\PdfParser\Parser as PdfParser;

class RagService
{
    public function __construct(private EmbeddingProviderContract $embedder) {}

    public function processSource(ChatbotSource $source): void
    {
        $content = match ($source->type) {
            'url'  => $this->fetchUrl($source->source_url),
            'pdf'  => $this->parsePdf($source->file_path),
            'text' => $source->content,
        };

        $source->update(['content' => $content]);

        $chunks = $this->chunkText(
            $content,
            config('chatbot.chunk_size', 500),
            config('chatbot.chunk_overlap', 50)
        );

        foreach ($chunks as $index => $chunk) {
            $this->embedChunk($source->chatbot, $source, $chunk, $index);
        }

        $source->update([
            'status'      => 'ready',
            'chunk_count' => count($chunks),
        ]);
    }

    public function chunkText(string $text, int $size, int $overlap): array
    {
        $words = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $total = count($words);

        if ($total === 0) {
            return [];
        }

        $chunks = [];
        $step   = max(1, $size - $overlap);
        $offset = 0;

        while ($offset < $total) {
            $slice    = array_slice($words, $offset, $size);
            $chunks[] = implode(' ', $slice);
            $offset  += $step;
        }

        return $chunks;
    }

    public function embedChunk(Chatbot $chatbot, ChatbotSource $source, string $chunk, int $index): void
    {
        $embedding  = $this->embedder->embed($chunk);
        $tokenCount = str_word_count($chunk);

        ChatbotChunk::create([
            'chatbot_id'  => $chatbot->id,
            'source_id'   => $source->id,
            'chunk_index' => $index,
            'content'     => $chunk,
            'embedding'   => $embedding ?: null,
            'token_count' => $tokenCount,
        ]);
    }

    public function findRelevantChunks(Chatbot $chatbot, string $query, int $limit): array
    {
        $queryEmbedding = $this->embedder->embed($query);

        if (empty($queryEmbedding)) {
            return $this->keywordSearch($chatbot, $query, $limit);
        }

        $chunks = ChatbotChunk::where('chatbot_id', $chatbot->id)
            ->whereNotNull('embedding')
            ->get();

        $scored = $chunks->map(fn ($chunk) => [
            'content' => $chunk->content,
            'score'   => $this->cosineSimilarity($queryEmbedding, $chunk->embedding ?? []),
        ])->sortByDesc('score')->take($limit);

        return $scored->pluck('content')->values()->all();
    }

    public function deleteChunks(ChatbotSource $source): void
    {
        ChatbotChunk::where('source_id', $source->id)->delete();
    }

    private function fetchUrl(string $url): string
    {
        $html      = Http::timeout(15)->get($url)->body();
        $converter = new HtmlConverter(['strip_tags' => true]);

        return $converter->convert($html);
    }

    private function parsePdf(string $filePath): string
    {
        $fullPath = Storage::path($filePath);
        $parser   = new PdfParser();
        $pdf      = $parser->parseFile($fullPath);

        return $pdf->getText();
    }

    private function keywordSearch(Chatbot $chatbot, string $query, int $limit): array
    {
        $stopWords = ['ve', 'bir', 'bu', 'şu', 'o', 'ile', 'de', 'da', 'ki',
                      'the', 'a', 'an', 'is', 'in', 'on', 'at', 'to', 'for',
                      'of', 'and', 'or', 'but', 'it', 'be', 'as', 'are'];

        $words = array_filter(
            preg_split('/\s+/', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY),
            fn ($w) => strlen($w) > 2 && ! in_array($w, $stopWords)
        );

        if (empty($words)) {
            return ChatbotChunk::where('chatbot_id', $chatbot->id)
                ->limit($limit)
                ->pluck('content')
                ->all();
        }

        $query = ChatbotChunk::where('chatbot_id', $chatbot->id);

        foreach ($words as $word) {
            $query->orWhere('content', 'like', '%' . $word . '%');
        }

        $chunks = $query->get();

        // Kaç kelime eşleşiyor? ona göre sırala
        $scored = $chunks->map(function ($chunk) use ($words) {
            $lower = mb_strtolower($chunk->content);
            $score = array_sum(array_map(
                fn ($w) => substr_count($lower, $w),
                $words
            ));
            return ['content' => $chunk->content, 'score' => $score];
        })->sortByDesc('score')->take($limit);

        return $scored->pluck('content')->values()->all();
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }

        $dot  = 0.0;
        $magA = 0.0;
        $magB = 0.0;

        $len = min(count($a), count($b));

        for ($i = 0; $i < $len; $i++) {
            $dot  += $a[$i] * $b[$i];
            $magA += $a[$i] ** 2;
            $magB += $b[$i] ** 2;
        }

        $mag = sqrt($magA) * sqrt($magB);

        return $mag > 0.0 ? $dot / $mag : 0.0;
    }
}
