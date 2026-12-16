<?php
/**
 * Değişen bölümlerin HTML'i. Hem sayfa şablonu hem REST yanıtı bu fonksiyonları kullanır;
 * böylece önbellekten gelen eski sayfa da aynı işaretlemeyle güncellenir.
 */
defined( 'ABSPATH' ) || exit;

function ssp_cmi_slug( $name ) {
	return sanitize_title( $name );
}

/** Kanalın küçük logosu (inc/config.php'deki listeden); yoksa boş. */
function ssp_cmi_channel_logo( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( ssp_cmi_sport_channels() as $n => $meta ) {
			$map[ $n ] = $meta['logo'] ? $meta['logo'] : ( 'S Sport Plus' === $n ? SSP_CMI_URL . 'assets/img/ssportplus-logo.webp' : '' );
		}
	}
	return isset( $map[ $name ] ) ? $map[ $name ] : '';
}

function ssp_cmi_slot( array $i, array $d ) {
	$names = $i['ch'];
	$kind  = ssp_cmi_is_program( $i ) ? 'program' : 'mac';
	$slugs = implode( ' ', array_map( 'ssp_cmi_slug', $names ) );
	$dun   = ! empty( $i['dun'] );
	$iso   = $dun ? substr( $i['date'], 0, 4 ) . '-' . substr( $i['date'], 4, 2 ) . '-' . substr( $i['date'], 6, 2 ) : $d['day_iso'];
	$dt    = $iso . 'T' . $i['start'] . ':00+03:00';
	$cat   = '' !== $i['cat'] ? '<span class="slot-cat">' . esc_html( $i['cat'] ) . '</span>' : '';
	if ( $dun ) {
		$cat = '<span class="slot-dun">Dün gece başladı</span>' . $cat;
	}

	// TV kanalı varsa S Sport Plus logosunu gösterme (hepsi zaten uygulamada); en fazla 2 logo.
	$show = array_values( array_diff( $names, array( 'S Sport Plus' ) ) );
	$show = $show ? $show : array( 'S Sport Plus' );
	$logos = '';
	$plain = array();
	foreach ( $show as $n ) {
		$src = ssp_cmi_channel_logo( $n );
		if ( $src && substr_count( $logos, '<img' ) < 2 ) {
			$logos .= sprintf( '<img src="%s" alt="%s" title="%s" width="36" height="36" loading="lazy" decoding="async"%s>', esc_url( $src ), esc_attr( $n ), esc_attr( $n ), 'S Sport Plus' === $n ? ' class="own"' : '' );
		} else {
			$plain[] = $n;
		}
	}
	// Logo tek başına her zaman anlaşılmıyor: kanal adı da küçük harflerle yazılır.
	$ch = '<span class="slot-ch">' . esc_html( implode( ' · ', $show ) ) . '</span>';
	$sub = $ch . $cat;

	return sprintf(
		'<li class="slot" data-kind="%1$s" data-ch="%2$s" data-start="%3$s"%9$s><time datetime="%4$s">%3$s</time>'
		. '<span class="slot-logo%8$s">%5$s</span>'
		. '<div class="slot-what"><span class="slot-title">%6$s</span><span class="slot-sub">%7$s</span></div>'
		. '<span class="slot-state"></span></li>',
		esc_attr( $kind ), esc_attr( $slugs ), esc_html( $i['start'] ), esc_attr( $dt ),
		$logos, esc_html( $i['name'] ), $sub, substr_count( $logos, '<img' ) > 1 ? ' two' : '',
		$dun ? ' data-dun="1"' : ''
	);
}

/** "bugün" ya da "17 Aralık'ta" gibi gün ifadesi (simülasyon ve REST ile başka gün gösterilirken). */
function ssp_cmi_day_word( array $d, $cap = false ) {
	if ( ! empty( $d['is_today'] ) ) {
		return $cap ? 'Bugün' : 'bugün';
	}
	return $d['day_label'];
}

/** Sıradaki maçlar paneli için sunucu tarafı seçim: henüz bitmemiş ilk 4 maç. JS saate göre yeniden seçer. */
function ssp_cmi_render_next( array $d ) {
	$now  = (int) $d['now_min'];
	$pick = array();
	foreach ( $d['matches'] as $m ) {
		list( $h, $mi ) = array_map( 'intval', explode( ':', $m['start'] ) );
		if ( $h * 60 + $mi + 120 - ( empty( $m['dun'] ) ? 0 : 1440 ) > $now ) {
			$pick[] = $m;
		}
		if ( count( $pick ) === 4 ) {
			break;
		}
	}
	if ( ! $pick ) {
		$msg = $d['matches'] ? ssp_cmi_day_word( $d, true ) . ' oynanan maçlar sona erdi.' : ssp_cmi_day_word( $d, true ) . ' maç yayını yok.';
		return '<li class="slot slot-none"><div class="slot-what"><span class="slot-title">' . esc_html( $msg ) . '</span><span class="slot-sub">Sonraki günler için <a class="textlink" href="' . esc_url( SSP_CMI_SCHEDULE_URL ) . '">yayın akışına</a> bakın.</span></div></li>';
	}
	return implode( "\n", array_map( function ( $m ) use ( $d ) {
		return ssp_cmi_slot( $m, $d );
	}, $pick ) );
}

