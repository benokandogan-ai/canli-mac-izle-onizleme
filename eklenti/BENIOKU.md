# S Sport Plus – Canlı Maç İzle eklentisi

Bu eklenti /canli-mac-izle/ sayfasını yeni tasarımla gösterir. Kurulduktan sonra sayfa için günlük bir işlem yapmanız gerekmez.

## Kurulum
1. WordPress yönetim panelinde **Eklentiler → Yeni Ekle → Eklenti Yükle** yolunu izleyin, `ssp-canli-mac-izle.zip` dosyasını seçip **Etkinleştir**'e basın.
2. Hepsi bu kadar. Eklenti, `canli-mac-izle` adresli mevcut sayfayı otomatik olarak tanır. Sayfanın URL'si, temanın menüsü, footer'ı, çerez bandı ve analitik kodları aynen kalır.
3. Yoast panelinde sayfanın title ve açıklamasını güncellemenizi öneririz:
   - **SEO başlığı:** `Canlı Maç İzle: Bugünün Maçları, TRT Spor ve S Sport | S Sport Plus`
   - **Meta açıklama:** `Bugün hangi maç hangi kanalda? EuroLeague, LaLiga, Serie A, NBA ve UFC ile TRT Spor, TRT Spor Yıldız, S Sport ve Eurosport yayınlarını S Sport Plus'ta canlı izle. Maç özetleri burada.`

Eklentiyi devre dışı bıraktığınızda sayfa eski hâline döner. Sayfa içeriği silinmez.

## Neler otomatik güncellenir?
| Bölüm | Kaynak | Yenilenme |
|---|---|---|
| Bugünün maçları, kanal filtresi, "Sıradaki maçlar", kanal rehberi, "bugün N canlı maç" | Sitenin kendi `/yayin-akisi/` sayfası | 15 dakikada bir |
| Maç özetleri ve son canlı yayın | S Sport Plus YouTube kanalı (RSS) | 30 dakikada bir |
| "Yayında" ve "Bitti" etiketleri | Ziyaretçinin tarayıcısı, Türkiye saatine göre | Her dakika |

- Yayın akışı sayfası güncellendiğinde bu sayfa da kendiliğinden güncellenir.
- Gün değiştiğinde yeni günün maçları kendiliğinden görünür.
- **Önbellek eklentisi veya Cloudflare** sayfayı günlerce saklasa bile sorun olmaz. Ziyaretçinin tarayıcısı sayfanın eski güne ait olduğunu fark eder ve güncel listeyi `/wp-json/ssp-cmi/v1/bugun` adresinden çeker.
- **Kaynak geçici olarak çökerse** sayfa boş kalmaz, son başarılı veri gösterilir. Hiç veri yoksa "Yayın akışı şu an yüklenemedi" mesajıyla yayın akışı sayfasına link verilir.
- **Hemen yenilemek isterseniz:** Yönetici olarak sayfayı açın ve üst çubuktaki **"Akışı ve özetleri yenile"** butonuna basın.

## Elle değiştirmek isterseniz (nadiren gerekir)
Tüm bu değişiklikler `inc/config.php` dosyasında yapılır:
- **SSS soruları:** `ssp_cmi_faq()`. Burada yapılan değişiklik sayfadaki SSS'ye ve Google'daki FAQ şemasına aynı anda yansır.
- **Kanal rehberindeki spor kanalları:** `ssp_cmi_sport_channels()`. TRT Spor Yıldız için ayrı bir canlı izle sayfası açılırsa, buradaki `/canli-tv/` linkini o sayfanın adresiyle değiştirin.
- **"Canlı TV" bölümündeki kanal listesi:** `ssp_cmi_tv_groups()`

## Geliştirici notları
- Eklenti, yayın akışını `/yayin-akisi/` HTML'inden okur. Temanın bu veriyi doğrudan veren bir fonksiyonu varsa, `ssp_cmi_schedule_items` filtresiyle o fonksiyona bağlanabilir. Bu daha hızlı ve sağlamdır. Dönmesi gereken biçim:
  `[['date'=>'20261216','start'=>'20:00','name'=>'Beşiktaş Fuzul – Olimpia Milano','cat'=>'EuroLeague','ch'=>['S Sport']], ...]`
- WAF veya Cloudflare, sunucunun kendi sitesine yaptığı istekleri engellerse aynı filtre kullanılabilir.
- Gerekirse şu sabitler `wp-config.php` içinde değiştirilebilir: `SSP_CMI_PAGE_SLUG`, `SSP_CMI_SCHEDULE_URL`, `SSP_CMI_SCHEDULE_TTL`, `SSP_CMI_VIDEOS_TTL`.
- Yoast varsa şema onun grafiğine eklenir; sayfa içeriğindeki eski FAQ bloğundan gelen soru şeması kaldırılır, böylece şema çift oluşmaz. Yoast yoksa eklenti kendi JSON-LD'sini basar.
- Gereken sürümler: PHP 7.4+ ve `dom` + `simplexml` uzantıları (standart WordPress sunucularında yüklü gelir).
