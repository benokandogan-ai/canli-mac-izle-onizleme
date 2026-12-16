<?php
/**
 * Değişen bölümlerin HTML'i. Hem sayfa şablonu hem REST yanıtı bu fonksiyonları kullanır;
 * böylece önbellekten gelen eski sayfa da aynı işaretlemeyle güncellenir.
 */
defined( 'ABSPATH' ) || exit;

function ssp_cmi_slug( $name ) {
	return sanitize_title( $name );
}

function ssp_cmi_slot( array $i, array $d ) {
	$names  = $i['ch'];
	$kind   = ssp_cmi_is_program( $i ) ? 'program' : 'mac';
	$slugs  = implode( ' ', array_map( 'ssp_cmi_slug', $names ) );
	$tv     = array_values( array_diff( $names, array( 'S Sport Plus' ) ) );
	$ch_txt = $tv ? implode( ' · ', $tv ) : 'S Sport Plus';
	$app    = ( array( 'S Sport Plus' ) === $names ) ? '<span class="slot-app">yalnızca uygulamada</span>' : '';
	$dt     = $d['day_iso'] . 'T' . $i['start'] . ':00+03:00';
	$cat    = '' !== $i['cat'] ? '<span class="slot-cat">' . esc_html( $i['cat'] ) . '</span>' : '';

	return sprintf(
		'<li class="slot" data-kind="%1$s" data-ch="%2$s" data-start="%3$s"><time datetime="%4$s">%3$s</time>'
		. '<div class="slot-what"><span class="slot-title">%5$s</span><span class="slot-sub"><span class="slot-ch">%6$s</span>%7$s%8$s</span></div>'
		. '<span class="slot-state"></span></li>',
		esc_attr( $kind ), esc_attr( $slugs ), esc_html( $i['start'] ), esc_attr( $dt ),
		esc_html( $i['name'] ), esc_html( $ch_txt ), $cat, $app
	);
}

/** Hero paneli için sunucu tarafı tahmin: şu andan sonra başlayan / son 2 saatte başlamış ilk 4 maç. JS saate göre yeniden seçer. */
function ssp_cmi_render_next( array $d ) {
	$now  = (int) ( new DateTimeImmutable( 'now', ssp_cmi_tz() ) )->format( 'G' ) * 60 + (int) ( new DateTimeImmutable( 'now', ssp_cmi_tz() ) )->format( 'i' );
	$pick = array();
	foreach ( $d['matches'] as $m ) {
		list( $h, $mi ) = array_map( 'intval', explode( ':', $m['start'] ) );
		if ( $h * 60 + $mi + 120 > $now ) {
			$pick[] = $m;
		}
		if ( count( $pick ) === 4 ) {
			break;
		}
	}
	if ( ! $pick ) {
		return '<li class="slot slot-none"><div class="slot-what"><span class="slot-title">Bugünün maçları sona erdi.</span><span class="slot-sub">Yarının programı için <a class="textlink" href="' . esc_url( SSP_CMI_SCHEDULE_URL ) . '">yayın akışına</a> bakın.</span></div></li>';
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
	$html  = '<button type="button" class="chip" aria-pressed="true" data-filter="all">Tüm kanallar</button>';
	foreach ( $order as $c ) {
		$html .= sprintf( '<button type="button" class="chip" aria-pressed="false" data-filter="%s">%s</button>', esc_attr( ssp_cmi_slug( $c ) ), esc_html( $c ) );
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
		$games = array_values( array_filter( $d['matches'], function ( $i ) use ( $name ) {
			return in_array( $name, $i['ch'], true );
		} ) );
		$plate = $meta['logo']
			? sprintf( '<img src="%s" alt="%s logosu" width="281" height="281" loading="lazy" decoding="async">', esc_url( $meta['logo'] ), esc_attr( $name ) )
			: '<span class="plate-word">S Sport<b>+</b></span>';
		if ( $games ) {
			$li = '';
			foreach ( array_slice( $games, 0, 3 ) as $g ) {
				$li .= sprintf( '<li><time>%s</time> %s <span>%s</span></li>', esc_html( $g['start'] ), esc_html( $g['name'] ), esc_html( $g['cat'] ) );
			}
			$body = '<ul class="ch-lineup">' . $li . '</ul>';
			if ( count( $games ) > 3 ) {
				$body .= '<p class="ch-more">+' . ( count( $games ) - 3 ) . ' maç daha</p>';
			}
		} else {
			$body = '<p class="ch-empty">Bugün maç yayını yok; kanal 7/24 canlı.</p>';
		}
		if ( 'S Sport Plus' === $name ) {
			$note = '<p class="ch-note">Televizyonda olmayan, yalnızca uygulamada yayınlanan maçlar.</p>';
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

function ssp_cmi_render_tv() {
	$out   = '';
	$total = 0;
	foreach ( ssp_cmi_tv_groups() as $group => $list ) {
		$li = '';
		foreach ( $list as $c ) {
			$total++;
			$inner = sprintf( '<span class="tile-plate"><img src="%s" alt="" width="281" height="281" loading="lazy" decoding="async"></span><span class="tile-name">%s</span>', esc_url( $c['logo'] ), esc_html( $c['name'] ) );
			$li   .= $c['href'] ? sprintf( '<li><a href="%s" class="tile">%s</a></li>', esc_url( $c['href'] ), $inner ) : '<li><span class="tile">' . $inner . '</span></li>';
		}
		$out .= sprintf( '<div class="tv-group"><h3>%s</h3><ul class="tiles">%s</ul></div>', esc_html( $group ), $li );
	}
	return array( $out, $total );
}
