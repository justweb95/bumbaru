<?php
/**
 * Filament i boje (3.0, spojeno 3.0.1): boje sajta, kalemi, cene filamenta, potrošnja i automatsko oduzimanje
 * kad se skine 3MF iz porudžbine. Kupac na sajtu bira boje koje su na stanju (data.php: bumbaru_colors_po_stanju).
 *
 * Kalem: boja (oznaka kao kod Boja: bela, crna, bez…), materijal, težina i koliko je ostalo, u gramima.
 * Potrošnja se računa iz modela koji se skida: zapremina i površina svakog dela po boji, pa
 * grami = (ljuska + ispuna) × gustina, + otpad (isti kao u Troškovima i zaradi, početno 10 %). Ljuska = površina × debljina zida,
 * najviše cela zapremina. To je procena, kao „Model filament” u sliceru; podešavanja se menjaju na strani.
 * Jedna stavka porudžbine se oduzima jednom (oznaka _bu_fil), ponovno skidanje ne oduzima opet.
 * Oduzima se prvo od načetog kalema te boje (najmanje ostalo), pa od sledećeg.
 */

defined( 'ABSPATH' ) || exit;

/* ——— Podaci ——— */

function bumbaru_fil_default_set() {
	return array(
		'gustina' => 1.24, // g/cm³ (PLA)
		'zid'     => 0.8,  // mm: zidovi i gornji/donji slojevi
		'ispuna'  => 15,   // %
		'prag'      => 200, // g: ispod ovoga boja je „pri kraju”
		'min_kupci' => 50,  // g: kupci biraju boju dok je ima bar toliko (data.php)
		'bez'       => '',  // boja za modele bez boje (modlice…); prazno = samo zapis, bez oduzimanja
	);
}

/** Podešavanja potrošnje; otpad je isti kao u Troškovima i zaradi (jedan broj za cenu i za stanje). */
function bumbaru_fil_set() {
	$s          = get_option( 'bumbaru_fil_set' );
	$s          = wp_parse_args( is_array( $s ) ? $s : array(), bumbaru_fil_default_set() );
	$s['otpad'] = (float) bumbaru_costs()['waste_pct'];
	return $s;
}

/** Oznaka boje iz naziva: „Tamno zelena” → tamno-zelena, „Bež” → bez (isto kao oznake u Bojama). */
function bumbaru_fil_kljuc( $naziv ) {
	return sanitize_title( remove_accents( (string) $naziv ) );
}

/** Kalemi: [ id, boja, naziv, hex, materijal, tezina, ostalo, kupljen, cena, napomena ]. */
function bumbaru_kalemi() {
	$k = get_option( 'bumbaru_kalemi' );
	return is_array( $k ) ? array_values( $k ) : array();
}

function bumbaru_kalemi_sacuvaj( $k ) {
	$pre = bumbaru_fil_dostupne();
	update_option( 'bumbaru_kalemi', array_values( $k ), false );
	if ( bumbaru_fil_dostupne() !== $pre ) {
		do_action( 'litespeed_purge_all' ); // boje koje kupac bira su se promenile: strane sa izborom boja iz keša
	}
}

/** Oznake boja koje kupac sada bira. */
function bumbaru_fil_dostupne() {
	return array_values( wp_list_pluck( array_filter( bumbaru_colors(), function ( $c ) {
		return ! empty( $c['dostupna'] );
	} ), 'id' ) );
}

function bumbaru_fil_dnevnik() {
	$d = get_option( 'bumbaru_fil_dnevnik' );
	return is_array( $d ) ? $d : array();
}

function bumbaru_fil_dnevnik_sacuvaj( $d ) {
	update_option( 'bumbaru_fil_dnevnik', array_slice( array_values( $d ), 0, 400 ), false );
}

/** Boje: sve boje sa sajta (od 3.0.1 i sve boje kalemova), sa „na stanju” po kalemima. */
function bumbaru_fil_boje() {
	$o = array();
	foreach ( bumbaru_colors() as $c ) {
		$o[ $c['id'] ] = array( 'naziv' => $c['label'], 'hex' => $c['face'], 'sajt' => true, 'dostupna' => ! empty( $c['dostupna'] ) );
	}
	foreach ( bumbaru_kalemi() as $k ) {
		if ( ! isset( $o[ $k['boja'] ] ) ) {
			$o[ $k['boja'] ] = array( 'naziv' => $k['naziv'], 'hex' => $k['hex'], 'sajt' => false, 'dostupna' => false );
		}
	}
	return $o;
}

function bumbaru_fil_boja( $kljuc ) {
	$b = bumbaru_fil_boje();
	return isset( $b[ $kljuc ] ) ? $b[ $kljuc ] : array( 'naziv' => $kljuc ? ucfirst( str_replace( '-', ' ', $kljuc ) ) : 'Bez boje', 'hex' => '#cccccc', 'sajt' => false, 'dostupna' => false );
}

/** Stanje po boji: [ kljuc => [ naziv, hex, ostalo, kupljeno, kalema, otvorenih ] ], po redu kako su kalemi upisani. */
function bumbaru_fil_stanje() {
	$s = array();
	foreach ( bumbaru_kalemi() as $k ) {
		$b = $k['boja'];
		if ( ! isset( $s[ $b ] ) ) {
			$bo       = bumbaru_fil_boja( $b );
			$s[ $b ] = array( 'naziv' => $bo['naziv'], 'hex' => $bo['hex'], 'ostalo' => 0, 'kupljeno' => 0, 'kalema' => 0, 'otvorenih' => 0, 'materijal' => $k['materijal'] );
		}
		$s[ $b ]['ostalo']   += max( 0, (float) $k['ostalo'] );
		$s[ $b ]['kupljeno'] += (float) $k['tezina'];
		$s[ $b ]['kalema']++;
		if ( $k['ostalo'] > 0 ) {
			$s[ $b ]['otvorenih']++;
		}
	}
	return $s;
}

/** Gramovi iz zapremine i površine (mm³, mm²), bez otpada. */
function bumbaru_fil_grami( $mm3, $mm2 ) {
	$s   = bumbaru_fil_set();
	$v   = max( 0, (float) $mm3 );
	$lj  = min( $v, max( 0, (float) $mm2 ) * (float) $s['zid'] );
	$cm3 = ( $lj + ( $v - $lj ) * (float) $s['ispuna'] / 100 ) / 1000;
	return $cm3 * (float) $s['gustina'];
}

/* ——— Merenje 3MF fajla (gotovi fajlovi: CS2 mape, modlice) ——— */

/**
 * Zapremina i površina po boji iz 3MF fajla: [ kljuc => [ naziv, mm3, mm2 ] ].
 * Boja dela: basematerials (Bumbaru generator) ili naziv dela iz slicera („Slovo A (crvena)” → crvena).
 * Delovi bez boje idu pod ključ ''.
 */
function bumbaru_fil_3mf( $path, $skala = 1.0 ) {
	static $kes = array();
	if ( ! class_exists( 'ZipArchive' ) || ! is_readable( $path ) ) {
		return array();
	}
	$kk = $path . '|' . (float) $skala . '|' . filemtime( $path );
	if ( ! isset( $kes[ $kk ] ) ) {
		$kes[ $kk ] = bumbaru_fil_3mf_meri( $path, $skala );
	}
	return $kes[ $kk ];
}

