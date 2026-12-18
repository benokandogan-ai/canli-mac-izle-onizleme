<?php
/**
 * Plugin Name: S Sport Plus – Canlı Maç İzle sayfası
 * Description: /canli-mac-izle/ sayfasını yeni tasarımla gösterir; lig sayfalarına (Bundesliga, EuroLeague…) canlı ve sıradaki maç kutuları ekler. Yayın akışını /yayin-akisi/ sayfasından, maç özetlerini YouTube kanalından otomatik çeker; elle güncelleme gerekmez.
 * Version: 1.8.0
 * Requires at least: 5.7
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Text Domain: ssp-cmi
 */

defined( 'ABSPATH' ) || exit;

define( 'SSP_CMI_VERSION', '1.8.0' );
// Önceki günün bu saatten sonra başlayan yayınları, bitene kadar ertesi günün listesinde "Dün" etiketiyle kalır (wp-config.php'de değiştirilebilir).
defined( 'SSP_CMI_GECE_BASI' ) || define( 'SSP_CMI_GECE_BASI', '22:00' );
define( 'SSP_CMI_DIR', plugin_dir_path( __FILE__ ) );
define( 'SSP_CMI_URL', plugin_dir_url( __FILE__ ) );

/* Ayarlar — gerekirse wp-config.php içinde aynı sabitlerle değiştirilebilir. */
defined( 'SSP_CMI_PAGE_SLUG' )      || define( 'SSP_CMI_PAGE_SLUG', 'canli-mac-izle' );
defined( 'SSP_CMI_SCHEDULE_URL' )   || define( 'SSP_CMI_SCHEDULE_URL', home_url( '/yayin-akisi/' ) );
defined( 'SSP_CMI_YT_CHANNEL' )     || define( 'SSP_CMI_YT_CHANNEL', 'UCCUP-lWggERaEFd0qFPI7JA' );
defined( 'SSP_CMI_SCHEDULE_TTL' )   || define( 'SSP_CMI_SCHEDULE_TTL', 15 * MINUTE_IN_SECONDS );
defined( 'SSP_CMI_VIDEOS_TTL' )     || define( 'SSP_CMI_VIDEOS_TTL', 30 * MINUTE_IN_SECONDS );
defined( 'SSP_CMI_SIGNUP_URL' )     || define( 'SSP_CMI_SIGNUP_URL', 'https://app.ssportplus.com/account/signup' );
defined( 'SSP_CMI_SIMULATION' )     || define( 'SSP_CMI_SIMULATION', true );   // ?simule=2026-12-17T20:00
defined( 'SSP_CMI_ARA_ALAN_SLUG' )  || define( 'SSP_CMI_ARA_ALAN_SLUG', 'canli-mac-izle-ara-alan' );

require_once SSP_CMI_DIR . 'inc/config.php';
require_once SSP_CMI_DIR . 'inc/data.php';
require_once SSP_CMI_DIR . 'inc/render.php';
require_once SSP_CMI_DIR . 'inc/schema.php';
require_once SSP_CMI_DIR . 'inc/lig.php';
if ( is_admin() ) {
	require_once SSP_CMI_DIR . 'inc/admin.php';
	require_once SSP_CMI_DIR . 'inc/lig-admin.php';
}

/** Bu istek /canli-mac-izle/ sayfası mı? */
function ssp_cmi_is_page() {
	return is_page( SSP_CMI_PAGE_SLUG );
}

/* Sayfa şablonu: temanın header/footer'ı korunur, yalnızca içerik bölümü değişir. */
add_filter( 'template_include', function ( $template ) {
	if ( ssp_cmi_is_page() ) {
		return SSP_CMI_DIR . 'templates/page-canli-mac-izle.php';
	}
	return $template;
}, 99 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! ssp_cmi_is_page() ) {
		return;
	}
	wp_enqueue_style( 'ssp-cmi', SSP_CMI_URL . 'assets/cmi.css', array(), SSP_CMI_VERSION );
	wp_enqueue_script( 'ssp-cmi', SSP_CMI_URL . 'assets/cmi.js', array(), SSP_CMI_VERSION, true );
	$rest = esc_url_raw( rest_url( 'ssp-cmi/v1/bugun' ) );
	wp_localize_script( 'ssp-cmi', 'SSP_CMI', array(
		'rest'    => $rest,
		'dayUrl'  => add_query_arg( 'gun', '{gun}', $rest ),
		'channel' => ssp_cmi_yt_channel(),
		'liveUrl' => 'auto' === ssp_cmi_settings()['yt_mode'] ? esc_url_raw( rest_url( 'ssp-cmi/v1/canli' ) ) : '',
		'days'    => ssp_cmi_available_days(),
		// Simülasyon çubuğu yalnızca ?simule= ile açılır. Giriş durumuna bağlı HTML basılmaz,
		// çünkü CDN (CloudFront) giriş çerezini önbellek anahtarına katmayabilir.
		'simUI'   => false,
	) );
}, 20 );

