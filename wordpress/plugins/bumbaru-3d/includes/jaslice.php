<?php
/**
 * Božićni stalak sa podmetačima (tip „jaslice”): scena, prezime porodice i šest podmetača po izboru.
 * config jaslice.stalak: 1 = stalak sa scenom, 2 = jednostavan držač sa prezimenom na poklopcu, 0 = samo podmetači.
 *
 * Scene su ploče koje se ubacuju u proreze na stalku, pa ista osnova prima obe scene (doplata za drugu).
 * Pregled crta assets/jaslice.js; slike, fontovi i 3MF delovi su u assets/jaslice/.
 * Fajlove za štampu daje jaslice-admin.php (gotovi delovi + pločica sa prezimenom kupca).
 */

defined( 'ABSPATH' ) || exit;

/** Scene: slika pregleda i nazivi 3MF ploča (assets/jaslice/3mf). */
function bumbaru_ja_scene() {
	return array(
		'rodjenje' => array(
			'naziv' => 'Rođenje Hristovo',
			'opis'  => 'Sveta porodica u pećini',
			'slika' => 'k1.webp',
			'alt'   => 'Marija, Josif i mali Isus u jaslama, sa magaretom, volom i ovcom',
			'fajl'  => array( 'scena1-1-nebo', 'scena1-2-pecina', 'scena1-3-sveta-porodica', 'scena1-4-jasle' ),
		),
		'badnjak'  => array(
			'naziv' => 'Seča badnjaka',
			'opis'  => 'Deda i unuk u hrastovoj šumi',
			'slika' => 'k2.webp',
			'alt'   => 'Deda sa sekirom i unuk sa činijom žita pored badnjaka',
			'fajl'  => array( 'scena2-1-zora-i-brvnara', 'scena2-2-hrastova-suma', 'scena2-3-deda-i-unuk', 'scena2-4-badnjak' ),
		),
	);
}

/** Podmetači: oznaka => naziv, grupa. */
function bumbaru_ja_motivi() {
	return array(
		'ovca'     => array( 'Ovca', 'zivotinje' ),
		'magarac'  => array( 'Magarac', 'zivotinje' ),
		'vo'       => array( 'Vo', 'zivotinje' ),
		'golub'    => array( 'Golub', 'zivotinje' ),
		'koza'     => array( 'Koza', 'zivotinje' ),
		'zec'      => array( 'Zec', 'zivotinje' ),
		'badnjak'  => array( 'Badnjak', 'obicaji' ),
		'sekira'   => array( 'Sekira', 'obicaji' ),
		'kolac'    => array( 'Božićni kolač', 'obicaji' ),
		'vino'     => array( 'Vino', 'obicaji' ),
		'opanci'   => array( 'Opanci', 'obicaji' ),
		'manastir' => array( 'Manastir', 'obicaji' ),
	);
}

function bumbaru_ja_grupe() {
	return array( 'zivotinje' => 'Životinje', 'obicaji' => 'Srpski Božić' );
}

function bumbaru_ja_fontovi() {
	return array( 'pisani' => 'Pisana', 'klasicni' => 'Klasična' );
}

const BUMBARU_JA_KOM = 6;
const BUMBARU_JA_MAX = 18;

/** Podešavanje iz _bu_config. */
function bumbaru_ja_parse( $raw ) {
	$raw = is_array( $raw ) ? $raw : array();
	return array(
		'stalak'      => isset( $raw['stalak'] ) ? max( 0, min( 2, (int) $raw['stalak'] ) ) : 1,
		'druga_scena' => isset( $raw['druga_scena'] ) ? max( 0, (float) $raw['druga_scena'] ) : 790,
	);
}

/** Prezime: slova, razmak, crtica i apostrof; najviše 18 znakova. */
function bumbaru_ja_prezime( $v ) {
	$v = preg_replace( '/[^\p{L}\p{M} \-\']/u', '', wp_strip_all_tags( (string) $v ) );
	$v = trim( preg_replace( '/\s+/u', ' ', (string) $v ) );
	return mb_substr( $v, 0, BUMBARU_JA_MAX, 'UTF-8' );
}

/** Pismo prezimena: 'cir', 'lat' ili '' kad su izmešana. */
function bumbaru_ja_pismo( $v ) {
	$c = preg_match( '/\p{Cyrillic}/u', $v );
	$l = preg_match( '/\p{Latin}/u', $v );
	return $c && $l ? '' : ( $c ? 'cir' : 'lat' );
}

