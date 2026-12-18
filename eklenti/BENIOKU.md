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
| Bugünün maçları, kanal filtresi, "Sıradaki maçlar", kanal rehberindeki her kanalın o günkü maçları, "bugün N canlı maç" | Sitenin kendi `/yayin-akisi/` sayfası | 15 dakikada bir |
| Maç özetleri ve son canlı yayın | S Sport Plus YouTube kanalı (RSS) | 30 dakikada bir |
| "Yayında" ve "Bitti" etiketleri | Ziyaretçinin tarayıcısı, Türkiye saatine göre | Her dakika |

- Yayın akışı sayfası güncellendiğinde bu sayfa da kendiliğinden güncellenir.
- Gün değiştiğinde yeni günün maçları kendiliğinden görünür.
- **Önbellek eklentisi veya Cloudflare** sayfayı günlerce saklasa bile sorun olmaz. Ziyaretçinin tarayıcısı sayfanın eski güne ait olduğunu fark eder ve güncel listeyi `/wp-json/ssp-cmi/v1/bugun` adresinden çeker.
- **Kaynak geçici olarak çökerse** sayfa boş kalmaz, son başarılı veri gösterilir. Hiç veri yoksa "Bu gün için yayın akışı henüz yok" mesajıyla yayın akışı sayfasına link verilir.
- **WP-Cron çalışmasa bile** veri 90 dakikadan fazla bayat kalmaz; eklenti bu durumda yenilemeyi kendisi yapar.
- **Hemen yenilemek isterseniz:** Yönetici olarak sayfayı açın ve üst çubuktaki **"Akışı ve özetleri yenile"** butonuna basın.


