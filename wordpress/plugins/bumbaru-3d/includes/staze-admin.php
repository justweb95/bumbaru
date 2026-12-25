<?php
/**
 * Trkačka staza u ramu, administracija (samo za administratora prodavnice):
 *  - „Štampaj podlogu A4”: ista podloga kao pregled na sajtu, bez 3D delova, sa isprekidanim oznakama gde se lepe
 *    staza, kružići krivina, pločice sektora, pit-lejn i start/cilj (kupac ovu stranu ne vidi); PNG 300 dpi.
 *  - „Skini 3MF staze”: 3MF se pravi u pregledaču (assets/staze-3mf.js + generator), delovi su u pravom položaju na A4.
 *    Staze sa 4 sektora (serija „moto”) imaju 7 fajlova (bela osnova sa žlebom, 4 trake, 2 ploče sa oznakama) u jednom ZIP-u.
 * Stavka je „gotova” kad su otvoreni i 3MF i podloga (oznake _bu_st_3mf i _bu_gen_skinuto).
 */

defined( 'ABSPATH' ) || exit;

function bumbaru_st_url( $akcija, $order_id = 0, $item_id = 0 ) {
	$args = array( 'action' => $akcija );
	if ( $order_id && $item_id ) {
		$args['porudzbina'] = (int) $order_id;
		$args['stavka']     = (int) $item_id;
	}
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}
function bumbaru_st_stampa_url( $order_id = 0, $item_id = 0 ) {
	return bumbaru_st_url( 'bumbaru_st_podloga', $order_id, $item_id );
}
function bumbaru_st_3mf_url( $order_id = 0, $item_id = 0 ) {
	return bumbaru_st_url( 'bumbaru_st_3mf', $order_id, $item_id );
}

/** Izbor iz stavke porudžbine (ili null ako stavka nije trkačka staza). */
function bumbaru_st_item_raw( $item ) {
	if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) ) {
		return null;
	}
	$raw = $item->get_meta( '_bu_raw' );
	return is_array( $raw ) && isset( $raw['type'] ) && 'staza' === $raw['type'] ? $raw : null;
}

function bumbaru_st_status( $item ) {
	return array(
		'3mf'     => (string) $item->get_meta( '_bu_st_3mf' ),
		'podloga' => (string) $item->get_meta( '_bu_gen_skinuto' ),
	);
}

function bumbaru_st_ceka( $item ) {
	$s = bumbaru_st_status( $item );
	return ! $s['3mf'] || ! $s['podloga'];
}

/** Kratak opis stavke: „Silverstone · Pobednici i rekordi · SR · Marko”. */
function bumbaru_st_opis( $raw ) {
	$l = bumbaru_st_lista();
	$p = bumbaru_st_podloge();
	return implode( ' · ', array_filter( array(
		isset( $l[ $raw['staza'] ] ) ? $l[ $raw['staza'] ]['naziv'] : $raw['staza'],
		isset( $p[ $raw['podloga'] ] ) ? $p[ $raw['podloga'] ] : '',
		strtoupper( $raw['jezik'] ),
		isset( $raw['ime'] ) ? $raw['ime'] : '',
	) ) );
}

/** Stavka iz porudžbine za strane štampe (ili null) i upis oznake kad je strana otvorena. */
function bumbaru_st_stavka( $meta, $beleska ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- samo čitanje (oznaka „otvoreno” kao kod CS2 mape)
	$oid = isset( $_GET['porudzbina'] ) ? absint( $_GET['porudzbina'] ) : 0;
	$iid = isset( $_GET['stavka'] ) ? absint( $_GET['stavka'] ) : 0;
	// phpcs:enable
	if ( ! $oid || ! $iid || ! function_exists( 'wc_get_order' ) ) {
		return null;
	}
	$o   = wc_get_order( $oid );
	$it  = $o ? $o->get_item( $iid ) : null;
	$raw = $it ? bumbaru_st_item_raw( $it ) : null;
	if ( ! $raw ) {
		return null;
	}
	if ( ! $it->get_meta( $meta ) ) {
		$it->update_meta_data( $meta, current_time( 'mysql' ) );
		$it->save();
		$o->add_order_note( $beleska . ': ' . bumbaru_st_opis( $raw ) . '.' );
		if ( function_exists( 'bumbaru_gen_flush_count' ) ) {
			bumbaru_gen_flush_count();
		}
	}
	return array( 'raw' => $raw, 'order' => $o, 'item' => $it );
}

