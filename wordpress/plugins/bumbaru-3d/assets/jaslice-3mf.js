/* Bumbaru – božićni stalak: 3MF pločice sa prezimenom kupca (administracija, jaslice-admin.php).
 * Prazna pločica (assets/jaslice/plocica.json): osnova 0–3 mm, talas i zvezdice 3–3,8 mm. Natpis se dodaje na 3–3,8 mm.
 * Mere natpisa: slova 15 mm (manja ako je reč šira od 40 mm), osnovna linija na 12,5 mm, sredine na ±75,5 mm. */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory(require('./gen/bumbaru-gen.js'));
  else root.BumbaruJaslice3MF = factory(root.BumbaruGen);
})(typeof self !== 'undefined' ? self : this, function (G) {
  'use strict';
  var EM = 15, SIR = 40, DNO = 12.5, X = 75.5, Z0 = 3, Z1 = 3.8, DEBLJE = { pisani: 0.1, klasicni: 0.2 };
  function area(r) { for (var a = 0, i = 0, n = r.length; i < n; i++) { var p = r[i], q = r[(i + 1) % n]; a += p[0] * q[1] - q[0] * p[1]; } return a / 2; }
  function rec(font, t, cx, deb) {
    // crta se 20× veće, da zaokruživanje fonta ne nazubi slova
    var K = 20, subs = G.fontPathToSubs(font.getPath(t, 0, 0, EM * K)), a = 1e9, b = -1e9;
    subs.forEach(function (s) { s.pts.forEach(function (p) { if (p[0] < a) a = p[0]; if (p[0] > b) b = p[0]; }); });
    var k = Math.min(1 / K, SIR / (b - a));
    subs.forEach(function (s) { s.pts = s.pts.map(function (p) { return [(p[0] - (a + b) / 2) * k + cx, DNO - p[1] * k]; }); });
    return { p: G.grow(G.fill(subs, 'nonzero'), deb), em: EM * K * k };
  }
  /** raw: { prezime, pismo, font }, ploca: plocica.json, boja: function (id) → { hex, naziv } */
  function napravi(raw, ploca, font, boja) {
    var B = function (id) { var c = boja(id) || {}; return { boja: id, bojaNaziv: c.naziv || id, hex: c.hex || '#CCCCCC' }; };
    var d = DEBLJE[raw.font] || 0.1;
    var l = rec(font, raw.pismo === 'cir' ? 'Породица' : 'Porodica', -X, d), r = rec(font, raw.prezime, X, d);
    var ex = G.exPolys(G.union(l.p, r.p)).filter(function (e) { return Math.abs(area(e.outer)) > 0.1; });
    ex.forEach(function (e) { e.holes = e.holes.filter(function (h) { return Math.abs(area(h)) > 0.08; }); });
    var delovi = ploca.map(function (p) { return Object.assign({ naziv: p.naziv, mesh: p.mesh }, B(p.boja)); });
    delovi.push(Object.assign({ naziv: 'Natpis', oblik: ex, mesh: G.extrude(ex, Z0, Z1) }, B('bez')));
    var items = [{ naziv: 'Porodica ' + raw.prezime, x: 125, y: 100, delovi: delovi }];
    return { items: items, visina: r.em, bajtovi: G.to3MF(items, { naslov: 'Porodica ' + raw.prezime }) };
  }
  return { napravi: napravi };
});
