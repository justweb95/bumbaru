/**
 * Bumbaru 3D: potrošnja filamenta iz modela napravljenog u pregledaču (generator, staza, slovo).
 * izmeri(items) → { boja: { naziv, mm3, mm2 } } za jedan komad (delovi sa d.mesh = { v, t }).
 * posalji(cfg, items) upiše potrošnju za stavku porudžbine; server je oduzme samo prvi put.
 */
(function (root) {
  function mreza(m) {
    var v = m.v, t = m.t, vol = 0, a = 0;
    for (var k = 0; k < t.length; k += 3) {
      var p = t[k] * 3, q = t[k + 1] * 3, r = t[k + 2] * 3;
      var ax = v[p], ay = v[p + 1], az = v[p + 2], bx = v[q], by = v[q + 1], bz = v[q + 2], cx = v[r], cy = v[r + 1], cz = v[r + 2];
      vol += (ax * (by * cz - bz * cy) - ay * (bx * cz - bz * cx) + az * (bx * cy - by * cx)) / 6;
      var ux = bx - ax, uy = by - ay, uz = bz - az, wx = cx - ax, wy = cy - ay, wz = cz - az;
      a += Math.hypot(uy * wz - uz * wy, uz * wx - ux * wz, ux * wy - uy * wx) / 2;
    }
    return [Math.abs(vol), a];
  }
  function izmeri(items) {
    var out = {};
    (items || []).forEach(function (it) {
      (it.delovi || []).forEach(function (d) {
        if (!d.mesh) return;
        var k = d.boja || '', r = mreza(d.mesh);
        if (!out[k]) out[k] = { naziv: String(d.bojaNaziv || k).replace(/\s*\(.*$/, ''), mm3: 0, mm2: 0 };
        out[k].mm3 += r[0];
        out[k].mm2 += r[1];
      });
    });
    return out;
  }
  function posalji(cfg, items, kom) {
    if (!cfg || !cfg.porudzbina || !cfg.stavka) return Promise.resolve(null);
    var b = new FormData();
    b.append('action', 'bumbaru_fil_zapis');
    b.append('_ajax_nonce', cfg.nonce);
    b.append('porudzbina', cfg.porudzbina);
    b.append('stavka', cfg.stavka);
    b.append('kom', kom || cfg.kom || 1);
    b.append('izvor', cfg.izvor || '');
    b.append('delovi', JSON.stringify(izmeri(items)));
    return fetch(cfg.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      return j && j.success ? j.data : null;
    }).catch(function () { return null; });
  }
  root.BumbaruFil = { izmeri: izmeri, posalji: posalji };
})(typeof window !== 'undefined' ? window : this);