/*
 * REST: sayfa bir önbellek eklentisi/CDN tarafından günlerce saklansa bile
 * tarayıcı bunu fark eder (data-day ≠ bugün) ve güncel bölümleri buradan çeker.
 */
add_action( 'rest_api_init', function () {
	register_rest_route( 'ssp-cmi/v1', '/bugun', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'gun' => array( 'validate_callback' => function ( $v ) {
				return '' === $v || preg_match( '/^\d{8}$/', $v );
			} ),
		),
		'callback'            => function ( $req ) {
			$d        = ssp_cmi_view_data( $req->get_param( 'gun' ) );
			$response = new WP_REST_Response( array(
				'day'      => $d['day'],
				'day_label'=> $d['day_label'],
				'days'     => ssp_cmi_available_days(),
				'n_match'  => $d['n_match'],
				'next'     => ssp_cmi_render_next( $d ),
				'filters'  => ssp_cmi_render_filters( $d ),
				'schedule' => ssp_cmi_render_schedule( $d ),
				'guide'    => ssp_cmi_render_guide( $d ),
				'videos'   => ssp_cmi_render_videos( $d ),
			) );
			$response->header( 'Cache-Control', 'public, max-age=300' );
			return $response;
		},
	) );
	// YouTube kanalı şu an canlı mı? (tarayıcı sayfa açılınca sorar; CDN'de 2 dk saklanabilir)
	register_rest_route( 'ssp-cmi/v1', '/canli', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$l = 'auto' === ssp_cmi_settings()['yt_mode'] ? ssp_cmi_get_live() : array();
			$response = new WP_REST_Response( array(
				'id'    => isset( $l['id'] ) ? (string) $l['id'] : '',
				'title' => isset( $l['title'] ) ? (string) $l['title'] : '',
			) );
			$response->header( 'Cache-Control', 'public, max-age=120' );
			return $response;
		},
	) );
} );

/* Simülasyonlu görünüm arama motorlarına kapalı, önbelleğe alınmaz. */
add_action( 'template_redirect', function () {
	if ( ssp_cmi_is_page() && ssp_cmi_sim() ) {
		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
}, 1 );

/*
 * Ara alan: eski "Paketler" bölümünün yeri. Sayfa burada ikiye bölünür
 * (templates/parca-ust.php + templates/parca-alt.php) ve araya sırayla şunlar basılır:
 *  1) Sayfanın kendi içeriği (WordPress'te "Sayfayı düzenle" → blok düzenleyici).
 *     Yalnızca eklenti kurulduktan SONRA düzenlenmişse gösterilir; böylece sayfadaki
 *     eski içerik (eski SSS vb.) kurulumda kendiliğinden ortaya çıkıp kopya oluşturmaz.
 *  2) "canli-mac-izle-ara-alan" adlı senkronize desen varsa onun içeriği,
 *  3) ssp_cmi_ara_alan kancasına eklenen her şey.
 * Hiçbiri yoksa alan hiç basılmaz.
 */
function ssp_cmi_since() {
	$t = (int) get_option( 'ssp_cmi_activated' );
	if ( ! $t ) { // zip ile güncellemede etkinleştirme kancası çalışmayabilir
		$t = time();
		add_option( 'ssp_cmi_activated', $t, '', false );
	}
	return $t;
}

/** Sayfa içeriği eklenti kurulduktan sonra düzenlendi mi? */
function ssp_cmi_page_content_is_new( $post ) {
	return $post && '' !== trim( $post->post_content )
		&& strtotime( $post->post_modified_gmt . ' UTC' ) > ssp_cmi_since();
}

function ssp_cmi_ara_alan() {
	ob_start();
	$post = get_queried_object();
	if ( $post instanceof WP_Post && ssp_cmi_page_content_is_new( $post ) ) {
		echo apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- editör içeriği
	}
	$block = get_page_by_path( SSP_CMI_ARA_ALAN_SLUG, OBJECT, 'wp_block' );
	if ( $block && 'publish' === $block->post_status ) {
		echo do_blocks( $block->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- editör içeriği
	}
	do_action( 'ssp_cmi_ara_alan' );
	$html = trim( ob_get_clean() );
	if ( '' !== $html ) {
		echo '<div class="cmi-ara-alan" id="ara-alan"><div class="cmi-ara-ic">' . $html . '</div></div>'; // phpcs:ignore
	}
}

/* Blok düzenleyicide bu sayfayı açan editöre ne olacağını söyle. */
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$post   = get_post();
	if ( ! $screen || 'page' !== $screen->id || ! $post || SSP_CMI_PAGE_SLUG !== $post->post_name ) {
		return;
	}
	$msg = ssp_cmi_page_content_is_new( $post )
		? 'Canlı Maç İzle eklentisi etkin: buraya eklediğiniz bloklar sayfada yalnızca <b>ara alanda</b> (ligler ile izleme rehberi arasında, eski fiyat bölümünün yerinde) görünür. Sayfanın geri kalanı otomatik.'
		: 'Canlı Maç İzle eklentisi etkin: sayfadaki <b>eski içerik şu an gösterilmiyor</b>. Buraya eklediğiniz bloklar, siz kaydettikten sonra <b>ara alanda</b> (ligler ile izleme rehberi arasında) görünür. Eski metni silip kendi bloklarınızı ekleyin; eski hâli Revizyonlar\'da durur.';
	echo '<div class="notice notice-info"><p>' . wp_kses_post( $msg ) . '</p></div>';
} );

