<?php
/**
 * /canli-mac-izle/ şablonu. Temanın header/footer'ı (menü, çerez bandı, analitik) aynen kullanılır.
 * Günlük değişen her şey inc/data.php'den gelir; bu dosyada elle güncellenecek tarih veya maç yok.
 */
defined( 'ABSPATH' ) || exit;

$d = ssp_cmi_view_data();
list( $tv_html, $tv_total ) = ssp_cmi_render_tv();
$live       = $d['live_last'];
$live_title = '';
if ( $live ) {
	$p          = array_map( 'trim', explode( '|', $live['title'] ) );
	$live_title = count( $p ) > 1 ? end( $p ) . ' · ' . $p[0] : $p[0];
}

get_header();
?>
<main id="icerik" class="cmi" data-day="<?php echo esc_attr( $d['day_iso'] ); ?>">

<!-- ================================================================ HERO -->
<section class="hero" aria-labelledby="h1">
  <div class="wrap">
    <nav class="crumbs" aria-label="Sayfa yolu"><ol><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a></li><li aria-current="page">Canlı Maç İzle</li></ol></nav>
    <div class="hero-grid">
      <div>
        <h1 id="h1">Canlı Maç İzle<span class="row2" id="cmi-count-line"><?php echo $d['n_match'] ? 'bugün ' . (int) $d['n_match'] . ' canlı maç' : 'TRT Spor, S Sport ve fazlası'; ?></span></h1>
        <div class="stripe" aria-hidden="true"><i></i><i></i><i></i></div>
        <p class="lead">EuroLeague, LaLiga, Serie A, NBA ve UFC'nin yanında <strong>TRT Spor, TRT Spor Yıldız, S Sport, S Sport 2 ve Eurosport</strong> yayınları da tek üyelikte. Telefonda, bilgisayarda ve Smart TV'de.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="https://app.ssportplus.com/account/signup" id="hero-cta">Üye ol, hemen izle</a>
          <a class="textlink" href="#yayin-akisi">Hangi maç hangi kanalda?</a>
        </div>
        <p class="hero-terms"><b>Aylık 399 ₺</b> · Taahhüt yok · Kurulum ve dekoder gerekmez</p>
      </div>

      <aside class="next" aria-labelledby="next-h">
        <div class="next-head">
          <h2 id="next-h">Sıradaki maçlar</h2>
          <p id="next-clock"><?php echo esc_html( $d['day_label'] ); ?>, TSİ</p>
        </div>
        <ul class="slots" id="next-list">
<?php echo ssp_cmi_render_next( $d ); // phpcs:ignore -- escaped inside ?>
        </ul>
        <div class="next-foot">
          <span id="live-count">Saat ve kanal bilgisi Türkiye saatine göredir.</span>
          <a class="textlink" href="#yayin-akisi">Tüm gün</a>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- ================================================================ SCHEDULE -->
<section class="akis" id="yayin-akisi" aria-labelledby="akis-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="akis-h">Bugün hangi maç, hangi kanalda?</h2>
      <p><span id="cmi-day-label"><?php echo esc_html( $d['day_label'] ); ?></span> yayın akışı. Kanala göre süzün; listedeki her yayın S Sport Plus üyeliğiyle izlenebilir. "Yalnızca uygulamada" yazanlar televizyonda yayınlanmaz.</p>
    </div>
    <div class="filters" role="group" aria-label="Kanala göre süz"><?php echo ssp_cmi_render_filters( $d ); // phpcs:ignore ?></div>
    <div class="akis-tools">
      <label class="toggle"><input type="checkbox" id="show-programs"> Stüdyo programlarını da göster</label>
      <span class="akis-count" id="akis-count" aria-live="polite"><?php echo (int) $d['n_match']; ?> maç</span>
    </div>
    <ul class="slots akis-list hide-programs" id="akis-list">
