/* S Sport Plus – Canlı Maç İzle  v1.1
 * - Saate göre "Yayında / Bitti" durumları (Europe/Istanbul)
 * - Sayfa önbellekten eski bir günle gelirse güncel bölümleri REST'ten çeker
 * - Simülasyon: ?simule=2026-12-17T20:00 → sayfa o an gelmiş gibi davranır
 * - Kanal filtresi, program/biten yayın göster-gizle, "tümünü göster", YouTube oynatıcı
 */
(function () {
  var root = document.querySelector('.cmi-ust') || document.querySelector('main.cmi');
  if (!root) return;
  root.classList.add('is-js');
  var CFG = window.SSP_CMI || {};
  var LIMIT = 10; // akışta ilk bakışta gösterilen yayın sayısı
  var $ = function (s, c) { return (c || root).querySelector(s); };
  var $$ = function (s, c) { return [].slice.call((c || root).querySelectorAll(s)); };
  var MONTHS = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  var DAYS = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function label(iso) { return (+iso.slice(8, 10)) + ' ' + MONTHS[+iso.slice(5, 7) - 1]; }
  function weekday(iso) { return DAYS[new Date(Date.UTC(+iso.slice(0, 4), +iso.slice(5, 7) - 1, +iso.slice(8, 10))).getUTCDay()]; }

  /* ---------- saat (gerçek ya da simüle) ---------- */
  function realNow() {
    var p = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
    var o = {}; p.forEach(function (x) { o[x.type] = x.value; });
    return { day: o.year + '-' + o.month + '-' + o.day, min: (+o.hour) * 60 + (+o.minute), hm: o.hour + ':' + o.minute };
  }
  var SIM = (function () {
    var raw = root.dataset.sim;
    if (!raw) { try { raw = new URLSearchParams(location.search).get('simule'); } catch (e) { raw = null; } }
    var m = raw && /^(\d{4}-\d{2}-\d{2})(?:T(\d{2}):(\d{2}))?$/.exec(raw);
    if (!m) return null;
    return { day: m[1], min: Math.min(23, +(m[2] || 12)) * 60 + Math.min(59, +(m[3] || 0)), t0: Date.now() };
  })();
  function trNow() {
    if (!SIM) return realNow();
    var min = Math.min(1439, SIM.min + Math.floor((Date.now() - SIM.t0) / 60000)); // simüle saat de ilerler
    return { day: SIM.day, min: min, hm: pad(Math.floor(min / 60)) + ':' + pad(min % 60) };
  }
  function toMin(s) { var a = s.split(':'); return (+a[0]) * 60 + (+a[1]); }
  function liveMarker() { var s = document.createElement('span'); s.className = 'onair'; s.textContent = 'Yayında'; s.setAttribute('aria-label', 'Şu an yayında'); return s; }

  var list, slots, current = 'all', pastOpen = false, showAll = false;
  var viewDay = root.dataset.day; // yayın akışında gösterilen gün (gün sekmeleri); "Sıradaki maçlar" hep bugün
  var progBox = $('#show-programs'), countEl = $('#akis-count'), emptyEl = $('#akis-empty'), pastBtn = $('#past-btn'), moreBtn = $('#more-btn');

  function collect() {
    list = $('#akis-list');
    slots = $$('.slot', list);
    slots.forEach(function (s, i) { s.style.setProperty('--i', Math.min(i, 24)); });
  }

  function tick() {
    var n = trNow();
    if (n.day !== root.dataset.day) return;
    $('#next-clock').textContent = (SIM ? label(n.day) + ', ' : 'Saat ') + n.hm + ' TSİ';
    if (viewDay !== n.day) { listUI(); return; } // başka gün açıkken bugünün paneline dokunma
    var live = 0;
    slots.forEach(function (s) {
      var st = toMin(s.dataset.start) - (s.dataset.dun ? 1440 : 0), win = s.dataset.kind === 'mac' ? 120 : 30;
      var isLive = n.min >= st && n.min < st + win, isPast = n.min >= st + win;
      s.classList.toggle('is-live', isLive); s.classList.toggle('is-past', isPast);
      var box = s.querySelector('.slot-state'); box.textContent = '';
      if (isLive) { box.appendChild(liveMarker()); if (s.dataset.kind === 'mac') live++; }
    });
    var pick = slots.filter(function (s) { return s.dataset.kind === 'mac' && !s.classList.contains('is-past'); }).slice(0, 4);
    var nl = $('#next-list');
    if (pick.length) { nl.innerHTML = ''; pick.forEach(function (s) { var c = s.cloneNode(true); c.classList.remove('is-more'); c.hidden = false; nl.appendChild(c); }); }
    $('#next-clock').textContent = (SIM ? label(n.day) + ', ' : 'Saat ') + n.hm + ' TSİ';
    $('#live-count').textContent = live ? (live + ' maç şu an yayında') : (pick.length ? 'Şu an yayında maç yok' : 'Günün maçları sona erdi');
    listUI();
  }

  /* biten yayınlar + "tümünü göster" */
  function listUI() {
    var showP = progBox.checked;
    var past = slots.filter(function (s) { return s.classList.contains('is-past') && !s.hidden && (s.dataset.kind === 'mac' || showP); }).length;
    if (pastBtn) {
      pastBtn.hidden = past === 0;
      pastBtn.textContent = pastOpen ? 'Biten yayınları gizle' : ('Biten ' + past + ' yayını göster');
    }
    list.classList.toggle('hide-past', !pastOpen);
    var vis = slots.filter(function (s) {
      return !s.hidden && (showP || s.dataset.kind === 'mac') && (pastOpen || !s.classList.contains('is-past'));
    });
    slots.forEach(function (s) { s.classList.remove('is-more'); });
    if (!showAll) vis.slice(LIMIT).forEach(function (s) { s.classList.add('is-more'); });
    if (moreBtn) {
      moreBtn.hidden = vis.length <= LIMIT;
      moreBtn.textContent = showAll ? 'Daha az göster' : ('Tüm ' + vis.length + ' yayını göster');
      moreBtn.setAttribute('aria-expanded', showAll);
    }
  }

  function apply() {
    var showP = progBox.checked, c = 0;
    list.classList.toggle('hide-programs', !showP);
    slots.forEach(function (s) {
      var ok = current === 'all' || (' ' + s.dataset.ch + ' ').indexOf(' ' + current + ' ') > -1;
      s.hidden = !ok; if (ok && (showP || s.dataset.kind === 'mac')) c++;
    });
    countEl.textContent = c + (showP ? ' yayın' : ' maç');
    emptyEl.classList.toggle('show', c === 0 && slots.length > 0);
    listUI();
  }

  function bindFilters() {
    var chips = $$('.filters .chip');
    chips.forEach(function (b) {
      b.addEventListener('click', function () {
        chips.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        current = b.dataset.filter; apply();
      });
    });
  }

  /* ---------- gün sekmeleri: bugün + önümüzdeki 5 gün ---------- */
  var SHORT = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
  var dayCache = {}, dayReq = 0;
  function isoOf(ymd) { return ymd.slice(0, 4) + '-' + ymd.slice(4, 6) + '-' + ymd.slice(6, 8); }
  function addDays(iso, k) { var d = new Date(Date.UTC(+iso.slice(0, 4), +iso.slice(5, 7) - 1, +iso.slice(8, 10)) + k * 864e5); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); }
  function dayWord(iso) {
    var today = root.dataset.day;
    if (iso === today) return 'Bugün';
    if (iso === addDays(today, 1)) return 'Yarın';
    return weekday(iso);
  }
  function heading(iso) {
    var w = dayWord(iso);
    return (w === 'Bugün' || w === 'Yarın' ? w : label(iso) + ' ' + w) + ' hangi maç, hangi kanalda?';
  }
  function dayTabs(days) {
    var box = $('#akis-days'); if (!box || !CFG.dayUrl || !window.fetch) return;
    var today = root.dataset.day;
    var list = (days || CFG.days || []).map(isoOf).filter(function (d) { return d >= today; });
    if (list.indexOf(today) < 0) list.unshift(today);
    list.sort(); list = list.slice(0, 6);
    if (list.length < 2) { box.hidden = true; return; }
    box.innerHTML = list.map(function (d) {
      return '<button type="button" class="day" data-day="' + d + '" aria-pressed="' + (d === viewDay) + '"><b>' + dayWord(d) + '</b><small>' + (+d.slice(8, 10)) + ' ' + SHORT[+d.slice(5, 7) - 1] + '</small></button>';
    }).join('');
    box.hidden = false;
    $$('.day', box).forEach(function (b) { b.addEventListener('click', function () { showDay(b.dataset.day); }); });
  }
  function renderDay(iso, j) {
    viewDay = iso;
    $$('#akis-days .day').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.day === iso); });
    var h = $('#akis-h'); if (h) h.textContent = heading(iso);
    var dl = $('#cmi-day-label'); if (dl) dl.textContent = label(iso);
    $('#akis-list').innerHTML = j.schedule || '';
    $('.filters').innerHTML = j.filters || '';
    var ne = $('#akis-nodata');
    if (!j.schedule && !ne) { ne = document.createElement('p'); ne.id = 'akis-nodata'; ne.className = 'empty show'; emptyEl.parentNode.insertBefore(ne, emptyEl); }
    if (ne) { if (j.schedule) ne.parentNode.removeChild(ne); else ne.textContent = label(iso) + ' için yayın akışı henüz yayımlanmadı.'; }
    // seçili kanal o günde de varsa koru
    var keep = $('.filters .chip[data-filter="' + current + '"]');
    if (!keep) current = 'all';
    $$('.filters .chip').forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.filter === current); });
    pastOpen = false; showAll = false;
    collect(); bindFilters();
    if (iso !== trNow().day) slots.forEach(function (s) { s.classList.remove('is-live', 'is-past'); s.querySelector('.slot-state').textContent = ''; });
    apply(); tick();
    $('#akis-list').removeAttribute('aria-busy');
  }
  function showDay(iso) {
    if (iso === viewDay) return;
    if (dayCache[iso]) { renderDay(iso, dayCache[iso]); return; }
    var req = ++dayReq, l = $('#akis-list');
    l.setAttribute('aria-busy', 'true');
    fetch(CFG.dayUrl.replace('{gun}', iso.replace(/-/g, '')), { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (req !== dayReq) return; // kullanıcı bu arada başka güne bastı
        j = j && j.day && isoOf(j.day) === iso ? j : { schedule: '', filters: '' };
        dayCache[iso] = { schedule: j.schedule || '', filters: j.filters || '' };
        renderDay(iso, dayCache[iso]);
      })
      .catch(function () { if (req === dayReq) l.removeAttribute('aria-busy'); });
  }
  function rememberToday() {
    dayCache = {};
    dayCache[root.dataset.day] = { schedule: $('#akis-list').innerHTML, filters: $('.filters').innerHTML };
  }

  progBox.addEventListener('change', apply);
  if (pastBtn) {
    list = $('#akis-list');
    list.parentNode.insertBefore(pastBtn, list);
    pastBtn.addEventListener('click', function () { pastOpen = !pastOpen; listUI(); });
  }
  if (moreBtn) moreBtn.addEventListener('click', function () {
    showAll = !showAll; listUI();
    if (!showAll) list.scrollIntoView({ block: 'nearest' });
  });

  /* ---------- oynatıcı ---------- */
  var player = $('#player'), np = $('#now-playing');
  function mount(src, lbl) {
    player.innerHTML = '<iframe src="' + src + '" title="' + lbl.replace(/"/g, '&quot;') + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
    np.innerHTML = 'Oynatılıyor: <strong></strong>'; np.querySelector('strong').textContent = lbl;
  }
  function mark(id, src) {
    $$('#vlist a').forEach(function (a) { if (a.dataset.yt === id) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    $$('.src-btns .chip').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.src === src); });
  }
  function playVid(id, lbl, src) { if (!id) return; mount('https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0', lbl); mark(id, src || null); }
  var poster = $('#poster');
  function posterLabel() { return poster.querySelector('.p-title').textContent; }
  if (poster) poster.addEventListener('click', function () { playVid(poster.dataset.yt, posterLabel(), poster.dataset.kind); });
  var liveChip = $('.src-btns [data-src="live"]');
  $$('.src-btns .chip').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.dataset.src === 'live') playVid(b.dataset.yt, 'S Sport Plus YouTube canlı yayını', 'live');
      else playVid(b.dataset.yt, 'Son canlı yayın: ' + (b.dataset.title || ''), 'last');
    });
  });
  /* Kanal şu an canlı mı? Sayfa CDN'de bayat kalsa da bu küçük istek güncel durumu getirir. */
  function setLive(id, title) {
    if (liveChip) { liveChip.dataset.yt = id || ''; liveChip.hidden = !id; }
    if (!poster || player.querySelector('iframe') || poster.dataset.kind === 'fixed') return;
    var last = $('.src-btns [data-src="last"]');
    if (id) {
      poster.dataset.yt = id; poster.dataset.kind = 'live';
      poster.querySelector('.p-badge').textContent = 'Şu an canlı';
      poster.querySelector('.p-title').textContent = 'S Sport Plus YouTube canlı yayını';
      poster.querySelector('.p-sub').textContent = title || '';
    } else if (poster.dataset.kind === 'live' && last) {
      poster.dataset.yt = last.dataset.yt; poster.dataset.kind = 'last';
      poster.querySelector('.p-badge').textContent = 'Son canlı yayın';
      poster.querySelector('.p-title').textContent = last.dataset.title || '';
      poster.querySelector('.p-sub').textContent = 'Kanal şu an canlı yayında değil.';
    } else return;
    poster.querySelector('img').src = 'https://i.ytimg.com/vi/' + encodeURIComponent(poster.dataset.yt) + '/hqdefault.jpg';
    poster.setAttribute('aria-label', 'Videoyu oynat: ' + posterLabel());
  }
  if (CFG.liveUrl && !SIM && window.fetch) {
    fetch(CFG.liveUrl, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) { if (j && typeof j.id === 'string' && /^[A-Za-z0-9_-]{0,11}$/.test(j.id)) setLive(j.id, j.title); })
      .catch(function () {});
  }
  function bindVideos() {
    $$('#vlist a').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return; e.preventDefault();
        playVid(a.dataset.yt, a.dataset.title);
        if (window.matchMedia('(max-width:980px)').matches) player.scrollIntoView({ block: 'center', behavior: 'smooth' });
      });
    });
  }
  var seg = $$('.seg .chip');
  seg.forEach(function (b) {
    b.addEventListener('click', function () {
      seg.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      $$('.vid').forEach(function (v) { v.hidden = !(b.dataset.branch === 'all' || v.dataset.branch === b.dataset.branch); });
    });
  });

  /* ---------- başka günün verisini yükle (eski önbellek ya da simülasyon) ---------- */
  function countLine(nMatch, iso) {
    if (!nMatch) return 'canlı maçlar ve spor kanalları';
    return (iso === trNow().day ? 'bugün' : label(iso)) + ' ' + nMatch + ' canlı maç';
  }
  function swap(j, iso) {
    root.dataset.day = iso;
    $('#akis-list').innerHTML = j.schedule || '';
    $('#next-list').innerHTML = j.next || '';
    $('.filters').innerHTML = j.filters || '';
    $('.ch-list').innerHTML = j.guide || '';
    if (j.videos) { $('#vlist').innerHTML = j.videos; bindVideos(); }
    var dl = $('#cmi-day-label'); if (dl) dl.textContent = label(iso);
    var cl = $('#cmi-count-line'); if (cl) cl.textContent = countLine(j.n_match, iso);
    $$('.empty.show:not(#akis-empty)').forEach(function (e) { e.classList.remove('show'); });
    var ne = $('#akis-nodata');
    if (!j.schedule && !ne) { ne = document.createElement('p'); ne.id = 'akis-nodata'; ne.className = 'empty show'; ne.textContent = label(iso) + ' için yayın akışı henüz yayımlanmadı.'; emptyEl.parentNode.insertBefore(ne, emptyEl); }
    if (j.schedule && ne) ne.parentNode.removeChild(ne);
    current = 'all'; viewDay = iso;
    var h = $('#akis-h'); if (h) h.textContent = heading(iso);
    collect(); bindFilters(); apply(); tick();
    rememberToday(); dayTabs(j.days);
  }
  function loadDay(iso, strict) {
    var ymd = iso.replace(/-/g, '');
    var url = (CFG.dayUrl && SIM) ? CFG.dayUrl.replace('{gun}', ymd) : CFG.rest;
    if (!url || !window.fetch) return;
    fetch(url, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
      if (!j || !j.day) { if (SIM) swap({}, iso); return; }
      var got = j.day.slice(0, 4) + '-' + j.day.slice(4, 6) + '-' + j.day.slice(6, 8);
      if (strict && got !== iso) return; // sunucu da güncel değilse dokunma
      swap(j, got);
    }).catch(function () { if (SIM) swap({}, iso); });
  }
  function refreshIfStale() {
    var n = trNow();
    if (n.day !== root.dataset.day) loadDay(n.day, !SIM);
  }

  /* ---------- simülasyon çubuğu ---------- */
  function simBar() {
    if (!SIM && !CFG.simUI) return;
    var real = realNow();
    var days = (CFG.days || []).map(function (d) { return d.slice(0, 4) + '-' + d.slice(4, 6) + '-' + d.slice(6, 8); });
    if (!days.length) {
      var t = Date.UTC(+real.day.slice(0, 4), +real.day.slice(5, 7) - 1, +real.day.slice(8, 10));
      for (var i = 0; i < 7; i++) { var dd = new Date(t + i * 864e5); days.push(dd.getUTCFullYear() + '-' + pad(dd.getUTCMonth() + 1) + '-' + pad(dd.getUTCDate())); }
    }
    var cur = SIM ? SIM.day : real.day;
    if (days.indexOf(cur) < 0) { days.push(cur); days.sort(); }
    var curHm = SIM ? pad(Math.floor(SIM.min / 60)) + ':' + pad(SIM.min % 60) : real.hm;
    var bar = document.createElement('div');
    bar.className = 'sim' + (SIM ? ' on' : '');
    bar.setAttribute('role', 'region'); bar.setAttribute('aria-label', 'Simülasyon');
    var opts = days.map(function (d) {
      return '<option value="' + d + '"' + (d === cur ? ' selected' : '') + '>' + label(d) + ' ' + weekday(d) + (d === real.day ? ' (bugün)' : '') + '</option>';
    }).join('');
    var curQ = curHm.slice(0, 3) + pad(Math.floor(+curHm.slice(3) / 15) * 15), hours = '';
    for (var h = 0; h < 24; h++) for (var mm = 0; mm < 60; mm += 15) {
      var v = pad(h) + ':' + pad(mm); hours += '<option' + (v === curQ ? ' selected' : '') + '>' + v + '</option>';
    }
    var ti = days.indexOf(real.day), tomorrow = ti > -1 ? days[ti + 1] : null;
    bar.innerHTML = '<div class="wrap">'
      + (SIM ? '<span><b>Simülasyon:</b> sayfa <b>' + label(SIM.day) + ' ' + weekday(SIM.day) + ', ' + curHm + '</b> anındaymış gibi gösteriliyor.</span>'
             : '<span><b>Simülasyon</b> · sayfayı başka bir gün ve saatte görün:</span>')
      + '<form><label class="sr-only" for="sim-gun">Gün</label><select id="sim-gun" name="gun">' + opts + '</select>'
      + '<label class="sr-only" for="sim-saat">Saat</label><select id="sim-saat" name="saat">' + hours + '</select>'
      + '<button type="submit">Göster</button>'
      + (tomorrow ? '<button type="button" class="quick" data-q="' + tomorrow + 'T20:00">Yarın 20:00</button>' : '')
      + '</form>'
      + (SIM ? '<a class="sim-real">Gerçek zamana dön</a>' : '')
      + '</div>';
    root.insertBefore(bar, root.firstChild);
    var back = bar.querySelector('.sim-real'); if (back) back.href = location.pathname; // DOM özelliği: HTML'e ham metin yazılmaz
    function go(v) { var p = new URLSearchParams(location.search); p.set('simule', v); location.search = p.toString(); }
    bar.querySelector('form').addEventListener('submit', function (e) { e.preventDefault(); go(this.gun.value + 'T' + (this.saat.value || '12:00')); });
    var q = bar.querySelector('.quick'); if (q) q.addEventListener('click', function () { go(q.dataset.q); });
  }

  simBar();
  collect(); bindFilters(); bindVideos(); apply(); tick(); rememberToday(); dayTabs(); refreshIfStale();
  setInterval(function () { tick(); if (!SIM) refreshIfStale(); }, 60000);
})();
