<?php
/**
 * Trkačka staza u ramu (tip „staza”): A4 ram, bela odštampana podloga sa pravom infrastrukturom oko staze
 * (OpenStreetMap) i 3D štampana staza preko nje (bela osnova, staza u bojama sektora, kružići krivina, pločice
 * sektora, pit-lejn sa PIT IN / PIT OUT, start/cilj).
 * Kupac bira stazu (sve iz kalendara za 2027.), podlogu (opšte informacije | pobednici i rekordi | lična posveta)
 * i jezik natpisa (srpski | engleski). Boje sektora su uvek iste: crvena, plava, žuta.
 *
 * Serije (od 2.9.0): „f1” (PK-03, 24 staze, 3 sektora, sve u jednoj štampi) i „moto” (PK-05, MotoGP kalendar, 4 sektora,
 * S4 zelena; delovi se štampaju odvojeno i lepe u žleb). Oznaka staze „moto” serije počinje sa „moto-”. Koju seriju
 * proizvod prodaje piše u _bu_config (staza → serija); bez toga je „f1”, pa postojeći proizvod ostaje isti.
 *
 * Podaci: assets/staze/staze.json (spisak) i assets/staze/<id>.json (mapa, staza, krivine, sektori, pit, podaci o trkama).
 * Izvori: oblik staze bacinger/f1-circuits (MIT), infrastruktura © OpenStreetMap contributors (ODbL), pozicije krivina
 * i start/cilj iz zvaničnih podataka o stazi, rezultati f1db (CC BY 4.0) provereni sa Jolpica/Ergast. Sektori su približni
 * (trećine dužine). U nazivu i na štampi nema „F1”, „Formula 1” ni „Grand Prix” (zaštićeni znaci).
 * Pregled i podlogu crta assets/staze.js, 3MF pravi assets/staze-3mf.js (administracija, staze-admin.php).
 */

defined( 'ABSPATH' ) || exit;

/** Serije staza: šifra proizvoda (ime fajla) i naziv. */
function bumbaru_st_serije() {
	return array(
		'f1'   => array( 'sifra' => 'PK-03', 'naziv' => 'F1' ),
		'moto' => array( 'sifra' => 'PK-05', 'naziv' => 'MotoGP' ),
	);
}

/** Serija staze („moto” za staze sa 4 sektora, inače „f1”). */
function bumbaru_st_serija( $id ) {
	$l = bumbaru_st_lista();
	return isset( $l[ $id ]['serija'] ) && 'moto' === $l[ $id ]['serija'] ? 'moto' : 'f1';
}

/** Spisak staza: [ id => [ id, naziv, staza, runda, krivine, pit, serija ] ] po redu iz kalendara; sa $serija samo ta serija. */
function bumbaru_st_lista( $serija = '' ) {
	static $l = null;
	if ( null !== $l ) {
		return '' === $serija ? $l : array_filter( $l, function ( $s ) use ( $serija ) {
			return $serija === ( isset( $s['serija'] ) ? $s['serija'] : 'f1' );
		} );
	}
	$f = BUMBARU3D_DIR . 'assets/staze/staze.json';
	$d = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array();
	$l = array();
	foreach ( is_array( $d ) ? $d : array() as $s ) {
		if ( ! empty( $s['id'] ) ) {
			$l[ sanitize_key( $s['id'] ) ] = $s;
		}
	}
	return '' === $serija ? $l : bumbaru_st_lista( $serija );
}

/** Zastavica države u kojoj je staza (assets/staze/zastave, flag-icons, MIT). */
function bumbaru_st_zastava( $s ) {
	$z = isset( $s['zemlja'] ) ? preg_replace( '/[^a-z]/', '', (string) $s['zemlja'] ) : '';
	if ( '' === $z || ! file_exists( BUMBARU3D_DIR . 'assets/staze/zastave/' . $z . '.svg' ) ) {
		return '';
	}
	return '<img class="st-flag" src="' . esc_url( BUMBARU3D_URL . 'assets/staze/zastave/' . $z . '.svg?v=' . BUMBARU3D_VERSION ) . '" width="20" height="15" alt="' . esc_attr( isset( $s['drzava'] ) ? $s['drzava'] : '' ) . '" loading="lazy" decoding="async" />';
}

