<?php
/**
 * Lig sayfaları (/bundesliga/, /euroleague/ …) için yayın kutuları.
 *
 * İki kısa kod, ikisi de yayın akışından (/yayin-akisi/) otomatik beslenir:
 *
 *  [ssp_lig_kart lig="bundesliga"] …hero'daki orijinal kutular… [/ssp_lig_kart]
 *      Hero'daki 3 bilgi kutusunun yerine "Canlı / Sıradaki maç" kartı. Bu hafta o ligden
 *      yayın yoksa arasına yazılan orijinal kutular aynen görünür.
 *
 *  [ssp_lig_akis lig="bundesliga"]
 *      "Bundesliga'da sıradaki maçlar" bölümü. Bu hafta yayın yoksa hiçbir şey basmaz.
 *
 * lig="" boş bırakılırsa sayfanın adresi (bundesliga, la-liga …) kullanılır.
 * Canlı / sıradaki / bitti kararı tarayıcıda verilir: sayfa CDN'de saatlerce kalsa da
 * rozet doğru dakikada değişir; veri eskiyse tarayıcı güncelini REST'ten alır.
 * Takım adları hiçbir yerde kısaltılmaz ya da kesilmez.
 */
defined( 'ABSPATH' ) || exit;

/** Varsayılan ligler. Anahtar = sayfanın adresi. Panelden (Ayarlar → Lig yayın kutuları) değiştirilir. */
function ssp_cmi_lig_varsayilan() {
	return array(
		'euroleague' => array( 'ad' => 'EuroLeague', 'kat' => 'EuroLeague', 'sure' => 120, 'baslik' => 'EuroLeague’de sıradaki maçlar' ),
		'bundesliga' => array( 'ad' => 'Bundesliga', 'kat' => 'Almanya Bundesliga', 'sure' => 120, 'baslik' => 'Bundesliga’da sıradaki maçlar' ),
		'la-liga'    => array( 'ad' => 'LaLiga', 'kat' => 'İspanya La Liga', 'sure' => 120, 'baslik' => 'LaLiga’da sıradaki maçlar' ),
		'serie-a'    => array( 'ad' => 'Serie A', 'kat' => 'İtalya Serie A', 'sure' => 120, 'baslik' => 'Serie A’da sıradaki maçlar' ),
		'motogp'     => array( 'ad' => 'MotoGP', 'kat' => 'MotoGP', 'sure' => 75, 'baslik' => 'MotoGP’de sıradaki yayınlar' ),
		'nba'        => array( 'ad' => 'NBA', 'kat' => 'NBA', 'sure' => 150, 'baslik' => 'NBA’de sıradaki maçlar' ),
		'nfl'        => array( 'ad' => 'NFL', 'kat' => 'NFL', 'sure' => 210, 'baslik' => 'NFL’de sıradaki maçlar' ),
	);
}

/** Bir ligin tüm alanları (panel kaydı + varsayılan). */
function ssp_cmi_lig_alanlari( array $l, $slug ) {
	$ad = isset( $l['ad'] ) && '' !== $l['ad'] ? (string) $l['ad'] : $slug;
	return array(
		'slug'     => $slug,
		'ad'       => $ad,
		'kat'      => isset( $l['kat'] ) ? (string) $l['kat'] : '',
		'sure'     => max( 30, min( 600, (int) ( $l['sure'] ?? 120 ) ) ),
		'baslik'   => ! empty( $l['baslik'] ) ? (string) $l['baslik'] : $ad . ' sıradaki maçlar',
		'aciklama' => ! empty( $l['aciklama'] ) ? (string) $l['aciklama'] : 'Bu hafta S Sport Plus’ta yayınlanacak ' . $ad . ' maçları ve şu an yayında olanlar. Saatler Türkiye saatidir.',
		'logo'     => ! empty( $l['logo'] ) ? (string) $l['logo'] : ( is_readable( SSP_CMI_DIR . 'assets/img/lig/' . $slug . '.png' ) ? SSP_CMI_URL . 'assets/img/lig/' . $slug . '.png' : '' ),
		'izle'     => ! empty( $l['izle'] ) ? (string) $l['izle'] : SSP_CMI_SIGNUP_URL,
	);
}

