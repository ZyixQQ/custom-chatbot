# Manuel Test Rehberi

Bu dosya sisteme ne eklendiğini ve her özelliği nasıl test edeceğini adım adım açıklar.

---

## 1. Kayıt ve Giriş

**Ne yapıyor:** Yeni kullanıcı kaydı, e-posta doğrulama, giriş/çıkış.

**Test:**
1. `http://localhost:8080/register` → ad, e-posta, şifre gir → "Kayıt ol"
2. Kayıt sonrası **Chatbot Oluştur** sayfasına yönlendirmeli (dashboard değil)
3. `http://localhost:8080/login` ile giriş yap
4. `http://localhost:8080/logout` ile çıkış yap

---

## 2. Chatbot Oluşturma (Müşteri Paneli)

**Ne yapıyor:** Her kullanıcı kendi chatbotlarını oluşturur, başkasınının botuna erişemez (multi-tenant).

**Test:**
1. Giriş yap → sol menüden **Chatbotlar** → **Yeni Chatbot**
2. Ad, mod (AI/Canlı/Hibrit), karşılama mesajı, renk gir → Kaydet
3. Oluşan bota tıkla → **Ayarlar** sekmesine git → API Key görünmeli
4. Farklı bir kullanıcıyla giriş yap → 1. kullanıcının botunun URL'sine git → 403 almalısın

---

## 3. Bot Eğitimi — Kaynak Ekleme

**Ne yapıyor:** Botun bilgi tabanını URL, PDF veya metin ile beslersin.

**Test:**
1. Bir bota gir → **Kaynaklar** → **Kaynak Ekle**
2. **URL** seç → herhangi bir URL gir → "Otomatik Yenileme" dropdown'dan "Her gün" seç → Ekle
3. **Metin** seç → 50+ karakter metin yaz → Ekle
4. **PDF** seç → bir PDF yükle (sahte uzantı denersen ret almalısın)
5. Kaynakların durumu: `pending` → `processing` → `ready` olmalı (queue çalışıyorsa)

**Plan limiti testi:**
- Free plan: 3 kaynaktan fazla eklenince hata mesajı çıkmalı

---

## 4. Bot Ayarları

**Ne yapıyor:** Widget rengi, başlık, logo, "Powered by" gibi görsel ayarlar; izin verilen domainler.

**Test:**
1. Bir bot → **Ayarlar** → formu doldur:
   - **Avatar URL:** bir resim URL'si gir (ör. `https://placekitten.com/40/40`)
   - **"Powered by" yazısını göster** kutusunu işaretle/kaldır
2. Kaydet → sayfada başarı mesajı çıkmalı
3. Aynı sayfada **API Key'i Yenile** → onay iste → key değişmeli, embed kodu güncellenmeli

---

## 5. Widget Embed Kodu

**Ne yapıyor:** Kodu web sitenize yapıştırınca chatbot çalışır.

**Test:**
1. Ayarlar sayfasındaki embed kodunu kopyala
2. Bilgisayarında boş bir `test.html` dosyası oluştur, embed kodunu `</body>` öncesine yapıştır
3. Dosyayı tarayıcıda aç → sağ altta chat butonu çıkmalı
4. Tıkla → widget açılmalı, karşılama mesajı gelmelİ
5. Bir mesaj gönder → bot yanıt vermeli (AI modundaysa)
6. Sayfayı yenile → önceki konuşma devam etmeli (localStorage)

**Test sayfası (Alternatif):** `http://localhost:8080/admin/chatbots/{CHATBOT_ID}/test`

---

## 6. Canlı Destek ve Hibrit Mod (Inbox)

**Ne yapıyor:** Ziyaretçi mesaj gönderir, admin panelinden temsilci yanıt verir.

**Test için bot modu "Canlı Destek" veya "Hibrit" olmalı.**

### Ziyaretçi tarafı:
1. Widget'ı aç → mesaj gönder → "Temsilci bekleniyor..." görünmeli
2. (Hibrit mod) "Temsilci ile konuş" butonuna tıkla

### Admin tarafı:
1. `http://localhost:8080/admin/chatbots/{ID}/inbox` → konuşma listesi
2. Konuşmaya tıkla → mesajları gör
3. **Devral** butonuna tıkla → konuşma sana atanmalı
4. Yanıt kutusuna yaz → Gönder → widget'ta mesaj görünmeli
5. **Kapat** butonuna tıkla → konuşma kapanmalı, widget "kapatıldı" mesajı vermeli

