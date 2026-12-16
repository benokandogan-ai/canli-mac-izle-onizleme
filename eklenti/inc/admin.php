<?php
/**
 * Ayarlar → Canlı Maç İzle
 * Kanallar (ad, logo, link, kartta göster, akıştaki diğer yazımlar), "Diğer spor kanalları"
 * linkleri ve akışta görülüp listede olmayan kanallar.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Canlı Maç İzle', 'Canlı Maç İzle', 'manage_options', 'ssp-cmi', 'ssp_cmi_admin_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( SSP_CMI_DIR . 'ssp-canli-mac-izle.php' ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ssp-cmi' ) ) . '">Ayarlar</a>' );
	return $links;
} );

add_action( 'admin_init', function () {
	register_setting( 'ssp_cmi', 'ssp_cmi_ayarlar', array(
		'type'              => 'array',
		'sanitize_callback' => 'ssp_cmi_sanitize_settings',
		'default'           => array(),
	) );
} );

/** URL ya da sitenin göreli yolu (/canli-tv/...). */
function ssp_cmi_clean_url( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u ) {
		return '';
	}
	if ( preg_match( '#^/(?!/)#', $u ) ) {
		return preg_replace( '#[^A-Za-z0-9/_\-.~%?=&+]#', '', $u );
	}
	return esc_url_raw( $u, array( 'http', 'https' ) );
}

function ssp_cmi_sanitize_settings( $in ) {
	if ( ! empty( $in['reset'] ) ) {
		add_settings_error( 'ssp_cmi_ayarlar', 'reset', 'Varsayılan ayarlara dönüldü.', 'updated' );
		return array();
	}
	$out = array( 'channels' => array(), 'more' => array() );
	$seen = array();
	foreach ( (array) ( $in['channels'] ?? array() ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$row = array_map( function ( $v ) { return is_scalar( $v ) ? (string) $v : ''; }, $row );
		$name = sanitize_text_field( wp_unslash( $row['name'] ?? '' ) );
		if ( '' === $name || isset( $seen[ $name ] ) ) {
			continue;
		}
		$seen[ $name ]     = true;
		$out['channels'][] = array(
			'name'    => $name,
			'logo'    => ssp_cmi_clean_url( wp_unslash( $row['logo'] ?? '' ) ),
			'href'    => ssp_cmi_clean_url( wp_unslash( $row['href'] ?? '' ) ),
			'card'    => empty( $row['card'] ) ? 0 : 1,
			'aliases' => implode( ', ', array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $row['aliases'] ?? '' ) ) ) ) ) ),
		);
	}
	$more = $in['more'] ?? '';
	if ( is_array( $more ) ) { // update_option ile kod üzerinden kaydedilirse: ad => link
		$lines = array();
		foreach ( $more as $n => $h ) {
			$lines[] = $n . ' | ' . ( is_scalar( $h ) ? $h : '' );
		}
		$more = implode( "\n", $lines );
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) wp_unslash( $more ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' !== $p[0] ) {
			$out['more'][ sanitize_text_field( $p[0] ) ] = ssp_cmi_clean_url( $p[1] ?? '' );
		}
	}
	$mode           = sanitize_key( $in['yt_mode'] ?? 'auto' );
	$out['yt_mode'] = in_array( $mode, array( 'auto', 'video', 'last' ), true ) ? $mode : 'auto';
	$video          = trim( sanitize_text_field( wp_unslash( (string) ( $in['yt_video'] ?? '' ) ) ) );
	$out['yt_video'] = ssp_cmi_yt_id( $video ) ? $video : '';
	if ( 'video' === $out['yt_mode'] && ! $out['yt_video'] ) {
		$out['yt_mode'] = 'auto';
		add_settings_error( 'ssp_cmi_ayarlar', 'yt_video', 'Sabit video için geçerli bir YouTube linki girilmedi; oynatıcı "Otomatik" moda alındı.', 'error' );
	}
	$ch = trim( (string) ( $in['yt_channel'] ?? '' ) );
	if ( '' !== $ch && ! preg_match( '/^UC[A-Za-z0-9_-]{22}$/', $ch ) ) {
		add_settings_error( 'ssp_cmi_ayarlar', 'yt_channel', 'YouTube kanal kimliği "UC" ile başlayan 24 karakterli bir kod olmalı; değişiklik kaydedilmedi.', 'error' );
		$ch = '';
	}
	if ( '' !== $ch && SSP_CMI_YT_CHANNEL !== $ch ) {
		$out['yt_channel'] = $ch;
	}
	if ( ! $out['channels'] ) {
		add_settings_error( 'ssp_cmi_ayarlar', 'empty', 'Kanal listesi boş kaydedilemez; varsayılan liste kullanılıyor.', 'error' );
		unset( $out['channels'] );
	}
	return $out;
}

