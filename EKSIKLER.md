# Satılabilir Ürün İçin Eksikler

Mevcut durum: altyapı ve API hazır, widget çalışıyor.
Eksik: müşterinin ürünü kendi başına kullanabilmesi + platformun işletilebilmesi.

---

## KRİTİK — Bunlar Olmadan Ürün Gösterilemez

### 1. Auth (Kayıt / Giriş)
- Kayıt ol, giriş yap, şifremi unuttum
- E-posta doğrulama
- /admin tümüyle korumasız şu an, herkes girebilir

### 2. Multi-Tenant İzolasyon
- chatbots tablosuna user_id ekle
- Tüm admin sorgularına ->where('user_id', auth()->id())
- Bir müşteri başkasının botuna URL ile giremez (Policy/Gate)
- Şu an herkes herksin botunu görüyor

### 3. Canlı Destek Ajans Girişi
- "Devral" butonu şu an sadece 'Admin' yazıyor, gerçek kullanıcı adı yok
- Birden fazla ajans aynı inbox'a girebilmeli
- Hangi ajansın hangi konuşmayı aldığı takip edilmeli
- Ajansın çevrimiçi/çevrimdışı durumu

---

## YÜKSEK ÖNCELİK — Müşteri Bunlar Olmadan Kullanamaz

### 4. Bot Test Arayüzü (Admin Panel İçinde)
- Müşteri embed etmeden botunu test edemiyor
- Admin panel içinde "Botu Test Et" butonu + sağda mini widget önizlemesi olmalı
- Şu an test etmek için kendi sitesine embed etmek zorunda

### 5. Onboarding Akışı
- Kayıt sonrası ne yapacağını bilmiyor
- İlk bot oluşturma sihirbazı (isim → mod → kaynak ekle → embed kodu)
- Boş state ekranları ("Henüz botunuz yok")

### 6. Kaynak İşleme Hata Bildirimi
- Kaynak işleme job'u başarısız olduğunda müşteriye hiçbir geri bildirim yok
- "İşlenemedi" durumu admin panelde görünüyor ama müşteri neden başarısız olduğunu görmüyor
- Kalıcı hata durumunda e-posta bildirimi olmalı

### 7. E-posta Bildirimleri
- Live/Hybrid modda yeni konuşma başladığında ajans haberdar olmuyor
- Yeni mesaj geldiğinde e-posta (throttle: max 1 mail/5 dakika)
- Müşteri bildirim tercihlerini ayarlayabilmeli

### 8. Super Admin Paneli (Platform Sahibi İçin)
- Tüm müşterileri, botları, kullanım istatistiklerini görecek bir panel yok
- Müşteri hesabını askıya alma / silme
- Genel platform istatistikleri
- Şu an platform sahibi kendi ürününü yönetemiyor

---

## ORTA ÖNCELİK — Satış Sürecinde Sorulacak Şeyler

### 9. Plan / Kota Sistemi
- Sınırsız bot, kaynak, mesaj = kontrol edilemeyen maliyet
- Plan bazlı limitler (bot sayısı, mesaj/ay, kaynak sayısı)
- Limit aşılınca uyarı + upgrade yönlendirmesi

### 10. Domain Allowlist Zorunluluğu
- allowed_domains boş bırakılınca API key'i herkes kullanabilir
- Onboarding'de zorunlu hale getir
- Boşsa admin panelde uyarı göster

### 11. Kaynak Otomatik Yenileme
- URL kaynakları içerik değişince güncellenmez
- "Her X saatte bir yenile" seçeneği (cron job ile)
- Son güncelleme zamanı göster

### 12. Konuşma / Mesaj Dışa Aktarma
- Müşteri konuşma geçmişini indiremez
- CSV veya PDF export

### 13. Bot Silme Uyarısı
- Bot silinince embed kodu kullanan site bozuluyor, uyarı yok
- "Embed kodunu kaldırdınız mı?" onay adımı

---

## GÜVENLİK EKSİKLERİ

### 14. PDF Yükleme Doğrulaması
- Yüklenen dosyanın gerçekten PDF olduğu doğrulanmıyor
- Dosya boyutu kontrolü yeterli değil
- Zararlı dosya yüklenebilir

### 15. Bot Yanıtında XSS
- AI'dan gelen yanıt widget'ta render edilirken escHtml() var
- Admin inbox'ta agent yanıtı render edilirken kontrol edilmeli

### 16. Rate Limiting Müşteri Bazlı Değil
- Şu an rate limit IP bazlı, plan bazlı değil
- Pro müşteri daha yüksek limit almalı

---

## KULLANICI DENEYİMİ EKSİKLERİ

### 17. Yazıyor... Göstergesi
- Widget'ta bot/ajans yazarken "..." animasyonu yok
- Kullanıcı cevap gelip gelmediğini bilmiyor

### 18. Oturum Sürekliliği
- Kullanıcı tarayıcıyı kapatıp açınca konuşma kayboluyor
- session_id localStorage'da saklanmalı

### 19. Widget Özelleştirme
- Sadece renk, başlık, pozisyon değiştirilebiliyor
- Logo/avatar yükleme yok
- "Powered by" kaldırma seçeneği yok (premium özellik olabilir)

### 20. Mobil Uyumluluk
- Admin panel Tailwind ile yapıldı ama mobil test edilmedi
- Inbox sayfası özellikle mobilde sorunlu olabilir

---

## Öncelik Özeti

| Öncelik | Eksik | Tahmini Süre |
|---------|-------|-------------|
| KRİTİK | Auth | 1 gün |
| KRİTİK | Multi-tenant izolasyon | 1 gün |
| KRİTİK | Ajans girişi / multi-agent | 2 gün |
| YÜKSEK | Bot test arayüzü | 1 gün |
| YÜKSEK | Onboarding | 2 gün |
| YÜKSEK | Kaynak hata bildirimi | yarım gün |
| YÜKSEK | E-posta bildirimleri | 1 gün |
| YÜKSEK | Super admin paneli | 2 gün |
| ORTA | Plan / kota sistemi | 3 gün |
| ORTA | Domain allowlist zorunluluğu | yarım gün |
| ORTA | Kaynak otomatik yenileme | 1 gün |
| ORTA | Dışa aktarma | 1 gün |
| GÜVENLİK | PDF doğrulama | yarım gün |
| GÜVENLİK | Rate limit plan bazlı | 1 gün |
| UX | Yazıyor göstergesi | yarım gün |
| UX | Oturum sürekliliği | yarım gün |
| UX | Widget özelleştirme | 1 gün |

**Kritik 3 eksik:** ~4 gün
**Yüksek öncelikli 5 eksik:** ~6-7 gün
**Toplam MVP için:** ~10-12 gün iş günü

---

## Mevcut Olanlar (Bunlar Tamam)

- Widget (vanilla JS, embed edilebilir)
- AI / Live / Hybrid mod sistemi
- RAG pipeline (URL / PDF / metin)
- Kaynak eğitme altyapısı
- Canlı destek inbox (tek ajans)
- Konuşma geçmişi görüntüleme
- Analitik (30 günlük)
- API rate limiting (IP bazlı)
- CORS + domain allowlist altyapısı
- Docker geliştirme ortamı
- 19 otomatik test
