<?php
/** Eklenti silindiğinde kendi kayıtlarını temizler (sayfa içeriğine dokunmaz). */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
foreach ( array( 'ssp_cmi_schedule', 'ssp_cmi_videos', 'ssp_cmi_live' ) as $k ) {
	delete_option( $k . '_last' );
	delete_option( $k . '_time' );
	delete_transient( $k );
	delete_transient( $k . '_lock' );
}
delete_option( 'ssp_cmi_activated' );
delete_option( 'ssp_cmi_ayarlar' );
delete_option( 'ssp_cmi_yt_for' );
wp_clear_scheduled_hook( 'ssp_cmi_warm' );
wp_clear_scheduled_hook( 'ssp_cmi_refresh_one' );
