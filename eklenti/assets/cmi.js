/* S Sport Plus – Canlı Maç İzle
 * - Saate göre "Yayında / Bitti" durumları (Europe/Istanbul)
 * - Sayfa önbellekten eski bir günle gelirse güncel bölümleri REST'ten çeker
 * - Kanal filtresi, program/biten yayın göster-gizle, YouTube oynatıcı
 */
(function () {
  var root = document.querySelector('main.cmi');
  if (!root) return;
  root.classList.add('is-js');
  var CFG = window.SSP_CMI || {};
  var CHANNEL_ID = CFG.channel || 'UCCUP-lWggERaEFd0qFPI7JA';
  var $ = function (s, c) { return (c || root).querySelector(s); };
  var $$ = function (s, c) { return [].slice.call((c || root).querySelectorAll(s)); };

  /* ---------- saat ---------- */
  function trNow() {
    var p = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
    var o = {}; p.forEach(function (x) { o[x.type] = x.value; });
    return { day: o.year + '-' + o.month + '-' + o.day, min: (+o.hour) * 60 + (+o.minute), hm: o.hour + ':' + o.minute };
  }
  function toMin(s) { var a = s.split(':'); return (+a[0]) * 60 + (+a[1]); }
  function liveMarker() { var s = document.createElement('span'); s.className = 'onair'; s.textContent = 'Yayında'; s.setAttribute('aria-label', 'Şu an yayında'); return s; }

  var list, slots, current = 'all', pastOpen = false;
  var progBox = $('#show-programs'), countEl = $('#akis-count'), emptyEl = $('#akis-empty'), pastBtn = $('#past-btn');

  function collect() {
    list = $('#akis-list');
    slots = $$('.slot', list);
    slots.forEach(function (s, i) { s.style.setProperty('--i', Math.min(i, 24)); });
  }

  function tick() {
    var n = trNow();
    if (n.day !== root.dataset.day) return;
    var live = 0;
    slots.forEach(function (s) {
      var st = toMin(s.dataset.start), win = s.dataset.kind === 'mac' ? 120 : 30;
      var isLive = n.min >= st && n.min < st + win, isPast = n.min >= st + win;
      s.classList.toggle('is-live', isLive); s.classList.toggle('is-past', isPast);
      var box = s.querySelector('.slot-state'); box.textContent = '';
      if (isLive) { box.appendChild(liveMarker()); if (s.dataset.kind === 'mac') live++; }
    });
    var pick = slots.filter(function (s) { return s.dataset.kind === 'mac' && !s.classList.contains('is-past'); }).slice(0, 4);
    var nl = $('#next-list');
    if (pick.length) { nl.innerHTML = ''; pick.forEach(function (s) { nl.appendChild(s.cloneNode(true)); }); }
    $('#next-clock').textContent = 'Saat ' + n.hm + ' TSİ';
    $('#live-count').textContent = live ? (live + ' maç şu an yayında') : (pick.length ? 'Şu an yayında maç yok' : 'Bugünün maçları sona erdi');
    pastUI();
  }

  function pastUI() {
    if (!pastBtn) return;
    var hideP = list.classList.contains('hide-programs');
    var n = slots.filter(function (s) { return s.classList.contains('is-past') && !s.hidden && (s.dataset.kind === 'mac' || !hideP); }).length;
    pastBtn.hidden = n === 0;
    pastBtn.textContent = pastOpen ? 'Biten yayınları gizle' : ('Biten ' + n + ' yayını göster');
    list.classList.toggle('hide-past', !pastOpen);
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
    pastUI();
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

  progBox.addEventListener('change', apply);
  if (pastBtn) {
    list = $('#akis-list');
    list.parentNode.insertBefore(pastBtn, list);
    pastBtn.addEventListener('click', function () { pastOpen = !pastOpen; pastUI(); });
  }

  /* ---------- oynatıcı ---------- */
  var player = $('#player'), np = $('#now-playing');
  function mount(src, label) {
    player.innerHTML = '<iframe src="' + src + '" title="' + label.replace(/"/g, '&quot;') + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
    np.innerHTML = 'Oynatılıyor: <strong></strong>'; np.querySelector('strong').textContent = label;
  }
  function mark(id, src) {
    $$('#vlist a').forEach(function (a) { if (a.dataset.yt === id) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    $$('.src-btns .chip').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.src === src); });
  }
  function playLive() { mount('https://www.youtube.com/embed/live_stream?channel=' + encodeURIComponent(CHANNEL_ID) + '&autoplay=1', 'S Sport Plus YouTube canlı yayını'); mark(null, 'live'); }
  function playVid(id, label, src) { mount('https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0', label); mark(id, src || null); }
  var poster = $('#poster'); if (poster) poster.addEventListener('click', playLive);
  $$('.src-btns .chip').forEach(function (b) {
    b.addEventListener('click', function () { if (b.dataset.src === 'live') playLive(); else playVid(b.dataset.yt, 'Son canlı yayın', 'last'); });
  });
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

  /* ---------- mobil alt CTA ---------- */
  var dock = $('#dock'), heroCta = $('#hero-cta'), plans = $('#paketler');
  if (dock && heroCta && plans && 'IntersectionObserver' in window) {
    var heroOut = false, plansIn = false;
    var upd = function () { dock.classList.toggle('show', heroOut && !plansIn); };
    new IntersectionObserver(function (e) { heroOut = !e[0].isIntersecting && e[0].boundingClientRect.top < 0; upd(); }).observe(heroCta);
    new IntersectionObserver(function (e) { plansIn = e[0].isIntersecting; upd(); }, { threshold: .15 }).observe(plans);
  }

  /* ---------- önbellekten eski gün geldiyse tazele ---------- */
  var MONTHS = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  function refreshIfStale() {
    var n = trNow();
    if (n.day === root.dataset.day || !CFG.rest || !window.fetch) return;
    fetch(CFG.rest, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
      if (!j || !j.day) return;
      var iso = j.day.slice(0, 4) + '-' + j.day.slice(4, 6) + '-' + j.day.slice(6, 8);
      if (iso !== n.day) return; // sunucu da güncel değilse dokunma
      root.dataset.day = iso;
      $('#akis-list').innerHTML = j.schedule;
      $('#next-list').innerHTML = j.next;
      $('.filters').innerHTML = j.filters;
      $('.ch-list').innerHTML = j.guide;
      if (j.videos) { $('#vlist').innerHTML = j.videos; bindVideos(); }
      var label = (+iso.slice(8, 10)) + ' ' + MONTHS[+iso.slice(5, 7) - 1];
      var dl = $('#cmi-day-label'); if (dl) dl.textContent = label;
      var cl = $('#cmi-count-line'); if (cl) cl.textContent = j.n_match ? ('bugün ' + j.n_match + ' canlı maç') : 'TRT Spor, S Sport ve fazlası';
      current = 'all'; collect(); bindFilters(); apply(); tick();
    }).catch(function () {});
  }

  collect(); bindFilters(); bindVideos(); apply(); tick(); refreshIfStale();
  setInterval(function () { tick(); refreshIfStale(); }, 60000);
})();