<?php echo ssp_cmi_render_schedule( $d ); // phpcs:ignore ?>
    </ul>
    <button type="button" class="past-btn" id="past-btn" hidden></button>
    <?php if ( ! $d['today'] ) : ?><p class="empty show">Yayın akışı şu an yüklenemedi. Güncel program için <a class="textlink" href="<?php echo esc_url( SSP_CMI_SCHEDULE_URL ); ?>">Yayın Akışı</a> sayfasına bakın.</p><?php endif; ?>
    <p class="empty" id="akis-empty">Bu kanalda bugün maç yayını yok. Stüdyo programlarını görmek için yukarıdaki kutuyu işaretleyin.</p>
    <div class="akis-foot">
      <a class="btn btn-quiet" href="<?php echo esc_url( home_url( '/' ) ); ?>yayin-akisi/">Haftalık yayın akışı</a>
      <span>Saatler değişebilir; maç başlamadan önce uygulamadaki Gelecek Yayınlar menüsünden takvime ekleyebilirsiniz.</span>
    </div>
  </div>
</section>

<!-- ================================================================ CHANNEL GUIDE -->
<section class="kanallar paper" id="spor-kanallari" aria-labelledby="kanal-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="kanal-h">Maç yayınlayan kanallar, tek uygulamada</h2>
      <p>TRT Spor ve TRT Spor Yıldız dahil spor kanallarını S Sport Plus'ın Canlı TV bölümünden izleyebilirsiniz. Her kanalın altında bugün yayınlayacağı maçlar yer alıyor.</p>
    </div>
    <ul class="ch-list">
<?php echo ssp_cmi_render_guide( $d ); // phpcs:ignore ?>
    </ul>
    <p class="more-sport">Diğer spor kanalları: <?php foreach ( ssp_cmi_more_sport() as $n => $h ) { printf( '<a href="%s">%s</a> ', esc_url( $h ), esc_html( $n ) ); } ?></p>
  </div>
</section>

<!-- ================================================================ VIDEO -->
<section class="izle" id="ozetler" aria-labelledby="izle-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="izle-h">Maç özetleri ve YouTube canlı yayını</h2>
      <p>Maça Doğru ve Maçın Ardından gibi stüdyo programları S Sport Plus YouTube kanalında ücretsiz ve canlı. Dün oynanan maçların Türkçe özetleri de burada.</p>
    </div>
    <div class="izle-grid">
      <div>
        <div class="player" id="player">
          <button class="poster" type="button" id="poster" data-mode="live" aria-label="YouTube canlı yayınını oynat">
            <?php if ( $live ) : ?><img src="https://i.ytimg.com/vi/<?php echo esc_attr( $live['id'] ); ?>/sddefault.jpg" alt="" width="640" height="480" fetchpriority="low" decoding="async"><?php endif; ?>
            <span class="play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="#fff"><path d="M6 4l15 8-15 8z"/></svg></span>
            <span><span class="onair">YouTube'da canlı</span></span>
            <span class="p-title">S Sport Plus stüdyosu</span>
            <?php if ( $live ) : ?><span class="p-sub">Kanal şu an yayında değilse son canlı yayını seçin: <?php echo esc_html( $live_title ); ?></span><?php endif; ?>
          </button>
        </div>
        <div class="now-playing">
          <span id="now-playing" aria-live="polite">Kaynak: <strong>S Sport Plus YouTube kanalı</strong></span>
          <div class="src-btns" role="group" aria-label="Oynatıcı kaynağı">
            <button type="button" class="chip" aria-pressed="true" data-src="live">Canlı yayın</button>
            <?php if ( $live ) : ?><button type="button" class="chip" aria-pressed="false" data-src="last" data-yt="<?php echo esc_attr( $live['id'] ); ?>">Son canlı yayın</button><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="vcol">
        <div class="vlist-head">
          <h3>Türkçe özetler</h3>
          <div class="seg" role="group" aria-label="Branşa göre süz">
            <button type="button" class="chip" aria-pressed="true" data-branch="all">Tümü</button>
            <button type="button" class="chip" aria-pressed="false" data-branch="futbol">Futbol</button>
            <button type="button" class="chip" aria-pressed="false" data-branch="basketbol">Basketbol</button>
          </div>
        </div>
        <div class="vscroll" tabindex="0" aria-label="Özet listesi"><ul class="vlist" id="vlist">
