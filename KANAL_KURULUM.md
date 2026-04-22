# WhatsApp & Telegram Kanal Kurulum Rehberi

Bu rehber, mevcut bir chatbota WhatsApp veya Telegram kanalı eklemeyi adım adım anlatır.
Aynı bilgi tabanı ve AI ayarları her iki kanalda da geçerlidir.

---

## TELEGRAM (Önerilen — Ücretsiz, Hızlı Kurulum)

Telegram kurulumu yaklaşık **10 dakika** sürer, herhangi bir onay süreci yoktur.

### Adım 1 — Bot Oluştur

1. Telegram'ı aç, arama çubuğuna **@BotFather** yaz ve başlat
2. `/newbot` komutunu gönder
3. Bot için bir **ad** gir (örn: `Sanal Köprü Destek`)
4. Bot için bir **kullanıcı adı** gir — sonu `bot` ile bitmeli (örn: `sanalkopru_destek_bot`)
5. BotFather sana şuna benzer bir token gönderir:

```
1234567890:AAHdqTcvCH1vGWJxfSeofSs0K67zwkpBHB
```

Bu token'ı kopyala, bir sonraki adımda lazım.

### Adım 2 — Token'ı Sisteme Gir

1. Admin paneline gir → ilgili chatbota tıkla → **Ayarlar**
2. Sayfayı aşağı kaydır → **Kanallar** bölümüne gel
3. **Telegram Bot** kutusuna BotFather'dan aldığın token'ı yapıştır
4. **Kanalları Kaydet** butonuna tıkla

### Adım 3 — Webhook'u Kaydet

> Bu adım tek seferlik yapılır. Telegram'a "mesajları şu adrese gönder" demiş olursun.

1. Ayarlar sayfasını yenile (token kaydedildikten sonra "Webhook'u Kaydet" butonu belirir)
2. **Webhook'u Kaydet** butonuna tıkla
3. `✓ Webhook kaydedildi` mesajını gör

### Adım 4 — Test Et

1. Telegram'ı aç
2. Oluşturduğun botu ara (örn: `@sanalkopru_destek_bot`)
3. `/start` yaz → bot karşılama yapmalı
4. Herhangi bir soru sor → AI yanıt vermeli

### Hibrit Mod (İsteğe Bağlı)

Chatbot **Hibrit** modda çalışıyorsa:
- Kullanıcı tetikleyici kelime yazınca (örn: "temsilci", "insan") durum `Bekliyor` olur
- Admin paneli → **Gelen Kutusu** → konuşmayı aç → **Devral**
- Yazdığın cevap kullanıcıya Telegram üzerinden iletilir

---

## WHATSAPP BUSINESS

WhatsApp kurulumu **Meta onay süreci** gerektirdiğinden daha uzun sürer (1–7 gün).
Ücretsiz değildir: her 24 saatte kullanıcı başlatılan konuşmalar ücretsiz,
işletme başlatan mesajlar için Meta'nın ücret tarifesi geçerlidir.

> **Not:** Kurulum müşteri adına yapılır. Müşterinin bir Meta Business hesabı olması gerekir.

### Ön Gereksinim

