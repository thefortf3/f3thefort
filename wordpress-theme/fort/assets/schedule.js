/* The Schedule page (page-schedule.php): the map beside the list, day tabs that switch in place,
   the 1st/2nd/3rd F filter, rows that open to the details (one at a time, with their pin
   highlighted), and "Closest to me". Without this the day tabs are plain links and the list works;
   the pins come from the #fort-map-data JSON. Your location stays in the browser: it's only used
   to sort the list. */
(function () {
  'use strict';
  var root = document.querySelector('.fort-sch');
  var dataEl = document.getElementById('fort-map-data');
  if (!root || !dataEl) return;
  var data = JSON.parse(dataEl.textContent);
  var mapEl = document.getElementById('fort-map');
  var mapCol = root.querySelector('.fort-loc__mapcol');
  var body = root.querySelector('.fort-loc__body');
  var kindsEl = root.querySelector('.fort-sch__kinds');
  var nearBtn = root.querySelector('.fort-loc__near');
  var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var wide = window.matchMedia('(min-width: 901px)');
  var KEYS = { any: 'any', 1: 'mon', 2: 'tue', 3: 'wed', 4: 'thu', 5: 'fri', 6: 'sat', 7: 'sun' };
  var sites = {};
  data.sites.forEach(function (s) { sites[s.id] = s; });
  var cur = root.querySelector('.fort-sch__days .is-current');
  var state = { day: cur ? cur.dataset.day : 'any', kind: '', me: null, site: null };
  var map = null;
  var markers = {};
  var meMarker = null;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function miles(a, b) {
    var r = Math.PI / 180;
    var h = Math.pow(Math.sin((b[0] - a[0]) * r / 2), 2) +
      Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.pow(Math.sin((b[1] - a[1]) * r / 2), 2);
    return 3958.8 * 2 * Math.asin(Math.min(1, Math.sqrt(h)));
  }
  function section() { return root.querySelector('.fort-sch__day[data-day="' + state.day + '"]'); }
  function rowsOf(el) { return Array.prototype.slice.call(el.querySelectorAll('.fort-sch__row')); }

  // The AOs at a place on the chosen day (for Any day: each AO once, with its days).
  function aosAt(s) {
    var list = [];
    var seen = {};
    (state.day === 'any' ? Object.keys(s.days) : [state.day]).forEach(function (d) {
      (s.days[d] || []).forEach(function (w) {
        if (state.kind && w.kind !== state.kind) return;
        if (seen[w.ao]) { seen[w.ao].days.push(w.day); return; }
        seen[w.ao] = { time: w.time, ao: w.ao, kind: w.kind, days: [w.day] };
        list.push(seen[w.ao]);
      });
    });
    return list.sort(function (a, b) { return a.time < b.time ? -1 : a.time > b.time ? 1 : 0; });
  }

  // ── Map ──
  var TAGS_FROM = 13.5; // zoomed out further than this, pins are dots (times would overlap)

  function pinHtml(ws) {
    var more = ws.length > 1 ? '<span class="fort-pin__more">+' + (ws.length - 1) + '</span>' : '';
    return '<span class="fort-pin__dot">' + (ws.length > 1 ? ws.length : '') + '</span>' +
      '<span class="fort-pin__tag">' + esc(ws[0].time) + more + '</span>';
  }
  function popupHtml(s, ws) {
    return '<div class="fort-pop"><p class="fort-pop__venue">' + esc(s.venue) + '</p><ul class="fort-pop__list">' +
      ws.map(function (w) {
        return '<li><span class="fort-pop__when">' + (state.day === 'any' ? esc(w.days.join(' · ')) + ' ' : '') + esc(w.time) + '</span> ' + esc(w.ao) + '</li>';
      }).join('') +
      '</ul><p class="fort-pop__links"><a href="https://www.google.com/maps/dir/?api=1&amp;destination=' + s.lat + ',' + s.lng + '" target="_blank" rel="noopener">Directions ↗</a>' +
      '<a href="#" class="fort-pop__details" data-site="' + esc(s.id) + '">Details ↓</a></p></div>';
  }
  function initMap() {
    if (typeof L === 'undefined') return;
    map = L.map(mapEl, { scrollWheelZoom: false, zoomSnap: 0.5 });
    map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      className: 'fort-map-tiles',
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    map.on('focus click', function () { map.scrollWheelZoom.enable(); });
    map.on('blur mouseout', function () { map.scrollWheelZoom.disable(); });
    map.on('zoomend', function () { mapEl.classList.toggle('is-far', map.getZoom() < TAGS_FROM); });
    data.sites.forEach(function (s) {
      var m = L.marker([s.lat, s.lng], { title: s.venue, alt: s.venue, riseOnHover: true, icon: L.divIcon({ className: 'fort-pin', html: '', iconSize: [0, 0] }) });
      m.on('click', function () { fromPin(s.id); });
      m.bindPopup('', { maxWidth: 300, minWidth: 210, autoPanPadding: [24, 24] });
      markers[s.id] = m;
    });
    mapEl.addEventListener('click', function (e) {
      var a = e.target.closest('.fort-pop__details');
      if (!a) return;
      e.preventDefault();
      openSite(a.dataset.site, true);
    });
  }
  function draw(refit) {
    if (!map) return;
    var pts = [];
    data.sites.forEach(function (s) {
      var m = markers[s.id];
      var ws = aosAt(s);
      if (!ws.length) { m.remove(); return; }
      var first = ws.some(function (w) { return w.kind === '1st'; });
      m.setIcon(L.divIcon({ className: 'fort-pin' + (first ? '' : ' is-other') + (state.site === s.id ? ' is-selected' : ''), html: pinHtml(ws), iconSize: [0, 0], iconAnchor: [0, 0], popupAnchor: [0, -34] }));
      m.setPopupContent(popupHtml(s, ws));
      if (!map.hasLayer(m)) m.addTo(map);
      // Frame the region, not the odd AO well outside it (it's still pinned).
      if (!data.center || miles(data.center, [s.lat, s.lng]) < 18) pts.push([s.lat, s.lng]);
    });
    if (refit) {
      if (state.me) {
        pts.sort(function (a, b) { return miles(state.me, a) - miles(state.me, b); });
        pts = pts.slice(0, 4).concat([state.me]);
      }
      if (!pts.length && data.center) pts = [data.center];
      if (pts.length) map.fitBounds(pts, { padding: [40, 40], maxZoom: 14, animate: !still });
    }
  }
  function mark(id) {
    state.site = id;
    Object.keys(markers).forEach(function (k) {
      var el = markers[k].getElement();
      if (el) el.classList.toggle('is-selected', k === id);
      markers[k].setZIndexOffset(k === id ? 1000 : 0);
    });
  }

  // ── Rows ──
  function openSite(id, scroll) {
    var row = rowsOf(section()).filter(function (r) { return r.dataset.site === id && !r.hidden; })[0];
    if (!row) return;
    row.open = true;
    if (scroll) row.scrollIntoView({ behavior: still ? 'auto' : 'smooth', block: 'nearest' });
  }
  function fromPin(id) {
    mark(id);
    openSite(id, wide.matches);
  }
  root.addEventListener('toggle', function (e) {
    var row = e.target;
    if (!row.classList || !row.classList.contains('fort-sch__row') || !row.open) return;
    rowsOf(root).forEach(function (r) { if (r !== row) r.open = false; }); // one open at a time
    var s = sites[row.dataset.site];
    if (!s) return;
    mark(s.id);
    // Keep the day's overview: only bring the pin into view if it's near or past the edge.
    if (map && !map.getBounds().pad(-0.1).contains([s.lat, s.lng])) map.panTo([s.lat, s.lng], { animate: !still });
  }, true);

  // ── Day, kind, distance ──
  function apply(refit) {
    var d = section();
    var shown = 0;
    rowsOf(d).forEach(function (r) {
      var on = !state.kind || r.dataset.kind === state.kind;
      r.hidden = !on;
      if (!on) r.open = false;
      if (on) shown++;
    });
    d.querySelectorAll('.fort-sch__group').forEach(function (g) { g.hidden = !g.querySelector('.fort-sch__row:not([hidden])'); });
    var total = rowsOf(d).length;
    var f = d.querySelector('.fort-sch__filtered');
    if (f) f.hidden = !(total && !shown);
    var c = d.querySelector('.fort-sch__count');
    if (c) c.textContent = total ? shown + (shown === 1 ? ' workout' : ' workouts') : '';
    // A day with nothing meeting (or no map library): no map, just the list.
    var was = mapCol.hidden;
    mapCol.hidden = !total || !map;
    body.classList.toggle('is-nomap', mapCol.hidden);
    if (was && total && map) { map.invalidateSize(); refit = true; }
    sortByDistance(d);
    draw(refit);
  }
  function showDay(day) {
    state.day = String(day);
    root.querySelectorAll('.fort-sch__days a').forEach(function (b) {
      var on = b.dataset.day === state.day;
      b.classList.toggle('is-current', on);
      if (on) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current');
    });
    root.querySelectorAll('.fort-sch__day').forEach(function (s) { s.hidden = s.dataset.day !== state.day; });
    rowsOf(root).forEach(function (r) { r.open = false; });
    mark(null);
    if (map) map.closePopup();
    var u = new URL(location.href);
    if (KEYS[state.day] === root.dataset.open) u.searchParams.delete('on'); else u.searchParams.set('on', KEYS[state.day]);
    history.replaceState(null, '', u);
    apply(true);
  }
  function sortByDistance(d) {
    var dist = function (el) { var s = sites[el.dataset.site]; return s && state.me ? miles(state.me, [s.lat, s.lng]) : Infinity; };
    d.querySelectorAll('.fort-sch__rows').forEach(function (box) {
      var items = Array.prototype.slice.call(box.children);
      items.forEach(function (el, i) { if (el.dataset.order == null) el.dataset.order = i; });
      items.sort(function (a, b) { return state.me ? dist(a) - dist(b) || a.dataset.order - b.dataset.order : a.dataset.order - b.dataset.order; });
      items.forEach(function (el) { box.appendChild(el); });
    });
    d.querySelectorAll('.fort-sch__row').forEach(function (el) {
      var out = el.querySelector('.fort-sch__dist');
      var m = dist(el);
      if (out) out.textContent = state.me && isFinite(m) ? (m < 10 ? m.toFixed(1) : Math.round(m)) + ' mi' : '';
    });
  }

  root.addEventListener('click', function (e) {
    var a = e.target.closest('.fort-sch__days a, .fort-sch__jump');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    e.preventDefault();
    showDay(a.dataset.day);
  });
  kindsEl.hidden = false;
  kindsEl.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    state.kind = b.dataset.kind;
    kindsEl.querySelectorAll('button').forEach(function (x) {
      x.classList.toggle('is-current', x === b);
      x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
    });
    apply(true);
  });
  if ('geolocation' in navigator) {
    nearBtn.hidden = false;
    nearBtn.addEventListener('click', function () {
      if (state.me) {
        state.me = null;
        if (meMarker) meMarker.remove();
        nearBtn.setAttribute('aria-pressed', 'false');
        apply(true);
        return;
      }
      nearBtn.classList.add('is-busy');
      navigator.geolocation.getCurrentPosition(function (p) {
        nearBtn.classList.remove('is-busy');
        state.me = [p.coords.latitude, p.coords.longitude];
        nearBtn.setAttribute('aria-pressed', 'true');
        if (map) {
          if (meMarker) meMarker.remove();
          meMarker = L.circleMarker(state.me, { radius: 7, weight: 3, className: 'fort-me', interactive: false }).addTo(map);
        }
        apply(true);
      }, function () { nearBtn.classList.remove('is-busy'); }, { timeout: 10000, maximumAge: 300000 });
    });
  }

  initMap();
  apply(true);
})();
