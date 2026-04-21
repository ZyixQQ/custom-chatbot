# Chatbot / AI Asistan Modülü

Multi-tenant, embed edilebilir chatbot paketi. Her müşteri kendi API key'iyle bağımsız çalışır.

## Başlangıç Adımları

### 1. Ortam dosyasını oluştur
```bash
cp .env.example .env
```

### 2. Container'ları başlat
```bash
make up
```

### 3. Bağımlılıkları kur ve uygulama anahtarını oluştur
```bash
make bash
composer install
php artisan key:generate
exit
```

### 4. Veritabanı migration'larını çalıştır
```bash
make migrate
```

## Kullanışlı Komutlar

| Komut | Açıklama |
|-------|----------|
| `make up` | Container'ları başlat |
| `make down` | Container'ları durdur |
| `make bash` | App container'a bash ile bağlan |
| `make migrate` | Migration'ları çalıştır |
| `make fresh` | Veritabanını sıfırla ve seed et |
| `make queue` | Queue worker başlat |
| `make logs` | App loglarını izle |

## Erişim

- **Uygulama:** http://localhost:8080
- **Admin Panel:** http://localhost:8080/admin

## AI Provider Değiştirme

`.env` dosyasında:
```
AI_CHAT_PROVIDER=claude   # veya: openai
```
Tek satır değişikliği yeterli, kod değişmez.

## admin-panel Paketi

`sanalkopru/admin-panel` private bir repo'dur. SSH erişimi kurulduktan sonra:
```bash
make bash
composer require sanalkopru/admin-panel
php artisan vendor:publish --tag=admin-panel-views
```
