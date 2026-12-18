# Canlı Maç İzle önizlemesi

Bu repo, `eklenti/` klasöründeki WordPress eklentisinin nasıl çalıştığını gerçek veriyle göstermek için var.

GitHub Pages PHP çalıştıramaz. Bu yüzden GitHub Actions her 30 dakikada bir şunları yapar:
1. Eklentinin PHP kodunu (`eklenti/`) **hiç değiştirmeden** çalıştırır.
2. ssportplus.com/yayin-akisi ve YouTube kanalından güncel veriyi çeker.
3. Sonucu GitHub Pages'e yayınlar.

Sayfanın üstündeki sarı bant, verinin en son ne zaman çekildiğini gösterir.

Önizleme sayfası `noindex` etiketlidir; Google'da listelenmez ve canonical adresi gerçek siteyi gösterir.

## İlk kurulum (bir kez)
1. **Settings → Pages → Build and deployment → Source:** "GitHub Actions" seçin.
2. **Actions** sekmesinde "Canlı Maç İzle önizlemesi" iş akışını açıp **Run workflow**'a basın.
3. Birkaç dakika sonra sayfa `https://<kullanıcı>.github.io/<repo>/` adresinde açılır.

## Neyi gözlemleyebilirsiniz?
- **Gün içinde:** "Yayında" ve "Bitti" etiketleri saate göre değişir, "Sıradaki maçlar" kayar.
- **Ertesi gün:** liste, kanal rehberi ve "bugün N canlı maç" kendiliğinden yeni güne geçer.
- **YouTube'a yeni özet yüklenince:** 30 dakika içinde özet listesine düşer.
- **Elle deneme:** önceki günün kaydedilmiş sayfasını açarsanız, tarayıcı `bugun.json` dosyasını çekip listeyi günceller. Gerçek sitede bu iş REST adresiyle yapılır.

## Simülasyon: "yarın ne olacak?"
Sayfanın üstündeki mavi **Simülasyon** çubuğundan gün ve saat seçip **Göster**'e basın. Adres örnekleri:
- `.../?simule=2026-12-17T20:00`: yarın akşam 20:00, "Yayında" ve "Bitti" etiketleri o saate göre
- `.../?simule=2026-12-19T15:00`

Önizlemede her gün için ayrı bir `gun-YYYYMMDD.json` dosyası üretilir. Gerçek sitede aynı iş `/wp-json/ssp-cmi/v1/bugun?gun=YYYYMMDD` adresiyle yapılır. Sitede çubuğu yalnızca editörler görür.

## Ara alan
Ligler ile rehber arasındaki mavi örnek kutu, eski fiyat bölümünün yeridir. Sitede buraya WordPress’te "Sayfayı düzenle" ile eklediğiniz bloklar gelir. Nasıl ekleneceği `eklenti/BENIOKU.md` dosyasında anlatılıyor.

## Lig yayın kutuları (v1.8): `/lig/`
`.../lig/` adresinde EuroLeague, Bundesliga, LaLiga, Serie A, MotoGP, NBA ve NFL sayfaları var. Her sayfa için şu adımlar izlenir:
1. Sitedeki gerçek lig sayfası her derlemede yeniden çekilir.
2. Editörde yapılacak işin aynısı yapılır: hero'daki 3 kutu `[ssp_lig_kart]` ile sarılır, `#paketler`'in önüne `[ssp_lig_akis]` eklenir.
3. Kısa kodların çıktısı eklentinin PHP kodundan gelir; kod değiştirilmez (`onizleme/lig.php`).

Önizlemede sitenin reklam ve izleme betikleri çalışmaz, bu yüzden bazı görseller ve menü davranışları sitedekinden farklı görünebilir. Başka bir saati denemek için sayfanın üstündeki **Simülasyon** alanını kullanın (ör. `?simule=2026-12-19T17:40`).