function bumbaru_fil_3mf_meri( $path, $skala ) {
	$z = new ZipArchive();
	if ( true !== $z->open( $path ) ) {
		return array();
	}
	$objekti = array(); // "fajl#id" => [ mesh?: [v,a], komp: [[ref, det]], pid, pindex ]
	$mats    = array(); // "fajl#id" => [ nazivi ]
	$nazivi  = array(); // id dela iz model_settings => naziv
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$ime = $z->getNameIndex( $i );
		if ( preg_match( '#\.model$#i', $ime ) ) {
			$x  = (string) $z->getFromIndex( $i );
			$fn = '/' . ltrim( $ime, '/' );
			if ( preg_match_all( '#<basematerials\s+id="(\d+)"[^>]*>(.*?)</basematerials>#s', $x, $bm, PREG_SET_ORDER ) ) {
				foreach ( $bm as $b ) {
					preg_match_all( '#<base\s[^>]*name="([^"]*)"#', $b[2], $nn );
					$mats[ $fn . '#' . $b[1] ] = array_map( 'html_entity_decode', $nn[1] );
				}
			}
			// bez regex-a za ceo objekat: veliki fajlovi (više MB) prelaze granicu PCRE-a
			$ob  = array();
			$pos = 0;
			while ( false !== ( $p0 = strpos( $x, '<object', $pos ) ) ) {
				$p1 = strpos( $x, '>', $p0 );
				$p2 = strpos( $x, '</object>', $p1 );
				if ( false === $p1 || false === $p2 ) {
					break;
				}
				$ob[] = array( '', substr( $x, $p0 + 7, $p1 - $p0 - 7 ), substr( $x, $p1 + 1, $p2 - $p1 - 1 ) );
				$pos  = $p2 + 9;
			}
			foreach ( $ob as $o ) {
				if ( ! preg_match( '#\bid="(\d+)"#', $o[1], $id ) ) {
					continue;
				}
				$e = array( 'komp' => array(), 'pid' => '', 'pindex' => 0, 'mesh' => null );
				if ( preg_match( '#\bpid="(\d+)"#', $o[1], $m ) ) {
					$e['pid'] = $fn . '#' . $m[1];
					$e['pindex'] = preg_match( '#\bpindex="(\d+)"#', $o[1], $m2 ) ? (int) $m2[1] : 0;
				}
				if ( false !== strpos( $o[2], '<mesh' ) ) {
					$e['mesh'] = bumbaru_fil_mreza( $o[2] );
				}
				if ( preg_match_all( '#<component\s([^>]*)/?>#', $o[2], $cs ) ) {
					foreach ( $cs[1] as $c ) {
						$ref = preg_match( '#path="([^"]+)"#', $c, $pm ) ? $pm[1] : $fn;
						$cid = preg_match( '#objectid="(\d+)"#', $c, $cm ) ? $cm[1] : '';
						$e['komp'][] = array( $ref . '#' . $cid, bumbaru_fil_det( $c ) );
					}
				}
				$objekti[ $fn . '#' . $id[1] ] = $e;
			}
		} elseif ( preg_match( '#model_settings\.config$#i', $ime ) ) {
			$x = (string) $z->getFromIndex( $i );
			if ( preg_match_all( '#<part\s+id="(\d+)"[^>]*>(.*?)</part>#s', $x, $pp, PREG_SET_ORDER ) ) {
				foreach ( $pp as $p ) {
					if ( preg_match( '#key="name"\s+value="([^"]*)"#', $p[2], $nm ) ) {
						$nazivi[ $p[1] ] = html_entity_decode( $nm[1] );
					}
				}
			}
		}
	}
	$build = '';
	$glavni = $z->getFromName( '3D/3dmodel.model' );
	$z->close();
	$out  = array();
	$dodaj = function ( $kljuc, $naziv, $v, $a ) use ( &$out ) {
		if ( ! isset( $out[ $kljuc ] ) ) {
			$out[ $kljuc ] = array( 'naziv' => $naziv, 'mm3' => 0, 'mm2' => 0 );
		}
		$out[ $kljuc ]['mm3'] += $v;
		$out[ $kljuc ]['mm2'] += $a;
	};
	$boja_dela = function ( $ref, $e ) use ( $mats, $nazivi ) {
		if ( $e['pid'] && isset( $mats[ $e['pid'] ][ $e['pindex'] ] ) ) {
			return $mats[ $e['pid'] ][ $e['pindex'] ];
		}
		$id = substr( $ref, strrpos( $ref, '#' ) + 1 );
		if ( isset( $nazivi[ $id ] ) && preg_match( '#\(([^()]+)\)\s*$#', $nazivi[ $id ], $m ) ) {
			return trim( $m[1] );
		}
		return '';
	};
	$obidji = function ( $ref, $det, $dubina ) use ( &$obidji, $objekti, $dodaj, $boja_dela ) {
		if ( $dubina > 6 || ! isset( $objekti[ $ref ] ) ) {
			return;
		}
		$e = $objekti[ $ref ];
		if ( $e['mesh'] ) {
			$n = $boja_dela( $ref, $e );
			// „Crvena (sektor 1)” → crvena
			$k = bumbaru_fil_kljuc( preg_replace( '#\s*\(.*$#', '', $n ) );
			$dodaj( $k, $n ? preg_replace( '#\s*\(.*$#', '', $n ) : '', $e['mesh'][0] * abs( $det ), $e['mesh'][1] * pow( abs( $det ), 2 / 3 ) );
		}
		foreach ( $e['komp'] as $c ) {
			$obidji( $c[0], $det * $c[1], $dubina + 1 );
		}
	};
	if ( $glavni && preg_match( '#<build[^>]*>(.*?)</build>#s', $glavni, $b ) ) {
		preg_match_all( '#<item\s([^>]*)/?>#', $b[1], $its );
		foreach ( $its[1] as $it ) {
			$oid = preg_match( '#objectid="(\d+)"#', $it, $m ) ? $m[1] : '';
			$obidji( '/3D/3dmodel.model#' . $oid, bumbaru_fil_det( $it ), 0 );
		}
	}
	$s3 = pow( (float) $skala, 3 );
	$s2 = pow( (float) $skala, 2 );
	foreach ( $out as $k => $r ) {
		$out[ $k ]['mm3'] = $r['mm3'] * $s3;
		$out[ $k ]['mm2'] = $r['mm2'] * $s2;
	}
	return $out;
}

/** Determinanta transform="m00 m01 m02 m10 m11 m12 m20 m21 m22 tx ty tz" (1 ako je nema). */
function bumbaru_fil_det( $attrs ) {
	if ( ! preg_match( '#transform="([^"]+)"#', $attrs, $m ) ) {
		return 1.0;
	}
	$t = array_map( 'floatval', preg_split( '#\s+#', trim( $m[1] ) ) );
	if ( count( $t ) < 9 ) {
		return 1.0;
	}
	return $t[0] * ( $t[4] * $t[8] - $t[5] * $t[7] ) - $t[1] * ( $t[3] * $t[8] - $t[5] * $t[6] ) + $t[2] * ( $t[3] * $t[7] - $t[4] * $t[6] );
}

