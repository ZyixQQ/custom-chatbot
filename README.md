# Chatbot Platform

A self-hosted, multi-tenant chatbot platform with an embeddable web widget, live agent inbox, and multi-channel support (Web, Telegram, WhatsApp). Each customer account is fully isolated — bots, conversations, and data never cross tenant boundaries.

---

## Features

### Three Operating Modes
| Mode | Behavior |
|------|----------|
| **AI** | Every message is answered by the AI model automatically |
| **Live** | All messages go directly to a human agent via the inbox |
| **Hybrid** | AI answers by default; a trigger phrase or agent action switches to live support |

### AI Provider Architecture
- **Chat:** Claude (Anthropic) or OpenAI — swap with a single `.env` line, no code changes
- **Embedding:** OpenAI, Voyage AI, or built-in keyword fallback (no API key required)
- All providers implement `ChatProviderContract` / `EmbeddingProviderContract`

### RAG (Retrieval-Augmented Generation)
- **Source types:** URL (web page), PDF, plain text
- URL sources are fetched and converted from HTML to plain text
- PDF parsing via `smalot/pdfparser`
- Word-based chunking with configurable size and overlap
- Cosine similarity search; automatic keyword fallback when no embedding API is configured
- Background processing via Redis queue with exponential backoff (30 s → 120 s → 300 s)

### Multi-Channel Support
- **Web Widget** — embeddable with a single `<script>` tag
- **Telegram** — webhook-based; setup takes ~10 minutes
- **WhatsApp Business** — Meta webhook integration
- Agent inbox replies are automatically routed back to the originating channel

### Security
- All HTML stripped from incoming messages (XSS prevention)
- Rate limiting: 30 req/min for chat, 20 req/min for polling
- CORS with `allowed_domains` per-bot allowlist — unauthorized origins → 403
- ULID primary keys (unguessable, time-sortable)
- SoftDelete — data is retained when a bot is deleted

### Admin Panel
- Dashboard with 7-day conversation chart
- Bot CRUD with mode selector, widget appearance settings
- Knowledge source management (add URL / PDF / text, manual re-sync)
- Conversation history with filters and pagination
- Live agent inbox: AJAX messaging, Take Over / Close actions, auto-refresh
- Per-bot analytics: 30-day chart + daily breakdown table
- Bot settings: API key rotation, embed code copy, channel configuration

### Super Admin Panel
- Manage all customer accounts from a single interface
- Set per-user bot limits (`max_bots`) and allowed channels
- Suspend / unsuspend accounts
- View and delete any user's bots

---

## Architecture

```
┌─────────────────────────────────────────────────────┐
│  Vanilla JS Widget  (public/widget/chatbot.js)       │
│  <script src="/api/chatbot/{key}/widget"></script>   │
└────────────────────┬────────────────────────────────┘
                     │ HTTP
┌────────────────────▼────────────────────────────────┐
│  API Layer  (routes/api.php)                         │
│  ChatbotCors → ValidateChatbotApiKey → throttle      │
│  ChatController  │  WidgetController                 │
│                                                      │
│  Webhook Layer                                       │
│  WhatsappController  │  TelegramController           │
└────────────────────┬────────────────────────────────┘
                     │
┌────────────────────▼────────────────────────────────┐
│  ChatEngine   (app/Services/ChatEngine.php)          │
│  reply() → [$text, $msgId]                           │
│  findOrCreateConversation()                          │
│  RAG context + history + AI call + analytics         │
└────────┬───────────────────────┬────────────────────┘
         │                       │
┌────────▼──────┐     ┌──────────▼──────────┐
│ ChatProvider  │     │  EmbeddingProvider   │
│ ClaudeChat    │     │  OpenAiEmbedding     │
│ OpenAiChat    │     │  VoyageEmbedding     │
└───────────────┘     │  KeywordEmbedding    │
                      └─────────────────────┘

┌─────────────────────────────────────────────────────┐
│  ChannelSender  (app/Services/ChannelSender.php)     │
│  send() → routes reply to WhatsApp / Telegram / noop │
└─────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────┐
│  Queue  (Redis — "sources" queue)                    │
│  ProcessChatbotSource Job                            │
│  tries=3, backoff=[30, 120, 300]                     │
└─────────────────────────────────────────────────────┘
```

---

## Requirements

- Docker & Docker Compose (development)
- PHP 8.3, MySQL 8, Redis (production)

---

## Quick Start

```bash
# 1. Copy environment file
cp .env.example .env

# 2. Start containers
make up

# 3. Install dependencies and generate app key
make bash
composer install
php artisan key:generate
exit

# 4. Run migrations
make migrate
```