/** Akışta görülen ama listede olmayan kanallar (son 7 gün verisinden). */
function ssp_cmi_unknown_channels() {
	$known = array_keys( ssp_cmi_sport_channels() );
	$seen  = array();
	foreach ( (array) get_option( 'ssp_cmi_schedule_last', array() ) as $i ) {
		foreach ( (array) $i['ch'] as $c ) {
			$c = ssp_cmi_channel_alias( $c );
			if ( ! in_array( $c, $known, true ) ) {
				$seen[ $c ] = ( $seen[ $c ] ?? 0 ) + 1;
			}
		}
	}
	arsort( $seen );
	return $seen;
}

function ssp_cmi_admin_row( $i, $c ) {
	$logo = $c['logo'] ? $c['logo'] : ( 'S Sport Plus' === $c['name'] ? SSP_CMI_URL . 'assets/img/ssportplus-logo.webp' : '' );
	$logo = ( $logo && '/' === $logo[0] && '/' !== ( $logo[1] ?? '' ) ) ? home_url( $logo ) : $logo;
	?>
	<tr class="cmi-row">
		<td class="cmi-move"><button type="button" class="button-link cmi-up" aria-label="Yukarı taşı">▲</button><button type="button" class="button-link cmi-down" aria-label="Aşağı taşı">▼</button></td>
		<td><span class="cmi-prev"><?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt=""><?php endif; ?></span></td>
		<td><input type="text" class="regular-text cmi-name" name="ssp_cmi_ayarlar[channels][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $c['name'] ); ?>" required></td>
		<td class="cmi-logo-td"><input type="text" class="cmi-logo" name="ssp_cmi_ayarlar[channels][<?php echo (int) $i; ?>][logo]" value="<?php echo esc_attr( $c['logo'] ); ?>" placeholder="https://…"> <button type="button" class="button cmi-pick">Seç</button></td>
		<td><input type="text" name="ssp_cmi_ayarlar[channels][<?php echo (int) $i; ?>][href]" value="<?php echo esc_attr( $c['href'] ); ?>" placeholder="/canli-tv/…/"></td>
		<td style="text-align:center"><input type="checkbox" name="ssp_cmi_ayarlar[channels][<?php echo (int) $i; ?>][card]" value="1" <?php checked( ! empty( $c['card'] ) ); ?> aria-label="Kanal kartlarında göster"></td>
		<td><input type="text" name="ssp_cmi_ayarlar[channels][<?php echo (int) $i; ?>][aliases]" value="<?php echo esc_attr( $c['aliases'] ); ?>" placeholder="ör. FB TV"></td>
		<td><button type="button" class="button-link-delete cmi-del">Sil</button></td>
	</tr>
	<?php
}