<?php echo ssp_cmi_render_videos( $d ); // phpcs:ignore ?>
        </ul></div>
      </div>
    </div>
    <div class="izle-foot">
      <a class="btn btn-quiet" href="https://www.youtube.com/channel/UCCUP-lWggERaEFd0qFPI7JA">YouTube kanalına git</a>
      <span>Maçların tamamı ve canlı yayınları S Sport Plus üyeliğiyle izlenir; YouTube'da özetler ve stüdyo programları yer alır.</span>
    </div>
  </div>
</section>

<!-- ================================================================ LEAGUES -->
<section class="ligler paper" id="ligler" aria-labelledby="lig-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="lig-h">S Sport Plus'ta neler izleyebilirsiniz?</h2>
      <p>Futboldan motor sporlarına, S Sport Plus'ın yayın hakkına sahip olduğu lig ve organizasyonlar.</p>
    </div>
    <div class="idx">
      <div><h3>Futbol</h3><ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>la-liga/">LaLiga</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>serie-a/">Serie A</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>bundesliga/">Bundesliga</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>efl-championship/">EFL Championship</a></li>
        <li class="minor">Suudi Arabistan Pro Lig</li>
        <li class="minor">Libertadores Kupası, Copa Sudamericana</li>
      </ul></div>
      <div><h3>Basketbol</h3><ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>euroleague/">EuroLeague</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>nba/">NBA</a></li>
        <li class="minor">NCAA</li>
        <li class="minor">EuroLeague stüdyo programları</li>
      </ul></div>
      <div><h3>Dövüş sporları</h3><ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>ufc/">UFC</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>pfl-izle/">PFL</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>one-championship-izle/">ONE Championship</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>zuffa-boxing-izle/">Zuffa Boxing</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>oktagon-mma-izle/">Oktagon MMA</a></li>
        <li class="minor">Cage Warriors</li>
      </ul></div>
      <div><h3>Motor sporları</h3><ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>motogp/">MotoGP</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>worldsbk-dunya-superbike-sampiyonasi/">WorldSBK</a></li>
        <li class="minor">Moto2, Moto3</li>
        <li class="minor">WRC, IndyCar, NASCAR</li>
        <li class="minor">GT4 Avrupa Serisi</li>
      </ul></div>
      <div><h3>Diğer</h3><ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>nfl/">NFL</a></li>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>tenisin-ev-sahibi-s-sport-plus/">ATP Tenis</a></li>
      </ul></div>
    </div>
    <div class="hours">
      <span class="num">700+</span>
      <p>saat canlı yayın her ay. Kaçırdığınız maçlar Güncel Arşiv'e eklenir, Yakala İzle ile istediğiniz an başlatırsınız.</p>
    </div>
  </div>
</section>

<!-- ================================================================ PLANS -->
<section class="paketler paper" id="paketler" aria-labelledby="paket-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="paket-h">Şimdi üye ol, hemen izle</h2>
      <p>Kurulum yok, dekoder yok; üç adımda üyelik. İki paket de aynı içeriği kapsar, fark yalnızca ödeme şeklinde.</p>
    </div>
    <div class="plans">
      <article class="plan plan-m" aria-labelledby="plan-m-h">
        <h3 id="plan-m-h">Aylık paket</h3>
        <div class="price"><span class="num">399 ₺</span><span class="per">/ ay</span></div>
        <ul><li>Kurulum yok, taahhüt yok</li><li>Kolay iptal</li><li>Webde, cepte, Smart TV'de</li></ul>
        <a class="btn btn-ink" href="https://app.ssportplus.com/account/signup">Aylık paketle başla</a>
        <p class="fine">Fiyatlara tüm vergiler dahildir.</p>
      </article>
      <article class="plan plan-y" aria-labelledby="plan-y-h">
        <h3 id="plan-y-h">Yıllık paket</h3>
        <span class="flag">Popüler seçim</span>
        <div class="price"><span class="num">233,25 ₺</span><span class="per">/ ay karşılığı</span></div>
        <ul><li>Yıllık tek çekim 2.799 ₺</li><li>Kurulum yok, taahhüt yok</li><li>Kolay iptal</li><li>Webde, cepte, Smart TV'de</li></ul>
        <a class="btn btn-primary" href="https://app.ssportplus.com/account/signup">Yıllık paketle başla</a>
        <p class="fine">Fiyatlara tüm vergiler dahildir.</p>
      </article>
    </div>
    <p class="trust"><span><b>Güvenli ödeme</b></span><span><b>Kolay iptal</b></span><span><b>Kurulum yok</b></span><span><b>Her yerde izle</b></span><a class="textlink" href="<?php echo esc_url( home_url( '/' ) ); ?>kampanyalar/">Güncel kampanyalar</a></p>
  </div>
