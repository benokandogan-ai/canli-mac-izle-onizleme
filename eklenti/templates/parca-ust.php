<?php
/**
 * ÜST PARÇA — giriş, yayın akışı, kanal rehberi, özetler + YouTube canlı, ligler.
 * $d: ssp_cmi_view_data()
 */
defined( 'ABSPATH' ) || exit;

$live       = $d['live_last'];
$live_title = '';
if ( $live ) {
	$p          = array_map( 'trim', explode( '|', $live['title'] ) );
	$live_title = count( $p ) > 1 ? end( $p ) . ' · ' . $p[0] : $p[0];
}
/*
 * Oynatıcı: YouTube'un "kanal canlıysa göster" yerleştirmesi kullanılmaz (kanal yayında
 * değilken "video kullanılamıyor" gösteriyor). Her zaman belirli bir video kimliği oynatılır:
 * canlı yayın varsa o, yoksa son canlı yayın, panelde sabit video seçildiyse o.
 */
$ps = ssp_cmi_player_state( $d );
if ( $ps['fixed'] ) {
	$p_id = $ps['fixed']; $p_kind = 'fixed'; $p_badge = 'YouTube'; $p_title = 'S Sport Plus YouTube'; $p_sub = '';
} elseif ( $ps['live'] ) {
	$p_id = $ps['live']; $p_kind = 'live'; $p_badge = 'Şu an canlı'; $p_title = 'S Sport Plus YouTube canlı yayını'; $p_sub = $ps['live_title'];
} elseif ( $live ) {
	$p_id = $live['id']; $p_kind = 'last'; $p_badge = 'Son canlı yayın'; $p_title = $live_title; $p_sub = 'Kanal şu an canlı yayında değil.';
} else {
	$p_id = ''; $p_kind = ''; $p_badge = ''; $p_title = ''; $p_sub = '';
}
$home  = home_url( '/' );
$count = $d['n_match'] ? ssp_cmi_day_word( $d ) . ' ' . (int) $d['n_match'] . ' canlı maç' : 'canlı maçlar ve spor kanalları';
?>
<!-- ================================================================ GİRİŞ -->
<section class="hero" aria-labelledby="h1">
  <div class="wrap hero-grid">
    <div class="hero-main">
      <h1 id="h1">Canlı Maç İzle <span class="row2"><span class="row2-pre">S&nbsp;Sport&nbsp;Plus'ta</span> <span id="cmi-count-line"><?php echo esc_html( $count ); ?></span></span></h1>
      <p class="lead">EuroLeague, LaLiga, Serie A, NBA ve UFC'nin yanında <strong>TRT&nbsp;Spor, TRT&nbsp;Spor&nbsp;Yıldız, S&nbsp;Sport, S&nbsp;Sport&nbsp;2 ve Eurosport</strong> yayınları da tek üyelikte. Telefonda, bilgisayarda ve Smart TV'de.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="<?php echo esc_url( SSP_CMI_SIGNUP_URL ); ?>" id="hero-cta">Üye ol, hemen izle</a>
        <a class="textlink" href="#yayin-akisi">Hangi maç hangi kanalda?</a>
      </div>
      <p class="hero-terms">Taahhüt yok · Kurulum ve dekoder gerekmez</p>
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
        <span id="live-count">Saatler Türkiye saatine göredir.</span>
        <a class="textlink" href="#yayin-akisi">Tüm gün</a>
      </div>
    </aside>
  </div>
</section>

<!-- ================================================================ YAYIN AKIŞI -->
<section class="blok akis" id="yayin-akisi" aria-labelledby="akis-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="akis-h">Bugün hangi maç, hangi kanalda?</h2>
      <p><span id="cmi-day-label"><?php echo esc_html( $d['day_label'] ); ?></span> yayın akışı. Kanala göre süzün.</p>
    </div>
    <div class="days" id="akis-days" role="group" aria-label="Gün seç" hidden></div>
    <div class="filters" role="group" aria-label="Kanala göre süz"><?php echo ssp_cmi_render_filters( $d ); // phpcs:ignore ?></div>
    <div class="akis-tools">
      <label class="toggle"><input type="checkbox" id="show-programs"> Stüdyo programlarını da göster</label>
      <span class="akis-count" id="akis-count" aria-live="polite"><?php echo (int) $d['n_match']; ?> maç</span>
    </div>
    <ul class="slots akis-list hide-programs" id="akis-list">
<?php echo ssp_cmi_render_schedule( $d ); // phpcs:ignore ?>
    </ul>
    <button type="button" class="past-btn" id="past-btn" hidden></button>
    <button type="button" class="more-btn" id="more-btn" hidden aria-controls="akis-list"></button>
    <?php if ( ! $d['today'] ) : ?><p class="empty show">Bu gün için yayın akışı henüz yok. Güncel program için <a class="textlink" href="<?php echo esc_url( SSP_CMI_SCHEDULE_URL ); ?>">Yayın Akışı</a> sayfasına bakın.</p><?php endif; ?>
    <p class="empty" id="akis-empty">Bu kanalda bu gün maç yayını yok. Stüdyo programlarını görmek için yukarıdaki kutuyu işaretleyin.</p>
    <p class="akis-foot"><a class="textlink" href="<?php echo esc_url( SSP_CMI_SCHEDULE_URL ); ?>">Haftalık yayın akışı</a> <span>Saatler değişebilir; uygulamadaki Gelecek Yayınlar menüsünden takvime ekleyebilirsiniz.</span></p>
  </div>
</section>

