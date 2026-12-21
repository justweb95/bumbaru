/* Bumbaru 3D: trkačka staza u ramu (tip „staza”, includes/staze.php).
   BumbaruStaze.svg(stanje, staza, opcije) crta A4 podlogu (210 × 297 mm) kao SVG:
   - na strani proizvoda (opcije.ram): gotov ram, bela podloga sa infrastrukturom oko staze i 3D staza preko nje
     (bela osnova, staza u bojama sektora, kružići krivina, pločice sektora, pit-lejn sa PIT IN / PIT OUT, start/cilj);
   - na strani „Štampaj podlogu A4” u administraciji (opcije.stampa): samo papir, sa isprekidanim oznakama gde se lepe
     3D delovi (kupac to ne vidi).
   Podaci staze su u assets/staze/<id>.json (mapa iz OpenStreetMap-a, staza, krivine, sektori, pit, podaci o trkama).
   Na strani proizvoda: izbor staze, podloge, jezika i posvete menja pregled odmah; dugmad strane šalju izbor kao
   jednu stavku (bu_json), kao kod CS2 mape. */
(function () {
  'use strict';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var F_NASLOV = "Montserrat, Geologica, 'Arial Black', Arial, sans-serif";
  var F_TEKST = "Geologica, Montserrat, Arial, sans-serif";
  var SEK = ['#B3312A', '#2F6DB5', '#F2C230']; // crvena, plava, žuta (boje filamenta sa sajta)
  var boja = function (n) { return SEK[((n || 1) - 1) % 3]; }; // 4. sektor (MotoGP) je opet crven
  var uid = 0;
  var MS = { g: 'fill:#f3f3f2', f: 'fill:#ebebea', Z: 'fill:#f2f1ee', A: 'fill:#efefef', p: 'fill:#ededed', w: 'fill:#e6ecef', W: 'fill:none;stroke:#cfdadf;stroke-width:.6', b: 'fill:#dcdcdc', S: 'fill:none;stroke:#d2d2d2;stroke-width:.55', M: 'fill:none;stroke:#c2c2c2;stroke-width:1.3', R: 'fill:none;stroke:#cdcdcd;stroke-width:.9' };
  var RED = ['g', 'f', 'Z', 'A', 'p', 'w', 'W', 'b', 'S', 'M', 'R'];
  var T = {
    sr: {
      sek: 'SEKTOR', pob: 'POSLEDNJI POBEDNICI', rek: 'REKORDI', rr: 'Rekord kruga u trci', rq: 'Najbrži krug, kvalifikacije',
      info: function (F) { var z = function (n, d) { return n.toFixed(d).replace('.', ','); }; return [['Dužina staze', z(F.len, 3) + ' km'], ['Broj krivina', F.turns], ['Broj krugova', F.laps], ['Distanca trke', z(F.dist, 1) + ' km'], ['Prva trka', F.first + '.'], ['Održano trka', F.n]]; }
    },
    en: {
      sek: 'SECTOR', pob: 'RECENT WINNERS', rek: 'RECORDS', rr: 'Race lap record', rq: 'Fastest qualifying lap',
      info: function (F) { return [['Circuit length', F.len.toFixed(3) + ' km'], ['Turns', F.turns], ['Laps', F.laps], ['Race distance', F.dist.toFixed(1) + ' km'], ['First race', F.first], ['Races held', F.n]]; }
    }
  };
  var txt = function (x, y, s, attrs) { return '<text x="' + x + '" y="' + y + '" ' + attrs + '>' + s + '</text>'; };

  /** 3D delovi (pregled) ili isprekidane oznake za lepljenje (štampa). */
  function staza3d(D, L, o) {
    var s = '', sf = D.sf;
    if (o.stampa) {
      if (!o.oznake) return '';
      var dl = 'stroke="#8c8c8c" stroke-width=".3" stroke-dasharray="1.2 .9"';
      // staza je preča: pit-lejn se crta prvi, pa ga oznaka staze prekriva tamo gde se spajaju (kao i kod 3D delova)
      if (D.pit) {
        s += '<path d="' + D.pit.d + '" fill="none" stroke="#8c8c8c" stroke-width="2.7" stroke-dasharray="1.2 .9"/><path d="' + D.pit.d + '" fill="none" stroke="#fff" stroke-width="2.1"/>';
      }
      s += '<path d="' + D.full + '" fill="none" stroke="#8c8c8c" stroke-width="5.3" stroke-dasharray="1.2 .9" stroke-linejoin="round"/><path d="' + D.full + '" fill="none" stroke="#fff" stroke-width="4.7" stroke-linejoin="round"/>';
      D.sec.forEach(function (d, i) { s += '<path d="' + d + '" fill="none" stroke="' + boja(i + 1) + '" stroke-opacity=".3" stroke-width=".6" stroke-linecap="round"/>'; });
      if (D.pit) {
        D.pit.tags.forEach(function (t) { s += '<rect x="' + (t[0] - 9.5) + '" y="' + (t[1] - 3.5) + '" width="19" height="7" rx="1.4" fill="#fff" ' + dl + '/>' + txt(t[0], t[1] + 0.9, 'PIT ' + t[2], 'text-anchor="middle" font-family="' + F_TEKST + '" font-size="2.4" fill="#9a9a9a"'); });
      }
      D.turns.forEach(function (t) { s += '<circle cx="' + t[0] + '" cy="' + t[1] + '" r="4.5" fill="#fff" ' + dl + '/>' + txt(t[0], t[1] + 0.95, esc(t[2]), 'text-anchor="middle" font-family="' + F_TEKST + '" font-size="2.6" fill="#9a9a9a"'); });
      D.labs.forEach(function (t) { s += '<rect x="' + (t[0] - 13) + '" y="' + (t[1] - 4) + '" width="26" height="8" rx="1.6" fill="#fff" ' + dl + '/>' + txt(t[0], t[1] + 0.9, 'S' + t[2], 'text-anchor="middle" font-family="' + F_TEKST + '" font-size="2.6" fill="#9a9a9a"'); });
      s += '<g transform="translate(' + sf[0] + ' ' + sf[1] + ') rotate(' + sf[2] + ')"><rect x="-.9" y="-2.7" width="1.8" height="5.4" fill="none" ' + dl + '/></g>';
      return s;
    }
    var sh = ' filter="url(#st-sh' + uid + ')"';
    if (D.pit) s += '<g' + sh + '><path d="' + D.pit.d + '" fill="none" stroke="#7d7d7d" stroke-width="3.2" stroke-linejoin="round" stroke-linecap="round"/><path d="' + D.pit.d + '" fill="none" stroke="#fff" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/></g>';
    s += '<g' + sh + '><path d="' + D.full + '" fill="none" stroke="#9a9a9a" stroke-width="5.6" stroke-linejoin="round"/><path d="' + D.full + '" fill="none" stroke="#fff" stroke-width="5" stroke-linejoin="round"/></g>';
    s += '<g' + sh + '>' + D.sec.map(function (d, i) { return '<path d="' + d + '" fill="none" stroke="' + boja(i + 1) + '" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'; }).join('') + '</g>';
    // start/cilj: šahovska polja preko staze
    var ch = '';
    for (var k = 0; k < 6; k++) ch += '<rect x="' + (k % 2 ? 0 : -0.9) + '" y="' + (-2.7 + k * 0.9) + '" width=".9" height=".9" fill="#222"/><rect x="' + (k % 2 ? -0.9 : 0) + '" y="' + (-2.7 + k * 0.9) + '" width=".9" height=".9" fill="#fff"/>';
    s += '<g transform="translate(' + sf[0] + ' ' + sf[1] + ') rotate(' + sf[2] + ')">' + ch + '</g>';
    s += '<g' + sh + '>';
    D.turns.forEach(function (t) {
      s += '<circle cx="' + t[0] + '" cy="' + t[1] + '" r="4.5" fill="#fff" stroke="#9a9a9a" stroke-width=".35"/>'
        + txt(t[0], t[1] + 1.95, esc(t[2]), 'text-anchor="middle" font-family="' + F_NASLOV + '" font-weight="800" font-size="5.5" fill="' + boja(t[3]) + '"');
    });
    D.labs.forEach(function (t) {
      s += '<rect x="' + (t[0] - 13) + '" y="' + (t[1] - 4) + '" width="26" height="8" rx="1.6" fill="#fff" stroke="#9a9a9a" stroke-width=".35"/>'
        + txt(t[0], t[1] + 1.6, L.sek + ' ' + t[2], 'text-anchor="middle" font-family="' + F_NASLOV + '" font-weight="800" font-size="4.3" letter-spacing=".2" fill="' + boja(t[2]) + '" data-fit="23"');
    });
    if (D.pit) D.pit.tags.forEach(function (t) {
      s += '<rect x="' + (t[0] - 9.5) + '" y="' + (t[1] - 3.5) + '" width="19" height="7" rx="1.4" fill="#fff" stroke="#9a9a9a" stroke-width=".35"/>'
        + txt(t[0], t[1] + 1.4, 'PIT ' + t[2], 'text-anchor="middle" font-family="' + F_NASLOV + '" font-weight="800" font-size="3.8" fill="' + boja(t[3]) + '" data-fit="16.5"');
    });
    return s + '</g>';
  }

  /** Donji deo podloge: opšte informacije, pobednici i rekordi ili lična posveta. */
  function dno(st, F, L) {
    var s = '', Y = 258, siva = '#7a7a7a', tam = '#1f1f1f';
    if (st.podloga === 'pobednici') {
      s += txt(22, Y, L.pob, 'font-family="' + F_TEKST + '" font-weight="600" font-size="3.3" letter-spacing=".6" fill="' + siva + '"');
      F.win.forEach(function (w, i) {
        s += txt(22, Y + 7 + i * 6.3, '<tspan font-weight="800">' + esc(w[0]) + '</tspan>  ' + esc(w[1]), 'font-family="' + F_NASLOV + '" font-weight="600" font-size="4.6" fill="' + tam + '" data-fit="82"');
      });
      s += txt(112, Y, L.rek, 'font-family="' + F_TEKST + '" font-weight="600" font-size="3.3" letter-spacing=".6" fill="' + siva + '"');
      [[L.rr, F.lap], [L.rq, F.q]].forEach(function (r, i) {
        s += txt(112, Y + 7 + i * 14, esc(r[0]), 'font-family="' + F_TEKST + '" font-weight="600" font-size="3.1" fill="' + siva + '"');
        s += txt(112, Y + 14 + i * 14, esc(r[1][0]) + ' <tspan font-size="3.9">' + esc(r[1][1]) + ' · ' + esc(r[1][2]) + '</tspan>', 'font-family="' + F_NASLOV + '" font-weight="800" font-size="7" fill="' + tam + '" data-fit="78"');
      });
    } else if (st.podloga === 'posveta') {
      var ime = st.ime || 'Ime', tekst = st.tekst, dat = st.datum;
      s += txt(105, Y + 4, esc(ime), 'text-anchor="middle" font-family="' + F_NASLOV + '" font-weight="800" font-size="11" fill="' + tam + '" data-fit="170"');
      if (tekst) s += txt(105, Y + 13, esc(tekst), 'text-anchor="middle" font-family="' + F_TEKST + '" font-weight="600" font-size="5" fill="#444" data-fit="170"');
      if (dat) s += txt(105, Y + 21, esc(dat), 'text-anchor="middle" font-family="' + F_TEKST + '" font-weight="600" font-size="4" letter-spacing="1" fill="' + siva + '" data-fit="120"');
    } else {
      L.info(F).forEach(function (r, i) {
        var x = 22 + (i % 3) * 58, y = Y + (i > 2 ? 17 : 0);
        s += txt(x, y, esc(String(r[0]).toUpperCase()), 'font-family="' + F_TEKST + '" font-weight="600" font-size="3" letter-spacing=".3" fill="' + siva + '"');
        s += txt(x, y + 7, esc(r[1]), 'font-family="' + F_NASLOV + '" font-weight="800" font-size="7.2" fill="' + tam + '"');
      });
    }
    return s;
  }

  /** Ceo SVG. st = { podloga, jezik, ime, tekst, datum }, D = podaci staze, o = { ram, stampa, oznake }. */
  function svg(st, D, o) {
    o = o || {};
    uid++;
    var j = st.jezik === 'en' ? 'en' : 'sr', L = T[j], F = D.facts;
    var vb = o.ram ? '-20 -18 250 333' : '0 0 210 297';
    var ti = j === 'en' ? F.title_en : F.title_sr;
    var s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' + vb + '"' + (o.stampa ? ' width="210mm" height="297mm"' : '') + ' role="img" aria-label="' + esc('Podloga sa stazom ' + ti) + '">';
    s += '<defs><filter id="st-sh' + uid + '" x="-5%" y="-5%" width="110%" height="110%"><feGaussianBlur in="SourceAlpha" stdDeviation=".7"/><feOffset dx=".5" dy=".8"/><feComponentTransfer><feFuncA type="linear" slope=".35"/></feComponentTransfer><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge></filter>'
      + '<linearGradient id="st-fade' + uid + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset=".13" stop-color="#fff" stop-opacity="0"/><stop offset=".8" stop-color="#fff" stop-opacity="0"/><stop offset=".9" stop-color="#fff"/></linearGradient>'
      + '<clipPath id="st-clip' + uid + '"><rect width="210" height="297"/></clipPath>'
      + (o.ram ? '<filter id="st-ram' + uid + '" x="-10%" y="-10%" width="120%" height="120%"><feDropShadow dx="0" dy="5" stdDeviation="5" flood-color="#000" flood-opacity=".35"/></filter><linearGradient id="st-st' + uid + '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".16"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/></linearGradient>' : '')
      + '</defs>';
    if (o.ram) s += '<rect x="-13" y="-13" width="236" height="323" rx="1.5" fill="#151515" filter="url(#st-ram' + uid + ')"/><rect x="-9.5" y="-9.5" width="229" height="316" fill="none" stroke="#2C2C2C" stroke-width="1"/><rect x="-1.2" y="-1.2" width="212.4" height="299.4" fill="#0B0B0B"/>';
    s += '<rect width="210" height="297" fill="#FFFFFF"/><g clip-path="url(#st-clip' + uid + ')">';
    RED.forEach(function (k) { if (D.map[k]) s += '<path d="' + D.map[k] + '" style="' + MS[k] + '"/>'; });
    s += '<rect width="210" height="297" fill="url(#st-fade' + uid + ')"/>';
    var fs = Math.min(17, 184 / (ti.length * 0.64));
    s += txt(105, 24, esc(ti), 'text-anchor="middle" font-family="' + F_NASLOV + '" font-weight="800" font-size="' + fs.toFixed(1) + '" letter-spacing="1.2" fill="#1f1f1f" data-fit="184"');
    s += txt(105, 31, esc((j === 'en' ? F.c_en : F.c_sr) + ' · ' + F.coord), 'text-anchor="middle" font-family="' + F_TEKST + '" font-weight="600" font-size="4" letter-spacing=".8" fill="#6b6b6b" data-fit="184"');
    s += staza3d(D, L, o);
    s += dno(st, F, L);
    s += txt(105, 292, 'Map data © OpenStreetMap contributors', 'text-anchor="middle" font-family="' + F_TEKST + '" font-size="2.2" fill="#a0a0a0"');
    s += '</g>';
    if (o.ram) s += '<path d="M0 0H140L0 120Z" fill="url(#st-st' + uid + ')"/>';
    return s + '</svg>';
  }

  /** Posle ubacivanja u stranu: dugi tekstovi se smanje da stanu. */
  function poravnaj(root) {
    Array.prototype.forEach.call(root.querySelectorAll('[data-fit]'), function (t) {
      var max = +t.getAttribute('data-fit'), fs = +t.getAttribute('font-size');
      var w = t.getComputedTextLength ? t.getComputedTextLength() : 0;
      if (w > max && w) t.setAttribute('font-size', (fs * max / w).toFixed(2));
    });
  }

  var CACHE = {};
  function ucitaj(base, id) {
    if (!CACHE[id]) CACHE[id] = fetch(base + id + '.json?v=' + (window.BUMBARU_ST_V || ''), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
    return CACHE[id];
  }

  window.BumbaruStaze = { svg: svg, poravnaj: poravnaj, ucitaj: ucitaj, boje: SEK };

  // ---------- strana proizvoda ----------
  var box = document.querySelector('[data-staze]');
  if (!box) return;
  var CF = JSON.parse(box.getAttribute('data-staze'));
  window.BUMBARU_ST_V = CF.v;
  var form = box.closest('form');
  var CFG = window.BUMBARU3D || {};
  var stage = document.querySelector('[data-st-stage]');
  var $ = function (s) { return box.querySelector(s); };
  var val = function (n) { var r = box.querySelector('input[name="' + n + '"]:checked'); return r ? r.value : ''; };
  var imeEl = $('[data-st-ime]'), tekstEl = $('[data-st-tekst]'), datEl = $('[data-st-datum]');
  var stanje = function () {
    return { staza: val('st_staza'), podloga: val('st_podloga') || 'info', jezik: val('st_jezik') || 'sr', ime: imeEl.value.trim(), tekst: tekstEl.value.trim(), datum: datEl.value.trim() };
  };
  var naziv = function (id) { for (var i = 0; i < CF.lista.length; i++) if (CF.lista[i].id === id) return CF.lista[i].naziv; return id; };

  var raf = 0, red = 0;
  function crtaj() {
    raf = 0;
    if (!stage) return;
    var st = stanje(), n = ++red;
    stage.classList.add('is-loading');
    ucitaj(CF.url, st.staza).then(function (D) {
      if (n !== red) return;
      stage.innerHTML = svg(st, D, { ram: true });
      poravnaj(stage);
      stage.classList.remove('is-loading');
    }).catch(function () { stage.classList.remove('is-loading'); });
  }
  var zakazi = function () { if (!raf) raf = requestAnimationFrame(crtaj); };
  function vidi() { var t = document.querySelector('[data-thumb="live"]'); if (t && t.getAttribute('aria-pressed') !== 'true') t.click(); }
  function opis() {
    var p = val('st_podloga');
    $('[data-st-posveta]').hidden = p !== 'posveta';
    $('[data-st-podloga-hint]').textContent = p === 'pobednici' ? 'Pobednici poslednje 4 trke na ovoj stazi, rekord kruga u trci i najbrži krug u kvalifikacijama.'
      : p === 'posveta' ? 'Ime, kratak tekst i datum po vašoj želji, npr. poklon za prvu trku uživo.'
        : 'Dužina staze, broj krivina i krugova, distanca trke, prva trka i koliko je trka održano.';
  }
  box.addEventListener('change', function () { opis(); zakazi(); vidi(); });
  [imeEl, tekstEl, datEl].forEach(function (el) {
    el.addEventListener('input', function () { el.classList.remove('is-err'); zakazi(); });
    el.addEventListener('focus', vidi);
  });
  if (document.fonts && document.fonts.load) {
    Promise.all([document.fonts.load('800 10px Montserrat'), document.fonts.load('600 10px Geologica')]).then(zakazi, zakazi);
  }

  function proveri() {
    var st = stanje();
    if (!st.staza) { $('[data-st-err]').textContent = 'Izaberite stazu.'; return null; }
    if (st.podloga === 'posveta' && !st.ime) {
      $('[data-st-err-ime]').textContent = 'Upišite ime za posvetu.';
      imeEl.classList.add('is-err');
      imeEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return null;
    }
    if (st.podloga !== 'posveta') { st.ime = ''; st.tekst = ''; st.datum = ''; }
    return st;
  }
  function linije(st) {
    var out = ['Staza: ' + naziv(st.staza), 'Podloga: ' + ({ info: 'Opšte informacije', pobednici: 'Pobednici i rekordi', posveta: 'Lična posveta' })[st.podloga], 'Jezik na podlozi: ' + (st.jezik === 'en' ? 'engleski' : 'srpski')];
    if (st.ime) out.push('Posveta: ' + [st.ime, st.tekst, st.datum].filter(Boolean).join(' · '));
    var nap = form && form.querySelector('[name="napomena"]');
    if (nap && nap.value.trim()) out.push('Napomena: ' + nap.value.trim());
    return out;
  }
  var radi = false;
  function posalji(mod, btn) {
    var st = proveri();
    if (!st) return;
    var bu = form ? JSON.parse(form.getAttribute('data-bu') || '{}') : {};
    var q = form && form.querySelector('[name="quantity"]');
    var kom = Math.max(1, Math.min(50, parseInt(q && q.value, 10) || 1));
    if (mod === 'msg') {
      if (window.bumbaruOrder) window.bumbaruOrder(bu.id, linije(st), kom, { t: bu.naslov, u: location.href.split('#')[0], i: bu.slika });
      return;
    }
    if (radi || !CFG.ajax) return;
    radi = true;
    if (btn) btn.classList.add('busy');
    var nap = form && form.querySelector('[name="napomena"]');
    var body = new URLSearchParams();
    body.set('product_id', String(bu.pid));
    body.set('quantity', String(kom));
    body.set('bu_json', JSON.stringify({ staza: st.staza, podloga: st.podloga, jezik: st.jezik, ime: st.ime, tekst: st.tekst, datum: st.datum, napomena: nap ? nap.value : '' }));
    fetch(CFG.ajax.replace('%%endpoint%%', 'bumbaru_add'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) {
          if (window.bumbaruToast) window.bumbaruToast('<span><strong>Nije dodato u korpu</strong><span>' + esc(j && j.msg || 'Pokušajte ponovo.') + '</span></span>', 'err');
          return;
        }
        if (mod === 'checkout' && j.checkout) { location.href = j.checkout; return; }
        if (mod === 'cart' && j.cart) { location.href = j.cart; return; }
        if (window.bumbaruSetCartFragments) window.bumbaruSetCartFragments(j.fragments, j.count);
        if (window.bumbaruToast) window.bumbaruToast((bu.slika ? '<img src="' + esc(bu.slika) + '" alt="" width="48" height="48" />' : '') + '<span><strong>Dodato u korpu</strong><span>' + esc(j.naziv || bu.naslov) + ' · ' + esc(naziv(st.staza)) + '</span></span><a class="btn btn-sm" href="' + esc(j.cart) + '">Korpa</a><a class="btn btn-sm btn-primary" href="' + esc(j.checkout) + '">Plaćanje</a>');
      })
      .catch(function () {
        if (window.bumbaruToast) window.bumbaruToast('<span><strong>Nije dodato u korpu</strong><span>Proverite internet i pokušajte ponovo.</span></span>', 'err');
      })
      .then(function () { radi = false; if (btn) btn.classList.remove('busy'); });
  }
  // Hvata dugmad pre product.js (faza hvatanja), pa u korpu ide izbor sa ove strane.
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-add], [data-checkout], [data-messenger-order], [data-sbar-add], [data-sbar-buy]');
    if (!b || (b.matches('[data-add]') && b.tagName !== 'BUTTON')) return;
    ev.preventDefault(); ev.stopPropagation();
    posalji(b.matches('[data-messenger-order]') ? 'msg' : b.matches('[data-checkout]') ? 'checkout' : b.matches('[data-sbar-buy]') ? 'cart' : 'add', b);
  }, true);
  document.addEventListener('submit', function (ev) {
    if (ev.target !== form) return;
    ev.preventDefault(); ev.stopPropagation();
    posalji('checkout', ev.submitter);
  }, true);

  opis();
  crtaj();
})();
