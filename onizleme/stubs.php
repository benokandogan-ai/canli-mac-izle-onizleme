<?php
/**
 * Önizleme ortamı: WordPress'in eklentinin kullandığı fonksiyonlarını taklit eder.
 * Eklentinin kodu (../eklenti) hiç değiştirilmeden çalıştırılır; veri canlı kaynaklardan çekilir.
 */
define('ABSPATH', __DIR__.'/'); define('MINUTE_IN_SECONDS', 60); define('OBJECT','OBJECT');
$GLOBALS['__t'] = []; $GLOBALS['__o'] = []; $GLOBALS['__f'] = [];
function plugin_dir_path($f){ return dirname($f).'/'; }
function plugin_dir_url($f){ return 'eklenti/'; }
function home_url($p='/'){ return 'https://www.ssportplus.com'.$p; }
function rest_url($p){ return 'bugun.json'; }
function add_filter($h,$cb){ $GLOBALS['__f'][$h][]=$cb; } function add_action($h,$cb){ $GLOBALS['__f'][$h][]=$cb; }
function apply_filters($h,$v){ foreach($GLOBALS['__f'][$h]??[] as $cb){ $v=$cb($v); } return $v; }
function do_action_stub($h){ foreach($GLOBALS['__f'][$h]??[] as $cb){ $cb(); } }
function register_activation_hook(){} function register_deactivation_hook(){} function register_rest_route(){}
function is_page($s){ return true; } function get_permalink(){ return 'https://www.ssportplus.com/canli-mac-izle/'; }
function get_transient($k){ return $GLOBALS['__t'][$k]??false; } function set_transient($k,$v,$t){ $GLOBALS['__t'][$k]=$v; }
function get_option($k,$d=false){ return $GLOBALS['__o'][$k]??$d; } function update_option($k,$v){ $GLOBALS['__o'][$k]=$v; }
function esc_html($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } function esc_attr($s){ return esc_html($s); }
function esc_url($s){ return esc_html($s); } function esc_url_raw($s){ return $s; }
function wp_strip_all_tags($s){ return trim(strip_tags($s)); } function wp_json_encode($v,$f=0){ return json_encode($v,$f); }
function sanitize_title($s){ $s=mb_strtolower($s); $s=strtr($s,['ı'=>'i','ğ'=>'g','ü'=>'u','ş'=>'s','ö'=>'o','ç'=>'c','i̇'=>'i']); return trim(preg_replace('/[^a-z0-9]+/','-',$s),'-'); }
function is_wp_error($r){ return $r===null; }
function sanitize_text_field($s){ return trim(strip_tags((string)$s)); } function wp_unslash($s){ return $s; }
function current_user_can($c){ return false; } function get_page_by_path($p,$o=null,$t=null){ return null; }
function do_blocks($c){ return $c; } function wp_kses_post($s){ return $s; } function nocache_headers(){}
function add_query_arg($k,$v,$u){ return $u.(strpos($u,'?')===false?'?':'&').$k.'='.$v; }
function delete_transient($k){ unset($GLOBALS['__t'][$k]); }
function wp_next_scheduled($h,$a=[]){ return $GLOBALS['__cron'][$h.json_encode($a)]??false; }
function wp_schedule_single_event($t,$h,$a=[]){ $GLOBALS['__cron'][$h.json_encode($a)]=$t; fwrite(STDERR,"cron planlandı: $h ".json_encode($a)."\n"); }
function do_action($h){ foreach($GLOBALS['__f'][$h]??[] as $cb){ $cb(); } }
function wp_remote_get($url,$args=[]){
  $ch=curl_init($url);
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_FOLLOWLOCATION=>1,CURLOPT_TIMEOUT=>25,CURLOPT_USERAGENT=>'Mozilla/5.0 (SSP-CanliMacIzle onizleme)']);
  $b=curl_exec($ch); $c=curl_getinfo($ch,CURLINFO_HTTP_CODE);
  fwrite(STDERR, "fetch $url -> HTTP $c, ".strlen((string)$b)." bayt\n");
  return $b===false?null:['code'=>$c,'body'=>$b];
}
function wp_remote_retrieve_response_code($r){ return $r['code']; } function wp_remote_retrieve_body($r){ return $r['body']; }

/* Temanın header/footer'ı yerine: sitenin gerçek tema CSS'i + önizleme bandı. */
function get_header(){
  $now=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('d.m.Y H:i');
  echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
  .'<meta name="robots" content="noindex, nofollow"><link rel="canonical" href="https://www.ssportplus.com/canli-mac-izle/">'
  .'<title>Önizleme – Canlı Maç İzle</title>'
  .'<link rel="stylesheet" href="https://www.ssportplus.com/wp-content/themes/ssportplus/assets/css/app.css">'
  .'<link rel="preload" href="eklenti/assets/fonts/cera-500.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="eklenti/assets/cmi.css">';
  foreach($GLOBALS['__f']['wp_head']??[] as $cb){ $cb(); }
  echo '</head><body style="margin:0">'
  .'<div style="background:#ffd34d;color:#16181b;font:600 13px/1.4 system-ui,sans-serif;padding:8px 20px;text-align:center">'
  .'ÖNİZLEME (ssportplus.com değildir) · Veri en son <b>'.$now.' TSİ</b> tarihinde sitenin yayın akışından ve YouTube\'dan otomatik çekildi · 30 dakikada bir yenilenir</div>'
  .'<header style="height:72px;background:#fff;border-bottom:1px solid #dadddf;color:#5c6268;display:flex;align-items:center;padding:0 32px;font:500 13px system-ui,sans-serif">Burada sitenin kendi header\'ı (menü, üye girişi) görünür</header>';
}
function get_footer(){
  echo '<footer style="background:#f5f6f7;border-top:1px solid #dadddf;color:#5c6268;padding:40px 32px;font:500 13px system-ui,sans-serif">Burada sitenin kendi footer\'ı görünür</footer>'
  .'<script>window.SSP_CMI='.json_encode(['rest'=>'bugun.json','dayUrl'=>'gun-{gun}.json','channel'=>SSP_CMI_YT_CHANNEL,'days'=>ssp_cmi_available_days(),'simUI'=>true]).'</script>'
  .'<script src="eklenti/assets/cmi.js"></script></body></html>';
}

/* Önizlemede ara alanın yerini göster (sitede burada sizin bölümünüz olur). */
add_action('ssp_cmi_ara_alan', function(){
  echo '<div style="max-width:1200px;margin:32px auto;padding:0 clamp(16px,3.5vw,32px)"><div style="border:2px dashed #a3a8ac;border-radius:4px;padding:28px 24px;text-align:center;color:#5c6268;font:500 14px/1.5 system-ui,sans-serif;background:#fff">'
  .'<b style="color:#0033a0">ARA ALAN</b> · Eski fiyat bölümünün yeri. Sitede buraya sizin içeriğiniz gelir<br>(Desenler › “canli-mac-izle-ara-alan” ya da <code>ssp_cmi_ara_alan</code> kancası).</div></div>';
});