/** Izbor kupca → stavka ili WP_Error. */
function bumbaru_ja_choice( $product, $get ) {
	$cfg     = bumbaru_config( $product )['jaslice'];
	$lines   = array();
	$raw     = array( 'type' => 'jaslice', 'stalak' => $cfg['stalak'] );
	$doplata = 0;
	$sve     = bumbaru_ja_motivi();
	$iz      = array();
	foreach ( (array) $get( 'podmetaci', array() ) as $m ) {
		$m = is_scalar( $m ) ? sanitize_key( (string) $m ) : '';
		if ( isset( $sve[ $m ] ) && ! in_array( $m, $iz, true ) ) {
			$iz[] = $m;
		}
	}
	if ( 1 === $cfg['stalak'] ) {
		$scene = bumbaru_ja_scene();
		$sc    = sanitize_key( (string) $get( 'scena', 'rodjenje' ) );
		if ( ! isset( $scene[ $sc ] ) ) {
			return new WP_Error( 'scena', 'Izaberite scenu.' );
		}
		$obe     = (bool) $get( 'obe', false );
		$lines[] = array( 'Scena', $obe ? implode( ' + ', wp_list_pluck( $scene, 'naziv' ) ) : $scene[ $sc ]['naziv'] );
		$raw     = array_merge( $raw, array( 'scena' => $sc, 'obe' => $obe ? 1 : 0 ) );
		$doplata = $obe ? $cfg['druga_scena'] : 0;
	}
	if ( $cfg['stalak'] ) {
		$gde = 2 === $cfg['stalak'] ? 'držaču' : 'stalku';
		$pr  = bumbaru_ja_prezime( $get( 'prezime', '' ) );
		if ( '' === $pr ) {
			return new WP_Error( 'prezime', 'Upišite prezime koje štampamo na ' . $gde . '.' );
		}
		$pi = bumbaru_ja_pismo( $pr );
		if ( '' === $pi ) {
			return new WP_Error( 'prezime', 'Prezime ima i ćirilična i latinična slova. Upišite ga jednim pismom.' );
		}
		$fo      = 'klasicni' === $get( 'font', 'pisani' ) ? 'klasicni' : 'pisani';
		$natpis  = ( 'cir' === $pi ? 'Породица ' : 'Porodica ' ) . $pr;
		$lines[] = array( 'Natpis', $natpis );
		$lines[] = array( 'Slova', bumbaru_ja_fontovi()[ $fo ] );
		$raw     = array_merge( $raw, array( 'prezime' => $pr, 'pismo' => $pi, 'font' => $fo ) );
	}
	if ( BUMBARU_JA_KOM !== count( $iz ) ) {
		return new WP_Error( 'podmetaci', 'Izaberite šest podmetača. Sada ih je ' . count( $iz ) . '.' );
	}
	$nazivi = array();
	foreach ( $iz as $m ) {
		$nazivi[] = $sve[ $m ][0];
	}
	$lines[]          = array( 'Podmetači', implode( ', ', $nazivi ) );
	$raw['podmetaci'] = $iz;
	return array( 'lines' => $lines, 'raw' => $raw, 'doplata' => $doplata );
}

/** Slajd u galeriji: slika scene sa natpisom i izabrani podmetači. */
function bumbaru_ja_slide( $product ) {
	$cfg = bumbaru_config( $product )['jaslice'];
	$u   = BUMBARU3D_URL . 'assets/jaslice/';
	$v   = '?v=' . BUMBARU3D_VERSION;
	$o   = '<div class="slide live ja-slide' . ( 1 === $cfg['stalak'] ? '' : ( $cfg['stalak'] ? ' ja-kocka' : ' ja-samo' ) ) . '" data-slide="live"><span class="badge live-badge"><i class="dotlive"></i>Pregled uživo</span><div class="ja-stage">';
	if ( 2 === $cfg['stalak'] ) {
		// slika je snimljena odozgo pod 50° bez perspektive, pa je natpis samo spljošten (JA_SY u jaslice.js)
		$o .= '<div class="ja-slika"><img src="' . esc_url( $u . 'k3.webp' . $v ) . '" alt="Držač sa šest podmetača i natpisom na poklopcu" width="1200" height="760" />'
			. '<svg viewBox="0 0 1200 760" aria-hidden="true"><g fill="#E3CDA9" text-anchor="middle"><text data-ja-t1></text><text data-ja-t2></text></g></svg></div>';
	}
	if ( 1 === $cfg['stalak'] ) {
		$o    .= '<div class="ja-slika">';
		$prva  = true;
		foreach ( bumbaru_ja_scene() as $id => $s ) {
			$o   .= '<img src="' . esc_url( $u . $s['slika'] . $v ) . '" alt="' . esc_attr( $s['alt'] ) . '" width="1200" height="760" data-ja-sc="' . esc_attr( $id ) . '"' . ( $prva ? '' : ' class="off" loading="lazy" aria-hidden="true"' ) . ' />';
			$prva = false;
		}
		$o .= '<svg viewBox="200 130 1200 760" aria-hidden="true"><defs><filter id="ja-sh" x="-10%" y="-20%" width="120%" height="150%"><feDropShadow dx="1.5" dy="2.5" stdDeviation="1.4" flood-color="#2A170C" flood-opacity=".6" /></filter></defs>'
			. '<g fill="#E3CDA9" filter="url(#ja-sh)" text-anchor="middle"><text x="397.7" y="756" data-ja-t1></text><text x="1202.3" y="756" data-ja-t2></text></g></svg></div>';
	}
	return $o . '<div class="ja-sto" data-ja-sto></div></div></div>';
}

