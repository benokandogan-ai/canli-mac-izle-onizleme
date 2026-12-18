<?php
/**
 * v1.8 lig yayın kutuları önizlemesi (build.php sonunda çağrılır; eklenti zaten yüklü).
 *
 * Her lig için sitedeki GERÇEK sayfayı çeker ve editörde yapılacak işin aynısını yapar:
 *   1. hero'daki <div class="ssp-XX-hero-meta">…</div> → [ssp_lig_kart lig="…"]…[/ssp_lig_kart]
 *   2. #paketler'den hemen önce                     → [ssp_lig_akis lig="…"]
 * Kısa kodların çıktısı eklentinin değiştirilmemiş PHP kodundan gelir.
 * Reklam/izleme betikleri önizlemeye alınmaz. Sayfa noindex'tir, canonical gerçek sayfayı gösterir.
 */

function onizleme_lig_div_sonu( $h, $bas ) {
	// $bas: '<div' konumu. Eşleşen </div>'in bittiği konumu döndürür.
	$d = 0;
	if ( ! preg_match_all( '#<div\b|</div\s*>#i', $h, $m, PREG_OFFSET_CAPTURE, $bas ) ) {
		return false;
	}
	foreach ( $m[0] as $x ) {
		$d += ( '<div' === strtolower( substr( $x[0], 0, 4 ) ) ) ? 1 : -1;
		if ( 0 === $d ) {
			return $x[1] + strlen( $x[0] );
		}
	}
	return false;
}