</section>

<!-- ================================================================ GUIDE -->
<section class="rehber paper" id="rehber" aria-labelledby="rehber-h">
  <div class="wrap rehber-grid">
    <div class="rehber-side">
      <h2 id="rehber-h">Canlı maç izleme rehberi</h2>
      <p>S Sport Plus ile sporun her türlüsünü her an, her yerde izleyin: futbol, basketbol, tenis ve daha birçok branştan maçlar HD kalitede.</p>
      <nav aria-label="Rehber bölümleri">
        <a href="#r-cihaz">Hangi cihazlarda izlenir?</a>
        <a href="#r-coklu">Aynı anda birden fazla maç</a>
        <a href="#r-arsiv">Kaçırılan maçlar</a>
        <a href="#r-mobil">Mobil veride izlemek</a>
        <a href="#r-sorun">Yayın donarsa</a>
      </nav>
    </div>
    <div class="prose">
      <section id="r-cihaz" aria-labelledby="r-cihaz-h">
        <h3 id="r-cihaz-h">Hangi cihazlarda canlı maç izlenir?</h3>
        <p>S Sport Plus; bilgisayar, telefon, tablet, Apple TV, Android TV ve Smart TV'lerde çalışır. TV'ye bağlı kalmadan istediğiniz maçı seçer, geniş ekranda izlersiniz.</p>
        <div class="devices">
          <div><b>Web</b><span>Tarayıcıdan giriş</span></div>
          <div><b>Mobil</b><span>iOS, Android, AppGallery</span></div>
          <div><b>TV</b><span>Smart TV, Apple TV, Android TV</span></div>
        </div>
      </section>
      <section id="r-coklu" aria-labelledby="r-coklu-h">
        <h3 id="r-coklu-h">Aynı anda birden fazla maç</h3>
        <p>Çoklu canlı yayın özelliğiyle birden fazla maçı aynı anda açabilir, dört canlı yayını tek ekranda görüntüleyebilirsiniz. Aynı saate denk gelen EuroLeague ve İngiltere Lig Kupası maçlarını kaçırmamak için ideal.</p>
      </section>
      <section id="r-arsiv" aria-labelledby="r-arsiv-h">
        <h3 id="r-arsiv-h">Kaçırdığınız maç: Yakala İzle ve Güncel Arşiv</h3>
        <p>Canlı yayınlar kaydedilir ve Güncel Arşiv'e eklenir. Yakala İzle özelliğiyle kaçırdığınız maçı istediğiniz zaman izlersiniz; maç öncesi ve sonrası öne çıkan anlara da geriye dönük ulaşabilirsiniz.</p>
        <p>Yayın akışını web sitemizden ve uygulamadaki <strong>Gelecek Yayınlar</strong> menüsünden takip edip dilediğiniz karşılaşmayı takviminize ekleyebilirsiniz.</p>
      </section>
      <section id="r-mobil" aria-labelledby="r-mobil-h">
        <h3 id="r-mobil-h">Mobil cihazlarda canlı maç izleme ipuçları</h3>
        <p>Mobil veri tüketimi, internet hızınıza ve izleme sürenize göre değişir. Daha az veri kullanmak için telefonu yatay moda alıp <strong>düşük veri kullanımı</strong> ayarını seçebilirsiniz. En yüksek görüntü kalitesi için güçlü bir Wi-Fi bağlantısı tercih edin.</p>
      </section>
      <section id="r-sorun" aria-labelledby="r-sorun-h">
        <h3 id="r-sorun-h">Maç yayınına bağlanma sorunları ve çözümleri</h3>
        <ol>
          <li><strong>Bağlantı hızı:</strong> Görüntü kalitesi bağlantı hızınıza göre anlık değişir; hız düşse bile yayın kesilmez.</li>
          <li><strong>Hız testi:</strong> Donma veya bulanıklık yaşıyorsanız internet bağlantınızı bir hız testiyle kontrol edin.</li>
          <li><strong>Cihaz uyumluluğu:</strong> Uygulamanın güncel sürümünü kullandığınızdan emin olun.</li>
        </ol>
        <p class="callout">Sorun devam ederse <a href="https://wa.me/908505324777">0850 532 4 777</a> numaralı WhatsApp hattından ya da <a href="<?php echo esc_url( home_url( '/' ) ); ?>destek/">Destek</a> sayfasından yardım alabilirsiniz.</p>
      </section>
    </div>
  </div>