function bumbaru_st_podloge() {
	return array( 'info' => 'Opšte informacije', 'pobednici' => 'Pobednici i rekordi', 'posveta' => 'Lična posveta' );
}

/** Podešavanje iz _bu_config: koje staze kupac bira i koja je izabrana kad se strana otvori. */
function bumbaru_st_parse( $raw ) {
	$raw   = is_array( $raw ) ? $raw : array();
	$ser   = isset( $raw['serija'] ) && 'moto' === $raw['serija'] ? 'moto' : 'f1';
	$sve   = array_keys( bumbaru_st_lista( $ser ) );
	$prva  = 'moto' === $ser ? 'moto-jerez' : 'silverstone';
	$staze = isset( $raw['staze'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $raw['staze'] ), $sve ) ) : array();
	$staze = $staze ? $staze : $sve;
	$poc   = isset( $raw['pocetna'] ) && in_array( $raw['pocetna'], $staze, true ) ? $raw['pocetna'] : ( in_array( $prva, $staze, true ) ? $prva : ( $staze ? $staze[0] : '' ) );
	return array( 'serija' => $ser, 'staze' => $staze, 'pocetna' => $poc );
}

/** Tekst posvete: slova, brojevi, razmak i uobičajeni znaci; najviše $max znakova. */
function bumbaru_st_tekst( $v, $max ) {
	$v = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $v ) ) );
	$v = preg_replace( '/[^\p{L}\p{N}\p{M} .,:;!?\'"„“”’()\-–\/&+#]/u', '', $v );
	return mb_substr( trim( (string) $v ), 0, $max, 'UTF-8' );
}

/** Izbor kupca → stavka (redovi za korpu i porudžbinu) ili WP_Error. */
function bumbaru_st_choice( $product, $get ) {
	$c     = bumbaru_config( $product );
	$lista = bumbaru_st_lista();
	$staza = sanitize_key( (string) $get( 'staza', $c['staza']['pocetna'] ) );
	if ( ! isset( $lista[ $staza ] ) || ! in_array( $staza, $c['staza']['staze'], true ) ) {
		return new WP_Error( 'staza', 'Izaberite stazu.' );
	}
	$pod   = (string) $get( 'podloga', 'info' );
	$pod   = isset( bumbaru_st_podloge()[ $pod ] ) ? $pod : 'info';
	$jezik = 'en' === $get( 'jezik', 'sr' ) ? 'en' : 'sr';
	$ime   = 'posveta' === $pod ? bumbaru_st_tekst( $get( 'ime', '' ), 28 ) : '';
	$tekst = 'posveta' === $pod ? bumbaru_st_tekst( $get( 'tekst', '' ), 40 ) : '';
	$datum = 'posveta' === $pod ? bumbaru_st_tekst( $get( 'datum', '' ), 20 ) : '';
	if ( 'posveta' === $pod && '' === $ime ) {
		return new WP_Error( 'ime', 'Upišite ime za posvetu.' );
	}
	$lines = array(
		array( 'Staza', $lista[ $staza ]['naziv'] ),
		array( 'Podloga', bumbaru_st_podloge()[ $pod ] ),
		array( 'Jezik na podlozi', 'en' === $jezik ? 'engleski' : 'srpski' ),
	);
	if ( 'posveta' === $pod ) {
		$lines[] = array( 'Posveta', implode( ' · ', array_filter( array( $ime, $tekst, $datum ) ) ) );
	}
	return array(
		'lines' => $lines,
		'raw'   => array( 'type' => 'staza', 'staza' => $staza, 'podloga' => $pod, 'jezik' => $jezik, 'ime' => $ime, 'tekst' => $tekst, 'datum' => $datum ),
	);
}

