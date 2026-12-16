<?php
/**
 * Otomatik veri: yayın akışı (/yayin-akisi/) ve YouTube özetleri.
 *
 * Her kaynak iki katmanda saklanır:
 *  - transient: kısa süreli önbellek (15 / 30 dk)
 *  - option "…_last": en son BAŞARILI sonuç. Kaynak geçici olarak çökerse
 *    sayfa boş kalmaz, son iyi veri gösterilir.
 */
defined( 'ABSPATH' ) || exit;

function ssp_cmi_tz() {
	return new DateTimeZone( 'Europe/Istanbul' );
}

function ssp_cmi_today() {
	return ( new DateTimeImmutable( 'now', ssp_cmi_tz() ) )->format( 'Ymd' );
}

/* ------------------------------------------------------------------ */
/* Yayın akışı                                                         */
/* ------------------------------------------------------------------ */

/**
 * Tüm günlerin yayınları: [ ['date'=>'20261216','start'=>'19:00','name'=>..,'cat'=>..,'ch'=>[..]], ... ]
 * İleride tema içindeki veri fonksiyonu doğrudan kullanılmak istenirse
 * 'ssp_cmi_schedule_items' filtresiyle bu kaynak tamamen değiştirilebilir.
 */
function ssp_cmi_get_schedule( $force = false ) {
	$pre = apply_filters( 'ssp_cmi_schedule_items', null );
	if ( is_array( $pre ) ) {
		return $pre;
	}
	$key = 'ssp_cmi_schedule';
	if ( ! $force ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	$items = ssp_cmi_fetch_schedule();
	if ( $items ) {
		set_transient( $key, $items, SSP_CMI_SCHEDULE_TTL );
		update_option( $key . '_last', $items, false );
		return $items;
	}
	// Kaynağa ulaşılamadı: son iyi veriyi kısa süreliğine önbelleğe al, sürekli yeniden denemesin.
	$last = get_option( $key . '_last', array() );
	set_transient( $key, $last, 5 * MINUTE_IN_SECONDS );
	return $last;
}

function ssp_cmi_fetch_schedule() {
	$res = wp_remote_get( SSP_CMI_SCHEDULE_URL, array(
		'timeout'    => 12,
		'user-agent' => 'SSP-CanliMacIzle/' . SSP_CMI_VERSION . '; ' . home_url(),
	) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	return ssp_cmi_parse_schedule( wp_remote_retrieve_body( $res ) );
}

/** /yayin-akisi/ HTML'ini ayrıştırır. Tarih, satırdaki "Takvime ekle" ICS verisinden okunur. */
function ssp_cmi_parse_schedule( $html ) {
	if ( ! $html || false === strpos( $html, 'streaming-time' ) ) {
		return array();
	}
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
	libxml_clear_errors();
	$xp    = new DOMXPath( $dom );
	$items = array();
	$seen  = array();

	foreach ( $xp->query( '//div[contains(concat(" ",normalize-space(@class)," ")," streaming-time ")]' ) as $timeNode ) {
		$row = $timeNode->parentNode; // uk-grid satırı
		$start = trim( $timeNode->textContent );
		if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $start ) ) {
			continue;
		}
		$name = $xp->query( './/*[contains(@class,"streaming-name")]//h3', $row )->item( 0 );
		$cat  = $xp->query( './/*[contains(@class,"streaming-explanation")]', $row )->item( 0 );
		$cal  = $xp->query( './/*[contains(@class,"streaming-calendar")]//a/@href', $row )->item( 0 );
		$chs  = array();
		foreach ( $xp->query( './/*[contains(@class,"streaming-channels")]//img/@alt', $row ) as $alt ) {
			$n = ssp_cmi_channel_alias( $alt->value );
			if ( '' !== $n && ! in_array( $n, $chs, true ) ) {
				$chs[] = $n;
			}
		}
		$date = '';
		if ( $cal && preg_match( '/base64,([A-Za-z0-9+\/=]+)/', $cal->value, $m ) ) {
			$ics = base64_decode( $m[1] );
			if ( $ics && preg_match( '/DTSTART[^:]*:(\d{8})T/', $ics, $d ) ) {
				$date = $d[1];
			}
		}
		if ( ! $date || ! $name ) {
			continue;
		}
		$item = array(
			'date'  => $date,
			'start' => str_pad( $start, 5, '0', STR_PAD_LEFT ),
			'name'  => ssp_cmi_fix_text( trim( preg_replace( '/\s+/u', ' ', $name->textContent ) ) ),
			'cat'   => ssp_cmi_fix_text( $cat ? trim( preg_replace( '/\s+/u', ' ', $cat->textContent ) ) : '' ),
			'ch'    => $chs ? $chs : array( 'S Sport Plus' ),
		);
		$sig = $item['date'] . $item['start'] . $item['name'];
		if ( isset( $seen[ $sig ] ) ) {
			continue;
		}
		$seen[ $sig ] = true;
		$items[]      = $item;
	}
	usort( $items, function ( $a, $b ) {
		return strcmp( $a['date'] . $a['start'], $b['date'] . $b['start'] );
	} );
	return $items;
}

