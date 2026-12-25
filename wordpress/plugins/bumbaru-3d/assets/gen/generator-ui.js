/* Bumbaru 3D → Generator modela: strana u administraciji (porudžbine, imena, mere, pregled, izvoz). */
(function () {
  'use strict';
  var C = window.BUMBARU_GEN, G = window.BumbaruGen;
  var root = document.querySelector('[data-gen]');
  if (!C || !G || !root) return;
  var $ = function (s) { return root.querySelector(s); };
  var font = null, defs = null, items = [], src = null, timer = 0, kcFont = {};
  var stilovi = {};
  (C.stilovi || []).forEach(function (st) { stilovi[st.id] = st; });

  var colors = {};
  C.colors.forEach(function (c) { colors[c.id] = c; });
  function color(id) { return colors[id] || C.colors[0]; }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function slug(s) {
    var m = { č: 'c', ć: 'c', š: 's', ž: 'z', đ: 'dj', Č: 'C', Ć: 'C', Š: 'S', Ž: 'Z', Đ: 'Dj' };
    var cyr = 'абвгдђежзијклљмнњопрстћуфхцчџш', lat = ['a', 'b', 'v', 'g', 'd', 'dj', 'e', 'z', 'z', 'i', 'j', 'k', 'l', 'lj', 'm', 'n', 'nj', 'o', 'p', 'r', 's', 't', 'c', 'u', 'f', 'h', 'c', 'c', 'dz', 's'];
    return String(s).toLowerCase().split('').map(function (ch) {
      var k = cyr.indexOf(ch);
      return k >= 0 ? lat[k] : (m[ch] || ch);
    }).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'ukras';
  }

  /* ——— Redovi (jedan red = jedan ukras) ——— */
  var tbody = $('[data-gen-rows]');
  function colorSelect(cls, val, withSame) {
    var o = '<select class="' + cls + '">' + (withSame ? '<option value="ista"' + (val === 'ista' ? ' selected' : '') + '>Kao ukras</option>' : '');
    C.colors.forEach(function (c) { o += '<option value="' + esc(c.id) + '"' + (c.id === val ? ' selected' : '') + '>' + esc(c.naziv) + '</option>'; });
    return o + '</select>';
  }
  function addRow(r) {
    r = r || { ime: '', motiv: C.motivi[0].id, boja: 'bela', bojaImena: 'crvena', font: 'pacifico' };
    var fon = '<select class="bg-font">' + (C.fontovi || []).map(function (f) { return '<option value="' + esc(f.id) + '"' + (f.id === (r.font || 'pacifico') ? ' selected' : '') + '>' + esc(f.label) + '</option>'; }).join('') + '</select>';
    var mot = '<select class="bg-mot">' + C.motivi.map(function (m) { return '<option value="' + esc(m.id) + '"' + (m.id === r.motiv ? ' selected' : '') + '>' + esc(m.label) + '</option>'; }).join('') + '</select>';
    var tr = document.createElement('tr');
    tr.innerHTML = '<td class="bg-n"></td><td><input type="text" class="bg-ime" maxlength="12" value="' + esc(r.ime) + '" placeholder="npr. Mila" /></td><td>' + mot + '</td><td>' + fon + '</td>'
      + '<td>' + colorSelect('bg-boja', r.boja, false) + '</td><td>' + colorSelect('bg-bi', r.bojaImena || 'ista', true) + '</td>'
      + '<td><button type="button" class="button-link bg-del" aria-label="Ukloni">✕</button></td>';
    tbody.appendChild(tr);
    number();
  }
  function number() { Array.prototype.forEach.call(tbody.rows, function (tr, i) { tr.cells[0].textContent = i + 1; }); }
  function rows() {
    return ukRows().concat(kcRows());
  }
  function ukRows() {
    return Array.prototype.map.call(tbody.rows, function (tr) {
      return { model: 'ukras', ime: tr.querySelector('.bg-ime').value.trim(), motiv: tr.querySelector('.bg-mot').value, font: tr.querySelector('.bg-font').value, boja: tr.querySelector('.bg-boja').value, bojaImena: tr.querySelector('.bg-bi').value };
    }).filter(function (r) { return r.ime; });
  }
  /* ——— Privesci (jedan red = jedan privezak) ——— */
  var kcBody = $('[data-gen-kc-rows]');
  function addKcRow(r) {
    var first = (C.stilovi && C.stilovi[0]) || { id: 'pisana', def: { slova: 'roze', okvir: 'bela', osnova: 'bela' } };
    r = r || { ime: '', stil: first.id, slova: first.def.slova, okvir: first.def.okvir, osnova: first.def.osnova };
    var st = '<select class="kc-stil">' + (C.stilovi || []).map(function (x) { return '<option value="' + esc(x.id) + '"' + (x.id === r.stil ? ' selected' : '') + '>' + esc(x.label) + '</option>'; }).join('') + '</select>';
    var tr = document.createElement('tr');
    tr.innerHTML = '<td class="bg-n"></td><td><input type="text" class="kc-ime" maxlength="14" value="' + esc(r.ime) + '" placeholder="npr. Milica" /></td><td>' + st + '</td>'
      + '<td>' + colorSelect('kc-slova', r.slova, false) + '</td><td>' + colorSelect('kc-okvir', r.okvir, false) + '</td><td>' + colorSelect('kc-osnova', r.osnova, false) + '</td>'
      + '<td><button type="button" class="button-link bg-del" aria-label="Ukloni">✕</button></td>';
    kcBody.appendChild(tr);
    kcSync(tr);
    numberKc();
  }
  // Okvir se bira samo kod stilova koji ga imaju.
  function kcSync(tr) {
    var st = stilovi[tr.querySelector('.kc-stil').value];
    tr.querySelector('.kc-okvir').disabled = !(st && st.okvirW);
  }
  function numberKc() { Array.prototype.forEach.call(kcBody.rows, function (tr, i) { tr.cells[0].textContent = i + 1; }); }
  function kcRows() {
    return Array.prototype.map.call(kcBody.rows, function (tr) {
      return { model: 'privezak', ime: tr.querySelector('.kc-ime').value.trim(), stil: tr.querySelector('.kc-stil').value, slova: tr.querySelector('.kc-slova').value, okvir: tr.querySelector('.kc-okvir').value, osnova: tr.querySelector('.kc-osnova').value };
    }).filter(function (r) { return r.ime; });
  }
  kcBody.addEventListener('input', schedule);
  kcBody.addEventListener('change', function (e) {
    var tr = e.target.closest('tr');
    if (tr && e.target.classList.contains('kc-stil')) {
      var st = stilovi[e.target.value];
      if (st) ['slova', 'okvir', 'osnova'].forEach(function (L) { tr.querySelector('.kc-' + L).value = st.def[L]; });
      kcSync(tr);
    }
    schedule();
  });
  kcBody.addEventListener('click', function (e) {
    if (e.target.classList.contains('bg-del')) {
      e.target.closest('tr').remove();
      numberKc(); showSections(); schedule();
    }
  });
  $('[data-gen-kc-add]').addEventListener('click', function () {
    var last = kcBody.rows[kcBody.rows.length - 1];
    addKcRow(last ? { ime: '', stil: last.querySelector('.kc-stil').value, slova: last.querySelector('.kc-slova').value, okvir: last.querySelector('.kc-okvir').value, osnova: last.querySelector('.kc-osnova').value } : null);
    kcBody.rows[kcBody.rows.length - 1].querySelector('.kc-ime').focus();
  });
  // Vidi se izabrani model i svaki koji ima redove (porudžbina sa ukrasom i priveskom).
  function showSections() {
    var m = $('[data-gen-model]').value;
    var kc = m === 'privezak' || kcBody.rows.length > 0, uk = m === 'ukras' || tbody.rows.length > 0;
    if (m === 'privezak' && !kcBody.rows.length) addKcRow();
    if (m === 'ukras' && !tbody.rows.length) addRow();
    root.querySelector('[data-gen-sec="privezak"]').hidden = !kc;
    root.querySelector('[data-gen-sec="ukras"]').hidden = !uk;
    root.querySelectorAll('[data-kc-dim]').forEach(function (l) { l.hidden = !kc; });
  }
  $('[data-gen-model]').addEventListener('change', function () {
    // ručno upisani redovi drugog modela se sklone (redovi iz porudžbine ostaju)
    if (!src) {
      if ($('[data-gen-model]').value === 'privezak') tbody.innerHTML = ''; else kcBody.innerHTML = '';
    }
    showSections();
  });

  function setRows(list, label) {
    tbody.innerHTML = '';
    kcBody.innerHTML = '';
    var kc = list.filter(function (r) { return r.model === 'privezak'; });
    list.filter(function (r) { return r.model !== 'privezak'; }).forEach(addRow);
    kc.forEach(addKcRow);
    $('[data-gen-model]').value = kc.length && kc.length === list.length ? 'privezak' : 'ukras';
    if (!list.length) addRow();
    showSections();
    src = label || null;
    $('[data-gen-src]').textContent = label ? 'Iz porudžbine: ' + label : '';
    rebuild();
  }
  tbody.addEventListener('input', schedule);
  tbody.addEventListener('change', schedule);
  tbody.addEventListener('click', function (e) {
    if (e.target.classList.contains('bg-del')) {
      e.target.closest('tr').remove();
      number(); showSections(); schedule();
    }
  });
  $('[data-gen-add]').addEventListener('click', function () {
    var last = tbody.rows[tbody.rows.length - 1];
    addRow(last ? { ime: '', motiv: last.querySelector('.bg-mot').value, font: last.querySelector('.bg-font').value, boja: last.querySelector('.bg-boja').value, bojaImena: last.querySelector('.bg-bi').value } : null);
    tbody.rows[tbody.rows.length - 1].querySelector('.bg-ime').focus();
  });
  root.addEventListener('change', function (e) { if (e.target.matches('[data-gen-dim],[data-gen-model]')) schedule(); });
  root.addEventListener('input', function (e) { if (e.target.matches('[data-gen-dim]')) schedule(); });

  function dims() {
    var d = {};
    root.querySelectorAll('[data-gen-dim]').forEach(function (i) { d[i.getAttribute('data-gen-dim')] = parseFloat(String(i.value).replace(',', '.')) || 0; });
    return d;
  }

  /* ——— Porudžbine ——— */
  var tab = 'nove';
  function pendingRows(o) {
    var n = 0;
    o.items.forEach(function (it) { if (!it.skinuto) n += it.rows.length || (it.podloga || it.fajlovi ? 1 : 0); });
    return n;
  }
  function visibleOrders() {
    return C.orders.filter(function (o) { return tab === 'sve' || (o.aktivna && pendingRows(o)); });
  }
  function renderOrders() {
    var box = $('[data-gen-orders]'), list = visibleOrders();
    var nove = 0, noveItems = 0;
    C.orders.forEach(function (o) { if (o.aktivna) { var k = pendingRows(o); nove += k; if (k) noveItems++; } });
    $('[data-gen-ceka]').textContent = nove ? '(' + nove + ')' : '';
    var all = $('[data-gen-allnew]');
    var noveRows = 0, noveFajl = 0;
    C.orders.forEach(function (o) { if (o.aktivna) o.items.forEach(function (it) { if (!it.skinuto) { noveRows += it.rows.length; if (it.fajlovi) noveFajl++; } }); });
    all.hidden = !(tab === 'nove' && noveRows > 1);
    $('[data-gen-skini-sve]').textContent = 'Skini sve nove u jedan 3MF (' + noveRows + ' kom)';
    var af = $('[data-gen-allfiles]');
    if (af) {
      af.hidden = !(tab === 'nove' && noveFajl > 0 && C.stampaSve);
      af.querySelector('a').href = C.stampaSve || '#';
      af.querySelector('a').textContent = 'Skini sve nove fajlove modlica (zip, ' + noveFajl + (noveFajl === 1 ? ' stavka)' : ' stavke)');
    }
    if (!list.length) {
      box.innerHTML = '<p class="bg-empty">' + (tab === 'nove' ? 'Nema ničeg novog za štampu. 🐝' : 'Još nema porudžbina sa ukrasima ili privescima.') + '</p>';
      return;
    }
    box.innerHTML = list.map(function (o) {
      var items = o.items.filter(function (it) { return tab === 'sve' || !it.skinuto; });
      return '<div class="bg-order"><div class="bg-order-h"><strong>#' + esc(o.broj) + '</strong> ' + esc(o.kupac) + ' <span>' + esc(o.datum) + ' · ' + esc(o.status) + '</span></div>'
        + items.map(function (it) {
          if (it.fajlovi) {
            // Modlice i gotovi proizvodi: zip sa gotovim 3MF (skalirani na veličinu iz porudžbine) i PORUDZBINA.txt
            return '<div class="bg-item' + (it.skinuto ? ' is-done' : '') + '" data-o="' + o.id + '" data-i="' + it.id + '">'
              + '<div class="bg-item-t"><b>' + esc(it.naziv) + (it.kom > 1 ? ' × ' + it.kom : '') + '</b>'
              + (it.skinuto ? '<span class="bg-badge bg-badge-done">Skinuto ' + esc(it.skinuto) + '</span>' : '<span class="bg-badge bg-badge-new">Novo</span>') + '</div>'
              + '<small>' + esc(it.opis) + '</small>'
              + '<div class="bg-item-a"><a class="button button-small button-primary" href="' + esc(it.fajlovi) + '"' + (it.tab ? ' target="_blank"' : '') + ' data-fajl-dl>' + (it.lFajl ? it.lFajl + (it.skinuto ? ' ponovo' : '') : (it.skinuto ? 'Skini fajlove ponovo' : 'Skini fajlove za štampu')) + '</a></div></div>';
          }
          if (it.podloga) {
            // CS2 mapa u ramu: 3MF mape (gotov fajl) i podloga A4 (štampa ili PNG); obe oznake se pamte na serveru
            var zn = function (t, da) { return t ? '<span class="bg-badge bg-badge-done">' + da + ' ' + esc(t) + '</span>' : ''; };
            return '<div class="bg-item' + (it.skinuto ? ' is-done' : '') + '" data-o="' + o.id + '" data-i="' + it.id + '">'
              + '<div class="bg-item-t"><b>' + esc(it.naziv) + (it.kom > 1 ? ' × ' + it.kom : '') + '</b>'
              + (it.sk3mf || it.skPodloga ? zn(it.sk3mf, '3MF') + zn(it.skPodloga, 'Podloga') : '<span class="bg-badge bg-badge-new">Novo</span>') + '</div>'
              + '<small>' + esc(it.opis) + '</small>'
              + '<div class="bg-item-a">'
              + (it.mapa3mf ? '<a class="button button-small button-primary" href="' + esc(it.mapa3mf) + '"' + (it.tab3mf ? ' target="_blank"' : '') + ' data-cs-dl="sk3mf">' + (it.l3mf || 'Skini 3MF mape') + (it.sk3mf ? ' ponovo' : '') + '</a>' : '<span class="description">3MF mape nije u pluginu</span>')
              + '<a class="button button-small button-primary" target="_blank" href="' + esc(it.podloga) + '" data-cs-dl="skPodloga">Štampaj podlogu A4</a>'
              + '<a class="button button-small" target="_blank" href="' + esc(it.png) + '" data-cs-dl="skPodloga">Skini A4 (PNG)</a>'
              + '</div></div>';
          }
          var names = it.rows.map(function (r) { return r.ime; }).join(', ');
          return '<div class="bg-item' + (it.skinuto ? ' is-done' : '') + '" data-o="' + o.id + '" data-i="' + it.id + '">'
            + '<div class="bg-item-t"><b>' + esc(it.naziv) + (it.kom > 1 ? ' × ' + it.kom : '') + '</b>'
            + (it.skinuto ? '<span class="bg-badge bg-badge-done">Skinuto ' + esc(it.skinuto) + '</span>' : '<span class="bg-badge bg-badge-new">Novo</span>') + '</div>'
            + '<small>' + esc(names) + '</small>'
            + '<div class="bg-item-a"><button type="button" class="button button-small button-primary" data-skini>' + (it.skinuto ? 'Skini ponovo' : 'Skini 3MF') + '</button>'
            + '<button type="button" class="button button-small" data-otvori>Otvori</button></div></div>';
        }).join('')
        + (items.filter(function (x) { return x.rows.length; }).length > 1 ? '<button type="button" class="button button-small bg-all" data-o="' + o.id + '" data-skini-sve-o>Skini celu porudžbinu u jedan 3MF</button>' : '')
        + '</div>';
    }).join('');
  }
  function findOrder(id) { return C.orders.filter(function (o) { return o.id === id; })[0]; }
  /** Ukrasi i oznake stavki za porudžbinu (iid = jedna stavka, 0 = sve; samoNove = samo neskinute). */
  function collect(o, iid, samoNove) {
    var list = [], keys = [], per = [];
    o.items.forEach(function (it) {
      if (iid && it.id !== iid) return;
      if (samoNove && it.skinuto) return;
      if (!it.rows.length) return; // podloga (CS2 mapa) nema 3D model u generatoru
      it.rows.forEach(function (r) { list.push(r); });
      keys.push(o.id + ':' + it.id);
      per.push({ o: o.id, i: it.id, rows: it.rows });
    });
    return { rows: list, keys: keys, per: per };
  }
  function loadItem(oid, iid) {
    var o = findOrder(oid);
    if (!o) return false;
    var c = collect(o, iid, false);
    if (!c.rows.length) return false;
    setRows(c.rows, '#' + o.broj + (o.kupac ? ' (' + o.kupac + ')' : ''));
    src = { order: o.broj };
    return true;
  }
  // Oznaka „Skinuto” na serveru i u listi.
  function mark(keys) {
    if (!keys.length) return;
    var body = new FormData();
    body.append('action', 'bumbaru_gen_mark');
    body.append('_ajax_nonce', C.nonce);
    keys.forEach(function (k) { body.append('stavke[]', k); });
    fetch(C.ajax, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.success) return;
      j.data.stavke.forEach(function (k) {
        var p = k.split(':'), o = findOrder(+p[0]);
        if (o) o.items.forEach(function (it) { if (it.id === +p[1]) it.skinuto = j.data.skinuto; });
      });
      document.querySelectorAll('.bu-gen-count').forEach(function (el) {
        el.textContent = j.data.ceka;
        if (!j.data.ceka) el.parentNode.style.display = 'none';
      });
      renderOrders();
    });
  }
  // Potrošnja filamenta: svaka stavka posebno (server oduzme samo prvi put za tu stavku).
  function fil(per) {
    if (!window.BumbaruFil || !per) return;
    per.forEach(function (p) {
      try {
        BumbaruFil.posalji({ ajax: C.ajax, nonce: C.filNonce, porudzbina: p.o, stavka: p.i, izvor: 'generator' }, buildItems(p.rows), 1);
      } catch (e) { /* model je već skinut; potrošnja se može upisati ručno */ }
    });
  }
  function quick(c, base, stl) {
    if (!font || !defs) { $('[data-gen-err]').textContent = 'Font i motivi se još učitavaju, sačekajte sekund.'; return; }
    try {
      var built = buildItems(c.rows);
      if (stl) saveSTL(built, base);
      else save(G.to3MF(built, { naslov: base }), base + '.3mf', 'model/3mf');
      mark(c.keys);
      fil(c.per);
    } catch (ex) {
      $('[data-gen-err]').textContent = 'Greška: ' + ex.message;
    }
  }
  function nameFor(o, c) {
    var r0 = c.rows[0], kc = c.rows.every(function (r) { return r.model === 'privezak'; });
    if (c.rows.length === 1) return 'porudzbina-' + o.broj + '-' + (kc ? 'privezak-' + slug(r0.ime) + '-' + r0.stil : 'ukras-' + slug(r0.ime) + '-' + r0.motiv);
    return 'porudzbina-' + o.broj + '-' + c.rows.length + (kc ? '-privezaka' : '-kom');
  }
  $('[data-gen-orders]').addEventListener('click', function (e) {
    var card = e.target.closest('[data-o]');
    if (!card) return;
    var o = findOrder(+card.getAttribute('data-o')), iid = +card.getAttribute('data-i') || 0;
    if (!o) return;
    if (e.target.closest('[data-fajl-dl]')) {
      o.items.forEach(function (it) { if (it.id === iid && !it.skinuto) it.skinuto = 'sada'; });
      setTimeout(renderOrders, 300);
      return;
    }
    var dl = e.target.closest('[data-cs-dl]');
    if (dl) {
      // server upiše oznaku pri preuzimanju; ovde se samo osveži lista (stavka je gotova kad su skinuti 3MF i podloga)
      var k = dl.getAttribute('data-cs-dl');
      o.items.forEach(function (it) {
        if (it.id !== iid) return;
        if (!it[k]) it[k] = 'sada';
        if (it.sk3mf && it.skPodloga && !it.skinuto) it.skinuto = 'sada';
      });
      setTimeout(renderOrders, 300);
      return;
    }
    if (e.target.closest('[data-skini]') || e.target.closest('[data-skini-sve-o]') || e.target.closest('[data-skini-stl]')) {
      var c = collect(o, iid, false);
      quick(c, nameFor(o, c), !!e.target.closest('[data-skini-stl]'));
    } else if (e.target.closest('[data-otvori]')) {
      loadItem(o.id, iid);
      root.querySelectorAll('.bg-item').forEach(function (b) { b.classList.toggle('is-on', b === card); });
      $('[data-gen-rows]').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
  $('[data-gen-skini-sve]').addEventListener('click', function () {
    var rowsAll = [], keys = [], per = [];
    C.orders.forEach(function (o) {
      if (!o.aktivna) return;
      var c = collect(o, 0, true);
      rowsAll = rowsAll.concat(c.rows); keys = keys.concat(c.keys); per = per.concat(c.per);
    });
    if (!rowsAll.length) return;
    var d = new Date(), dd = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    quick({ rows: rowsAll, keys: keys, per: per }, 'za-stampu-' + dd + '-' + rowsAll.length + '-kom');
  });
  root.querySelectorAll('[data-gen-tab]').forEach(function (t) {
    t.addEventListener('click', function () {
      tab = t.getAttribute('data-gen-tab');
      root.querySelectorAll('[data-gen-tab]').forEach(function (x) { x.classList.toggle('is-on', x === t); });
      renderOrders();
    });
  });

  /* ——— Pravljenje modela ——— */
  function schedule() { clearTimeout(timer); timer = setTimeout(rebuild, 250); }
  /** Ukrasi (redovi) → gotovi 3D predmeti raspoređeni po ploči. */
  function buildItems(list) {
    var d = dims(), out = [];
    list.forEach(function (r) {
      if (r.model === 'privezak') {
        var st = stilovi[r.stil] || C.stilovi[0];
        var fl = (kcFont[st.id] || []).filter(Boolean);
        if (!fl.length) throw new Error('Font za stil „' + st.label + '” nije učitan.');
        var iv = st.ivica ? (colors.crna || { id: 'crna', naziv: 'Crna', hex: st.ivica.boja }) : null;
        out.push(G.models.privezak.build({
          ime: r.ime, stil: st, vel: d.kc_vel || 20, duz: d.kc_duz || 0, osnova: d.kc_osnova || 2, sloj: d.kc_sloj || 0.8, slova: d.kc_slova || 1,
          boje: { slova: color(r.slova), okvir: color(r.okvir), osnova: color(r.osnova), ivica: iv },
        }, { fonts: fl }));
        return;
      }
      var model = G.models.ukras;
      var bi = r.bojaImena === 'ista' ? null : color(r.bojaImena);
      out.push(model.build({
        motiv: r.motiv, font: r.font || 'pacifico', ime: r.ime, precnik: d.precnik, debljina: d.debljina, izdignuto: d.izdignuto, vrh: d.vrh,
        boja: color(r.boja), bojaImena: bi,
      }, { defs: defs, font: font.pacifico, fonts: font, fitName: window.BumbaruOrnament.fitName, motiv: window.BumbaruOrnament.motiv }));
    });
    return G.arrange(out, 6, d.ploca);
  }
  function rebuild() {
    if (!font || !defs) return;
    var err = $('[data-gen-err]'), d = dims();
    err.textContent = '';
    try {
      items = buildItems(rows());
    } catch (ex) {
      err.textContent = 'Greška: ' + ex.message;
      items = [];
    }
    var warn = items.map(function (i) { return i.upozorenje; }).filter(Boolean);
    var nap = items.map(function (i) { return i.napomena; }).filter(function (x, k, a) { return x && a.indexOf(x) === k; });
    if (warn.length) err.textContent = 'Pažnja: ' + warn.join(' ');
    var napEl = $('[data-gen-nap]');
    if (napEl) napEl.textContent = nap.join(' ');
    var ok = items.length > 0;
    $('[data-gen-3mf]').disabled = !ok;
    $('[data-gen-stl]').disabled = !ok;
    $('[data-gen-preview]').innerHTML = ok ? G.previewSVG(items) : '<p>Upišite ime.</p>';
    if (ok) {
      var s = G.stats(items), it = items[0];
      var z = it.debljina || (d.debljina + d.izdignuto);
      $('[data-gen-stats]').textContent = items.length + ' kom · prvi: ' + it.sirina.toFixed(1) + ' × ' + it.visina.toFixed(1) + ' × ' + z.toFixed(1) + ' mm · delovi: '
        + it.delovi.map(function (p) { return p.naziv; }).join(', ') + ' · ' + s.trouglova.toLocaleString('sr-RS') + ' trouglova';
    } else {
      $('[data-gen-stats]').textContent = '';
    }
  }

  function fileBase() {
    var rr = rows(), kc = rr.length && rr.every(function (r) { return r.model === 'privezak'; });
    var m = items.length === 1 ? (kc ? rr[0].stil : rr[0].motiv) : 'mix';
    var who = items.length === 1 ? slug(items[0].ime) : items.length + '-kom';
    return (src && src.order ? 'porudzbina-' + src.order + '-' : '') + (kc ? 'privezak-' : 'ukras-') + who + '-' + m;
  }
  function save(data, name, type) {
    var url = URL.createObjectURL(new Blob([data], { type: type }));
    var a = document.createElement('a');
    a.href = url; a.download = name;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
  }
  function export3MF() {
    if (!items.length) return;
    save(G.to3MF(items, { naslov: fileBase() }), fileBase() + '.3mf', 'model/3mf');
  }
  $('[data-gen-3mf]').addEventListener('click', export3MF);
  /** STL: jedan fajl po delu (boji); više delova ide u zip. */
  function saveSTL(list, base) {
    var files = [];
    list.forEach(function (it, k) {
      it.delovi.forEach(function (p) {
        files.push({ name: (list.length > 1 ? (k + 1) + '-' : '') + slug(it.ime) + '-' + slug(p.naziv) + '.stl', data: G.toSTL([p.mesh], it.x, it.y) });
      });
    });
    if (files.length === 1) save(files[0].data, base + '.stl', 'model/stl');
    else save(G.zip(files), base + '-stl.zip', 'application/zip');
  }
  function exportSTL() {
    if (!items.length) return;
    saveSTL(items, fileBase());
  }
  $('[data-gen-stl]').addEventListener('click', exportSTL);

  $('[data-gen-save]').addEventListener('click', function () {
    var body = new FormData(), d = dims();
    body.append('action', 'bumbaru_gen_defaults');
    body.append('_ajax_nonce', C.nonce);
    Object.keys(d).forEach(function (k) { body.append(k, d[k]); });
    fetch(C.ajax, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      $('[data-gen-saved]').textContent = j && j.success ? 'Zapamćeno.' : 'Nije sačuvano.';
    });
  });

  /* ——— Početak ——— */
  renderOrders();
  addRow({ ime: 'Mila', motiv: C.motivi[0].id, boja: 'bela', bojaImena: 'crvena' });
  showSections();
  // Svi fontovi imena se učitaju odmah (model se pravi bez čekanja kad se promeni font u redu).
  var FURL = C.fonts || { pacifico: C.font };
  var fids = Object.keys(FURL);
  var fcache = {};
  function loadF(url) {
    if (!fcache[url]) fcache[url] = new Promise(function (ok, no) { window.opentype.load(url, function (e, f) { if (e) no(e); else ok(f); }); });
    return fcache[url];
  }
  // Fontovi privezaka: ako neki ne može da se učita, ostali stilovi i ukrasi rade.
  var KC = C.kcFonts || {};
  var kcLoad = Promise.all(Object.keys(KC).map(function (sid) {
    return Promise.all(KC[sid].map(function (u) { return loadF(u).catch(function () { return null; }); })).then(function (fl) { kcFont[sid] = fl; });
  }));
  Promise.all(fids.map(function (id) {
    return loadF(FURL[id]);
  }).concat([kcLoad.then(function () { return null; }),
    fetch(C.defs, { credentials: 'same-origin' }).then(function (r) { return r.text(); }),
  ])).then(function (r) {
    font = {}; fids.forEach(function (id, i) { font[id] = r[i]; }); defs = r[fids.length + 1];
    var sel = C.sel || {};
    if (sel.order && loadItem(sel.order, sel.item)) {
      if (sel.download === '3mf' || sel.download === 'stl') {
        if (sel.download === 'stl') exportSTL(); else export3MF();
        var so = findOrder(sel.order);
        if (so) mark(collect(so, sel.item, false).keys);
      }
    } else {
      rebuild();
    }
  }).catch(function (e) {
    $('[data-gen-err]').textContent = 'Font ili motivi nisu učitani: ' + (e && e.message ? e.message : e);
  });
})();
