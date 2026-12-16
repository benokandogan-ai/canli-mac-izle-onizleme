<?php
/**
 * /canli-mac-izle/ şablonu. Temanın header/footer'ı (menü, çerez bandı, analitik) aynen kullanılır.
 * Günlük değişen her şey inc/data.php'den gelir; bu dosyada elle güncellenecek tarih veya maç yok.
 *
 * Sayfa iki parçadır:
 *   templates/parca-ust.php  → giriş, yayın akışı, kanallar, özetler, ligler
 *   [ARA ALAN]               → ssp_cmi_ara_alan(): sizin bölümünüz (eski "Paketler" yeri)
 *   templates/parca-alt.php  → izleme rehberi, sık sorulan sorular
 */
defined( 'ABSPATH' ) || exit;

$d   = ssp_cmi_view_data();
$sim = ssp_cmi_sim();

get_header();
?>
<main id="icerik" class="cmi-sayfa">
<div class="cmi cmi-ust" data-day="<?php echo esc_attr( $d['day_iso'] ); ?>"<?php echo $sim ? ' data-sim="' . esc_attr( $sim->format( 'Y-m-d\TH:i' ) ) . '"' : ''; ?>>
<?php require __DIR__ . '/parca-ust.php'; ?>
</div>

<?php ssp_cmi_ara_alan(); ?>

<div class="cmi cmi-alt">
<?php require __DIR__ . '/parca-alt.php'; ?>
</div>
</main>
<?php
get_footer();