// U porudžbini: uz stavku sa stazom „Skini 3MF staze”, „Štampaj podlogu A4” i „Skini A4 (PNG)”.
add_action( 'woocommerce_after_order_itemmeta', function ( $item_id, $item ) {
	$raw = bumbaru_st_item_raw( $item );
	if ( ! $raw || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$st   = bumbaru_st_status( $item );
	$oid  = $item->get_order_id();
	$znak = function ( $kad, $da, $ne ) {
		return $kad
			? '<span style="background:#e3efe5;color:#2f5b3b;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">' . esc_html( $da . ' ' . mysql2date( 'j. n. \\u H:i', $kad ) ) . '</span>'
			: '<span style="background:#F5C137;color:#312018;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">' . esc_html( $ne ) . '</span>';
	};
	echo '<p class="bu-gen-links" style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;align-items:center">'
		. $znak( $st['3mf'], '3MF staze skinut', '3MF staze još nije skinut' ) // phpcs:ignore
		. $znak( $st['podloga'], 'Podloga otvorena', 'Podloga još nije štampana' ) // phpcs:ignore
		. '</p><p class="bu-gen-links" style="margin:6px 0 0;display:flex;gap:6px;flex-wrap:wrap;align-items:center">'
		. '<a class="button button-small button-primary" target="_blank" href="' . esc_url( bumbaru_st_3mf_url( $oid, $item_id ) ) . '">' . ( 'moto' === bumbaru_st_serija( $raw['staza'] ) ? 'Skini 3MF staze (ZIP, 7 fajlova)' : 'Skini 3MF staze' ) . '</a>'
		. '<a class="button button-small button-primary" target="_blank" href="' . esc_url( bumbaru_st_stampa_url( $oid, $item_id ) ) . '">Štampaj podlogu A4</a>'
		. '<a class="button button-small" target="_blank" href="' . esc_url( add_query_arg( 'preuzmi', 'png', bumbaru_st_stampa_url( $oid, $item_id ) ) ) . '">Skini A4 (PNG 300 dpi)</a>'
		. '</p>';
}, 20, 2 );

/** Zajednički deo strana: izbor staze, podloge i jezika (menja se i bez porudžbine, za probu). */
function bumbaru_st_panel_izbor( $raw ) {
	$o = '';
	foreach ( bumbaru_st_serije() as $sk => $sv ) {
		$o .= '<optgroup label="' . esc_attr( $sv['naziv'] ) . '">';
		foreach ( bumbaru_st_lista( $sk ) as $id => $s ) {
			$o .= '<option value="' . esc_attr( $id ) . '"' . selected( $id, $raw['staza'], false ) . '>' . esc_html( $s['naziv'] ) . '</option>';
		}
		$o .= '</optgroup>';
	}
	$p = '';
	foreach ( bumbaru_st_podloge() as $k => $n ) {
		$p .= '<option value="' . esc_attr( $k ) . '"' . selected( $k, $raw['podloga'], false ) . '>' . esc_html( $n ) . '</option>';
	}
	return '<label>Staza<select data-k="staza">' . $o . '</select></label>'
		. '<label>Podloga<select data-k="podloga">' . $p . '</select></label>'
		. '<label>Jezik<select data-k="jezik"><option value="sr"' . selected( 'sr', $raw['jezik'], false ) . '>SR</option><option value="en"' . selected( 'en', $raw['jezik'], false ) . '>EN</option></select></label>';
}

/** Šifra proizvoda po stazi izabranoj na strani (za ime fajla): PK-03 ili PK-05, i broj porudžbine ako ga ima. */
function bumbaru_st_fajl_js( $broj ) {
	$s = bumbaru_st_serije();
	return 'function fajl(id) { return (id.indexOf("moto-") === 0 ? ' . wp_json_encode( $s['moto']['sifra'] ) . ' : ' . wp_json_encode( $s['f1']['sifra'] ) . ') + ' . wp_json_encode( '' !== $broj ? '-' . $broj : '' ) . '; }';
}

function bumbaru_st_strana_css() {
	return 'body{margin:0;font:14px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#e9e6e1;color:#241a14}'
		. '.panel{position:sticky;top:0;z-index:2;background:#fff;border-bottom:1px solid #d9d3ca;padding:12px 18px;display:flex;flex-wrap:wrap;gap:10px 18px;align-items:end}'
		. '.panel h1{font-size:15px;margin:0 0 4px;flex-basis:100%}.panel label{display:grid;gap:3px;font-size:12px;font-weight:600}'
		. '.panel input[type=text],.panel select{font:inherit;padding:6px 8px;border:1px solid #bbb;border-radius:6px;min-width:120px}'
		. '.panel .chk{display:flex;gap:6px;align-items:center;font-weight:500;font-size:13px}'
		. '.panel button{font:inherit;font-weight:700;padding:9px 18px;border-radius:8px;border:0;background:#2271b1;color:#fff;cursor:pointer}.panel button:disabled{opacity:.6}'
		. '.panel .note{flex-basis:100%;margin:0;font-size:12.5px;color:#5c5048}';
}

// Strana „Štampaj podlogu A4”.
add_action( 'admin_post_bumbaru_st_podloga', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$raw    = array( 'staza' => 'silverstone', 'podloga' => 'info', 'jezik' => 'sr', 'ime' => '', 'tekst' => '', 'datum' => '' );
	$naslov = 'Podloga A4 (bez porudžbine)';
	$broj   = '';
	$s      = bumbaru_st_stavka( '_bu_gen_skinuto', 'Podloga A4 otvorena za štampu' );
	if ( $s ) {
		$raw    = array_merge( $raw, $s['raw'] );
		$broj   = (string) $s['order']->get_order_number();
		$naslov = 'Porudžbina #' . $s['order']->get_order_number() . ' · ' . trim( $s['order']->get_billing_first_name() . ' ' . $s['order']->get_billing_last_name() ) . ' · ' . bumbaru_st_opis( $raw ) . ( $s['item']->get_quantity() > 1 ? ' · ' . (int) $s['item']->get_quantity() . ' kom' : '' );
	}
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( 'Štampa podloge: ' . $naslov ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( BUMBARU3D_URL . 'assets/fonts/csmapa.css?v=' . BUMBARU3D_VERSION ); ?>" />
<style>
	@page { size: A4 portrait; margin: 0; }
	* { box-sizing: border-box; }
	<?php echo bumbaru_st_strana_css(); // phpcs:ignore -- stalni CSS ?>
	.list { width: 210mm; height: 297mm; margin: 18px auto; background: #fff; box-shadow: 0 4px 24px rgba(0,0,0,.18); overflow: hidden; }
	.list svg { display: block; width: 210mm; height: 297mm; }
	@media print { body { background: #fff; } .panel { display: none; } .list { margin: 0; box-shadow: none; } }
</style>
</head>
<body>
<div class="panel">
	<h1><?php echo esc_html( $naslov ); ?></h1>
	<?php echo bumbaru_st_panel_izbor( $raw ); // phpcs:ignore -- očišćeno u funkciji ?>
	<label>Ime (posveta)<input type="text" data-k="ime" maxlength="28" value="<?php echo esc_attr( $raw['ime'] ); ?>" /></label>
	<label>Tekst<input type="text" data-k="tekst" maxlength="40" value="<?php echo esc_attr( $raw['tekst'] ); ?>" /></label>
	<label>Datum<input type="text" data-k="datum" maxlength="20" value="<?php echo esc_attr( $raw['datum'] ); ?>" /></label>
	<label class="chk"><input type="checkbox" data-oznake checked /> isprekidane oznake za lepljenje</label>
	<button type="button" onclick="window.print()">Štampaj</button>
	<button type="button" data-png>Skini A4 (PNG 300 dpi)</button>
	<p class="note">Foto papir A4 (sjajni), u štampaču: veličina A4, razmera 100% (ne „Prilagodi”), kvalitet „Foto”. Isprekidane linije pokazuju gde se lepe 3D staza, kružići krivina, pločice sektora, PIT IN / PIT OUT i start/cilj; 3D delovi iz 3MF fajla su u istom položaju. PDF: Štampaj → „Sačuvaj kao PDF”. PNG 300 dpi (2480 × 3508) štampajte u stvarnoj veličini.</p>
</div>
<div class="list" data-list></div>
<script src="<?php echo esc_url( BUMBARU3D_URL . 'assets/staze.js?v=' . BUMBARU3D_VERSION ); ?>"></script>
<script>
(function () {
	var BASE = <?php echo wp_json_encode( BUMBARU3D_URL . 'assets/staze/' ); ?>;
	window.BUMBARU_ST_V = <?php echo wp_json_encode( BUMBARU3D_VERSION ); ?>;
	var list = document.querySelector('[data-list]'), red = 0;
	var k = function (n) { return document.querySelector('[data-k="' + n + '"]').value; };
	function crtaj() {
		var n = ++red, st = { staza: k('staza'), podloga: k('podloga'), jezik: k('jezik'), ime: k('ime').trim(), tekst: k('tekst').trim(), datum: k('datum').trim() };
		return BumbaruStaze.ucitaj(BASE, st.staza).then(function (D) {
			if (n !== red) return;
			list.innerHTML = BumbaruStaze.svg(st, D, { stampa: true, oznake: document.querySelector('[data-oznake]').checked });
			BumbaruStaze.poravnaj(list);
		});
	}
	document.querySelector('.panel').addEventListener('input', crtaj);
	document.querySelector('.panel').addEventListener('change', crtaj);
	var CSS = <?php echo wp_json_encode( BUMBARU3D_URL . 'assets/fonts/csmapa.css?v=' . BUMBARU3D_VERSION ); ?>;
	<?php echo bumbaru_st_fajl_js( $broj ); // phpcs:ignore -- JSON iz funkcije ?>
	function dataUrl(u) {
		return fetch(u, { credentials: 'same-origin' }).then(function (r) { return r.blob(); }).then(function (b) {
			return new Promise(function (ok) { var f = new FileReader(); f.onload = function () { ok(f.result); }; f.readAsDataURL(b); });
		});
	}
	function fontovi() {
		return fetch(CSS).then(function (r) { return r.text(); }).then(function (css) {
			var urls = [], re = /url\(['"]?([^'")]+)['"]?\)/g, m;
			while ((m = re.exec(css))) urls.push(m[1]);
			return Promise.all(urls.map(function (u) { return dataUrl(new URL(u, new URL(CSS, location.href)).href).then(function (d) { css = css.split(u).join(d); }); })).then(function () { return css; });
		});
	}
	// PNG 300 dpi iz istog SVG-a (fontovi se ugrade u SVG kao data URL).
	function png(btn) {
		if (btn) { btn.disabled = true; btn.textContent = 'Pravim PNG…'; }
		var el = list.querySelector('svg').cloneNode(true);
		return fontovi().then(function (css) {
			var st = document.createElementNS('http://www.w3.org/2000/svg', 'style');
			st.textContent = css;
			el.insertBefore(st, el.firstChild);
			el.setAttribute('width', '2480'); el.setAttribute('height', '3508');
			var url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(el)], { type: 'image/svg+xml' }));
			return new Promise(function (ok, no) {
				var im = new Image();
				im.onload = function () {
					setTimeout(function () {
						var c = document.createElement('canvas'); c.width = 2480; c.height = 3508;
						var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(im, 0, 0, c.width, c.height);
						URL.revokeObjectURL(url);
						c.toBlob(function (b) {
							var a = document.createElement('a');
							a.href = URL.createObjectURL(b);
							a.download = [fajl(k('staza')), k('staza'), k('podloga'), k('jezik')].join('-') + '-A4-300dpi.png';
							document.body.appendChild(a); a.click(); a.remove();
							ok();
						}, 'image/png');
					}, 300);
				};
				im.onerror = no;
				im.src = url;
			});
		}).catch(function (e) { alert('PNG nije napravljen: ' + e + '. Koristite Štampaj → Sačuvaj kao PDF.'); })
			.then(function () { if (btn) { btn.disabled = false; btn.textContent = 'Skini A4 (PNG 300 dpi)'; } });
	}
	document.querySelector('[data-png]').addEventListener('click', function (e) { png(e.currentTarget); });
	var spremno = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('800 10px Montserrat'), document.fonts.load('600 10px Geologica')]) : Promise.resolve();
	spremno.then(crtaj, crtaj).then(function () {
		if (/[?&]preuzmi=png/.test(location.search)) png(document.querySelector('[data-png]'));
	});
})();
</script>
</body>
</html>
	<?php
	exit;
} );