/** Slajd u galeriji: podloga sa stazom u ramu (crta staze.js). */
function bumbaru_st_slide( $product ) {
	return '<div class="slide live cs-slide" data-slide="live"><span class="badge live-badge"><i class="dotlive"></i>Pregled uživo</span>'
		. '<div class="cs-stage st-stage" data-st-stage role="img" aria-label="Pregled podloge sa stazom u ramu"></div>'
		. '<p class="mix-hint cs-hint">Pregled je računarski prikaz. Gotov ram sa 3D stazom može izgledati malo drugačije (nijanse filamenta, senke, odsjaj stakla).</p></div>';
}

/** Polja konfiguratora. */
function bumbaru_st_fields( $product ) {
	$c     = bumbaru_config( $product );
	$cfg   = $c['staza'];
	$lista = bumbaru_st_lista();
	$data  = array(
		'url'   => BUMBARU3D_URL . 'assets/staze/',
		'v'     => BUMBARU3D_VERSION,
		'lista' => array_values( array_map( function ( $id ) use ( $lista ) {
			return array( 'id' => $id, 'naziv' => $lista[ $id ]['naziv'] );
		}, $cfg['staze'] ) ),
	);
	$o  = '<div class="cs-cfg st-cfg" data-staze="' . esc_attr( wp_json_encode( $data ) ) . '">';
	$o .= '<fieldset class="field"><legend class="flabel">Staza</legend><div class="chips st-staze">';
	foreach ( $cfg['staze'] as $id ) {
		$o .= '<label class="chip st-chip"' . ( empty( $lista[ $id ]['drzava'] ) ? '' : ' title="' . esc_attr( $lista[ $id ]['drzava'] ) . '"' ) . '><input type="radio" name="st_staza" value="' . esc_attr( $id ) . '"' . checked( $id, $cfg['pocetna'], false ) . ' data-label="' . esc_attr( $lista[ $id ]['naziv'] ) . '" />' . bumbaru_st_zastava( $lista[ $id ] ) . esc_html( $lista[ $id ]['naziv'] ) . '</label>';
	}
	$o .= '</div><p class="hint">' . ( 'moto' === $cfg['serija']
		? 'Staze iz MotoGP kalendara za 2027. Boje sektora su uvek iste: crvena, plava, žuta i zelena.'
		: 'Sve staze iz kalendara za 2027. Boje sektora su uvek iste: crvena, plava i žuta.' ) . '</p></fieldset>';
	$o .= '<fieldset class="field"><legend class="flabel">Podloga</legend><div class="chips">';
	foreach ( bumbaru_st_podloge() as $k => $n ) {
		$o .= '<label class="chip"><input type="radio" name="st_podloga" value="' . esc_attr( $k ) . '"' . checked( $k, 'info', false ) . ' data-label="' . esc_attr( $n ) . '" />' . esc_html( $n ) . '</label>';
	}
	$o .= '</div><p class="hint" data-st-podloga-hint></p></fieldset>';
	$o .= '<div class="field" data-st-posveta hidden>'
		. '<label for="f-st-ime">Ime</label><input id="f-st-ime" class="input" name="st_ime" maxlength="28" placeholder="npr. Marko" autocomplete="off" data-st-ime />'
		. '<p class="hint" data-st-err-ime>Do 28 znakova, latinica ili ćirilica.</p>'
		. '<label for="f-st-tekst" style="margin-top:10px">Tekst (nije obavezno)</label><input id="f-st-tekst" class="input" name="st_tekst" maxlength="40" placeholder="npr. Moja prva trka uživo" autocomplete="off" data-st-tekst />'
		. '<label for="f-st-datum" style="margin-top:10px">Datum (nije obavezno)</label><input id="f-st-datum" class="input" name="st_datum" maxlength="20" placeholder="npr. 5. 7. 2026." autocomplete="off" data-st-datum /></div>';
	$o .= '<fieldset class="field"><legend class="flabel">Jezik natpisa</legend><div class="chips">'
		. '<label class="chip"><input type="radio" name="st_jezik" value="sr" checked data-label="srpski" />Srpski</label>'
		. '<label class="chip"><input type="radio" name="st_jezik" value="en" data-label="engleski" />English</label>'
		. '</div></fieldset>';
	$o .= '<p class="hint mot-err" data-st-err role="alert"></p></div>';
	return $o;
}
