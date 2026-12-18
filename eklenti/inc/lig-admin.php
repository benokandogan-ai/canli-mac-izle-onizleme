<?php
/**
 * Ayarlar → Lig yayın kutuları
 * Her lig: sayfa adresi, akıştaki lig adı, maç süresi, başlık, açıklama, logo, izle linki.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Lig yayın kutuları', 'Lig yayın kutuları', 'manage_options', 'ssp-cmi-lig', 'ssp_cmi_lig_admin_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'ssp_cmi_lig', 'ssp_cmi_ligler', array(
		'type'              => 'array',
		'sanitize_callback' => 'ssp_cmi_lig_sanitize',
		'default'           => array(),
	) );
} );

function ssp_cmi_lig_sanitize( $in ) {
	if ( ! is_array( $in ) || ! empty( $in['reset'] ) ) {
		if ( ! empty( $in['reset'] ) ) {
			add_settings_error( 'ssp_cmi_ligler', 'reset', 'Varsayılan liglere dönüldü.', 'updated' );
		}
		return array();
	}
	$out = array();
	foreach ( (array) ( $in['rows'] ?? array() ) as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$r    = array_map( function ( $v ) { return is_scalar( $v ) ? wp_unslash( (string) $v ) : ''; }, $r );
		$slug = sanitize_title( $r['slug'] ?? '' );
		if ( '' === $slug || isset( $out[ $slug ] ) ) {
			continue;
		}
		$ad  = sanitize_text_field( $r['ad'] ?? '' );
		$vars = ssp_cmi_lig_alanlari( array( 'ad' => $ad ), $slug ); // varsayılana eşit alanlar boş saklanır, ileride kendiliğinden güncellenir
		$bos  = function ( $v, $k ) use ( $vars ) {
			return $v === $vars[ $k ] ? '' : $v;
		};
		$out[ $slug ] = array(
			'ad'       => $ad,
			'kat'      => implode( ', ', array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $r['kat'] ?? '' ) ) ) ) ),
			'sure'     => max( 30, min( 600, (int) ( $r['sure'] ?? 120 ) ) ),
			'baslik'   => sanitize_text_field( $r['baslik'] ?? '' ),
			'aciklama' => $bos( sanitize_text_field( $r['aciklama'] ?? '' ), 'aciklama' ),
			'logo'     => $bos( ssp_cmi_clean_url( $r['logo'] ?? '' ), 'logo' ),
			'izle'     => $bos( ssp_cmi_clean_url( $r['izle'] ?? '' ), 'izle' ),
		);
	}
	return $out;
}

/** Akışta görülen lig adları ve yayın sayıları (en çoktan aza). */
function ssp_cmi_lig_akis_kategorileri() {
	$c = array();
	foreach ( ssp_cmi_get_schedule() as $i ) {
		if ( ! empty( $i['cat'] ) && ! ssp_cmi_is_program( $i ) ) {
			$c[ $i['cat'] ] = ( $c[ $i['cat'] ] ?? 0 ) + 1;
		}
	}
	arsort( $c );
	return $c;
}