/** Tüm ligler: slug => alanlar. */
function ssp_cmi_ligler() {
	static $all = null;
	if ( null === $all ) {
		$o   = get_option( 'ssp_cmi_ligler', array() );
		$src = is_array( $o ) && $o ? $o : ssp_cmi_lig_varsayilan();
		$all = array();
		foreach ( $src as $slug => $l ) {
			$slug = sanitize_key( $slug );
			if ( '' !== $slug && is_array( $l ) ) {
				$all[ $slug ] = ssp_cmi_lig_alanlari( $l, $slug );
			}
		}
		$all = apply_filters( 'ssp_cmi_ligler', $all );
	}
	return $all;
}

/** Kısa koddaki lig="…" ya da sayfanın adresi. */
function ssp_cmi_lig_bul( $slug ) {
	$slug = sanitize_key( (string) $slug );
	if ( '' === $slug ) {
		$p    = get_queried_object();
		$slug = $p instanceof WP_Post ? $p->post_name : '';
	}
	$all = ssp_cmi_ligler();
	return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
}

/** Türkçe büyük/küçük harf duyarsız karşılaştırma için. */
function ssp_cmi_lig_norm( $s ) {
	$s = str_replace( array( 'İ', 'I' ), array( 'i', 'ı' ), trim( preg_replace( '/\s+/u', ' ', (string) $s ) ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
}

/** Akış satırı bu lige mi ait? Kategori, paneldeki adlardan biriyle birebir eşleşmeli ("Bundesliga 2" ayrı kalır). */
function ssp_cmi_lig_eslesir( array $lig, array $i ) {
	static $cache = array();
	if ( ! isset( $cache[ $lig['slug'] ] ) ) {
		$cache[ $lig['slug'] ] = array_filter( array_map( 'ssp_cmi_lig_norm', explode( ',', $lig['kat'] ) ) );
	}
	return in_array( ssp_cmi_lig_norm( $i['cat'] ?? '' ), $cache[ $lig['slug'] ], true );
}

/**
 * Ligin bitmemiş yayınları (dünün gece yarısını geçenleri dahil), tarayıcıya gidecek biçimde:
 * [ ['d'=>'20261219','s'=>'17:30','t'=>epoch,'e'=>epoch,'n'=>ad,'c'=>[kanallar]], … ]
 */
function ssp_cmi_lig_maclar( array $lig ) {
	$tz    = ssp_cmi_tz();
	$now   = ssp_cmi_now()->getTimestamp();
	$out   = array();
	$seen  = array();
	foreach ( ssp_cmi_get_schedule() as $i ) {
		if ( ! is_array( $i ) || empty( $i['date'] ) || empty( $i['start'] ) || ! ssp_cmi_lig_eslesir( $lig, $i ) ) {
			continue;
		}
		$dt = DateTimeImmutable::createFromFormat( 'Ymd H:i', $i['date'] . ' ' . $i['start'], $tz );
		if ( ! $dt ) {
			continue;
		}
		$t = $dt->getTimestamp();
		$e = $t + $lig['sure'] * 60;
		$k = $t . '|' . $i['name'];
		if ( $e <= $now || isset( $seen[ $k ] ) ) {
			continue;
		}
		$seen[ $k ] = true;
		$ch         = array_values( array_unique( array_map( 'ssp_cmi_channel_alias', (array) ( $i['ch'] ?? array() ) ) ) );
		$out[]      = array(
			'd' => (string) $i['date'],
			's' => (string) $i['start'],
			't' => $t,
			'e' => $e,
			'n' => (string) $i['name'],
			'c' => $ch ? $ch : array( 'S Sport Plus' ),
		);
	}
	usort( $out, function ( $a, $b ) {
		return $a['t'] - $b['t'];
	} );
	return $out;
}

/** Tarayıcıya giden paket (sayfaya gömülür, REST de aynısını verir). */
function ssp_cmi_lig_paket( array $lig ) {
	return array(
		'lig'    => $lig['slug'],
		'ad'     => $lig['ad'],
		'gen'    => time(),
		'now'    => ssp_cmi_sim() ? ssp_cmi_now()->getTimestamp() : 0, // simülasyonda sunucunun "şimdi"si
		'baslik' => $lig['baslik'],
		'acik'   => $lig['aciklama'],
		'logo'   => $lig['logo'],
		'izle'   => $lig['izle'],
		'akis'   => SSP_CMI_SCHEDULE_URL,
		'maclar' => ssp_cmi_lig_maclar( $lig ),
	);
}

/* ------------------------------------------------------------------ */
/* Görünüm (tarayıcıdaki assets/lig.js aynı işaretlemeyi üretir)        */
/* ------------------------------------------------------------------ */

const SSP_CMI_GUNLER = array( 'Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi' );
const SSP_CMI_GUN_KISA = array( 'Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt' );
const SSP_CMI_AYLAR = array( 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' );

/** 0 = bugün, 1 = yarın … (Türkiye takvimine göre) */
function ssp_cmi_lig_gun_farki( $ymd, $now ) {
	$a = DateTimeImmutable::createFromFormat( '!Ymd', $ymd, ssp_cmi_tz() );
	$b = DateTimeImmutable::createFromFormat( '!Ymd', $now->format( 'Ymd' ), ssp_cmi_tz() );
	return $a && $b ? (int) round( ( $a->getTimestamp() - $b->getTimestamp() ) / DAY_IN_SECONDS ) : 99;
}

function ssp_cmi_lig_gun_basligi( $ymd, $now ) {
	$d = DateTimeImmutable::createFromFormat( '!Ymd', $ymd, ssp_cmi_tz() );
	if ( ! $d ) {
		return '';
	}
	$f   = ssp_cmi_lig_gun_farki( $ymd, $now );
	$tam = SSP_CMI_GUNLER[ (int) $d->format( 'w' ) ] . ', ' . $d->format( 'j' ) . ' ' . SSP_CMI_AYLAR[ (int) $d->format( 'n' ) - 1 ];
	if ( 0 === $f ) {
		return 'Bugün · ' . $d->format( 'j' ) . ' ' . SSP_CMI_AYLAR[ (int) $d->format( 'n' ) - 1 ];
	}
	return 1 === $f ? 'Yarın · ' . $tam : $tam;
}

function ssp_cmi_lig_kalan( $dk ) {
	if ( $dk < 60 ) {
		return max( 1, $dk ) . ' dk';
	}
	if ( $dk < 1440 ) {
		return intdiv( $dk, 60 ) . ' sa' . ( $dk % 60 ? ' ' . ( $dk % 60 ) . ' dk' : '' );
	}
	return intdiv( $dk, 1440 ) . ' gün';
}

function ssp_cmi_lig_kanal( array $m ) {
	return esc_html( implode( ' · ', $m['c'] ) );
}

/** Maç adını basar; ad aynen kalır, yalnızca tire bir önceki takıma yapışır (satır başında tek başına kalmasın). */
function ssp_cmi_lig_ad( $n ) {
	return preg_replace( '/\s+([–-])\s+/u', '&nbsp;$1 ', esc_html( $n ) );
}

/** "A – B" → [A, B]; değilse [ad]. Ad olduğu gibi kalır. */
function ssp_cmi_lig_takimlar( $n ) {
	$p = preg_split( '/\s+[–-]\s+/u', $n, 2 );
	return 2 === count( $p ) ? $p : array( $n );
}

function ssp_cmi_lig_filigran( array $lig, $cls ) {
	$h = '';
	if ( $lig['logo'] ) {
		$h .= '<span class="' . $cls . ' lig" style="--m:url(\'' . esc_url( $lig['logo'] ) . '\')" aria-hidden="true"></span>';
	}
	return $h . '<span class="' . $cls . ' ssp" style="--m:url(\'' . esc_url( SSP_CMI_URL . 'assets/img/lig/ssp.svg' ) . '\')" aria-hidden="true"></span>';
}

/** Hero kartı; yayın yoksa ''. */
function ssp_cmi_lig_kart_html( array $lig, array $maclar, $now ) {
	if ( ! $maclar ) {
		return '';
	}
	$ts    = $now->getTimestamp();
	$f     = $maclar[0];
	$canli = $f['t'] <= $ts;
	$n_l   = count( array_filter( $maclar, function ( $m ) use ( $ts ) {
		return $m['t'] <= $ts;
	} ) );
	$fark = ssp_cmi_lig_gun_farki( $f['d'], $now );
	$gun  = 0 === $fark ? 'Bugün' : ( 1 === $fark ? 'Yarın' : SSP_CMI_GUNLER[ (int) DateTimeImmutable::createFromFormat( '!Ymd', $f['d'], ssp_cmi_tz() )->format( 'w' ) ] );
	$dk   = (int) ceil( ( $f['t'] - $ts ) / 60 );
	$ne   = $canli ? $f['s'] . '’da başladı' : ( $dk <= 180 ? $gun . ' ' . $f['s'] . ' · ' . ssp_cmi_lig_kalan( $dk ) . ' sonra' : $gun . ' ' . $f['s'] );
	$yan  = array_slice( $maclar, 1, $n_l > 1 ? 3 : 2 );

	$h  = '<div class="ssp-yam' . ( $canli ? ' is-live' : '' ) . '">' . ssp_cmi_lig_filigran( $lig, 'ssp-yam-wm' );
	$h .= '<div class="ssp-yam-main"><div class="ssp-yam-top"><span class="ssp-yam-badge">' . ( $canli ? 'Canlı' : 'Sıradaki maç' ) . '</span><span class="ssp-yam-when">' . esc_html( $ne ) . '</span></div>';
	$h .= '<p class="ssp-yam-match">' . ssp_cmi_lig_ad( $f['n'] ) . '</p>';
	$h .= '<span class="ssp-yam-ch">' . ( $canli ? '<b>Şu an yayında</b> · ' : '' ) . ssp_cmi_lig_kanal( $f ) . '</span></div>';
	$h .= '<div class="ssp-yam-side"><span class="ssp-yam-label">' . ( $n_l > 1 ? 'Şu an ' . ( $n_l - 1 ) . ' maç daha canlı' : ( $yan ? 'Sonra' : 'Sıradaki yayınlar' ) ) . '</span>';
	if ( $yan ) {
		$h .= '<ul>';
		foreach ( $yan as $m ) {
			$l   = $m['t'] <= $ts;
			$fk  = ssp_cmi_lig_gun_farki( $m['d'], $now );
			$on  = 0 === $fk ? '' : ( 1 === $fk ? 'Yarın ' : SSP_CMI_GUN_KISA[ (int) DateTimeImmutable::createFromFormat( '!Ymd', $m['d'], ssp_cmi_tz() )->format( 'w' ) ] . ' ' );
			$h  .= '<li' . ( $l ? ' class="is-live"' : '' ) . '><time datetime="' . esc_attr( gmdate( 'c', $m['t'] ) ) . '">' . ( $l ? 'CANLI' : esc_html( $on . $m['s'] ) ) . '</time><span>' . ssp_cmi_lig_ad( $m['n'] ) . '</span></li>';
		}
		$h .= '</ul>';
	} else {
		$h .= '<p class="ssp-yam-bos">Bu hafta başka ' . esc_html( $lig['ad'] ) . ' yayını yok.</p>';
	}
	$h .= '<a class="ssp-yam-link" href="' . esc_url( SSP_CMI_SCHEDULE_URL ) . '" data-hedef="ssp-ya-' . esc_attr( $lig['slug'] ) . '">Tüm maçlar <span aria-hidden="true">↓</span></a></div></div>';
	return $h;
}

/** "Sıradaki maçlar" bölümünün içi; yayın yoksa ''. */
function ssp_cmi_lig_akis_html( array $lig, array $maclar, $now ) {
	if ( ! $maclar ) {
		return '';
	}
	$ts    = $now->getTimestamp();
	$f     = $maclar[0];
	$canli = $f['t'] <= $ts;
	$tk    = ssp_cmi_lig_takimlar( $f['n'] );
	$dk    = (int) ceil( ( $f['t'] - $ts ) / 60 );
	$id    = 'ssp-ya-h-' . $lig['slug'];

	$h  = '<div class="ssp-ya-wrap"><div class="ssp-ya-panel">';
	$h .= '<div class="ssp-ya-head"><div><div class="ssp-ya-eyebrow">' . esc_html( $lig['ad'] ) . ' yayın akışı</div><h2 id="' . esc_attr( $id ) . '">' . esc_html( $lig['baslik'] ) . '</h2><p class="ssp-ya-desc">' . esc_html( $lig['aciklama'] ) . '</p></div>';
	$h .= '<a class="ssp-ya-all" href="' . esc_url( SSP_CMI_SCHEDULE_URL ) . '">Tüm yayın akışı <span aria-hidden="true">→</span></a></div>';
	$h .= '<div class="ssp-ya-grid"><article class="ssp-ya-feat' . ( $canli ? ' is-live' : '' ) . '">' . ssp_cmi_lig_filigran( $lig, 'ssp-ya-wm' );
	$h .= '<span class="ssp-ya-badge">' . ( $canli ? 'Canlı' : 'Sıradaki maç' ) . '</span>';
	$h .= '<h3 class="ssp-ya-match">' . ( 2 === count( $tk ) ? '<span>' . esc_html( $tk[0] ) . '</span><span class="vs" aria-hidden="true">VS</span><span class="ssp-sr"> – </span><span>' . esc_html( $tk[1] ) . '</span>' : esc_html( $f['n'] ) ) . '</h3>';
	$h .= '<p class="ssp-ya-meta">' . ( $canli
		? '<strong>Şu an yayında</strong> · ' . ssp_cmi_lig_kanal( $f ) . ' · ' . esc_html( $f['s'] ) . '’da başladı'
		: '<strong>' . esc_html( str_replace( ' · ', ', ', ssp_cmi_lig_gun_basligi( $f['d'], $now ) ) . ' ' . $f['s'] ) . '</strong> · ' . ssp_cmi_lig_kanal( $f ) . '<br>Başlamasına ' . esc_html( ssp_cmi_lig_kalan( $dk ) ) ) . '</p>';
	$h .= '<div class="ssp-ya-cta"><a class="ssp-ya-btn" href="' . esc_url( $lig['izle'] ) . '">' . ( $canli ? 'Hemen İzle' : esc_html( $lig['ad'] ) . ' Canlı İzle' ) . '</a></div></article>';

	$liste = array_slice( $maclar, 1, 5 );
	$fazla = count( $maclar ) - 1 - count( $liste );
	$h    .= '<div class="ssp-ya-list">';
	$gun   = '';
	foreach ( $liste as $m ) {
		if ( $m['d'] !== $gun ) {
			$h  .= ( $gun ? '</ul>' : '' ) . '<h3 class="ssp-ya-day">' . esc_html( ssp_cmi_lig_gun_basligi( $m['d'], $now ) ) . '</h3><ul>';
			$gun = $m['d'];
		}
		$l  = $m['t'] <= $ts;
		$h .= '<li' . ( $l ? ' class="is-live"' : '' ) . '><time datetime="' . esc_attr( gmdate( 'c', $m['t'] ) ) . '">' . ( $l ? 'CANLI' : esc_html( $m['s'] ) ) . '</time><span class="tm">' . ssp_cmi_lig_ad( $m['n'] ) . '</span><span class="ssp-ya-ch">' . ssp_cmi_lig_kanal( $m ) . '</span></li>';
	}
	$h .= $gun ? '</ul>' : '<p class="ssp-ya-desc">Bu hafta başka ' . esc_html( $lig['ad'] ) . ' yayını yok.</p>';
	if ( $fazla > 0 ) {
		$h .= '<a class="ssp-ya-more" href="' . esc_url( SSP_CMI_SCHEDULE_URL ) . '">+' . (int) $fazla . ' maç daha yayın akışında</a>';
	}
	return $h . '</div></div></div></div>';
}

/* ------------------------------------------------------------------ */
/* Kısa kodlar                                                         */
/* ------------------------------------------------------------------ */

/** Sayfaya her lig için bir kez veri paketini gömer. */
function ssp_cmi_lig_veri_etiketi( array $lig ) {
	static $basildi = array();
	if ( isset( $basildi[ $lig['slug'] ] ) ) {
		return '';
	}
	$basildi[ $lig['slug'] ] = true;
	return '<script type="application/json" class="ssp-lig-veri" data-lig="' . esc_attr( $lig['slug'] ) . '">'
		. wp_json_encode( ssp_cmi_lig_paket( $lig ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP )
		. '</script>';
}

add_shortcode( 'ssp_lig_kart', function ( $atts, $content = '' ) {
	$atts = shortcode_atts( array( 'lig' => '' ), $atts, 'ssp_lig_kart' );
	$lig  = ssp_cmi_lig_bul( $atts['lig'] );
	$asil = trim( (string) $content );
	if ( ! $lig ) {
		return $asil; // tanımsız lig: orijinal kutular aynen
	}
	ssp_cmi_lig_varliklar();
	$kart = ssp_cmi_lig_kart_html( $lig, ssp_cmi_lig_maclar( $lig ), ssp_cmi_now() );
	// Kart, sarılan kutunun sınıfını alır: hero'daki boşluk ve hizalama aynen korunur.
	$sinif = preg_match( '/^<div\s+class="([^"]+)"/', $asil, $m ) ? $m[1] : '';
	return '<div class="ssp-yam-yer" data-lig="' . esc_attr( $lig['slug'] ) . '">'
		. '<div class="' . esc_attr( trim( $sinif . ' ssp-yam-host' ) ) . '"' . ( $kart ? '' : ' hidden' ) . '>' . $kart . '</div>'
		. '<div class="ssp-yam-asil"' . ( $kart ? ' hidden' : '' ) . '>' . $asil . '</div>'
		. ssp_cmi_lig_veri_etiketi( $lig ) . '</div>';
} );

add_shortcode( 'ssp_lig_akis', function ( $atts ) {
	$atts = shortcode_atts( array( 'lig' => '' ), $atts, 'ssp_lig_akis' );
	$lig  = ssp_cmi_lig_bul( $atts['lig'] );
	if ( ! $lig ) {
		return '';
	}
	ssp_cmi_lig_varliklar();
	$ic = ssp_cmi_lig_akis_html( $lig, ssp_cmi_lig_maclar( $lig ), ssp_cmi_now() );
	return '<section class="ssp-ya" id="ssp-ya-' . esc_attr( $lig['slug'] ) . '" data-lig="' . esc_attr( $lig['slug'] ) . '" aria-labelledby="ssp-ya-h-' . esc_attr( $lig['slug'] ) . '"' . ( $ic ? '' : ' hidden' ) . '>'
		. $ic . '</section>' . ssp_cmi_lig_veri_etiketi( $lig );
} );

/* ------------------------------------------------------------------ */
/* CSS/JS yalnızca kısa kod olan sayfada                              */
/* ------------------------------------------------------------------ */

function ssp_cmi_lig_sayfada_mi() {
	$p = get_queried_object();
	return is_singular() && $p instanceof WP_Post
		&& ( has_shortcode( $p->post_content, 'ssp_lig_kart' ) || has_shortcode( $p->post_content, 'ssp_lig_akis' ) );
}

function ssp_cmi_lig_varliklar() {
	if ( did_action( 'wp_enqueue_scripts' ) && ! wp_style_is( 'ssp-cmi-lig' ) ) {
		// Kısa kod beklenmedik bir yerde (ör. bir desende) çalıştı: yine de yükle.
		wp_enqueue_style( 'ssp-cmi-lig', SSP_CMI_URL . 'assets/lig.css', array(), SSP_CMI_VERSION );
	}
	if ( ! wp_script_is( 'ssp-cmi-lig' ) ) {
		ssp_cmi_lig_js_kaydet();
	}
}

function ssp_cmi_lig_js_kaydet() {
	wp_enqueue_script( 'ssp-cmi-lig', SSP_CMI_URL . 'assets/lig.js', array(), SSP_CMI_VERSION, true );
	wp_localize_script( 'ssp-cmi-lig', 'SSP_LIG', array(
		'rest' => esc_url_raw( rest_url( 'ssp-cmi/v1/lig' ) ),
		'ssp'  => esc_url_raw( SSP_CMI_URL . 'assets/img/lig/ssp.svg' ),
	) );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ssp_cmi_lig_sayfada_mi() ) {
		wp_enqueue_style( 'ssp-cmi-lig', SSP_CMI_URL . 'assets/lig.css', array(), SSP_CMI_VERSION );
		ssp_cmi_lig_js_kaydet();
	}
}, 20 );

/* REST: önbellekteki eski sayfa güncel listeyi buradan alır (CDN'de 5 dk saklanabilir). */
add_action( 'rest_api_init', function () {
	register_rest_route( 'ssp-cmi/v1', '/lig', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'l' => array(
				'required'          => true,
				'validate_callback' => function ( $v ) {
					return is_string( $v ) && (bool) preg_match( '/^[a-z0-9_-]{1,40}$/', $v );
				},
			),
		),
		'callback'            => function ( $req ) {
			$lig = ssp_cmi_lig_bul( $req->get_param( 'l' ) );
			if ( ! $lig ) {
				return new WP_Error( 'ssp_lig_yok', 'Lig bulunamadı.', array( 'status' => 404 ) );
			}
			$r = new WP_REST_Response( ssp_cmi_lig_paket( $lig ) );
			$r->header( 'Cache-Control', 'public, max-age=300' );
			return $r;
		},
	) );
} );