---

## 7. Bildirim Tercihleri

**Ne yapıyor:** Yeni konuşma veya mesajda e-posta bildirimi gönderir.

**Test:**
1. Sol menüden **Bildirimler** → tercihleri aç/kapat → Kaydet
2. Queue çalışıyorsa (`php artisan queue:work`) widget'tan mesaj gönder → e-posta gelmeli

---

## 8. Konuşma Geçmişi ve CSV İndirme

**Ne yapıyor:** Tüm konuşmaları filtreler ve dışa aktarır.

**Test:**
1. Bir bot → **Konuşmalar** → filtrele (durum, tarih aralığı)
2. Sağ üstteki **CSV İndir** butonuna tıkla → `.csv` dosyası inmeli
3. Dosyayı Excel/Numbers'ta aç → konuşma + mesajlar satır satır görünmeli

---

## 9. Analitik

**Ne yapıyor:** Günlük konuşma/mesaj sayılarını grafik olarak gösterir.

**Test:**
1. Bir bot → **Analitik** → grafik görünmeli
2. Dashboard → plan kullanım çubuğu görünmeli (kaç bot / limitin kaçı)

---

## 10. Super Admin Paneli

**Ne yapıyor:** Platform sahibi tüm kullanıcıları yönetir, plan atar, kullanıcı askıya alır.

**Önce kullanıcıya admin yetkisi vermek gerekir:**
```bash
# Docker container içinde:
docker compose exec app bash -c "php artisan tinker --execute=\"App\\Models\\User::where('email','SENIN_EMAILIN')->update(['is_admin'=>true]);\""
```

**Test:**
1. Admin yetkili kullanıcıyla giriş yap → sol menüde **Super Admin** linki çıkmalı
2. `http://localhost:8080/superadmin` → platform istatistikleri
3. `http://localhost:8080/superadmin/users` → kullanıcı listesi
4. Plan dropdown'dan değiştir → otomatik kaydedilmeli
5. **Askıya Al** butonuna tıkla → kullanıcı soluk görünmeli
6. Admin olmayan bir kullanıcıyla `/superadmin`'e git → 403 almalısın

---

## 11. Plan/Kota Limitleri

**Ne yapıyor:** Free plan: 1 bot, 3 kaynak. Limiti geçince hata verir.

**Test:**
1. Free kullanıcıyla 2. chatbot oluşturmaya çalış → "Plan limitinize ulaştınız" hatası
2. Super admin panelinden planı "Starter"a yükselt → 3 bot oluşturabilmeli
3. Dashboard'da kullanım çubuğu %80+ olunca sarı "Limit dolmak üzere" uyarısı çıkmalı

---

## 12. Kaynak Otomatik Yenileme

**Ne yapıyor:** URL kaynaklarını belirlenen aralıkta otomatik yeniler.

**Test:**
1. URL kaynağı eklerken "Otomatik Yenileme" → "Her 6 saatte bir" seç
2. Veritabanında `refresh_hours = 6` olarak kayıt olmalı
3. Scheduler çalışıyorsa (`php artisan schedule:run`) 6 saat sonra kaynak tekrar işleme alınır

---

## Hızlı Hata Kontrol Listesi

| Test | Beklenen Sonuç |
|------|----------------|
| Başkasının botu URL'si | 403 Forbidden |
| API key olmadan widget | `/* chatbot not found */` |
| 1000+ karakter mesaj | 422 validation error |
| PDF olmayan dosya PDF alanına | 422 Geçersiz dosya türü |
| Kapalı konuşmaya mesaj | 422 Conversation is closed |
| Rate limit (30+ istek/dk) | 429 Too Many Requests |
| `/superadmin` normal kullanıcıyla | 403 Forbidden |

---

## Önemli URL'ler

| Sayfa | URL |
|-------|-----|
| Dashboard | `http://localhost:8080/admin` |
| Chatbot listesi | `http://localhost:8080/admin/chatbots` |
| Super Admin | `http://localhost:8080/superadmin` |
| Profil | `http://localhost:8080/profile` |
| Bildirimler | `http://localhost:8080/admin/notifications` |
