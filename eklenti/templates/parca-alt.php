<?php
/**
 * ALT PARÇA — canlı maç izleme rehberi ve sık sorulan sorular.
 * SSS metinleri inc/config.php içindeki ssp_cmi_faq() listesinden gelir (şema ile aynı kaynak).
 */
defined( 'ABSPATH' ) || exit;

$home = home_url( '/' );
?>
<!-- ================================================================ REHBER -->
<section class="blok rehber" id="rehber" aria-labelledby="rehber-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="rehber-h">Canlı maç izleme rehberi</h2>
      <p>Futbol, basketbol, tenis ve daha birçok branştan maçlar HD kalitede; her an, her yerde.</p>
    </div>
    <div class="rehber-grid">
      <section id="r-cihaz" aria-labelledby="r-cihaz-h">
        <h3 id="r-cihaz-h">Hangi cihazlarda canlı maç izlenir?</h3>
        <p>Bilgisayar, telefon, tablet, Apple TV, Android TV ve Smart TV'lerde çalışır. Web'de tarayıcıdan, mobilde iOS, Android ve AppGallery uygulamasından giriş yapabilirsiniz.</p>
      </section>
      <section id="r-coklu" aria-labelledby="r-coklu-h">
        <h3 id="r-coklu-h">Aynı anda birden fazla maç</h3>
        <p>Çoklu canlı yayın özelliğiyle dört canlı yayını tek ekranda açabilirsiniz. Aynı saate denk gelen EuroLeague ve İngiltere Lig Kupası maçlarını kaçırmamak için ideal.</p>
      </section>
      <section id="r-arsiv" aria-labelledby="r-arsiv-h">
        <h3 id="r-arsiv-h">Kaçırdığınız maç: Yakala İzle ve Güncel Arşiv</h3>
        <p>Canlı yayınlar Güncel Arşiv'e eklenir; Yakala İzle ile kaçırdığınız maçı istediğiniz zaman izlersiniz. Gelecek yayınları uygulamadaki <strong>Gelecek Yayınlar</strong> menüsünden takviminize ekleyebilirsiniz.</p>
      </section>
      <section id="r-mobil" aria-labelledby="r-mobil-h">
        <h3 id="r-mobil-h">Mobil cihazlarda canlı maç izleme ipuçları</h3>
        <p>Veri tüketimi internet hızınıza ve izleme sürenize göre değişir. Daha az veri için <strong>düşük veri kullanımı</strong> ayarını seçin; en yüksek kalite için güçlü bir Wi-Fi bağlantısı tercih edin.</p>
      </section>
      <section id="r-sorun" aria-labelledby="r-sorun-h">
        <h3 id="r-sorun-h">Maç yayınına bağlanma sorunları ve çözümleri</h3>
        <p>Görüntü kalitesi bağlantı hızınıza göre anlık değişir, hız düşse bile yayın kesilmez. Donma yaşarsanız bir hız testi yapın ve uygulamanın güncel sürümünü kullandığınızdan emin olun. Sorun sürerse <a href="https://wa.me/908505324777">0850 532 4 777</a> WhatsApp hattından ya da <a href="<?php echo esc_url( $home ); ?>destek/">Destek</a> sayfasından yardım alabilirsiniz.</p>
      </section>
    </div>
  </div>
</section>

<!-- ================================================================ SSS -->
<section class="blok sss gri" id="sss" aria-labelledby="sss-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="sss-h">Canlı maç izleme hakkında sık sorulan sorular</h2>
      <p>Teknik gereksinimler, kanallar ve üyelik hakkında bilmeniz gerekenler.</p>
    </div>
    <div class="faq">
<?php foreach ( ssp_cmi_faq() as $qa ) : ?>
      <details><summary><?php echo esc_html( $qa[0] ); ?></summary><div class="a"><p><?php echo wp_kses_post( $qa[1] ); ?></p></div></details>
<?php endforeach; ?>
    </div>
  </div>
</section>
