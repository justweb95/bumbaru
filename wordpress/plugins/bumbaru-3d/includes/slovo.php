<?php
/**
 * Slovo za bebu (tip „slovo”): veliko 3D slovo (prvo slovo imena) sa imenom, pločicama i ukrasima.
 *  - kupac upiše ime, bira izgled slova i imena, pol, pločice (datum, vreme, kilaža, dužina, stopice, pol),
 *    ukrase (+ doplata po ukrasu) i boje, pa elemente prevlači po slovu (assets/slovo.js);
 *  - raspored ide u porudžbinu (_bu_raw, tip „slovo”), a 3MF se pravi u administraciji (slovo-admin.php);
 *  - podaci: assets/slovo/ (slova po fontu, elementi.json, fontovi za ime i natpise).
 * Mere: slovo 24 cm (najveća mera), debljina 27 mm, elementi u udubljenjima od 2 mm, ukupno oko 30 mm.
 */

defined( 'ABSPATH' ) || exit;

function bumbaru_sl_fontovi_slova() {
	return array( 'yeseva' => 'Elegantno', 'gabriela' => 'Razigrano', 'lora' => 'Klasično' );
}
function bumbaru_sl_fontovi_imena() {
	return array( 'pacifico' => 'Pacifico', 'lobster' => 'Lobster', 'marck' => 'Marck Script', 'vibes' => 'Great Vibes' );
}
function bumbaru_sl_ploce() {
	return array( 'datum' => 'Datum rođenja', 'sat' => 'Vreme rođenja', 'vaga' => 'Kilaža', 'lenjir' => 'Dužina', 'stopice' => 'Stopice', 'pol' => 'Znak dečak/devojčica' );
}
function bumbaru_sl_ukrasi() {
	return array( 'patkica' => 'Patkica', 'bumbar' => 'Bumbar', 'zeka' => 'Zeka', 'meda' => 'Meda', 'oblacic' => 'Oblačić', 'zvezdica' => 'Zvezdica' );
}
/** Slojevi boja ukrasa (podrazumevane boje), isti kao u assets/slovo/elementi.json. */
function bumbaru_sl_ukras_boje() {
	return array(
		'patkica'  => array( 'zuta', 'narandzasta', 'crna' ),
		'bumbar'   => array( 'crna', 'zuta', 'bela' ),
		'zeka'     => array( 'bela', 'roze', 'crna' ),
		'meda'     => array( 'braon', 'bela', 'crna' ),
		'oblacic'  => array( 'bela' ),
		'zvezdica' => array( 'zuta' ),
	);
}
function bumbaru_sl_slova( $pismo ) {
	$s = 'cir' === $pismo ? 'АБВГДЂЕЖЗИЈКЛЉМНЊОПРСТЋУФХЦЧЏШ' : 'ABCČĆDĐEFGHIJKLMNOPRSŠTUVZŽQWXY';
	return preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY );
}

/** Podešavanje iz _bu_config: doplata po ukrasu, najviše ukrasa, pločice koje su uključene na početku. */
function bumbaru_sl_parse( $raw ) {
	$raw   = is_array( $raw ) ? $raw : array();
	$ploce = isset( $raw['ploce'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $raw['ploce'] ), array_keys( bumbaru_sl_ploce() ) ) ) : array( 'datum', 'sat', 'vaga', 'lenjir' );
	return array(
		'ukras_cena' => isset( $raw['ukras_cena'] ) ? max( 0, (int) $raw['ukras_cena'] ) : 200,
		'max_ukrasa' => isset( $raw['max_ukrasa'] ) ? max( 0, min( 8, (int) $raw['max_ukrasa'] ) ) : 4,
		'ploce'      => $ploce,
	);
}

