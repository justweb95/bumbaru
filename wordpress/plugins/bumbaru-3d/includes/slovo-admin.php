<?php
/**
 * Slovo za bebu, administracija: strana „3MF slova” pravi u pregledaču dva 3MF fajla iz rasporeda kupca
 * (assets/slovo-3mf.js): slovo (ploča 1) i delove (ime, pločice, ukrasi; ploča 2). Kad se otvori iz porudžbine,
 * oba fajla se odmah preuzmu i stavka dobije oznaku _bu_gen_skinuto („Za štampu”).
 */

defined( 'ABSPATH' ) || exit;

function bumbaru_sl_3mf_url( $order_id = 0, $item_id = 0 ) {
	$args = array( 'action' => 'bumbaru_sl_3mf' );
	if ( $order_id && $item_id ) {
		$args['porudzbina'] = (int) $order_id;
		$args['stavka']     = (int) $item_id;
	}
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}

/** Izbor iz stavke porudžbine (ili null ako stavka nije slovo za bebu). */
function bumbaru_sl_item_raw( $item ) {
	if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) ) {
		return null;
	}
	$raw = $item->get_meta( '_bu_raw' );
	return is_array( $raw ) && isset( $raw['type'] ) && 'slovo' === $raw['type'] ? $raw : null;
}

/** Kratak opis: „M · Mila · 4 pločice · 1 ukras”. */
function bumbaru_sl_opis( $raw ) {
	$np = 0;
	$nu = 0;
	foreach ( (array) $raw['elementi'] as $e ) {
		$np += 'ploca' === $e['vrsta'] ? 1 : 0;
		$nu += 'ukras' === $e['vrsta'] ? 1 : 0;
	}
	return implode( ' · ', array_filter( array(
		$raw['slovo'],
		$raw['ime'],
		$np ? $np . ( 1 === $np ? ' pločica' : ( $np < 5 ? ' pločice' : ' pločica' ) ) : '',
		$nu ? $nu . ( 1 === $nu ? ' ukras' : ' ukrasa' ) : '',
	) ) );
}

