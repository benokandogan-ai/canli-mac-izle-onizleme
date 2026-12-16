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

/**
 * Simülasyon: ?simule=2026-12-17T20:00 ile sayfa o an gelmiş gibi gösterilir
 * (yalnızca görünüm; önbellek ve veri değişmez). Geçersiz değer yok sayılır.
 * Kapatmak için wp-config.php: define( 'SSP_CMI_SIMULATION', false );
 */
function ssp_cmi_sim() {
	static $sim = false;
	if ( false !== $sim ) {
		return $sim;
	}
	$sim = null;
	if ( ! SSP_CMI_SIMULATION || empty( $_GET['simule'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $sim;
	}
	$raw = sanitize_text_field( wp_unslash( $_GET['simule'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/', $raw, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		$h   = isset( $m[4] ) ? min( 23, (int) $m[4] ) : 12;
		$mi  = isset( $m[5] ) ? min( 59, (int) $m[5] ) : 0;
		$sim = new DateTimeImmutable( sprintf( '%s-%s-%s %02d:%02d:00', $m[1], $m[2], $m[3], $h, $mi ), ssp_cmi_tz() );
	}
	return $sim;
}

/** Şu an (simülasyon varsa simüle edilen an), Türkiye saatiyle. */
function ssp_cmi_now() {
	$sim = ssp_cmi_sim();
	return $sim ? $sim : new DateTimeImmutable( 'now', ssp_cmi_tz() );
}

function ssp_cmi_today() {
	return ssp_cmi_now()->format( 'Ymd' );
}

/** Akışta verisi bulunan, bugünden sonraki günler (simülasyon seçicisi için). */
function ssp_cmi_available_days() {
	$real = ( new DateTimeImmutable( 'now', ssp_cmi_tz() ) )->format( 'Ymd' );
	$days = array();
	foreach ( ssp_cmi_get_schedule() as $i ) {
		if ( $i['date'] >= $real ) {
			$days[ $i['date'] ] = true;
		}
	}
	$days = array_map( 'strval', array_keys( $days ) ); // PHP sayısal anahtarları int'e çevirir
	sort( $days );
	return $days;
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
	return ssp_cmi_cached( 'ssp_cmi_schedule', 'ssp_cmi_fetch_schedule', SSP_CMI_SCHEDULE_TTL, $force );
}

/**
 * Önbellek (bayat-iken-sun): ziyaretçi hiçbir zaman dış isteği beklemez.
 *  - Taze veri varsa onu döndürür.
 *  - Süresi dolmuşsa eldeki son veriyi HEMEN döndürür ve yenilemeyi arka plana
 *    (WP-Cron) bırakır. Kilit sayesinde aynı anda yalnızca tek bir yenileme çalışır.
 *  - Hiç veri yoksa (ilk kurulum) tek seferlik, kilitli olarak hemen çeker.
 */
function ssp_cmi_cached( $key, $fetcher, $ttl, $force = false ) {
	$last = get_option( $key . '_last', array() );
	if ( ! $force ) {
		$fresh = get_transient( $key );
		if ( is_array( $fresh ) ) {
			return $fresh;
		}
		// WP-Cron hiç çalışmazsa (ör. önbellekli sitelerde az ziyaret) veri sonsuza dek bayat kalmasın:
		// 90 dakikadan eskiyse beklemeden, kilitli olarak bu istekte yenile.
		$age = time() - (int) get_option( $key . '_time', 0 );
		if ( $last && $age > 90 * MINUTE_IN_SECONDS && ! get_transient( $key . '_lock' ) ) {
			$last = array(); // aşağıdaki senkron yola düş
		}
		if ( $last ) {
			if ( ! get_transient( $key . '_lock' ) ) {
				set_transient( $key . '_lock', 1, 2 * MINUTE_IN_SECONDS );
				if ( ! wp_next_scheduled( 'ssp_cmi_refresh_one', array( $key ) ) ) {
					wp_schedule_single_event( time(), 'ssp_cmi_refresh_one', array( $key ) );
				}
			}
			return $last;
		}
		if ( get_transient( $key . '_lock' ) ) {
			return array(); // başka bir istek zaten çekiyor
		}
	}
	set_transient( $key . '_lock', 1, MINUTE_IN_SECONDS );
	$items = call_user_func( $fetcher );
	if ( ! $last ) {
		$last = get_option( $key . '_last', array() );
	}
	if ( $items ) {
		set_transient( $key, $items, $ttl );
		update_option( $key . '_last', $items, false );
		update_option( $key . '_time', time(), false );
	} else {
		// Kaynak çöktü: 5 dk boyunca tekrar denenmez, son iyi veri kullanılır.
		set_transient( $key, $last, 5 * MINUTE_IN_SECONDS );
		$items = $last;
	}
	delete_transient( $key . '_lock' );
	return $items;
}

function ssp_cmi_fetch_schedule() {
	$res = wp_remote_get( SSP_CMI_SCHEDULE_URL, array(
		'timeout'             => 12,
		'limit_response_size' => 4 * 1024 * 1024,
		'user-agent' => 'SSP-CanliMacIzle/' . SSP_CMI_VERSION . '; ' . home_url(),
	) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	return ssp_cmi_keep_yesterday( ssp_cmi_parse_schedule( wp_remote_retrieve_body( $res ) ) );
}

/**
 * Yayın akışı sayfası gece yarısı önceki günü listeden çıkarır. Gece yarısını geçen maçlar (ör. 23:30)
 * kaybolmasın diye, yeni veride dünün yayınları yoksa eldeki son veriden dünün yayınları korunur.
 * Yalnızca bir önceki gün tutulur; veri birikmez.
 */
function ssp_cmi_keep_yesterday( $items ) {
	if ( ! $items ) {
		return $items;
	}
	$y = ( new DateTimeImmutable( 'now', ssp_cmi_tz() ) )->modify( '-1 day' )->format( 'Ymd' );
	foreach ( $items as $i ) {
		if ( $i['date'] === $y ) {
			return $items;
		}
	}
	$keep = array_values( array_filter( (array) get_option( 'ssp_cmi_schedule_last', array() ), function ( $i ) use ( $y ) {
		return is_array( $i ) && isset( $i['date'] ) && $i['date'] === $y;
	} ) );
	return $keep ? array_merge( $keep, $items ) : $items;
}

/** /yayin-akisi/ HTML'ini ayrıştırır. Tarih, satırdaki "Takvime ekle" ICS verisinden okunur. */
function ssp_cmi_parse_schedule( $html ) {
	if ( ! class_exists( 'DOMDocument' ) || ! $html || false === strpos( $html, 'streaming-time' ) ) {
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
/**
 * YouTube önbelleği hangi kanala ait? Kanal panelden (ya da kodla) değişirse
 * eski kanalın videoları ve canlı durumu atılır; ayarın nasıl değiştiği önemli değil.
 */
function ssp_cmi_yt_cache_check() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$ch   = ssp_cmi_yt_channel();
	if ( get_option( 'ssp_cmi_yt_for' ) === $ch ) {
		return;
	}
	foreach ( array( 'ssp_cmi_videos', 'ssp_cmi_live' ) as $k ) {
		delete_transient( $k );
		delete_option( $k . '_last' );
		delete_option( $k . '_time' );
	}
	update_option( 'ssp_cmi_yt_for', $ch, false );
}

function ssp_cmi_get_videos( $force = false ) {
	ssp_cmi_yt_cache_check();
	return ssp_cmi_cached( 'ssp_cmi_videos', 'ssp_cmi_fetch_videos', SSP_CMI_VIDEOS_TTL, $force );
}

function ssp_cmi_fetch_videos() {
	$url = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( ssp_cmi_yt_channel() );
	$res = wp_remote_get( $url, array( 'timeout' => 10, 'limit_response_size' => 1024 * 1024 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	return ssp_cmi_parse_videos( wp_remote_retrieve_body( $res ) );
}

function ssp_cmi_parse_videos( $xml ) {
	if ( ! function_exists( 'simplexml_load_string' ) || ! $xml ) {
		return array();
	}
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

/* ------------------------------------------------------------------ */
/* YouTube: kanal şu an canlı mı?                                      */
/* ------------------------------------------------------------------ */

/**
 * Kanalın /live sayfasından şu anki canlı yayını bulur. Yalnızca REST (/canli)
 * çağırır; sayfa çizimi YouTube'a hiç gitmez. 3 dakikada en fazla 1 istek.
 * Dönüş: ['id'=>'abc..'|'', 'title'=>..]  (boş dizi = anlaşılamadı → son bilinen durum kullanılır)
 */
function ssp_cmi_get_live( $force = false ) {
	ssp_cmi_yt_cache_check();
	return ssp_cmi_cached( 'ssp_cmi_live', 'ssp_cmi_fetch_live', 3 * MINUTE_IN_SECONDS, $force );
}

function ssp_cmi_fetch_live() {
	$res = wp_remote_get( 'https://www.youtube.com/channel/' . rawurlencode( ssp_cmi_yt_channel() ) . '/live', array(
		'timeout'             => 8,
		'limit_response_size' => 3 * 1024 * 1024,
		'user-agent'          => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
		'headers'             => array( 'Accept-Language' => 'tr-TR,tr;q=0.9', 'Cookie' => 'SOCS=CAI; CONSENT=YES+' ),
	) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	return ssp_cmi_parse_live( wp_remote_retrieve_body( $res ) );
}

function ssp_cmi_parse_live( $html ) {
	$html = (string) $html;
	// Canlı yayın sayfası: oynatıcının videosu + "isLive":true (2026 Aralık itibarıyla YouTube'un yapısı).
	if ( false !== strpos( $html, '"isLive":true' )
		&& preg_match( '#"currentVideoEndpoint":\{.{0,600}?/watch\?v=([A-Za-z0-9_-]{11})#s', $html, $v ) ) {
		$title = '';
		if ( preg_match( '#"videoPrimaryInfoRenderer":\{"title":\{"runs":\[\{"text":"((?:[^"\\\\]|\\\\.)*)"#', $html, $t ) ) {
			$title = (string) json_decode( '"' . $t[1] . '"' );
		}
		return array( 'id' => $v[1], 'title' => wp_strip_all_tags( $title ), 'checked' => time() );
	}
	// Kanal canlı değilse /live, kanalın ana sayfasını döndürür.
	if ( preg_match( '#<link rel="canonical" href="https://www\.youtube\.com/(channel/|@)#', $html ) ) {
		return array( 'id' => '', 'title' => '', 'checked' => time() );
	}
	return array(); // izin/robot sayfası ya da yapı değişti: anlaşılamadı → son bilinen durum
}

/** Oynatıcının ilk durumu (sayfa çizimi): YouTube'a gitmez, son bilinen sonucu kullanır. */
function ssp_cmi_player_state( $d ) {
	$s     = ssp_cmi_settings();
	$state = array( 'mode' => $s['yt_mode'], 'live' => '', 'live_title' => '', 'fixed' => '' );
	if ( 'video' === $s['yt_mode'] ) {
		$state['fixed'] = ssp_cmi_yt_id( $s['yt_video'] );
		if ( ! $state['fixed'] ) {
			$state['mode'] = 'last';
		}
	} elseif ( 'auto' === $s['yt_mode'] && ! ssp_cmi_sim() ) {
		ssp_cmi_yt_cache_check();
		$l = get_option( 'ssp_cmi_live_last', array() );
		// 30 dakikadan eski "canlı" bilgisine güvenme; tarayıcı zaten REST ile tazeler.
		if ( ! empty( $l['id'] ) && time() - (int) ( $l['checked'] ?? 0 ) < 30 * MINUTE_IN_SECONDS ) {
			$state['live']       = $l['id'];
			$state['live_title'] = $l['title'];
		}
	}
	return $state;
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

/**
 * Şablonun ve REST yanıtının ortak kullandığı, tek güne süzülmüş veri.
 * $day verilmezse bugün (ya da simüle edilen gün).
 */
function ssp_cmi_view_data( $day = null ) {
	static $cache = array();
	$day = ( $day && preg_match( '/^\d{8}$/', (string) $day ) ) ? (string) $day : ssp_cmi_today();
	if ( isset( $cache[ $day ] ) ) {
		return $cache[ $day ];
	}
	$all   = ssp_cmi_get_schedule();
	$today = array();
	foreach ( $all as $i ) {
		if ( $i['date'] === $day ) {
			// Kanal adlarını görüntülerken eşle: panelde eklenen takma ad, önbellek beklemeden geçerli olur.
			$i['ch']  = array_values( array_unique( array_map( 'ssp_cmi_channel_alias', $i['ch'] ) ) );
			$today[] = $i;
		}
	}
	$n_own = count( array_filter( $today, function ( $i ) {
		return ! ssp_cmi_is_program( $i );
	} ) );

	// Gece yarısını geçen yayınlar: önceki günün geç saatte (SSP_CMI_GECE_BASI ve sonrası) başlayıp henüz
	// bitmemiş yayınları bugünün listesinin başında "Dün" etiketiyle gösterilir; bitince "Biten yayınlar"a geçer.
	if ( 0 === strcmp( $day, ssp_cmi_now()->format( 'Ymd' ) ) ) {
		$prev    = ssp_cmi_now()->modify( '-1 day' )->format( 'Ymd' );
		$now_m   = (int) ssp_cmi_now()->format( 'G' ) * 60 + (int) ssp_cmi_now()->format( 'i' );
		$carry   = array();
		foreach ( $all as $i ) {
			if ( $i['date'] !== $prev || $i['start'] < SSP_CMI_GECE_BASI ) {
				continue;
			}
			list( $h, $mi ) = array_map( 'intval', explode( ':', $i['start'] ) );
			$win = ssp_cmi_is_program( $i ) ? 30 : 120;
			if ( $now_m + 1440 < $h * 60 + $mi + $win ) {
				$i['ch']  = array_values( array_unique( array_map( 'ssp_cmi_channel_alias', $i['ch'] ) ) );
				$i['dun'] = true;
				$carry[]  = $i;
			}
		}
		$today = array_merge( $carry, $today );
	}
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

	$dt  = DateTimeImmutable::createFromFormat( 'Ymd', $day, ssp_cmi_tz() );
	$now = ssp_cmi_now();
	$cmp = strcmp( $day, $now->format( 'Ymd' ) );
	// Günün kaçıncı dakikasındayız: gelecek gün -1 (hiçbiri başlamadı), geçmiş gün 1440 (hepsi bitti).
	$now_min = 0 === $cmp ? (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' ) : ( $cmp > 0 ? -1 : 1440 );
	$cache[ $day ] = array(
		'day'        => $day,
		'day_iso'    => $dt->format( 'Y-m-d' ),
		'day_label'  => ssp_cmi_day_label( $dt ),
		'today'      => $today,
		'matches'    => $matches,
		'n_match'    => $n_own, // dünden devam eden maçlar sayılmaz
		'highlights' => $highlights,
		'live_last'  => $live_last,
		'now_min'    => $now_min,
		'is_today'   => 0 === $cmp,
	);
	return $cache[ $day ];
}

function ssp_cmi_day_label( DateTimeImmutable $d ) {
	$months = array( 1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' );
	return (int) $d->format( 'j' ) . ' ' . $months[ (int) $d->format( 'n' ) ];
}
