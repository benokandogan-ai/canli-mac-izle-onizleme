/*
 * Lig sayfaları: yayın kutuları. inc/lig.php ile aynı işaretlemeyi üretir.
 * - Canlı / sıradaki / bitti kararı burada verilir (sayfa CDN'de saatlerce kalsa da doğru).
 * - Gömülü veri 15 dakikadan eskiyse güncel liste REST'ten alınır.
 * - Hiç yayın kalmazsa hero'da orijinal kutular, bölüm yerine hiçbir şey görünür.
 * Takım adları hiçbir yerde kısaltılmaz.
 */
(function () {
  'use strict';
  var CFG = window.SSP_LIG || {};
  var GUN = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  var KISA = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
  var AY = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  var TR = 3 * 3600; // Türkiye sabit UTC+3
  var t0 = Date.now();
  var veri = {};

  function esc(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function ad(n) { // ad aynen kalır; tire önceki takıma yapışır
    return esc(n).replace(/\s+([–-])\s+/g, '&nbsp;$1 ');
  }
  function simdi(p) { // saniye; simülasyonda sunucunun "şimdi"sinden ilerler
    return p.now ? p.now + Math.floor((Date.now() - t0) / 1000) : Math.floor(Date.now() / 1000);
  }
  function ymd(ts) {
    var d = new Date((ts + TR) * 1000);
    return d.getUTCFullYear() * 10000 + (d.getUTCMonth() + 1) * 100 + d.getUTCDate();
  }
  function gunNo(s) { // '20261219' → gün sayısı
    s = String(s);
    return Date.UTC(+s.slice(0, 4), +s.slice(4, 6) - 1, +s.slice(6, 8)) / 864e5;
  }
  function fark(d, now) { return Math.round(gunNo(d) - gunNo(ymd(now))); }
  function haftaGunu(d) { return new Date(gunNo(d) * 864e5).getUTCDay(); }
  function gunBasligi(d, now) {
    var f = fark(d, now), s = String(d), ay = AY[+s.slice(4, 6) - 1], g = +s.slice(6, 8);
    if (f === 0) return 'Bugün · ' + g + ' ' + ay;
    var tam = GUN[haftaGunu(d)] + ', ' + g + ' ' + ay;
    return f === 1 ? 'Yarın · ' + tam : tam;
  }
  function kalan(dk) {
    if (dk < 60) return Math.max(1, dk) + ' dk';
    if (dk < 1440) return Math.floor(dk / 60) + ' sa' + (dk % 60 ? ' ' + (dk % 60) + ' dk' : '');
    return Math.floor(dk / 1440) + ' gün';
  }
  function kanal(m) { return esc(m.c.join(' · ')); }
  function saat(ts) { return new Date(ts * 1000).toISOString().replace('.000Z', '+00:00'); }
  function filigran(p, cls) {
    var h = '';
    if (p.logo) h += '<span class="' + cls + ' lig" style="--m:url(\'' + esc(p.logo) + '\')" aria-hidden="true"></span>';
    if (CFG.ssp) h += '<span class="' + cls + ' ssp" style="--m:url(\'' + esc(CFG.ssp) + '\')" aria-hidden="true"></span>';
    return h;
  }
  function aktif(p, now) {
    return (p.maclar || []).filter(function (m) { return m.e > now; });
  }

  function kartHtml(p, ms, now) {
    if (!ms.length) return '';
    var f = ms[0], canli = f.t <= now;
    var nL = ms.filter(function (m) { return m.t <= now; }).length;
    var fk = fark(f.d, now), gun = fk === 0 ? 'Bugün' : fk === 1 ? 'Yarın' : GUN[haftaGunu(f.d)];
    var dk = Math.ceil((f.t - now) / 60);
    var ne = canli ? f.s + '’da başladı' : (dk <= 180 ? gun + ' ' + f.s + ' · ' + kalan(dk) + ' sonra' : gun + ' ' + f.s);
    var yan = ms.slice(1, nL > 1 ? 4 : 3);
    var h = '<div class="ssp-yam' + (canli ? ' is-live' : '') + '">' + filigran(p, 'ssp-yam-wm');
    h += '<div class="ssp-yam-main"><div class="ssp-yam-top"><span class="ssp-yam-badge">' + (canli ? 'Canlı' : 'Sıradaki maç') + '</span><span class="ssp-yam-when">' + esc(ne) + '</span></div>';
    h += '<p class="ssp-yam-match">' + ad(f.n) + '</p>';
    h += '<span class="ssp-yam-ch">' + (canli ? '<b>Şu an yayında</b> · ' : '') + kanal(f) + '</span></div>';
    h += '<div class="ssp-yam-side"><span class="ssp-yam-label">' + (nL > 1 ? 'Şu an ' + (nL - 1) + ' maç daha canlı' : (yan.length ? 'Sonra' : 'Sıradaki yayınlar')) + '</span>';
    if (yan.length) {
      h += '<ul>' + yan.map(function (m) {
        var l = m.t <= now, k = fark(m.d, now), on = k === 0 ? '' : (k === 1 ? 'Yarın ' : KISA[haftaGunu(m.d)] + ' ');
        return '<li' + (l ? ' class="is-live"' : '') + '><time datetime="' + saat(m.t) + '">' + (l ? 'CANLI' : esc(on + m.s)) + '</time><span>' + ad(m.n) + '</span></li>';
      }).join('') + '</ul>';
    } else {
      h += '<p class="ssp-yam-bos">Bu hafta başka ' + esc(p.ad) + ' yayını yok.</p>';
    }
    h += '<a class="ssp-yam-link" href="' + esc(p.akis) + '" data-hedef="ssp-ya-' + esc(p.lig) + '">Tüm maçlar <span aria-hidden="true">↓</span></a></div></div>';
    return h;
  }

  function akisHtml(p, ms, now, baslik, aciklama) {
    if (!ms.length) return '';
    var f = ms[0], canli = f.t <= now, tk = f.n.split(/\s+[–-]\s+/), dk = Math.ceil((f.t - now) / 60);
    if (tk.length !== 2) tk = [f.n];
    var h = '<div class="ssp-ya-wrap"><div class="ssp-ya-panel">';
    h += '<div class="ssp-ya-head"><div><div class="ssp-ya-eyebrow">' + esc(p.ad) + ' yayın akışı</div><h2 id="ssp-ya-h-' + esc(p.lig) + '">' + esc(baslik) + '</h2><p class="ssp-ya-desc">' + esc(aciklama) + '</p></div>';
    h += '<a class="ssp-ya-all" href="' + esc(p.akis) + '">Tüm yayın akışı <span aria-hidden="true">→</span></a></div>';
    h += '<div class="ssp-ya-grid"><article class="ssp-ya-feat' + (canli ? ' is-live' : '') + '">' + filigran(p, 'ssp-ya-wm');
    h += '<span class="ssp-ya-badge">' + (canli ? 'Canlı' : 'Sıradaki maç') + '</span>';
    h += '<h3 class="ssp-ya-match">' + (tk.length === 2 ? '<span>' + esc(tk[0]) + '</span><span class="vs" aria-hidden="true">VS</span><span class="ssp-sr"> – </span><span>' + esc(tk[1]) + '</span>' : esc(f.n)) + '</h3>';
    h += '<p class="ssp-ya-meta">' + (canli
      ? '<strong>Şu an yayında</strong> · ' + kanal(f) + ' · ' + esc(f.s) + '’da başladı'
      : '<strong>' + esc(gunBasligi(f.d, now).replace(' · ', ', ') + ' ' + f.s) + '</strong> · ' + kanal(f) + '<br>Başlamasına ' + esc(kalan(dk))) + '</p>';
    h += '<div class="ssp-ya-cta"><a class="ssp-ya-btn" href="' + esc(p.izle) + '">' + (canli ? 'Hemen İzle' : esc(p.ad) + ' Canlı İzle') + '</a></div></article>';
    var liste = ms.slice(1, 6), fazla = ms.length - 1 - liste.length, gun = '';
    h += '<div class="ssp-ya-list">';
    liste.forEach(function (m) {
      if (m.d !== gun) { h += (gun ? '</ul>' : '') + '<h3 class="ssp-ya-day">' + esc(gunBasligi(m.d, now)) + '</h3><ul>'; gun = m.d; }
      var l = m.t <= now;
      h += '<li' + (l ? ' class="is-live"' : '') + '><time datetime="' + saat(m.t) + '">' + (l ? 'CANLI' : esc(m.s)) + '</time><span class="tm">' + ad(m.n) + '</span><span class="ssp-ya-ch">' + kanal(m) + '</span></li>';
    });
    h += gun ? '</ul>' : '<p class="ssp-ya-desc">Bu hafta başka ' + esc(p.ad) + ' yayını yok.</p>';
    if (fazla > 0) h += '<a class="ssp-ya-more" href="' + esc(p.akis) + '">+' + fazla + ' maç daha yayın akışında</a>';
    return h + '</div></div></div></div>';
  }

  var son = typeof WeakMap === 'function' ? new WeakMap() : null;
  function yaz(el, html) { // yalnızca değiştiyse yeniden yaz (hover animasyonu bozulmasın)
    if (son ? son.get(el) === html : el.innerHTML === html) return;
    el.innerHTML = html;
    if (son) son.set(el, html);
  }

  function ciz(lig) {
    var p = veri[lig];
    if (!p) return;
    var now = simdi(p), ms = aktif(p, now);
    document.querySelectorAll('.ssp-yam-yer[data-lig="' + lig + '"]').forEach(function (yer) {
      var host = yer.querySelector('.ssp-yam-host'), asil = yer.querySelector('.ssp-yam-asil');
      if (!host || !asil) return;
      var h = kartHtml(p, ms, now);
      if (h) yaz(host, h);
      host.hidden = !h;
      asil.hidden = !!h;
    });
    document.querySelectorAll('section.ssp-ya[data-lig="' + lig + '"]').forEach(function (sec) {
      var h = akisHtml(p, ms, now, p.baslik || '', p.acik || '');
      if (h) yaz(sec, h);
      sec.hidden = !h;
    });
    // "Tüm maçlar ↓": bölüm sayfadaysa oraya kaydır, değilse yayın akışına git
    document.querySelectorAll('.ssp-yam-link[data-hedef]').forEach(function (a) {
      var hedef = document.getElementById(a.dataset.hedef);
      a.href = hedef && !hedef.hidden ? '#' + a.dataset.hedef : (p.akis || a.href);
    });
  }

  function guncelle(lig) {
    if (!CFG.rest || !window.fetch) return;
    fetch(CFG.rest + (CFG.rest.indexOf('?') > -1 ? '&' : '?') + 'l=' + encodeURIComponent(lig), { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (p) { if (p && p.maclar) { veri[lig] = p; ciz(lig); } })
      .catch(function () {});
  }

  function basla() {
    document.querySelectorAll('script.ssp-lig-veri').forEach(function (s) {
      try { var p = JSON.parse(s.textContent); veri[p.lig] = p; } catch (e) {}
    });
    Object.keys(veri).forEach(function (lig) {
      ciz(lig);
      var p = veri[lig];
      if (!p.now && Date.now() / 1000 - p.gen > 15 * 60) guncelle(lig);
    });
    // her 30 sn: canlıya geçen / biten maçlar, geri sayım
    setInterval(function () { Object.keys(veri).forEach(ciz); }, 30000);
    // sekme uzun süre arka planda kaldıysa dönünce listeyi tazele
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState !== 'visible') return;
      Object.keys(veri).forEach(function (lig) {
        if (!veri[lig].now && Date.now() / 1000 - veri[lig].gen > 15 * 60) guncelle(lig);
        ciz(lig);
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', basla); else basla();
})();
