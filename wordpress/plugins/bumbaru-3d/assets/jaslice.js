/* Bumbaru – božićni stalak sa podmetačima: pregled i porudžbina (tip „jaslice”, includes/jaslice.php). */
(function () {
  'use strict';
  var box = document.querySelector('[data-jaslice]');
  if (!box) return;
  var D = JSON.parse(box.getAttribute('data-jaslice'));
  var CFG = window.BUMBARU3D || {}, form = box.closest('form');
  var q = function (s) { return document.querySelector(s); }, $ = function (s) { return box.querySelector(s); };
  var val = function (n) { var r = box.querySelector('input[name="' + n + '"]:checked'); return r ? r.value : ''; };
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var din = function (n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' din'; };
  var iz = D.pocetni.slice(), GDE = D.stalak === 2 ? 'držaču' : 'stalku', JA_Y0 = 311.2, pr = $('[data-ja-prezime]'), poruka = '';

  // ——— pismo: prezime se samo prebaci ———
  var L2C = { 'lj': 'љ', 'nj': 'њ', 'dž': 'џ', a: 'а', b: 'б', c: 'ц', 'č': 'ч', 'ć': 'ћ', d: 'д', 'đ': 'ђ', e: 'е', f: 'ф', g: 'г', h: 'х', i: 'и', j: 'ј', k: 'к', l: 'л', m: 'м', n: 'н', o: 'о', p: 'п', r: 'р', s: 'с', 'š': 'ш', t: 'т', u: 'у', v: 'в', z: 'з', 'ž': 'ж' };
  var C2L = {}; Object.keys(L2C).forEach(function (k) { C2L[L2C[k]] = k; });
  var vel = function (o, r) { return o !== o.toLowerCase() ? r.charAt(0).toUpperCase() + r.slice(1) : r; };
  var uCir = function (t) { return t.replace(/lj|nj|dž|[a-zčćđšž]/gi, function (x) { var c = L2C[x.toLowerCase()]; return c ? vel(x.charAt(0), c) : x; }).replace(/л[ј]/g, 'љ').replace(/Л[јЈ]/g, 'Љ').replace(/н[ј]/g, 'њ').replace(/Н[јЈ]/g, 'Њ').replace(/д[ж]/g, 'џ').replace(/Д[жЖ]/g, 'Џ'); };
  var uLat = function (t) { return t.replace(/[\u0400-\u04ff]/g, function (x) { var c = C2L[x.toLowerCase()]; return c ? vel(x, c) : x; }); };

  var FN = { pisani: 'BumbaruJaPisani', klasicni: 'BumbaruJaKlasicni' }, cv = document.createElement('canvas').getContext('2d');
  // 80 jedinica = 15 mm slova, 213 = 40 mm širine: isto kao na odštampanoj pločici (jaslice-3mf.js)
  // držač (stalak 2): mere iz MESTO.poklopac u jaslice-3mf.js; kamera gleda pod 50°, 5,6 tačaka po mm
  var KX = 5.6, KY = KX * Math.sin(50 * Math.PI / 180), MX = [[13.5, 56, 5], [23.5, 90, -24]];
  function natpis(el, t, f, i) {
    cv.font = '100px ' + FN[f];
    if (D.stalak === 2) {
      var m = MX[i], e = Math.min(m[0], m[1] / (cv.measureText(t).width || 1) * 100);
      el.setAttribute('font-family', FN[f]); el.setAttribute('font-size', e.toFixed(2));
      el.setAttribute('stroke', '#E3CDA9'); el.setAttribute('stroke-width', f === 'klasicni' ? 0.4 : 0.2);
      el.setAttribute('transform', 'translate(600 ' + (JA_Y0 - m[2] * KY).toFixed(1) + ') scale(' + KX + ' ' + KY.toFixed(3) + ')');
      el.textContent = t;
      return i ? e * 4 : 99;
    }
    var v = Math.min(80, 213 / (cv.measureText(t).width || 1) * 100);
    el.setAttribute('font-family', FN[f]); el.setAttribute('font-size', v.toFixed(1));
    el.setAttribute('stroke', '#E3CDA9'); el.setAttribute('stroke-width', f === 'klasicni' ? 1.3 : 0.4);
    el.textContent = t;
    return v;
  }
  function crtaj() {
    if (D.stalak) {
      var sc = val('ja_scena'), cir = val('ja_pismo') === 'cir', f = val('ja_font') || 'pisani', t = pr.value.trim();
      document.querySelectorAll('[data-ja-sc]').forEach(function (i) { var on = i.getAttribute('data-ja-sc') === sc; i.classList.toggle('off', !on); if (on) i.removeAttribute('aria-hidden'); else i.setAttribute('aria-hidden', 'true'); });
      var uz = t || (cir ? 'Петровић' : 'Petrović'), t2 = q('[data-ja-t2]');
      natpis(q('[data-ja-t1]'), cir ? 'Породица' : 'Porodica', f, 0);
      var v = natpis(t2, uz, f, 1);
      t2.setAttribute('opacity', t ? 1 : 0.55);
      box.querySelectorAll('[data-ja-uzorak]').forEach(function (s) { s.textContent = t || (cir ? 'Породица' : 'Porodica'); });
      $('[data-ja-cnt]').textContent = pr.value.length + '/' + pr.maxLength;
      if (!pr.classList.contains('is-err')) $('[data-ja-err-p]').textContent = v < 32 ? 'Dugo prezime ispada sitno. Probajte druga slova ili drugo pismo.' : 'Na ' + GDE + ' piše „' + (cir ? 'Породица' : 'Porodica') + '” i vaše prezime.';
    }
    var h = '';
    for (var i = 0; i < D.kom; i++) h += iz[i] ? '<img src="' + esc(D.motivi[iz[i]].s) + '" alt="' + esc(D.motivi[iz[i]].n) + '" width="360" height="360" />' : '<i></i>';
    q('[data-ja-sto]').innerHTML = h;
    box.querySelectorAll('[data-ja-m]').forEach(function (b) { var on = iz.indexOf(b.getAttribute('data-ja-m')) >= 0; b.setAttribute('aria-pressed', on); b.classList.toggle('pun', !on && iz.length >= D.kom); });
    var ost = D.kom - iz.length;
    $('[data-ja-br]').textContent = poruka || (ost ? 'Izabrano ' + iz.length + ' od ' + D.kom + '. Izaberite još ' + ost + '.' : 'Izabrano je svih šest.');
    poruka = '';
    cena(); setTimeout(cena, 0); // product.js na istu promenu vrati osnovnu cenu u donjoj traci
  }
  function cena() {
    var o = $('input[name="ja_obe"]'), n = D.cena + (o && o.checked ? D.doplata : 0);
    var el = q('[data-price-el]'), s = q('[data-sbar-cena]');
    if (el && o) { var ak = el.querySelector('.ak-n'), st = el.querySelector('.ak-s'); if (st) st.hidden = o.checked; (ak || el).textContent = din(n); }
    if (s) s.textContent = din(n);
  }
  function vidi() { var t = q('[data-thumb="live"]'); if (t && t.getAttribute('aria-pressed') !== 'true') t.click(); }

  box.addEventListener('click', function (e) {
    var m = e.target.closest('[data-ja-m]'), s = e.target.closest('[data-ja-set]');
    if (m) {
      var k = m.getAttribute('data-ja-m'), i = iz.indexOf(k);
      if (i >= 0) iz.splice(i, 1); else if (iz.length < D.kom) iz.push(k); else poruka = 'Već imate šest. Prvo sklonite jedan podmetač.';
    } else if (s) {
      var g = s.getAttribute('data-ja-set');
      iz = Object.keys(D.motivi).filter(function (x) { return g && D.motivi[x].g === g; });
    } else return;
    vidi(); crtaj();
  });
  box.addEventListener('change', function (e) {
    if (e.target.name === 'ja_pismo') { pr.value = (e.target.value === 'cir' ? uCir : uLat)(pr.value).slice(0, pr.maxLength); }
    if (e.target !== pr) vidi();
    crtaj();
  });
  if (pr) {
    pr.addEventListener('focus', vidi);
    pr.addEventListener('input', function () {
      pr.classList.remove('is-err');
      var c = pr.value.replace(/[^\p{L}\p{M} \-']/gu, ''), p = pr.selectionStart - (pr.value.length - c.length);
      if (c !== pr.value) { pr.value = c; try { pr.setSelectionRange(p, p); } catch (x) { /* */ } }
      // ćirilica prebacuje pismo; dalje kucanje latinicom prelazi u ćirilicu
      if (/[\u0400-\u04ff]/.test(pr.value) && val('ja_pismo') !== 'cir') $('input[name="ja_pismo"][value="cir"]').checked = true;
      if (val('ja_pismo') === 'cir' && /[a-zčćđšž]/i.test(pr.value) && pr.selectionStart === pr.value.length) pr.value = uCir(pr.value);
      crtaj();
    });
  }

  function proveri() {
    if (D.stalak && !pr.value.trim()) {
      pr.classList.add('is-err'); $('[data-ja-err-p]').textContent = 'Upišite prezime koje štampamo na ' + GDE + '.';
      pr.scrollIntoView({ behavior: 'smooth', block: 'center' }); pr.focus({ preventScroll: true });
      return null;
    }
    if (iz.length !== D.kom) { poruka = 'Izaberite još ' + (D.kom - iz.length) + ', pa poručite.'; crtaj(); $('[data-ja-pod]').scrollIntoView({ behavior: 'smooth', block: 'center' }); return null; }
    var st = { podmetaci: iz.slice() };
    if (D.stalak) {
      var o = $('input[name="ja_obe"]');
      if (val('ja_pismo') === 'cir') pr.value = uCir(pr.value);
      st.scena = val('ja_scena'); st.obe = o && o.checked ? 1 : 0; st.prezime = pr.value.trim(); st.font = val('ja_font');
    }
    return st;
  }
  function linije(st) {
    var out = [];
    if (D.stalak === 1) {
      var naz = {}; box.querySelectorAll('input[name="ja_scena"]').forEach(function (r) { naz[r.value] = r.parentNode.querySelector('strong').textContent; });
      out.push('Scena: ' + (st.obe ? Object.keys(naz).map(function (k) { return naz[k]; }).join(' + ') : naz[st.scena]));
    }
    if (D.stalak) {
      out.push('Natpis: ' + (val('ja_pismo') === 'cir' ? 'Породица ' : 'Porodica ') + st.prezime, 'Slova: ' + (st.font === 'klasicni' ? 'Klasična' : 'Pisana'));
    }
    out.push('Podmetači: ' + st.podmetaci.map(function (k) { return D.motivi[k].n; }).join(', '));
    var nap = form && form.querySelector('[name="napomena"]');
    if (nap && nap.value.trim()) out.push('Napomena: ' + nap.value.trim());
    return out;
  }
  var radi = false;
  function posalji(mod, btn) {
    var st = proveri();
    if (!st) return;
    var bu = form ? JSON.parse(form.getAttribute('data-bu') || '{}') : {}, k = form && form.querySelector('[name="quantity"]');
    var kom = Math.max(1, Math.min(50, parseInt(k && k.value, 10) || 1));
    if (mod === 'msg') { if (window.bumbaruOrder) window.bumbaruOrder(bu.id, linije(st), kom, { t: bu.naslov, u: location.href.split('#')[0], i: bu.slika }); return; }
    if (radi || !CFG.ajax) return;
    radi = true; if (btn) btn.classList.add('busy');
    var nap = form && form.querySelector('[name="napomena"]');
    st.napomena = nap ? nap.value : '';
    var body = new URLSearchParams();
    body.set('product_id', String(bu.pid)); body.set('quantity', String(kom)); body.set('bu_json', JSON.stringify(st));
    var greska = function (t) { if (window.bumbaruToast) window.bumbaruToast('<span><strong>Nije dodato u korpu</strong><span>' + esc(t) + '</span></span>', 'err'); };
    fetch(CFG.ajax.replace('%%endpoint%%', 'bumbaru_add'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) return greska(j && j.msg || 'Pokušajte ponovo.');
        if (mod === 'checkout' && j.checkout) { location.href = j.checkout; return; }
        if (mod === 'cart' && j.cart) { location.href = j.cart; return; }
        if (window.bumbaruSetCartFragments) window.bumbaruSetCartFragments(j.fragments, j.count);
        if (window.bumbaruToast) window.bumbaruToast((bu.slika ? '<img src="' + esc(bu.slika) + '" alt="" width="48" height="48" />' : '') + '<span><strong>Dodato u korpu</strong><span>' + esc(j.naziv || bu.naslov) + (st.prezime ? ' · ' + esc(st.prezime) : '') + '</span></span><a class="btn btn-sm" href="' + esc(j.cart) + '">Korpa</a><a class="btn btn-sm btn-primary" href="' + esc(j.checkout) + '">Plaćanje</a>');
      })
      .catch(function () { greska('Proverite internet i pokušajte ponovo.'); })
      .then(function () { radi = false; if (btn) btn.classList.remove('busy'); });
  }
  // Hvata dugmad pre product.js (faza hvatanja), pa u korpu ide izbor sa ove strane.
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-add], [data-checkout], [data-messenger-order], [data-sbar-add], [data-sbar-buy]');
    if (!b || (b.matches('[data-add]') && b.tagName !== 'BUTTON')) return;
    ev.preventDefault(); ev.stopPropagation();
    posalji(b.matches('[data-messenger-order]') ? 'msg' : b.matches('[data-checkout]') ? 'checkout' : b.matches('[data-sbar-buy]') ? 'cart' : 'add', b);
  }, true);
  document.addEventListener('submit', function (ev) { if (ev.target !== form) return; ev.preventDefault(); ev.stopPropagation(); posalji('checkout', ev.submitter); }, true);

  crtaj();
  window.addEventListener('load', cena);
  if (D.stalak && document.fonts && document.fonts.load) Promise.all([document.fonts.load('40px BumbaruJaPisani', 'Пćр'), document.fonts.load('40px BumbaruJaKlasicni', 'Пćр')]).then(crtaj, crtaj);
})();