/** Zapremina (mm³) i površina (mm²) jedne mreže iz XML-a. */
function bumbaru_fil_mreza( $xml ) {
	preg_match_all( '#<vertex\s+x="([^"]+)"\s+y="([^"]+)"\s+z="([^"]+)"#', $xml, $v );
	preg_match_all( '#<triangle\s+v1="(\d+)"\s+v2="(\d+)"\s+v3="(\d+)"#', $xml, $t );
	$x = array_map( 'floatval', $v[1] );
	$y = array_map( 'floatval', $v[2] );
	$z = array_map( 'floatval', $v[3] );
	$vol = 0.0;
	$a   = 0.0;
	$n   = count( $t[1] );
	for ( $i = 0; $i < $n; $i++ ) {
		$p = (int) $t[1][ $i ];
		$q = (int) $t[2][ $i ];
		$r = (int) $t[3][ $i ];
		if ( ! isset( $x[ $p ], $x[ $q ], $x[ $r ] ) ) {
			continue;
		}
		$vol += ( $x[ $p ] * ( $y[ $q ] * $z[ $r ] - $z[ $q ] * $y[ $r ] ) - $y[ $p ] * ( $x[ $q ] * $z[ $r ] - $z[ $q ] * $x[ $r ] ) + $z[ $p ] * ( $x[ $q ] * $y[ $r ] - $y[ $q ] * $x[ $r ] ) ) / 6;
		$ux   = $x[ $q ] - $x[ $p ];
		$uy   = $y[ $q ] - $y[ $p ];
		$uz   = $z[ $q ] - $z[ $p ];
		$wx   = $x[ $r ] - $x[ $p ];
		$wy   = $y[ $r ] - $y[ $p ];
		$wz   = $z[ $r ] - $z[ $p ];
		$a   += sqrt( pow( $uy * $wz - $uz * $wy, 2 ) + pow( $uz * $wx - $ux * $wz, 2 ) + pow( $ux * $wy - $uy * $wx, 2 ) ) / 2;
	}
	return array( abs( $vol ), $a );
}

/* ——— Oduzimanje ——— */

/**
 * Upiše potrošnju za stavku porudžbine i oduzme sa kalema (samo prvi put za tu stavku).
 * $delovi = [ kljuc => [ naziv, mm3, mm2 ] ] za jedan komad, $kom = koliko komada.
 * Vraća zapis iz dnevnika (ili postojeći, ako je stavka već oduzeta).
 */
function bumbaru_fil_zapisi( $oid, $iid, $delovi, $kom = 1, $izvor = '' ) {
	$o  = function_exists( 'wc_get_order' ) ? wc_get_order( $oid ) : null;
	$it = $o ? $o->get_item( $iid ) : null;
	if ( ! $it ) {
		return null;
	}
	$bio = (string) $it->get_meta( '_bu_fil' );
	if ( $bio ) {
		foreach ( bumbaru_fil_dnevnik() as $z ) {
			if ( $z['id'] === $bio ) {
				$z['vec'] = true;
				return $z;
			}
		}
	}
	$s     = bumbaru_fil_set();
	$grami = array();
	foreach ( (array) $delovi as $k => $d ) {
		$k = bumbaru_fil_kljuc( $k );
		if ( '' === $k && $s['bez'] ) {
			$k = $s['bez'];
		}
		$g = bumbaru_fil_grami( isset( $d['mm3'] ) ? $d['mm3'] : 0, isset( $d['mm2'] ) ? $d['mm2'] : 0 ) * max( 1, (int) $kom ) * ( 1 + (float) $s['otpad'] / 100 );
		$grami[ $k ] = ( isset( $grami[ $k ] ) ? $grami[ $k ] : 0 ) + $g;
	}
	$grami = array_map( function ( $g ) {
		return max( 1, (int) round( $g ) );
	}, array_filter( $grami ) );
	if ( ! $grami ) {
		return null;
	}
	$z = bumbaru_fil_oduzmi( $grami, array(
		'oid'   => (int) $oid,
		'iid'   => (int) $iid,
		'broj'  => (string) $o->get_order_number(),
		'naziv' => $it->get_name() . ( $kom > 1 ? ' × ' . (int) $kom : '' ),
		'izvor' => $izvor,
	) );
	$it->update_meta_data( '_bu_fil', $z['id'] );
	$it->save();
	$o->add_order_note( 'Filament oduzet sa stanja (procena + ' . (float) $s['otpad'] . ' % otpad): ' . bumbaru_fil_opis( $z['grami'] ) . '.' );
	return $z;
}

/** Oduzme grame po boji sa kalema i upiše zapis u dnevnik. */
function bumbaru_fil_oduzmi( $grami, $meta ) {
	$kalemi = bumbaru_kalemi();
	$uzeto  = array();
	$fali   = array();
	foreach ( $grami as $boja => $g ) {
		$ostaje = (float) $g;
		$red    = array();
		foreach ( $kalemi as $i => $k ) {
			if ( $k['boja'] === $boja && $k['ostalo'] > 0 ) {
				$red[ $i ] = (float) $k['ostalo'];
			}
		}
		asort( $red ); // prvo načet kalem (najmanje ostalo)
		foreach ( array_keys( $red ) as $i ) {
			if ( $ostaje <= 0 ) {
				break;
			}
			$m                    = min( $ostaje, (float) $kalemi[ $i ]['ostalo'] );
			$kalemi[ $i ]['ostalo'] = round( $kalemi[ $i ]['ostalo'] - $m, 1 );
			$uzeto[]              = array( $kalemi[ $i ]['id'], $m );
			$ostaje              -= $m;
		}
		if ( $ostaje > 0.5 ) {
			$fali[ $boja ] = (int) round( $ostaje );
		}
	}
	bumbaru_kalemi_sacuvaj( $kalemi );
	$z = array_merge( array( 'oid' => 0, 'iid' => 0, 'broj' => '', 'naziv' => '', 'izvor' => '' ), $meta, array(
		'id'    => wp_generate_password( 10, false ),
		't'     => current_time( 'mysql' ),
		'grami' => $grami,
		'uzeto' => $uzeto,
		'fali'  => $fali,
	) );
	$d = bumbaru_fil_dnevnik();
	array_unshift( $d, $z );
	bumbaru_fil_dnevnik_sacuvaj( $d );
	delete_transient( 'bumbaru_fil_procena' );
	return $z;
}

/** Vrati zapis: grami se vrate na iste kalemove, a stavka može ponovo da se oduzme. */
function bumbaru_fil_vrati( $id ) {
	$d = bumbaru_fil_dnevnik();
	foreach ( $d as $n => $z ) {
		if ( $z['id'] !== $id ) {
			continue;
		}
		$kalemi = bumbaru_kalemi();
		foreach ( $z['uzeto'] as $u ) {
			foreach ( $kalemi as $i => $k ) {
				if ( $k['id'] === $u[0] ) {
					$kalemi[ $i ]['ostalo'] = round( min( (float) $k['tezina'], $k['ostalo'] + $u[1] ), 1 );
				}
			}
		}
		bumbaru_kalemi_sacuvaj( $kalemi );
		if ( $z['oid'] && function_exists( 'wc_get_order' ) ) {
			$o  = wc_get_order( $z['oid'] );
			$it = $o ? $o->get_item( $z['iid'] ) : null;
			if ( $it && $it->get_meta( '_bu_fil' ) === $id ) {
				$it->delete_meta_data( '_bu_fil' );
				$it->save();
				$o->add_order_note( 'Filament vraćen na stanje: ' . bumbaru_fil_opis( $z['grami'] ) . '.' );
			}
		}
		unset( $d[ $n ] );
		bumbaru_fil_dnevnik_sacuvaj( $d );
		delete_transient( 'bumbaru_fil_procena' );
		return true;
	}
	return false;
}

/** „Bela 12 g, Crvena 3 g” */
function bumbaru_fil_opis( $grami ) {
	$o = array();
	foreach ( (array) $grami as $k => $g ) {
		$o[] = bumbaru_fil_boja( $k )['naziv'] . ' ' . bumbaru_fil_g( $g );
	}
	return implode( ', ', $o );
}