/* Arka plan yenilemesi (ssp_cmi_cached tetikler). */
add_action( 'ssp_cmi_refresh_one', function ( $key ) {
	if ( 'ssp_cmi_schedule' === $key ) {
		ssp_cmi_get_schedule( true );
	} elseif ( 'ssp_cmi_videos' === $key ) {
		ssp_cmi_get_videos( true );
	} elseif ( 'ssp_cmi_live' === $key ) {
		ssp_cmi_get_live( true );
	}
} );

/* Önbelleği saat başı arka planda tazele; ziyaretçi hiçbir zaman soğuk istek beklemez. */
add_action( 'ssp_cmi_warm', function () {
	ssp_cmi_get_schedule( true );
	ssp_cmi_get_videos( true );
} );
register_activation_hook( __FILE__, function () {
	add_option( 'ssp_cmi_activated', time(), '', false );
	if ( ! wp_next_scheduled( 'ssp_cmi_warm' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'ssp_cmi_warm' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'ssp_cmi_warm' );
	wp_clear_scheduled_hook( 'ssp_cmi_refresh_one' );
} );

/* Yönetici araç çubuğunda "önbelleği temizle" kısayolu (yalnızca bu sayfada). */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! ssp_cmi_is_page() || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	if ( SSP_CMI_SIMULATION ) {
		$tomorrow = ( new DateTimeImmutable( 'tomorrow 20:00', ssp_cmi_tz() ) )->format( 'Y-m-d\TH:i' );
		$bar->add_node( array(
			'id'    => 'ssp-cmi-sim',
			'title' => 'Simülasyon (yarın 20:00)',
			'href'  => add_query_arg( 'simule', $tomorrow, get_permalink() ),
		) );
	}
	$bar->add_node( array(
		'id'    => 'ssp-cmi-refresh',
		'title' => 'Akışı ve özetleri yenile',
		'href'  => wp_nonce_url( add_query_arg( 'ssp_cmi_refresh', '1' ), 'ssp_cmi_refresh' ),
	) );
}, 100 );
add_action( 'template_redirect', function () {
	if ( isset( $_GET['ssp_cmi_refresh'] ) && current_user_can( 'edit_pages' ) && check_admin_referer( 'ssp_cmi_refresh' ) ) {
		ssp_cmi_get_schedule( true );
		ssp_cmi_get_videos( true );
		ssp_cmi_get_live( true );
		wp_safe_redirect( remove_query_arg( array( 'ssp_cmi_refresh', '_wpnonce' ) ) );
		exit;
	}
} );