/** Slajd u galeriji: slovo sa elementima koji se prevlače, i alatke ispod. */
function bumbaru_sl_slide( $product ) {
	return '<div class="slide live sl-slide" data-slide="live"><span class="badge live-badge"><i class="dotlive"></i>Pregled uživo</span>'
		. '<svg class="sl-stage" data-sl-stage viewBox="-62 -12 364 274" role="img" aria-label="Slovo sa imenom, pločicama i ukrasima; elementi se prevlače prstom ili mišem"></svg>'
		. '<div class="sl-tools">'
		. '<span class="sl-seg"><button type="button" data-sl-view="front" aria-pressed="true">Napred</button><button type="button" data-sl-view="back" aria-pressed="false">Pozadi</button></span>'
		. '<button type="button" data-sl-rot="-15" aria-label="Okreni izabrani element ulevo" disabled>↺</button>'
		. '<button type="button" data-sl-rot="15" aria-label="Okreni izabrani element udesno" disabled>↻</button>'
		. '<button type="button" data-sl-del disabled>Ukloni</button>'
		. '<button type="button" data-sl-raspored>Raspored 1/3</button>'
		. '</div>'
		. '<p class="sl-status" data-sl-status aria-live="polite"></p><p class="sl-sel" data-sl-sel></p></div>';
}

/** Polja konfiguratora. */
function bumbaru_sl_fields( $product ) {
	$c    = bumbaru_config( $product );
	$cfg  = $c['slovo'];
	$in   = array_map( function ( $b ) {
		return array( 'id' => $b['id'], 'label' => $b['label'], 'face' => $b['face'], 'edge' => isset( $b['edge'] ) ? $b['edge'] : $b['face'] );
	}, bumbaru_colors_in_stock() );
	$sve  = array_map( function ( $b ) {
		return array( 'id' => $b['id'], 'label' => $b['label'], 'face' => $b['face'], 'edge' => isset( $b['edge'] ) ? $b['edge'] : $b['face'] );
	}, bumbaru_colors() );
	$data = array(
		'url'        => BUMBARU3D_URL . 'assets/slovo/',
		'v'          => BUMBARU3D_VERSION,
		'ukrasCena'  => $cfg['ukras_cena'],
		'maxUkrasa'  => $cfg['max_ukrasa'],
		'boje'       => array_values( $in ),
		'sveBoje'    => array_values( $sve ),
	);
	$o  = '<div class="cs-cfg sl-cfg" data-slovo="' . esc_attr( wp_json_encode( $data ) ) . '">';
	$o .= '<div class="field"><label for="f-sl-ime">Ime bebe</label><input id="f-sl-ime" class="input" name="sl_ime" maxlength="14" placeholder="npr. Mila" autocomplete="off" data-sl-ime />'
		. '<p class="hint" data-sl-err-ime>Latinica ili ćirilica, do 14 slova. Veliko slovo je prvo slovo imena.</p></div>';
	$o .= '<fieldset class="field"><legend class="flabel">Izgled slova</legend><div class="chips sl-lf">';
	$i  = 0;
	foreach ( bumbaru_sl_fontovi_slova() as $k => $n ) {
		$o .= '<label class="chip sl-chip"><input type="radio" name="sl_lf" value="' . esc_attr( $k ) . '"' . checked( 0, $i++, false ) . ' data-label="' . esc_attr( $n ) . '" /><span class="sl-ik" data-sl-lf-ikona="' . esc_attr( $k ) . '" aria-hidden="true"></span>' . esc_html( $n ) . '</label>';
	}
	$o .= '</div><label class="sl-slovo">Veliko slovo <select data-sl-slovo aria-label="Veliko slovo"></select></label></fieldset>';
	$o .= '<fieldset class="field"><legend class="flabel">Slova imena</legend><div class="chips sl-nf">';
	$i  = 0;
	foreach ( bumbaru_sl_fontovi_imena() as $k => $n ) {
		$o .= '<label class="chip sl-chip sl-chip-ime"><input type="radio" name="sl_nf" value="' . esc_attr( $k ) . '"' . checked( 0, $i++, false ) . ' data-label="' . esc_attr( $n ) . '" /><span class="sl-ik sl-ik-ime" data-sl-nf-ikona="' . esc_attr( $k ) . '"><span>' . esc_html( $n ) . '</span></span></label>';
	}
	$o .= '</div><div class="sl-vel"><span>Veličina imena <b data-sl-ime-cm></b></span><button type="button" data-sl-ime-vel="-1" aria-label="Manje ime">−</button><button type="button" data-sl-ime-vel="1" aria-label="Veće ime">+</button></div></fieldset>';
	$o .= '<fieldset class="field"><legend class="flabel">Beba</legend><div class="chips">'
		. '<label class="chip"><input type="radio" name="sl_pol" value="z" checked data-label="Devojčica" />Devojčica</label>'
		. '<label class="chip"><input type="radio" name="sl_pol" value="m" data-label="Dečak" />Dečak</label>'
		. '</div><p class="hint">Određuje boje na početku i znak na pločici „dečak/devojčica”.</p></fieldset>';
	$o .= '<fieldset class="field"><legend class="flabel">Pločice na slovu (uključene u cenu)</legend><div class="chips sl-ploce">';
	foreach ( bumbaru_sl_ploce() as $k => $n ) {
		$o .= '<label class="chip"><input type="checkbox" name="sl_ploce" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $cfg['ploce'], true ), true, false ) . ' />' . esc_html( $n ) . '</label>';
	}
	$o .= '</div></fieldset>';
	$o .= '<div class="field sl-podaci" data-sl-podaci>'
		. '<label data-sl-pod-polje="datum">Datum rođenja<input type="date" class="input" data-sl-pod="datum" min="2000-01-01" max="2099-12-31" /></label>'
		. '<label data-sl-pod-polje="vreme">Vreme rođenja<input type="time" class="input" data-sl-pod="vreme" /></label>'
		. '<label data-sl-pod-polje="kg">Kilaža (kg)<input type="text" inputmode="decimal" class="input" data-sl-pod="kg" maxlength="5" placeholder="npr. 3,25" /></label>'
		. '<label data-sl-pod-polje="cm">Dužina (cm)<input type="text" inputmode="decimal" class="input" data-sl-pod="cm" maxlength="4" placeholder="npr. 52" /></label>'
		. '</div>';
	$o .= '<fieldset class="field"><legend class="flabel">Ukrasi</legend><div class="sl-ukrasi" data-sl-ukrasi></div><p class="hint" data-sl-ukrasi-info></p>'
		. '<div class="sl-uk-boje" data-sl-uk-boje hidden></div>'
		. '<input type="checkbox" class="sl-doplata" data-sl-doplata data-add="0" checked hidden tabindex="-1" aria-hidden="true" /></fieldset>';
	$o .= bumbaru_color_picker( 'sl_b_slovo', 'Boja slova', 'roze' );
	$o .= bumbaru_color_picker( 'sl_b_ime', 'Boja imena', 'bela' );
	$o .= bumbaru_color_picker( 'sl_b_ploce', 'Boja pločica (natpis je beo)', 'roze', array( 'attrs' => array( 'data-sl-ploce-boja' => '' ) ) );
	$o .= '<p class="hint mot-err" data-sl-err role="alert"></p></div>';
	return $o;
}

