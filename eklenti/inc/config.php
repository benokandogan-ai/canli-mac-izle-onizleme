<?php
/**
 * Elle düzenlenebilen sabit içerik: kanal listesi, takma adlar, SSS.
 * Günlük değişen hiçbir şey burada yok; o veriler inc/data.php ile otomatik gelir.
 */
defined( 'ABSPATH' ) || exit;

const SSP_CMI_CDN = 'https://static.ssportplus.com/wp-content/uploads/';

/**
 * Kanal listesi. Panelden (Ayarlar → Canlı Maç İzle) düzenlenir; panelde hiç kayıt
 * yoksa aşağıdaki varsayılanlar kullanılır.
 * Satır: name, logo (URL), href (link), card (kanal kartlarında göster), aliases (akıştaki diğer yazımlar, virgülle).
 */
function ssp_cmi_default_channels() {
	return array(
		array( 'name' => 'TRT Spor', 'href' => '/canli-tv/trt-spor-canli-izle/', 'logo' => SSP_CMI_CDN . '2026/11/TRT-Spor-281x281.png', 'card' => 1, 'aliases' => '' ),
		array( 'name' => 'TRT Spor Yıldız', 'href' => '/canli-tv/', 'logo' => SSP_CMI_CDN . '2026/11/TRT-Spor-Y%E2%94%80%E2%96%92ld%E2%94%80%E2%96%92z-281x281.png', 'card' => 1, 'aliases' => 'TRT Spor Yildiz' ),
		array( 'name' => 'S Sport', 'href' => '/canli-tv/s-sport-tv-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/S-Sport-Logo-1-281x281.avif', 'card' => 1, 'aliases' => '' ),
		array( 'name' => 'S Sport 2', 'href' => '/canli-tv/s-sport-2-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/S-Sport-2-logo-1-281x281.avif', 'card' => 1, 'aliases' => '' ),
		array( 'name' => 'Eurosport', 'href' => '/canli-tv/eurosport-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/Eurosport-281x281.png', 'card' => 1, 'aliases' => 'Eurosport1' ),
		array( 'name' => 'Eurosport 2', 'href' => '/canli-tv/eurosport-2-canli-izle-2/', 'logo' => SSP_CMI_CDN . '2024/03/Eurosport-2-281x281.png', 'card' => 1, 'aliases' => 'Eurosport2' ),
		array( 'name' => 'Fenerbahçe TV', 'href' => '/canli-tv/fenerbahce-tv-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/Fenerbahc%E2%95%A0oe-TV-281x281.png', 'card' => 1, 'aliases' => 'FB TV' ),
		array( 'name' => 'S Sport Plus', 'href' => SSP_CMI_SIGNUP_URL, 'logo' => '', 'card' => 1, 'aliases' => '' ),
	);
}

function ssp_cmi_default_more_sport() {
	return array(
		'Sports TV'   => '/canli-tv/sports-tv-canli-izle/',
		'W Sport'     => '/canli-tv/w-sport-canli-izle/',
		'Tay TV'      => '/canli-tv/tay-tv-canli-izle/',
		'Red Bull TV' => '/canli-tv/redbull-tv-canli-izle/',
		'Radyo Spor'  => '/canli-tv/radyo-spor-canli-dinle/',
	);
}

/** Panel ayarları (yoksa varsayılanlar). */
function ssp_cmi_settings() {
	static $s = null;
	if ( null === $s ) {
		$o = get_option( 'ssp_cmi_ayarlar', array() );
		$s = array(
			'channels' => ! empty( $o['channels'] ) ? $o['channels'] : ssp_cmi_default_channels(),
			'more'     => isset( $o['more'] ) && is_array( $o['more'] ) ? $o['more'] : ssp_cmi_default_more_sport(),
			// YouTube oynatıcısı: auto = kanal canlıysa canlı yayın, değilse son canlı yayın;
			// video = paneldeki sabit video; last = canlı kontrolü yapma, son canlı yayını göster.
			'yt_mode'    => isset( $o['yt_mode'] ) && in_array( $o['yt_mode'], array( 'auto', 'video', 'last' ), true ) ? $o['yt_mode'] : 'auto',
			'yt_video'   => isset( $o['yt_video'] ) ? (string) $o['yt_video'] : '',
			'yt_channel' => ! empty( $o['yt_channel'] ) ? (string) $o['yt_channel'] : SSP_CMI_YT_CHANNEL,
		);
	}
	return $s;
}

