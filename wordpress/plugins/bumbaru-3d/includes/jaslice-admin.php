<?php
/**
 * Božićni stalak sa podmetačima, administracija: strana „Skini 3MF (ZIP)” sklapa sve što se štampa za jednu stavku.
 * Gotovi delovi (scena, stalak, podmetači) su u assets/jaslice/3mf, a pločica sa prezimenom se pravi u pregledaču
 * (assets/jaslice-3mf.js). ZIP ima i UPUTSTVO.txt sa bojama po delu.
 */

defined( 'ABSPATH' ) || exit;

function bumbaru_ja_3mf_url( $order_id = 0, $item_id = 0 ) {
	$args = array( 'action' => 'bumbaru_ja_3mf' );
	if ( $order_id && $item_id ) {
		$args['porudzbina'] = (int) $order_id;
		$args['stavka']     = (int) $item_id;
	}
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}

function bumbaru_ja_item_raw( $item ) {
	if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) ) {
		return null;
	}
	$raw = $item->get_meta( '_bu_raw' );
	return is_array( $raw ) && isset( $raw['type'], $raw['podmetaci'] ) && 'jaslice' === $raw['type'] ? $raw : null;
}

/** Kratak opis: „Rođenje Hristovo · Petrović · 6 podmetača”. */
function bumbaru_ja_opis( $raw ) {
	$o = array();
	if ( ! empty( $raw['stalak'] ) ) {
		$s   = bumbaru_ja_scene();
		$o[] = ! empty( $raw['obe'] ) ? 'obe scene' : $s[ $raw['scena'] ]['naziv'];
		$o[] = $raw['prezime'];
	}
	$o[] = count( $raw['podmetaci'] ) . ' podmetača';
	return implode( ' · ', $o );
}

/** Fajlovi iz assets/jaslice/3mf za izbor kupca (bez pločice sa prezimenom). */
function bumbaru_ja_fajlovi( $raw ) {
	$f = array();
	if ( ! empty( $raw['stalak'] ) ) {
		foreach ( bumbaru_ja_scene() as $id => $s ) {
			if ( ! empty( $raw['obe'] ) || $id === $raw['scena'] ) {
				$f = array_merge( $f, $s['fajl'] );
			}
		}
		$f[] = 'drzac';
		$f[] = 'cepovi';
	}
	foreach ( (array) $raw['podmetaci'] as $m ) {
		$f[] = 'podmetac-' . $m;
	}
	return $f;
}

