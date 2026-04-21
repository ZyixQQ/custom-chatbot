# Chatbot — Multi-Tenant AI Asistan

Embed edilebilir, çok kiracılı chatbot platformu. Her chatbot bağımsız API key ile izole çalışır; AI, Live ve Hybrid olmak üzere üç mod destekler.

---

## İçindekiler

- [Özellikler](#özellikler)
- [Mimari](#mimari)
- [Kurulum](#kurulum)
- [Yapılandırma](#yapılandırma)
- [Widget Entegrasyonu](#widget-entegrasyonu)
- [API Referansı](#api-referansı)
- [Admin Panel](#admin-panel)
- [Test](#test)
- [Production Deployment](#production-deployment)

---

## Özellikler

### Chatbot Modları
| Mod | Davranış |
|-----|----------|
| **AI** | Her mesaja yapay zeka yanıtlar, insan müdahalesi olmaz |
| **Live** | Tüm mesajlar doğrudan insan temsilciye iletilir |
| **Hybrid** | AI yanıtlar; tetikleyici kelime yazılınca temsilciye aktarır |

### AI Provider Mimarisi
- **Chat:** Claude (Anthropic) veya OpenAI — `.env`'de tek satır değiştirince geçiş
- **Embedding:** OpenAI, Voyage AI veya Keyword (API key olmadan çalışan fallback)
- Tüm providerlar `ChatProviderContract` / `EmbeddingProviderContract` arayüzünü uygular

### RAG (Retrieval Augmented Generation)
- **Kaynak türleri:** URL (web sayfası), PDF, düz metin
- URL kaynaklarında HTML → metin dönüşümü (html2text)
- PDF parsing (smalot/pdfparser)
- Kelime bazlı chunking, overlap desteği (`chunk_size`, `overlap` config ile ayarlanır)
- Cosine similarity ile semantik arama; API key yoksa otomatik keyword fallback
- Kaynak işleme background job ile çalışır (Redis queue, `sources` kuyruğu)
- Job retry backoff: 30s → 120s → 300s

### Multi-Tenant İzolasyon
- Her tablo `chatbot_id` foreign key taşır
- API erişimi benzersiz UUID `api_key` ile yapılır
- `allowed_domains` JSON alanı ile domain allowlist — izin verilmeyen Origin → 403

### Güvenlik
- `<script>` ve `<style>` tag içeriği + tüm HTML tamamen temizlenir
- Rate limiting: chat-api 30 req/min, polling 20 req/min
- CORS middleware: OPTIONS preflight otomatik yanıtlanır
- ULID primary key (tahmin edilemez, sıralı)
- SoftDelete — chatbot silinince verisi korunur

### Vanilla JS Widget
- Sıfır bağımlılık, ~450 satır IIFE
- Placeholder injection ile her chatbot kendi rengini/başlığını/pozisyonunu alır
- XSS koruması (`escHtml` fonksiyonu)
- 3 saniyelik polling ile canlı mesaj güncellemesi
- Okunmamış mesaj sayacı

### Admin Panel
- Tailwind CSS CDN + Chart.js CDN (build adımı yok)
- Dashboard: toplam bot / konuşma / mesaj / aktif oturum istatistikleri + 7 günlük grafik
- Chatbot CRUD: mod seçici, renk/pozisyon/başlık widget ayarları
- Kaynak yönetimi: URL/PDF/metin ekleme, manuel yeniden işleme
- Konuşma geçmişi: filtreleme, sayfalama
- Inbox (Live/Hybrid): AJAX mesajlaşma, Devral / Kapat aksiyonları
- Analitik: 30 günlük çift çizgi grafik + günlük tablo
- Ayarlar: API key göster/gizle + tek tıkla yenile, embed kod kopyalama

### Loglama & Analitik
- Chat istekleri `logs/chat.log` kanalına yazılır (IP maskeleme, daily, 30 gün)
- `chatbot:aggregate-analytics` komutu gece 00:30'da çalışır
- `chatbot_analytics` tablosu: mesaj sayısı, konuşma sayısı, handoff sayısı (chatbot_id + date unique)

---

## Mimari

```
┌─────────────────────────────────────────────────────┐
│  Vanilla JS Widget (public/widget/chatbot.js)        │
│  <script src="/api/chatbot/{key}/widget"></script>   │
└────────────────────┬────────────────────────────────┘
                     │ HTTP
┌────────────────────▼────────────────────────────────┐
│  API Layer (routes/api.php)                          │
│  ChatbotCors → ValidateChatbotApiKey → throttle      │
│  ChatController  │  WidgetController                 │
└────────────────────┬────────────────────────────────┘
                     │
┌────────────────────▼────────────────────────────────┐
│  RagService                                          │
│  findRelevantChunks() → cosineSimilarity / keyword   │
│  processSource() → chunkText() → embedChunk()        │
└────────────────────┬────────────────────────────────┘
                     │
        ┌────────────┴────────────┐
        ▼                         ▼
┌───────────────┐        ┌────────────────────┐
│ ChatProvider  │        │ EmbeddingProvider  │
│ ClaudeChat    │        │ OpenAiEmbedding    │
│ OpenAiChat    │        │ VoyageEmbedding    │
└───────────────┘        │ KeywordEmbedding   │
                         └────────────────────┘

┌─────────────────────────────────────────────────────┐
│  Queue (Redis — sources kuyruğu)                     │
│  ProcessChatbotSource Job                            │
│  tries=3, backoff=[30,120,300]                       │
└─────────────────────────────────────────────────────┘
```

---

## Kurulum

### Gereksinimler
- Docker & Docker Compose

### Adımlar

```bash
# 1. Ortam dosyasını oluştur
cp .env.example .env

# 2. Container'ları başlat
make up

# 3. Bağımlılıkları kur ve uygulama anahtarı oluştur
make bash
composer install
php artisan key:generate
exit

# 4. Migration'ları çalıştır
make migrate
```

Uygulama: http://localhost:8080  
Admin Panel: http://localhost:8080/admin

### Make Komutları

| Komut | Açıklama |
|-------|----------|
| `make up` | Tüm container'ları başlat |
| `make down` | Container'ları durdur |
| `make bash` | App container'a bağlan |
| `make migrate` | Migration'ları çalıştır |
| `make fresh` | DB'yi sıfırla |
| `make queue` | Queue worker loglarını izle |
| `make logs` | Uygulama loglarını izle |

---

## Yapılandırma

### AI Provider

`.env` dosyasında:

```env
# Chat provider: claude | openai
AI_CHAT_PROVIDER=claude
ANTHROPIC_API_KEY=sk-ant-...

# Embedding provider: openai | voyage | none (keyword fallback)
AI_EMBEDDING_PROVIDER=none
OPENAI_API_KEY=sk-...
VOYAGE_API_KEY=pa-...
```

### Chatbot Ayarları (`config/chatbot.php`)

```php
'chunk_size'         => 500,   // chunk başına maksimum kelime
'overlap'            => 50,    // chunk'lar arası örtüşme (kelime)
'max_context_chunks' => 5,     // RAG'dan alınacak chunk sayısı
'max_tokens'         => 1024,  // AI yanıt token limiti
'rate_limit'         => 30,    // chat-api istek/dakika
'log_chat_requests'  => true,  // chat loglaması
```

---

## Widget Entegrasyonu

Admin Paneli → Chatbot → Ayarlar sayfasından embed kodu kopyalanır:

```html
<script src="https://siteniz.com/api/chatbot/{API_KEY}/widget" async></script>
```

Widget otomatik olarak chatbot rengini, başlığını ve konumunu çeker. Ek yapılandırma gerekmez.

---

## API Referansı

Tüm endpoint'ler `Authorization` header gerektirmez; `api_key` URL parametresidir.

### POST `/api/chat/{api_key}/init`
Yeni oturum başlatır.

**Response:**
```json
{
  "session_id": "uuid",
  "welcome_message": "Merhaba!",
  "widget_color": "#3B82F6",
  "widget_title": "Asistan",
  "widget_position": "bottom-right",
  "mode": "ai",
  "waiting_message": "Bir temsilci yakında yanıt verecek..."
}
```

### POST `/api/chat/{api_key}`
Mesaj gönderir.

**Request:**
```json
{ "session_id": "uuid", "message": "Merhaba" }
```

**Response (AI modu):**
```json
{ "reply": "Size nasıl yardımcı olabilirim?", "waiting": false, "session_id": "uuid" }
```

**Response (Live / Hybrid handoff):**
```json
{ "reply": null, "waiting": true, "handoff_triggered": true, "session_id": "uuid" }
```

### GET `/api/chat/{api_key}/poll?session_id=&after=`
Yeni mesajları çeker (widget 3 sn'de bir polling yapar).

### POST `/api/chat/{api_key}/handoff`
Manuel temsilci talebi başlatır (Hybrid mod).

### GET `/api/chatbot/{api_key}/widget`
Widget JS dosyasını placeholder injection ile serve eder.

---

## Admin Panel

| Sayfa | URL |
|-------|-----|
| Dashboard | `/admin` |
| Chatbot Listesi | `/admin/chatbots` |
| Yeni Chatbot | `/admin/chatbots/create` |
| Kaynaklar | `/admin/chatbots/{id}/sources` |
| Konuşma Geçmişi | `/admin/chatbots/{id}/conversations` |
| Inbox (Live/Hybrid) | `/admin/chatbots/{id}/inbox` |
| Analitik | `/admin/chatbots/{id}/analytics` |
| Ayarlar | `/admin/chatbots/{id}/settings` |

---

## Test

```bash
# Otomatik testleri çalıştır (Docker içinde)
docker compose exec app php artisan test
```

**Test kapsamı:**

| Test | Açıklama |
|------|----------|
| `ChatApiTest` | init, AI yanıtı, live bekleme, geçersiz key 404, pasif bot 404, kapalı konuşma 422, polling, hybrid handoff, rate limit 429, XSS temizleme |
| `RagServiceTest` | chunkText bölme, overlap paylaşımı, boş girdi, cosine similarity (özdeş/dik/boş), keyword search, deleteChunks |

**Manuel test kontrol listesi:**

```
[ ] make up → docker compose ps: tüm servisler Up
[ ] make migrate → hatasız tamamlanır
[ ] Admin'de "AI" modda chatbot oluştur
[ ] URL kaynağı ekle → chatbot_chunks tablosunda satırlar görünür
[ ] Widget embed et, AI'a mesaj gönder → yanıt döner
[ ] "Live" modda mesaj gönder → waiting:true, admin inbox'ta görünür
[ ] Admin inbox'tan yanıt yaz → widget'ta polling ile görünür
[ ] "Hybrid" modda tetikleyici kelime yaz → status='open' olur
[ ] Admin inbox → "Devral" → status='agent' olur
[ ] Farklı domaindan istek → 403 (allowed_domains allowlist testi)
[ ] 31 hızlı istek → 429 rate limit
[ ] <script> içeren mesaj gönder → DB'de temiz metin saklanır
[ ] php artisan test → 19/19 yeşil
```

---

## Production Deployment

### Sunucu Gereksinimleri
- Ubuntu 22.04 LTS
- PHP 8.3 + php-fpm, Nginx, MySQL 8.0, Redis, Supervisor, Composer 2

### Deploy

```bash
git clone <repo> /var/www/chatbot
cd /var/www/chatbot
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

Veya `deploy/deploy.sh` ile otomatik deploy:

```bash
bash deploy/deploy.sh
```

### Nginx

```bash
cp deploy/nginx/chatbot.conf /etc/nginx/sites-available/chatbot
ln -s /etc/nginx/sites-available/chatbot /etc/nginx/sites-enabled/
# server_name ve root yolunu düzenle
certbot --nginx -d siteniz.com
nginx -t && systemctl reload nginx
```

### Supervisor

```bash
cp deploy/supervisor/chatbot-queue.conf /etc/supervisor/conf.d/
cp deploy/supervisor/chatbot-scheduler.conf /etc/supervisor/conf.d/
supervisorctl reread && supervisorctl update
supervisorctl start chatbot-queue:* chatbot-scheduler
```

### Smoke Test

```bash
# Widget JS çalışıyor mu?
curl https://siteniz.com/api/chatbot/{api_key}/widget | head -3

# Init endpoint çalışıyor mu?
curl -X POST https://siteniz.com/api/chat/{api_key}/init

# Queue worker aktif mi?
supervisorctl status

# Scheduler aktif mi?
php artisan schedule:list
```

### Production `.env`

```env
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

AI_CHAT_PROVIDER=claude
ANTHROPIC_API_KEY=sk-ant-...
AI_EMBEDDING_PROVIDER=none
```