function ssp_cmi_render_filters( array $d ) {
	$count = array();
	foreach ( $d['today'] as $i ) {
		foreach ( $i['ch'] as $c ) {
			$count[ $c ] = isset( $count[ $c ] ) ? $count[ $c ] + 1 : 1;
		}
	}
	$order = array_values( array_intersect( ssp_cmi_filter_order(), array_keys( $count ) ) );
	$order = array_merge( $order, array_diff( array_keys( $count ), $order ) );
	// S Sport Plus her zaman ilk sırada ve lacivert (panelde sırası ne olursa olsun).
	$own = array_search( 'S Sport Plus', $order, true );
	if ( false !== $own ) {
		array_splice( $order, $own, 1 );
		array_unshift( $order, 'S Sport Plus' );
	}
	$html  = '<button type="button" class="chip" aria-pressed="true" data-filter="all">Tüm kanallar</button>';
	foreach ( $order as $c ) {
		$html .= sprintf( '<button type="button" class="chip%s" aria-pressed="false" data-filter="%s">%s</button>', 'S Sport Plus' === $c ? ' chip--ssp' : '', esc_attr( ssp_cmi_slug( $c ) ), esc_html( $c ) );
	}
	return $html;
}

function ssp_cmi_render_schedule( array $d ) {
	if ( ! $d['today'] ) {
		return '';
	}
	return implode( "\n", array_map( function ( $i ) use ( $d ) {
		return ssp_cmi_slot( $i, $d );
	}, $d['today'] ) );
}

function ssp_cmi_render_guide( array $d ) {
	$rows = array();
	foreach ( ssp_cmi_sport_channels() as $name => $meta ) {
		if ( isset( $meta['card'] ) && ! $meta['card'] ) {
			continue;
		}
		$games = array_values( array_filter( $d['matches'], function ( $i ) use ( $name ) {
			return in_array( $name, $i['ch'], true );
		} ) );
		$logo  = $meta['logo'] ? $meta['logo'] : SSP_CMI_URL . 'assets/img/ssportplus-logo.webp';
		$plate = sprintf( '<img src="%s" alt="%s logosu" width="281" height="281" loading="lazy" decoding="async"%s>', esc_url( $logo ), esc_attr( $name ), $meta['logo'] ? '' : ' class="own"' );
		if ( $games ) {
			$li = '';
			foreach ( array_slice( $games, 0, 3 ) as $g ) {
				$li .= sprintf( '<li><time>%s</time><span>%s</span></li>', esc_html( $g['start'] ), esc_html( $g['name'] ) );
			}
			$body = '<ul class="ch-lineup">' . $li . '</ul>';
			if ( count( $games ) > 3 ) {
				$body .= '<p class="ch-more">+' . ( count( $games ) - 3 ) . ' maç daha</p>';
			}
		} else {
			$body = '<p class="ch-empty">' . esc_html( ssp_cmi_day_word( $d, true ) ) . ' maç yayını yok; kanal 7/24 canlı.</p>';
		}
		if ( 'S Sport Plus' === $name ) {
			$note = '';
			$link = '<a class="ch-link" href="' . esc_url( $meta['href'] ) . '">Üye ol, uygulamada izle</a>';
		} else {
			$note = '';
			$link = sprintf( '<a class="ch-link" href="%s">%s canlı izle</a>', esc_url( $meta['href'] ), esc_html( $name ) );
		}
		$cls    = 0 === strpos( $name, 'TRT' ) ? ' ch--trt' : '';
		$rows[] = sprintf( '<li class="ch%s"><div class="plate">%s</div><div class="ch-body"><h3>%s</h3>%s%s%s</div></li>', $cls, $plate, esc_html( $name ), $note, $body, $link );
	}
	return implode( "\n", $rows );
}

function ssp_cmi_video_parts( $title ) {
	$t     = str_replace( array( 'TÜRKÇE ÖZET | ', 'ÖZET | ' ), '', $title );
	$parts = array_map( 'trim', explode( '|', $t ) );
	return array( array_shift( $parts ), implode( ' · ', $parts ) );
}

function ssp_cmi_render_videos( array $d ) {
	$html = '';
	foreach ( $d['highlights'] as $v ) {
		list( $match, $comp ) = ssp_cmi_video_parts( $v['title'] );
		$branch = preg_match( '/EuroLeague|NBA|Basketbol|EuroCup|BSL/i', $v['title'] ) ? 'basketbol' : 'futbol';
		$html  .= sprintf(
			'<li class="vid" data-branch="%1$s"><a href="https://www.youtube.com/watch?v=%2$s" data-yt="%2$s" data-title="%3$s özeti">'
			. '<span class="vid-thumb"><img src="https://i.ytimg.com/vi/%2$s/mqdefault.jpg" alt="" width="320" height="180" loading="lazy" decoding="async"></span>'
			. '<span class="vid-text"><span class="vid-title">%4$s</span><span class="vid-meta">%5$s</span></span></a></li>' . "\n",
			esc_attr( $branch ), esc_attr( $v['id'] ), esc_attr( $match ), esc_html( $match ), esc_html( $comp )
		);
	}
	return $html;
}