/** Akış verisinde noktasız gelen Türkçe harfleri ve marka yazımlarını düzeltir. */
function ssp_cmi_fix_text( $t ) {
	$map = apply_filters( 'ssp_cmi_text_fixes', array(
		'Programi' => 'Programı', 'Şampiyonasi' => 'Şampiyonası', 'Kadinlar' => 'Kadınlar', 'Kupasi' => 'Kupası',
		'Açik' => 'Açık', 'Kizilyildiz' => 'Kızılyıldız', 'Kadin FK' => 'Kadın FK', 'Euroleague' => 'EuroLeague',
		'FiVB' => 'FIVB', 'Turnuvasi' => 'Turnuvası', 'Yarisi' => 'Yarışı', 'Maçi' => 'Maçı',
	) );
	return strtr( $t, $map );
}

function ssp_cmi_is_program( $i ) {
	return false !== mb_stripos( $i['cat'], 'program' ) || false !== mb_stripos( $i['cat'], 'özet' )
		|| false === strpos( $i['name'], '–' ) && false === strpos( $i['name'], ' - ' );
}

/* ------------------------------------------------------------------ */
/* YouTube                                                             */
/* ------------------------------------------------------------------ */

/** [ ['id'=>..,'title'=>..,'published'=>ISO,'desc'=>..], ... ] en yeniden eskiye */
function ssp_cmi_get_videos( $force = false ) {
	$key = 'ssp_cmi_videos';
	if ( ! $force ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	$items = ssp_cmi_fetch_videos();
	if ( $items ) {
		set_transient( $key, $items, SSP_CMI_VIDEOS_TTL );
		update_option( $key . '_last', $items, false );
		return $items;
	}
	$last = get_option( $key . '_last', array() );
	set_transient( $key, $last, 5 * MINUTE_IN_SECONDS );
	return $last;
}

function ssp_cmi_fetch_videos() {
	$url = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( SSP_CMI_YT_CHANNEL );
	$res = wp_remote_get( $url, array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	return ssp_cmi_parse_videos( wp_remote_retrieve_body( $res ) );
}

function ssp_cmi_parse_videos( $xml ) {
	libxml_use_internal_errors( true );
	$feed = simplexml_load_string( $xml );
	libxml_clear_errors();
	if ( ! $feed ) {
		return array();
	}
	$out = array();
	foreach ( $feed->entry as $e ) {
		$yt    = $e->children( 'http://www.youtube.com/xml/schemas/2015' );
		$media = $e->children( 'http://search.yahoo.com/mrss/' );
		$id    = (string) $yt->videoId;
		if ( ! preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) {
			continue;
		}
		$out[] = array(
			'id'        => $id,
			'title'     => trim( (string) $e->title ),
			'published' => (string) $e->published,
			'desc'      => $media->group ? trim( (string) $media->group->children( 'http://search.yahoo.com/mrss/' )->description ) : '',
		);
	}
	return $out;
}

function ssp_cmi_is_highlight( $v ) {
	return false !== mb_strpos( $v['title'], 'ÖZET' );
}

function ssp_cmi_is_live_show( $v ) {
	return false !== mb_strpos( $v['title'], 'CANLI' );
}

/* ------------------------------------------------------------------ */
/* Görünüm verisi                                                      */
/* ------------------------------------------------------------------ */

/** Şablonun ve REST yanıtının ortak kullandığı, bugüne süzülmüş veri. */
function ssp_cmi_view_data() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$day   = ssp_cmi_today();
	$all   = ssp_cmi_get_schedule();
	$today = array_values( array_filter( $all, function ( $i ) use ( $day ) {
		return $i['date'] === $day;
	} ) );
	$matches = array_values( array_filter( $today, function ( $i ) {
		return ! ssp_cmi_is_program( $i );
	} ) );

	$videos     = ssp_cmi_get_videos();
	$highlights = array_slice( array_values( array_filter( $videos, 'ssp_cmi_is_highlight' ) ), 0, 8 );
	$live_last  = null;
	foreach ( $videos as $v ) {
		if ( ssp_cmi_is_live_show( $v ) ) {
			$live_last = $v;
			break;
		}
	}
	if ( ! $live_last && $videos ) {
		$live_last = $videos[0];
	}

	$dt = DateTimeImmutable::createFromFormat( 'Ymd', $day, ssp_cmi_tz() );
	$cache = array(
		'day'        => $day,
		'day_iso'    => $dt->format( 'Y-m-d' ),
		'day_label'  => ssp_cmi_day_label( $dt ),
		'today'      => $today,
		'matches'    => $matches,
		'n_match'    => count( $matches ),
		'highlights' => $highlights,
		'live_last'  => $live_last,
	);
	return $cache;
}

function ssp_cmi_day_label( DateTimeImmutable $d ) {
	$months = array( 1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' );
	return (int) $d->format( 'j' ) . ' ' . $months[ (int) $d->format( 'n' ) ];
}