add_action( 'woocommerce_after_order_itemmeta', function ( $item_id, $item ) {
	$raw = bumbaru_ja_item_raw( $item );
	if ( ! $raw || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$sk = (string) $item->get_meta( '_bu_gen_skinuto' );
	echo '<p class="bu-gen-links" style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;align-items:center">'
		. ( $sk
			? '<span style="background:#e3efe5;color:#2f5b3b;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">' . esc_html( '3MF skinut ' . mysql2date( 'j. n. \\u H:i', $sk ) ) . '</span>'
			: '<span style="background:#F5C137;color:#312018;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">3MF još nije skinut</span>' )
		. '<a class="button button-small button-primary" target="_blank" href="' . esc_url( bumbaru_ja_3mf_url( $item->get_order_id(), $item_id ) ) . '">Skini 3MF (ZIP)</a></p>';
}, 20, 2 );

// Skidanje je uspelo: oznaka na stavci (poziva je strana ispod, posle napravljenog ZIP-a).
add_action( 'wp_ajax_bumbaru_ja_skinuto', function () {
	check_ajax_referer( 'bumbaru_ja' );
	$o   = current_user_can( 'manage_woocommerce' ) ? wc_get_order( isset( $_POST['porudzbina'] ) ? absint( $_POST['porudzbina'] ) : 0 ) : null;
	$it  = $o ? $o->get_item( isset( $_POST['stavka'] ) ? absint( $_POST['stavka'] ) : 0 ) : null;
	$raw = $it ? bumbaru_ja_item_raw( $it ) : null;
	if ( ! $raw ) {
		wp_send_json_error( 'Stavka nije nađena.' );
	}
	if ( ! $it->get_meta( '_bu_gen_skinuto' ) ) {
		$it->update_meta_data( '_bu_gen_skinuto', current_time( 'mysql' ) );
		$it->save();
		$o->add_order_note( '3MF preuzet: ' . bumbaru_ja_opis( $raw ) . '.' );
		if ( function_exists( 'bumbaru_gen_flush_count' ) ) {
			bumbaru_gen_flush_count();
		}
	}
	wp_send_json_success();
} );

add_action( 'admin_post_bumbaru_ja_3mf', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$raw    = array( 'type' => 'jaslice', 'stalak' => 1, 'scena' => 'rodjenje', 'obe' => 1, 'prezime' => 'Petrović', 'pismo' => 'lat', 'font' => 'pisani', 'podmetaci' => array_keys( bumbaru_ja_motivi() ) );
	$naslov = 'Proba: obe scene i svih 12 podmetača';
	$fajl   = 'JS-proba';
	$sa     = false;
	$kom    = 1;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- samo čitanje
	$oid = isset( $_GET['porudzbina'] ) ? absint( $_GET['porudzbina'] ) : 0;
	$iid = isset( $_GET['stavka'] ) ? absint( $_GET['stavka'] ) : 0;
	if ( ! $oid && isset( $_GET['prezime'] ) ) { // proba drugog prezimena bez porudžbine
		$p = bumbaru_ja_prezime( wp_unslash( $_GET['prezime'] ) );
		if ( '' !== $p && bumbaru_ja_pismo( $p ) ) {
			$raw['prezime'] = $p;
			$raw['pismo']   = bumbaru_ja_pismo( $p );
		}
		$raw['font'] = isset( $_GET['font'] ) && 'klasicni' === $_GET['font'] ? 'klasicni' : 'pisani';
	}
	// phpcs:enable
	if ( $oid && $iid && function_exists( 'wc_get_order' ) ) {
		$o  = wc_get_order( $oid );
		$it = $o ? $o->get_item( $iid ) : null;
		$r  = $it ? bumbaru_ja_item_raw( $it ) : null;
		if ( ! $r ) {
			wp_die( 'Stavka nije nađena.' );
		}
		$raw    = $r;
		$sa     = true;
		$kom    = max( 1, (int) $it->get_quantity() );
		$fajl   = 'JS-' . $o->get_order_number();
		$naslov = 'Porudžbina #' . $o->get_order_number() . ' · ' . bumbaru_ja_opis( $raw ) . ( $kom > 1 ? ' · ' . $kom . ' kom' : '' );
	}
	$boje = array(
		'tamno-plava' => array( 'hex' => '#1F2F5A', 'naziv' => 'Tamno plava' ),
		'bela'        => array( 'hex' => '#F3EEE5', 'naziv' => 'Bela' ),
		'bez'         => array( 'hex' => '#D9C3A0', 'naziv' => 'Bež' ),
		'braon'       => array( 'hex' => '#7A5236', 'naziv' => 'Braon' ),
		'zuta'        => array( 'hex' => '#F2C230', 'naziv' => 'Žuta' ),
		'zelena'      => array( 'hex' => '#2F5B3B', 'naziv' => 'Zelena' ),
	);
	$u = BUMBARU3D_URL . 'assets/';
	$v = '?v=' . BUMBARU3D_VERSION;
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="sr-Latn">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( '3MF: ' . $naslov ); ?></title>
<style>
	* { box-sizing: border-box; }
	body { margin: 0; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #F6F1E8; color: #312018; }
	main { max-width: 900px; margin: 0 auto; padding: 24px 18px 48px; }
	h1 { font-size: 21px; margin: 0 0 14px; }
	h2 { font-size: 16px; margin: 28px 0 8px; }
	button { font: inherit; font-weight: 700; min-height: 44px; padding: 0 20px; border: 0; border-radius: 10px; background: #2271b1; color: #fff; cursor: pointer; }
	button:disabled { opacity: .5; cursor: default; }
	svg { display: block; width: 100%; height: auto; }
	.st { margin: 10px 0 0; min-height: 1.5em; }
	table { width: 100%; border-collapse: collapse; }
	td { padding: 7px 10px 7px 0; border-bottom: 1px solid #DDD3C3; vertical-align: top; }
	.b { display: inline-flex; align-items: center; gap: 6px; margin-right: 12px; white-space: nowrap; }
	.b i { width: 13px; height: 13px; border-radius: 50%; border: 1px solid #0003; }
</style>
</head>
<body>
<main>
	<h1><?php echo esc_html( $naslov ); ?></h1>
	<button type="button" data-skini disabled>Skini ZIP za štampu</button>
	<p class="st" data-st role="status">Pripremam fajlove…</p>
	<?php if ( ! empty( $raw['stalak'] ) ) : ?><h2>Pločica sa prezimenom</h2><div data-ploca></div><?php endif; ?>
	<h2>Šta se štampa</h2>
	<table data-tab></table>
</main>
<script src="<?php echo esc_url( $u . 'gen/vendor/clipper.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/earcut.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/opentype.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/bumbaru-gen.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'jaslice-3mf.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'filament.js' . $v ); ?>"></script>
<script>
(function () {
	var FIL = <?php echo $sa ? bumbaru_fil_js_cfg( $oid, $iid, $kom, 'jaslice' ) : 'null'; // phpcs:ignore -- JSON ?>;
	var RAW = <?php echo wp_json_encode( $raw ); ?>, BOJE = <?php echo wp_json_encode( $boje ); ?>, FAJLOVI = <?php echo wp_json_encode( bumbaru_ja_fajlovi( $raw ) ); ?>;
	var BASE = <?php echo wp_json_encode( $u . 'jaslice/' ); ?>, V = <?php echo wp_json_encode( $v ); ?>, IME = <?php echo wp_json_encode( $fajl ); ?>;
	var FONT = <?php echo wp_json_encode( array( 'pisani' => $u . 'slovo/fontovi/Pacifico.ttf' . $v, 'klasicni' => $u . 'jaslice/Kurale-Regular.ttf' . $v ) ); ?>;
	var OZN = <?php echo wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'bumbaru_ja' ), 'porudzbina' => $oid, 'stavka' => $iid ) ); ?>;
	var G = BumbaruGen, q = function (s) { return document.querySelector(s); }, zip = null, mere = {};
	var uzmi = function (u) { return fetch(u + V).then(function (r) { if (!r.ok) throw new Error(u.split('/').pop() + ' (' + r.status + ')'); return r; }); };
	var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); };
	var font = RAW.stalak ? new Promise(function (ok, no) { opentype.load(FONT[RAW.font] || FONT.pisani, function (e, f) { if (e) no(e); else ok(f); }); }) : null;
	Promise.all([
		Promise.all(FAJLOVI.map(function (f) { return uzmi(BASE + '3mf/' + f + '.3mf').then(function (r) { return r.arrayBuffer(); }).then(function (b) { return { name: IME + '/' + f + '.3mf', data: new Uint8Array(b) }; }); })),
		uzmi(BASE + 'mere.json').then(function (r) { return r.json(); }),
		RAW.stalak ? uzmi(BASE + 'plocica.json').then(function (r) { return r.json(); }) : null, font
	]).then(function (r) {
		var svi = r[0], M = {}, opis = [];
		FAJLOVI.forEach(function (f) { M[f] = r[1][f.replace('podmetac-', '')] || {}; });
		if (RAW.stalak) {
			var p = BumbaruJaslice3MF.napravi(RAW, r[2], r[3], function (id) { return BOJE[id]; }), naz = 'plocica-' + RAW.prezime.replace(/\s+/g, '-');
			svi.push({ name: IME + '/' + naz + '.3mf', data: p.bajtovi });
			var m = BumbaruFil.izmeri(p.items); M[naz] = {};
			Object.keys(m).forEach(function (k) { M[naz][k] = [m[k].mm3, m[k].mm2]; });
			q('[data-ploca]').innerHTML = plocica(p.items[0].delovi[p.items[0].delovi.length - 1]);
			if (p.visina < 6) opis.push('Prezime je sitno (slova ' + p.visina.toFixed(1).replace('.', ',') + ' mm). Proverite prvi sloj natpisa.');
		}
		var red = '';
		Object.keys(M).forEach(function (f) {
			var b = Object.keys(M[f]);
			b.forEach(function (k) { if (!mere[k]) mere[k] = { naziv: BOJE[k].naziv, mm3: 0, mm2: 0 }; mere[k].mm3 += M[f][k][0]; mere[k].mm2 += M[f][k][1]; });
			red += '<tr><td>' + esc(f) + '</td><td>' + b.map(function (k) { return '<span class="b"><i style="background:' + BOJE[k].hex + '"></i>' + BOJE[k].naziv + '</span>'; }).join('') + '</td></tr>';
		});
		q('[data-tab]').innerHTML = red;
		var t = ['PRE ŠTAMPE', '', 'Svi delovi: PLA, sloj 0,2 mm, dizna 0,4, 2 zida, ispuna 15 %, bez podrške.', 'Boje se menjaju tek u reljefu (poslednja 0,8 mm). Više ploča ili podmetača na jednoj ploči = manje zamena boje.', RAW.stalak ? 'Stalak se štampa na leđima. Scenu ubacite odozgo u proreze: pozadina ide u zadnji, a prednja ploča u prvi prorez.' : '', RAW.stalak ? 'Pločica sa prezimenom ide spreda, na 4 čepa. Prvo probajte da li čepovi ulaze, pa zalepite.' : '', '', 'BOJE PO DELU', ''];
		Object.keys(M).forEach(function (f) { t.push(f + ': ' + Object.keys(M[f]).map(function (k) { return BOJE[k].naziv; }).join(', ')); });
		svi.push({ name: IME + '/UPUTSTVO.txt', data: '\ufeff' + t.join('\r\n') });
		zip = G.zip(svi);
		q('[data-st]').textContent = ['Spremno: ' + (svi.length - 1) + ' fajlova za štampu.'].concat(opis).join(' ');
		q('[data-skini]').disabled = false;
	}).catch(function (e) { q('[data-st]').textContent = 'ZIP nije napravljen: ' + e.message + '. Osvežite stranu.'; });
	function plocica(n) {
		var d = n.oblik.map(function (e) { return [e.outer].concat(e.holes).map(function (r) { return 'M' + r.map(function (p) { return p[0].toFixed(2) + ' ' + (-p[1]).toFixed(2); }).join('L') + 'Z'; }).join(''); }).join('');
		return '<svg viewBox="-102 -42 204 44" role="img" aria-label="Natpis na pločici"><rect x="-100" y="-40" width="200" height="40" fill="#7A5236"/><rect x="-50.5" y="-35" width="101" height="32" fill="#4E321F"/><path d="' + d + '" fill="#D9C3A0" fill-rule="evenodd"/></svg>';
	}
	q('[data-skini]').addEventListener('click', function () {
		if (!zip) return;
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob([zip], { type: 'application/zip' })); a.download = IME + '.zip';
		document.body.appendChild(a); a.click(); a.remove();
		if (!FIL) return;
		var b = new FormData(); b.append('action', 'bumbaru_fil_zapis'); b.append('_ajax_nonce', FIL.nonce); b.append('porudzbina', FIL.porudzbina); b.append('stavka', FIL.stavka); b.append('kom', FIL.kom); b.append('izvor', FIL.izvor); b.append('delovi', JSON.stringify(mere));
		fetch(FIL.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).catch(function () {});
		var c = new FormData(); c.append('action', 'bumbaru_ja_skinuto'); c.append('_ajax_nonce', OZN.nonce); c.append('porudzbina', OZN.porudzbina); c.append('stavka', OZN.stavka);
		fetch(OZN.url, { method: 'POST', body: c, credentials: 'same-origin' }).catch(function () {});
		FIL = null;
	});
})();
</script>
</body>
</html>
	<?php
	exit;
} );