## Gece yarısını geçen maçlar (v1.7)
- Önceki günün **22:00 ve sonrasında** başlayan maçları, bitene kadar ertesi günün listesinin başında **"Dün gece başladı"** etiketiyle görünür; "Yayında" etiketi ve "Sıradaki maçlar" paneli de buna göre çalışır. Maç bitince (başlangıçtan 2 saat sonra; programlarda 30 dk) "Biten yayınlar"a geçer.
- Yayın akışı sayfası gece yarısı önceki günü listeden çıkardığı için eklenti dünün yayınlarını kendi son verisinde saklar (yalnızca bir gün; veri birikmez).
- Saat sınırını değiştirmek için `wp-config.php`'ye ekleyin: `define( 'SSP_CMI_GECE_BASI', '23:00' );`
## Medianova + CloudFront (ssportplus.com) için notlar
- Sayfa HTML'i CDN'de ~1 saat tutulur. Bu sorun değil: "Yayında / Bitti" etiketleri ziyaretçinin tarayıcısında hesaplanır; gün değişince tarayıcı güncel listeyi `/wp-json/ssp-cmi/v1/bugun` adresinden çeker (`/wp-json/` CDN'i atlıyor).
- **Kurulum ve her güncellemeden sonra** iki önbelleği de temizleyin: Medianova'da `/canli-mac-izle/*` purge, CloudFront'ta `/canli-mac-izle/*` invalidation. Aksi hâlde eski tasarım 1–2 saat daha görünebilir.
- CSS/JS dosyaları sürüm numarasıyla (`?ver=`) yüklenir; eklenti güncellenince CDN'deki eski dosya kullanılmaz.

## Tasarım (v1.1)
- Açık tema; renkler yalnızca kurumsal kimlik dokümanındaki üç renk: kırmızı `#CF0A2C`, mavi `#0033A0`, gri `#A3A8AC`.
- Yazı tipleri: **Cera Pro** (ana) ve **DIN Pro** (saatler). Dosyalar `assets/fonts/` içinde, yalnızca Türkçe/Latin karakterleri içeren WOFF2 olarak.
  **Lisans:** Dosyalar şirketin MyFonts siparişinden (M8527432) üretildi. Masaüstü lisansı web'de kullanımı her zaman kapsamaz; yayına almadan önce web font lisansınızı kontrol edin. Lisans yoksa `assets/fonts/` klasörünü silmeniz yeterli, sayfa sistem yazı tipine geçer.
- Kurumsal desen (45° S ikonu, çok düşük opaklık) ve sol kenardaki kırmızı-mavi çubuk yalnızca giriş bölümünde kullanılır.
- Fiyat bölümü ve "Canlı TV" kanal listesi kaldırıldı.

## Ara alan: kendi bölümünüzü eklemek
Sayfa iki dosyaya bölündü: `templates/parca-ust.php` (giriş, akış, kanallar, özetler, ligler) ve `templates/parca-alt.php` (rehber, SSS). Eski fiyat bölümünün yerinde, bu ikisinin arasında **ara alan** bulunur.

**En kolay yol: blok düzenleyici.** WordPress'te Canlı Maç İzle sayfasını açın ve **Sayfayı düzenle**'ye basın. Eklediğiniz bloklar (başlık, metin, görsel, düğme, kampanya kutusu…) kaydettiğiniz anda ara alanda görünür. Sayfanın geri kalanı otomatik olarak üretilir; editörde görünmez.
- **İlk kurulumda:** sayfadaki eski içerik (eski SSS, eski metinler) **gösterilmez**, böylece sayfada kopya içerik oluşmaz. Editörde eski metni silip kendi bloklarınızı ekleyin. Eski hâli **Revizyonlar**'da durur.
- **Kural:** sayfa içeriği yalnızca eklenti kurulduktan **sonra** kaydedilmişse gösterilir. Editörün üstünde bu durumu anlatan bir bilgi kutusu da çıkar.
- **SSS eklemeyin:** buraya sık sorulan sorular bloğu eklemeyin. Sayfanın SSS'si zaten var, şeması da ondan üretilir.

**Diğer yollar** (istenirse aynı anda da kullanılabilir):
1. **Senkronize desen:** **Desenler** bölümünde adı tam olarak `canli-mac-izle-ara-alan` olan bir senkronize desen oluşturursanız içeriği de bu alanda görünür.
2. **Kodla:** temanın `functions.php` dosyasına ekleyin:
   ```php
   add_action( 'ssp_cmi_ara_alan', function () {
       echo do_shortcode( '[benim_alanim]' ); // ya da kendi HTML'iniz
   } );
   ```
Ara alan `.cmi` sınıfının dışındadır; içerik sitenin kendi tema ve blok stilleriyle görünür. Hiç içerik yoksa alan sayfaya hiç basılmaz.

## Simülasyon: "yarın sayfa nasıl görünecek?"
Sayfa adresine `?simule=` ekleyin. Sayfa o tarih ve saat gelmiş gibi gösterilir:
- `https://www.ssportplus.com/canli-mac-izle/?simule=2026-12-17T20:00` (yarın 20:00)
- `?simule=2026-12-19` (saat verilmezse 12:00)

Editör olarak sayfayı açtığınızda üstteki yönetici çubuğunda **Simülasyon (yarın 20:00)** bağlantısı bulunur. Simülasyonlu sayfada üstte bir **Simülasyon çubuğu** çıkar: gün ve saati seçip **Göster**'e basmanız yeterli; **Gerçek zamana dön** bağlantısı da buradadır. Çubuk yalnızca adreste `?simule=` varken görünür; normal ziyaretçiler görmez. (Giriş durumuna göre HTML üretilmez, çünkü CloudFront giriş çerezini önbellek anahtarına katmıyor.)
- Yalnızca görünüm değişir; veri ve önbellek etkilenmez. Simülasyonlu adres `noindex` döner ve önbelleğe alınmaz.
- Seçilebilecek günler, yayın akışında verisi olan günlerdir (genelde bugün ve sonraki 6 gün). Geçmiş günlerin verisi kaynakta olmadığı için gösterilemez.
- Kapatmak için `wp-config.php`: `define( 'SSP_CMI_SIMULATION', false );`

## Kanal ayarları (v1.4): Ayarlar → Canlı Maç İzle
Kanallar için kod gerekmez. Panelde **Ayarlar → Canlı Maç İzle** ekranından (eklenti listesindeki "Ayarlar" linkinden de açılır):
- **Kanal ekle / sil / sırala:** Sıra, yayın akışı filtrelerinde ve kanal kartlarında kullanılır.
- **Logo:** "Seç" düğmesi Ortam Kütüphanesi'ni açar. Kare bir görsel önerilir (en az 120×120). Logo boşsa kanal adı yazıyla gösterilir.
- **Link:** Kanal kartındaki "canlı izle" bağlantısıdır. `/canli-tv/…/` gibi göreli ya da tam adres olabilir.
- **Kartta göster:** İşaret kaldırılırsa kanal yalnızca akışta ve filtrelerde kalır, kanal kartı çıkmaz.
- **Akıştaki diğer yazımlar:** /yayin-akisi/ bir kanalı farklı yazıyorsa (ör. "FB TV") buraya virgülle ekleyin; o yayınlar bu kanalın logosuyla görünür.
- **Yeni kanal uyarısı:** Yayın akışında görülüp listede olmayan kanallar ekranın üstünde listelenir. "Ekle" düğmesiyle tek tıkla eklenir.
- **Diğer spor kanalları:** Kartların altındaki link satırıdır. Her satıra `Ad | /link/` yazılır.
- **Varsayılana dön:** Tüm kanal ayarlarını eklentinin ilk haline getirir.

Kaydettikten sonra ziyaretçilerin görmesi için Medianova ve CloudFront'ta `/canli-mac-izle/*` önbelleğini temizleyin.

## Gün sekmeleri (v1.6)
Yayın akışının üstünde **Bugün · Yarın · Cuma 18 · …** sekmeleri var (bugün + önümüzdeki 5 gün; günler /yayin-akisi/'nda yayımlanmış günlerden otomatik çıkar). Sekmeye basınca yalnızca yayın akışı ve kanal filtreleri o güne geçer; "Sıradaki maçlar" kutusu ve "Yayında" durumları hep bugündedir. Her gün ilk açılışta `/wp-json/ssp-cmi/v1/bugun?gun=YYYYMMDD` adresinden bir kez yüklenir, sonra tarayıcıda saklanır. Başka günlerin maçları sayfanın HTML'inde yer almaz; arama motorları bugünü görür.

## YouTube oynatıcısı (v1.5): Ayarlar → Canlı Maç İzle → YouTube oynatıcısı
YouTube'un "kanalın canlı yayınını göster" yerleştirmesi artık kullanılmıyor, çünkü kanal yayında değilken oynatıcıda "This video is unavailable" yazıyordu. Oynatıcı her zaman belirli bir videoyu açar. Panelde üç seçenek var:
- **Otomatik (varsayılan):** Kanal şu an canlı yayındaysa o yayın açılır ve "Canlı yayın" düğmesi görünür. Değilse son canlı yayın açılır ve "Canlı yayın" düğmesi gizlenir. Canlı durumu en fazla 3 dakikada bir kontrol edilir. Kontrolü sunucu değil ziyaretçinin tarayıcısı küçük bir istekle (`/wp-json/ssp-cmi/v1/canli`) yapar, bu yüzden sayfa CDN'de bayat kalsa da durum günceldir. Panelde "Son kontrol" satırı en son sonucu gösterir.
- **Her zaman son canlı yayın:** Canlı kontrolü hiç yapılmaz.
- **Belirli bir video:** Bir YouTube linki yapıştırılır (canlı yayın linki de olur). Önemli bir maç günü yayınını sabitlemek için kullanılır. İş bitince "Otomatik"e dönün.

**Bilinen sınır:** Canlı durumu, YouTube'un kanal sayfası okunarak anlaşılır (API anahtarı gerekmez). YouTube bu sayfanın yapısını değiştirir ya da sunucuyu engellerse sayfa bozulmaz: oynatıcı son canlı yayını göstermeye devam eder, sadece "canlı" algılaması durur. Böyle bir durumda panelde "Belirli bir video" seçilip canlı yayın linki elle girilebilir.

## Lig sayfalarına yayın kutuları (v1.8): Ayarlar → Lig yayın kutuları

EuroLeague, Bundesliga, LaLiga, Serie A, MotoGP, NBA ve NFL sayfalarına yayın akışından gelen iki parça eklenir. UFC bilerek dışarıda bırakıldı.

1. **Hero kartı:** Hero'daki 3 küçük kutunun yerine geçer. Maç yayındaysa kırmızı CANLI rozeti, değilse sıradaki maç ve kalan süre görünür. **Bu hafta yayın yoksa orijinal 3 kutu aynen görünür**, yani hero hiçbir zaman boş kalmaz.
2. **"X'da sıradaki maçlar" bölümü:** Hero ile #paketler arasına girer. Bu hafta yayın yoksa bölüm hiç görünmez.

### Sayfaya ekleme (her lig sayfasında bir kez)

1. Hero'nun Özel HTML bloğunda `<div class="ssp-bl-hero-meta"> … </div>` bloğunu (3 kutuyu) bulun. Bloğu silmeden kısa kodla sarın:
   `[ssp_lig_kart lig="bundesliga"]<div class="ssp-bl-hero-meta">…</div>[/ssp_lig_kart]`
2. #paketler bloğundan hemen önce bir **Kısa kod** bloğu ekleyin: `[ssp_lig_akis lig="bundesliga"]`
3. Kaydedin, ardından CDN önbelleğini temizleyin.

`lig` değerleri: `euroleague`, `bundesliga`, `la-liga`, `serie-a`, `motogp`, `nba`, `nfl`. Değer boş bırakılırsa sayfanın kısa adı kullanılır. Ayarlar sayfasında her lig için iki kısa kod hazır yazılıdır, kopyalayıp yapıştırmanız yeterli.

### Davranış

- Takım adları **asla kısaltılmaz ve "…" ile kesilmez**. Uzun adlar alt satıra geçer, kutu da ona göre büyür.
- Sayfa yalnızca sunucuda değil tarayıcıda da güncellenir. Sayfa 30 saniyede bir yeniden çizilir: maç başlayınca CANLI'ya geçer, bitince sıradakine geçer. Önbellekteki sayfa 15 dakikadan eskiyse veri `/wp-json/ssp-cmi/v1/lig?l=…` adresinden (5 dk önbellekli) yenilenir.
- Maç süresi lig başına ayarlanır (futbol ve EuroLeague 120 dk, NBA 150 dk, NFL 210 dk, MotoGP 75 dk). Yayın akışında bitiş saati olmadığı için canlı sayılma süresi bu değere göre belirlenir.
- Arka plandaki soluk lig logosu ve S Sport Plus logosu, üzerine gelinince belirginleşir. Lig logosunu ayarlardan değiştirebilirsiniz; tek renkli, saydam bir PNG ya da SVG olması gerekir.

### Ayarlar → Lig yayın kutuları

- **Yayın akışı kategorisi** yayın akışındaki lig adıyla birebir aynı olmalıdır (ör. "Almanya Bundesliga"; "Almanya Bundesliga 2" ayrı bir kategoridir). Birden fazla kategori virgülle yazılabilir. Satırda "Şu an N yayın eşleşiyor" yazısı görünüyorsa eşleşme doğrudur. Sayfanın altında bu haftaki tüm kategori adları listelenir.
- **MotoGP:** Bu hafta akışta MotoGP yayını olmadığı için kategori adı tahmini olarak "MotoGP" yazıldı. Yarış haftasında "eşleşiyor" yazısını kontrol edin; gerekirse listedeki adla düzeltin.
- Başlık, açıklama, logo ve "İzle" bağlantısı lig başına değiştirilebilir. "+ Lig ekle" düğmesiyle yeni lig sayfaları da eklenebilir.
- Önizleme için şu adresi kullanabilirsiniz: `/bundesliga/?simule=2026-12-18T22:50` (simülasyon; yukarıdaki "Simülasyon" bölümüne bakın).

## Elle değiştirmek isterseniz (nadiren gerekir)
- **SSS soruları:** `inc/config.php` içindeki `ssp_cmi_faq()`. Buradaki değişiklik sayfadaki SSS'ye ve Google'daki FAQ şemasına aynı anda yansır.
- **Varsayılan kanal listesi:** `ssp_cmi_default_channels()`. Panelde kayıt yapılmadıkça bu liste kullanılır.

## Geliştirici notları
- Eklenti, yayın akışını `/yayin-akisi/` HTML'inden okur. Temanın bu veriyi doğrudan veren bir fonksiyonu varsa, `ssp_cmi_schedule_items` filtresiyle o fonksiyona bağlanabilir. Bu daha hızlı ve sağlamdır. Dönmesi gereken biçim:
  `[['date'=>'20261216','start'=>'20:00','name'=>'Beşiktaş Fuzul – Olimpia Milano','cat'=>'EuroLeague','ch'=>['S Sport']], ...]`
- WAF veya Cloudflare, sunucunun kendi sitesine yaptığı istekleri engellerse aynı filtre kullanılabilir.
- Gerekirse şu sabitler `wp-config.php` içinde değiştirilebilir: `SSP_CMI_PAGE_SLUG`, `SSP_CMI_SCHEDULE_URL`, `SSP_CMI_SCHEDULE_TTL`, `SSP_CMI_VIDEOS_TTL`, `SSP_CMI_SIMULATION`, `SSP_CMI_ARA_ALAN_SLUG`.
- REST: `/wp-json/ssp-cmi/v1/bugun?gun=YYYYMMDD` istenen günün bölümlerini döndürür (simülasyon ve önbellek tazeleme bunu kullanır).
- Yoast varsa şema onun grafiğine eklenir; sayfa içeriğindeki eski FAQ bloğundan gelen soru şeması kaldırılır, böylece şema çift oluşmaz. Yoast yoksa eklenti kendi JSON-LD'sini basar.
- Gereken sürümler: **WordPress 5.7+**, **PHP 7.4+**, `dom` + `simplexml` uzantıları (standart WordPress sunucularında yüklü gelir). Bu uzantılar yoksa sayfa çökmez; yalnızca yayın akışı boş görünür.
- Test edilenler: WordPress **6.7** ve **7.2** (PHP 8.3), etkinleştirme, devre dışı bırakma, REST, simülasyon ve ara alan senaryoları. PHP 7.2–8.x için statik uyumluluk taraması (PHPCompatibility) temiz.
- Klasik (PHP şablonlu) temalar içindir. Tam site düzenleme kullanan blok temalarda temanın header ve footer'ı bu sayfada görünmez.