/** Ime: slova (latinica, ćirilica), razmak, crtica i apostrof; najviše 14 znakova. */
function bumbaru_sl_ime( $v ) {
	$v = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $v ) ) );
	$v = preg_replace( "/[^\p{L}\p{M} '\-]/u", '', $v );
	return mb_substr( trim( (string) $v ), 0, 14, 'UTF-8' );
}

/** Izbor kupca → stavka (redovi, izbor za 3MF, doplata za ukrase) ili WP_Error. */
function bumbaru_sl_choice( $product, $get ) {
	$c   = bumbaru_config( $product );
	$cfg = $c['slovo'];
	$ime = bumbaru_sl_ime( $get( 'ime', '' ) );
	if ( '' === $ime ) {
		return new WP_Error( 'ime', 'Upišite ime bebe.' );
	}
	$pismo = 'cir' === $get( 'pismo', '' ) ? 'cir' : 'lat';
	$slovo = (string) $get( 'slovo', '' );
	if ( ! in_array( $slovo, bumbaru_sl_slova( $pismo ), true ) ) {
		return new WP_Error( 'slovo', 'Izaberite veliko slovo.' );
	}
	$lf  = sanitize_key( (string) $get( 'fontSlova', '' ) );
	$lf  = isset( bumbaru_sl_fontovi_slova()[ $lf ] ) ? $lf : 'yeseva';
	$nf  = sanitize_key( (string) $get( 'fontImena', '' ) );
	$nf  = isset( bumbaru_sl_fontovi_imena()[ $nf ] ) ? $nf : 'pacifico';
	$pol = 'm' === $get( 'pol', 'z' ) ? 'm' : 'z';

	$p   = (array) $get( 'podaci', array() );
	$pod = array(
		'datum' => isset( $p['datum'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $p['datum'] ) ? (string) $p['datum'] : '',
		'vreme' => isset( $p['vreme'] ) && preg_match( '/^\d{1,2}:\d{2}$/', (string) $p['vreme'] ) ? (string) $p['vreme'] : '',
		'kg'    => isset( $p['kg'] ) && preg_match( '/^\d{1,2}([.,]\d{1,3})?$/', (string) $p['kg'] ) ? str_replace( '.', ',', (string) $p['kg'] ) : '',
		'cm'    => isset( $p['cm'] ) && preg_match( '/^\d{2}([.,]\d)?$/', (string) $p['cm'] ) ? str_replace( '.', ',', (string) $p['cm'] ) : '',
	);

	$ploceSve = array( 'datum', 'sat', 'vaga', 'lenjir', 'stopice', 'pol-z', 'pol-m' );
	$ukrasi   = bumbaru_sl_ukrasi();
	$ukBoje   = bumbaru_sl_ukras_boje();
	$el       = array();
	$imaIme   = false;
	$bilo     = array();
	$nUk      = 0;
	foreach ( array_slice( (array) $get( 'elementi', array() ), 0, 16 ) as $e ) {
		if ( ! is_array( $e ) || empty( $e['vrsta'] ) ) {
			continue;
		}
		$v = (string) $e['vrsta'];
		$k = sanitize_key( isset( $e['kljuc'] ) ? (string) $e['kljuc'] : '' );
		$o = array(
			'vrsta' => $v,
			'kljuc' => $k,
			'x'     => round( max( -80, min( 320, (float) ( isset( $e['x'] ) ? $e['x'] : 0 ) ) ), 2 ),
			'y'     => round( max( -20, min( 270, (float) ( isset( $e['y'] ) ? $e['y'] : 0 ) ) ), 2 ),
			'r'     => round( fmod( (float) ( isset( $e['r'] ) ? $e['r'] : 0 ), 360 ), 1 ),
			's'     => round( max( 0.3, min( 1.5, (float) ( isset( $e['s'] ) ? $e['s'] : 1 ) ) ), 3 ),
		);
		if ( 'ime' === $v ) {
			if ( $imaIme ) {
				continue;
			}
			$imaIme     = true;
			$o['kljuc'] = 'ime';
		} elseif ( 'ploca' === $v ) {
			if ( ! in_array( $k, $ploceSve, true ) || isset( $bilo[ $k ] ) ) {
				continue;
			}
			if ( 0 === strpos( $k, 'pol' ) ) {
				$o['kljuc'] = 'pol-' . $pol;
			}
			$bilo[ $o['kljuc'] ] = 1;
			$o['s']              = 1;
		} elseif ( 'ukras' === $v ) {
			if ( ! isset( $ukrasi[ $k ] ) || $nUk >= $cfg['max_ukrasa'] ) {
				continue;
			}
			$nUk++;
			$o['s']    = 1;
			$o['boje'] = array();
			$tr        = isset( $e['boje'] ) && is_array( $e['boje'] ) ? $e['boje'] : array();
			foreach ( $ukBoje[ $k ] as $sloj ) {
				$o['boje'][ $sloj ] = bumbaru_valid_color( isset( $tr[ $sloj ] ) ? $tr[ $sloj ] : $sloj, $sloj );
			}
		} else {
			continue;
		}
		$el[] = $o;
	}
	if ( ! $imaIme ) {
		return new WP_Error( 'raspored', 'Raspored nije poslat. Osvežite stranu i pokušajte ponovo.' );
	}
	$treba = array( 'datum' => array( 'datum', 'Upišite datum rođenja.' ), 'sat' => array( 'vreme', 'Upišite vreme rođenja.' ), 'vaga' => array( 'kg', 'Upišite kilažu.' ), 'lenjir' => array( 'cm', 'Upišite dužinu.' ) );
	foreach ( $treba as $pk => $t ) {
		if ( isset( $bilo[ $pk ] ) && '' === $pod[ $t[0] ] ) {
			return new WP_Error( 'podaci', $t[1] );
		}
	}

	$b    = (array) $get( 'boje', array() );
	$boje = array(
		'slovo'  => bumbaru_valid_color( isset( $b['slovo'] ) ? $b['slovo'] : '', 'm' === $pol ? 'plava' : 'roze' ),
		'ime'    => bumbaru_valid_color( isset( $b['ime'] ) ? $b['ime'] : '', 'bela' ),
		'ploce'  => bumbaru_valid_color( isset( $b['ploce'] ) && 'bela' !== $b['ploce'] ? $b['ploce'] : '', 'm' === $pol ? 'plava' : 'roze' ),
		'natpis' => bumbaru_pick_color( 'bela' ), // natpis i ukrasi na pločicama su uvek beli (odluka vlasnika)
	);

	$pn = array();
	foreach ( $el as $e ) {
		if ( 'ploca' !== $e['vrsta'] ) {
			continue;
		}
		if ( 'datum' === $e['kljuc'] ) {
			$d    = explode( '-', $pod['datum'] );
			$pn[] = 'datum ' . (int) $d[2] . '. ' . (int) $d[1] . '. ' . $d[0] . '.';
		} elseif ( 'sat' === $e['kljuc'] ) {
			$pn[] = 'vreme ' . $pod['vreme'];
		} elseif ( 'vaga' === $e['kljuc'] ) {
			$pn[] = $pod['kg'] . ' kg';
		} elseif ( 'lenjir' === $e['kljuc'] ) {
			$pn[] = $pod['cm'] . ' cm';
		} elseif ( 'stopice' === $e['kljuc'] ) {
			$pn[] = 'stopice';
		} else {
			$pn[] = 'pol-m' === $e['kljuc'] ? 'znak dečak' : 'znak devojčica';
		}
	}
	$un = array();
	foreach ( $el as $e ) {
		if ( 'ukras' === $e['vrsta'] ) {
			$un[] = $ukrasi[ $e['kljuc'] ];
		}
	}
	$lines = array(
		array( 'Ime', $ime ),
		array( 'Slovo', $slovo . ' (' . bumbaru_sl_fontovi_slova()[ $lf ] . ')' ),
		array( 'Slova imena', bumbaru_sl_fontovi_imena()[ $nf ] ),
	);
	if ( $pn ) {
		$lines[] = array( 'Pločice', implode( ', ', $pn ) );
	}
	if ( $un ) {
		$lines[] = array( 'Ukrasi', implode( ', ', $un ) );
	}
	$lines[] = array( 'Boje', 'slovo ' . bumbaru_color_label( $boje['slovo'] ) . ', ime ' . bumbaru_color_label( $boje['ime'] ) . ( $pn ? ', pločice ' . bumbaru_color_label( $boje['ploce'] ) . ' (natpis beo)' : '' ) );

	return array(
		'lines'   => $lines,
		'doplata' => $nUk * $cfg['ukras_cena'],
		'raw'     => array(
			'type'      => 'slovo',
			'ime'       => $ime,
			'slovo'     => $slovo,
			'pismo'     => $pismo,
			'fontSlova' => $lf,
			'fontImena' => $nf,
			'pol'       => $pol,
			'podaci'    => $pod,
			'boje'      => $boje,
			'elementi'  => $el,
		),
	);
}
