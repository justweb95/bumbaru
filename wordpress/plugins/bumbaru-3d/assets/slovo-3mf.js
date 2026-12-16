/* Bumbaru – slovo za bebu: 3MF iz izbora kupca (administracija, „Skini 3MF slova”).
 *
 * Dva fajla, za dve ploče štampača 250 × 250:
 *  1. slovo (jedna boja), licem nagore: 0–3 mm prorez ključaonice, 3–6 mm kanal za glavu šrafa,
 *     6–25 mm puno, 25–27 mm udubljenja (2 mm) za ime, pločice i ukrase (zazor 0,3 mm po strani);
 *  2. delovi: ime 5 mm (viri 3 mm), pločice 3 mm + natpis 1 mm (viri 2 mm), ukrasi u slojevima (do 4,2 mm).
 * Ukupna debljina sa elementima je oko 30 mm.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory(require('./gen/bumbaru-gen.js'), require('./slovo-geo.js'));
  else root.BumbaruSlovo3MF = factory(root.BumbaruGen, root.BumbaruSlovoGeo);
})(typeof self !== 'undefined' ? self : this, function (G, S) {
  'use strict';
  var M = S.M, PLOCA = 250, IVICA = 5, GAP = 5;
  function area(r) {
    var a = 0;
    for (var i = 0, n = r.length; i < n; i++) { var p = r[i], q = r[(i + 1) % n]; a += p[0] * q[1] - q[0] * p[1]; }
    return a / 2;
  }
  var NAZIVI = { datum: 'Pločica datum', sat: 'Pločica vreme', vaga: 'Pločica kilaža', lenjir: 'Pločica dužina', stopice: 'Pločica stopice', 'pol-m': 'Pločica dečak', 'pol-z': 'Pločica devojčica' };

  function telo(paths, z0, z1, b, naziv) {
    // malo „otvaranje” (−0,02 / +0,02 mm): delovi koji se dodiruju u tački ili ivici se razdvoje, pa je svaka mreža zatvorena
    var e = G.exPolys(G.grow(G.grow(paths, -0.02), 0.02)).filter(function (q) { return Math.abs(area(q.outer)) > 0.3; });
    e.forEach(function (q) { q.holes = q.holes.filter(function (h) { return Math.abs(area(h)) > 0.05; }); });
    return { naziv: naziv, boja: b.boja, bojaNaziv: b.bojaNaziv, hex: b.hex, oblik: e, mesh: G.extrude(e, z0, z1) };
  }

  /**
   * st:  izbor iz porudžbine { ime, pismo, fontImena, podaci, boje: { slovo, ime, ploce, natpis }, elementi: [{ vrsta, kljuc, x, y, r, s, boje }] }
   * ctx: { L: slovo (json), E: elementi.json, fontIme, fontTekst (opentype), boja: function (id) → { hex, naziv } }
   */
  function napravi(st, ctx) {
    var L = ctx.L, E = ctx.E;
    var B = function (id) { var c = ctx.boja(id) || {}; return { boja: id, bojaNaziv: c.naziv || id, hex: c.hex || '#CCCCCC' }; };
    var slovo = S.polys(L.d);
    var sil = [], predmeti = [], upoz = [];

    (st.elementi || []).forEach(function (it) {
      var lok = null, delovi = [], naziv = '';
      if (it.vrsta === 'ime') {
        var n = S.ime(ctx.fontIme, st.ime, st.fontImena);
        if (!n) return;
        lok = n.paths; naziv = 'Ime ' + st.ime;
        delovi.push({ naziv: 'Ime', paths: n.paths, z0: 0, z1: M.IME, b: B(st.boje.ime) });
      } else if (it.vrsta === 'ploca') {
        var p = S.ploca(E, it.kljuc, st.podaci, st.pismo, ctx.fontTekst);
        if (!p) return;
        lok = p.osn; naziv = NAZIVI[it.kljuc] || 'Pločica';
        delovi.push({ naziv: naziv + ' – osnova', paths: p.osn, z0: 0, z1: M.PL, b: B(st.boje.ploce) });
        delovi.push({ naziv: naziv + ' – natpis', paths: G.union(p.ak, p.tx), z0: M.PL, z1: M.PL + M.PL_UK, b: B(st.boje.natpis) });
      } else if (it.vrsta === 'ukras') {
        var u = E.ukrasi[it.kljuc];
        if (!u) return;
        lok = S.polys(u.s); naziv = u.n;
        u.l.forEach(function (l, i) {
          var c = (it.boje && it.boje[l[0]]) || (ctx.mapa ? ctx.mapa(l[0]) : l[0]);
          delovi.push({ naziv: u.n + ' – deo ' + (i + 1), paths: S.polys(l[1]), z0: l[2], z1: l[3], b: B(c) });
        });
      }
      if (!lok) return;
      sil.push(G.grow(S.uSvet(lok, it), M.ZAZOR));
      predmeti.push({ naziv: naziv, s: it.s || 1, delovi: delovi });
    });

    // ——— ploča 1: slovo ———
    var dzep = sil.length ? G.inter(G.union([].concat.apply([], sil)), slovo) : [];
    var kp = L.kp || [];
    var klD = kp.length ? G.union([].concat.apply([], kp.map(function (p) { return S.kljucaonica(p, M.KLJ_PROREZ); }))) : [];
    var klK = kp.length ? G.union([].concat.apply([], kp.map(function (p) { return S.kljucaonica(p, M.KLJ_KANAL); }))) : [];
    var bb = S.bbOf(slovo), cx = (bb[0] + bb[2]) / 2, cy = (bb[1] + bb[3]) / 2;
    var naPlocu = function (paths) { return S.xf(paths, function (x, y) { return [x - cx + PLOCA / 2, -(y - cy) + PLOCA / 2]; }); };
    var bs = B(st.boje.slovo), z3 = M.SLOVO - M.DZEP;
    var sl = [
      telo(naPlocu(G.diff(slovo, klD)), 0, M.KLJ_Z1, bs, 'Slovo – ključaonice'),
      telo(naPlocu(G.diff(slovo, klK)), M.KLJ_Z1, M.KLJ_Z2, bs, 'Slovo – kanal za šraf'),
      telo(naPlocu(slovo), M.KLJ_Z2, z3, bs, 'Slovo'),
      telo(naPlocu(G.diff(slovo, dzep)), z3, M.SLOVO, bs, 'Slovo – udubljenja'),
    ];
    var itemsSlovo = [{ naziv: 'Slovo ' + (st.slovo || ''), x: 0, y: 0, delovi: sl }];

    // ——— ploča 2: ime, pločice i ukrasi (licem nagore, bez okretanja) ———
    var lista = predmeti.map(function (p) {
      var all = [];
      var dl = p.delovi.map(function (d) {
        var paths = S.xf(d.paths, function (x, y) { return [x * p.s, -y * p.s]; });
        all = all.concat(paths);
        return { d: d, paths: paths };
      });
      var b = S.bbOf(all);
      return { p: p, dl: dl, b: b, w: b[2] - b[0], h: b[3] - b[1] };
    });
    lista.sort(function (a, b) { return b.h - a.h || b.w - a.w; });
    var x = IVICA, y = PLOCA - IVICA, red = 0, itemsDelovi = [];
    lista.forEach(function (o) {
      if (x + o.w > PLOCA - IVICA && x > IVICA) { x = IVICA; y -= red + GAP; red = 0; }
      var dx = x - o.b[0], dy = y - o.b[3];
      if (y - o.h < 0) upoz.push(o.p.naziv + ' ne staje na ploču, slajser ga premesti (Arrange).');
      itemsDelovi.push({
        naziv: o.p.naziv, x: 0, y: 0,
        delovi: o.dl.map(function (q) { return telo(S.xf(q.paths, function (a, c) { return [a + dx, c + dy]; }), q.d.z0, q.d.z1, q.d.b, q.d.naziv); }),
      });
      x += o.w + GAP; red = Math.max(red, o.h);
    });

    var boje = {};
    itemsDelovi.forEach(function (it) { it.delovi.forEach(function (d) { boje[d.boja] = d.bojaNaziv; }); });
    var nb = Object.keys(boje).length;
    if (nb > 4) upoz.push('Delovi imaju ' + nb + ' boja, a ACE ima 4 mesta: štampaj delove u dve ture (npr. prvo ime i pločice, pa ukrase).');
    var naslov = 'Slovo ' + (st.slovo || '') + ' – ' + (st.ime || '');
    return {
      slovo: { items: itemsSlovo, bajtovi: G.to3MF(itemsSlovo, { naslov: naslov + ' (slovo)' }) },
      delovi: { items: itemsDelovi, bajtovi: G.to3MF(itemsDelovi, { naslov: naslov + ' (delovi)' }) },
      boje: boje, upozorenja: upoz, dzepova: predmeti.length,
    };
  }

  return { napravi: napravi };
});
