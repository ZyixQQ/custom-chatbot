# ÜRÜN 1 — Chatbot / AI Asistan Modülü — Tam Roadmap

**Stack:** Laravel 11 · AI Provider Driver (Claude / OpenAI — .env'den değiştirilebilir) · RAG · Vanilla JS Widget · Docker (sadece dev)  
**Hedef:** Multi-tenant, embed edilebilir chatbot paketi. Her müşteri kendi API key'iyle bağımsız çalışır.  
**Not:** Şu an `AI_CHAT_PROVIDER=claude` ile başlıyoruz. `.env`'de tek satır değişince OpenAI'ya geçilir.

**Mod Sistemi:**
- `mode=ai` → Tüm yanıtlar AI'dan gelir (klasik chatbot)
- `mode=live` → AI yok, admin panelden insan cevap yazar (canlı destek)
- `mode=hybrid` → Önce AI cevaplar; ziyaretçi "temsilci" isterse veya admin devralırsa insan devreye girer

---

## ADIM 1 — Docker Ortamı Kur

```
Mevcut dizinde Laravel 11 uygulaması için tam Docker ortamı oluştur.

docker-compose.yml içeriği:
- app: php:8.3-fpm tabanlı, özel Dockerfile
- nginx: nginx:alpine, ./docker/nginx/default.conf
- mysql: mysql:8.0, veritabanı adı "chatbot", kullanıcı "chatbot", şifre ".env'den"
- redis: redis:alpine (cache + queue için)
- queue: app servisiyle aynı image, "php artisan queue:work" çalıştırır

Dockerfile (docker/php/Dockerfile):
- php:8.3-fpm-alpine base
- Gerekli PHP extension'lar: pdo_mysql, mbstring, exif, pcntl, bcmath, gd, zip, redis, opcache
- Composer 2 kur
- Node.js 20 + npm kur (widget build için)
- www-data kullanıcısı ile çalıştır

docker/nginx/default.conf:
- Port 80, root /var/www/html/public
- Laravel için try_files $uri $uri/ /index.php?$query_string
- client_max_body_size 50M (PDF yükleme için)

.env.example dosyasına ekle:
APP_PORT=8080
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=chatbot
DB_USERNAME=chatbot
DB_PASSWORD=secret
REDIS_HOST=redis
QUEUE_CONNECTION=redis
CACHE_STORE=redis

# --- AI Provider ---
# Chat için provider: claude | openai
AI_CHAT_PROVIDER=claude
# Embedding için provider: openai | voyage | none (none = keyword arama fallback)
AI_EMBEDDING_PROVIDER=none

# Claude (Anthropic)
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-3-5-haiku-20241022

# OpenAI (opsiyonel — ileride geçiş için)
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini
OPENAI_EMBEDDING_MODEL=text-embedding-3-small

# Voyage AI (opsiyonel — Claude ile birlikte embedding istersen)
VOYAGE_API_KEY=
VOYAGE_EMBEDDING_MODEL=voyage-large-2-instruct

docker-compose.yml'e volume ekle:
- ./:/var/www/html
- mysql_data:/var/lib/mysql

Makefile oluştur (kısayollar için):
- make up → docker-compose up -d
- make down → docker-compose down
- make bash → docker-compose exec app bash
- make migrate → docker-compose exec app php artisan migrate
- make fresh → docker-compose exec app php artisan migrate:fresh --seed
- make queue → docker-compose exec app php artisan queue:work
- make logs → docker-compose logs -f app

README.md'e başlangıç adımlarını yaz:
1. cp .env.example .env
2. make up
3. make bash → composer install → php artisan key:generate
4. make migrate
```

---

## ADIM 2 — Laravel Projesi Başlat + Admin Panel + Paketler

```
Docker container içinde çalışan Laravel 11 projesini yapılandır.

1. composer.json'a private repo ekle:
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/ZyixQQ/admin-panel"
    }
  ]
}

2. Paketleri kur:
composer require sanalkopru/admin-panel
composer require openai-php/laravel      # OpenAI driver için (opsiyonel, driver varsa yüklü olmalı)
composer require smalot/pdfparser
composer require league/html-to-markdown

NOT: Anthropic için resmi PHP SDK yoktur.
ClaudeDriver HTTP isteklerini Laravel'in Http facade'ı (Guzzle) ile yapar.
Bu yüzden ekstra paket gerekmez.

3. config/openai.php yayınla (OpenAI driver kullanılacaksa):
php artisan vendor:publish --provider="OpenAI\Laravel\ServiceProvider"

4. config/chatbot.php oluştur:
return [
    'chunk_size'         => env('CHATBOT_CHUNK_SIZE', 500),
    'chunk_overlap'      => env('CHATBOT_CHUNK_OVERLAP', 50),
    'max_context_chunks' => env('CHATBOT_MAX_CONTEXT_CHUNKS', 5),
    'max_tokens'         => env('CHATBOT_MAX_TOKENS', 500),
    'temperature'        => env('CHATBOT_TEMPERATURE', 0.7),
    'widget_version'     => '1.0.0',
];

5. routes/api.php içinde prefix 'api' ile şu route gruplarını tanımla (controller'lar henüz boş olabilir):
POST   /api/chat/{api_key}              → ChatController@message
POST   /api/chat/{api_key}/init         → ChatController@init
GET    /api/chat/{api_key}/poll         → ChatController@poll   (live/hybrid polling)
POST   /api/chat/{api_key}/handoff      → ChatController@requestHandoff  (hybrid: ziyaretçi temsilci ister)
GET    /api/chatbot/{api_key}/widget    → WidgetController@serve

6. routes/web.php içinde /admin prefix'li grup tanımla (auth middleware sonra eklenecek):
GET /admin → AdminDashboardController@index

7. php artisan vendor:publish --tag=admin-panel-views
```

---

## ADIM 2B — AI Provider Driver Mimarisi

```
Amaç: chat ve embedding işlemlerini soyutlamak.
.env'de AI_CHAT_PROVIDER=claude → Claude kullanılır.
.env'de AI_CHAT_PROVIDER=openai → OpenAI kullanılır.
Kod değişmez, sadece .env değişir.

─── 1. Kontratlar (Interface) ───

app/AI/Contracts/ChatProviderContract.php:
<?php
namespace App\AI\Contracts;

interface ChatProviderContract
{
    /**
     * @param  string  $systemPrompt
     * @param  array   $messages  [['role'=>'user'|'assistant', 'content'=>'...'], ...]
     * @param  int     $maxTokens
     * @return string  AI yanıtı
     */
    public function complete(string $systemPrompt, array $messages, int $maxTokens): string;
}

app/AI/Contracts/EmbeddingProviderContract.php:
<?php
namespace App\AI\Contracts;

interface EmbeddingProviderContract
{
    /**
     * @param  string  $text
     * @return float[]  Vektör (embedding)
     */
    public function embed(string $text): array;
}

─── 2. Claude Chat Driver ───

app/AI/Drivers/ClaudeChatDriver.php:
- Anthropic Messages API'yi Laravel Http facade ile çağırır
- URL: https://api.anthropic.com/v1/messages
- Headers:
    x-api-key: config('ai.anthropic_api_key')
    anthropic-version: 2023-06-01
    content-type: application/json
- Body:
    model: config('ai.anthropic_model')
    max_tokens: $maxTokens
    system: $systemPrompt
    messages: $messages  (role: user|assistant, OpenAI format ile aynı — Claude kabul eder)
- Dön: $response->json('content.0.text')
- Hata durumunda: throw new \RuntimeException('Claude API error: ' . $response->status())

─── 3. OpenAI Chat Driver ───

app/AI/Drivers/OpenAiChatDriver.php:
- OpenAI::chat()->create([...]) kullanır (openai-php/laravel)
- messages dizisine system mesajını ilk eleman olarak ekle: ['role'=>'system','content'=>$systemPrompt]
- model: config('ai.openai_model')
- max_tokens: $maxTokens
- temperature: config('chatbot.temperature')
- Dön: $response->choices[0]->message->content

─── 4. OpenAI Embedding Driver ───

app/AI/Drivers/OpenAiEmbeddingDriver.php:
- OpenAI::embeddings()->create(['model'=>config('ai.openai_embedding_model'), 'input'=>$text])
- Dön: $response->embeddings[0]->embedding (float[])

─── 5. Voyage Embedding Driver ───

app/AI/Drivers/VoyageEmbeddingDriver.php:
- Voyage AI REST API: https://api.voyageai.com/v1/embeddings
- Headers: Authorization: Bearer {VOYAGE_API_KEY}
- Body: { "model": config('ai.voyage_embedding_model'), "input": [$text] }
- Dön: $response->json('data.0.embedding')

─── 6. Keyword Embedding Driver (Fallback) ───

app/AI/Drivers/KeywordEmbeddingDriver.php:
- Gerçek vektör üretmez.
- embed(string $text): array → her zaman boş array [] döndür.
- Bu driver kullanıldığında RagService cosine search yerine
  basit PHP strpos/substr_count keyword eşleştirme yapar.
- NOT: Bu fallback, embedding API'si olmadan da RAG'in çalışmasını sağlar.
  Kalite düşük ama sistem işlevsel kalır.

─── 7. config/ai.php ───

return [
    'chat_provider'      => env('AI_CHAT_PROVIDER', 'claude'),      // claude | openai
    'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'none'),   // openai | voyage | none

    'anthropic_api_key'  => env('ANTHROPIC_API_KEY'),
    'anthropic_model'    => env('ANTHROPIC_MODEL', 'claude-3-5-haiku-20241022'),

    'openai_api_key'     => env('OPENAI_API_KEY'),
    'openai_model'       => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'openai_embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),

    'voyage_api_key'     => env('VOYAGE_API_KEY'),
    'voyage_embedding_model' => env('VOYAGE_EMBEDDING_MODEL', 'voyage-large-2-instruct'),
];

─── 8. AppServiceProvider binding ───

app/Providers/AppServiceProvider.php register() içine ekle:

// Chat provider
$this->app->bind(ChatProviderContract::class, function () {
    return match(config('ai.chat_provider')) {
        'openai' => new OpenAiChatDriver(),
        default  => new ClaudeChatDriver(),
    };
});

// Embedding provider
$this->app->bind(EmbeddingProviderContract::class, function () {
    return match(config('ai.embedding_provider')) {
        'openai'  => new OpenAiEmbeddingDriver(),
        'voyage'  => new VoyageEmbeddingDriver(),
        default   => new KeywordEmbeddingDriver(),
    };
});

Tüm use/import namespace'lerini ekle.
```

---

## ADIM 3 — Veritabanı Migration'ları

```
Aşağıdaki migration dosyalarını oluştur ve çalıştır. Her tablo için Model de oluştur.

--- chatbots tablosu ---
php artisan make:migration create_chatbots_table

Kolonlar:
- id (ulid primary key)
- name string
- api_key string unique (oluşturulurken otomatik UUID üret)
- mode enum ['ai','live','hybrid'] default 'ai'
  * ai     → sadece yapay zeka cevaplar
  * live   → sadece admin cevaplar (canlı destek)
  * hybrid → önce AI, admin isterse devralır
- system_prompt text nullable
- welcome_message string default "Merhaba! Size nasıl yardımcı olabilirim?"
- handoff_trigger_phrases json nullable
  (hybrid modda otomatik devir tetikleyen kelimeler: ["temsilci","insan","yardım istiyorum"])
- offline_message string default "Şu an çevrimdışıyız, en kısa sürede dönüş yapacağız."
- widget_color string default "#6366f1"
- widget_position enum ['bottom-right','bottom-left'] default 'bottom-right'
- widget_title string default "Asistan"
- allowed_domains json nullable
- is_active boolean default true
- owner_email string nullable
- timestamps + softDeletes

--- chatbot_sources tablosu ---
php artisan make:migration create_chatbot_sources_table

Kolonlar:
- id bigIncrements
- chatbot_id ulid foreign → chatbots.id cascade delete
- type enum ['url','pdf','text']
- title string
- content longtext nullable
- source_url string nullable
- file_path string nullable
- status enum ['pending','processing','ready','failed'] default 'pending'
- chunk_count integer default 0
- error_message text nullable
- last_synced_at timestamp nullable
- timestamps

--- chatbot_chunks tablosu (RAG vektör depolama) ---
php artisan make:migration create_chatbot_chunks_table

Kolonlar:
- id bigIncrements
- chatbot_id ulid foreign → chatbots.id cascade delete
- source_id bigint foreign → chatbot_sources.id cascade delete
- chunk_index integer
- content text
- embedding json nullable (float[] — boş kalırsa keyword search kullanılır)
- token_count integer nullable
- timestamps

--- chatbot_conversations tablosu ---
php artisan make:migration create_chatbot_conversations_table

Kolonlar:
- id bigIncrements
- chatbot_id ulid foreign → chatbots.id cascade delete
- session_id string unique (frontend'den gelen uuid)
- status enum ['open','bot','agent','closed'] default 'open'
  * open   → yeni, henüz kimse atanmamış
  * bot    → AI aktif olarak cevaplıyor
  * agent  → insan agent devreye girdi
  * closed → konuşma bitti
- visitor_ip string nullable
- visitor_ua text nullable
- visitor_name string nullable (ziyaretçi kendini tanıttıysa)
- handled_by string nullable (devr alan admin'in adı)
- unread_agent integer default 0 (admin'in okumadığı mesaj sayısı)
- message_count integer default 0
- last_message_at timestamp nullable
- timestamps

--- chatbot_messages tablosu ---
php artisan make:migration create_chatbot_messages_table

Kolonlar:
- id bigIncrements
- conversation_id bigint foreign → chatbot_conversations.id cascade delete
- chatbot_id ulid foreign → chatbots.id cascade delete
- role enum ['user','bot','agent']
  * user  → ziyaretçi
  * bot   → AI yanıtı
  * agent → admin/insan yanıtı
- content text
- is_read_by_agent boolean default false
- timestamps

--- chatbot_analytics tablosu ---
php artisan make:migration create_chatbot_analytics_table

Kolonlar:
- id bigIncrements
- chatbot_id ulid foreign → chatbots.id cascade delete
- date date
- total_conversations integer default 0
- total_messages integer default 0
- unique_visitors integer default 0
- avg_response_time_ms integer default 0
- bot_handled integer default 0
- agent_handled integer default 0
- timestamps
- unique(['chatbot_id','date'])

Model'ler:
- app/Models/Chatbot.php
  * $fillable, $casts: allowed_domains→array, handoff_trigger_phrases→array
  * api_key boot'ta otomatik Str::uuid()
  * hasMany: sources(), conversations(), chunks(), analytics(), messages()
  * Helper: isAiEnabled() → mode !== 'live'
  * Helper: isLiveEnabled() → mode !== 'ai'

- app/Models/ChatbotConversation.php
  * $fillable, belongsTo Chatbot
  * hasMany: messages() → ChatbotMessage
  * Helper: isHandledByAgent() → status === 'agent'
  * Helper: isClosed() → status === 'closed'

- app/Models/ChatbotMessage.php
  * $fillable, belongsTo ChatbotConversation, belongsTo Chatbot

- app/Models/ChatbotSource.php → $fillable, belongsTo Chatbot
- app/Models/ChatbotChunk.php → $fillable, $casts(embedding→array), belongsTo ChatbotSource, belongsTo Chatbot
- app/Models/ChatbotAnalytic.php → $fillable, belongsTo Chatbot

php artisan migrate çalıştır.
```

---

## ADIM 4 — RAG Servisi (Chunk + Embed)

```
app/Services/RagService.php dosyasını oluştur.

Constructor'da EmbeddingProviderContract inject et (DI):
public function __construct(private EmbeddingProviderContract $embedder) {}

Bu servis şu sorumlulukları üstlenir:

1. processSource(ChatbotSource $source): void
   - source type'a göre içerik çek:
     * 'url' → HTTP GET ile sayfayı çek, HTML'i markdown'a dönüştür (league/html-to-markdown)
     * 'pdf' → storage'dan dosyayı oku, smalot/pdfparser ile metin çıkar
     * 'text' → source->content'i direkt kullan
   - source->content'i güncelle (ham metin)
   - chunkText() ile parçalara böl
   - Her chunk için embedChunk() çağır
   - source->status = 'ready', chunk_count güncelle

2. chunkText(string $text, int $size, int $overlap): array
   - Metni kelime bazlı parçalara böl
   - $size kelimelik parçalar, $overlap kelime örtüşme
   - Her parça string döndür

3. embedChunk(Chatbot $chatbot, ChatbotSource $source, string $chunk, int $index): void
   - $embedding = $this->embedder->embed($chunk)
   - ChatbotChunk::create([chatbot_id, source_id, chunk_index, content, embedding, token_count])
   - NOT: KeywordEmbeddingDriver kullanılıyorsa $embedding = [] olarak kaydedilir.

4. findRelevantChunks(Chatbot $chatbot, string $query, int $limit): array
   - $queryEmbedding = $this->embedder->embed($query)
   
   EĞER $queryEmbedding boş array değilse (gerçek vektör driver):
   - Chatbot'a ait tüm chunk'ları çek (chatbot_id filtresi, embedding != null)
   - Her chunk için cosineSimilarity($queryEmbedding, $chunk->embedding) hesapla
   - En yüksek $limit chunk'ın content'ini döndür
   
   EĞER $queryEmbedding boş array ise (KeywordEmbeddingDriver fallback):
   - keywordSearch($chatbot, $query, $limit) çağır
   
   NOT: İleride pgvector'e taşınabilir.

5. private keywordSearch(Chatbot $chatbot, string $query, int $limit): array
   - Sorguyu küçük harfe çevir, kelimelere böl (stop words çıkar: ve, bir, bu, the, a, is...)
   - Her kelime için ChatbotChunk'ta LIKE '%kelime%' sorgusu yap (UNION veya orWhere)
   - Eşleşen chunk'ları skora göre sırala (kaç kelime eşleşmiş)
   - En iyi $limit chunk'ın content'ini döndür

6. private cosineSimilarity(array $a, array $b): float
   - Standart cosine similarity formülü
   - $a veya $b boşsa 0.0 döndür

7. deleteChunks(ChatbotSource $source): void
   - ChatbotChunk::where('source_id', $source->id)->delete()

RagService'i AppServiceProvider'da singleton olarak bağla.
EmbeddingProviderContract DI sayesinde otomatik inject edilir.
```

---

## ADIM 5 — Background Job: Kaynak İşleme

```
app/Jobs/ProcessChatbotSource.php oluştur.

php artisan make:job ProcessChatbotSource

Job içeriği:
- Constructor: ChatbotSource $source
- handle(RagService $rag): void
  1. $source->update(['status' => 'processing'])
  2. try:
       - Önce eski chunk'ları sil: $rag->deleteChunks($source)
       - $rag->processSource($source)
     catch (Throwable $e):
       - $source->update(['status'=>'failed', 'error_message'=>$e->getMessage()])
       - Log::error(...)
       - return
  3. $source->update(['status'=>'ready', 'last_synced_at'=>now()])

- $tries = 3
- $backoff = [30, 120, 300] (saniye)
- Queue: 'sources'

config/queue.php'de 'sources' kuyruğu için redis bağlantısı tanımla.

Queue worker komutu (development: docker, production: supervisor):
php artisan queue:work --queue=sources,default --sleep=3 --tries=3

NOT: docker-compose.yml'deki queue servisine ekle (dev). Production'da
Supervisor ile yönetilecek (ADIM 17'ye bakınız).
```

---

## ADIM 6 — Chat API Endpoint'leri (Mod-Aware)

```
app/Http/Controllers/Api/ChatController.php oluştur.

─── 1. init(string $api_key): JsonResponse ───

- Chatbot'u api_key ile bul (is_active=true), yoksa 404
- Session ID üret: Str::uuid()
- Conversation oluştur:
  * mode=ai     → status='bot'
  * mode=live   → status='open'
  * mode=hybrid → status='bot'
- visitor_ip = $request->ip(), visitor_ua = $request->userAgent()
- Dön:
  {
    session_id,
    welcome_message,
    widget_color,
    widget_title,
    widget_position,
    mode,                        // 'ai'|'live'|'hybrid' — widget davranışı için
    waiting_message: "Bir temsilci yakında yanıt verecek..."
  }

─── 2. message(Request $request, string $api_key): JsonResponse ───

Validate: session_id required|string, message required|string|max:1000
Chatbot'u bul (aktif), yoksa 404
Conversation'ı session_id ile bul, yoksa 404
Kapalı konuşmaya mesaj → 422: { error: 'Conversation is closed' }

Kullanıcı mesajını kaydet:
  ChatbotMessage::create([conversation_id, chatbot_id, role='user', content=$request->message])
  conversation->increment('message_count')
  conversation->increment('unread_agent')
  conversation->update(['last_message_at' => now()])

MOD MANTIĞI:

■ mode === 'live':
  - Hiç AI çağrısı yapma
  - Dön: { reply: null, waiting: true, session_id }
  - Widget "Temsilci bekleniyor..." gösterir ve polling başlatır

■ mode === 'ai':
  - Her zaman AI cevaplar
  - aiReply($chatbot, $conversation, $request->message) çağır
  - Dön: { reply: $aiText, waiting: false, session_id }

■ mode === 'hybrid':
  DURUM A — conversation->status === 'agent':
    - Agent devrealdı, live mod gibi davran
    - Dön: { reply: null, waiting: true, session_id }

  DURUM B — conversation->status === 'bot':
    - AI cevaplar
    - Otomatik handoff kontrolü:
      * $chatbot->handoff_trigger_phrases dolu ise:
        mesajda herhangi biri geçiyor mu? (case-insensitive str_contains)
      * Evet → conversation->update(['status'=>'open'])  (agent bekleniyor)
               Dön: { reply: $aiText, handoff_triggered: true, waiting: true, session_id }
      * Hayır → normal AI yanıtı
               Dön: { reply: $aiText, waiting: false, session_id }

  DURUM C — conversation->status === 'open':
    - Henüz agent atanmamış, AI ile devam et
    - Dön: { reply: $aiText, waiting: false, session_id }

─── private aiReply(Chatbot $chatbot, ChatbotConversation $conversation, string $userMessage): string ───

- RAG context:
  $chunks = $rag->findRelevantChunks($chatbot, $userMessage, config('chatbot.max_context_chunks'))
  $context = implode("\n\n---\n\n", $chunks)
- System prompt: $chatbot->system_prompt + "\n\nKnowledge Base:\n" + $context
- Son 10 mesajı conversation->messages()->orderBy('id')->take(20)->get()'den al
  (role: bot → 'assistant', user → 'user' — OpenAI/Claude format)
- $chatProvider = app(ChatProviderContract::class)
- $reply = $chatProvider->complete($systemPrompt, $messages, config('chatbot.max_tokens'))
- ChatbotMessage::create([..., role='bot', content=$reply])
- conversation->update(['last_message_at'=>now()])
- Analitik güncelle: ChatbotAnalytic::updateOrCreate ile bot_handled++
- return $reply

─── 3. poll(Request $request, string $api_key): JsonResponse ───

Query params: session_id required, after (son görülen message id, default 0)

- Chatbot ve conversation bul
- conversation->status === 'closed' → { closed: true }
- ChatbotMessage::where('conversation_id', ...)->where('id','>',$after)
    ->whereIn('role', ['bot','agent'])  // sadece cevapları döndür
    ->orderBy('id')->get()
- Her mesaj için: { id, role, content, created_at }
- Dön: { messages: [...], status: $conversation->status, closed: false }

Rate limit: session_id başına 20 req/dakika (polling için özel limit)

─── 4. requestHandoff(Request $request, string $api_key): JsonResponse ───

- Validate: session_id required
- Conversation'ı bul, zaten agent ise { already_assigned: true }
- conversation->update(['status' => 'open', 'unread_agent' => conversation->unread_agent + 1])
- Dön: { success: true, message: "Temsilci bağlanıyor, lütfen bekleyin." }

─── 5. Middleware ve Route'lar ───

app/Http/Middleware/ChatbotCors.php:
- OPTIONS → 200
- Headers: Access-Control-Allow-Origin: *, Methods: POST GET OPTIONS, Headers: Content-Type

routes/api.php:
Route::middleware(ChatbotCors::class)->group(function () {
    Route::post('/chat/{api_key}/init',    [ChatController::class, 'init']);
    Route::post('/chat/{api_key}',         [ChatController::class, 'message']);
    Route::get('/chat/{api_key}/poll',     [ChatController::class, 'poll']);
    Route::post('/chat/{api_key}/handoff', [ChatController::class, 'requestHandoff']);
    Route::get('/chatbot/{api_key}/widget', [WidgetController::class, 'serve']);
});

Rate limiting:
- throttle:30,1  → chat mesajları için
- throttle:20,1  → poll için (ayrı limiter)
```

---

## ADIM 7 — Widget Servisi

```
app/Http/Controllers/Api/WidgetController.php oluştur.

serve(string $api_key): Response
- Chatbot'u bul (aktif), yoksa 404
- public/widget/chatbot.js dosyasını oku
- İçinde şu placeholder'ları değiştir:
  __WIDGET_COLOR__    → $chatbot->widget_color
  __WIDGET_TITLE__    → $chatbot->widget_title
  __WIDGET_POSITION__ → $chatbot->widget_position
  __WELCOME_MESSAGE__ → $chatbot->welcome_message
  __CHATBOT_MODE__    → $chatbot->mode              ('ai'|'live'|'hybrid')
  __OFFLINE_MESSAGE__ → $chatbot->offline_message
  __API_BASE_URL__    → config('app.url') . '/api'
- Content-Type: application/javascript
- Cache-Control: public, max-age=300
- Response döndür

Route (zaten ADIM 6'da tanımlandı — burada sadece serve() implement edilir)
```

---

## ADIM 8 — Vanilla JS Widget (Mod-Aware)

```
public/widget/chatbot.js dosyasını sıfırdan oluştur.
Hiçbir external dependency yok. Tek dosya, ~450 satır. IIFE pattern: (function() { ... })();

─── Sabitler (server placeholder'ları) ───

const WIDGET_COLOR    = '__WIDGET_COLOR__';
const WIDGET_TITLE    = '__WIDGET_TITLE__';
const WIDGET_POSITION = '__WIDGET_POSITION__';  // 'bottom-right' | 'bottom-left'
const WELCOME_MESSAGE = '__WELCOME_MESSAGE__';
const CHATBOT_MODE    = '__CHATBOT_MODE__';      // 'ai' | 'live' | 'hybrid'
const OFFLINE_MESSAGE = '__OFFLINE_MESSAGE__';
const API_BASE        = '__API_BASE_URL__';
const API_KEY         = new URLSearchParams(document.currentScript.src.split('?')[1]).get('id');

─── State ───

let sessionId       = null;
let isOpen          = false;
let isLoading       = false;
let isWaiting       = false;   // true → live/hybrid agent bekleniyor
let lastMessageId   = 0;       // polling için son görülen mesaj id
let pollInterval    = null;    // setInterval referansı

─── 1. injectStyles() ───

Tüm CSS'i <style> tag'ı ile head'e enjekte et:
- Widget button: sabit konumlu, 56px daire, WIDGET_COLOR arkaplan, z-index 99999
- Chat window: 380x520px, beyaz, box-shadow, border-radius 12px
- Header: WIDGET_COLOR arkaplan, beyaz yazı, X butonu sağda
- Message bubble'lar:
  * .msg-user  → sağda, WIDGET_COLOR arkaplan, beyaz yazı
  * .msg-bot   → solda, #f3f4f6 arkaplan, koyu yazı
  * .msg-agent → solda, #e0f2fe arkaplan (açık mavi — ajanı ayırt eder)
- Bekleme göstergesi (.waiting-indicator): 3 noktalı animasyon (CSS keyframes)
- "Temsilci bağlandı" bildirimi: küçük yeşil banner
- Input alanı alt kısımda, gönder butonu
- "Temsilci iste" butonu: hybrid modda footer'da küçük link
- Responsive: mobilde 100vw/100vh
- Kapalıyken toggle button üzerinde kırmızı badge (okunmamış sayısı)

─── 2. createWidget() ───

Toggle button (#sk-toggle): chat SVG ikonu + unread badge (#sk-badge, başta hidden)
Chat window (#sk-window, başta display:none):
  * Header: WIDGET_TITLE + X butonu
  * Status bar (#sk-status, başta hidden): "Temsilci bağlandı ✓" gibi bildirimler
  * Messages area (#sk-messages): scroll edilebilir, overflow-y auto
  * Footer:
    - Hybrid modda: "Temsilci ile konuş" butonu (#sk-handoff-btn)
    - Input form (#sk-form): textarea (#sk-input) + gönder butonu
    - "Sanal Köprü" küçük branding

─── 3. initSession() ───

fetch(API_BASE + '/chat/' + API_KEY + '/init', { method: 'POST' })
sessionId = data.session_id
addMessage(WELCOME_MESSAGE, 'bot')

Eğer CHATBOT_MODE === 'live':
  addMessage(OFFLINE_MESSAGE, 'bot')  // "temsilci bekleniyor" durumu
  setWaiting(true)
  startPolling()

─── 4. sendMessage() ───

Input boşsa çıkış. isWaiting && CHATBOT_MODE==='live' → çıkış (zaten bekleniyor).
addMessage(userMsg, 'user')
isLoading = true, input disabled, loading dots göster

fetch POST /api/chat/{API_KEY} { session_id, message }

Yanıt parse:

Eğer data.reply (AI yanıtı var):
  addMessage(data.reply, 'bot')
  isLoading = false
  Eğer data.handoff_triggered:
    showStatus("Temsilci bağlanıyor...")
    setWaiting(true)
    startPolling()

Eğer data.waiting === true (live veya agent-hybrid):
  setWaiting(true)
  startPolling()  // zaten çalışmıyorsa başlat
  isLoading = false

─── 5. startPolling() / stopPolling() ───

startPolling():
  Eğer pollInterval zaten varsa return (tekrar başlatma)
  pollInterval = setInterval(doPoll, 3000)

stopPolling():
  clearInterval(pollInterval)
  pollInterval = null

doPoll():
  fetch GET /api/chat/{API_KEY}/poll?session_id={sessionId}&after={lastMessageId}
  
  Eğer data.closed:
    stopPolling()
    setWaiting(false)
    showStatus("Konuşma kapatıldı.")
    disableInput("Bu konuşma kapatıldı.")
    return
  
  Yeni mesajlar varsa (data.messages.length > 0):
    Her mesaj için addMessage(msg.content, msg.role)  // role: 'bot' veya 'agent'
    lastMessageId = son mesajın id'si
    Eğer ilk agent mesajı geldi (msg.role === 'agent'):
      showStatus("Temsilci bağlandı ✓")
      setWaiting(false)
      Eğer CHATBOT_MODE === 'live': input'u aktif et

  Eğer data.status === 'agent' && isWaiting:
    setWaiting(false)

─── 6. requestHandoff() ───

Hybrid modda "Temsilci ile konuş" butonuna tıklanınca:
fetch POST /api/chat/{API_KEY}/handoff { session_id }
showStatus("Temsilci aranıyor, lütfen bekleyin...")
setWaiting(true)
startPolling()
#sk-handoff-btn'i gizle

─── 7. addMessage(text, role) ───

role: 'user' | 'bot' | 'agent'
Uygun class'lı div oluştur
Eğer role === 'agent': prefix "Temsilci: " ekle (veya agent avatar)
Messages area'ya append, scrollIntoView()

─── 8. setWaiting(bool) ───

true: waiting-indicator göster, input placeholder = "Temsilci bekleniyor..."
false: waiting-indicator gizle, input placeholder = "Mesajınızı yazın..."

─── 9. showStatus(text) ───

#sk-status içine text yaz, göster, 4sn sonra gizle

─── Event listener'lar ───
- #sk-toggle click → toggleWidget()
- #sk-form submit → sendMessage()
- #sk-input keydown enter (shift değil) → sendMessage()
- #sk-handoff-btn click → requestHandoff()

DOM hazır olduğunda → injectStyles() + createWidget()
```

---

## ADIM 9 — Admin Panel: Dashboard

```
app/Http/Controllers/Admin/AdminDashboardController.php oluştur.

index(): View
- Tüm chatbot'ların sayısı
- Son 30 günün toplam konuşma sayısı (chatbot_analytics tablosundan)
- Son 30 günün toplam mesaj sayısı
- Aktif chatbot sayısı
- Son 7 günün günlük konuşma grafiği için veri (array: ['label'=>date, 'value'=>count])

View: resources/views/admin/dashboard.blade.php
@extends('admin-panel::layouts.app')

İçerik:
- @section('title', 'Dashboard')
- 4 adet <x-admin-panel::stat-card> bileşeni:
  * Toplam Chatbot (icon: chat-bubble)
  * Bu Ay Konuşmalar
  * Bu Ay Mesajlar
  * Aktif Botlar
- Grafik için basit HTML table (Chart.js yoksa) veya <canvas> ile Chart.js CDN'den yükle
  (chart verisi @json($chartData) ile blade'e geç)

Route güncelle:
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    // Sonraki adımlarda eklenir
});
```

---

## ADIM 10 — Admin Panel: Chatbot CRUD

```
app/Http/Controllers/Admin/ChatbotController.php oluştur (resource controller).

index(): View
- Tüm chatbot'ları listele (konuşma sayısıyla birlikte withCount)
- View: resources/views/admin/chatbots/index.blade.php
  * @extends('admin-panel::layouts.app')
  * <x-admin-panel::data-table> kullan
  * Kolonlar: Ad, API Key (kısmen maskeli), Durum, Konuşma Sayısı, Oluşturulma, İşlemler
  * İşlemler: Düzenle, Kaynaklar, Sil

create(): View
- Form view: resources/views/admin/chatbots/create.blade.php
- Alanlar:
  * name (text)
  * mode (radio group — güzel kart tasarımı):
    ◉ AI Asistan — "Yapay zeka otomatik yanıt verir"
    ○ Canlı Destek — "Siz admin panelden yanıtlarsınız"
    ○ Hibrit — "AI başlar, siz istediğinizde devralırsınız"
  * system_prompt (textarea, mode=ai/hybrid'de göster, live'da gizle — JS ile)
  * handoff_trigger_phrases (textarea, sadece mode=hybrid'de göster — her satır bir ifade)
  * welcome_message
  * offline_message
  * widget_color (color picker)
  * widget_position (select)
  * allowed_domains (textarea, her satır bir domain)

store(Request $request): RedirectResponse
- Validate:
  * name required
  * mode required|in:ai,live,hybrid
  * system_prompt nullable
  * handoff_trigger_phrases nullable
  * welcome_message required
  * offline_message required
  * widget_color required
  * widget_position in:[bottom-right,bottom-left]
  * allowed_domains nullable
- allowed_domains → satır satır array'e çevir
- handoff_trigger_phrases → satır satır array'e çevir
- Chatbot::create() — api_key model boot'ta otomatik üretilir
- redirect admin.chatbots.show ile flash mesaj

show(Chatbot $chatbot): View
- View: resources/views/admin/chatbots/show.blade.php
- Chatbot detayları + embed kodu:
  <script src="{{ url('/api/chatbot/'.$chatbot->api_key.'/widget') }}?id={{ $chatbot->api_key }}"></script>
- Kopyala butonu (JS clipboard API)

edit + update: show gibi ama düzenleme formu

destroy(Chatbot $chatbot): RedirectResponse
- $chatbot->delete() (softDelete)
- redirect ile başarı mesajı

Route ekle:
Route::resource('chatbots', ChatbotController::class)->names('admin.chatbots');
```

---

## ADIM 11 — Admin Panel: Kaynak Yönetimi

```
app/Http/Controllers/Admin/ChatbotSourceController.php oluştur.

index(Chatbot $chatbot): View
- Chatbot'a ait tüm kaynakları listele (status badge ile)
- View: resources/views/admin/sources/index.blade.php
- Tablo: Başlık, Tür, Durum (renkli badge), Chunk Sayısı, Son Sync, İşlemler
- "Kaynak Ekle" butonu → modal veya create sayfası

create(Chatbot $chatbot): View
- Form: title, type (url/pdf/text seçici), 
  * type=url → source_url input
  * type=pdf → file upload (max 10MB)
  * type=text → content textarea
- JS ile type seçimine göre ilgili alanı göster/gizle

store(Request $request, Chatbot $chatbot): RedirectResponse
- Validate: title required, type in:[url,pdf,text]
- type=url → source_url required|url validate
- type=pdf → file required|file|mimes:pdf|max:10240, storage'a kaydet (storage/app/chatbot-pdfs/)
- type=text → content required|min:50
- ChatbotSource::create()
- ProcessChatbotSource::dispatch($source) → kuyruğa gönder
- Flash: "Kaynak eklendi, işleme alındı"
- redirect sources.index'e

destroy(Chatbot $chatbot, ChatbotSource $source): RedirectResponse
- $source->delete() (chunk'lar cascade silinir)

sync(Chatbot $chatbot, ChatbotSource $source): RedirectResponse
- ProcessChatbotSource::dispatch($source)
- Flash: "Yeniden işleme alındı"

Route ekle (chatbots resource içine nested):
Route::prefix('chatbots/{chatbot}')->name('admin.chatbots.')->group(function () {
    Route::resource('sources', ChatbotSourceController::class)->names('sources');
    Route::post('sources/{source}/sync', [ChatbotSourceController::class, 'sync'])->name('sources.sync');
});
```

---

## ADIM 12 — Admin Panel: Konuşma Geçmişi

```
app/Http/Controllers/Admin/ConversationController.php oluştur.
(Bu sayfa arşiv/geçmiş içindir. Canlı inbox ADIM 12B'de ayrıca yapılır.)

index(Chatbot $chatbot): View
- Filtrelenebilir konuşma listesi (status, tarih aralığı, arama)
- withCount('messages'), orderBy last_message_at DESC, paginate(15)
- View: resources/views/admin/conversations/index.blade.php
- Tablo kolonları:
  * Session ID (kısmen maskeli)
  * Durum (renkli badge: open/bot/agent/closed)
  * Mesaj Sayısı
  * Mod (ai/live/hybrid ikonu)
  * Son Aktivite
  * Detay butonu

show(Chatbot $chatbot, ChatbotConversation $conversation): View
- messages()->orderBy('id')->get() ile mesajları çek
- View: resources/views/admin/conversations/show.blade.php
- Chat balonu görünümü:
  * .msg-user → sağda (ziyaretçi)
  * .msg-bot  → solda mavi (AI)
  * .msg-agent → solda yeşil (insan agent)
- Ziyaretçi bilgileri (IP, UA, handled_by)
- "Sil" butonu

destroy: soft delete

Route:
Route::prefix('chatbots/{chatbot}')->group(function () {
    Route::resource('conversations', ConversationController::class)
        ->only(['index','show','destroy'])
        ->names('admin.chatbots.conversations');
});
```

---

## ADIM 12B — Admin Panel: Canlı Destek Inbox

```
Bu sayfa live ve hybrid modlu chatbot'lar için gerçek zamanlı cevaplama panelidir.
Admin buradan gelen mesajları görür ve yanıtlar.

app/Http/Controllers/Admin/InboxController.php oluştur.

─── index(Chatbot $chatbot): View ───

- Aktif konuşmaları listele:
  * status IN ['open','agent'] AND konuşmanın son mesajı ziyaretçiden
  * unread_agent > 0 olanlar üste gelir (orderBy unread_agent DESC, last_message_at DESC)
  * paginate(20)
- View: resources/views/admin/inbox/index.blade.php
  * @extends('admin-panel::layouts.app')
  * Sol panel: konuşma listesi (session, ip, son mesaj önizlemesi, unread badge)
  * Sağ panel: seçili konuşmanın mesajları (show ile aynı alan)
  * Veya ayrı sayfa olarak: liste → tıkla → show

  Otomatik yenileme:
  * Sayfada JS: setInterval 5 saniyede bir konuşma listesini yenile
    (fetch GET /admin/chatbots/{chatbot}/inbox/count → unread count döner)
  * Eğer count değiştiyse sayfayı reload et veya listeyi AJAX ile güncelle

─── show(Chatbot $chatbot, ChatbotConversation $conversation): View ───

- messages()->orderBy('id')->get()
- View: resources/views/admin/inbox/show.blade.php
  * Mesaj thread'i (user/bot/agent bubble'ları)
  * Ziyaretçi bilgi paneli (sağ kenar)
  * Aksiyonlar:
    - "Devral" butonu → conversation->status='agent', handled_by=auth()->user()->name
      (status zaten 'agent' ise gizle)
    - "Kapat" butonu → conversation->status='closed'
  * Cevap formu (altta):
    - Textarea + "Gönder" butonu
    - Kısayol mesajlar (quick replies): "Teşekkürler", "Bir dakika" vb. — config'den
  * 3sn auto-refresh: setInterval ile GET /admin/.../inbox/{conv}/messages?after={lastId}
    → yeni mesaj gelince thread'e ekle (AJAX)

─── reply(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse ───

- Validate: message required|string|max:2000
- Kapalı konuşmaya cevap → 422
- ChatbotMessage::create([..., role='agent', content=$request->message])
- conversation->update(['status'=>'agent', 'unread_agent'=>0, 'last_message_at'=>now(), 'handled_by'=>auth()->user()->name ?? 'Admin'])
- return JSON: { success: true, message: { id, role, content, created_at } }
  (View'daki AJAX handler bu yanıtı alıp thread'e ekler)

─── messages(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse ───

(Admin panel polling — widget polling ile karıştırma)
- Query: after (int, default 0)
- ChatbotMessage::where('conversation_id', ...)->where('id','>',$after)->orderBy('id')->get()
- return JSON: { messages: [...] }

─── takeOver / close route'ları (POST) ───

takeOver: conversation->update(['status'=>'agent', 'handled_by'=>...])
close: conversation->update(['status'=>'closed'])
Her ikisi de JSON response dönüyor (AJAX butonu için)

─── inboxCount(Chatbot $chatbot): JsonResponse ───

- ChatbotConversation::where('chatbot_id',...)->whereIn('status',['open','agent'])->where('unread_agent','>',0)->count()
- Dön: { count: N }
- Bu endpoint sayfa yenilemeden badge güncellemek için kullanılır

─── Route'lar ───

Route::prefix('chatbots/{chatbot}/inbox')->name('admin.chatbots.inbox.')->group(function () {
    Route::get('/',                            [InboxController::class, 'index'])->name('index');
    Route::get('/count',                       [InboxController::class, 'inboxCount'])->name('count');
    Route::get('/{conversation}',              [InboxController::class, 'show'])->name('show');
    Route::post('/{conversation}/reply',       [InboxController::class, 'reply'])->name('reply');
    Route::get('/{conversation}/messages',     [InboxController::class, 'messages'])->name('messages');
    Route::post('/{conversation}/take-over',   [InboxController::class, 'takeOver'])->name('takeover');
    Route::post('/{conversation}/close',       [InboxController::class, 'close'])->name('close');
});

─── Admin panel navigasyonuna ekle ───

Chatbot'un mode değerine göre:
- mode=live veya hybrid ise: sol menüde "Gelen Kutusu" linki göster (unread count badge ile)
- mode=ai ise: "Konuşmalar" arşiv linki göster
```

---

## ADIM 13 — Admin Panel: Ayarlar ve Widget Kodu

```
app/Http/Controllers/Admin/ChatbotSettingsController.php oluştur.

edit(Chatbot $chatbot): View
- View: resources/views/admin/settings/edit.blade.php
- @extends('admin-panel::layouts.app')

Sayfa 2 bölümden oluşur:

BÖLÜM 1 — Bot Ayarları:
- name
- mode (radio group: ai / live / hybrid)
- system_prompt (textarea — mode=live ise gizle, JS ile)
- handoff_trigger_phrases (textarea — sadece mode=hybrid'de göster)
  * Açıklama: "Her satıra bir tetikleyici kelime yaz. Ziyaretçi bu kelimeleri yazınca temsilciye bağlanır."
- welcome_message
- offline_message (live/hybrid için "çevrimdışı" mesajı)
- widget_color (color input + preview dairesi)
- widget_position (radio: bottom-right / bottom-left)
- allowed_domains (textarea, her satır bir domain)
- is_active (toggle)
Kaydet butonu

BÖLÜM 2 — Widget Entegrasyon Kodu (readonly):
Başlık: "Web Sitenize Ekleyin"
Kod kutusu (readonly textarea, monospace):
<!-- Sanal Köprü Chatbot -->
<script src="{{ url('/api/chatbot/'.$chatbot->api_key.'/widget') }}?id={{ $chatbot->api_key }}"></script>

"Kopyala" butonu — JS ile clipboard'a kopyalar, "Kopyalandı!" yazısı 2sn gösterir.

API Bilgileri bölümü:
- API Key: {{ $chatbot->api_key }} (göster/gizle butonu)
- "API Key'i Yenile" butonu (AJAX POST, confirm uyarısı)

update(Request $request, Chatbot $chatbot): RedirectResponse
- Validate ve kaydet
- api_key'i regenerate eden ayrı route:
  POST /admin/chatbots/{chatbot}/regenerate-key → regenerateKey()
  - $chatbot->update(['api_key' => Str::uuid()])
  - JSON response: { api_key: yeni_key }

Route ekle:
Route::get('chatbots/{chatbot}/settings', ...)->name('admin.chatbots.settings.edit');
Route::put('chatbots/{chatbot}/settings', ...)->name('admin.chatbots.settings.update');
Route::post('chatbots/{chatbot}/regenerate-key', ...)->name('admin.chatbots.regenerate-key');
```

---

## ADIM 14 — Analitik ve Raporlama

```
app/Console/Commands/AggregateAnalytics.php oluştur.
php artisan make:command AggregateAnalytics --command=chatbot:aggregate-analytics

handle():
- Dün tarihini al: $date = now()->subDay()->toDateString()
- Her chatbot için:
  * O güne ait conversation'ları say
  * Toplam mesaj sayısını hesapla (conversations->sum('message_count'))
  * Unique session sayısı
  * ChatbotAnalytic::updateOrCreate(['chatbot_id'=>..., 'date'=>$date], [...])
- Artık bu komut günlük çalışabilir

Kernel'e (Laravel 11: routes/console.php veya bootstrap/app.php) ekle:
Schedule::command('chatbot:aggregate-analytics')->dailyAt('00:30');

Analitik view güncellemesi (ADIM 9'daki dashboard):
- Son 7 günün grafiğini ChatbotAnalytic'ten çek
- Her chatbot için analytics() hasMany ilişkisi zaten var

app/Http/Controllers/Admin/AnalyticsController.php:
index(Chatbot $chatbot): View
- Son 30 gün verisi
- Grafik: günlük konuşma + mesaj
- View: resources/views/admin/analytics/index.blade.php
- Chart.js CDN ile çizgi grafik
- Tablo: tarih bazlı özet

Route:
Route::get('chatbots/{chatbot}/analytics', [AnalyticsController::class, 'index'])->name('admin.chatbots.analytics');
```

---

## ADIM 15 — Güvenlik ve Validasyon Katmanı

```
Aşağıdaki güvenlik katmanlarını ekle:

1. app/Http/Middleware/ValidateChatbotApiKey.php
   - api_key ile Chatbot bul
   - Bulunamazsa veya is_active=false ise JSON 404 dön
   - allowed_domains dolu ise:
     * Request'in Origin veya Referer header'ından domain'i parse et
     * allowed_domains listesinde yoksa JSON 403 dön: { error: "Domain not allowed" }
   - $request->attributes->set('chatbot', $chatbot) ile sonraki middleware/controller'a geç
   - Api route'larına ekle

2. Rate Limiting (app/Providers/AppServiceProvider.php):
   RateLimiter::for('chat-api', function (Request $request) {
       $chatbot = $request->attributes->get('chatbot');
       return Limit::perMinute(30)->by($chatbot?->id . '|' . $request->ip());
   });
   Route'lara throttle:chat-api middleware ekle

3. Input sanitizasyonu (ChatController@message):
   - Message içeriğinden HTML tag'larını strip_tags ile temizle
   - max:1000 karakter kontrolü (validation'da zaten var ama double-check)

4. API Key hash'leme değil ama loglama:
   - Her chat request'ini Log::channel('chat')->info() ile logla (api_key, session_id, ip, message uzunluğu)
   - config/logging.php'e 'chat' channel ekle: daily driver, 30 gün retention

5. .env'e ek değişkenler:
   CHATBOT_RATE_LIMIT_PER_MINUTE=30
   CHATBOT_MAX_MESSAGE_LENGTH=1000
   LOG_CHAT_REQUESTS=true
```

---

## ADIM 16 — Test Suite

```
Temel feature testleri yaz:

tests/Feature/ChatApiTest.php:
- test_init_returns_session_and_welcome_message()
  * Chatbot factory ile chatbot oluştur
  * POST /api/chat/{api_key}/init
  * Assert 200, session_id mevcut, welcome_message mevcut

- test_message_returns_reply()
  * Chatbot + conversation oluştur
  * ChatProviderContract'ı mock et:
    $this->mock(ChatProviderContract::class, fn($mock) =>
        $mock->shouldReceive('complete')->once()->andReturn('Test yanıtı')
    );
  * POST /api/chat/{api_key} with {session_id, message}
  * Assert 200, reply mevcut

- test_invalid_api_key_returns_404()
  * POST /api/chat/invalid-key/init
  * Assert 404

- test_inactive_chatbot_returns_404()
  * is_active=false chatbot
  * Assert 404

- test_rate_limiting()
  * 31 istek gönder
  * 31. istekte 429 assert et

tests/Feature/RagServiceTest.php:
- test_chunk_text_splits_correctly()
  * 1000 kelimelik metin → chunk_size=500, overlap=50 → 2+ chunk
  * Her chunk max 500 kelime

- test_cosine_similarity_returns_one_for_identical_vectors()

Database factories:
- database/factories/ChatbotFactory.php (name, api_key, system_prompt, widget_color fake)
- database/factories/ChatbotSourceFactory.php
- database/factories/ChatbotConversationFactory.php

php artisan test çalıştır ve tüm testlerin geçtiğini doğrula.
```

---

## ADIM 17 — Production Deployment (VPS / Laravel Forge)

```
Docker sadece development içindir. Production'da VPS veya Laravel Forge kullanılır.

─── 1. Sunucu Gereksinimleri ───

- Ubuntu 22.04 LTS (önerilen)
- PHP 8.3 + php-fpm
- Nginx
- MySQL 8.0
- Redis
- Supervisor (queue worker ve scheduler için)
- Composer 2
- Node.js 20 + npm

Laravel Forge kullanıyorsan: tüm bunlar otomatik kurulur.
Manuel VPS için: Laravel'in resmi deployment dökümanını takip et.

─── 2. Proje Deploy ───

Git üzerinden çek:
  git clone <repo> /var/www/chatbot
  cd /var/www/chatbot

Bağımlılıkları kur:
  composer install --no-dev --optimize-autoloader
  php artisan key:generate
  php artisan migrate --force
  php artisan storage:link
  php artisan optimize  (config:cache + route:cache + view:cache)

Storage izinleri:
  chown -R www-data:www-data storage bootstrap/cache
  chmod -R 775 storage bootstrap/cache

─── 3. .env (Production) ───

APP_ENV=production
APP_DEBUG=false
APP_URL=https://siteniz.com

DB_HOST=127.0.0.1
DB_DATABASE=chatbot
DB_USERNAME=chatbot
DB_PASSWORD=<güçlü_şifre>

REDIS_HOST=127.0.0.1
QUEUE_CONNECTION=redis
CACHE_STORE=redis

AI_CHAT_PROVIDER=claude          # veya openai
ANTHROPIC_API_KEY=sk-ant-...
AI_EMBEDDING_PROVIDER=none       # openai veya voyage varsa değiştir

─── 4. Nginx Config ───

/etc/nginx/sites-available/chatbot:
server {
    listen 80;
    server_name siteniz.com;
    root /var/www/chatbot/public;
    index index.php;

    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}

SSL için Certbot:
  certbot --nginx -d siteniz.com

─── 5. Supervisor — Queue Worker ───

/etc/supervisor/conf.d/chatbot-queue.conf:
[program:chatbot-queue]
command=php /var/www/chatbot/artisan queue:work redis --queue=sources,default --sleep=3 --tries=3 --max-time=3600
directory=/var/www/chatbot
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/supervisor/chatbot-queue.log

supervisorctl reread && supervisorctl update && supervisorctl start chatbot-queue:*

─── 6. Supervisor — Scheduler ───

/etc/supervisor/conf.d/chatbot-scheduler.conf:
[program:chatbot-scheduler]
command=php /var/www/chatbot/artisan schedule:work
directory=/var/www/chatbot
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/supervisor/chatbot-scheduler.log

supervisorctl reread && supervisorctl update && supervisorctl start chatbot-scheduler

─── 7. Route Listesi Doğrulama ───

php artisan route:list çalıştır, şu route'ların hepsinin listede olduğunu doğrula:

API:
  POST   api/chat/{api_key}/init
  POST   api/chat/{api_key}
  GET    api/chat/{api_key}/poll
  POST   api/chat/{api_key}/handoff
  GET    api/chatbot/{api_key}/widget

Admin — Chatbot CRUD:
  GET    admin/
  GET    admin/chatbots
  POST   admin/chatbots
  GET    admin/chatbots/{chatbot}
  GET    admin/chatbots/{chatbot}/edit
  PUT    admin/chatbots/{chatbot}
  DELETE admin/chatbots/{chatbot}

Admin — Kaynaklar:
  GET    admin/chatbots/{chatbot}/sources
  POST   admin/chatbots/{chatbot}/sources
  POST   admin/chatbots/{chatbot}/sources/{source}/sync

Admin — Konuşma Geçmişi:
  GET    admin/chatbots/{chatbot}/conversations
  GET    admin/chatbots/{chatbot}/conversations/{conversation}

Admin — Inbox (Live/Hybrid):
  GET    admin/chatbots/{chatbot}/inbox
  GET    admin/chatbots/{chatbot}/inbox/count
  GET    admin/chatbots/{chatbot}/inbox/{conversation}
  POST   admin/chatbots/{chatbot}/inbox/{conversation}/reply
  GET    admin/chatbots/{chatbot}/inbox/{conversation}/messages
  POST   admin/chatbots/{chatbot}/inbox/{conversation}/take-over
  POST   admin/chatbots/{chatbot}/inbox/{conversation}/close

Admin — Diğer:
  GET    admin/chatbots/{chatbot}/settings
  PUT    admin/chatbots/{chatbot}/settings
  GET    admin/chatbots/{chatbot}/analytics
  POST   admin/chatbots/{chatbot}/regenerate-key

─── 8. Smoke Test (Deploy Sonrası) ───

# Widget JS serve ediliyor mu?
curl https://siteniz.com/api/chatbot/{api_key}/widget | head -5

# Init endpoint çalışıyor mu?
curl -X POST https://siteniz.com/api/chat/{api_key}/init

# Queue worker çalışıyor mu?
php artisan queue:monitor sources,default

# Scheduler çalışıyor mu?
php artisan schedule:list
```

---

## Tamamlanma Kriterleri (Definition of Done)

| # | Kriter | Kontrol |
|---|--------|---------|
| 1 | `make up` ile dev servisleri ayağa kalkar | `docker-compose ps` — all Up |
| 2 | Migration'lar hatasız çalışır | `php artisan migrate` — OK |
| 3 | Admin'de chatbot oluşturulabilir (3 mod seçeneğiyle) | `/admin` → form → kaydet |
| 4 | URL kaynağı eklenince queue işler | `chatbot_chunks` tablosunda satırlar görünür |
| 5 | **AI modu:** POST /api/chat/{key}/init + message → AI yanıtı döner | curl testi |
| 6 | **Live modu:** Mesaj gönderilince `waiting:true` döner, admin inbox'ta görünür | curl + admin panel testi |
| 7 | **Hybrid modu:** AI yanıtlar, tetikleyici kelime yazılınca status='open' olur | curl testi |
| 8 | Admin inbox'ta cevap yazılınca widget'ta görünür (polling) | Tarayıcı testi |
| 9 | Hybrid'de admin "Devral" basınca konuşma status='agent' olur | Admin panel testi |
| 10 | Widget JS embed edilince 3 modda da düzgün açılır | Tarayıcı testi |
| 11 | CORS izin verilmeyen domain → 403 | curl -H "Origin: evil.com" testi |
| 12 | Rate limit aşılınca → 429 | 31 hızlı istek testi |
| 13 | `php artisan test` — tüm testler yeşil | Test çıktısı |
| 14 | Production: Supervisor worker ve scheduler çalışıyor | `supervisorctl status` |
| 15 | Production: SSL + Nginx 200 döner | curl -I https://siteniz.com |