</section>

<!-- ================================================================ FAQ -->
<section class="sss paper" id="sss" aria-labelledby="sss-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="sss-h">Canlı maç izleme hakkında sık sorulan sorular</h2>
      <p>Teknik gereksinimler, kanallar ve üyelik hakkında bilmeniz gerekenler.</p>
    </div>
    <div class="faq">
      <details><summary>Hangi sitelerden canlı maç izleyebilirim?</summary><div class="a"><p>S Sport Plus, futbol, basketbol, dövüş sporları ve daha fazlasını canlı izleyebileceğiniz yasal bir platformdur. LaLiga, Serie A, Bundesliga, EuroLeague ve NBA gibi dünyanın en büyük liglerini canlı olarak takip edebilirsiniz.</p></div></details>
      <details><summary>Canlı futbol maçlarını nereden izleyebilirim?</summary><div class="a"><p>S Sport Plus'ta LaLiga, Serie A, Bundesliga ve diğer futbol liglerinden canlı maçları izleyebilirsiniz. TRT Spor ve TRT Spor Yıldız'da yayınlanan maçlar da S Sport Plus'ın Canlı TV bölümünde yer alır.</p></div></details>
      <details><summary>TRT Spor'u S Sport Plus'ta canlı izleyebilir miyim?</summary><div class="a"><p>Evet. TRT Spor ve TRT Spor Yıldız, S Sport Plus'ın Canlı TV bölümünde yer alır. Bu kanallarda bugün hangi maçların olduğunu <a href="#yayin-akisi">yayın akışından</a> kanala göre filtreleyerek görebilirsiniz.</p></div></details>
      <details><summary>Ücretsiz canlı maç izleme siteleri var mı?</summary><div class="a"><p>Türkiye'de ücretsiz maç izlemek yasal olmayan siteler aracılığıyla yapılır ve güvenilir değildir. S Sport Plus yasal bir platformdur ve uygun abonelik seçenekleri sunarak canlı maçları güvenle izlemenizi sağlar. Maç özetlerini ve bazı stüdyo programlarını ise <a href="#ozetler">S Sport Plus YouTube kanalında</a> ücretsiz izleyebilirsiniz.</p></div></details>
      <details><summary>Bugün hangi maçlar canlı yayınlanacak?</summary><div class="a"><p>Bu sayfanın başındaki <a href="#yayin-akisi">yayın akışında</a> bugünün maçları saat ve kanal bilgisiyle listelenir. Haftanın tüm programı için <a href="<?php echo esc_url( home_url( '/' ) ); ?>yayin-akisi/">Yayın Akışı</a> sayfasını ya da uygulamadaki Gelecek Yayınlar menüsünü kullanabilirsiniz.</p></div></details>
      <details><summary>Canlı maç izlemek yasal mı?</summary><div class="a"><p>S Sport Plus lisanslı bir platformdur. S Sport Plus üzerinden canlı maç izlemek tamamen yasaldır. Yasal olmayan sitelerden uzak durmanız önerilir.</p></div></details>
      <details><summary>Canlı maç izleme uygulamaları nelerdir?</summary><div class="a"><p>S Sport Plus'ın mobil uygulaması sayesinde LaLiga, Serie A, Bundesliga, EuroLeague ve UFC gibi sporları mobil cihazlarınızdan canlı olarak izleyebilirsiniz. Uygulama App Store, Google Play ve AppGallery'de ücretsizdir.</p></div></details>
      <details><summary>Hangi kanallar maçları canlı yayınlıyor?</summary><div class="a"><p>S Sport Plus üyeliğiyle S Sport, S Sport 2, TRT Spor, TRT Spor Yıldız, Eurosport, Eurosport 2 ve Fenerbahçe TV gibi spor kanallarını canlı izleyebilirsiniz. Bazı maçlar ise televizyonda değil, yalnızca S Sport Plus uygulamasında yayınlanır. <a href="#spor-kanallari">Kanal rehberine bakın.</a></p></div></details>
      <details><summary>Yüksek kaliteli canlı maç yayını nasıl izlenir?</summary><div class="a"><p>S Sport Plus'ta maçları HD kalitede izleyebilirsiniz. Görüntü kalitesi internet hızınıza göre otomatik ayarlanır; hız düştüğünde yayın kesilmez, kalite geçici olarak düşer.</p></div></details>
      <details><summary>Mobil cihazda canlı maç nasıl izlenir?</summary><div class="a"><p>S Sport Plus'ın mobil uygulaması ile iOS ve Android cihazlardan kolayca canlı maç izleyebilirsiniz. Uygulamayı indirip giriş yaptıktan sonra maçları dilediğiniz yerde izleyebilirsiniz.</p></div></details>
      <details><summary>S Sport Plus'ta hangi maçlar canlı yayınlanıyor?</summary><div class="a"><p>S Sport Plus; LaLiga, Serie A, Bundesliga, NBA, EuroLeague, UFC, MotoGP ve daha birçok lig ve organizasyonu canlı yayınlar. Hafta boyunca güncel maçları platform üzerinden takip edebilirsiniz.</p></div></details>
      <details><summary>Kaçırdığım maçı sonradan izleyebilir miyim?</summary><div class="a"><p>Evet. Canlı yayınlar Güncel Arşiv'e eklenir; Yakala İzle özelliğiyle kaçırdığınız maçı istediğiniz zaman izleyebilirsiniz.</p></div></details>
      <details><summary>S Sport Plus canlı maç izlemek için nasıl üye olunur?</summary><div class="a"><p>Web sitemizden veya mobil uygulamamızdan aylık ya da yıllık paketlerden birini seçip üyelik işlemlerinizi üç adımda tamamlayabilirsiniz. Kurulum ve dekoder gerekmez. <a href="https://app.ssportplus.com/account/signup">Hemen üye olun.</a></p></div></details>
      <details><summary>TV kanallarını canlı olarak izleyebilir miyim?</summary><div class="a"><p>S Sport Plus ve Türkiye'nin en sevilen ulusal TV kanalları tek bir platformda bir arada. <a href="<?php echo esc_url( home_url( '/' ) ); ?>canli-tv/">Canlı TV İzle</a> seçeneğiyle spor kanallarının yanı sıra ulusal, haber, belgesel ve çocuk kanallarını da izleyebilirsiniz.</p></div></details>
    </div>
  </div>
</section>

<!-- ================================================================ ALL TV -->
<section class="tv paper" id="tum-kanallar" aria-labelledby="tv-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="tv-h">Canlı TV: <?php echo (int) $tv_total; ?> kanal</h2>
      <p>Maç yayınlarının yanında ulusal, haber, belgesel, çocuk ve müzik kanalları da aynı üyelikte. Kanala tıklayarak canlı izleme sayfasına geçebilirsiniz.</p>
    </div>
<?php echo $tv_html; // phpcs:ignore ?>
  </div>
</section>

<div class="dock" id="dock" aria-hidden="true">
  <p><b>S Sport Plus</b>Aylık 399 ₺ · taahhüt yok</p>
  <a class="btn btn-primary" href="https://app.ssportplus.com/account/signup" tabindex="-1">Üye ol</a>
</div>
</main>



<?php
get_footer();
