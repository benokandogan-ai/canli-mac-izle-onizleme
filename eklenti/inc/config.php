<?php
/**
 * Elle düzenlenebilen sabit içerik: kanal listesi, takma adlar, SSS.
 * Günlük değişen hiçbir şey burada yok; o veriler inc/data.php ile otomatik gelir.
 */
defined( 'ABSPATH' ) || exit;

const SSP_CMI_CDN = 'https://static.ssportplus.com/wp-content/uploads/';

/** Kanal rehberinde gösterilen spor kanalları (sıra = ekrandaki sıra). */
function ssp_cmi_sport_channels() {
	return apply_filters( 'ssp_cmi_sport_channels', array(
		'TRT Spor'        => array( 'href' => '/canli-tv/trt-spor-canli-izle/', 'logo' => SSP_CMI_CDN . '2026/11/TRT-Spor-281x281.png' ),
		'TRT Spor Yıldız' => array( 'href' => '/canli-tv/', 'logo' => SSP_CMI_CDN . '2026/11/TRT-Spor-Y%E2%94%80%E2%96%92ld%E2%94%80%E2%96%92z-281x281.png' ),
		'S Sport'         => array( 'href' => '/canli-tv/s-sport-tv-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/S-Sport-Logo-1-281x281.avif' ),
		'S Sport 2'       => array( 'href' => '/canli-tv/s-sport-2-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/S-Sport-2-logo-1-281x281.avif' ),
		'Eurosport'       => array( 'href' => '/canli-tv/eurosport-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/Eurosport-281x281.png' ),
		'Eurosport 2'     => array( 'href' => '/canli-tv/eurosport-2-canli-izle-2/', 'logo' => SSP_CMI_CDN . '2024/03/Eurosport-2-281x281.png' ),
		'Fenerbahçe TV'   => array( 'href' => '/canli-tv/fenerbahce-tv-canli-izle/', 'logo' => SSP_CMI_CDN . '2024/03/Fenerbahc%E2%95%A0oe-TV-281x281.png' ),
		'S Sport Plus'    => array( 'href' => SSP_CMI_SIGNUP_URL, 'logo' => '' ),
	) );
}

/** Yayın akışında farklı yazılan kanal adlarını tek ada indirir. */
function ssp_cmi_channel_alias( $name ) {
	$map = apply_filters( 'ssp_cmi_channel_aliases', array(
		'TRT Spor Yildiz' => 'TRT Spor Yıldız',
		'FB TV'           => 'Fenerbahçe TV',
		'Eurosport1'      => 'Eurosport',
		'Eurosport2'      => 'Eurosport 2',
	) );
	$name = trim( $name );
	return isset( $map[ $name ] ) ? $map[ $name ] : $name;
}

/** Filtre çiplerinde gösterilecek kanal sırası; listede olmayan kanallar sona eklenir. */
function ssp_cmi_filter_order() {
	return array( 'S Sport', 'S Sport 2', 'TRT Spor', 'TRT Spor Yıldız', 'Eurosport', 'Eurosport 2', 'Fenerbahçe TV', 'S Sport Plus' );
}

function ssp_cmi_more_sport() {
	return array(
		'Sports TV'   => '/canli-tv/sports-tv-canli-izle/',
		'W Sport'     => '/canli-tv/w-sport-canli-izle/',
		'Tay TV'      => '/canli-tv/tay-tv-canli-izle/',
		'Red Bull TV' => '/canli-tv/redbull-tv-canli-izle/',
		'Radyo Spor'  => '/canli-tv/radyo-spor-canli-dinle/',
	);
}