<!-- ================================================================ KANALLAR -->
<section class="blok kanallar gri" id="spor-kanallari" aria-labelledby="kanal-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="kanal-h">Maç yayınlayan kanallar, tek uygulamada</h2>
      <p>TRT Spor ve TRT Spor Yıldız dahil spor kanallarını S Sport Plus'ın Canlı TV bölümünden izleyebilirsiniz. Her kanalın altında o günün maçları yer alır.</p>
    </div>
    <ul class="ch-list">
<?php echo ssp_cmi_render_guide( $d ); // phpcs:ignore ?>
    </ul>
    <p class="more-sport">Diğer spor kanalları: <?php foreach ( ssp_cmi_more_sport() as $n => $h ) { printf( '<a href="%s">%s</a> ', esc_url( $h ), esc_html( $n ) ); } ?></p>
  </div>
</section>

<!-- ================================================================ ÖZETLER + YOUTUBE -->
<section class="blok izle" id="ozetler" aria-labelledby="izle-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="izle-h">Maç özetleri ve YouTube canlı yayını</h2>
      <p>Maça Doğru ve Maçın Ardından gibi stüdyo programları S Sport Plus YouTube kanalında ücretsiz ve canlı. Dün oynanan maçların Türkçe özetleri de burada.</p>
    </div>
    <div class="izle-grid">
      <div>
        <div class="player" id="player">
          <?php if ( $p_id ) : ?>
          <button class="poster" type="button" id="poster" data-yt="<?php echo esc_attr( $p_id ); ?>" data-kind="<?php echo esc_attr( $p_kind ); ?>" aria-label="Videoyu oynat: <?php echo esc_attr( $p_title ); ?>">
            <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $p_id ); ?>/hqdefault.jpg" alt="" width="480" height="360" fetchpriority="low" decoding="async">
            <span class="play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="#fff"><path d="M6 4l15 8-15 8z"/></svg></span>
            <span><span class="onair p-badge"><?php echo esc_html( $p_badge ); ?></span></span>
            <span class="p-title"><?php echo esc_html( $p_title ); ?></span>
            <span class="p-sub"><?php echo esc_html( $p_sub ); ?></span>
          </button>
          <?php else : ?>
          <p class="p-none">Videolar şu an yüklenemedi. <a href="https://www.youtube.com/channel/<?php echo esc_attr( ssp_cmi_yt_channel() ); ?>">YouTube kanalımızı açın</a>.</p>
          <?php endif; ?>
        </div>
        <div class="now-playing">
          <span id="now-playing" aria-live="polite">Kaynak: <strong>S Sport Plus YouTube kanalı</strong></span>
          <?php if ( 'fixed' !== $p_kind ) : ?>
          <div class="src-btns" role="group" aria-label="Oynatıcı kaynağı">
            <button type="button" class="chip" aria-pressed="false" data-src="live" data-yt="<?php echo esc_attr( $ps['live'] ); ?>"<?php echo $ps['live'] ? '' : ' hidden'; ?>>Canlı yayın</button>
            <?php if ( $live ) : ?><button type="button" class="chip" aria-pressed="false" data-src="last" data-yt="<?php echo esc_attr( $live['id'] ); ?>" data-title="<?php echo esc_attr( $live_title ); ?>">Son canlı yayın</button><?php endif; ?>
          </div>
          <?php endif; ?>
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
        <p class="izle-foot"><a class="textlink" href="https://www.youtube.com/channel/<?php echo esc_attr( ssp_cmi_yt_channel() ); ?>">YouTube kanalına git</a></p>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================ LİGLER -->
<section class="blok ligler gri" id="ligler" aria-labelledby="lig-h">
  <div class="wrap">
    <div class="sec-head">
      <h2 id="lig-h">S Sport Plus'ta neler izleyebilirsiniz?</h2>
      <p>Her ay 700 saatten fazla canlı yayın. Kaçırılan maçlar Güncel Arşiv'e eklenir, Yakala İzle ile istediğiniz an başlatılır.</p>
    </div>
    <div class="idx">
      <div><h3>Futbol</h3><ul>
        <li><a href="<?php echo esc_url( $home ); ?>la-liga/">LaLiga</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>serie-a/">Serie A</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>bundesliga/">Bundesliga</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>efl-championship/">EFL Championship</a></li>
        <li class="minor">Suudi Arabistan Pro Lig</li>
        <li class="minor">Libertadores Kupası, Copa Sudamericana</li>
      </ul></div>
      <div><h3>Basketbol</h3><ul>
        <li><a href="<?php echo esc_url( $home ); ?>euroleague/">EuroLeague</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>nba/">NBA</a></li>
        <li class="minor">NCAA</li>
        <li class="minor">EuroLeague stüdyo programları</li>
      </ul></div>
      <div><h3>Dövüş sporları</h3><ul>
        <li><a href="<?php echo esc_url( $home ); ?>ufc/">UFC</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>pfl-izle/">PFL</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>one-championship-izle/">ONE Championship</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>zuffa-boxing-izle/">Zuffa Boxing</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>oktagon-mma-izle/">Oktagon MMA</a></li>
        <li class="minor">Cage Warriors</li>
      </ul></div>
      <div><h3>Motor sporları</h3><ul>
        <li><a href="<?php echo esc_url( $home ); ?>motogp/">MotoGP</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>worldsbk-dunya-superbike-sampiyonasi/">WorldSBK</a></li>
        <li class="minor">Moto2, Moto3</li>
        <li class="minor">WRC, IndyCar, NASCAR</li>
        <li class="minor">GT4 Avrupa Serisi</li>
      </ul></div>
      <div><h3>Diğer</h3><ul>
        <li><a href="<?php echo esc_url( $home ); ?>nfl/">NFL</a></li>
        <li><a href="<?php echo esc_url( $home ); ?>tenisin-ev-sahibi-s-sport-plus/">ATP Tenis</a></li>
      </ul></div>
    </div>
  </div>
</section>
