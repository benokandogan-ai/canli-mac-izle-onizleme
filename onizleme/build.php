<?php
/** Kullanım: php build.php <cikti-klasoru>  → index.html + bugun.json üretir. */
require __DIR__.'/stubs.php';
// Önceki derlemeden kalan yayın akışı (Actions önbelleği): gece yarısını geçen maçlar için dünün verisi gerekir.
$veri = __DIR__.'/../.veri/son.json';
if (is_readable($veri)) { $GLOBALS['__o']['ssp_cmi_schedule_last'] = json_decode(file_get_contents($veri), true) ?: []; }
require __DIR__.'/../eklenti/ssp-canli-mac-izle.php';
$out = rtrim($argv[1] ?? __DIR__.'/../_site', '/');
@mkdir($out, 0777, true);

$d = ssp_cmi_view_data();
if (!$d['today']) { fwrite(STDERR, "UYARI: bugün için yayın akışı boş geldi\n"); }
fwrite(STDERR, sprintf("gün=%s maç=%d yayın=%d özet=%d\n", $d['day'], $d['n_match'], count($d['today']), count($d['highlights'])));

ob_start(); include __DIR__.'/../eklenti/templates/page-canli-mac-izle.php'; file_put_contents("$out/index.html", ob_get_clean());
/* REST yanıtının aynısı: bugun.json + simülasyon için her gün ayrı gun-YYYYMMDD.json */
function onizleme_json($d){
  return json_encode([
    'day'=>$d['day'],'day_label'=>$d['day_label'],'days'=>ssp_cmi_available_days(),'n_match'=>$d['n_match'],
    'next'=>ssp_cmi_render_next($d),'filters'=>ssp_cmi_render_filters($d),'schedule'=>ssp_cmi_render_schedule($d),
    'guide'=>ssp_cmi_render_guide($d),'videos'=>ssp_cmi_render_videos($d),
  ], JSON_UNESCAPED_UNICODE);
}
file_put_contents("$out/bugun.json", onizleme_json($d));
// YouTube canlı durumu (sitede /wp-json/ssp-cmi/v1/canli'nin yaptığı iş; önizlemede her derlemede bir kez)
$lv = ssp_cmi_get_live(true);
file_put_contents("$out/canli.json", json_encode(['id'=>$lv['id']??'','title'=>$lv['title']??''], JSON_UNESCAPED_UNICODE));
fwrite(STDERR, "  canli.json: ".(empty($lv) ? 'anlaşılamadı' : (($lv['id']??'') ? 'CANLI '.$lv['id'] : 'canlı değil'))."\n");
foreach (ssp_cmi_available_days() as $g) {
  $gd = ssp_cmi_view_data($g);
  file_put_contents("$out/gun-$g.json", onizleme_json($gd));
  fwrite(STDERR, "  gun-$g.json: maç=".$gd['n_match']."\n");
}
foreach (['', '/fonts', '/img', '/img/lig'] as $sub) {
  @mkdir("$out/eklenti/assets$sub", 0777, true);
  foreach (glob(__DIR__."/../eklenti/assets$sub/*.*") as $f) copy($f, "$out/eklenti/assets$sub/".basename($f));
}
@mkdir(dirname($veri), 0777, true);
// v1.8: lig sayfaları (sitedeki gerçek sayfa + eklentinin kısa kodları)
require __DIR__.'/lig.php';
onizleme_ligler($out, dirname($veri));
file_put_contents($veri, json_encode(get_option('ssp_cmi_schedule_last', []), JSON_UNESCAPED_UNICODE));
fwrite(STDERR, "  .veri/son.json kaydedildi\n");
