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
   * Sa 4 sektora treba 5 boja, a štampač ima 4, pa se (vlasnik, 21. 12. 2026) delovi štampaju odvojeno i lepe:
   *  - osnova: samo bela, 0–3 mm, sa žlebom 1 mm celom dužinom staze (na startu žleb ima prekid 1,6 mm);
   *  - traka po sektoru: svaka u svojoj boji, jedan fajl = jedna boja, 2,5 mm (1 mm u žlebu + 1,5 mm iznad);
   *  - kružići i pločice u jednom komadu kao kod staza sa 3 sektora, u dve štampe (sektori 1–3, pa sektor 4).
   * Sklopljeno je iste visine kao staze sa 3 sektora (4,5 mm). */
  function sb(n) { return n || 1; }
  var ZLEB = { dubina: 1, zazor: 0.25 }; // zazor po strani; na strani „Skini 3MF” može 0,15 / 0,25 / 0,35 (o.zazor)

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
   * D = podaci staze, o = { jezik: 'sr'|'en', font: opentype.Font, zazor: mm (samo 4 sektora) }.
   * Vraća { items, bajtovi (3MF), delova }.
   */
  function napravi(D, o) {
    o = o || {};
    var items = [], M = MERE;
    var full = G.parsePath(D.full);
    var osnova = G.stroke(full, M.osnova);
    var cetiri = D.sec.length === 4, trake = [];
    var delovi = cetiri ? [] : [deo('Staza – bela osnova', 0, osnova, 0, M.osnovaZ)];
    if (D.pit) {
      var pit = G.diff(G.stroke(G.parsePath(D.pit.d), M.pit), osnova);
      if (pit.length) delovi.push(deo('Pit-lejn – bela', 0, pit, 0, M.pitZ));
    }
    // start/cilj: obojena staza je tu prekinuta 1,6 mm, pa se vidi bela osnova (iznad 3 mm nema bele, manje zamena boje)
    var sf = D.sf, a = sf[2] * Math.PI / 180, ux = Math.cos(a), uy = Math.sin(a);
    var bela = G.fill([{ pts: [[-0.8, -4], [0.8, -4], [0.8, 4], [-0.8, 4]].map(function (q) { return [sf[0] + q[0] * ux - q[1] * uy, sf[1] + q[0] * uy + q[1] * ux]; }), closed: true }]);
    if (cetiri) {
      var z = o.zazor || ZLEB.zazor, dz = M.osnovaZ - ZLEB.dubina;
      var kutija = function (p, u, x0, x1) { // pravougaonik u pravcu u (jedinični vektor), od x0 do x1, širok 8 mm
        return G.fill([{ pts: [[x0, -4], [x1, -4], [x1, 4], [x0, 4]].map(function (q) { return [p[0] + q[0] * u[0] - q[1] * u[1], p[1] + q[0] * u[1] + q[1] * u[0]]; }), closed: true }]);
      };
      var pts4 = D.sec.map(function (d) { return G.parsePath(d)[0].pts; });
      var smer = function (p, q) { var x = q[0] - p[0], y = q[1] - p[1], n = Math.sqrt(x * x + y * y); return [x / n, y / n]; };
      // na spoju dva sektora obe trake se seku istim pravcem, pa je razmak svuda isti
      var spoj = function (i) { var p = pts4[(i + 3) % 4], q = pts4[i % 4]; return smer(p[p.length - 4], q[3]); };
      // žleb ide celom dužinom; samo na startu ostaje bela pregrada 1,6 mm
      var zleb = G.diff(G.stroke(full, M.staza + 2 * z), bela);
      delovi.unshift(deo('Osnova – bela (gore, sa žlebom)', 0, G.diff(osnova, zleb), dz, M.osnovaZ));
      delovi.unshift(deo('Osnova – bela', 0, osnova, 0, dz));
      D.sec.forEach(function (d, i) {
        var sp = G.parsePath(d), p = sp[0].pts, n = p.length;
        var k0 = i === 0 ? 0.8 + z : 0.1, k1 = i === 3 ? 0.8 + z : 0.1; // ravni krajevi: uz start zazor, između traka 0,2 mm
        var t = G.stroke(sp, M.staza);
        t = G.diff(t, kutija(p[0], spoj(i), -2, k0));
        t = G.diff(t, kutija(p[n - 1], spoj(i + 1), -k1, 2));
        trake.push({ naziv: 'Traka sektor ' + (i + 1), x: 0, y: 0, delovi: [deo('Traka – sektor ' + (i + 1), sb(i + 1), t, 0, ZLEB.dubina + M.stazaZ)] });
      });
    }
    D.sec.forEach(function (d, i) {
      if (cetiri) return;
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
      var slozi = function (l) { // kružići i pločice zbijeno na ploči (nisu vezani za položaj na papiru)
        var x = 20, y = 20, red = 0;
        l.forEach(function (it) {
          var x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
          it.delovi[0].oblik.forEach(function (e) { e.outer.forEach(function (q) { x0 = Math.min(x0, q[0]); x1 = Math.max(x1, q[0]); y0 = Math.min(y0, q[1]); y1 = Math.max(y1, q[1]); }); });
          if (x + x1 - x0 > 112) { x = 20; y += red + 4; red = 0; }
          it.x = x - x0; it.y = y - y0; x += x1 - x0 + 4; red = Math.max(red, y1 - y0);
        });
        return l;
      };
      var ozn = items.slice(1), fajl = function (ime, l) { return { ime: ime, items: l, bajtovi: G.to3MF(l, { naslov: naslov + ' – ' + ime }) }; };
      var boje4 = ['crvena', 'plava', 'zuta', 'zelena'];
      var fajlovi = [fajl('1-osnova-bela', [items[0]])]
        .concat(trake.map(function (t, i) { return fajl('2-traka-sektor-' + (i + 1) + '-' + boje4[i], [t]); }))
        .concat([fajl('3-oznake-sektori-1-2-3', slozi(ozn.filter(function (i) { return i.ploca !== 2; }))), fajl('4-oznake-sektor-4', slozi(ozn.filter(function (i) { return i.ploca === 2; })))]);
      return { items: items, bajtovi: fajlovi[0].bajtovi, fajlovi: fajlovi, delova: items.length + trake.length };
    }
    return { items: items, bajtovi: G.to3MF(items, { naslov: naslov }), delova: items.length };
  }

  /** Proba žleba: bela pločica sa tri žleba (0,15 / 0,25 / 0,35 mm po strani, obeležena sa 1, 2 i 3 rupice) i kratka traka. */
  function proba() {
    var rect = function (x0, y0, x1, y1) { return G.fill([{ pts: [[x0, y0], [x1, y0], [x1, y1], [x0, y1]], closed: true }]); };
    var d = function (n, p, z0, z1) { var o = G.exPolys(p); return { naziv: n, boja: BOJE[0].boja, bojaNaziv: BOJE[0].bojaNaziv, hex: BOJE[0].hex, oblik: o, mesh: G.extrude(o, z0, z1) }; };
    var os = rect(0, 0, 24, 40), zl = [], w = MERE.staza / 2, dz = MERE.osnovaZ - ZLEB.dubina;
    [0.15, 0.25, 0.35].forEach(function (z, i) {
      var c = 4 + 8 * i, r = rect(c - w - z, 6, c + w + z, 40);
      for (var k = 0; k <= i; k++) r = G.union(r.concat(G.circle(c - 0.9 * i + 1.8 * k, 3, 0.6)));
      zl = zl.length ? G.union(zl.concat(r)) : r;
    });
    return G.to3MF([
      { naziv: 'Proba – osnova', x: 20, y: 20, delovi: [d('Osnova dole', os, 0, dz), d('Osnova gore', G.diff(os, zl), dz, MERE.osnovaZ)] },
      { naziv: 'Proba – traka', x: 50, y: 20, delovi: [d('Traka', rect(0, 0, MERE.staza, 33), 0, ZLEB.dubina + MERE.stazaZ)] },
    ], { naslov: 'Proba žleba' });
  }

  return { napravi: napravi, proba: proba, mere: MERE, boje: BOJE, zleb: ZLEB };
});