/** "Canlı TV" bölümündeki tüm kanallar. href boşsa kanal sayfası yok demektir. */
function ssp_cmi_tv_groups() {
	return apply_filters( 'ssp_cmi_tv_groups', array(
		'Spor' => array(
			array( 'name' => 'S Sport', 'href' => '/canli-tv/s-sport-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/S-Sport-Logo-1-281x281.avif' ),
			array( 'name' => 'S Sport 2', 'href' => '/canli-tv/s-sport-2-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/S-Sport-2-logo-1-281x281.avif' ),
			array( 'name' => 'TRT Spor', 'href' => '/canli-tv/trt-spor-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Spor-281x281.png' ),
			array( 'name' => 'TRT Spor Yıldız', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Spor-Y%E2%94%80%E2%96%92ld%E2%94%80%E2%96%92z-281x281.png' ),
			array( 'name' => 'Eurosport', 'href' => '/canli-tv/eurosport-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Eurosport-281x281.png' ),
			array( 'name' => 'Eurosport 2', 'href' => '/canli-tv/eurosport-2-canli-izle-2/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Eurosport-2-281x281.png' ),
			array( 'name' => 'Fenerbahçe TV', 'href' => '/canli-tv/fenerbahce-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Fenerbahc%E2%95%A0oe-TV-281x281.png' ),
			array( 'name' => 'Sports TV', 'href' => '/canli-tv/sports-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/sportstv-logo-1-281x281.avif' ),
			array( 'name' => 'W Sport', 'href' => '/canli-tv/w-sport-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/05/wsport-281x281.png' ),
			array( 'name' => 'Tay TV', 'href' => '/canli-tv/tay-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Tay-TV-281x281.png' ),
			array( 'name' => 'Red Bull TV', 'href' => '/canli-tv/redbull-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/redbull-tv-800x800-1-281x281.png' ),
			array( 'name' => 'Radyo Spor', 'href' => '/canli-tv/radyo-spor-canli-dinle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/radyospor-281x281.png' ),
		),
		'Ulusal' => array(
			array( 'name' => 'TRT 1', 'href' => '/canli-tv/trt-1-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-1-281x281.png' ),
			array( 'name' => 'TRT 2', 'href' => '/canli-tv/trt-2-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-2-281x281.png' ),
			array( 'name' => 'Star TV', 'href' => '/canli-tv/star-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Star-TV-281x281.png' ),
			array( 'name' => 'Kanal D', 'href' => '/canli-tv/kanal-d-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Kanal-D-281x281.png' ),
			array( 'name' => 'TV 8', 'href' => '/canli-tv/tv-8-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/TV-8-281x281.png' ),
			array( 'name' => 'TV 8,5', 'href' => '/canli-tv/tv-8-5-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/TV-85-281x281.png' ),
			array( 'name' => 'teve2', 'href' => '/canli-tv/teve2-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/teve2-1-281x281.png' ),
			array( 'name' => 'Kanal 7', 'href' => '/canli-tv/kanal-7-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/kanal7-1-281x281.png' ),
			array( 'name' => 'Beyaz TV', 'href' => '/canli-tv/beyaz-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Beyaz-TV-281x281.png' ),
			array( 'name' => 'Kanal 360', 'href' => '/canli-tv/kanal-360-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/360-281x281.png' ),
			array( 'name' => 'TV4', 'href' => '/canli-tv/tv4-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/tv4-281x281.png' ),
			array( 'name' => 'Kıbrıs Genç TV', 'href' => '/canli-tv/kibris-genc-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/genc-tv-281x281.png' ),
		),
		'Haber' => array(
			array( 'name' => 'TRT Haber', 'href' => '/canli-tv/trt-haber-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Haber-281x281.png' ),
			array( 'name' => 'TRT World', 'href' => '/canli-tv/trt-world-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-World-281x281.png' ),
			array( 'name' => 'CNN Türk', 'href' => '/canli-tv/cnn-turk-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/cnnturk-281x281.png' ),
			array( 'name' => 'NTV', 'href' => '/canli-tv/ntv-haber-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/ntv-281x281.png' ),
			array( 'name' => 'tv100', 'href' => '/canli-tv/tv100-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/tv100-281x281.png' ),
			array( 'name' => 'Haber Global', 'href' => '/canli-tv/haber-global-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/haberglobal-281x281.png' ),
			array( 'name' => 'Sözcü TV', 'href' => '/canli-tv/sozcu-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/sozcu-1-281x281.png' ),
			array( 'name' => 'CNN', 'href' => '/canli-tv/cnn-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/CNN-281x281.png' ),
			array( 'name' => 'Al Jazeera', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/800x800-alj-281x281.webp' ),
			array( 'name' => 'Ülke TV', 'href' => '/canli-tv/ulke-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/ulke-1-281x281.png' ),
			array( 'name' => 'TGRT Haber', 'href' => '/canli-tv/tgrt-haber-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/tgrt-haber-281x281.png' ),
			array( 'name' => 'Kanal 24', 'href' => '/canli-tv/kanal-24-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/24-281x281.png' ),
			array( 'name' => 'Ekotürk', 'href' => '/canli-tv/ekoturk-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/ekoturk-logo-1-281x281.avif' ),
		),
		'Belgesel ve yaşam' => array(
			array( 'name' => 'TRT Belgesel', 'href' => '/canli-tv/trt-belgesel-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Belgesel-281x281.png' ),
			array( 'name' => 'National Geographic', 'href' => '/canli-tv/nat-geo-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/national-geographic-kanal-logo-1-281x281.avif' ),
			array( 'name' => 'Nat Geo Wild', 'href' => '/canli-tv/nat-geo-wild-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Nat-Geo-Wild-Logo-1-281x281.avif' ),
			array( 'name' => 'Nat Geo Now', 'href' => '/canli-tv/natgeo-now-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/nat-geo-now-281x281.avif' ),
			array( 'name' => 'DMAX', 'href' => '/canli-tv/dmax-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/DMAX-281x281.png' ),
			array( 'name' => 'TLC', 'href' => '/canli-tv/tlc-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/TLC-281x281.png' ),
			array( 'name' => 'FX', 'href' => '/canli-tv/fx-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Fx-logo-1-281x281.avif' ),
			array( 'name' => 'NOW', 'href' => '/canli-tv/now-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/NOW-281x281.png' ),
			array( 'name' => 'CNBC-e', 'href' => '/canli-tv/cnbc-e/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/kanallar-logolar_800x800-281x281.webp' ),
			array( 'name' => 'Bi Kanal', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2025/09/kanallar_bikanal-281x281.webp' ),
			array( 'name' => 'Agro TV', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/agro-tv-logo-1-281x281.avif' ),
			array( 'name' => 'Şömine TV', 'href' => '/canli-tv/somine-tv-canli-dinle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/Somine-TV.png' ),
		),
		'Çocuk' => array(
			array( 'name' => 'TRT Çocuk', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Cocuk-281x281.png' ),
			array( 'name' => 'TRT Diyanet Çocuk', 'href' => '/canli-tv/trt-cocuk-diyanet-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Diyanet-Cocuk.png' ),
			array( 'name' => 'Cartoon Network', 'href' => '/canli-tv/cartoon-network-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/cartoonnetwork-281x281.png' ),
			array( 'name' => 'Disney Junior', 'href' => '/canli-tv/disney-junior-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/disney-jr-logo-1-281x281.avif' ),
			array( 'name' => 'Baby TV', 'href' => '/canli-tv/baby-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/baby-tv-logo-1-281x281.avif' ),
			array( 'name' => 'Spacetoon', 'href' => '', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/kanallar_spacetoon-281x281.avif' ),
		),
		'Müzik' => array(
			array( 'name' => 'TRT Müzik', 'href' => '/canli-tv/trt-muzik-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2026/11/TRT-Muzik-281x281.png' ),
			array( 'name' => 'Number1', 'href' => '/canli-tv/number1-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/nr1-281x281.png' ),
			array( 'name' => 'Number1 Türk', 'href' => '/canli-tv/number1-turk-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/nr1turk-281x281.png' ),
			array( 'name' => 'Power TV', 'href' => '/canli-tv/power-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/power-281x281.png' ),
			array( 'name' => 'Power Türk', 'href' => '/canli-tv/power-turk-tv-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/powerturk-281x281.png' ),
			array( 'name' => 'Dream Türk', 'href' => '/canli-tv/dream-turk-canli-izle/', 'logo' => 'https://static.ssportplus.com/wp-content/uploads/2024/03/dreamturk-1-281x281.png' ),
		),
	) );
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