function onizleme_lig_sayfa( $slug, $out, $veri_dir ) {
	$url = "https://www.ssportplus.com/$slug/";
	$r   = wp_remote_get( $url, array( 'user-agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36' ) );
	$h   = ( $r && 200 === (int) $r['code'] && strpos( $r['body'], 'hero-meta' ) !== false ) ? $r['body'] : '';
	$yedek = "$veri_dir/lp-$slug.html";
	if ( $h ) {
		file_put_contents( $yedek, $h );
	} elseif ( is_readable( $yedek ) ) {
		$h = file_get_contents( $yedek );
		fwrite( STDERR, "  $slug: canlı sayfa alınamadı, önceki kopya kullanılıyor\n" );
	} else {
		fwrite( STDERR, "  UYARI $slug: sayfa alınamadı, atlandı\n" );
		return null;
	}

	// 1) hero'daki 3 kutu → [ssp_lig_kart]
	if ( ! preg_match( '#<div\s+class="ssp-[a-z0-9]+-hero-meta"#', $h, $m, PREG_OFFSET_CAPTURE ) ) {
		fwrite( STDERR, "  UYARI $slug: hero-meta bulunamadı\n" );
		return null;
	}
	$bas  = $m[0][1];
	$son  = onizleme_lig_div_sonu( $h, $bas );
	$asil = substr( $h, $bas, $son - $bas );
	$kart = call_user_func( $GLOBALS['__sc']['ssp_lig_kart'], array( 'lig' => $slug ), $asil );
	$h    = substr( $h, 0, $bas ) . $kart . substr( $h, $son );

	// 2) #paketler'den önce → [ssp_lig_akis]
	$akis = call_user_func( $GLOBALS['__sc']['ssp_lig_akis'], array( 'lig' => $slug ) );
	$p    = strpos( $h, 'id="paketler"' );
	$p    = false !== $p ? strrpos( substr( $h, 0, $p ), '<' ) : false;
	if ( false !== $p ) {
		$h = substr( $h, 0, $p ) . $akis . "\n" . substr( $h, $p );
	} else {
		fwrite( STDERR, "  UYARI $slug: #paketler bulunamadı, bölüm eklenmedi\n" );
	}

	// Önizleme düzeni: betikler çıkar, noindex, varlıklar göreli yoldan.
	$h = preg_replace( '#<script\b(?![^>]*application/(ld\+)?json)[^>]*>.*?</script>#is', '', $h );
	$h = preg_replace( '#<noscript\b.*?</noscript>#is', '', $h );
	$h = preg_replace( '#<meta[^>]+name=[\'"]robots[\'"][^>]*>|<link[^>]+rel=[\'"]canonical[\'"][^>]*>#i', '', $h );
	$h = str_replace( array( '"eklenti/assets/', "'eklenti/assets/", '(eklenti/assets/' ), array( '"../../eklenti/assets/', "'../../eklenti/assets/", '(../../eklenti/assets/' ), $h );

	$bas_ek = '<meta name="robots" content="noindex, nofollow"><link rel="canonical" href="' . esc_attr( $url ) . '">'
		. '<link rel="stylesheet" href="../../eklenti/assets/lig.css?v=' . SSP_CMI_VERSION . '">';
	$h      = preg_replace( '#<head([^>]*)>#i', '<head$1>' . $bas_ek, $h, 1 );

	$tr   = new DateTimeZone( 'Europe/Istanbul' );
	$simd = ( new DateTimeImmutable( 'now', $tr ) )->format( 'Y-m-d\TH:i' );
	$ad   = esc_html( ssp_cmi_lig_bul( $slug )['ad'] );
	$bant = '<div id="onz-bant" style="position:relative;z-index:99999;background:#ffd34d;color:#16181b;font:600 13px/1.5 system-ui,sans-serif;padding:8px 16px;text-align:center;display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:4px 12px"><span>'
		. 'ÖNİZLEME (ssportplus.com değildir) · ' . $ad . ' sayfası sitedeki hâliyle çekildi, kutular eklentinin v' . SSP_CMI_VERSION . ' koduyla eklendi · Veri: <b>'
		. ( new DateTimeImmutable( 'now', $tr ) )->format( 'd.m.Y H:i' ) . ' TSİ</b> · 30 dakikada bir yenilenir · <a href="../" style="color:inherit">Diğer ligler</a></span>'
		. '<form style="display:inline-flex;flex-wrap:wrap;gap:6px;align-items:center" onsubmit="location.search=\'simule=\'+this.t.value;return false">'
		. '<label for="onz-t">Simülasyon:</label><input id="onz-t" name="t" type="datetime-local" value="' . $simd . '" style="font:inherit;padding:2px 4px">'
		. '<button style="font:inherit;padding:2px 10px">Göster</button> <a href="./" style="color:inherit">Şimdi</a></form></div>';
	$h    = preg_replace( '#<body([^>]*)>#i', '<body$1>' . $bant, $h, 1 );

	// Simülasyon (yalnızca önizleme): ?simule=YYYY-MM-DDTHH:MM (TSİ) → veri paketindeki "now".
	// Sitede aynı iş sunucuda ?simule= ile yapılır.
	$js = '<script>(function(){var q=/[?&]simule=(\d{4}-\d\d-\d\dT\d\d:\d\d)/.exec(location.search);if(!q)return;'
		. 'var t=Math.floor(Date.parse(q[1]+":00+03:00")/1000);if(!t)return;document.getElementById("onz-t").value=q[1];'
		. '[].forEach.call(document.querySelectorAll("script.ssp-lig-veri"),function(s){var p=JSON.parse(s.textContent);p.now=t;s.textContent=JSON.stringify(p)});})();</script>'
		. '<script>window.SSP_LIG=' . wp_json_encode( array( 'rest' => "../../lig-$slug.json", 'ssp' => '../../eklenti/assets/img/lig/ssp.svg' ), JSON_UNESCAPED_SLASHES ) . '</script>'
		. '<script src="../../eklenti/assets/lig.js?v=' . SSP_CMI_VERSION . '"></script>';
	$h    = preg_replace( '#</body>#i', $js . '</body>', $h, 1 );

	@mkdir( "$out/lig/$slug", 0777, true );
	file_put_contents( "$out/lig/$slug/index.html", $h );
	// REST yanıtının aynısı (eski kalmış sayfa buradan yeniler)
	$paket = ssp_cmi_lig_paket( ssp_cmi_lig_bul( $slug ) );
	$paket['logo'] = str_replace( 'eklenti/assets/', '../../eklenti/assets/', $paket['logo'] );
	file_put_contents( "$out/lig-$slug.json", wp_json_encode( $paket, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	return $paket;
}

function onizleme_ligler( $out, $veri_dir ) {
	$satir = '';
	foreach ( ssp_cmi_ligler() as $slug => $l ) {
		$p = onizleme_lig_sayfa( $slug, $out, $veri_dir );
		if ( null === $p ) {
			continue;
		}
		$now   = time();
		$canli = count( array_filter( $p['maclar'], function ( $m ) use ( $now ) { return $m['t'] <= $now; } ) );
		$n     = count( $p['maclar'] );
		fwrite( STDERR, "  lig/$slug: yayın=$n canlı=$canli\n" );
		$durum = $n ? ( $canli ? "<b style=\"color:#d20515\">$canli canlı</b> · " : '' ) . "bu hafta $n yayın" : 'bu hafta yayın yok (orijinal 3 kutu görünür)';
		$satir .= '<li><a href="' . esc_attr( $slug ) . '/">' . esc_html( $l['ad'] ) . '</a> <span>' . $durum . '</span></li>';
	}
	$tr = new DateTimeZone( 'Europe/Istanbul' );
	file_put_contents( "$out/lig/index.html", '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Önizleme – Lig yayın kutuları</title>'
		. '<style>body{font:16px/1.6 system-ui,sans-serif;color:#1e2246;max-width:720px;margin:48px auto;padding:0 20px}li{margin:8px 0}a{color:#d20515;font-weight:700}span{color:#68707d}</style></head><body>'
		. '<h1>Lig yayın kutuları – önizleme</h1><p>Her sayfa sitedeki gerçek lig sayfasının kopyasıdır; hero kartı ve "sıradaki maçlar" bölümü eklentinin v' . SSP_CMI_VERSION . ' koduyla eklendi. Veri: '
		. ( new DateTimeImmutable( 'now', $tr ) )->format( 'd.m.Y H:i' ) . ' TSİ, 30 dakikada bir yenilenir.</p><ul>' . $satir . '</ul>'
		. '<p>Başka bir saati denemek için sayfanın üstündeki <b>Simülasyon</b> alanını kullanın (ör. <code>?simule=2026-12-19T17:40</code>).</p></body></html>' );
}