function bumbaru_fil_g( $g ) {
	$g = (float) $g;
	return $g >= 1000 ? number_format( $g / 1000, 2, ',', '.' ) . ' kg' : number_format( $g, 0, ',', '.' ) . ' g';
}

// Model iz pregledača (generator, staza, slovo): delovi po boji za jedan komad.
add_action( 'wp_ajax_bumbaru_fil_zapis', function () {
	check_ajax_referer( 'bumbaru_fil' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( 'Nemate dozvolu.', 403 );
	}
	$oid    = isset( $_POST['porudzbina'] ) ? absint( $_POST['porudzbina'] ) : 0;
	$iid    = isset( $_POST['stavka'] ) ? absint( $_POST['stavka'] ) : 0;
	$kom    = isset( $_POST['kom'] ) ? max( 1, absint( $_POST['kom'] ) ) : 1;
	$izvor  = isset( $_POST['izvor'] ) ? sanitize_text_field( wp_unslash( $_POST['izvor'] ) ) : '';
	$delovi = isset( $_POST['delovi'] ) ? json_decode( wp_unslash( $_POST['delovi'] ), true ) : array(); // phpcs:ignore
	$cisto  = array();
	foreach ( is_array( $delovi ) ? $delovi : array() as $k => $d ) {
		$cisto[ sanitize_key( $k ) ] = array(
			'naziv' => isset( $d['naziv'] ) ? sanitize_text_field( $d['naziv'] ) : '',
			'mm3'   => isset( $d['mm3'] ) ? max( 0, (float) $d['mm3'] ) : 0,
			'mm2'   => isset( $d['mm2'] ) ? max( 0, (float) $d['mm2'] ) : 0,
		);
	}
	$z = $oid && $iid && $cisto ? bumbaru_fil_zapisi( $oid, $iid, $cisto, $kom, $izvor ) : null;
	if ( ! $z ) {
		wp_send_json_error( 'Nije upisano.' );
	}
	wp_send_json_success( array( 'opis' => bumbaru_fil_opis( $z['grami'] ), 'vec' => ! empty( $z['vec'] ) ) );
} );

/** Za strane koje same prave HTML (staza, slovo): adresa i nonce za zapis potrošnje. */
function bumbaru_fil_js_cfg( $oid, $iid, $kom, $izvor ) {
	return wp_json_encode( array(
		'ajax'       => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'bumbaru_fil' ),
		'porudzbina' => (int) $oid,
		'stavka'     => (int) $iid,
		'kom'        => max( 1, (int) $kom ),
		'izvor'      => $izvor,
	) );
}

/* ——— Početno stanje (vlasnik, 25. 12. 2026) ——— */

function bumbaru_fil_pocetno() {
	if ( get_option( 'bumbaru_kalemi_pocetno' ) ) {
		return;
	}
	if ( ! get_option( 'bumbaru_kalemi' ) ) {
		$red = array(
			// boja, naziv, hex (za boje kojih nema u Bojama), ostalo po kalemu (g)
			array( 'crna', 'Crna', '', array( 0, 500 ) ),
			array( 'bela', 'Bela', '', array( 0, 900 ) ),
			array( 'crvena', 'Crvena', '', array( 0, 500 ) ),
			array( 'zelena', 'Zelena', '', array( 1000 ) ),
			array( 'braon', 'Braon', '', array( 600 ) ),
			array( 'tamno-zelena', 'Tamno zelena', '#1F3D2B', array( 800 ) ),
			array( 'bez', 'Bež', '#D9C3A0', array( 700 ) ),
			array( 'tamno-plava', 'Tamno plava', '#1F2F5A', array( 1000 ) ),
			array( 'plava', 'Plava', '', array( 1000 ) ),
			array( 'zuta', 'Žuta', '', array( 1000 ) ),
			array( 'roze', 'Roze', '', array( 1000 ) ),
		);
		$sajt = array();
		foreach ( bumbaru_colors() as $c ) {
			$sajt[ $c['id'] ] = $c;
		}
		$k = array();
		foreach ( $red as $r ) {
			foreach ( $r[3] as $g ) {
				$k[] = array(
					'id'        => wp_generate_password( 8, false ),
					'boja'      => $r[0],
					'naziv'     => isset( $sajt[ $r[0] ] ) ? $sajt[ $r[0] ]['label'] : $r[1],
					'hex'       => isset( $sajt[ $r[0] ] ) ? $sajt[ $r[0] ]['face'] : $r[2],
					'materijal' => 'PLA',
					'tezina'    => 1000,
					'ostalo'    => $g,
					'kupljen'   => '',
					'cena'      => '',
					'napomena'  => in_array( $r[0], array( 'zelena', 'tamno-plava' ), true ) ? 'stanje nije upisano, uzeto kao pun' : '',
				);
			}
		}
		bumbaru_kalemi_sacuvaj( $k );
	}
	update_option( 'bumbaru_kalemi_pocetno', 1 );
}
add_action( 'admin_init', 'bumbaru_fil_pocetno' );

/**
 * 3.0.1: jedna strana za boje, cene filamenta i kalemove. Boje sa kalema kojih nema u bojama sajta (bež, tamno zelena,
 * tamno plava) postaju boje sajta; svaki kalem dobija red u ceni filamenta (materijal + boja) ako ga nema; oznaka boje
 * u filamentu se ispravlja (stari podrazumevani „bež” umesto „bez”). Ostali podaci se ne menjaju.
 */
function bumbaru_fil_migrate_301() {
	if ( get_option( 'bumbaru_fil_301' ) || ! get_option( 'bumbaru_kalemi_pocetno' ) ) {
		return;
	}
	$boje = bumbaru_colors_sacuvane();
	$ids  = wp_list_pluck( $boje, 'id' );
	foreach ( bumbaru_kalemi() as $k ) {
		if ( ! in_array( $k['boja'], $ids, true ) ) {
			$face   = bumbaru_sanitize_hex( $k['hex'], '#9A9A9A' );
			$boje[] = array( 'id' => $k['boja'], 'label' => $k['naziv'], 'face' => $face, 'edge' => bumbaru_darken( $face ), 'dostupna' => 0 );
			$ids[]  = $k['boja'];
		}
	}
	update_option( 'bumbaru_colors', array_values( $boje ) );
	$fil = bumbaru_filaments();
	foreach ( $fil as $i => $f ) {
		$fil[ $i ]['color'] = $f['color'] ? bumbaru_fil_kljuc( $f['color'] ) : '';
	}
	update_option( 'bumbaru_filaments', array_values( $fil ) );
	foreach ( bumbaru_kalemi() as $k ) {
		bumbaru_fil_cena_kg( $k['materijal'], $k['boja'], null );
	}
	update_option( 'bumbaru_fil_301', 1 );
	do_action( 'litespeed_purge_all' );
}
add_action( 'admin_init', 'bumbaru_fil_migrate_301', 11 );

/**
 * Red u ceni filamenta za materijal + boju: napravi ga ako ga nema (cena kao drugi istog materijala, ili 2.500),
 * a sa $cena_kg upiše novu cenu (posle kupovine kalema). Vraća id reda.
 */
