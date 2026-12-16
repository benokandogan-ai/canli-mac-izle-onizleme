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
