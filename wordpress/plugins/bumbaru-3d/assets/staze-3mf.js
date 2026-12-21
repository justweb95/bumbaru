/* Bumbaru 3D: 3MF trkačke staze za štampu (tip „staza”, includes/staze-admin.php).
 *
 * Od podataka staze (assets/staze/<id>.json, isti kao za podlogu) pravi delove u pravom položaju na A4 papiru,
 * pa se posle štampe svaki deo lepi tačno na svoju isprekidanu oznaku na podlozi:
 *  - SVE BELO JE 0–3 mm (osnova staze, pit-lejn, kružići, pločice), a sve u boji je iznad 3 mm: štampač prvo
 *    štampa samo belo, pa tek posle 3 mm menja boje (od 2.8.2 sve je 1 mm niže nego u 2.8.1, da staza sa distancerom od 5 mm stane u ram);
 *  - staza: bela osnova 5 mm široka; pit-lejn bela 2,4 mm; preko osnove staza u bojama sektora 2,6 mm široka,
 *    3–4,5 mm (crvena, plava, žuta); start/cilj je prekid obojene staze (vidi se bela osnova), bez belog iznad 3 mm;
 *  - kružići krivina Ø 9 mm, broj u boji sektora 3–3,6 mm (štampa licem nagore, ironing);
 *  - pločice sektora 26 × 8 mm i PIT IN / PIT OUT 19 × 7 mm, natpis 3–3,6 mm.
 * Ukupno 4 boje (bela, crvena, plava, žuta), najviše 4 u štampaču.
 * Radi u pregledaču i u Node-u (provera); potrebni su BumbaruGen (assets/gen/bumbaru-gen.js) i opentype Font
 * (Montserrat ExtraBold, isti kao natpisi na podlozi).
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory(require('./gen/bumbaru-gen.js'));
  else root.BumbaruStaze3MF = factory(root.BumbaruGen);
})(typeof self !== 'undefined' ? self : this, function (G) {
  'use strict';
  var H = 297; // A4 visina: papir ima y nadole, 3MF y nagore
  var BOJE = [
    { boja: 'bela', bojaNaziv: 'Bela', hex: '#F3EEE5' },
    { boja: 'crvena', bojaNaziv: 'Crvena (sektor 1)', hex: '#B3312A' },
    { boja: 'plava', bojaNaziv: 'Plava (sektor 2)', hex: '#2F6DB5' },
    { boja: 'zuta', bojaNaziv: 'Žuta (sektor 3)', hex: '#F2C230' },
    { boja: 'zelena', bojaNaziv: 'Zelena (sektor 4)', hex: '#2F5B3B' }, // samo staze sa 4 sektora (MotoGP), štampa se odvojeno
  ];
  var MERE = { osnova: 5, osnovaZ: 3, staza: 2.6, stazaZ: 1.5, pit: 2.4, pitZ: 3, plocaZ: 3, slovaZ: 0.6, krug: 4.5 };
  var NATPIS = { sr: 'SEKTOR', en: 'SECTOR' };

  /** Boja sektora: 1 crvena, 2 plava, 3 žuta, 4 zelena (samo MotoGP).
   * Sa 4 sektora treba 5 boja, a štampač ima 4, pa se pravi u dve štampe:
   *  - ploča 1 (bela, crvena, plava, žuta): cela bela osnova sa sektorima 1–3; na mestu sektora 4 je žleb 0,6 mm;
   *  - ploča 2 (bela, zelena): traka sektora 4 koja se lepi u žleb, i kružići/pločice sektora 4.
   * Kad se sklopi, sve je iste visine kao kod staza sa 3 sektora (4,5 mm). */
  function sb(n) { return n || 1; }
  var ZLEB = { dubina: 0.6, zazor: 0.25 };

  /** Clipper putanje u koordinatama papira → poligoni za 3MF (y nagore). */
  function poligoni(paths) {
    var A = function (r) { var x = 0; for (var i = 0, n = r.length; i < n; i++) x += r[i][0] * r[(i + 1) % n][1] - r[(i + 1) % n][0] * r[i][1]; return Math.abs(x / 2); };
    return G.exPolys(paths).filter(function (e) { return A(e.outer) > 0.3; }).map(function (e) {
      e.holes = e.holes.filter(function (r) { return A(r) > 0.05; });
      var f = function (r) { return r.map(function (p) { return [p[0], H - p[1]]; }); };
      return { outer: f(e.outer), holes: e.holes.map(f) };
    });
  }
  function deo(naziv, b, paths, z0, z1) {
    var oblik = poligoni(paths);
    return { naziv: naziv, boja: BOJE[b].boja, bojaNaziv: BOJE[b].bojaNaziv, hex: BOJE[b].hex, oblik: oblik, mesh: G.extrude(oblik, z0, z1) };
  }
  function zaobljen(cx, cy, w, h, r) {
    var pts = [], n = 8, x0 = cx - w / 2, y0 = cy - h / 2, x1 = cx + w / 2, y1 = cy + h / 2;
    [[x1 - r, y0 + r, -90], [x1 - r, y1 - r, 0], [x0 + r, y1 - r, 90], [x0 + r, y0 + r, 180]].forEach(function (c) {
      for (var k = 0; k <= n; k++) {
        var a = (c[2] + 90 * k / n) * Math.PI / 180;
        pts.push([c[0] + r * Math.cos(a), c[1] + r * Math.sin(a)]);
      }
    });
    return G.fill([{ pts: pts, closed: true }]);
  }
  /** Natpis (Montserrat ExtraBold) u centru (cx, cy), najviše w × h mm. */
  function natpis(font, text, cx, cy, w, h) {
    var p = font.getPath(text, 0, 0, 10);
    var subs = G.fontPathToSubs(p), x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
    subs.forEach(function (s) { s.pts.forEach(function (q) { x0 = Math.min(x0, q[0]); x1 = Math.max(x1, q[0]); y0 = Math.min(y0, q[1]); y1 = Math.max(y1, q[1]); }); });
    var k = Math.min(w / (x1 - x0), h / (y1 - y0)), mx = (x0 + x1) / 2, my = (y0 + y1) / 2;
    subs.forEach(function (s) { s.pts = s.pts.map(function (q) { return [cx + (q[0] - mx) * k, cy + (q[1] - my) * k]; }); });
    return G.fill(subs, 'nonzero');
  }

  /**
   * D = podaci staze, o = { jezik: 'sr'|'en', font: opentype.Font }.
   * Vraća { items, bajtovi (3MF), delova }.
   */
  function napravi(D, o) {
    o = o || {};
    var items = [], M = MERE;
    var full = G.parsePath(D.full);
    var osnova = G.stroke(full, M.osnova);
    var cetiri = D.sec.length === 4, dz = M.osnovaZ - ZLEB.dubina;
    var delovi = cetiri ? [] : [deo('Staza – bela osnova', 0, osnova, 0, M.osnovaZ)];
    if (D.pit) {
      var pit = G.diff(G.stroke(G.parsePath(D.pit.d), M.pit), osnova);
      if (pit.length) delovi.push(deo('Pit-lejn – bela', 0, pit, 0, M.pitZ));
    }
    // start/cilj: obojena staza je tu prekinuta 1,6 mm, pa se vidi bela osnova (iznad 3 mm nema bele, manje zamena boje)
    var sf = D.sf, a = sf[2] * Math.PI / 180, ux = Math.cos(a), uy = Math.sin(a);
    var bela = G.fill([{ pts: [[-0.8, -4], [0.8, -4], [0.8, 4], [-0.8, 4]].map(function (q) { return [sf[0] + q[0] * ux - q[1] * uy, sf[1] + q[0] * uy + q[1] * ux]; }), closed: true }]);
    if (cetiri) {
      var s3 = G.parsePath(D.sec[2]), s4 = G.parsePath(D.sec[3]), s1 = G.parsePath(D.sec[0]), z = ZLEB.zazor;
      // žleb i traka: na kraju kod sektora 3 traka naleže na žutu, a kod starta ostaje prekid
      var zleb = G.diff(G.diff(G.diff(G.stroke(s4, M.staza + 2 * z), G.stroke(s3, M.staza)), bela), G.stroke(s1, M.staza));
      delovi.push(deo('Staza – bela osnova', 0, osnova, 0, dz));
      delovi.push(deo('Staza – bela osnova (gore, sa žlebom)', 0, G.diff(osnova, zleb), dz, M.osnovaZ));
      var bela2 = G.fill([{ pts: [[-0.8 - z, -4], [0.8 + z, -4], [0.8 + z, 4], [-0.8 - z, 4]].map(function (q) { return [sf[0] + q[0] * ux - q[1] * uy, sf[1] + q[0] * uy + q[1] * ux]; }), closed: true }]);
      var t4 = G.diff(G.diff(G.diff(G.stroke(s4, M.staza), G.stroke(s3, M.staza + 2 * z)), bela2), G.stroke(s1, M.staza + 2 * z));
      items.push({ naziv: 'Traka sektor 4 (lepi se u žleb)', x: 0, y: 0, ploca: 2, delovi: [deo('Traka – sektor 4', 4, t4, 0, ZLEB.dubina + M.stazaZ)] });
    }
    D.sec.forEach(function (d, i) {
      if (i === 3) return;
      var traka = G.inter(G.stroke(G.parsePath(d), M.staza), osnova);
      traka = G.diff(traka, bela);
      delovi.push(deo('Staza – sektor ' + (i + 1), sb(i + 1), traka, M.osnovaZ, M.osnovaZ + M.stazaZ));
    });
    items.unshift({ naziv: 'Staza ' + (D.facts && D.facts.title_sr || D.id), x: 0, y: 0, delovi: delovi });

    var font = o.font;
    D.turns.forEach(function (t) {
      var b = sb(t[3]), kr = G.circle(t[0], t[1], M.krug), d = [deo('Krivina ' + t[2] + ' – bela', 0, kr, 0, M.plocaZ)];
      if (font) d.push(deo('Krivina ' + t[2] + ' – broj', b, G.inter(natpis(font, String(t[2]), t[0], t[1], 6.6, 5.5), kr), M.plocaZ, M.plocaZ + M.slovaZ));
      items.push({ naziv: 'Krivina ' + t[2], ploca: b === 4 ? 2 : 1, x: 0, y: 0, delovi: d });
    });
    var nat = NATPIS[o.jezik === 'en' ? 'en' : 'sr'];
    D.labs.forEach(function (t) {
      var pl = zaobljen(t[0], t[1], 26, 8, 1.6), d = [deo('Sektor ' + t[2] + ' – bela', 0, pl, 0, M.plocaZ)];
      if (font) d.push(deo('Sektor ' + t[2] + ' – natpis', sb(t[2]), natpis(font, nat + ' ' + t[2], t[0], t[1], 22.5, 4.5), M.plocaZ, M.plocaZ + M.slovaZ));
      items.push({ naziv: 'Pločica sektor ' + t[2], ploca: t[2] === 4 ? 2 : 1, x: 0, y: 0, delovi: d });
    });
    if (D.pit) D.pit.tags.forEach(function (t) {
      var pl = zaobljen(t[0], t[1], 19, 7, 1.4), d = [deo('PIT ' + t[2] + ' – bela', 0, pl, 0, M.plocaZ)];
      if (font) d.push(deo('PIT ' + t[2] + ' – natpis', sb(t[3]), natpis(font, 'PIT ' + t[2], t[0], t[1], 16, 4), M.plocaZ, M.plocaZ + M.slovaZ));
      items.push({ naziv: 'PIT ' + t[2], ploca: t[3] === 4 ? 2 : 1, x: 0, y: 0, delovi: d });
    });
    var naslov = 'Trkačka staza ' + (D.facts && D.facts.title_sr || D.id);
    if (cetiri) {
      var p1 = items.filter(function (i) { return i.ploca !== 2; }), p2 = items.filter(function (i) { return i.ploca === 2; });
      return { items: items, bajtovi: G.to3MF(p1, { naslov: naslov + ' – ploča 1' }), bajtovi2: G.to3MF(p2, { naslov: naslov + ' – ploča 2 (sektor 4)' }), delova: items.length };
    }
    return { items: items, bajtovi: G.to3MF(items, { naslov: naslov }), delova: items.length };
  }

  return { napravi: napravi, mere: MERE, boje: BOJE };
});