/** YouTube kanal kimliği (UC…): panelden değiştirilebilir. */
function ssp_cmi_yt_channel() {
	return ssp_cmi_settings()['yt_channel'];
}

/** YouTube linkinden ya da çıplak kimlikten 11 haneli video kimliği. */
function ssp_cmi_yt_id( $s ) {
	$s = trim( (string) $s );
	if ( preg_match( '#^[A-Za-z0-9_-]{11}$#', $s ) ) {
		return $s;
	}
	if ( preg_match( '#(?:youtu\.be/|[?&]v=|/embed/|/live/|/shorts/)([A-Za-z0-9_-]{11})#', $s, $m ) ) {
		return $m[1];
	}
	return '';
}

/** Tüm tanımlı kanallar: ad => [href, logo, card] (sıra = ekrandaki sıra). */
function ssp_cmi_sport_channels() {
	$out = array();
	foreach ( ssp_cmi_settings()['channels'] as $c ) {
		$out[ $c['name'] ] = array( 'href' => $c['href'], 'logo' => $c['logo'], 'card' => ! empty( $c['card'] ) );
	}
	return apply_filters( 'ssp_cmi_sport_channels', $out );
}

/** Yayın akışında farklı yazılan kanal adlarını tek ada indirir. */
function ssp_cmi_channel_alias( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( ssp_cmi_settings()['channels'] as $c ) {
			foreach ( array_filter( array_map( 'trim', explode( ',', (string) $c['aliases'] ) ) ) as $al ) {
				$map[ $al ] = $c['name'];
			}
		}
		$map = apply_filters( 'ssp_cmi_channel_aliases', $map );
	}
	$name = trim( $name );
	return isset( $map[ $name ] ) ? $map[ $name ] : $name;
}

/** Filtre çiplerinde kanal sırası = paneldeki sıra; listede olmayan kanallar sona eklenir. */
function ssp_cmi_filter_order() {
	return array_keys( ssp_cmi_sport_channels() );
}

function ssp_cmi_more_sport() {
	return ssp_cmi_settings()['more'];
}