// U porudžbini: uz stavku „Skini 3MF slova”.
add_action( 'woocommerce_after_order_itemmeta', function ( $item_id, $item ) {
	$raw = bumbaru_sl_item_raw( $item );
	if ( ! $raw || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$sk = (string) $item->get_meta( '_bu_gen_skinuto' );
	echo '<p class="bu-gen-links" style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;align-items:center">'
		. ( $sk
			? '<span style="background:#e3efe5;color:#2f5b3b;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">' . esc_html( '3MF skinut ' . mysql2date( 'j. n. \\u H:i', $sk ) ) . '</span>'
			: '<span style="background:#F5C137;color:#312018;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">3MF još nije skinut</span>' )
		. '<a class="button button-small button-primary" target="_blank" href="' . esc_url( bumbaru_sl_3mf_url( $item->get_order_id(), $item_id ) ) . '">Skini 3MF slova</a></p>';
}, 20, 2 );

// Strana „3MF slova”.
add_action( 'admin_post_bumbaru_sl_3mf', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$raw    = array(
		'type' => 'slovo', 'ime' => 'Mila', 'slovo' => 'M', 'pismo' => 'lat', 'fontSlova' => 'yeseva', 'fontImena' => 'pacifico', 'pol' => 'z',
		'podaci' => array( 'datum' => '2026-05-14', 'vreme' => '10:10', 'kg' => '3,2', 'cm' => '52' ),
		'boje' => array( 'slovo' => 'roze', 'ime' => 'bela', 'ploce' => 'bela', 'natpis' => 'roze' ),
		'elementi' => array(),
	);
	$naslov = 'Probni raspored (bez porudžbine)';
	$fajl   = 'SL';
	$sa     = false;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- samo čitanje i oznaka „skinuto”, kao kod trkačke staze
	$oid = isset( $_GET['porudzbina'] ) ? absint( $_GET['porudzbina'] ) : 0;
	$iid = isset( $_GET['stavka'] ) ? absint( $_GET['stavka'] ) : 0;
	// phpcs:enable
	if ( $oid && $iid && function_exists( 'wc_get_order' ) ) {
		$o  = wc_get_order( $oid );
		$it = $o ? $o->get_item( $iid ) : null;
		$r  = $it ? bumbaru_sl_item_raw( $it ) : null;
		if ( $r ) {
			$raw    = $r;
			$sa     = true;
			$fajl   = 'SL-' . $o->get_order_number();
			$naslov = 'Porudžbina #' . $o->get_order_number() . ' · ' . bumbaru_sl_opis( $raw ) . ( $it->get_quantity() > 1 ? ' · ' . (int) $it->get_quantity() . ' kom' : '' );
			if ( ! $it->get_meta( '_bu_gen_skinuto' ) ) {
				$it->update_meta_data( '_bu_gen_skinuto', current_time( 'mysql' ) );
				$it->save();
				$o->add_order_note( '3MF slova preuzet: ' . bumbaru_sl_opis( $raw ) . '.' );
				if ( function_exists( 'bumbaru_gen_flush_count' ) ) {
					bumbaru_gen_flush_count();
				}
			}
		}
	}
	$boje = array();
	foreach ( bumbaru_colors() as $b ) {
		$boje[ $b['id'] ] = array( 'hex' => $b['face'], 'naziv' => $b['label'], 'edge' => isset( $b['edge'] ) ? $b['edge'] : $b['face'] );
	}
	$fi = array( 'pacifico' => 'Pacifico', 'lobster' => 'Lobster', 'marck' => 'MarckScript', 'vibes' => 'GreatVibes' );
	$u  = BUMBARU3D_URL . 'assets/';
	$v  = '?v=' . BUMBARU3D_VERSION;
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( '3MF slova: ' . $naslov ); ?></title>
<style>
	* { box-sizing: border-box; }
	body { margin: 0; font: 14px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #e9e6e1; color: #241a14; }
	.panel { position: sticky; top: 0; z-index: 2; background: #fff; border-bottom: 1px solid #d9d3ca; padding: 12px 18px; display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; }
	.panel h1 { font-size: 15px; margin: 0; flex-basis: 100%; }
	.panel button { font: inherit; font-weight: 700; padding: 9px 18px; border-radius: 8px; border: 0; background: #2271b1; color: #fff; cursor: pointer; }
	.panel button:disabled { opacity: .5; cursor: default; }
	.panel .note { flex-basis: 100%; margin: 0; font-size: 12.5px; color: #5c5048; }
	.upoz { flex-basis: 100%; margin: 0; padding: 8px 12px; border-radius: 8px; background: #fbe9c4; color: #5a3d00; font-weight: 600; }
	.upoz:empty { display: none; }
	.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; padding: 16px; max-width: 1500px; margin: 0 auto; }
	.card { background: #fff; border-radius: 12px; padding: 12px; box-shadow: 0 4px 24px rgba(0,0,0,.1); }
	.card h2 { font-size: 14px; margin: 0 0 8px; }
	.card svg { display: block; width: 100%; height: auto; max-height: 70vh; }
	.stat { margin: 6px 0 0; color: #5c5048; font-size: 12.5px; }
</style>
</head>
<body>
<div class="panel">
	<h1><?php echo esc_html( $naslov ); ?></h1>
	<button type="button" data-skini="slovo" disabled>Skini 3MF – slovo (ploča 1)</button>
	<button type="button" data-skini="delovi" disabled>Skini 3MF – delovi (ploča 2)</button>
	<p class="upoz" data-upoz></p>
	<p class="note">Slovo 27 mm, licem nagore: pozadi dve ključaonice (ulaz Ø9, prorez 4,4 mm, kanal 9 mm za glavu šrafa na 3–6 mm, bez podrške), napred udubljenja 2 mm sa zazorom 0,3 mm. Delovi: ime 5 mm, pločice 3 mm + natpis 1 mm, ukrasi u slojevima do 4,2 mm, svi licem nagore. Delovi se lepe u udubljenja (ukupno oko 30 mm).</p>
</div>
<div class="grid">
	<div class="card"><h2>Kako izgleda (raspored kupca)</h2><div data-sklop>Pravim model…</div></div>
	<div class="card"><h2>Ploča 1: slovo</h2><div data-p1></div><p class="stat" data-s1></p></div>
	<div class="card"><h2>Ploča 2: delovi</h2><div data-p2></div><p class="stat" data-s2></p></div>
</div>
<script src="<?php echo esc_url( $u . 'gen/vendor/clipper.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/earcut.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/opentype.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/bumbaru-gen.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'slovo-geo.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'slovo-3mf.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'filament.js' . $v ); ?>"></script>
<script>
(function () {
	var FIL = <?php echo $sa ? bumbaru_fil_js_cfg( $oid, $iid, $it->get_quantity(), 'slovo' ) : 'null'; // phpcs:ignore -- JSON ?>;
	var RAW = <?php echo wp_json_encode( $raw ); ?>, BOJE = <?php echo wp_json_encode( $boje ); ?>, FI = <?php echo wp_json_encode( $fi ); ?>;
	var BASE = <?php echo wp_json_encode( $u . 'slovo/' ); ?>, V = <?php echo wp_json_encode( $v ); ?>, FAJL = <?php echo wp_json_encode( $fajl ); ?>, AUTO = <?php echo $sa ? 'true' : 'false'; ?>;
	var S = BumbaruSlovoGeo, q = function (s) { return document.querySelector(s); };
	var json = function (u) { return fetch(u).then(function (r) { if (!r.ok) throw new Error(u + ': ' + r.status); return r.json(); }); };
	var font = function (f) { return new Promise(function (ok, no) { opentype.load(BASE + 'fontovi/' + f + '.ttf' + V, function (e, x) { if (e) no(e); else ok(x); }); }); };
	var hex = function (id) { return (BOJE[id] || { hex: '#ccc' }).hex; };
	var slovoFajl = RAW.fontSlova + '-' + RAW.slovo.codePointAt(0).toString(16).padStart(4, '0') + '.json';
	var model = null;
	Promise.all([json(BASE + 'slova/' + slovoFajl + V), json(BASE + 'elementi.json' + V), font(FI[RAW.fontImena] || 'Pacifico'), font('NunitoXB')]).then(function (r) {
		var L = r[0], E = r[1], fI = r[2], fT = r[3];
		// sklop (kao pregled na sajtu)
		var h = '<svg viewBox="-62 -12 364 274" xmlns="http://www.w3.org/2000/svg"><path d="' + L.d + '" fill="' + hex(RAW.boje.slovo) + '" stroke="#0004" stroke-width=".6" fill-rule="evenodd"/>';
		(RAW.elementi || []).forEach(function (it) {
			var tr = 'translate(' + it.x + ' ' + it.y + ') rotate(' + (it.r || 0) + ') scale(' + (it.s || 1) + ')', sl = [];
			if (it.vrsta === 'ime') { var n = S.ime(fI, RAW.ime, RAW.fontImena); sl = [[hex(RAW.boje.ime), n.d]]; }
			else if (it.vrsta === 'ploca') { var p = S.ploca(E, it.kljuc, RAW.podaci, RAW.pismo, fT); sl = [[hex(RAW.boje.ploce), p.d.osn], [hex(RAW.boje.natpis), p.d.ak], [hex(RAW.boje.natpis), p.d.tx]]; }
			else if (E.ukrasi[it.kljuc]) { sl = E.ukrasi[it.kljuc].l.map(function (l) { return [hex((it.boje && it.boje[l[0]]) || l[0]), l[1]]; }); }
			h += '<g transform="' + tr + '">' + sl.map(function (l) { return '<path d="' + l[1] + '" fill="' + l[0] + '" fill-rule="evenodd" stroke="#0003" stroke-width=".3"/>'; }).join('') + '</g>';
		});
		q('[data-sklop]').innerHTML = h + '</svg>';
		model = BumbaruSlovo3MF.napravi(RAW, { L: L, E: E, fontIme: fI, fontTekst: fT, boja: function (id) { return BOJE[id] ? { hex: BOJE[id].hex, naziv: BOJE[id].naziv } : null; } });
		q('[data-p1]').innerHTML = BumbaruGen.previewSVG(model.slovo.items);
		q('[data-p2]').innerHTML = model.delovi.items.length ? BumbaruGen.previewSVG(model.delovi.items) : '<p>Nema delova.</p>';
		var s1 = BumbaruGen.stats(model.slovo.items), s2 = BumbaruGen.stats(model.delovi.items);
		q('[data-s1]').textContent = 'Boja: ' + (BOJE[RAW.boje.slovo] || { naziv: RAW.boje.slovo }).naziv + ' · ' + s1.trouglova + ' trouglova · ' + Math.round(model.slovo.bajtovi.length / 1024) + ' KB · ' + L.w.toFixed(0) + ' × ' + L.h.toFixed(0) + ' mm';
		q('[data-s2]').textContent = 'Boje: ' + Object.keys(model.boje).map(function (k) { return model.boje[k]; }).join(', ') + ' · ' + model.delovi.items.length + ' delova · ' + Math.round(model.delovi.bajtovi.length / 1024) + ' KB';
		q('[data-upoz]').textContent = model.upozorenja.join(' ');
		document.querySelectorAll('[data-skini]').forEach(function (b) { b.disabled = false; });
		if (AUTO) { skini('slovo'); setTimeout(function () { skini('delovi'); }, 700); }
	}).catch(function (e) { q('[data-sklop]').textContent = 'Model nije napravljen: ' + e; });
	function skini(k) {
		if (!model) return;
		// potrošnja filamenta: slovo i delovi zajedno, jednom po stavci
		if (FIL && window.BumbaruFil) { BumbaruFil.posalji(FIL, model.slovo.items.concat(model.delovi.items)); FIL = null; }
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob([model[k].bajtovi], { type: 'model/3mf' }));
		a.download = [FAJL, RAW.slovo, RAW.ime, k].join('-').replace(/\s+/g, '-') + '.3mf';
		document.body.appendChild(a); a.click(); a.remove();
	}
	document.querySelectorAll('[data-skini]').forEach(function (b) { b.addEventListener('click', function () { skini(b.getAttribute('data-skini')); }); });
})();
</script>
</body>
</html>
	<?php
	exit;
} );
