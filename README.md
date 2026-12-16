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