function ssp_cmi_lig_admin_row( $i, array $l, $kayitli ) {
	$n   = 'ssp_cmi_ligler[rows][' . $i . ']';
	$say = $kayitli ? count( ssp_cmi_lig_maclar( $l ) ) : null;
	?>
	<tr>
		<td><input type="text" class="code" name="<?php echo esc_attr( $n ); ?>[slug]" value="<?php echo esc_attr( $l['slug'] ); ?>" placeholder="bundesliga" aria-label="Sayfa adresi">
			<?php if ( $kayitli ) : ?><br><a href="<?php echo esc_url( home_url( '/' . $l['slug'] . '/' ) ); ?>" target="_blank" rel="noopener">/<?php echo esc_html( $l['slug'] ); ?>/</a><?php endif; ?></td>
		<td><input type="text" name="<?php echo esc_attr( $n ); ?>[ad]" value="<?php echo esc_attr( $l['ad'] ); ?>" aria-label="Görünen ad"></td>
		<td><input type="text" name="<?php echo esc_attr( $n ); ?>[kat]" value="<?php echo esc_attr( $l['kat'] ); ?>" aria-label="Akıştaki lig adı">
			<?php if ( null !== $say ) : ?><br><span class="<?php echo $say ? 'lig-ok' : 'lig-yok'; ?>"><?php echo $say ? 'Şu an ' . (int) $say . ' yayın eşleşiyor' : 'Bu hafta eşleşen yayın yok'; ?></span><?php endif; ?></td>
		<td><input type="number" min="30" max="600" step="5" name="<?php echo esc_attr( $n ); ?>[sure]" value="<?php echo (int) $l['sure']; ?>" aria-label="Maç süresi (dakika)" style="width:72px"></td>
		<td><input type="text" name="<?php echo esc_attr( $n ); ?>[baslik]" value="<?php echo esc_attr( $l['baslik'] ); ?>" aria-label="Bölüm başlığı">
			<textarea name="<?php echo esc_attr( $n ); ?>[aciklama]" rows="2" aria-label="Bölüm açıklaması"><?php echo esc_textarea( $l['aciklama'] ); ?></textarea></td>
		<td class="lig-logo-td"><span class="lig-prev"><?php if ( $l['logo'] ) : ?><span style="--m:url('<?php echo esc_url( $l['logo'] ); ?>')"></span><?php endif; ?></span>
			<input type="text" class="lig-logo" name="<?php echo esc_attr( $n ); ?>[logo]" value="<?php echo esc_attr( $l['logo'] ); ?>" aria-label="Logo adresi"> <button type="button" class="button lig-pick">Seç</button></td>
		<td><input type="text" name="<?php echo esc_attr( $n ); ?>[izle]" value="<?php echo esc_attr( $l['izle'] ); ?>" aria-label="İzle butonunun linki"></td>
		<td><button type="button" class="button-link lig-del" aria-label="Ligi sil">✕</button></td>
	</tr>
	<?php if ( $kayitli ) : ?>
	<tr class="lig-kod"><td colspan="8">Kısa kodlar: <code>[ssp_lig_kart lig="<?php echo esc_html( $l['slug'] ); ?>"]</code> … <code>[/ssp_lig_kart]</code> &nbsp;·&nbsp; <code>[ssp_lig_akis lig="<?php echo esc_html( $l['slug'] ); ?>"]</code></td></tr>
	<?php endif;
}

