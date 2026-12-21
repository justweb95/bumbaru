/* Bumbaru – slovo za bebu: konfigurator na strani proizvoda (slovo.php).
 *
 * Kupac upiše ime, izabere izgled slova i imena, pločice (datum, vreme, kilaža, dužina, stopice, pol)
 * i ukrase, pa elemente prevlači po slovu. Element pocrveni ako manje od 60 % leži na slovu,
 * ako se preklapa sa drugim ili ide ispod dna. Raspored ide u porudžbinu (bu_json), a 3MF se pravi
 * u administraciji iz istog rasporeda (slovo-3mf.js).
 * Geometrija imena i natpisa: slovo-geo.js (opentype.js + BumbaruGen).
 */
(function () {
  'use strict';
  const box = document.querySelector('[data-slovo]');
  if (!box || !window.BumbaruSlovoGeo || !window.opentype) return;
  const S = window.BumbaruSlovoGeo, M = S.M;
  const CF = JSON.parse(box.getAttribute('data-slovo'));
  const form = box.closest('form');
  const CFG = window.BUMBARU3D || {};
  const stage = document.querySelector('[data-sl-stage]');
  const $ = s => box.querySelector(s);
  const $$ = s => Array.from(box.querySelectorAll(s));
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const LAT = Array.from('ABCČĆDĐEFGHIJKLMNOPRSŠTUVZŽQWXY');
  const CIR = Array.from('АБВГДЂЕЖЗИЈКЛЉМНЊОПРСТЋУФХЦЧЏШ');
  const LF = [['yeseva', 'Elegantno'], ['gabriela', 'Razigrano'], ['lora', 'Klasično']];
  const NF = { pacifico: 'Pacifico', lobster: 'Lobster', marck: 'MarckScript', vibes: 'GreatVibes' };
  const PL = { datum: 'Datum', sat: 'Vreme', vaga: 'Kilaža', lenjir: 'Dužina', stopice: 'Stopice', pol: 'Pol' };
  const PRIMER = ['Mila', 'Luka', 'Ana', 'Jovan', 'Sara', 'Vuk'];
  const FLOOR = M.FLOOR, MIN = M.MIN_NA_SLOVU, GAP = M.RAZMAK, GAPIME = M.RAZMAK_IME, ZID = M.ZID;
  const K = 2, OX = -60, OY = -10, W = 720, H = 544;

  /* ——— boje ——— */
  const BOJE = CF.boje || [];
  const SVE = CF.sveBoje || BOJE;
  const hexOf = id => (SVE.find(b => b.id === id) || BOJE[0] || { face: '#ccc' }).face;
  const edgeOf = id => (SVE.find(b => b.id === id) || BOJE[0] || { edge: '#999' }).edge || '#999';
  const nazivBoje = id => (SVE.find(b => b.id === id) || { label: id }).label;
  const rgb = h => { const n = parseInt(String(h).slice(1), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255]; };
  /** Boja ukrasa: ako je nema na stanju, najbliža boja koja jeste. */
  function naStanju(id) {
    if (BOJE.some(b => b.id === id)) return id;
    const c = rgb(hexOf(id));
    let best = BOJE[0] ? BOJE[0].id : id, bd = Infinity;
    BOJE.forEach(b => { const q = rgb(b.face), d = (q[0] - c[0]) ** 2 + (q[1] - c[1]) ** 2 + (q[2] - c[2]) ** 2; if (d < bd) { bd = d; best = b.id; } });
    return best;
  }

  /* ——— učitavanje ——— */
  const getJSON = u => fetch(u, { credentials: 'same-origin' }).then(r => { if (!r.ok) throw new Error(r.status); return r.json(); });
  let E = null;
  const LC = {};
  const ucitajSlovo = (lf, c) => {
    const k = lf + '-' + c.codePointAt(0).toString(16).padStart(4, '0');
    if (!LC[k]) LC[k] = getJSON(CF.url + 'slova/' + k + '.json?v=' + CF.v).catch(e => { delete LC[k]; throw e; });
    return LC[k];
  };
  const FC = {};
  const ucitajFont = f => {
    if (!FC[f]) FC[f] = new Promise((ok, no) => window.opentype.load(CF.url + 'fontovi/' + f + '.ttf?v=' + CF.v, (e, font) => e ? no(e) : ok(font)));
    return FC[f];
  };
  let fontIme = null, fontTekst = null;

  /* ——— stanje ——— */
  const st = {
    ime: '', slovo: 'M', rucno: false, pis: 'lat', lf: 'yeseva', nf: 'pacifico', pol: 'z',
    pod: { datum: '', vreme: '', kg: '', cm: '' }, items: [], sel: null, view: 'front', L: null,
  };
  let nid = 1;
  const RASPORED = [
    { n: 'Ime u sredini', y: 0.35, rots: [0, -12, 12], tilt: 0, low: 0 },
    { n: 'Ime dole, razigrano', y: 0.16, rots: [0, -12, 12, -24, 24, -36, 36], tilt: 1, low: 0 },
    { n: 'Ime gore', y: 0.72, rots: [0, -12, 12], tilt: 0, low: 1 }];
  let AUTO = 0;
  const val = n => { const r = box.querySelector('input[name="' + n + '"]:checked'); return r ? r.value : ''; };
  const boje = () => ({ slovo: val('sl_b_slovo'), ime: val('sl_b_ime'), ploce: val('sl_b_ploce'), natpis: naStanju('bela') });
  const imeTekst = () => st.ime || PRIMER[0];
  const polKljuc = () => 'pol-' + (st.pol === 'm' ? 'm' : 'z');

  /* ——— oblici elemenata ——— */
  function shape(it) {
    const b = boje();
    if (it.kind === 'ime') {
      const n = fontIme ? S.ime(fontIme, imeTekst(), st.nf) : null;
      if (!n) return { sil: '', bb: [0, 0, 0, 0], layers: [] };
      return { sil: n.d, bb: n.bb, layers: [[hexOf(b.ime), n.d]] };
    }
    if (it.kind === 'ploca') {
      const key = it.key === 'pol' ? polKljuc() : it.key;
      const p = S.ploca(E, key, st.pod, st.pis, fontTekst);
      return { sil: p.d.osn, bb: p.bb, layers: [[hexOf(b.ploce), p.d.osn], [hexOf(b.natpis), p.d.ak, 1], [hexOf(b.natpis), p.d.tx, 1]] };
    }
    const u = E.ukrasi[it.key], c = it.c || {};
    return { sil: u.s, bb: u.bb, layers: u.l.map(l => [hexOf(c[l[0]] || naStanju(l[0])), l[1], l[2] > 0]) };
  }

  /* ——— rasterska provera (60 % na slovu, razmaci, dno) ——— */
  const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
  const cx = cv.getContext('2d', { willReadFrequently: true });
  let SUP = null, LKEY = '';
  function support() {
    const k = st.lf + st.slovo; if (k === LKEY && SUP) return SUP;
    cx.setTransform(1, 0, 0, 1, 0, 0); cx.clearRect(0, 0, W, H);
    cx.setTransform(K, 0, 0, K, -OX * K, -OY * K);
    const p = new Path2D(st.L.d);
    cx.globalCompositeOperation = 'source-over'; cx.fillStyle = '#000'; cx.fill(p, 'evenodd');
    cx.globalCompositeOperation = 'destination-out'; cx.lineWidth = 2 * ZID; cx.lineJoin = 'round'; cx.stroke(p);
    cx.globalCompositeOperation = 'source-over';
    const a = cx.getImageData(0, 0, W, H).data; SUP = new Uint8Array(W * H);
    for (let i = 0; i < W * H; i++) SUP[i] = a[i * 4 + 3] > 127 ? 1 : 0;
    LKEY = k; return SUP;
  }
  /* Maske elemenata su nizovi tačaka (px), napravljene jednom po obliku, okretu i razmeri.
     Provera i zauzetost se računaju nad nizovima, bez čitanja platna pri svakom pomeranju (brzo i na telefonu). */
  const OFF = new Map();
  function offsets(it, step, grow) {
    step = step || 1; grow = grow || 0;
    const s = shape(it), sc = it.s || 1, key = s.sil.length + '|' + s.sil.slice(0, 60) + '|' + s.sil.slice(-30) + '|' + it.r + '|' + sc + '|' + step + '|' + grow;
    if (OFF.has(key)) return OFF.get(key);
    const R = Math.ceil((Math.max.apply(null, s.bb.map(Math.abs)) * sc + grow) * K * 1.5) + 2, c = document.createElement('canvas');
    c.width = c.height = 2 * R; const g = c.getContext('2d', { willReadFrequently: true });
    g.setTransform(K, 0, 0, K, R, R); g.rotate(it.r * Math.PI / 180); g.scale(sc, sc);
    if (s.sil) {
      const p = new Path2D(s.sil); g.fill(p, 'evenodd');
      if (grow) { g.lineWidth = 2 * grow / sc; g.lineJoin = 'round'; g.stroke(p); }
    }
    const a = g.getImageData(0, 0, 2 * R, 2 * R).data, o = [];
    for (let y = 0; y < 2 * R; y += step) for (let x = 0; x < 2 * R; x += step) if (a[(y * 2 * R + x) * 4 + 3] > 127) o.push(x - R, y - R);
    const r = new Int16Array(o);
    if (OFF.size > 300) OFF.clear();
    OFF.set(key, r); return r;
  }
  /** Zauzeto drugim elementima (sa razmakom 4,6 mm, od imena 3,6 mm). */
  function occupied(skip) {
    const m = new Uint8Array(W * H);
    for (const o of st.items) {
      if (o === skip || !shape(o).sil) continue;
      const of = offsets(o, 1, (o.kind === 'ime' || (skip && skip.kind === 'ime')) ? GAPIME : GAP);
      const px = Math.round((o.x - OX) * K), py = Math.round((o.y - OY) * K);
      for (let i = 0; i < of.length; i += 2) {
        const X = px + of[i], Y = py + of[i + 1];
        if (X >= 0 && Y >= 0 && X < W && Y < H) m[Y * W + X] = 1;
      }
    }
    return m;
  }
  /* Ime: dovoljno je da leži na slovu na dva odvojena mesta (npr. preko oba kraka slova U), svako bar MIN_KONTAKT mm²;
     inače važi 60 % kao za pločice i ukrase. */
  const MIN_KONTAKT = 50;
  const OZN = new Uint8Array(W * H);
  function oslonci(idx, step) {
    for (const j of idx) OZN[j] = 1;
    const min = MIN_KONTAKT * K * K / (step * step), st2 = [];
    let n = 0;
    for (const j0 of idx) {
      if (OZN[j0] !== 1) continue;
      let vel = 0; st2.length = 0; st2.push(j0); OZN[j0] = 2;
      while (st2.length) {
        const j = st2.pop(); vel++;
        const x = j % W;
        const nb = [x >= step ? j - step : -1, x + step < W ? j + step : -1, j - step * W, j + step * W];
        for (const q of nb) if (q >= 0 && q < W * H && OZN[q] === 1) { OZN[q] = 2; st2.push(q); }
      }
      if (vel >= min) n++;
    }
    for (const j of idx) OZN[j] = 0;
    return n;
  }
  function test(it, occ, x, y, step) {
    if (x === undefined) { x = it.x; y = it.y; }
    step = step || 1;
    const sup = support(), of = offsets(it, step), px = Math.round((x - OX) * K), py = Math.round((y - OY) * K), fl = Math.round((FLOOR - OY) * K) + 1;
    const ime = it.kind === 'ime', idx = ime ? [] : null;
    let n = 0, on = 0, hit = 0, low = 0;
    for (let i = 0; i < of.length; i += 2) {
      const X = px + of[i], Y = py + of[i + 1]; n++;
      if (X < 0 || Y < 0 || X >= W || Y >= H) continue; const j = Y * W + X;
      if (sup[j]) { on++; if (ime) idx.push(j); }
      hit += occ[j]; if (Y > fl) low++;
    }
    const pct = n ? on / n : 0;
    const dva = ime && pct < MIN && on ? oslonci(idx, step) : 0;
    const naSlovu = pct >= MIN || dva >= 2;
    return { pct, dva, hit, low, ok: !!n && naSlovu && hit <= 12 / (step * step) && low === 0 };
  }
  function validateAll() { for (const it of st.items) it.v = test(it, occupied(it)); }

  /* ——— automatski raspored ——— */
  function dist(free) {
    const d = new Int32Array(W * H), INF = 1e7;
    for (let i = 0; i < W * H; i++) d[i] = free[i] ? INF : 0;
    for (let y = 1; y < H; y++) for (let x = 1; x < W - 1; x++) { const i = y * W + x; if (!d[i]) continue; d[i] = Math.min(d[i], d[i - 1] + 3, d[i - W] + 3, d[i - W - 1] + 4, d[i - W + 1] + 4); }
    for (let y = H - 2; y >= 0; y--) for (let x = W - 2; x > 0; x--) { const i = y * W + x; if (!d[i]) continue; d[i] = Math.min(d[i], d[i + 1] + 3, d[i + W] + 3, d[i + W + 1] + 4, d[i + W - 1] + 4); }
    return d;
  }
  function place(it) {
    const A = RASPORED[AUTO], sup = support(), occ = occupied(it), free = new Uint8Array(W * H);
    for (let i = 0; i < W * H; i++) free[i] = sup[i] && !occ[i] ? 1 : 0;
    const dt = dist(free), fl = Math.round((FLOOR - OY) * K);
    // traži se samo u pravougaoniku slova (ranije cela scena: ~2× sporije)
    const L = st.L, x0 = Math.max(0, Math.floor((-OX) * K)), x1 = Math.min(W, Math.ceil((L.w - OX) * K)), y0 = Math.max(0, Math.floor((FLOOR - L.h - OY) * K));
    const pick = list => {
      list.sort((a, b) => b.sc - a.sc);
      for (const c of list.slice(0, 60)) {
        it.r = c.r; const x = c.px / K + OX, y = c.py / K + OY;
        if (test(it, occ, x, y, 1).ok) { it.x = x; it.y = y; it.park = false; return true; }
      }
      return false;
    };
    let cand = [];
    for (const r of A.rots) {
      it.r = r; const of = offsets(it, 2);
      for (let py = y0; py < fl; py += 6) for (let px = x0; px < x1; px += 6) {
        const c = dt[py * W + px]; if (c < 9) continue;
        let ok = true;
        for (let i = 0; i < of.length; i += 2) { const X = px + of[i], Y = py + of[i + 1]; if (X < 0 || Y < 0 || X >= W || Y >= H || !free[Y * W + X]) { ok = false; break; } }
        if (ok) cand.push({ sc: c - (A.tilt ? (r ? -4 : 0) : Math.abs(r) * 0.8) + (A.low ? py * 0.02 : 0), px, py, r });
      }
      if (r === 0 && cand.length > 30 && !A.tilt) break;
    }
    if (pick(cand)) return true;
    cand = [];
    for (const r of A.rots.concat(A.tilt ? [90, -90] : [-24, 24, 90, -90])) { // i uspravno, za uske krake (U, Л)
      it.r = r; const of = offsets(it, 2);
      const tot = of.length / 2, dop = tot * 0.39;
      for (let py = y0; py < fl; py += 6) for (let px = x0; px < x1; px += 6) {
        if (!free[py * W + px]) continue; // sredina elementa mora biti na slobodnom delu slova
        let n = 0, on = 0, bad = false;
        for (let i = 0; i < of.length; i += 2) {
          const X = px + of[i], Y = py + of[i + 1]; n++;
          if (X < 0 || Y < 0 || X >= W || Y >= H) { if (n - on > dop) { bad = true; break; } continue; } const j = Y * W + X;
          if (occ[j] || Y > fl) { bad = true; break; } on += sup[j];
          if (n - on > dop) { bad = true; break; }
        }
        if (!bad && on / n >= 0.61) cand.push({ sc: on / n * 100 - Math.abs(r) * 0.3 - py * 0.01, px, py, r });
      }
    }
    if (pick(cand)) return true;
    // nema mesta: element ide sa strane (crven), kupac ga sam prevuče ili ukloni
    let y = 4; for (const o of st.items) if (o !== it && o.park) { const b = shape(o).bb; y += b[3] - b[1] + 8; }
    const b = shape(it).bb; it.x = -32; it.y = y - b[1]; it.r = 0; it.park = true; return false;
  }
  // Ime je krupnije nego ranije: oko 105 % širine slova (najmanje 150 mm), najviše 1,1 × (220 mm). Kupac ga menja sa − / +.
  const IME_S_MIN = 0.4, IME_S_MAX = 1.15;
  function imeRazmera() {
    const n = shape({ kind: 'ime' }), w = n.bb[2] - n.bb[0];
    return w ? Math.min(1.1, Math.max(150, st.L.w * 1.05) / w) : 1;
  }
  function placeName(n) {
    const L = st.L, A = RASPORED[AUTO], occ = new Uint8Array(W * H);
    const s0 = st.imeVel ? n.s : imeRazmera();
    const fs = st.imeVel ? [1] : [1, 0.92, 0.85, 0.78, 0.7, 0.62, 0.55, 0.48];
    let best = null, slab = null; n.r = 0;
    for (const f of fs) {
      n.s = Math.max(IME_S_MIN, Math.min(IME_S_MAX, s0 * f));
      // grubo: mreža 6 mm, svaka 3. tačka imena (brzo i na telefonu); posle se dorađuje
      for (let y = FLOOR - L.h * 0.08; y > FLOOR - L.h * 0.88; y -= 6) for (let x = L.w * 0.15; x <= L.w * 0.85; x += 6) {
        const t = test(n, occ, x, y, 3); if (t.low) continue;
        const dy = Math.abs(y - (FLOOR - L.h * A.y)), dx = Math.abs(x - L.w / 2);
        if (t.ok) { const sc = 100 - dy - dx * 0.3 + t.pct * 15; if (!best || sc > best.sc) best = { sc, x, y, s: n.s }; }
        else { const sc = t.pct * 50 + t.dva * 10 - dy * 0.2; if (!slab || sc > slab.sc) slab = { sc, x, y, s: n.s }; }
      }
      if (best) break; // najveće ime koje može da stane
    }
    const b = best || slab;
    if (b) {
      n.s = b.s; n.y = b.y; n.x = b.x;
      // dorada na 1 mm oko najboljeg mesta
      let bx = b.x, by = b.y, bs = -Infinity;
      for (let dy = -4; dy <= 4; dy += 2) for (let dx = -4; dx <= 4; dx += 2) {
        const t = test(n, occ, b.x + dx, b.y + dy, 2); if (best && !t.ok) continue;
        const sc = -Math.abs(dx) * 0.2 - Math.abs(dy) * 0.2 + t.pct * 10 - Math.abs(b.y + dy - (FLOOR - L.h * A.y)) * 0.3;
        if (sc > bs) { bs = sc; bx = b.x + dx; by = b.y + dy; }
      }
      n.x = bx; n.y = by;
    }
  }
  function imeVelicina(k) {
    const n = st.items.find(i => i.kind === 'ime'); if (!n || !spremno()) return;
    n.s = Math.max(IME_S_MIN, Math.min(IME_S_MAX, (n.s || 1) * k));
    st.imeVel = true; st.sel = n.id;
    validateAll(); draw();
  }
  const area = it => { const b = shape(it).bb; return (b[2] - b[0]) * (b[3] - b[1]); };
  function autoAll(k) {
    if (!spremno()) return;
    if (k !== undefined) AUTO = k;
    const n = st.items.find(i => i.kind === 'ime'); if (n) placeName(n);
    const rest = st.items.filter(i => i.kind !== 'ime').sort((a, b) => area(b) - area(a));
    const keep = st.items; st.items = n ? [n] : []; rest.forEach(i => { i.park = false; });
    for (const it of rest) { st.items.push(it); place(it); }
    st.items = keep; validateAll(); draw();
  }

  /* ——— crtanje ——— */
  const spremno = () => !!(st.L && E && fontIme && fontTekst);
  function draw() {
    if (!stage) return;
    if (!spremno()) { stage.innerHTML = '<text x="120" y="130" text-anchor="middle" font-size="11" fill="#7a6a5a">Učitavam…</text>'; return; }
    const L = st.L, b = boje(), sf = hexOf(b.slovo), se = edgeOf(b.slovo);
    let h = '<line x1="-60" x2="300" y1="' + (FLOOR + 0.3) + '" y2="' + (FLOOR + 0.3) + '" stroke="#312018" stroke-opacity=".3" stroke-width=".6"/>';
    if (st.view === 'back') {
      const mir = 'transform="translate(' + L.w + ' 0) scale(-1 1)"';
      h += '<g ' + mir + '><path d="' + L.d + '" fill="' + sf + '" stroke="' + se + '" stroke-width=".8" fill-rule="evenodd"/><path d="' + S.kljucaoniceD(L) + '" fill="#1d120c" fill-rule="evenodd"/></g>';
      h += '<text x="' + (L.w / 2) + '" y="' + (FLOOR - L.h - 4) + '" text-anchor="middle" font-size="8" font-weight="600" fill="#5c4a3c">Pozadi: dve ključaonice za kačenje na zid (šrafovi su u paketu)</text>';
      stage.innerHTML = h; status(); return;
    }
    // bez SVG filtera (zamućenje je sporo na telefonu): senka i reljef su pomerene kopije oblika
    h += '<path d="' + L.d + '" transform="translate(1.6 2.6)" fill="#2a1a10" opacity=".13" fill-rule="evenodd"/>';
    h += '<path d="' + L.d + '" fill="' + sf + '" stroke="' + se + '" stroke-width=".8" fill-rule="evenodd"/>';
    for (const it of st.items) {
      const s = shape(it); if (!s.sil) continue;
      h += '<path data-pid="' + it.id + '" d="' + s.sil + '" transform="translate(' + it.x + ' ' + it.y + ') rotate(' + it.r + ') scale(' + (it.s || 1) + ')" fill="' + se + '" stroke="' + se + '" stroke-width=".6" opacity=".5" fill-rule="evenodd"/>';
    }
    for (const it of st.items) {
      const s = shape(it), bad = it.v && !it.v.ok; if (!s.sil) continue;
      h += '<g class="sl-it' + (bad ? ' bad' : '') + (st.sel === it.id ? ' sel' : '') + '" data-id="' + it.id + '" transform="translate(' + it.x + ' ' + it.y + ') rotate(' + it.r + ') scale(' + (it.s || 1) + ')">'
        + '<path d="' + s.sil + '" transform="translate(.5 .8)" fill="#1d120c" opacity=".28" fill-rule="evenodd"/>'
        + s.layers.map(l => (l[2] ? '<path d="' + l[1] + '" transform="translate(.35 .45)" fill="#1d120c" opacity=".3" fill-rule="evenodd"/>' : '') + '<path d="' + l[1] + '" fill="' + l[0] + '" fill-rule="evenodd"/>').join('')
        + '<path d="' + s.sil + '" fill="none" stroke="#0003" stroke-width=".4"/><path class="tint" d="' + s.sil + '" fill-rule="evenodd"/>'
        + (st.sel === it.id ? '<path class="selo" d="' + s.sil + '"/>' : '') + '</g>';
    }
    stage.innerHTML = h; status();
  }
  const NAZ = it => it.kind === 'ime' ? 'Ime' : it.kind === 'ploca' ? (it.key === 'pol' ? (st.pol === 'm' ? 'Dečak' : 'Devojčica') : PL[it.key]) : E.ukrasi[it.key].n;
  const why = v => v.low ? 'ide ispod dna' : v.hit > 12 ? 'preklapa se sa drugim' : 'na slovu samo ' + Math.round(v.pct * 100) + ' %';
  const dobro = (it, v) => it.kind === 'ime' && v.pct < MIN && v.dva >= 2 ? 'leži na slovu na ' + v.dva + ' mesta' : 'na slovu ' + Math.round((v.pct || 0) * 100) + ' %';
  const velIme = () => { const n = st.items.find(i => i.kind === 'ime'); if (!n || !spremno()) return ''; const b = shape(n).bb; return Math.round((b[2] - b[0]) * (n.s || 1) / 10) + ' cm'; };
  const losi = () => st.items.filter(i => i.v && !i.v.ok);
  function status() {
    const bad = losi(), s = document.querySelector('[data-sl-status]');
    if (s) {
      s.classList.toggle('no', bad.length > 0);
      const sa = bad.filter(i => i.v.pct === 0), lo = bad.filter(i => i.v.pct > 0);
      s.textContent = !spremno() ? '' : bad.length ? [lo.length ? 'Ne može ovako: ' + lo.map(i => NAZ(i) + ' (' + why(i.v) + ')').join(', ') + '.' : '',
        sa.length ? 'Nije stalo na slovo: ' + sa.map(NAZ).join(', ') + '. Prevucite na slovo, probajte drugi raspored ili uklonite.' : ''].join(' ').trim()
        : 'Prevucite elemente gde želite. Sve je na mestu.';
    }
    if (st._ps !== st.sel) { st._ps = st.sel; if (typeof ukrasBoje === 'function') ukrasBoje(); }
    const it = cur(), si = document.querySelector('[data-sl-sel]');
    if (si) si.textContent = it && it.v ? NAZ(it) + ' · ' + (!it.v.ok ? why(it.v) : dobro(it, it.v)) : '';
    const vi = box.querySelector('[data-sl-ime-cm]'); if (vi) vi.textContent = velIme();
    document.querySelectorAll('[data-sl-rot], [data-sl-del]').forEach(b => { b.disabled = !it || st.view !== 'front'; });
    const d = document.querySelector('[data-sl-del]'); if (d && it && it.kind === 'ime') d.disabled = true;
  }

  /* ——— prevlačenje ——— */
  let drag = null;
  const cur = () => st.items.find(i => i.id === st.sel);
  function pt(e) { const p = stage.createSVGPoint(); p.x = e.clientX; p.y = e.clientY; return p.matrixTransform(stage.getScreenCTM().inverse()); }
  if (stage) {
    stage.addEventListener('pointerdown', e => {
      if (st.view !== 'front' || !spremno()) return;
      const g = e.target.closest('.sl-it'); if (!g) { if (st.sel !== null) { st.sel = null; draw(); } return; }
      e.stopPropagation();
      const it = st.items.find(i => String(i.id) === g.dataset.id); st.sel = it.id;
      const p = pt(e); drag = { it, dx: p.x - it.x, dy: p.y - it.y, occ: occupied(it), g: null, cx: 0, cy: 0, raf: 0, ctm: stage.getScreenCTM().inverse() };
      st.items = st.items.filter(i => i !== it).concat(it);
      draw(); drag.g = stage.querySelector('[data-id="' + it.id + '"]'); drag.p = stage.querySelector('[data-pid="' + it.id + '"]');
      try { stage.setPointerCapture(e.pointerId); } catch (x) { /* nije bitno */ }
      e.preventDefault();
    });
    // Pomeranje se crta jednom po slici ekrana (requestAnimationFrame), a ne na svaki događaj prsta.
    const korak = () => {
      const d = drag; if (!d) return; d.raf = 0;
      const sp = stage.createSVGPoint(); sp.x = d.cx; sp.y = d.cy; const p = sp.matrixTransform(d.ctm), it = d.it;
      const nx = Math.round((p.x - d.dx) * 2) / 2, ny = Math.round((p.y - d.dy) * 2) / 2;
      if (nx === it.x && ny === it.y) return;
      it.x = nx; it.y = ny;
      const tr = 'translate(' + it.x + ' ' + it.y + ') rotate(' + it.r + ') scale(' + (it.s || 1) + ')';
      d.g.setAttribute('transform', tr); if (d.p) d.p.setAttribute('transform', tr);
      it.v = test(it, d.occ); d.g.classList.toggle('bad', !it.v.ok);
      const si = document.querySelector('[data-sl-sel]'); if (si) si.textContent = NAZ(it) + ' · ' + (it.v.ok ? dobro(it, it.v) : why(it.v));
    };
    stage.addEventListener('pointermove', e => {
      if (!drag) return;
      e.preventDefault(); e.stopPropagation();
      drag.cx = e.clientX; drag.cy = e.clientY;
      if (!drag.raf) drag.raf = requestAnimationFrame(korak);
    });
    const end = () => { if (!drag) return; if (drag.raf) { cancelAnimationFrame(drag.raf); korak(); } drag = null; validateAll(); draw(); };
    stage.addEventListener('pointerup', end); stage.addEventListener('pointercancel', end);
  }
  box.addEventListener('click', e => {
    const b = e.target.closest('[data-sl-ime-vel]'); if (!b) return;
    e.preventDefault(); imeVelicina(Number(b.getAttribute('data-sl-ime-vel')) > 0 ? 1.08 : 1 / 1.08); vidi();
  });
  document.addEventListener('click', e => {
    const b = e.target.closest && e.target.closest('[data-sl-rot], [data-sl-del], [data-sl-raspored], [data-sl-view]');
    if (!b) return;
    e.preventDefault();
    if (b.matches('[data-sl-view]')) {
      st.view = b.getAttribute('data-sl-view');
      document.querySelectorAll('[data-sl-view]').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
      draw(); return;
    }
    if (b.matches('[data-sl-raspored]')) { AUTO = (AUTO + 1) % RASPORED.length; b.textContent = 'Raspored ' + (AUTO + 1) + '/3'; autoAll(); return; }
    const it = cur(); if (!it) return;
    if (b.matches('[data-sl-rot]')) { it.r = (it.r + Number(b.getAttribute('data-sl-rot'))) % 360; validateAll(); draw(); return; }
    if (b.matches('[data-sl-del]') && it.kind !== 'ime') ukloni(it);
  });
  document.addEventListener('keydown', e => {
    const it = cur(); if (!it || st.view !== 'front' || /input|textarea|select/i.test(e.target.tagName)) return;
    const m = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
    if (m && stage && stage.closest('[data-slide]') && !stage.closest('[hidden]')) { it.x += m[0]; it.y += m[1]; e.preventDefault(); validateAll(); draw(); }
  });
  function ukloni(it) {
    st.items = st.items.filter(i => i !== it); st.sel = null;
    if (it.kind === 'ploca') { const c = box.querySelector('input[name="sl_ploce"][value="' + it.key + '"]'); if (c) c.checked = false; podaciPolja(); }
    validateAll(); draw(); ukrasiInfo();
  }

  /* ——— polja ——— */
  const imeEl = $('[data-sl-ime]'), slovoEl = $('[data-sl-slovo]');
  const prvoSlovo = ime => {
    const c = Array.from(ime.trim())[0];
    return c ? c.toLocaleUpperCase('sr') : '';
  };
  function popuniSlova() {
    const lista = st.pis === 'cir' ? CIR : LAT;
    slovoEl.innerHTML = lista.map(c => '<option value="' + c + '"' + (c === st.slovo ? ' selected' : '') + '>' + c + '</option>').join('');
  }
  let raf = 0;
  const zakazi = (fn) => { cancelAnimationFrame(raf); raf = requestAnimationFrame(fn); };
  function vidi() { const t = document.querySelector('[data-thumb="live"]'); if (t && t.getAttribute('aria-pressed') !== 'true') t.click(); }

  function promeniSlovo() {
    const c = st.slovo, lf = st.lf;
    return ucitajSlovo(lf, c).then(L => {
      if (c !== st.slovo || lf !== st.lf) return;
      st.L = L; SUP = null; LKEY = '';
      autoAll();
      fontoviSlova();
    }).catch(() => { $('[data-sl-err]').textContent = 'Slovo nije učitano. Osvežite stranu.'; });
  }
  function imePromena() {
    st.imeVel = false; // novo ime ili font: veličina se opet bira sama
    const v = imeEl.value.replace(/\s+/g, ' ').replace(/^\s/, '');
    st.ime = v.trim();
    const pis = /[Ѐ-ӿ]/.test(st.ime) ? 'cir' : 'lat';
    const pisPromena = pis !== st.pis;
    st.pis = pis;
    if (pisPromena) { if (st.rucno) st.rucno = false; }
    const greska = fontIme ? S.nedostaje(fontIme, st.ime) : [];
    const err = $('[data-sl-err-ime]');
    err.textContent = greska.length ? 'Ova slova imena nemaju znak: ' + greska.join(' ') + '. Izaberite drugi font imena.' : 'Latinica ili ćirilica, do 14 slova. Veliko slovo je prvo slovo imena.';
    err.classList.toggle('is-err', greska.length > 0);
    let novo = st.slovo;
    if (!st.rucno) { const p = prvoSlovo(st.ime); if (p && (pis === 'cir' ? CIR : LAT).includes(p)) novo = p; }
    if (pisPromena) { if (!(pis === 'cir' ? CIR : LAT).includes(novo)) novo = pis === 'cir' ? 'М' : 'M'; }
    if (pisPromena || novo !== st.slovo) { st.slovo = novo; popuniSlova(); promeniSlovo(); }
    else if (spremno()) {
      const n = st.items.find(i => i.kind === 'ime');
      if (n) { placeName(n); validateAll(); if (losi().length) autoAll(); else draw(); }
    }
    fontoviImena();
  }
  let tImena = 0;
  if (imeEl) {
    imeEl.addEventListener('input', () => { imeEl.classList.remove('is-err'); clearTimeout(tImena); tImena = setTimeout(imePromena, 220); });
    imeEl.addEventListener('focus', vidi);
  }
  if (slovoEl) slovoEl.addEventListener('change', () => { st.slovo = slovoEl.value; st.rucno = true; promeniSlovo(); vidi(); });

  // izgled slova: čipovi sa malim slovom u tom fontu
  function fontoviSlova() {
    LF.forEach(([lf]) => {
      const el = box.querySelector('[data-sl-lf-ikona="' + lf + '"]'); if (!el) return;
      const c = st.slovo;
      ucitajSlovo(lf, c).then(L => {
        if (c !== st.slovo) return;
        el.innerHTML = '<svg viewBox="-4 ' + (FLOOR - L.h - 4) + ' ' + (L.w + 8) + ' ' + (L.h + 8) + '" aria-hidden="true"><path d="' + L.d + '" fill="currentColor" fill-rule="evenodd"/></svg>';
      }).catch(() => {});
    });
  }
  // slova imena: čip pokazuje ime u tom fontu kad se font učita
  function fontoviImena() {
    Object.keys(NF).forEach(nf => {
      const el = box.querySelector('[data-sl-nf-ikona="' + nf + '"]'); if (!el) return;
      ucitajFont(NF[nf]).then(f => {
        const t = imeTekst().slice(0, 10), p = f.getPath(t, 0, 0, 40), b = p.getBoundingBox();
        if (!isFinite(b.x1)) return;
        el.innerHTML = '<svg viewBox="' + (b.x1 - 2) + ' ' + (b.y1 - 2) + ' ' + (b.x2 - b.x1 + 4) + ' ' + (b.y2 - b.y1 + 4) + '" aria-hidden="true"><path d="' + p.toPathData(1) + '" fill="currentColor"/></svg>';
      }).catch(() => {});
    });
  }

  box.addEventListener('change', e => {
    const t = e.target;
    if (t.name === 'sl_lf') { st.lf = t.value; promeniSlovo(); vidi(); return; }
    if (t.name === 'sl_nf') {
      st.nf = t.value;
      ucitajFont(NF[st.nf]).then(f => { if (t.value !== st.nf) return; fontIme = f; imePromena(); });
      vidi(); return;
    }
    if (t.name === 'sl_pol') { st.pol = t.value; podrazumevaneBoje(); validateAll(); draw(); return; }
    if (t.name === 'sl_ploce') { ploceIzbor(t); vidi(); return; }
    if (/^sl_b_/.test(t.name)) { rucneBoje[t.name] = true; draw(); vidi(); return; }
  });

  /* pločice */
  function ploceIzbor(t) {
    const key = t.value;
    if (t.checked && !st.items.some(i => i.kind === 'ploca' && i.key === key)) {
      const it = { id: nid++, kind: 'ploca', key, x: 0, y: 0, r: 0 };
      st.items.push(it);
      if (spremno()) { place(it); st.sel = it.id; validateAll(); draw(); }
    } else if (!t.checked) {
      st.items = st.items.filter(i => !(i.kind === 'ploca' && i.key === key)); st.sel = null;
      if (spremno()) { validateAll(); draw(); }
    }
    podaciPolja();
  }
  function podaciPolja() {
    const ima = k => st.items.some(i => i.kind === 'ploca' && i.key === k);
    const veza = { datum: 'datum', vreme: 'sat', kg: 'vaga', cm: 'lenjir' };
    Object.keys(veza).forEach(k => { const f = box.querySelector('[data-sl-pod-polje="' + k + '"]'); if (f) f.hidden = !ima(veza[k]); });
    const w = $('[data-sl-podaci]'); if (w) w.hidden = !Object.keys(veza).some(k => ima(veza[k]));
  }
  $$('[data-sl-pod]').forEach(el => {
    el.addEventListener('input', () => {
      el.classList.remove('is-err');
      st.pod[el.getAttribute('data-sl-pod')] = el.value.trim();
      zakazi(draw);
    });
    el.addEventListener('focus', vidi);
  });

  /* ukrasi */
  const brojUkrasa = () => st.items.filter(i => i.kind === 'ukras').length;
  function ukrasiInfo() {
    const n = brojUkrasa(), d = $('[data-sl-doplata]');
    if (d) {
      const v = String(n * CF.ukrasCena);
      if (d.getAttribute('data-add') !== v) { d.setAttribute('data-add', v); d.dispatchEvent(new Event('change', { bubbles: true })); }
    }
    const i = $('[data-sl-ukrasi-info]');
    if (i) i.textContent = n ? 'Ukrasa: ' + n + ' od ' + CF.maxUkrasa + ' (+' + (n * CF.ukrasCena).toLocaleString('sr-RS') + ' din). Ukras uklonite kad ga izaberete na slici.' : 'Najviše ' + CF.maxUkrasa + '. Ukras se pojavi na slovu, pa ga prevucite gde želite.';
    $$('[data-sl-ukras]').forEach(b => { b.disabled = n >= CF.maxUkrasa; });
  }
  function ukrasDugmad() {
    const w = $('[data-sl-ukrasi]'); if (!w || !E) return;
    w.innerHTML = Object.keys(E.ukrasi).map(k => {
      const u = E.ukrasi[k], bb = u.bb;
      return '<button type="button" class="sl-uk" data-sl-ukras="' + k + '"><svg viewBox="' + (bb[0] - 2) + ' ' + (bb[1] - 2) + ' ' + (bb[2] - bb[0] + 4) + ' ' + (bb[3] - bb[1] + 4) + '" aria-hidden="true">'
        + u.l.map(l => '<path d="' + l[1] + '" fill="' + hexOf(naStanju(l[0])) + '" fill-rule="evenodd" stroke="#0003" stroke-width=".3"/>').join('') + '</svg><span>' + esc(u.n) + '</span><small>+' + CF.ukrasCena + ' din</small></button>';
    }).join('');
    ukrasiInfo();
  }
  box.addEventListener('click', e => {
    const b = e.target.closest('[data-sl-ukras]'); if (!b || !spremno()) return;
    if (brojUkrasa() >= CF.maxUkrasa) return;
    const it = { id: nid++, kind: 'ukras', key: b.getAttribute('data-sl-ukras'), x: 0, y: 0, r: 0 };
    st.items.push(it); place(it); st.sel = it.id; validateAll(); draw(); ukrasiInfo(); vidi();
  });

  /* boje: podrazumevane po polu dok ih kupac sam ne promeni */
  const rucneBoje = {};
  function postaviBoju(name, id) {
    if (rucneBoje[name]) return;
    const r = box.querySelector('input[name="' + name + '"][value="' + naStanju(id) + '"]');
    if (!r) return;
    r.checked = true;
    const n = r.closest('[data-cp]') && r.closest('[data-cp]').querySelector('[data-cp-name]');
    if (n) n.textContent = r.dataset.label || '';
  }
  function podrazumevaneBoje() {
    const m = st.pol === 'm';
    postaviBoju('sl_b_slovo', m ? 'plava' : 'roze');
    postaviBoju('sl_b_ime', 'bela');
    postaviBoju('sl_b_ploce', m ? 'plava' : 'roze');
  }

  // pločice ne mogu biti bele: natpis na njima je beo
  (function () {
    const r = box.querySelector('[data-sl-ploce-boja] input[value="bela"]');
    if (r) r.closest('label').hidden = true;
  })();

  /* boje izabranog ukrasa: kupac menja boju svakog dela (npr. roze → plava za dečaka) */
  function ukrasBoje() {
    const w = $('[data-sl-uk-boje]'); if (!w) return;
    const it = cur();
    if (!it || it.kind !== 'ukras' || !E) { w.hidden = true; w.innerHTML = ''; return; }
    const u = E.ukrasi[it.key], slojevi = [];
    u.l.forEach(l => { if (!slojevi.includes(l[0])) slojevi.push(l[0]); });
    const boja = s => (it.c && it.c[s]) || naStanju(s);
    w.hidden = false;
    w.innerHTML = '<p class="flabel">Boje: ' + esc(u.n) + '</p>' + slojevi.map(s => '<div class="sl-ukb"><span>' + esc(nazivBoje(s)) + ' deo</span><div class="cp-list">'
      + BOJE.map(b => '<button type="button" class="cp-sw sl-sw" data-sl-ukb="' + s + '" data-v="' + b.id + '" aria-label="' + esc(b.label) + '" title="' + esc(b.label) + '" aria-pressed="' + (boja(s) === b.id) + '"><span class="cp-dot" style="background:' + b.face + '"></span></button>').join('')
      + '</div></div>').join('');
  }
  box.addEventListener('click', e => {
    const b = e.target.closest('[data-sl-ukb]'); if (!b) return;
    const it = cur(); if (!it || it.kind !== 'ukras') return;
    it.c = Object.assign({}, it.c, { [b.getAttribute('data-sl-ukb')]: b.getAttribute('data-v') });
    ukrasBoje(); draw();
  });

  /* ——— porudžbina ——— */
  function stanjeZaPorudzbinu() {
    const b = boje();
    return {
      ime: st.ime, slovo: st.slovo, pismo: st.pis, fontSlova: st.lf, fontImena: st.nf, pol: st.pol,
      podaci: { datum: st.pod.datum, vreme: st.pod.vreme, kg: st.pod.kg, cm: st.pod.cm },
      boje: b,
      elementi: st.items.map(i => {
        const o = { vrsta: i.kind, kljuc: i.kind === 'ploca' && i.key === 'pol' ? polKljuc() : i.key, x: +i.x.toFixed(2), y: +i.y.toFixed(2), r: i.r || 0, s: +((i.s || 1).toFixed(3)) };
        if (i.kind === 'ukras') {
          o.boje = {};
          E.ukrasi[i.key].l.forEach(l => { o.boje[l[0]] = (i.c && i.c[l[0]]) || naStanju(l[0]); });
        }
        return o;
      }),
    };
  }
  function greska(sel, msg, el) {
    const e = $(sel); if (e) e.textContent = msg;
    if (el) { el.classList.add('is-err'); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.focus({ preventScroll: true }); }
    return null;
  }
  function proveri() {
    $('[data-sl-err]').textContent = '';
    if (!spremno()) return greska('[data-sl-err]', 'Pregled se još učitava, sačekajte trenutak.');
    if (!st.ime) return greska('[data-sl-err-ime]', 'Upišite ime bebe.', imeEl);
    if (fontIme && S.nedostaje(fontIme, st.ime).length) return greska('[data-sl-err-ime]', 'Izabrana slova imena nemaju sve znakove. Izaberite drugi font imena.', imeEl);
    const ima = k => st.items.some(i => i.kind === 'ploca' && i.key === k);
    const pp = { datum: ['datum', /^\d{4}-\d{2}-\d{2}$/, 'Upišite datum rođenja.'], vreme: ['sat', /^\d{1,2}:\d{2}$/, 'Upišite vreme rođenja.'], kg: ['vaga', /^\d{1,2}([.,]\d{1,3})?$/, 'Upišite kilažu, npr. 3,25.'], cm: ['lenjir', /^\d{2}([.,]\d)?$/, 'Upišite dužinu u cm, npr. 52.'] };
    for (const k of Object.keys(pp)) {
      if (!ima(pp[k][0])) continue;
      const el = box.querySelector('[data-sl-pod="' + k + '"]');
      if (!pp[k][1].test(st.pod[k] || '')) { vidi(); return greska('[data-sl-err]', pp[k][2], el); }
    }
    validateAll(); draw();
    const bad = losi();
    if (bad.length) { vidi(); const s = document.querySelector('[data-sl-status]'); if (s) s.scrollIntoView({ behavior: 'smooth', block: 'center' }); return greska('[data-sl-err]', 'Na slici ' + (bad.length === 1 ? 'je jedan element crven' : 'su elementi crveni') + ': ' + bad.map(NAZ).join(', ') + '. Prevucite ih na slovo, izaberite drugi raspored ili ih uklonite.'); }
    return stanjeZaPorudzbinu();
  }
  function linije(o) {
    const out = ['Ime: ' + o.ime, 'Slovo: ' + o.slovo + ' (' + LF.find(f => f[0] === o.fontSlova)[1] + ')', 'Slova imena: ' + NF[o.fontImena]];
    const pl = o.elementi.filter(i => i.vrsta === 'ploca').map(i => i.kljuc.startsWith('pol') ? (i.kljuc === 'pol-m' ? 'dečak' : 'devojčica') : PL[i.kljuc]);
    if (pl.length) out.push('Pločice: ' + pl.join(', '));
    const uk = o.elementi.filter(i => i.vrsta === 'ukras').map(i => E.ukrasi[i.kljuc].n);
    if (uk.length) out.push('Ukrasi: ' + uk.join(', '));
    const nap = form && form.querySelector('[name="napomena"]');
    if (nap && nap.value.trim()) out.push('Napomena: ' + nap.value.trim());
    return out;
  }
  let radi = false;
  function posalji(mod, btn) {
    const o = proveri();
    if (!o) return;
    const bu = form ? JSON.parse(form.getAttribute('data-bu') || '{}') : {};
    const q = form && form.querySelector('[name="quantity"]');
    const kom = Math.max(1, Math.min(50, parseInt(q && q.value, 10) || 1));
    if (mod === 'msg') { if (window.bumbaruOrder) window.bumbaruOrder(bu.id, linije(o), kom, { t: bu.naslov, u: location.href.split('#')[0], i: bu.slika }); return; }
    if (radi || !CFG.ajax) return;
    radi = true; if (btn) btn.classList.add('busy');
    const nap = form && form.querySelector('[name="napomena"]');
    const body = new URLSearchParams();
    body.set('product_id', String(bu.pid)); body.set('quantity', String(kom));
    body.set('bu_json', JSON.stringify(Object.assign({}, o, { napomena: nap ? nap.value : '' })));
    fetch(CFG.ajax.replace('%%endpoint%%', 'bumbaru_add'), { method: 'POST', body, credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
      .then(r => r.json())
      .then(j => {
        if (!j || !j.ok) { if (window.bumbaruToast) window.bumbaruToast('<span><strong>Nije dodato u korpu</strong><span>' + esc((j && j.msg) || 'Pokušajte ponovo.') + '</span></span>', 'err'); return; }
        if (mod === 'checkout' && j.checkout) { location.href = j.checkout; return; }
        if (mod === 'cart' && j.cart) { location.href = j.cart; return; }
        if (window.bumbaruSetCartFragments) window.bumbaruSetCartFragments(j.fragments, j.count);
        if (window.bumbaruToast) window.bumbaruToast((bu.slika ? '<img src="' + esc(bu.slika) + '" alt="" width="48" height="48" />' : '') + '<span><strong>Dodato u korpu</strong><span>' + esc(j.naziv || bu.naslov) + ' · ' + esc(o.ime) + '</span></span><a class="btn btn-sm" href="' + esc(j.cart) + '">Korpa</a><a class="btn btn-sm btn-primary" href="' + esc(j.checkout) + '">Plaćanje</a>');
      })
      .catch(() => { if (window.bumbaruToast) window.bumbaruToast('<span><strong>Nije dodato u korpu</strong><span>Proverite internet i pokušajte ponovo.</span></span>', 'err'); })
      .then(() => { radi = false; if (btn) btn.classList.remove('busy'); });
  }
  // Hvata dugmad pre product.js (faza hvatanja), pa u korpu ide raspored sa ove strane.
  document.addEventListener('click', ev => {
    const b = ev.target.closest && ev.target.closest('[data-add], [data-checkout], [data-messenger-order], [data-sbar-add], [data-sbar-buy]');
    if (!b || (b.matches('[data-add]') && b.tagName !== 'BUTTON')) return;
    ev.preventDefault(); ev.stopPropagation();
    posalji(b.matches('[data-messenger-order]') ? 'msg' : b.matches('[data-checkout]') ? 'checkout' : b.matches('[data-sbar-buy]') ? 'cart' : 'add', b);
  }, true);
  document.addEventListener('submit', ev => { if (ev.target !== form) return; ev.preventDefault(); ev.stopPropagation(); posalji('checkout', ev.submitter); }, true);

  /* ——— početak ——— */
  st.lf = val('sl_lf') || 'yeseva'; st.nf = val('sl_nf') || 'pacifico'; st.pol = val('sl_pol') || 'z';
  const izAdrese = new URLSearchParams(location.search).get('ime');
  if (izAdrese && imeEl && !imeEl.value) imeEl.value = izAdrese.slice(0, 14);
  if (imeEl && imeEl.value.trim()) {
    st.ime = imeEl.value.trim();
    st.pis = /[\u0400-\u04FF]/.test(st.ime) ? 'cir' : 'lat';
    const p = prvoSlovo(st.ime), lista = st.pis === 'cir' ? CIR : LAT;
    st.slovo = lista.includes(p) ? p : lista[lista.indexOf(st.pis === 'cir' ? 'М' : 'M')];
  }
  popuniSlova(); podrazumevaneBoje(); draw();
  const pocetne = $$('input[name="sl_ploce"]:checked').map(c => c.value);
  st.items = [{ id: nid++, kind: 'ime', key: 'ime', x: 0, y: 0, r: 0 }].concat(pocetne.map(k => ({ id: nid++, kind: 'ploca', key: k, x: 0, y: 0, r: 0 })));
  podaciPolja();
  Promise.all([getJSON(CF.url + 'elementi.json?v=' + CF.v), ucitajFont('NunitoXB'), ucitajFont(NF[st.nf]), ucitajSlovo(st.lf, st.slovo)])
    .then(r => {
      E = r[0]; fontTekst = r[1]; fontIme = r[2]; st.L = r[3];
      ukrasDugmad();
      autoAll();
      fontoviSlova(); fontoviImena();
    })
    .catch(() => { const e = $('[data-sl-err]'); if (e) e.textContent = 'Pregled nije učitan. Osvežite stranu.'; });
})();