- [Meta for Developers](https://developers.facebook.com) hesabı
- Onaylanmış **Meta Business** hesabı
- WhatsApp için kayıtlı, başka hiçbir uygulamaya bağlı **olmayan** bir telefon numarası

### Adım 1 — Meta Developer Uygulaması Oluştur

1. [developers.facebook.com](https://developers.facebook.com) → **My Apps → Create App**
2. Uygulama türü: **Business** seç
3. Uygulama adını gir → Oluştur

### Adım 2 — WhatsApp Ürününü Ekle

1. Uygulama panosunda **Add Product** → **WhatsApp** → **Set Up**
2. Meta Business hesabını seç veya yeni oluştur
3. **API Setup** sayfasına gel

### Adım 3 — Gerekli Bilgileri Al

API Setup sayfasında şunlar görünür:

| Bilgi | Nerede bulunur |
|---|---|
| **Phone Number ID** | "From" alanının altında, uzun bir sayı |
| **Access Token** | "Temporary access token" (kalıcı için System User oluştur) |

> **Kalıcı Token için:** Business Settings → System Users → Admin kullanıcı oluştur → Generate Token → whatsapp_business_messaging iznini ver

### Adım 4 — Webhook Ayarla

1. Sol menüden **WhatsApp → Configuration → Webhook**
2. **Callback URL** alanına şunu gir:
   ```
   https://SITENIZ/api/webhook/whatsapp/CHATBOT_ID
   ```
   > `CHATBOT_ID` değerini Admin paneli → Ayarlar → API Bilgileri bölümündeki Chatbot ID'den alabilirsin.
   > Veya sayfayı kaydet, Kanallar bölümünde URL otomatik gösterilir.

3. **Verify Token** alanına istediğin bir kelime yaz (örn: `gizli123`)
4. **Verify and Save** butonuna tıkla

5. **Webhook Fields** bölümünde **messages** alanını abone et (Subscribe)

### Adım 5 — Bilgileri Sisteme Gir

1. Admin paneli → Chatbot → **Ayarlar → Kanallar**
2. WhatsApp bölümüne:
   - **Phone Number ID** gir
   - **Access Token** gir
   - **Verify Token** gir (Adım 4'te Meta'ya girdiğinle aynı)
3. **Kanalları Kaydet**

### Adım 6 — Test Numarasıyla Test Et

Meta, onay beklerken test için ücretsiz bir numara sağlar:

1. API Setup → **To** alanından kendi numaranı ekle (alıcı olarak)
2. **Send Message** butonuyla test mesajı gönder
3. Numaranızdan bota mesaj yaz → AI yanıt vermeli

### Adım 7 — Canlıya Geç (Onay Süreci)

Gerçek müşterilere açmak için:
1. App Review → **whatsapp_business_messaging** iznini talep et
2. Meta'nın incelemesini bekle (1–7 gün)
3. Onaylandıktan sonra gerçek numaraya geçiş yap

---

## Admin Panelinden Takip

Hangi kanaldan geldiğinden bağımsız olarak tüm konuşmalar aynı Gelen Kutusu'nda görünür.

- **Web Widget** konuşmaları → kanal rozeti: `Web Widget`
- **WhatsApp** konuşmaları → kanal rozeti: yeşil `WhatsApp`
- **Telegram** konuşmaları → kanal rozeti: mavi `Telegram`

Temsilci olarak cevap yazıldığında sistem mesajı otomatik olarak doğru kanala iletir —
WhatsApp konuşmasına verilen cevap kullanıcıya WhatsApp'tan, Telegram'a verilen cevap Telegram'dan gider.

---

## Sık Karşılaşılan Sorunlar

### Telegram bota mesaj gönderiyorum ama yanıt gelmiyor
- Webhook kaydedilmiş mi? Ayarlar sayfasından "Webhook'u Kaydet"i tekrar dene
- Sunucu HTTPS ile çalışıyor mu? Telegram webhook'u sadece HTTPS kabul eder
- Bot token doğru mu? BotFather'dan `/mybots` → bot seç → API Token ile kontrol et

### WhatsApp webhook doğrulaması başarısız
- Callback URL'de `CHATBOT_ID` doğru mu?
- Verify Token, sisteme ve Meta'ya girilen değer birebir aynı mı?
- Sunucu dışarıdan erişilebilir durumda mı? (localhost çalışmaz)

### WhatsApp mesajları 24 saat sonra gönderilemiyor
- WhatsApp'ın kuralı: işletme, kullanıcı mesaj gönderdikten sonraki 24 saat içinde
  ücretsiz yanıt verebilir. Süre dolduktan sonra Meta'nın onaylı mesaj şablonları gerekir.
  Bu sistem mesaj şablonlarını desteklemiyor, bu nedenle 24 saati geçen konuşmalarda
  yeni yanıt gönderilemez.