function bumbaru_fil_cena_kg( $materijal, $boja, $cena_kg ) {
	$fil  = bumbaru_filaments();
	$isti = null;
	$slic = null;
	foreach ( $fil as $i => $f ) {
		if ( strtolower( $f['material'] ) === strtolower( $materijal ) ) {
			$slic = null === $slic ? (float) $f['price_kg'] : $slic;
			if ( (string) $f['color'] === (string) $boja ) {
				$isti = $i;
			}
		}
	}
	if ( null === $isti ) {
		$id = sanitize_title( remove_accents( $materijal . '-' . $boja ) );
		foreach ( $fil as $f ) {
			if ( $f['id'] === $id ) {
				$id .= '-2';
			}
		}
		$fil[] = array( 'id' => $id, 'name' => $materijal . ' ' . mb_strtolower( bumbaru_fil_boja( $boja )['naziv'] ), 'material' => $materijal, 'color' => $boja, 'price_kg' => null !== $cena_kg ? $cena_kg : ( null !== $slic ? $slic : 2500 ) );
		$isti  = count( $fil ) - 1;
	} elseif ( null !== $cena_kg ) {
		$fil[ $isti ]['price_kg'] = $cena_kg;
	}
	update_option( 'bumbaru_filaments', array_values( $fil ) );
	return $fil[ $isti ]['id'];
}

/* ——— Strana „Filament i boje” ——— */

// Odmah posle Početne (generator i modeli se dodaju kasnije, na poziciju 1 i 2).
add_action( 'admin_menu', function () {
	add_submenu_page( 'bumbaru-3d', 'Filament i boje', 'Filament i boje', 'manage_woocommerce', 'bumbaru-filament', 'bumbaru_page_filament', 1 );
	add_submenu_page( '', 'Boje', 'Boje', 'manage_woocommerce', 'bumbaru-boje', '__return_null' ); // stara adresa
}, 30 );

// Stara strana Boje je sada deo Filamenta i boja.
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 'bumbaru-boje' === $_GET['page'] ) { // phpcs:ignore
		wp_safe_redirect( admin_url( 'admin.php?page=bumbaru-filament' ) );
		exit;
	}
} );

/** Nova boja na sajtu (iz obrasca za kalem). Vraća oznaku. */
function bumbaru_fil_nova_boja( $naziv, $hex ) {
	$boje = bumbaru_colors_sacuvane();
	$id   = bumbaru_fil_kljuc( $naziv );
	foreach ( $boje as $c ) {
		if ( $c['id'] === $id ) {
			return $id;
		}
	}
	$face   = bumbaru_sanitize_hex( $hex, '#9A9A9A' );
	$boje[] = array( 'id' => $id, 'label' => $naziv, 'face' => $face, 'edge' => bumbaru_darken( $face ), 'dostupna' => 0 );
	update_option( 'bumbaru_colors', array_values( $boje ) );
	return $id;
}