function ssp_cmi_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_media();
	$s       = ssp_cmi_settings();
	$unknown = ssp_cmi_unknown_channels();
	$more    = '';
	foreach ( $s['more'] as $n => $h ) {
		$more .= $n . ' | ' . $h . "\n";
	}
	$custom = (bool) get_option( 'ssp_cmi_ayarlar' );
	?>
	<div class="wrap">
		<h1>Canlı Maç İzle</h1>
		<p>Sayfa: <a href="<?php echo esc_url( home_url( '/' . SSP_CMI_PAGE_SLUG . '/' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( home_url( '/' . SSP_CMI_PAGE_SLUG . '/' ) ); ?></a>
		· Maçlar ve özetler otomatik gelir; burada kanalları ve YouTube oynatıcısını yönetirsiniz.
		<?php echo $custom ? '' : ' <em>(Şu an varsayılan liste kullanılıyor.)</em>'; ?></p>

		<?php if ( $unknown ) : ?>
		<div class="notice notice-warning inline"><p><b>Yayın akışında görülen ama listede olmayan kanallar:</b>
			<?php foreach ( $unknown as $n => $cnt ) : ?>
				<button type="button" class="button button-small cmi-add-known" data-name="<?php echo esc_attr( $n ); ?>"><?php echo esc_html( $n ); ?> (<?php echo (int) $cnt; ?> yayın) · Ekle</button>
			<?php endforeach; ?>
			<br><span class="description">Listede olmayan kanallar sayfada yine görünür ama logosuz (adı yazıyla) ve kanal kartı olmadan. Akışta farklı yazılmış bir kanalsa, yeni satır eklemek yerine mevcut kanalın "Akıştaki diğer yazımlar" alanına ekleyin.</span></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'ssp_cmi' ); ?>
			<h2>Kanallar</h2>
			<p class="description">Sıra, yayın akışı filtrelerindeki ve kanal kartlarındaki sıradır. Logo için kare görsel önerilir (en az 120×120). Link boş bırakılırsa kartta "canlı izle" bağlantısı çıkmaz.</p>
			<table class="widefat striped cmi-table">
				<thead><tr><th style="width:52px"></th><th style="width:56px">Logo</th><th>Kanal adı</th><th>Logo adresi</th><th>Link</th><th style="width:70px">Kartta göster</th><th>Akıştaki diğer yazımlar</th><th style="width:40px"></th></tr></thead>
				<tbody id="cmi-rows">
				<?php foreach ( array_values( $s['channels'] ) as $i => $c ) { ssp_cmi_admin_row( $i, $c ); } ?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="cmi-add">+ Kanal ekle</button></p>

			<h2>Diğer spor kanalları</h2>
			<p class="description">Kanal kartlarının altındaki link satırı. Her satıra bir kanal: <code>Ad | /link/</code></p>
			<textarea name="ssp_cmi_ayarlar[more]" rows="6" class="large-text code"><?php echo esc_textarea( $more ); ?></textarea>

			<h2>YouTube oynatıcısı</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Oynatıcıda ne gösterilsin?</th><td><fieldset>
					<label><input type="radio" name="ssp_cmi_ayarlar[yt_mode]" value="auto" <?php checked( 'auto', $s['yt_mode'] ); ?>> <b>Otomatik</b>: kanal canlı yayındaysa canlı yayın, değilse son canlı yayın</label><br>
					<label><input type="radio" name="ssp_cmi_ayarlar[yt_mode]" value="last" <?php checked( 'last', $s['yt_mode'] ); ?>> Her zaman son canlı yayın (canlı kontrolü yapılmaz)</label><br>
					<label><input type="radio" name="ssp_cmi_ayarlar[yt_mode]" value="video" <?php checked( 'video', $s['yt_mode'] ); ?>> Belirli bir video:</label>
					<input type="text" class="regular-text" name="ssp_cmi_ayarlar[yt_video]" value="<?php echo esc_attr( $s['yt_video'] ); ?>" placeholder="https://www.youtube.com/watch?v=…" aria-label="Sabit YouTube videosunun linki">
					<p class="description">Belirli bir video: önemli bir maç günü yayını ya da tanıtım videosu sabitlemek için. Link YouTube'da "Paylaş" ile alınır; canlı yayın linkleri de olur.<?php
					$l = get_option( 'ssp_cmi_live_last', array() );
					if ( 'auto' === $s['yt_mode'] && isset( $l['checked'] ) ) {
						echo '<br>Son kontrol: ' . esc_html( wp_date( 'j F H:i', (int) $l['checked'] ) ) . ' · ' . ( ! empty( $l['id'] ) ? 'kanal <b>canlı yayında</b>' : 'kanal canlı yayında değil' );
					}
					?></p>
				</fieldset></td></tr>
				<tr><th scope="row"><label for="cmi-ytch">YouTube kanal kimliği</label></th><td>
					<input type="text" id="cmi-ytch" class="regular-text code" name="ssp_cmi_ayarlar[yt_channel]" value="<?php echo esc_attr( $s['yt_channel'] ); ?>">
					<p class="description">Özetler ve canlı yayın bu kanaldan gelir. Normalde değiştirmeyin; "UC" ile başlayan kod YouTube Studio → Ayarlar → Kanal → Gelişmiş ayarlar'da yazar.</p>
				</td></tr>
			</table>

			<p><label><input type="checkbox" name="ssp_cmi_ayarlar[reset]" value="1"> Varsayılan ayarlara dön (yaptığınız tüm değişiklikler silinir)</label></p>
			<?php submit_button( 'Kaydet' ); ?>
		</form>
		<p class="description">Kaydettikten sonra değişiklik sayfada hemen geçerli olur; ziyaretçilerin görmesi için Medianova ve CloudFront önbelleğinde <code>/<?php echo esc_html( SSP_CMI_PAGE_SLUG ); ?>/*</code> temizlenmelidir.</p>
	</div>
	<template id="cmi-tpl"><?php ssp_cmi_admin_row( '__i__', array( 'name' => '', 'logo' => '', 'href' => '', 'card' => 1, 'aliases' => '' ) ); ?></template>
	<style>
		.cmi-table input[type=text]{width:100%}
		.cmi-table td{vertical-align:middle}
		.cmi-logo-td{display:flex;gap:6px;align-items:center}.cmi-table .cmi-logo-td .cmi-logo{flex:1;min-width:0;width:auto}
		.cmi-prev{display:block;width:40px;height:40px;border:1px solid #dcdcde;border-radius:4px;background:#fff;overflow:hidden}
		.cmi-prev img{width:100%;height:100%;object-fit:contain}
		.cmi-move button{display:block;line-height:1;padding:2px 6px;text-decoration:none}
	</style>
	<script>
	(function () {
		var rows = document.getElementById('cmi-rows'), tpl = document.getElementById('cmi-tpl').innerHTML, n = 1000;
		function renumber() {
			[].forEach.call(rows.querySelectorAll('tr'), function (tr, i) {
				[].forEach.call(tr.querySelectorAll('[name]'), function (el) { el.name = el.name.replace(/\[channels\]\[[^\]]+\]/, '[channels][' + i + ']'); });
			});
		}
		function add(name) {
			rows.insertAdjacentHTML('beforeend', tpl.replace(/__i__/g, n++));
			var tr = rows.lastElementChild; if (name) tr.querySelector('.cmi-name').value = name;
			renumber(); tr.querySelector('.cmi-name').focus(); return tr;
		}
		document.getElementById('cmi-add').addEventListener('click', function () { add(''); });
		[].forEach.call(document.querySelectorAll('.cmi-add-known'), function (b) {
			b.addEventListener('click', function () { add(b.dataset.name); b.disabled = true; });
		});
		rows.addEventListener('click', function (e) {
			var tr = e.target.closest('tr'); if (!tr) return;
			if (e.target.closest('.cmi-del')) { if (confirm('Bu kanal silinsin mi?')) { tr.remove(); renumber(); } }
			if (e.target.closest('.cmi-up') && tr.previousElementSibling) { rows.insertBefore(tr, tr.previousElementSibling); renumber(); }
			if (e.target.closest('.cmi-down') && tr.nextElementSibling) { rows.insertBefore(tr.nextElementSibling, tr); renumber(); }
			if (e.target.closest('.cmi-pick') && window.wp && wp.media) {
				var f = wp.media({ title: 'Kanal logosu', library: { type: 'image' }, multiple: false });
				f.on('select', function () {
					var a = f.state().get('selection').first().toJSON(), url = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
					tr.querySelector('.cmi-logo').value = url;
					tr.querySelector('.cmi-prev').innerHTML = '<img src="' + url.replace(/"/g, '') + '" alt="">';
				});
				f.open();
			}
		});
	})();
	</script>
	<?php
}
