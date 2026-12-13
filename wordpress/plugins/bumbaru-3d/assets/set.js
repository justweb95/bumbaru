/* Bumbaru 3D: porodični set ukrasa.
   „Svi isti”: jedan motiv, boja i slova za sve ukrase (polja motiv, boja, bojaImena, font, imena).
   „Svaki drugačiji”: kupac dodirne ukras (u nizu ili u pregledu) i za njega bira ime, motiv, boje i slova
   (polja u_*). Uvek se menja samo jedan ukras. Pregled seta crta ova skripta u oba načina.
   U korpu ide i „nacin” i „ukrasi” (dodaje se u bu_json), a Messenger poruka dobija red za svaki ukras. */
(function () {
  'use strict';
  var R = document.querySelector('[data-set-razno]');
  var O = window.BumbaruOrnament;
  if (!R || !O) return;
  var form = R.closest('form') || document.querySelector('[data-order-form]');
  if (!form) return;
  var D = {};
  try { D = JSON.parse(R.getAttribute('data-set-razno')) || {}; } catch (e) {}
  var FALL = D.fall || ['Marko', 'Jelena', 'Luka', 'Mila', 'Ana'];
  var SAR = D.sareno || ['bela', 'crvena', 'zelena', 'zlatna', 'bela'];
  var ISTO = form.querySelector('[data-set-isto]');
  var strip = R.querySelector('[data-sr-strip]');
  var ime = R.querySelector('[data-sr-ime]');
  var $ = function (s) { return R.querySelector(s); };
  
  var items = [], sel = 0, touched = false, msgT = 0;

  function val(name) { var x = form.querySelector('input[name="' + name + '"]:checked'); return x ? x.value : ''; }
  function label(name, v) {
    var x = form.querySelector('input[name="' + name + '"][value="' + String(v).replace(/"/g, '') + '"]');
    return x ? (x.getAttribute('data-label') || v) : v;
  }
  function broj() { return val('broj') === '5' ? 5 : 4; }
  function razno() { return val('nacin') === 'razno'; }
  function nameIn(i) { return form.querySelector('[data-set-name="' + i + '"]'); }
  function nameOf(i) { var x = nameIn(i); return x ? x.value.trim() : ''; }

  // Izgled „Svi isti” za ukras i (Šareno = svaki ukras u drugoj boji).
  function zajednicki(i) {
    var b = val('boja') || 'crvena';
    return { motiv: val('motiv'), boja: b === 'sareno' ? SAR[i % SAR.length] : b, bojaImena: val('bojaImena') || 'bela', font: val('font') || 'pacifico' };
  }
  function prepisi() {
    for (var i = 0; i < 5; i++) items[i] = zajednicki(i);
  }
  function izgled(i) { return razno() ? items[i] : zajednicki(i); }

  // Mali ukrasi u nizu: kopija ukrasa iz pregleda (isti crtež), obojen izborom tog ukrasa.
  var proto = document.querySelector('[data-setprev] .orn');
  function napraviNiz() {
    strip.innerHTML = '';
    for (var i = 0; i < 5; i++) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'sr-pick';
      b.setAttribute('data-sr-pick', i);
      b.innerHTML = '<svg viewBox="-6 40 252 252" aria-hidden="true"><g filter="url(#orn-sh)"></g></svg><span class="sr-lab"></span>';
      if (proto) {
        var g = proto.cloneNode(true);
        g.removeAttribute('data-orn');
        b.querySelector('g').appendChild(g);
      }
      strip.appendChild(b);
    }
  }

  function crtaj() {
    var n = broj(), raz = razno();
    R.hidden = !raz;
    if (ISTO) ISTO.hidden = raz;
    form.classList.toggle('set-raz', raz);
    if (sel >= n) sel = n - 1;
    document.querySelectorAll('[data-setprev]').forEach(function (svg) {
      var on = +svg.getAttribute('data-setprev') === n;
      svg.hidden = !on;
      if (!on) return;
      svg.querySelectorAll('.set-slot').forEach(function (slot) {
        var i = +slot.getAttribute('data-slot'), it = izgled(i), g = slot.querySelector('.orn');
        if (g) O.paint(g, { motif: it.motiv, color: it.boja, nameColor: it.bojaImena, name: nameOf(i), fallback: FALL[i], font: it.font });
        slot.classList.toggle('on', raz && i === sel);
        slot.setAttribute('aria-label', 'Ukras ' + (i + 1));
      });
    });
    if (!raz) return;
    strip.querySelectorAll('[data-sr-pick]').forEach(function (b) {
      var i = +b.getAttribute('data-sr-pick'), it = items[i], nm = nameOf(i), g = b.querySelector('.orn');
      b.hidden = i >= n;
      if (g) O.paint(g, { motif: it.motiv, color: it.boja, nameColor: it.bojaImena, name: nm, fallback: '?', font: it.font });
      b.classList.toggle('on', i === sel);
      b.classList.toggle('prazno', !nm);
      b.setAttribute('aria-pressed', i === sel ? 'true' : 'false');
      b.setAttribute('aria-label', 'Ukras ' + (i + 1) + (nm ? ': ' + nm : ', ime nije upisano'));
      b.querySelector('.sr-lab').innerHTML = nm ? '<b aria-hidden="true">✓</b> ' + (i + 1) : (i + 1) + ' · upišite ime';
    });
    // Polja izabranog ukrasa
    var it = items[sel];
    $('[data-sr-title]').textContent = 'Ukras ' + (sel + 1) + ' od ' + n;
    if (document.activeElement !== ime) ime.value = nameOf(sel);
    $('[data-sr-cnt]').textContent = Array.from(ime.value.trim()).length + '/12';
    [['u_motiv', it.motiv], ['u_boja', it.boja], ['u_bojaImena', it.bojaImena], ['u_font', it.font]].forEach(function (p) {
      var x = R.querySelector('input[name="' + p[0] + '"][value="' + p[1] + '"]');
      if (x && !x.checked) x.checked = true;
      var cp = x && x.closest('[data-cp]'), nmEl = cp && cp.querySelector('[data-cp-name]');
      if (nmEl) nmEl.textContent = x.getAttribute('data-label') || '';
    });
    var B = O.boja(it.boja), fc = (!it.boja || it.boja === 'bela') ? '#7A6A5A' : B.face;
    R.querySelectorAll('.tile use').forEach(function (u) { u.setAttribute('fill', fc); u.setAttribute('stroke', fc); });
    var last = sel === n - 1;
    $('[data-sr-prev]').disabled = sel === 0;
    $('[data-sr-prevt]').textContent = sel === 0 ? 'Nazad' : 'Ukras ' + sel;
    $('[data-sr-nextt]').textContent = last ? 'Gotovo' : 'Ukras ' + (sel + 2);
    $('[data-sr-nexta]').textContent = last ? '✓' : '→';
  }

  function poruka(t) {
    var m = $('[data-sr-msg]');
    m.textContent = t;
    clearTimeout(msgT);
    msgT = setTimeout(function () { m.textContent = ''; }, 4000);
  }
  function greska(t) {
    var e = $('[data-sr-err]');
    e.textContent = t;
    e.style.color = t === e.getAttribute('data-def') ? '' : 'var(--berry, #9A3420)';
    ime.setAttribute('aria-invalid', t === e.getAttribute('data-def') ? 'false' : 'true');
  }
  $('[data-sr-err]').setAttribute('data-def', $('[data-sr-err]').textContent);

  function izaberi(i, fokus) {
    sel = Math.max(0, Math.min(broj() - 1, i));
    ime.value = nameOf(sel);
    greska($('[data-sr-err]').getAttribute('data-def'));
    crtaj();
    if (fokus) {
      var ed = $('[data-sr-ed]'), r = ed.getBoundingClientRect();
      if (r.top < 0 || r.top > window.innerHeight * 0.6) ed.scrollIntoView({ behavior: 'smooth', block: 'start' });
      try { ime.focus({ preventScroll: true }); } catch (e) { ime.focus(); }
    }
  }

  // Ime izabranog ukrasa ide i u skriveno polje imena (to polje proverava i šalje product.js).
  ime.addEventListener('input', function () {
    var x = nameIn(sel);
    if (x) {
      x.value = ime.value;
      x.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (ime.value.trim()) greska($('[data-sr-err]').getAttribute('data-def'));
    crtaj();
  });
  ime.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); $('[data-sr-next]').click(); }
  });

  form.addEventListener('change', function (e) {
    var t = e.target;
    if (!t.name) return;
    if (t.name === 'nacin') {
      if (t.value === 'razno' && !touched) prepisi();
      if (t.value === 'razno') { sel = 0; ime.value = nameOf(0); }
    }
    var map = { u_motiv: 'motiv', u_boja: 'boja', u_bojaImena: 'bojaImena', u_font: 'font' };
    if (map[t.name] && razno()) {
      items[sel][map[t.name]] = t.value;
      touched = true;
    }
    setTimeout(crtaj, 0);
  });
  // Imena u načinu „Svi isti” i promena fonta: osveži pregled (posle product.js).
  form.addEventListener('input', function (e) { if (e.target.matches('[data-set-name]')) setTimeout(crtaj, 0); });

  strip.addEventListener('click', function (e) {
    var b = e.target.closest('[data-sr-pick]');
    if (b) izaberi(+b.getAttribute('data-sr-pick'), true);
  });
  // Dodir na ukras u pregledu: „Svaki drugačiji” ga izabere, „Svi isti” otvori njegovo ime.
  document.querySelectorAll('[data-setprev] .set-slot').forEach(function (slot) {
    slot.style.cursor = 'pointer';
    slot.addEventListener('click', function () {
      var i = +slot.getAttribute('data-slot');
      if (razno()) izaberi(i, true);
      else { var x = nameIn(i); if (x) x.focus(); }
    });
  });

  $('[data-sr-prev]').addEventListener('click', function () { izaberi(sel - 1, true); });
  $('[data-sr-next]').addEventListener('click', function () {
    var n = broj();
    if (sel < n - 1) { izaberi(sel + 1, true); return; }
    var prazan = -1;
    for (var i = 0; i < n; i++) if (!nameOf(i)) { prazan = i; break; }
    if (prazan >= 0) {
      izaberi(prazan, true);
      greska('Upišite ime za ukras ' + (prazan + 1) + '.');
      return;
    }
    var buy = form.querySelector('button[data-add], button[type="submit"]');
    if (buy) {
      buy.scrollIntoView({ behavior: 'smooth', block: 'center' });
      try { buy.focus({ preventScroll: true }); } catch (e) {}
    }
    poruka('Svi ukrasi su spremni. Sada dodajte set u korpu.');
  });
  $('[data-sr-copy]').addEventListener('click', function () {
    var it = items[sel];
    for (var i = 0; i < 5; i++) if (i !== sel) items[i] = { motiv: it.motiv, boja: it.boja, bojaImena: it.bojaImena, font: it.font };
    touched = true;
    crtaj();
    poruka('Gotovo: svi ukrasi sada izgledaju kao ukras ' + (sel + 1) + '.');
  });

  // Pre slanja (korpa ili Messenger): prvi ukras bez imena se otvori, kursor je u polju.
  function proveri(e) {
    if (!razno()) return;
    if (e.type === 'click' && !e.target.closest('[data-add], [data-messenger-order]')) return;
    var n = broj();
    for (var i = 0; i < n; i++) {
      if (!nameOf(i)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        izaberi(i, true);
        greska('Upišite ime za ukras ' + (i + 1) + '.');
        return;
      }
    }
  }
  form.addEventListener('submit', proveri, true);
  form.addEventListener('click', proveri, true);

  function ukrasi() {
    var n = broj(), out = [];
    for (var i = 0; i < n; i++) out.push({ ime: nameOf(i), motiv: items[i].motiv, boja: items[i].boja, bojaImena: items[i].bojaImena, font: items[i].font });
    return out;
  }

  // Izbor ide u korpu uz ostale podatke (bu_json).
  if (window.fetch) {
    var orig = window.fetch;
    window.fetch = function (url, opt) {
      if (razno() && String(url).indexOf('bumbaru_add') >= 0 && opt && opt.body instanceof URLSearchParams) {
        try {
          var j = JSON.parse(opt.body.get('bu_json') || '{}');
          j.nacin = 'razno';
          j.ukrasi = ukrasi();
          opt.body.set('bu_json', JSON.stringify(j));
        } catch (e) {}
      }
      return orig.apply(this, arguments);
    };
  }

  // Messenger poruka: umesto zajedničkog motiva i boja, red za svaki ukras.
  function opis(u) {
    return u.ime + ' (' + label('u_motiv', u.motiv) + ', ' + label('u_boja', u.boja).toLowerCase() + ', ime ' +
      (u.bojaImena === 'ista' ? 'kao ukras' : label('u_bojaImena', u.bojaImena).toLowerCase()) + ', slova ' + label('u_font', u.font).toLowerCase() + ')';
  }
  function wrap() {
    var orig = window.bumbaruOrder;
    if (typeof orig !== 'function' || orig.buSet) return;
    var w = function (id, lines) {
      var args = Array.prototype.slice.call(arguments);
      if (razno() && Array.isArray(lines)) {
        var nove = [], dodato = false;
        lines.forEach(function (l) {
          if (/^(Imena|Motiv|Slova|Boja ukrasa|Boja imena):/.test(l)) {
            if (!dodato) { ukrasi().forEach(function (u, i) { nove.push('Ukras ' + (i + 1) + ': ' + opis(u)); }); dodato = true; }
            return;
          }
          nove.push(l);
        });
        args[1] = nove;
      }
      return orig.apply(this, args);
    };
    w.buSet = true;
    window.bumbaruOrder = w;
  }
  wrap();
  window.addEventListener('load', function () { wrap(); crtaj(); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(crtaj);

  prepisi();
  napraviNiz();
  crtaj();
})();