Application: [http://localhost:8080](http://localhost:8080)  
Admin panel: [http://localhost:8080/admin](http://localhost:8080/admin)

### Make Commands

| Command | Description |
|---------|-------------|
| `make up` | Start all containers |
| `make down` | Stop containers |
| `make bash` | Open shell in app container |
| `make migrate` | Run database migrations |
| `make fresh` | Reset and re-seed the database |
| `make queue` | Tail queue worker logs |
| `make logs` | Tail application logs |

---

## Configuration

### AI Provider (`.env`)

```env
# Chat provider: claude | openai
AI_CHAT_PROVIDER=claude
ANTHROPIC_API_KEY=sk-ant-...

# Embedding provider: openai | voyage | none (keyword fallback, no API key needed)
AI_EMBEDDING_PROVIDER=none
OPENAI_API_KEY=sk-...
VOYAGE_API_KEY=pa-...
```

### Chatbot Defaults (`config/chatbot.php`)

```php
'chunk_size'         => 500,   // max words per RAG chunk
'overlap'            => 50,    // word overlap between chunks
'max_context_chunks' => 5,     // chunks injected into the system prompt
'max_tokens'         => 1024,  // AI response token limit
'rate_limit'         => 30,    // chat API requests per minute
```

---

## Widget Integration

Copy the embed code from **Admin → Chatbot → Settings**:

```html
<script src="https://your-domain.com/api/chatbot/{API_KEY}/widget" async></script>
```

The widget fetches its own color, title, position, and mode from the server — no additional configuration required on the page.

---

## Channels

### Telegram

1. Create a bot with [@BotFather](https://t.me/BotFather) and copy the token
2. Paste the token in **Admin → Chatbot → Settings → Channels**
3. Click **Register Webhook** (one-time step)
4. Message your bot on Telegram — it responds immediately

Telegram setup takes about 10 minutes and is free.

### WhatsApp Business

1. Create a Meta Developer app with the WhatsApp product
2. Set the webhook URL to `https://your-domain.com/api/webhook/whatsapp/{CHATBOT_ID}`
3. Enter your Phone Number ID, Access Token, and Verify Token in bot settings
4. Subscribe to the `messages` webhook field

WhatsApp requires Meta business verification (1–7 days) and applies Meta's messaging fees for business-initiated conversations.

---

## API Reference

All endpoints use `api_key` in the URL path. No `Authorization` header is required.

### `POST /api/chat/{api_key}/init`
Start a new session. Returns session ID, widget configuration, and operating mode.

```json
{
  "session_id": "uuid",
  "welcome_message": "Hello! How can I help you?",
  "widget_color": "#6366f1",
  "widget_title": "Assistant",
  "widget_position": "bottom-right",
  "mode": "ai"
}
```

### `POST /api/chat/{api_key}`
Send a message.

**Request:** `{ "session_id": "uuid", "message": "Hello" }`

**Response (AI mode):** `{ "reply": "How can I help?", "waiting": false }`

**Response (Live / Hybrid handoff):** `{ "reply": null, "waiting": true }`

### `GET /api/chat/{api_key}/poll?session_id=&after=`
Poll for new messages. The widget calls this every 3 seconds.

### `POST /api/chat/{api_key}/handoff`
Request a live agent (Hybrid mode).

### `GET /api/chatbot/{api_key}/widget`
Serve the widget JS with chatbot-specific values injected.

---

## Admin Panel Routes

| Page | URL |
|------|-----|
| Dashboard | `/admin` |
| Bot list | `/admin/chatbots` |
| Create bot | `/admin/chatbots/create` |
| Knowledge sources | `/admin/chatbots/{id}/sources` |
| Conversation history | `/admin/chatbots/{id}/conversations` |
| Live inbox | `/admin/chatbots/{id}/inbox` |
| Analytics | `/admin/chatbots/{id}/analytics` |
| Settings | `/admin/chatbots/{id}/settings` |
| Super admin | `/superadmin` |

---

## Testing

```bash
docker compose exec app php artisan test
```

| Test class | Coverage |
|------------|----------|
| `ChatApiTest` | init, AI reply, live waiting, invalid key 404, inactive bot 404, closed conversation 422, polling, hybrid handoff, rate limit 429, XSS sanitization |
| `RagServiceTest` | chunk splitting, overlap, empty input, cosine similarity, keyword search, chunk deletion |

---

## Production Deployment

### Server Requirements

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

Or use the included script:

```bash
bash deploy/deploy.sh
```

### Nginx

```bash
cp deploy/nginx/chatbot.conf /etc/nginx/sites-available/chatbot
ln -s /etc/nginx/sites-available/chatbot /etc/nginx/sites-enabled/
# Edit server_name and root path, then:
certbot --nginx -d your-domain.com
nginx -t && systemctl reload nginx
```

### Supervisor (Queue Worker + Scheduler)

```bash
cp deploy/supervisor/chatbot-queue.conf /etc/supervisor/conf.d/
cp deploy/supervisor/chatbot-scheduler.conf /etc/supervisor/conf.d/
supervisorctl reread && supervisorctl update
supervisorctl start chatbot-queue:* chatbot-scheduler
```

### Production `.env`

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_HOST=127.0.0.1
DB_DATABASE=chatbot
DB_USERNAME=chatbot
DB_PASSWORD=<strong_password>

REDIS_HOST=127.0.0.1
QUEUE_CONNECTION=redis
CACHE_STORE=redis

AI_CHAT_PROVIDER=claude
ANTHROPIC_API_KEY=sk-ant-...
AI_EMBEDDING_PROVIDER=none
```

### Smoke Tests

```bash
# Widget JS is served
curl https://your-domain.com/api/chatbot/{api_key}/widget | head -3

# Init endpoint responds
curl -X POST https://your-domain.com/api/chat/{api_key}/init

# Queue worker is running
supervisorctl status

# Scheduler is registered
php artisan schedule:list
```