add_action( 'admin_post_bumbaru_fil_dodaj', function () {
	check_admin_referer( 'bumbaru_fil_dodaj' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$p    = wp_unslash( $_POST ); // phpcs:ignore
	$boja = isset( $p['boja'] ) ? sanitize_key( $p['boja'] ) : '';
	$nova = isset( $p['nova'] ) ? trim( sanitize_text_field( $p['nova'] ) ) : '';
	if ( '_nova' === $boja ) {
		$boja = '' !== $nova ? bumbaru_fil_nova_boja( $nova, isset( $p['hex'] ) ? $p['hex'] : '' ) : '';
	}
	if ( ! $boja ) {
		bumbaru_admin_redirect( 'bumbaru-filament', array( 'greska' => 'boja' ) );
	}
	$b      = bumbaru_fil_boja( $boja );
	$mat    = isset( $p['materijal'] ) ? sanitize_text_field( $p['materijal'] ) : 'PLA';
	$tezina = max( 1, (float) str_replace( ',', '.', isset( $p['tezina'] ) ? $p['tezina'] : 1000 ) );
	$puno   = min( 100, max( 0, (float) ( isset( $p['puno'] ) ? $p['puno'] : 100 ) ) );
	$n      = min( 50, max( 0, (int) ( isset( $p['kom'] ) ? $p['kom'] : 1 ) ) );
	$cena   = isset( $p['cena'] ) && '' !== $p['cena'] ? max( 0, (float) str_replace( ',', '.', $p['cena'] ) ) : '';
	// Cena za kg u kalkulatoru = cena ovog kalema (ili postojeća, ako cena nije upisana).
	bumbaru_fil_cena_kg( $mat, $boja, '' !== $cena ? round( $cena / $tezina * 1000 ) : null );
	$k = bumbaru_kalemi();
	for ( $i = 0; $i < $n; $i++ ) {
		$k[] = array(
			'id'        => wp_generate_password( 8, false ),
			'boja'      => $boja,
			'naziv'     => $b['naziv'],
			'hex'       => $b['hex'],
			'materijal' => $mat,
			'tezina'    => $tezina,
			'ostalo'    => round( $tezina * $puno / 100, 1 ),
			'kupljen'   => isset( $p['kupljen'] ) && preg_match( '#^\d{4}-\d{2}-\d{2}$#', $p['kupljen'] ) ? $p['kupljen'] : '',
			'cena'      => $cena,
			'napomena'  => '',
		);
	}
	bumbaru_kalemi_sacuvaj( $k );
	delete_transient( 'bumbaru_fil_procena' );
	bumbaru_admin_redirect( 'bumbaru-filament' );
} );

add_action( 'admin_post_bumbaru_fil_stanje', function () {
	check_admin_referer( 'bumbaru_fil_stanje' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$post = wp_unslash( $_POST ); // phpcs:ignore
	$pre  = bumbaru_fil_dostupne();

	// Kalemi
	$in  = isset( $post['k'] ) ? (array) $post['k'] : array();
	$out = array();
	foreach ( bumbaru_kalemi() as $k ) {
		$r = isset( $in[ $k['id'] ] ) ? (array) $in[ $k['id'] ] : null;
		if ( $r && ! empty( $r['obrisi'] ) ) {
			continue;
		}
		if ( $r ) {
			$k['tezina']   = max( 1, (float) str_replace( ',', '.', isset( $r['tezina'] ) ? $r['tezina'] : $k['tezina'] ) );
			$k['ostalo']   = ! empty( $r['potrosen'] ) ? 0 : min( $k['tezina'], max( 0, (float) str_replace( ',', '.', isset( $r['ostalo'] ) ? $r['ostalo'] : $k['ostalo'] ) ) );
			$k['napomena'] = isset( $r['napomena'] ) ? sanitize_text_field( $r['napomena'] ) : $k['napomena'];
		}
		$out[] = $k;
	}
	update_option( 'bumbaru_kalemi', array_values( $out ), false );
	$imaju = array_unique( wp_list_pluck( $out, 'boja' ) );

	// Boje (naziv, nijanse, kada je kupci biraju); boja sa kalemom se ne briše
	$bi    = isset( $post['b'] ) ? (array) $post['b'] : array();
	$boje  = array();
	foreach ( bumbaru_colors_sacuvane() as $c ) {
		$r = isset( $bi[ $c['id'] ] ) ? (array) $bi[ $c['id'] ] : null;
		if ( $r && ! empty( $r['obrisi'] ) && ! in_array( $c['id'], $imaju, true ) ) {
			continue;
		}
		if ( $r ) {
			$c['label'] = '' !== trim( (string) $r['label'] ) ? sanitize_text_field( $r['label'] ) : $c['label'];
			$c['face']  = bumbaru_sanitize_hex( isset( $r['face'] ) ? $r['face'] : '', $c['face'] );
			$c['edge']  = bumbaru_sanitize_hex( isset( $r['edge'] ) ? $r['edge'] : '', $c['edge'] );
			$c['rezim'] = isset( $r['rezim'] ) && in_array( $r['rezim'], array( 'auto', 'uvek', 'nikad' ), true ) ? $r['rezim'] : 'auto';
		}
		$boje[] = $c;
	}
	if ( $boje ) {
		update_option( 'bumbaru_colors', $boje );
	}
	// Nazivi i nijanse na kalemima prate boju
	$po = array();
	foreach ( $boje as $c ) {
		$po[ $c['id'] ] = $c;
	}
	foreach ( $out as $i => $k ) {
		if ( isset( $po[ $k['boja'] ] ) ) {
			$out[ $i ]['naziv'] = $po[ $k['boja'] ]['label'];
			$out[ $i ]['hex']   = $po[ $k['boja'] ]['face'];
		}
	}
	update_option( 'bumbaru_kalemi', array_values( $out ), false );

	// Cene filamenta za kalkulator (materijal + boja); prazan naziv briše red
	if ( isset( $post['fil'] ) ) {
		$fil  = array();
		$used = array();
		foreach ( (array) $post['fil'] as $row ) {
			$name = sanitize_text_field( isset( $row['name'] ) ? $row['name'] : '' );
			if ( '' === $name ) {
				continue;
			}
			$id = sanitize_title( ! empty( $row['id'] ) ? $row['id'] : remove_accents( $name ) );
			while ( isset( $used[ $id ] ) ) {
				$id .= '-2';
			}
			$used[ $id ] = 1;
			$fil[]       = array(
				'id'       => $id,
				'name'     => $name,
				'material' => sanitize_text_field( isset( $row['material'] ) ? $row['material'] : 'PLA' ),
				'color'    => sanitize_key( isset( $row['color'] ) ? $row['color'] : '' ),
				'price_kg' => max( 0, (float) str_replace( ',', '.', isset( $row['price_kg'] ) ? $row['price_kg'] : 0 ) ),
			);
		}
		update_option( 'bumbaru_filaments', $fil );
	}

	// Podešavanja potrošnje
	$s = get_option( 'bumbaru_fil_set' );
	$s = wp_parse_args( is_array( $s ) ? $s : array(), bumbaru_fil_default_set() );
	foreach ( array( 'gustina', 'zid', 'ispuna', 'prag', 'min_kupci' ) as $f ) {
		if ( isset( $post['set'][ $f ] ) ) {
			$s[ $f ] = max( 0, (float) str_replace( ',', '.', $post['set'][ $f ] ) );
		}
	}
	if ( isset( $post['set']['bez'] ) ) {
		$s['bez'] = sanitize_key( $post['set']['bez'] );
	}
	unset( $s['otpad'] );
	update_option( 'bumbaru_fil_set', $s );
	if ( bumbaru_fil_dostupne() !== $pre ) {
		do_action( 'litespeed_purge_all' );
	}
	delete_transient( 'bumbaru_fil_procena' );
	bumbaru_admin_redirect( 'bumbaru-filament', array( 'sacuvano' => 1 ) );
} );

add_action( 'admin_post_bumbaru_fil_rucno', function () {
	check_admin_referer( 'bumbaru_fil_rucno' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	$boja = isset( $_POST['boja'] ) ? sanitize_key( wp_unslash( $_POST['boja'] ) ) : '';
	$g    = isset( $_POST['g'] ) ? (int) round( (float) str_replace( ',', '.', wp_unslash( $_POST['g'] ) ) ) : 0; // phpcs:ignore
	if ( $boja && $g > 0 ) {
		bumbaru_fil_oduzmi( array( $boja => $g ), array(
			'naziv' => isset( $_POST['zasto'] ) && '' !== $_POST['zasto'] ? sanitize_text_field( wp_unslash( $_POST['zasto'] ) ) : 'Ručno oduzeto',
			'izvor' => 'ručno',
		) );
	}
	bumbaru_admin_redirect( 'bumbaru-filament' );
} );

add_action( 'admin_post_bumbaru_fil_vrati', function () {
	check_admin_referer( 'bumbaru_fil_vrati' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.' );
	}
	bumbaru_fil_vrati( isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '' );
	bumbaru_admin_redirect( 'bumbaru-filament' );
} );

/** Kratak prikaz napunjenosti: traka sa procentom. */
function bumbaru_fil_traka( $ostalo, $ukupno, $hex, $nisko = false ) {
	$p = $ukupno > 0 ? max( 0, min( 100, $ostalo / $ukupno * 100 ) ) : 0;
	return '<span class="bu-fil-traka' . ( $nisko ? ' is-nisko' : '' ) . '"><span style="width:' . esc_attr( round( $p, 1 ) ) . '%;background:' . esc_attr( $hex ) . '"></span></span>';
}

function bumbaru_fil_tacka( $hex ) {
	return '<span class="bu-fil-tacka" style="background:' . esc_attr( $hex ) . '"></span>';
}

function bumbaru_page_filament() {
	bumbaru_admin_head( 'Filament i boje', 'Sve o filamentu na jednom mestu: boje koje kupci vide, koliko čega imate i koliko košta. Upišite kalem kad ga kupite. Kad iz porudžbine skinete 3MF, potrošnja se izračuna iz modela i oduzme sama. Kupci na sajtu biraju samo boje koje imate na stanju.' );
	if ( isset( $_GET['greska'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-error"><p>Izaberite boju ili upišite naziv nove boje.</p></div>';
	}
	if ( isset( $_GET['sacuvano'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>Sačuvano.</p></div>';
	}
	$set    = bumbaru_fil_set();
	$stanje = bumbaru_fil_stanje();
	$kalemi = bumbaru_kalemi();
	$sacuv  = bumbaru_colors_sacuvane();
	$dost   = array();
	foreach ( bumbaru_colors() as $c ) {
		$dost[ $c['id'] ] = ! empty( $c['dostupna'] );
	}
	$fil    = bumbaru_filaments();
	$mats   = array( 'PLA', 'PLA+', 'PLA Silk', 'PLA Matte', 'PETG', 'ASA', 'ABS', 'TPU', 'Drugo' );
	// Boje sa filamentom prvo, pa ostale
	usort( $sacuv, function ( $a, $b ) use ( $stanje ) {
		$ga = isset( $stanje[ $a['id'] ] ) ? $stanje[ $a['id'] ]['ostalo'] : -1;
		$gb = isset( $stanje[ $b['id'] ] ) ? $stanje[ $b['id'] ]['ostalo'] : -1;
		return ( $ga > 0 ) === ( $gb > 0 ) ? 0 : ( $ga > 0 ? -1 : 1 );
	} );
	$fi = 0;
	$fil_red = function ( $f, $boja ) use ( &$fi, $mats ) {
		$n = 'fil[' . ( $fi++ ) . ']';
		$o = '<span class="bu-fil-cena"><input type="hidden" name="' . $n . '[id]" value="' . esc_attr( $f['id'] ) . '" /><input type="hidden" name="' . $n . '[name]" value="' . esc_attr( $f['name'] ) . '" /><input type="hidden" name="' . $n . '[color]" value="' . esc_attr( $boja ) . '" />';
		$o .= '<select name="' . $n . '[material]">';
		foreach ( $mats as $m ) {
			$o .= '<option' . selected( $f['material'], $m, false ) . '>' . esc_html( $m ) . '</option>';
		}
		return $o . '</select><input type="number" step="1" min="0" name="' . $n . '[price_kg]" value="' . esc_attr( $f['price_kg'] ) . '" /> din/kg</span>';
	};
	?>
	<form class="bu-card honey" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bumbaru_fil_dodaj" />
		<?php wp_nonce_field( 'bumbaru_fil_dodaj' ); ?>
		<h2>+ Novi kalem</h2>
		<div class="bu-fields bu-fil-forma">
			<label>Boja<select name="boja" data-fil-boja>
				<?php foreach ( bumbaru_colors_sacuvane() as $c ) : ?>
					<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( $c['label'] ); ?></option>
				<?php endforeach; ?>
				<option value="_nova">Nova boja…</option>
			</select></label>
			<label data-fil-nova hidden>Naziv nove boje<input type="text" name="nova" placeholder="npr. Svetlo siva" /><small>Takav je i na sajtu.</small></label>
			<label data-fil-nova hidden>Nijansa<input type="color" name="hex" value="#9a9a9a" /></label>
			<label>Materijal<select name="materijal"><?php foreach ( $mats as $m ) { echo '<option>' . esc_html( $m ) . '</option>'; } ?></select></label>
			<label>Težina kalema, g<input type="number" name="tezina" value="1000" min="1" step="1" /></label>
			<label>Koliko kalema<input type="number" name="kom" value="1" min="0" max="50" step="1" /><small>0 = samo nova boja, bez kalema</small></label>
			<label>Napunjen, %<input type="number" name="puno" value="100" min="0" max="100" step="1" /><small>100 = nov, pun kalem</small></label>
			<label>Cena kalema, din<input type="number" name="cena" min="0" step="1" placeholder="nije obavezno" /><small>Postaje cena za kg u kalkulatoru.</small></label>
			<label>Kupljen<input type="date" name="kupljen" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" /></label>
		</div>
		<p><button class="button bu-btn" type="submit">Dodaj na stanje</button></p>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bumbaru_fil_stanje" />
		<?php wp_nonce_field( 'bumbaru_fil_stanje' ); ?>
		<div class="bu-card">
			<h2>Na stanju: <?php echo esc_html( bumbaru_fil_g( array_sum( wp_list_pluck( $stanje, 'ostalo' ) ) ) ); ?> · kupci biraju <?php echo (int) count( array_filter( $dost ) ); ?> od <?php echo (int) count( $dost ); ?> boja</h2>
			<table class="bu-table bu-fil-tabela">
				<thead><tr><th>Boja</th><th>Na stanju</th><th>Na sajtu</th><th>Cena za kalkulator</th><th class="w-xs"></th></tr></thead>
				<?php foreach ( $sacuv as $c ) :
					$id    = $c['id'];
					$s     = isset( $stanje[ $id ] ) ? $stanje[ $id ] : null;
					$ima   = $s ? $s['ostalo'] : 0;
					$nisko = $s && $ima < (float) $set['prag'];
					$rez   = isset( $c['rezim'] ) ? $c['rezim'] : 'auto';
					$bn    = 'b[' . esc_attr( $id ) . ']';
					$moji  = array_filter( $fil, function ( $f ) use ( $id ) {
						return (string) $f['color'] === $id;
					} );
					?>
					<tbody>
					<tr class="bu-fil-grupa<?php echo $nisko ? ' is-nisko' : ''; ?><?php echo $s ? '' : ' is-bez'; ?>">
						<td class="bu-fil-boja">
							<input type="color" name="<?php echo $bn; // phpcs:ignore ?>[face]" value="<?php echo esc_attr( $c['face'] ); ?>" title="Boja (površina)" />
							<input type="color" name="<?php echo $bn; // phpcs:ignore ?>[edge]" value="<?php echo esc_attr( $c['edge'] ); ?>" title="Ivica (tamnija, za 3D pregled)" />
							<input type="text" name="<?php echo $bn; // phpcs:ignore ?>[label]" value="<?php echo esc_attr( $c['label'] ); ?>" />
						</td>
						<td>
							<?php if ( $s ) : ?>
								<?php echo bumbaru_fil_traka( $ima, $s['kupljeno'], $c['face'], $nisko ); // phpcs:ignore ?> <b><?php echo esc_html( bumbaru_fil_g( $ima ) ); ?></b>
								<br /><span class="description"><?php echo esc_html( $s['kalema'] . ( 1 === $s['kalema'] ? ' kalem' : ' kalema' ) . ', ' . bumbaru_fil_g( $s['kupljeno'] ) . ' kupljeno' ); ?><?php echo $ima <= 0 ? ' · nema' : ( $nisko ? ' · pri kraju' : '' ); ?></span>
							<?php else : ?>
								<span class="description">nema kalema</span>
							<?php endif; ?>
						</td>
						<td>
							<select name="<?php echo $bn; // phpcs:ignore ?>[rezim]">
								<option value="auto"<?php selected( $rez, 'auto' ); ?>>Po stanju</option>
								<option value="uvek"<?php selected( $rez, 'uvek' ); ?>>Uvek</option>
								<option value="nikad"<?php selected( $rez, 'nikad' ); ?>>Nikad</option>
							</select>
							<br /><span class="<?php echo $dost[ $id ] ? 'bu-fil-da' : 'description'; ?>"><?php echo $dost[ $id ] ? 'kupci je biraju' : 'skrivena'; ?></span>
						</td>
						<td><?php foreach ( $moji as $f ) { echo $fil_red( $f, $id ); } // phpcs:ignore ?><?php echo $moji ? '' : '<span class="description">dodaje se sa prvim kalemom</span>'; ?></td>
						<td><?php if ( ! $s ) : ?><label title="Obriši boju"><input type="checkbox" name="<?php echo $bn; // phpcs:ignore ?>[obrisi]" value="1" /> ×</label><?php endif; ?></td>
					</tr>
					<?php foreach ( $kalemi as $k ) : if ( $k['boja'] !== $id ) { continue; } $n = 'k[' . esc_attr( $k['id'] ) . ']'; ?>
						<tr class="bu-fil-kalem-red<?php echo $k['ostalo'] <= 0 ? ' is-prazan' : ''; ?>">
							<td class="bu-fil-kalem"><?php echo esc_html( $k['materijal'] ); ?> kalem<?php echo $k['kupljen'] ? ', ' . esc_html( mysql2date( 'j. n. Y.', $k['kupljen'] ) ) : ''; ?><?php echo '' !== $k['cena'] ? ', ' . esc_html( number_format( (float) $k['cena'], 0, ',', '.' ) ) . ' din' : ''; ?></td>
							<td><?php echo bumbaru_fil_traka( $k['ostalo'], $k['tezina'], $c['face'] ); // phpcs:ignore ?> <input class="bu-fil-g" type="number" name="<?php echo $n; // phpcs:ignore ?>[ostalo]" value="<?php echo esc_attr( round( $k['ostalo'] ) ); ?>" min="0" step="1" /> od <input class="bu-fil-g" type="number" name="<?php echo $n; // phpcs:ignore ?>[tezina]" value="<?php echo esc_attr( round( $k['tezina'] ) ); ?>" min="1" step="1" /> g</td>
							<td><label><input type="checkbox" name="<?php echo $n; // phpcs:ignore ?>[potrosen]" value="1" /> potrošen</label></td>
							<td><input type="text" name="<?php echo $n; // phpcs:ignore ?>[napomena]" value="<?php echo esc_attr( $k['napomena'] ); ?>" placeholder="napomena" /></td>
							<td><label title="Obriši kalem iz evidencije"><input type="checkbox" name="<?php echo $n; // phpcs:ignore ?>[obrisi]" value="1" /> ×</label></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				<?php endforeach; ?>
				<?php $sve_ids = wp_list_pluck( $sacuv, 'id' ); $bez = array_filter( $fil, function ( $f ) use ( $sve_ids ) { return ! in_array( (string) $f['color'], $sve_ids, true ); } ); if ( $bez ) : ?>
					<tbody><tr class="bu-fil-grupa"><td><b>Filament bez boje</b><br /><span class="description">npr. opšti PLA u kalkulatoru</span></td><td colspan="2"></td><td><?php foreach ( $bez as $f ) { echo $fil_red( $f, (string) $f['color'] ); } // phpcs:ignore ?></td><td></td></tr></tbody>
				<?php endif; ?>
			</table>
			<?php $prazni = count( array_filter( $kalemi, function ( $k ) { return $k['ostalo'] <= 0; } ) ); if ( $prazni ) : ?>
				<p><label><input type="checkbox" onchange="this.closest('.bu-card').querySelector('.bu-fil-tabela').classList.toggle('is-svi', this.checked)" /> Prikaži potrošene kaleme (<?php echo (int) $prazni; ?>)</label></p>
			<?php endif; ?>
			<p class="bu-note">„Po stanju”: kupci biraju boju dok je ima bar <?php echo esc_html( bumbaru_fil_g( $set['min_kupci'] ) ); ?>. „Uvek” i „Nikad” važe bez obzira na stanje. Boja koja ima kalem ne može da se obriše; obrišite prvo kalem. Cena za kg se menja i sama kad upišete cenu novog kalema.</p>
		</div>
		<details class="bu-card">
			<summary><b>Kako se računa potrošnja</b> (gustina <?php echo esc_html( $set['gustina'] ); ?> g/cm³, zid <?php echo esc_html( $set['zid'] ); ?> mm, ispuna <?php echo esc_html( $set['ispuna'] ); ?> %, otpad <?php echo esc_html( $set['otpad'] ); ?> %)</summary>
			<p class="bu-note">Iz 3MF-a se za svaku boju izmere zapremina i površina dela. Spoljni sloj debljine „zid” je pun, a unutrašnjost ima „ispunu”; to puta gustina daje grame, pa se doda otpad. Otpad je isti broj kao u <a href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-troskovi' ) ); ?>">Troškovima i zaradi</a>, za cenu i za stanje. Kod štampe u više boja menjanje boja potroši mnogo više (CS2 mapa: ~57 g na 39 g mape), pa je stvarna potrošnja veća od procene.</p>
			<div class="bu-fields">
				<label>Gustina, g/cm³<input type="number" step="0.01" name="set[gustina]" value="<?php echo esc_attr( $set['gustina'] ); ?>" /><small>PLA 1,24 · PETG 1,27</small></label>
				<label>Zid i slojevi, mm<input type="number" step="0.1" name="set[zid]" value="<?php echo esc_attr( $set['zid'] ); ?>" /><small>2 zida × 0,4 mm</small></label>
				<label>Ispuna, %<input type="number" step="1" name="set[ispuna]" value="<?php echo esc_attr( $set['ispuna'] ); ?>" /></label>
				<label>Pri kraju ispod, g<input type="number" step="10" name="set[prag]" value="<?php echo esc_attr( $set['prag'] ); ?>" /><small>upozorenje na Početnoj</small></label>
				<label>Kupci biraju boju dok ima bar, g<input type="number" step="10" name="set[min_kupci]" value="<?php echo esc_attr( $set['min_kupci'] ); ?>" /></label>
				<label>Modeli bez boje (modlice) idu na<select name="set[bez]"><option value="">ne oduzimaj, samo upiši</option><?php foreach ( bumbaru_colors_sacuvane() as $c ) { echo '<option value="' . esc_attr( $c['id'] ) . '"' . selected( $set['bez'], $c['id'], false ) . '>' . esc_html( $c['label'] ) . '</option>'; } ?></select></label>
			</div>
		</details>
		<p><button class="button bu-btn" type="submit">Sačuvaj</button></p>
	</form>

	<div class="bu-card">
		<h2>Potrošnja</h2>
		<form class="bu-fil-rucno" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bumbaru_fil_rucno" />
			<?php wp_nonce_field( 'bumbaru_fil_rucno' ); ?>
			<b>Ručno oduzmi</b>
			<select name="boja"><?php foreach ( $stanje as $id => $s ) { echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $s['naziv'] ) . '</option>'; } ?></select>
			<input type="number" name="g" min="1" step="1" placeholder="grama" required />
			<input type="text" name="zasto" placeholder="za šta (proba, neuspela štampa…)" />
			<button class="button" type="submit">Oduzmi</button>
		</form>
		<?php echo bumbaru_fil_dnevnik_tabela( 60, true ); // phpcs:ignore ?>
	</div>
	</div>
	<script>
	document.querySelector('[data-fil-boja]').addEventListener('change', function () {
		var n = this.value === '_nova';
		document.querySelectorAll('[data-fil-nova]').forEach(function (e) { e.hidden = !n; });
	});
	</script>
	<?php
}

/** Tabela poslednjih potrošnji; sa $vrati dugme „Vrati na stanje”. */
function bumbaru_fil_dnevnik_tabela( $n = 10, $vrati = false ) {
	$d = array_slice( bumbaru_fil_dnevnik(), 0, $n );
	if ( ! $d ) {
		return '<p class="description">Još nema potrošnje. Upisuje se sama kad iz porudžbine skinete 3MF.</p>';
	}
	$o = '<table class="bu-table"><thead><tr><th>Kada</th><th>Šta</th><th>Potrošeno</th>' . ( $vrati ? '<th class="w-s"></th>' : '' ) . '</tr></thead><tbody>';
	foreach ( $d as $z ) {
		$sta = esc_html( $z['naziv'] );
		if ( $z['oid'] ) {
			$sta = '<a href="' . esc_url( admin_url( 'post.php?post=' . (int) $z['oid'] . '&action=edit' ) ) . '">#' . esc_html( $z['broj'] ) . '</a> ' . $sta;
		}
		$boje = array();
		foreach ( $z['grami'] as $k => $g ) {
			$b      = bumbaru_fil_boja( $k );
			$boje[] = bumbaru_fil_tacka( $b['hex'] ) . esc_html( $b['naziv'] . ' ' . bumbaru_fil_g( $g ) );
		}
		$fali = '';
		if ( ! empty( $z['fali'] ) ) {
			$fali = '<br /><span class="bu-fil-fali">Nije bilo na stanju: ' . esc_html( bumbaru_fil_opis( $z['fali'] ) ) . '</span>';
		}
		$o .= '<tr><td>' . esc_html( mysql2date( 'j. n. \u H:i', $z['t'] ) ) . '</td><td>' . $sta . ( $z['izvor'] ? ' <span class="description">· ' . esc_html( $z['izvor'] ) . '</span>' : '' ) . '</td><td>' . implode( ' &nbsp; ', $boje ) . $fali . '</td>';
		if ( $vrati ) {
			$o .= '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bumbaru_fil_vrati" /><input type="hidden" name="id" value="' . esc_attr( $z['id'] ) . '" />' . wp_nonce_field( 'bumbaru_fil_vrati', '_wpnonce', true, false ) . '<button class="button button-small" type="submit">Vrati na stanje</button></form></td>';
		}
		$o .= '</tr>';
	}
	return $o . '</tbody></table>';
}