/** Sık sorulan sorular — hem sayfada hem FAQPage şemasında bu liste kullanılır. HTML'e izin verilir (link). */
function ssp_cmi_faq() {
	return apply_filters( 'ssp_cmi_faq', array(
		array( 'Hangi sitelerden canlı maç izleyebilirim?', 'S Sport Plus, futbol, basketbol, dövüş sporları ve daha fazlasını canlı izleyebileceğiniz yasal bir platformdur. LaLiga, Serie A, Bundesliga, EuroLeague ve NBA gibi dünyanın en büyük liglerini canlı olarak takip edebilirsiniz.' ),
		array( 'Canlı futbol maçlarını nereden izleyebilirim?', 'S Sport Plus\'ta LaLiga, Serie A, Bundesliga ve diğer futbol liglerinden canlı maçları izleyebilirsiniz. TRT Spor ve TRT Spor Yıldız\'da yayınlanan maçlar da S Sport Plus\'ın Canlı TV bölümünde yer alır.' ),
		array( 'TRT Spor\'u S Sport Plus\'ta canlı izleyebilir miyim?', 'Evet. TRT Spor ve TRT Spor Yıldız, S Sport Plus\'ın Canlı TV bölümünde yer alır. Bu kanallarda bugün hangi maçların olduğunu <a href="#yayin-akisi">yayın akışından</a> kanala göre filtreleyerek görebilirsiniz.' ),
		array( 'Ücretsiz canlı maç izleme siteleri var mı?', 'Türkiye\'de ücretsiz maç izlemek yasal olmayan siteler aracılığıyla yapılır ve güvenilir değildir. S Sport Plus yasal bir platformdur ve uygun abonelik seçenekleri sunarak canlı maçları güvenle izlemenizi sağlar. Maç özetlerini ve bazı stüdyo programlarını ise <a href="#ozetler">S Sport Plus YouTube kanalında</a> ücretsiz izleyebilirsiniz.' ),
		array( 'Bugün hangi maçlar canlı yayınlanacak?', 'Bu sayfanın başındaki <a href="#yayin-akisi">yayın akışında</a> bugünün maçları saat ve kanal bilgisiyle listelenir. Haftanın tüm programı için <a href="/yayin-akisi/">Yayın Akışı</a> sayfasını ya da uygulamadaki Gelecek Yayınlar menüsünü kullanabilirsiniz.' ),
		array( 'Canlı maç izlemek yasal mı?', 'S Sport Plus lisanslı bir platformdur. S Sport Plus üzerinden canlı maç izlemek tamamen yasaldır. Yasal olmayan sitelerden uzak durmanız önerilir.' ),
		array( 'Canlı maç izleme uygulamaları nelerdir?', 'S Sport Plus\'ın mobil uygulaması sayesinde LaLiga, Serie A, Bundesliga, EuroLeague ve UFC gibi sporları mobil cihazlarınızdan canlı olarak izleyebilirsiniz. Uygulama App Store, Google Play ve AppGallery\'de ücretsizdir.' ),
		array( 'Hangi kanallar maçları canlı yayınlıyor?', 'S Sport Plus üyeliğiyle S Sport, S Sport 2, TRT Spor, TRT Spor Yıldız, Eurosport, Eurosport 2 ve Fenerbahçe TV gibi spor kanallarını canlı izleyebilirsiniz. Bazı maçlar ise televizyonda değil, yalnızca S Sport Plus uygulamasında yayınlanır. <a href="#spor-kanallari">Kanal rehberine bakın.</a>' ),
		array( 'Yüksek kaliteli canlı maç yayını nasıl izlenir?', 'S Sport Plus\'ta maçları HD kalitede izleyebilirsiniz. Görüntü kalitesi internet hızınıza göre otomatik ayarlanır; hız düştüğünde yayın kesilmez, kalite geçici olarak düşer.' ),
		array( 'Mobil cihazda canlı maç nasıl izlenir?', 'S Sport Plus\'ın mobil uygulaması ile iOS ve Android cihazlardan kolayca canlı maç izleyebilirsiniz. Uygulamayı indirip giriş yaptıktan sonra maçları dilediğiniz yerde izleyebilirsiniz.' ),
		array( 'S Sport Plus\'ta hangi maçlar canlı yayınlanıyor?', 'S Sport Plus; LaLiga, Serie A, Bundesliga, NBA, EuroLeague, UFC, MotoGP ve daha birçok lig ve organizasyonu canlı yayınlar. Hafta boyunca güncel maçları platform üzerinden takip edebilirsiniz.' ),
		array( 'Kaçırdığım maçı sonradan izleyebilir miyim?', 'Evet. Canlı yayınlar Güncel Arşiv\'e eklenir; Yakala İzle özelliğiyle kaçırdığınız maçı istediğiniz zaman izleyebilirsiniz.' ),
		array( 'S Sport Plus canlı maç izlemek için nasıl üye olunur?', 'Web sitemizden veya mobil uygulamamızdan aylık ya da yıllık paketlerden birini seçip üyelik işlemlerinizi üç adımda tamamlayabilirsiniz. Kurulum ve dekoder gerekmez. <a href="https://app.ssportplus.com/account/signup">Hemen üye olun.</a>' ),
		array( 'TV kanallarını canlı olarak izleyebilir miyim?', 'S Sport Plus ve Türkiye\'nin en sevilen ulusal TV kanalları tek bir platformda bir arada. <a href="/canli-tv/">Canlı TV İzle</a> seçeneğiyle spor kanallarının yanı sıra ulusal, haber, belgesel ve çocuk kanallarını da izleyebilirsiniz.' ),
	) );
}
