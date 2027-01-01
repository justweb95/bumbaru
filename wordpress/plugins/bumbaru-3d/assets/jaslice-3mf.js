/* Bumbaru – božićna dekoracija i podmetači: fajlovi za štampu iz porudžbine (administracija, jaslice-admin.php).
 * natpis()  – pločica (stalak sa scenom) ili poklopac (držač bez scene) sa prezimenom kupca, reljef 3–3,8 mm
 * procitaj() – gotov 3MF iz assets/jaslice/3mf → mreže po bojama
 * slozi()   – raspored na ploče: zajedno idu samo delovi iste osnove i visine, sa najviše 4 boje (jedan ACE Pro),
 *             jer se filament pri zameni boje troši po sloju, a ne po komadu. */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory(require('./gen/bumbaru-gen.js'));
  else root.BumbaruJaslice3MF = factory(root.BumbaruGen);
})(typeof self !== 'undefined' ? self : this, function (G) {
  'use strict';
  var Z0 = 3, Z1 = 3.8, DEBLJE = { pisani: 0.1, klasicni: 0.2 };
  // mm: em = visina slova, sir = najveća širina, x = sredina, y = osnovna linija
  var MESTO = {
    plocica: [{ em: 15, sir: 40, x: -75.5, y: 12.5 }, { em: 15, sir: 40, x: 75.5, y: 12.5 }],
    poklopac: [{ em: 13.5, sir: 56, x: 0, y: 5 }, { em: 23.5, sir: 90, x: 0, y: -24 }]
  };
  var IME = { 'Tamno plava': 'tamno-plava', 'Bela': 'bela', 'Bež': 'bez', 'Braon': 'braon', 'Žuta': 'zuta', 'Zelena': 'zelena' };
  function area(r) { for (var a = 0, i = 0, n = r.length; i < n; i++) { var p = r[i], q = r[(i + 1) % n]; a += p[0] * q[1] - q[0] * p[1]; } return a / 2; }
  function rec(font, t, m, deb) {
    // crta se 20× veće, da zaokruživanje fonta ne nazubi slova
    var K = 20, subs = G.fontPathToSubs(font.getPath(t, 0, 0, m.em * K)), a = 1e9, b = -1e9;
    subs.forEach(function (s) { s.pts.forEach(function (p) { if (p[0] < a) a = p[0]; if (p[0] > b) b = p[0]; }); });
    var k = Math.min(1 / K, m.sir / (b - a));
    subs.forEach(function (s) { s.pts = s.pts.map(function (p) { return [(p[0] - (a + b) / 2) * k + m.x, m.y - p[1] * k]; }); });
    return { p: G.grow(G.fill(subs, 'nonzero'), deb), em: m.em * K * k };
  }
  var sa = function (boja, id) { var c = boja(id) || {}; return { boja: id, bojaNaziv: c.naziv || id, hex: c.hex || '#CCCCCC' }; };

  /** vrsta: 'plocica' | 'poklopac'; raw: { prezime, pismo, font }; osnova: plocica.json / poklopac.json; boja: id → { hex, naziv } */
  function natpis(vrsta, raw, osnova, font, boja) {
    var d = DEBLJE[raw.font] || 0.1, M = MESTO[vrsta];
    var l = rec(font, raw.pismo === 'cir' ? 'Породица' : 'Porodica', M[0], d), r = rec(font, raw.prezime, M[1], d);
    var ex = G.exPolys(G.union(l.p, r.p)).filter(function (e) { return Math.abs(area(e.outer)) > 0.1; });
    ex.forEach(function (e) { e.holes = e.holes.filter(function (h) { return Math.abs(area(h)) > 0.08; }); });
    var delovi = osnova.map(function (p) { return Object.assign({ naziv: p.naziv, mesh: p.mesh }, sa(boja, p.boja)); });
    delovi.push(Object.assign({ naziv: 'Natpis', oblik: ex, mesh: G.extrude(ex, Z0, Z1) }, sa(boja, 'bez')));
    return { naziv: vrsta + '-' + raw.prezime.replace(/\s+/g, '-'), delovi: delovi, visina: r.em };
  }

  function raspakuj(b, ime) {
    var dv = new DataView(b.buffer, b.byteOffset, b.byteLength), o = b.length - 22;
    while (o >= 0 && dv.getUint32(o, true) !== 0x06054b50) o--;
    if (o < 0) throw new Error('3MF nije ispravan');
    var n = dv.getUint16(o + 10, true), c = dv.getUint32(o + 16, true);
    for (var i = 0; i < n; i++) {
      var nl = dv.getUint16(c + 28, true), naz = new TextDecoder().decode(b.subarray(c + 46, c + 46 + nl));
      if (naz === ime) {
        var loc = dv.getUint32(c + 42, true), s = loc + 30 + dv.getUint16(loc + 26, true) + dv.getUint16(loc + 28, true), d = b.slice(s, s + dv.getUint32(c + 20, true));
        if (!dv.getUint16(c + 10, true)) return Promise.resolve(new TextDecoder().decode(d));
        return new Response(new Blob([d]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).text();
      }
      c += 46 + nl + dv.getUint16(c + 30, true) + dv.getUint16(c + 32, true);
    }
    throw new Error(ime + ' ne postoji u 3MF');
  }
  /** Gotov 3MF → { naziv, delovi } (boje po nazivu iz <base>). */
  function procitaj(naziv, bajtovi, boja) {
    return raspakuj(bajtovi, '3D/3dmodel.model').then(function (x) {
      var bm = [], delovi = [], m, re = /<base name="([^"]+)"/g;
      while ((m = re.exec(x))) bm.push(IME[m[1]]);
      re = /<object id="\d+" type="model" name="([^"]*)" pid="1" pindex="(\d+)"><mesh>([\s\S]*?)<\/mesh>/g;
      while ((m = re.exec(x))) {
        var v = [], t = [], k, rv = /<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"/g, rt = /<triangle v1="(\d+)" v2="(\d+)" v3="(\d+)"/g;
        while ((k = rv.exec(m[3]))) v.push(+k[1], +k[2], +k[3]);
        while ((k = rt.exec(m[3]))) t.push(+k[1], +k[2], +k[3]);
        delovi.push(Object.assign({ naziv: m[1], mesh: { v: v, t: t } }, sa(boja, bm[+m[2]])));
      }
      if (!delovi.length) throw new Error(naziv + ': prazan 3MF');
      return { naziv: naziv, delovi: delovi };
    });
  }

  var PLOCA = 245, DUBINA = 205, RAZMAK = 6, CENTAR = 125; // pozadi ostaje mesto za toranj za čišćenje dizne
  function mere(it) {
    var a = [1e9, 1e9], b = [-1e9, -1e9], z = 0;
    it.delovi.forEach(function (d) { var v = d.mesh.v; for (var i = 0; i < v.length; i += 3) { a[0] = Math.min(a[0], v[i]); b[0] = Math.max(b[0], v[i]); a[1] = Math.min(a[1], v[i + 1]); b[1] = Math.max(b[1], v[i + 1]); z = Math.max(z, v[i + 2]); } });
    return { w: b[0] - a[0], h: b[1] - a[1], z: z, cx: (a[0] + b[0]) / 2, cy: (a[1] + b[1]) / 2 };
  }
  function redovi(l) { // police: najdublji prvi
    var r = [], y = 0;
    l.slice().sort(function (a, b) { return b.m.h - a.m.h || b.m.w - a.m.w; }).forEach(function (q) {
      var red = r.filter(function (s) { return s.w + RAZMAK + q.m.w <= PLOCA && q.m.h <= s.h; })[0];
      if (red) { red.w += RAZMAK + q.m.w; red.l.push(q); } else { r.push({ w: q.m.w, h: q.m.h, l: [q] }); }
    });
    r.forEach(function (s, i) { y += s.h + (i ? RAZMAK : 0); });
    return y <= DUBINA && r.every(function (s) { return s.w <= PLOCA; }) ? { r: r, h: y } : null;
  }
  /** Stavke [{ naziv, delovi }] → ploče [{ naziv, boje, stavke, items }]. */
  function slozi(stavke) {
    var P = [];
    stavke.map(function (it) {
      var b = []; it.delovi.forEach(function (d) { if (b.indexOf(d.boja) < 0) b.push(d.boja); });
      return { it: it, m: mere(it), b: b, o: it.delovi[0].boja };
    }).sort(function (a, b) { return b.b.length - a.b.length; }).forEach(function (q) {
      var naj = null;
      P.forEach(function (p) {
        var u = p.b.concat(q.b.filter(function (c) { return p.b.indexOf(c) < 0; }));
        if (p.o !== q.o || (u.length > 1 && Math.abs(p.z - q.m.z) > 0.05)) return; // jednobojni mogu i različite visine
        if (u.length > 4 || !redovi(p.l.concat([q]))) return;
        if (!naj || u.length - p.b.length < naj.d) naj = { p: p, u: u, d: u.length - p.b.length };
      });
      if (naj) { naj.p.l.push(q); naj.p.b = naj.u; } else P.push({ o: q.o, z: q.m.z, b: q.b.slice(), l: [q] });
    });
    return P.map(function (p, i) {
      var s = redovi(p.l), y = CENTAR - s.h / 2, items = [];
      s.r.forEach(function (r) {
        var x = CENTAR - r.w / 2;
        r.l.forEach(function (q) { items.push({ naziv: q.it.naziv, x: x + q.m.w / 2 - q.m.cx, y: y + r.h / 2 - q.m.cy, delovi: q.it.delovi }); x += q.m.w + RAZMAK; });
        y += r.h + RAZMAK;
      });
      return { naziv: 'ploca-' + (i + 1), boje: p.b, stavke: items.map(function (t) { return t.naziv; }), items: items };
    });
  }
  return { natpis: natpis, procitaj: procitaj, slozi: slozi, MESTO: MESTO };
});