// Strana „Skini 3MF staze”: model se pravi u pregledaču i odmah preuzme.
add_action( 'admin_post_bumbaru_st_3mf', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$raw    = array( 'staza' => 'silverstone', 'podloga' => 'info', 'jezik' => 'sr' );
	$naslov = '3MF staze (bez porudžbine)';
	$broj   = '';
	$s      = bumbaru_st_stavka( '_bu_st_3mf', '3MF staze preuzet' );
	if ( $s ) {
		$raw    = array_merge( $raw, $s['raw'] );
		$broj   = (string) $s['order']->get_order_number();
		$naslov = 'Porudžbina #' . $s['order']->get_order_number() . ' · ' . bumbaru_st_opis( $raw ) . ( $s['item']->get_quantity() > 1 ? ' · ' . (int) $s['item']->get_quantity() . ' kom' : '' );
	}
	$u = BUMBARU3D_URL . 'assets/';
	$v = '?v=' . BUMBARU3D_VERSION;
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( '3MF staze: ' . $naslov ); ?></title>
<style>
	* { box-sizing: border-box; }
	<?php echo bumbaru_st_strana_css(); // phpcs:ignore -- stalni CSS ?>
	.prev { max-width: 760px; margin: 18px auto; background: #fff; border-radius: 12px; padding: 14px; box-shadow: 0 4px 24px rgba(0,0,0,.12); }
	.prev svg { display: block; width: 100%; height: auto; }
	.stat { text-align: center; margin: 8px 0 0; color: #5c5048; }
	.delovi { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 14px; }
	.delovi figure { margin: 0; border: 1px solid #e3ddd4; border-radius: 10px; padding: 12px; background: #cfd6da; display: flex; flex-direction: column; gap: 10px; }
	.delovi figure svg { max-height: 420px; }
	.delovi figcaption { background: #fff; border-radius: 8px; padding: 10px 12px; font-size: 13px; margin-top: auto; }
	.delovi figcaption b { display: block; font-size: 14px; }
	.delovi figcaption button { font: inherit; font-size: 12.5px; font-weight: 600; margin: 6px 6px 0 0; padding: 5px 10px; border: 1px solid #2271b1; border-radius: 6px; background: #fff; color: #2271b1; cursor: pointer; }
	.prev.siroko { max-width: 1240px; }
	[hidden] { display: none !important; }
</style>
</head>
<body>
<div class="panel">
	<h1><?php echo esc_html( $naslov ); ?></h1>
	<?php echo bumbaru_st_panel_izbor( $raw ); // phpcs:ignore -- očišćeno u funkciji ?>
	<label data-samo="moto">Zazor žleba<select data-k="zazor"><option value="0.15">0,15 mm (tesno)</option><option value="0.25" selected>0,25 mm</option><option value="0.35">0,35 mm (labavo)</option></select></label>
	<button type="button" data-skini>Skini 3MF</button>
	<button type="button" data-proba data-samo="moto" style="background:#fff;color:#2271b1;box-shadow:inset 0 0 0 1px #2271b1">Skini probu žleba</button>
	<p class="note" data-samo="f1">Delovi su u istom položaju kao isprekidane oznake na podlozi A4: sve belo je 0–3 mm (osnova staze, pit-lejn, kružići krivina, pločice), a sve u boji iznad: staza u bojama sektora 3–4,5 mm, brojevi i natpisi 3–3,6 mm (štampa licem nagore sa ironing-om). Do 3 mm nema zamene boje; start/cilj je prekid obojene staze. Boje: bela, crvena, plava, žuta. Jezik menja natpis na pločicama sektora (SEKTOR / SECTOR).</p>
	<p class="note" data-samo="moto">Ova staza ima 4 sektora, pa se štampa u delovima: bela osnova sa žlebom (samo bela), četiri trake (svaka u svojoj boji, lepe se u žleb) i dve ploče sa brojevima i pločicama (sektori 1–3: bela, crvena, plava, žuta; sektor 4: bela, zelena). Sklopljeno je visoko 4,5 mm, kao i staze sa 3 sektora. Zazor žleba se pamti u ovom pregledaču; pre prve staze odštampajte probu žleba i izaberite zazor u koji traka lepo legne.</p>
</div>
<div class="prev"><div data-prev>Pravim model…</div><p class="stat" data-stat></p></div>
<script src="<?php echo esc_url( $u . 'gen/vendor/clipper.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/earcut.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/vendor/opentype.min.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'gen/bumbaru-gen.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'staze.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'staze-3mf.js' . $v ); ?>"></script>
<script src="<?php echo esc_url( $u . 'filament.js' . $v ); ?>"></script>
<script>
(function () {
	var BASE = <?php echo wp_json_encode( $u . 'staze/' ); ?>;
	var FIL = <?php echo $s ? bumbaru_fil_js_cfg( $s['order']->get_id(), $s['item']->get_id(), $s['item']->get_quantity(), 'staza' ) : 'null'; // phpcs:ignore -- JSON ?>;
	<?php echo bumbaru_st_fajl_js( $broj ); // phpcs:ignore -- JSON iz funkcije ?>
	window.BUMBARU_ST_V = <?php echo wp_json_encode( BUMBARU3D_VERSION ); ?>;
	var k = function (n) { return document.querySelector('[data-k="' + n + '"]').value; };
	var font = new Promise(function (ok, no) { opentype.load(<?php echo wp_json_encode( $u . 'gen/Montserrat-ExtraBold.ttf' . $v ); ?>, function (e, f) { if (e) no(e); else ok(f); }); });
	var zadnji = null, red = 0, G = BumbaruGen;
	var $ = function (q) { return document.querySelector(q); };
	var moto = function () { return k('staza').indexOf('moto-') === 0; };
	var zapamceno = function (v) { try { if (v) localStorage.setItem('bumbaru_st_zazor', v); return localStorage.getItem('bumbaru_st_zazor'); } catch (e) { return null; } };
	if (/^0\.(15|25|35)$/.test(zapamceno() || '')) $('[data-k="zazor"]').value = zapamceno();
	var ime = function () { return [fajl(k('staza')), k('staza'), k('jezik')].join('-'); };
	function sacuvaj(bajtovi, naziv, tip) {
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob([bajtovi], { type: tip || 'model/3mf' }));
		a.download = naziv;
		document.body.appendChild(a); a.click(); a.remove();
	}
	// Staza sa 4 sektora: 7 fajlova prikazanih po redu štampe, svaki može i posebno.
	var GRUPE = [
		{ re: /^1-/, n: '1. Osnova', o: 'Samo bela, 0–3 mm, sa žlebom dubokim 1 mm. Jedna štampa bez zamene boje.' },
		{ re: /^2-/, n: '2. Trake sektora', o: 'Četiri fajla, svaki u jednoj boji, visina 2,5 mm. Lepe se u žleb: crvena od starta, pa plava, žuta i zelena.' },
		{ re: /^3-/, n: '3. Brojevi i pločice, sektori 1–3', o: 'Bela, crvena, plava, žuta. Kao kod F1 staza: licem nagore, ironing.' },
		{ re: /^4-/, n: '4. Brojevi i pločice, sektor 4', o: 'Bela i zelena.' }
	];
	var BOJA = { crvena: 'crvenu', plava: 'plavu', zuta: 'žutu', zelena: 'zelenu' };
	function prikazi(m) {
		var box = $('[data-prev]');
		$('.prev').classList.toggle('siroko', !!m.fajlovi);
		if (!m.fajlovi) { box.innerHTML = G.previewSVG(m.items); return; }
		box.innerHTML = '<div class="delovi">' + GRUPE.map(function (g) {
			var f = m.fajlovi.filter(function (x) { return g.re.test(x.ime); });
			var it = [].concat.apply([], f.map(function (x) { return x.items; }));
			if (/^1/.test(g.n)) { // žleb se u pregledu vidi kao sivi trag (u fajlu je sve belo)
				it = it.map(function (i) { var c = {}; for (var q in i) c[q] = i[q]; c.delovi = i.delovi.map(function (d, n) { if (n) return d; var e = {}; for (var q in d) e[q] = d[q]; e.hex = '#a9a497'; return e; }); return c; });
			}
			return '<figure>' + G.previewSVG(it) + '<figcaption><b>' + g.n + '</b>' + g.o + '<br />' + f.map(function (x) {
				var b = (x.ime.match(/-(crvena|plava|zuta|zelena)$/) || [])[1];
				return '<button type="button" data-fajl="' + m.fajlovi.indexOf(x) + '">Skini ' + (b ? BOJA[b] : '3MF') + '</button>';
			}).join('') + '</figcaption></figure>';
		}).join('') + '</div>';
	}
	function uputstvo() {
		return ['MotoGP staza u ramu: ' + $('[data-k="staza"]').selectedOptions[0].textContent, document.querySelector('h1').textContent, '',
			'REDOSLED ŠTAMPE', '1  osnova: samo bela, 0-3 mm, sa žlebom', '2  četiri trake: crvena, plava, žuta, zelena; svaka u svojoj boji, 2,5 mm',
			'3  brojevi i pločice za sektore 1-3: bela, crvena, plava, žuta', '4  brojevi i pločice za sektor 4: bela, zelena', '',
			'LEPLJENJE', 'Trake se lepe u žleb: crvena kreće od bele pregrade (start), pa redom plava, žuta i zelena.', 'Zatim osnova, brojevi i pločice idu na isprekidane oznake na podlozi A4.', '',
			'Zazor žleba: ' + k('zazor').replace('.', ',') + ' mm po strani. Sklopljena visina: 4,5 mm.', ''].join('\r\n');
	}
	function napravi() {
		var n = ++red;
		[].forEach.call(document.querySelectorAll('[data-samo]'), function (e) { e.hidden = e.getAttribute('data-samo') !== (moto() ? 'moto' : 'f1'); });
		$('[data-skini]').textContent = moto() ? 'Skini sve (ZIP)' : 'Skini 3MF';
		$('[data-prev]').textContent = 'Pravim model…';
		zadnji = null;
		return Promise.all([BumbaruStaze.ucitaj(BASE, k('staza')), font]).then(function (r) {
			if (n !== red) return null;
			var m = BumbaruStaze3MF.napravi(r[0], { jezik: k('jezik'), font: r[1], zazor: +k('zazor') });
			zadnji = m;
			prikazi(m);
			var st = G.stats(m.items), kb = (m.fajlovi || [m]).reduce(function (z, f) { return z + f.bajtovi.length; }, 0);
			$('[data-stat]').textContent = (m.fajlovi ? m.fajlovi.length + ' fajlova · ' : '') + m.delova + ' delova · ' + st.trouglova + ' trouglova · ' + Math.round(kb / 1024) + ' KB';
			return m;
		}).catch(function (e) { $('[data-prev]').textContent = 'Model nije napravljen: ' + e; });
	}
	function skini() {
		if (!zadnji) return;
		// potrošnja filamenta za porudžbinu (svi delovi, jednom po stavci)
		if (FIL && window.BumbaruFil) BumbaruFil.posalji(FIL, zadnji.fajlovi ? [].concat.apply([], zadnji.fajlovi.map(function (f) { return f.items; })) : zadnji.items);
		if (!zadnji.fajlovi) { sacuvaj(zadnji.bajtovi, ime() + '.3mf'); return; }
		var d = ime();
		sacuvaj(G.zip(zadnji.fajlovi.map(function (f) { return { name: d + '/' + f.ime + '.3mf', data: f.bajtovi }; }).concat([{ name: d + '/UPUTSTVO.txt', data: '\ufeff' + uputstvo() }])), d + '.zip', 'application/zip');
	}
	$('[data-prev]').addEventListener('click', function (e) {
		var b = e.target.closest('[data-fajl]'), f = b && zadnji && zadnji.fajlovi[+b.getAttribute('data-fajl')];
		if (f) sacuvaj(f.bajtovi, ime() + '-' + f.ime + '.3mf');
	});
	$('[data-proba]').addEventListener('click', function () { sacuvaj(BumbaruStaze3MF.proba(), 'proba-zleba.3mf'); });
	$('.panel').addEventListener('change', function (e) { if (e.target.getAttribute('data-k') === 'zazor') zapamceno(e.target.value); napravi(); });
	$('[data-skini]').addEventListener('click', skini);
	napravi().then(function (m) { if (m && <?php echo $s ? 'true' : 'false'; ?>) skini(); });
})();
</script>
</body>
</html>
	<?php
	exit;
} );
