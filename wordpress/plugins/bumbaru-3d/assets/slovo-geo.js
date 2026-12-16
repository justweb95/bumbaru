/* Bumbaru – slovo za bebu: zajednička geometrija za pregled na sajtu i za 3MF u administraciji.
 *
 * Sve je u mm, u koordinatama crteža (y nadole). Slovo stoji dnom na y = 250 (M.FLOOR).
 * Elementi (ime, pločice, ukrasi) imaju svoje lokalne koordinate oko (0, 0) i postavljaju se sa
 * { x, y, r (stepeni, kao SVG rotate), s (razmera) }.
 * Ime i tekst na pločicama se prave ovde iz fonta (opentype.js), pa su pregled i 3MF isti.
 * Potrebni su BumbaruGen (gen/bumbaru-gen.js) i ClipperLib.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory(require('./gen/bumbaru-gen.js'));
  else root.BumbaruSlovoGeo = factory(root.BumbaruGen);
})(typeof self !== 'undefined' ? self : this, function (G) {
  'use strict';

  var M = {
    FLOOR: 250,
    SLOVO: 27,        // debljina slova (mm)
    DZEP: 2,          // dubina udubljenja za elemente
    ZAZOR: 0.3,       // zazor udubljenja oko elementa, po strani
    IME: 5,           // debljina imena (viri 3 mm)
    PL: 3,            // osnova pločice i ukrasa
    PL_UK: 1,         // natpis i ukras na pločici, iznad osnove
    IME_DEB: 1,       // ime se podebljava 1 mm
    MOST: 3.2,        // mostić između delova imena
    IME_W: 200, IME_H: 62,
    KLJ_R: 4.5, KLJ_PROREZ: 4.4, KLJ_KANAL: 9, KLJ_DUZ: 10, KLJ_Z1: 3, KLJ_Z2: 6,
    MIN_NA_SLOVU: 0.6, ZID: 3.5, RAZMAK: 4.6, RAZMAK_IME: 3.6,
  };
  var MESECI = {
    lat: ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul', 'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'],
    cir: ['јануар', 'фебруар', 'март', 'април', 'мај', 'јун', 'јул', 'август', 'септембар', 'октобар', 'новембар', 'децембар'],
  };
  var KRATKO = {
    lat: ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec'],
    cir: ['јан', 'феб', 'мар', 'апр', 'мај', 'јун', 'јул', 'авг', 'сеп', 'окт', 'нов', 'дец'],
  };
  var PRIMER = { datum: '2026-05-14', vreme: '10:10', kg: '3,2', cm: '52' };

  var DC = {};
  function polys(d, rule) {
    var k = (rule || 'e') + d.length + d.slice(0, 64) + d.slice(-32);
    if (!DC[k]) DC[k] = d ? G.fill(G.parsePath(d), rule || 'evenodd') : [];
    return DC[k];
  }
  function dOf(paths) {
    return G.exPolys(paths).map(function (e) {
      return [e.outer].concat(e.holes).map(function (r) {
        return 'M' + r.map(function (p) { return (+p[0].toFixed(2)) + ' ' + (+p[1].toFixed(2)); }).join('L') + 'Z';
      }).join('');
    }).join('');
  }
  function bbOf(paths) {
    var x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
    paths.forEach(function (p) {
      p.forEach(function (q) {
        var x = q.X / 1000, y = q.Y / 1000;
        if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y;
      });
    });
    return x0 === Infinity ? [0, 0, 0, 0] : [x0, y0, x1, y1];
  }
  /** Pomeri/okreni/skaliraj Clipper putanje (mm). */
  function xf(paths, fn) {
    return paths.map(function (p) {
      return p.map(function (q) { var r = fn(q.X / 1000, q.Y / 1000); return { X: Math.round(r[0] * 1000), Y: Math.round(r[1] * 1000) }; });
    });
  }
  /** Lokalno → slovo (isto kao SVG transform="translate(x y) rotate(r) scale(s)"). */
  function uSvet(paths, it) {
    var a = (it.r || 0) * Math.PI / 180, c = Math.cos(a), s = Math.sin(a), k = it.s || 1;
    return xf(paths, function (x, y) { return [it.x + k * (x * c - y * s), it.y + k * (x * s + y * c)]; });
  }

  /** Znakovi koje font nema (biće kvadratići), bez razmaka. */
  function nedostaje(font, txt) {
    var out = [];
    Array.from(txt).forEach(function (ch) {
      if (/\s/.test(ch)) return;
      if (!font.charToGlyphIndex(ch) && out.indexOf(ch) < 0) out.push(ch);
    });
    return out;
  }

  function subsBB(subs) {
    var x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
    subs.forEach(function (s) {
      s.pts.forEach(function (q) { if (q[0] < x0) x0 = q[0]; if (q[0] > x1) x1 = q[0]; if (q[1] < y0) y0 = q[1]; if (q[1] > y1) y1 = q[1]; });
    });
    return [x0, y0, x1, y1];
  }

  /** Ime: jedan komad (podebljano 1 mm, delovi spojeni mostićima), centrirano oko (0, 0), najviše 200 × 62 mm. */
  var IC = {};
  function ime(font, txt, kljucFonta) {
    var key = (kljucFonta || '') + '|' + txt;
    if (IC[key]) return IC[key];
    var subs = G.fontPathToSubs(font.getPath(txt, 0, 0, 100));
    if (!subs.length) return null;
    var b = subsBB(subs), w = b[2] - b[0], h = b[3] - b[1];
    if (!(w > 0 && h > 0)) return null;
    var k = Math.min(M.IME_W / w, M.IME_H / h), cx = (b[0] + b[2]) / 2, cy = (b[1] + b[3]) / 2;
    subs.forEach(function (s) { s.pts = s.pts.map(function (q) { return [(q[0] - cx) * k, (q[1] - cy) * k]; }); });
    var p = G.grow(G.fill(subs, 'nonzero'), M.IME_DEB);
    p = G.connectIslands([], p, M.MOST);
    var bb = bbOf(p), ox = (bb[0] + bb[2]) / 2, oy = (bb[1] + bb[3]) / 2;
    p = xf(p, function (x, y) { return [x - ox, y - oy]; });
    var r = { paths: p, d: dOf(p), bb: [bb[0] - ox, bb[1] - oy, bb[2] - ox, bb[3] - oy] };
    IC[key] = r;
    var ks = Object.keys(IC);
    if (ks.length > 40) delete IC[ks[0]];
    return r;
  }

  /** Tekst na pločici: visina velikog slova cap, centriran u (cx, cy), najšire maxw (inače se smanji). */
  function tekst(font, s, cx, cy, maxw, cap) {
    var upm = font.unitsPerEm, ch = (font.tables.os2 && font.tables.os2.sCapHeight) || 0.7 * upm;
    var size = cap * upm / ch, p = font.getPath(s, 0, 0, size), b = p.getBoundingBox(), w = b.x2 - b.x1;
    if (w > maxw) { size *= maxw / w; cap *= maxw / w; p = font.getPath(s, 0, 0, size); b = p.getBoundingBox(); }
    var dx = cx - (b.x1 + b.x2) / 2, dy = cy + cap / 2;
    var subs = G.fontPathToSubs(p);
    subs.forEach(function (q) { q.pts = q.pts.map(function (t) { return [t[0] + dx, t[1] + dy]; }); });
    return { paths: G.fill(subs, 'nonzero'), cap: cap };
  }

  function datumDelovi(v) {
    var m = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(v || '');
    return m ? { god: +m[1], mes: +m[2], dan: +m[3] } : null;
  }

  /** Natpisi pločice iz podataka (pod: { datum: 'YYYY-MM-DD', vreme: 'HH:MM', kg: '3,2', cm: '52' }). */
  function natpisi(key, pod, pis) {
    pod = pod || {};
    var cir = pis === 'cir';
    if (key === 'datum') {
      var d = datumDelovi(pod.datum) || datumDelovi(PRIMER.datum);
      return [[d.dan + '. ' + MESECI[cir ? 'cir' : 'lat'][d.mes - 1], d.dan + '. ' + KRATKO[cir ? 'cir' : 'lat'][d.mes - 1]], [String(d.god)]];
    }
    if (key === 'sat') return [[pod.vreme || PRIMER.vreme]];
    if (key === 'vaga') return [[(pod.kg || PRIMER.kg) + (cir ? ' кг' : ' kg')]];
    if (key === 'lenjir') return [[(pod.cm || PRIMER.cm) + (cir ? ' цм' : ' cm')]];
    return [];
  }

  /** Pločica: { osn, ak, tx } (Clipper, lokalno), d za crtanje i bb. */
  var PC = {};
  function ploca(E, key, pod, pis, font) {
    var P = E.ploce[key];
    if (!P) return null;
    var nat = natpisi(key, pod, pis), ck = key + '|' + pis + '|' + JSON.stringify(nat) + (key === 'sat' ? pod && pod.vreme : '');
    if (PC[ck]) return PC[ck];
    var tx = P.tx ? polys(P.tx).slice() : [];
    nat.forEach(function (varijante, i) {
      var t = P.txt[i];
      if (!t || !font) return;
      var r = tekst(font, varijante[0], t[0], t[1], t[2], E.cap);
      if (varijante[1] && r.cap < E.cap * 0.84) r = tekst(font, varijante[1], t[0], t[1], t[2], E.cap);
      tx = tx.concat(r.paths);
    });
    if (key === 'sat' && P.sat) {
      var vm = /^(\d{1,2}):(\d{2})$/.exec((pod && pod.vreme) || PRIMER.vreme) || [0, 10, 10];
      var h = +vm[1], m = +vm[2], am = m * 6 * Math.PI / 180, ah = ((h % 12) * 30 + m * 0.5) * Math.PI / 180, S = P.sat;
      var ruka = function (a, L, w) { return G.stroke([{ pts: [[S.cx, S.cy], [S.cx + Math.sin(a) * L, S.cy - Math.cos(a) * L]], closed: false }], w); };
      tx = tx.concat(ruka(ah, S.h[0], S.h[1]), ruka(am, S.m[0], S.m[1]));
    }
    tx = G.union(tx);
    var r = { osn: polys(P.osn), ak: polys(P.ak), tx: tx, bb: P.bb, d: { osn: P.osn, ak: P.ak, tx: dOf(tx) } };
    PC[ck] = r;
    var ks = Object.keys(PC);
    if (ks.length > 60) delete PC[ks[0]];
    return r;
  }

  /* ——— ključaonice (pozadi): ulaz Ø9, prorez 4,4 mm nagore; iznad proreza kanal 9 mm za glavu šrafa ——— */
  function kljucaonica(p, sirina) {
    var x = p[0], y = p[1], h = sirina / 2, L = M.KLJ_DUZ;
    var R = Math.round, pravoug = [[{ X: R((x - h) * 1000), Y: R((y - L) * 1000) }, { X: R((x + h) * 1000), Y: R((y - L) * 1000) }, { X: R((x + h) * 1000), Y: R(y * 1000) }, { X: R((x - h) * 1000), Y: R(y * 1000) }]];
    return G.union(G.circle(x, y, M.KLJ_R).concat(pravoug, G.circle(x, y - L, h)));
  }
  function kljucaoniceD(L) {
    return (L.kp || []).map(function (p) { return dOf(kljucaonica(p, M.KLJ_PROREZ)); }).join('');
  }

  return {
    M: M, MESECI: MESECI, PRIMER: PRIMER,
    polys: polys, dOf: dOf, bbOf: bbOf, xf: xf, uSvet: uSvet,
    nedostaje: nedostaje, ime: ime, tekst: tekst, ploca: ploca, natpisi: natpisi, datumDelovi: datumDelovi,
    kljucaonica: kljucaonica, kljucaoniceD: kljucaoniceD,
  };
});