/** Polja konfiguratora. */
function bumbaru_ja_fields( $product ) {
	$cfg = bumbaru_config( $product )['jaslice'];
	$u   = BUMBARU3D_URL . 'assets/jaslice/';
	$v   = '?v=' . BUMBARU3D_VERSION;
	$mot = array();
	foreach ( bumbaru_ja_motivi() as $id => $m ) {
		$mot[ $id ] = array( 'n' => $m[0], 'g' => $m[1], 's' => $u . $id . '.webp' . $v );
	}
	$data = array(
		'stalak'  => $cfg['stalak'],
		'doplata' => bumbaru_eff( $product, bumbaru_base_price( $product ) + $cfg['druga_scena'] ) - bumbaru_eff( $product, bumbaru_base_price( $product ) ),
		'cena'    => bumbaru_eff( $product, bumbaru_base_price( $product ) ),
		'kom'     => BUMBARU_JA_KOM,
		'motivi'  => $mot,
		'pocetni' => 1 === $cfg['stalak'] ? array( 'ovca', 'magarac', 'golub', 'badnjak', 'kolac', 'manastir' ) : array( 'golub', 'zec', 'manastir', 'badnjak', 'kolac', 'vo' ),
	);
	$o = '<div class="ja-cfg" data-jaslice="' . esc_attr( wp_json_encode( $data ) ) . '">';
	if ( 1 === $cfg['stalak'] ) {
		$o .= '<fieldset class="field"><legend class="flabel">Scena</legend><div class="ja-scene">';
		$i  = 0;
		foreach ( bumbaru_ja_scene() as $id => $s ) {
			$o .= '<label class="ja-sc"><input type="radio" name="ja_scena" value="' . esc_attr( $id ) . '"' . ( $i++ ? '' : ' checked' ) . ' /><span><img src="' . esc_url( $u . $s['slika'] . $v ) . '" alt="" width="1200" height="760" loading="lazy" /><strong>' . esc_html( $s['naziv'] ) . '</strong><small>' . esc_html( $s['opis'] ) . '</small></span></label>';
		}
		$o .= '</div>';
		if ( $cfg['druga_scena'] > 0 ) {
			$o .= '<label class="ja-obe"><input type="checkbox" name="ja_obe" value="1" /><span><strong>Dodajte i drugu scenu, ' . esc_html( bumbaru_din( $data['doplata'] ) ) . '</strong><small>Ide u isti stalak: izvadite jednu, ubacite drugu.</small></span></label>';
		}
		$o .= '</fieldset>';
	}
	if ( $cfg['stalak'] ) {
		$o .= '<div class="field"><label for="f-ja-prezime">Prezime porodice</label>'
			. '<input id="f-ja-prezime" class="input" name="ja_prezime" maxlength="' . BUMBARU_JA_MAX . '" placeholder="npr. Petrović ili Петровић" autocomplete="off" spellcheck="false" data-ja-prezime />'
			. '<p class="hint"><span data-ja-err-p>Pišemo „Porodica” i vaše prezime.</span><span data-ja-cnt>0/' . BUMBARU_JA_MAX . '</span></p></div>';
		$o .= '<fieldset class="field"><legend class="flabel">Pismo</legend><div class="chips">'
			. '<label class="chip"><input type="radio" name="ja_pismo" value="lat" checked />Latinica</label>'
			. '<label class="chip"><input type="radio" name="ja_pismo" value="cir" /><span lang="sr-Cyrl">Ћирилица</span></label></div></fieldset>';
		$o .= '<fieldset class="field"><legend class="flabel">Slova</legend><div class="chips">';
		foreach ( bumbaru_ja_fontovi() as $id => $n ) {
			$o .= '<label class="chip ja-font"><input type="radio" name="ja_font" value="' . esc_attr( $id ) . '"' . checked( 'pisani', $id, false ) . ' aria-label="' . esc_attr( $n ) . '" /><span class="ja-f-' . esc_attr( $id ) . '" data-ja-uzorak>' . esc_html( $n ) . '</span></label>';
		}
		$o .= '</div></fieldset>';
	}
	$o .= '<fieldset class="field" data-ja-pod><legend class="flabel">Podmetači, birate šest</legend>'
		. '<div class="ja-brzo"><button type="button" class="btn btn-sm" data-ja-set="zivotinje">Sve životinje</button><button type="button" class="btn btn-sm" data-ja-set="obicaji">Ceo srpski Božić</button><button type="button" class="btn btn-sm" data-ja-set="">Isprazni</button></div>';
	foreach ( bumbaru_ja_grupe() as $g => $gn ) {
		$o .= '<p class="ja-gr">' . esc_html( $gn ) . '</p><div class="ja-mot">';
		foreach ( $mot as $id => $m ) {
			if ( $g === $m['g'] ) {
				$o .= '<button type="button" data-ja-m="' . esc_attr( $id ) . '" aria-pressed="false"><img src="' . esc_url( $m['s'] ) . '" alt="" width="360" height="360" loading="lazy" /><span>' . esc_html( $m['n'] ) . '</span></button>';
			}
		}
		$o .= '</div>';
	}
	return $o . '<p class="hint" data-ja-br role="status"></p></fieldset></div>';
}
