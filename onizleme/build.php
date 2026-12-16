<?php
/** Kullanım: php build.php <cikti-klasoru>  → index.html + bugun.json üretir. */
require __DIR__.'/stubs.php';
require __DIR__.'/../eklenti/ssp-canli-mac-izle.php';
$out = rtrim($argv[1] ?? __DIR__.'/../_site', '/');
@mkdir($out, 0777, true);

$d = ssp_cmi_view_data();
if (!$d['today']) { fwrite(STDERR, "UYARI: bugün için yayın akışı boş geldi\n"); }
fwrite(STDERR, sprintf("gün=%s maç=%d yayın=%d özet=%d\n", $d['day'], $d['n_match'], count($d['today']), count($d['highlights'])));

ob_start(); include __DIR__.'/../eklenti/templates/page-canli-mac-izle.php'; file_put_contents("$out/index.html", ob_get_clean());
file_put_contents("$out/bugun.json", json_encode([
  'day'=>$d['day'],'n_match'=>$d['n_match'],'next'=>ssp_cmi_render_next($d),'filters'=>ssp_cmi_render_filters($d),
  'schedule'=>ssp_cmi_render_schedule($d),'guide'=>ssp_cmi_render_guide($d),'videos'=>ssp_cmi_render_videos($d),
], JSON_UNESCAPED_UNICODE));
@mkdir("$out/eklenti/assets", 0777, true);
foreach (['cmi.css','cmi.js'] as $f) copy(__DIR__."/../eklenti/assets/$f", "$out/eklenti/assets/$f");