function ssp_cmi_lig_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_media();
	$ligler = ssp_cmi_ligler();
	$kat    = ssp_cmi_lig_akis_kategorileri();
	$ozel   = (bool) get_option( 'ssp_cmi_ligler' );
	?>
	<div class="wrap">
		<h1>Lig yayın kutuları</h1>
		<p>Lig sayfalarında (<?php echo esc_html( implode( ', ', array_map( function ( $s ) { return '/' . $s . '/'; }, array_keys( $ligler ) ) ) ); ?>) bu haftanın canlı ve sıradaki maçlarını gösterir. Maçlar <a href="<?php echo esc_url( SSP_CMI_SCHEDULE_URL ); ?>" target="_blank" rel="noopener">yayın akışından</a> otomatik gelir.
		<?php echo $ozel ? '' : ' <em>(Şu an varsayılan liste kullanılıyor.)</em>'; ?></p>

		<details class="lig-nasil"><summary><b>Sayfaya nasıl eklenir?</b></summary>
			<ol>
				<li><b>Hero kartı:</b> Sayfayı düzenleyin, hero'nun bulunduğu <b>Özel HTML</b> bloğunu açın. Üç bilgi kutusunu saran <code>&lt;div class="ssp-…-hero-meta"&gt;</code> satırının hemen <b>önüne</b> <code>[ssp_lig_kart lig="…"]</code>, o div'in kapanışının (<code>&lt;/div&gt;</code>) hemen <b>arkasına</b> <code>[/ssp_lig_kart]</code> yazın. Kutuların içine dokunmayın. Bu hafta yayın varsa yerlerinde kart görünür, yoksa kutular aynen kalır.</li>
				<li><b>Sıradaki maçlar bölümü:</b> Hero bloğu ile "Şimdi Üye Ol, Hemen İzle" (paketler) bloğunun arasına <b>+ → Kısa kod</b> bloğu ekleyip <code>[ssp_lig_akis lig="…"]</code> yazın. Yayın yoksa bölüm hiç görünmez.</li>
				<li>Kaydedin; CDN önbelleğinde sayfanın adresini temizleyin.</li>
			</ol>
		</details>

		<form method="post" action="options.php">
			<?php settings_fields( 'ssp_cmi_lig' ); ?>
			<table class="widefat lig-table">
				<thead><tr><th style="width:130px">Sayfa adresi</th><th style="width:110px">Görünen ad</th><th style="width:190px">Akıştaki lig adı</th><th style="width:80px">Maç süresi (dk)</th><th>Bölüm başlığı ve açıklaması</th><th style="width:230px">Logo (tek renk, şeffaf PNG/SVG)</th><th style="width:180px">"İzle" butonu linki</th><th style="width:28px"></th></tr></thead>
				<tbody id="lig-rows">
				<?php $i = 0; foreach ( $ligler as $l ) { ssp_cmi_lig_admin_row( $i++, $l, true ); } ?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="lig-add">+ Lig ekle</button></p>
			<p class="description"><b>Akıştaki lig adı</b>, yayın akışında maçın altında yazan addır ve birebir eşleşir ("Almanya Bundesliga 2" ayrı sayılır). Birden fazla yazım varsa virgülle ayırın. <b>Maç süresi</b>: maç başladıktan sonra bu kadar dakika "Canlı" görünür. <b>Logo</b> silik filigran olarak kullanılır; yalnızca şekli önemlidir, rengi kutuya göre boyanır.</p>

			<?php if ( $kat ) : ?>
			<h2>Bu hafta yayın akışındaki lig adları</h2>
			<p class="lig-kats"><?php foreach ( $kat as $k => $c ) : ?><code><?php echo esc_html( $k ); ?></code> <span>(<?php echo (int) $c; ?>)</span> <?php endforeach; ?></p>
			<?php endif; ?>

			<p><label><input type="checkbox" name="ssp_cmi_ligler[reset]" value="1"> Varsayılan liglere dön (değişiklikler silinir)</label></p>
			<?php submit_button( 'Kaydet' ); ?>
		</form>
	</div>
	<template id="lig-tpl"><?php ssp_cmi_lig_admin_row( '__i__', array( 'slug' => '', 'ad' => '', 'kat' => '', 'sure' => 120, 'baslik' => '', 'aciklama' => '', 'logo' => '', 'izle' => '' ), false ); ?></template>
	<style>
		.lig-table td{vertical-align:top}.lig-table input[type=text],.lig-table textarea{width:100%}
		.lig-table textarea{margin-top:4px;font-size:12px}
		.lig-table tr.lig-kod td{padding-top:0;border-bottom:1px solid #dcdcde;color:#50575e;font-size:12px}
		.lig-ok{color:#008a20;font-size:12px}.lig-yok{color:#b32d2e;font-size:12px}
		.lig-logo-td{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.lig-table .lig-logo-td .lig-logo{flex:1;min-width:0;width:auto}
		.lig-prev{display:block;width:44px;height:36px;border:1px solid #dcdcde;border-radius:4px;background:#fff;padding:3px}
		.lig-prev span{display:block;width:100%;height:100%;background:#1e2246;-webkit-mask:var(--m) center/contain no-repeat;mask:var(--m) center/contain no-repeat}
		.lig-kats code{display:inline-block;margin:0 0 6px}.lig-kats span{color:#787c82;margin-right:8px}
		.lig-nasil{background:#fff;border:1px solid #dcdcde;padding:10px 14px;margin:12px 0 18px;max-width:1000px}.lig-nasil li{margin-bottom:8px}
	</style>
	<script>
	(function () {
		var rows = document.getElementById('lig-rows'), tpl = document.getElementById('lig-tpl').innerHTML, n = 1000;
		document.getElementById('lig-add').addEventListener('click', function () {
			rows.insertAdjacentHTML('beforeend', tpl.replace(/__i__/g, n++));
			rows.querySelector('tr:last-child input').focus();
		});
		rows.addEventListener('click', function (e) {
			var tr = e.target.closest('tr'); if (!tr) return;
			if (e.target.closest('.lig-del') && confirm('Bu lig silinsin mi? Sayfadaki kısa kodlar o zaman hiçbir şey göstermez (hero\'da orijinal kutular kalır).')) {
				var k = tr.nextElementSibling; if (k && k.classList.contains('lig-kod')) k.remove(); tr.remove();
			}
			if (e.target.closest('.lig-pick') && window.wp && wp.media) {
				var f = wp.media({ title: 'Lig logosu', library: { type: 'image' }, multiple: false });
				f.on('select', function () {
					var url = f.state().get('selection').first().toJSON().url;
					tr.querySelector('.lig-logo').value = url;
					tr.querySelector('.lig-prev').innerHTML = '<span style="--m:url(\'' + url.replace(/['"()\\]/g, '') + '\')"></span>';
				});
				f.open();
			}
		});
	})();
	</script>
	<?php
}
