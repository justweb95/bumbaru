<?php
/**
 * Fajlovi za štampu (2.7): gotovi 3MF modlica i proizvoda uz porudžbinu.
 *
 * Paket „bumbaru-modeli-za-stampu.zip” (mapa.json + modlice/… + proizvodi/…) se otprema u
 * Bumbaru 3D → Modeli za štampu i raspakuje u wp-content/uploads/bumbaru-modeli/ (zaštićeno od direktnog pristupa).
 * mapa.json kaže koji fajl ide uz koji proizvod i motiv. Uz stavku porudžbine (i u Generator modela → Za štampu)
 * jedno dugme skine zip sa fajlovima tačno za tu stavku: svaki izabrani motiv, broj komada, skaliran na veličinu
 * iz porudžbine (velika 100 %, srednja 80 %, mala 65 %; medaljoni po pravilu proizvoda), uz PORUDZBINA.txt.
 *
 * Skaliranje: svi 3MF modlica iz paketa imaju u <build> samo stavke sa transform="1 0 0 0 1 0 0 0 1 0 0 0",
 * pa se skalira zamenom te matrice. Gotovi proizvodi (projekti iz slajsera) se nikad ne menjaju.
 */

defined( 'ABSPATH' ) || exit;

/** Folder paketa (bez kose crte na kraju) i da li postoji. */
function bumbaru_stampa_dir() {
	$u = wp_upload_dir( null, false );
	return trailingslashit( $u['basedir'] ) . 'bumbaru-modeli';
}

/** mapa.json iz otpremljenog paketa, sa zamenama pojedinačnih motiva iz admina. */
function bumbaru_stampa_mapa() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m = array( 'skala' => array( 'velika' => 1.0, 'srednja' => 0.8, 'mala' => 0.65 ), 'motivi' => array(), 'proizvodi' => array() );
	$f = bumbaru_stampa_dir() . '/mapa.json';
	if ( file_exists( $f ) ) {
		$j = json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( is_array( $j ) ) {
			$m = array_merge( $m, $j );
		}
	}
	foreach ( (array) get_option( 'bumbaru_stampa_zamene', array() ) as $id => $rel ) {
		if ( isset( $m['motivi'][ $id ] ) ) {
			unset( $m['motivi'][ $id ]['po_velicini'] );
			$m['motivi'][ $id ]['fajl']    = $rel;
			$m['motivi'][ $id ]['zamenjen'] = true;
		}
	}
	return $m;
}

/** Puna putanja fajla iz mape (samo unutar foldera paketa), ili ''. */
function bumbaru_stampa_path( $rel ) {
	$rel = ltrim( str_replace( '\\', '/', (string) $rel ), '/' );
	if ( '' === $rel || false !== strpos( $rel, '..' ) ) {
		return '';
	}
	$f = bumbaru_stampa_dir() . '/' . $rel;
	return file_exists( $f ) ? $f : '';
}

/** Veličina iz stavke porudžbine: „Veličina: Mala, uz srednji medaljon” → mala (prazno = proizvod nema veličinu). */
function bumbaru_stampa_velicina( $item ) {
	$v = '';
	foreach ( $item->get_meta_data() as $md ) {
		$d = $md->get_data();
		if ( is_string( $d['key'] ) && 0 === strpos( $d['key'], '_' ) ) {
			continue;
		}
		if ( 'veličina' === mb_strtolower( trim( (string) $d['key'] ), 'UTF-8' ) ) {
			$v = mb_strtolower( trim( (string) $d['value'] ), 'UTF-8' );
			break;
		}
	}
	foreach ( array( 'velika', 'srednja', 'mala' ) as $k ) {
		if ( 0 === strpos( $v, $k ) ) {
			return $k;
		}
	}
	return '';
}

/**
 * Fajlovi za jednu stavku porudžbine: [{ motiv, naziv, fajl (puna putanja ili ''), kom, skala, velicina, gotov }].
 * Prazno ako proizvod nije u mapi.
 */
function bumbaru_stampa_item_files( $item ) {
	if ( ! is_callable( array( $item, 'get_product' ) ) ) {
		return array();
	}
	$p = $item->get_product();
	if ( ! $p ) {
		return array();
	}
	$slug = $p->get_parent_id() ? get_post_field( 'post_name', $p->get_parent_id() ) : $p->get_slug();
	$mapa = bumbaru_stampa_mapa();
	if ( empty( $mapa['proizvodi'][ $slug ] ) || ! is_array( $mapa['proizvodi'][ $slug ] ) ) {
		return array();
	}
	$pr    = $mapa['proizvodi'][ $slug ];
	$qty   = max( 1, (int) $item->get_quantity() );
	$raw   = $item->get_meta( '_bu_raw' );
	$raw   = is_array( $raw ) ? $raw : array();
	$vel   = ! empty( $pr['bez_velicine'] ) ? '' : bumbaru_stampa_velicina( $item );
	$vel_k = $vel ? $vel : 'velika';
	$out   = array();

	$dodaj = function ( $mid, $kom ) use ( &$out, $mapa, $pr, $vel, $vel_k ) {
		if ( $kom < 1 ) {
			return;
		}
		$m = isset( $mapa['motivi'][ $mid ] ) ? $mapa['motivi'][ $mid ] : null;
		if ( ! $m ) {
			$out[] = array( 'motiv' => $mid, 'naziv' => $mid, 'fajl' => '', 'kom' => $kom, 'skala' => 1, 'velicina' => $vel, 'gotov' => false );
			return;
		}
		$rel   = '';
		$skala = 1.0;
		$vf    = ! empty( $m['po_velicini'] );
		if ( $vf ) {
			// Badnjak: gotov fajl za svaku veličinu (mali medaljon u setu ne postoji, pa se uzima veličina stavke).
			$rel = isset( $m['po_velicini'][ $vel_k ] ) ? $m['po_velicini'][ $vel_k ] : reset( $m['po_velicini'] );
		} else {
			$rel = isset( $m['fajl'] ) ? $m['fajl'] : '';
			if ( $vel ) {
				$tab   = ! empty( $m['medaljon'] ) && ! empty( $pr['skala_medaljona'] ) ? $pr['skala_medaljona'] : $mapa['skala'];
				$skala = isset( $tab[ $vel ] ) ? (float) $tab[ $vel ] : 1.0;
			}
		}
		$out[] = array( 'motiv' => $mid, 'naziv' => isset( $m['naziv'] ) ? $m['naziv'] : $mid, 'fajl' => bumbaru_stampa_path( $rel ), 'kom' => $kom, 'skala' => $skala, 'velicina' => $vel, 'gotov' => false, 'vel_fajl' => $vf );
	};

	$vrsta = isset( $pr['vrsta'] ) ? $pr['vrsta'] : '';
	if ( 'jedna' === $vrsta && ! empty( $pr['motiv'] ) ) {
		$dodaj( $pr['motiv'], $qty );
	} elseif ( 'motivi' === $vrsta ) {
		$map = isset( $pr['motivi'] ) ? (array) $pr['motivi'] : array();
		foreach ( (array) ( isset( $raw['motivi'] ) ? $raw['motivi'] : array() ) as $id => $n ) {
			$n = (int) $n;
			if ( $n > 0 ) {
				$dodaj( isset( $map[ $id ] ) ? $map[ $id ] : $id, $n * $qty );
			}
		}
	} elseif ( 'sastav' === $vrsta ) {
		$map = isset( $pr['motivi'] ) ? (array) $pr['motivi'] : array();
		$cfg = function_exists( 'bumbaru_config' ) ? bumbaru_config( $p->get_parent_id() ? wc_get_product( $p->get_parent_id() ) : $p ) : array();
		$med = ! empty( $cfg['sastav']['medaljon'] ) ? $cfg['sastav']['medaljon'] : '';
		if ( $med ) {
			$dodaj( isset( $map[ $med ] ) ? $map[ $med ] : $med, $qty );
		}
		foreach ( (array) ( isset( $raw['sastav'] ) ? $raw['sastav'] : array() ) as $id => $n ) {
			$n = (int) $n;
			if ( $n > 0 ) {
				$dodaj( isset( $map[ $id ] ) ? $map[ $id ] : $id, $n * $qty );
			}
		}
	} elseif ( 'gotov' === $vrsta && ! empty( $pr['fajl'] ) ) {
		$out[] = array( 'motiv' => $slug, 'naziv' => isset( $pr['naziv'] ) ? $pr['naziv'] : $p->get_name(), 'fajl' => bumbaru_stampa_path( $pr['fajl'] ), 'kom' => $qty, 'skala' => 1, 'velicina' => '', 'gotov' => true );
	}
	return $out;
}

/** Kratak opis stavke: „Krst ×2, Golub u letu · srednja (80 %)”. */
function bumbaru_stampa_opis( $files ) {
	$parts = array();
	foreach ( $files as $f ) {
		$parts[] = $f['naziv'] . ( $f['kom'] > 1 ? ' ×' . $f['kom'] : '' ) . ( $f['fajl'] ? '' : ' (nema fajla)' );
	}
	$vel = $files && $files[0]['velicina'] ? ' · ' . $files[0]['velicina'] : '';
	return implode( ', ', $parts ) . $vel;
}

function bumbaru_stampa_url( $order_id, $item_id = 0 ) {
	$args = array( 'action' => 'bumbaru_stampa_dl', 'porudzbina' => (int) $order_id, '_wpnonce' => wp_create_nonce( 'bumbaru_stampa_dl' ) );
	if ( $item_id ) {
		$args['stavka'] = (int) $item_id;
	}
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}

/** 3MF skaliran za s (kopija u privremenom fajlu) ili original kad je s = 1. Vraća putanju ili WP_Error. */
function bumbaru_stampa_skaliraj( $src, $s ) {
	if ( abs( $s - 1 ) < 0.0001 ) {
		return $src;
	}
	$tmp = wp_tempnam( 'bumbaru-3mf' );
	copy( $src, $tmp );
	$z = new ZipArchive();
	if ( true !== $z->open( $tmp ) ) {
		return new WP_Error( 'zip', 'Fajl ' . basename( $src ) . ' nije ispravan 3MF.' );
	}
	$model = $z->getFromName( '3D/3dmodel.model' );
	if ( false === $model || ! preg_match( '#<build[^>]*>.*?</build>#s', $model, $m ) ) {
		$z->close();
		return new WP_Error( 'zip', 'U fajlu ' . basename( $src ) . ' nema 3D modela.' );
	}
	$k     = rtrim( rtrim( number_format( $s, 4, '.', '' ), '0' ), '.' );
	$n     = 0;
	$build = preg_replace( '#transform="1 0 0 0 1 0 0 0 1 0 0 0"#', 'transform="' . $k . ' 0 0 0 ' . $k . ' 0 0 0 ' . $k . ' 0 0 0"', $m[0], -1, $n );
	if ( ! $n ) {
		$z->close();
		return new WP_Error( 'zip', 'Fajl ' . basename( $src ) . ' nije iz Bumbaru paketa (ne može da se skalira). Skalirajte ga u slajseru na ' . round( $s * 100 ) . ' %.' );
	}
	$z->addFromString( '3D/3dmodel.model', str_replace( $m[0], $build, $model ) );
	$z->close();
	return $tmp;
}

/** Zip za jednu ili više stavki: [ [order, item_id, files], … ]. Šalje fajl i završava. */
function bumbaru_stampa_posalji( $grupe, $ime ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'Na serveru nema PHP ZipArchive (dodatak „zip”). Javite hostingu da ga uključi.' );
	}
	$zip_f = wp_tempnam( 'bumbaru-stampa' );
	$z     = new ZipArchive();
	$z->open( $zip_f, ZipArchive::OVERWRITE );
	$tmp   = array();
	$jedna = 1 === count( $grupe );
	foreach ( $grupe as $k => $g ) {
		list( $o, $iid, $files ) = $g;
		$it   = $o->get_item( $iid );
		$dir  = $jedna ? '' : $o->get_order_number() . '_' . ( $k + 1 ) . '-' . sanitize_title( $it->get_name() ) . '/';
		$txt  = 'Porudžbina #' . $o->get_order_number() . ' · ' . trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) . "\n";
		$txt .= 'Proizvod: ' . $it->get_name() . ' (količina ' . $it->get_quantity() . ")\n";
		foreach ( $it->get_meta_data() as $md ) {
			$d = $md->get_data();
			if ( is_string( $d['key'] ) && 0 !== strpos( $d['key'], '_' ) && is_scalar( $d['value'] ) ) {
				$txt .= $d['key'] . ': ' . $d['value'] . "\n";
			}
		}
		$txt .= "\nZa štampu:\n";
		foreach ( $files as $f ) {
			$pct  = round( $f['skala'] * 100 );
			$vf   = ! empty( $f['vel_fajl'] );
			$name = $f['kom'] . 'x_' . sanitize_file_name( $f['motiv'] ) . ( $f['velicina'] ? '_' . $f['velicina'] . ( $vf ? '' : '-' . $pct ) : '' );
			if ( ! $f['fajl'] ) {
				$txt .= '  ' . $f['kom'] . ' × ' . $f['naziv'] . "  — NEMA FAJLA u paketu\n";
				continue;
			}
			$src = $f['gotov'] ? $f['fajl'] : bumbaru_stampa_skaliraj( $f['fajl'], $f['skala'] );
			if ( is_wp_error( $src ) ) {
				// Fajl koji ne može da se skalira (npr. zamenjen iz slajsera) ide neskaliran, sa uputstvom.
				$name .= '_SKALIRAJ-' . $pct;
				$z->addFile( $f['fajl'], $dir . $name . '.3mf' );
				$txt .= '  ' . $f['kom'] . ' × ' . $f['naziv'] . '  → ' . $name . '.3mf  (u slajseru skalirajte na ' . $pct . " %)\n";
				continue;
			}
			if ( $src !== $f['fajl'] ) {
				$tmp[] = $src;
			}
			$z->addFile( $src, $dir . $name . '.3mf' );
			$txt .= '  ' . $f['kom'] . ' × ' . $f['naziv'] . ( $f['velicina'] ? ', ' . $f['velicina'] . ( $vf ? ' (gotov fajl za tu veličinu)' : ' (' . $pct . ' %)' ) : '' ) . '  → ' . $name . ".3mf\n";
		}
		$nap = $o->get_customer_note();
		if ( $nap ) {
			$txt .= "\nNapomena kupca: " . $nap . "\n";
		}
		$z->addFromString( $dir . 'PORUDZBINA.txt', $txt );
	}
	$z->close();
	foreach ( $tmp as $t ) {
		wp_delete_file( $t );
	}
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $ime ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $zip_f ) );
	readfile( $zip_f ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_readfile
	wp_delete_file( $zip_f );
	exit;
}

/** Oznaka „skinuto” i beleška u porudžbini (samo prvi put). */
function bumbaru_stampa_oznaci( $o, $iid, $files ) {
	$it = $o->get_item( $iid );
	if ( ! $it || $it->get_meta( '_bu_gen_skinuto' ) ) {
		return;
	}
	$it->update_meta_data( '_bu_gen_skinuto', current_time( 'mysql' ) );
	$it->save();
	$o->add_order_note( 'Fajlovi za štampu preuzeti: ' . bumbaru_stampa_opis( $files ) . '.' );
}

/** Potrošnja filamenta za stavku sa gotovim fajlovima: svaki motiv × komada, sa skalom (jednom po stavci). */
function bumbaru_stampa_filament( $o, $iid, $files ) {
	$it = $o->get_item( $iid );
	if ( ! function_exists( 'bumbaru_fil_zapisi' ) || ! $it || $it->get_meta( '_bu_fil' ) ) {
		return;
	}
	$sve = array();
	foreach ( $files as $f ) {
		if ( empty( $f['fajl'] ) ) {
			continue;
		}
		foreach ( bumbaru_fil_3mf( $f['fajl'], ! empty( $f['skala'] ) ? $f['skala'] : 1 ) as $k => $d ) {
			if ( ! isset( $sve[ $k ] ) ) {
				$sve[ $k ] = array( 'naziv' => $d['naziv'], 'mm3' => 0, 'mm2' => 0 );
			}
			$sve[ $k ]['mm3'] += $d['mm3'] * max( 1, (int) $f['kom'] );
			$sve[ $k ]['mm2'] += $d['mm2'] * max( 1, (int) $f['kom'] );
		}
	}
	if ( $sve ) {
		bumbaru_fil_zapisi( $o->get_id(), $iid, $sve, 1, 'fajlovi za štampu' );
	}
}

// Preuzimanje: jedna stavka (stavka=), jedna porudžbina (sve stavke sa fajlovima) ili sve nove (sve=1).
add_action( 'admin_post_bumbaru_stampa_dl', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.', 403 );
	}
	check_admin_referer( 'bumbaru_stampa_dl' );
	$oid   = isset( $_GET['porudzbina'] ) ? absint( $_GET['porudzbina'] ) : 0;
	$iid   = isset( $_GET['stavka'] ) ? absint( $_GET['stavka'] ) : 0;
	$sve   = ! empty( $_GET['sve'] );
	$grupe = array();
	$orders = array();
	if ( $sve ) {
		$orders = wc_get_orders( array( 'limit' => 200, 'status' => bumbaru_gen_active_statuses(), 'orderby' => 'date', 'order' => 'ASC' ) );
	} elseif ( $oid ) {
		$orders = array_filter( array( wc_get_order( $oid ) ) );
	}
	foreach ( $orders as $o ) {
		if ( ! is_a( $o, 'WC_Order' ) ) {
			continue;
		}
		foreach ( $o->get_items() as $id => $it ) {
			if ( $iid && $id !== $iid ) {
				continue;
			}
			if ( $sve && $it->get_meta( '_bu_gen_skinuto' ) ) {
				continue;
			}
			$files = bumbaru_stampa_item_files( $it );
			if ( $files ) {
				$grupe[] = array( $o, $id, $files );
			}
		}
	}
	if ( ! $grupe ) {
		wp_die( 'Nema fajlova za štampu za ovu porudžbinu. Proverite da je paket otpremljen (Bumbaru 3D → Modeli za štampu).', 404 );
	}
	foreach ( $grupe as $g ) {
		bumbaru_stampa_oznaci( $g[0], $g[1], $g[2] );
		bumbaru_stampa_filament( $g[0], $g[1], $g[2] );
	}
	if ( function_exists( 'bumbaru_gen_flush_count' ) ) {
		bumbaru_gen_flush_count();
	}
	$ime = $sve ? 'za-stampu-' . current_time( 'Y-m-d' ) : 'porudzbina-' . $grupe[0][0]->get_order_number() . ( $iid ? '-stavka-' . $iid : '' );
	bumbaru_stampa_posalji( $grupe, $ime );
} );

// U porudžbini: dugme uz stavku sa modlicama ili gotovim proizvodom.
add_action( 'woocommerce_after_order_itemmeta', function ( $item_id, $item ) {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! is_callable( array( $item, 'get_order_id' ) ) ) {
		return;
	}
	$files = bumbaru_stampa_item_files( $item );
	if ( ! $files ) {
		return;
	}
	$sk = (string) $item->get_meta( '_bu_gen_skinuto' );
	echo '<p class="bu-gen-links" style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;align-items:center">'
		. ( $sk ? '<span style="background:#e3efe5;color:#2f5b3b;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">Fajlovi skinuti ' . esc_html( mysql2date( 'j. n. \\u H:i', $sk ) ) . '</span>' : '<span style="background:#F5C137;color:#312018;font-weight:700;font-size:11px;padding:2px 8px;border-radius:999px">Fajlovi još nisu skinuti</span>' )
		. '<a class="button button-small button-primary" href="' . esc_url( bumbaru_stampa_url( $item->get_order_id(), $item_id ) ) . '">Preuzmi fajlove za štampu</a>'
		. '<span class="description">' . esc_html( bumbaru_stampa_opis( $files ) ) . '</span></p>';
}, 21, 2 );

/* ——— Admin: Bumbaru 3D → Modeli za štampu ——— */

add_action( 'admin_menu', function () {
	add_submenu_page( 'bumbaru-3d', 'Modeli za štampu', 'Modeli za štampu', 'manage_woocommerce', 'bumbaru-modeli', 'bumbaru_page_stampa', 2 );
}, 21 );

/** Zaštita foldera: bez direktnog pristupa (Apache), prazan index.php. */
function bumbaru_stampa_zastiti( $dir ) {
	wp_mkdir_p( $dir );
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php\n// Tiho.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
}

/** Raspakuje paket (samo mapa.json, PROCITAJ.txt i .3mf u modlice/ i proizvodi/). Vraća broj fajlova ili WP_Error. */
function bumbaru_stampa_raspakuj( $zip_path ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'zip', 'Na serveru nema PHP ZipArchive.' );
	}
	$z = new ZipArchive();
	if ( true !== $z->open( $zip_path ) ) {
		return new WP_Error( 'zip', 'Fajl nije zip.' );
	}
	$dir = bumbaru_stampa_dir();
	bumbaru_stampa_zastiti( $dir );
	$n = 0;
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$name = str_replace( '\\', '/', (string) $z->getNameIndex( $i ) );
		// Paket može biti u svom folderu (bumbaru-modeli-za-stampu/…) ili bez njega.
		$rel = preg_replace( '#^[^/]*bumbaru-modeli[^/]*/#', '', $name );
		if ( false !== strpos( $rel, '..' ) || '/' === substr( $rel, -1 ) ) {
			continue;
		}
		$ok = in_array( $rel, array( 'mapa.json', 'PROCITAJ.txt' ), true )
			|| preg_match( '#^(modlice|proizvodi)/[a-z0-9/_\-]+\.3mf$#', $rel );
		if ( ! $ok ) {
			continue;
		}
		$to = $dir . '/' . $rel;
		wp_mkdir_p( dirname( $to ) );
		$data = $z->getFromIndex( $i );
		if ( false === $data ) {
			continue;
		}
		file_put_contents( $to, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$n++;
	}
	$z->close();
	if ( ! $n ) {
		return new WP_Error( 'zip', 'U zip-u nema fajlova iz Bumbaru paketa (mapa.json, modlice/, proizvodi/).' );
	}
	if ( ! file_exists( $dir . '/mapa.json' ) ) {
		return new WP_Error( 'zip', 'Fajlovi su raspakovani, ali nedostaje mapa.json. Otpremite i deo paketa sa mapa.json.' );
	}
	return $n;
}

add_action( 'admin_post_bumbaru_stampa_upload', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.', 403 );
	}
	check_admin_referer( 'bumbaru_stampa_upload' );
	$msg = '';
	if ( ! empty( $_FILES['paket']['tmp_name'] ) && is_uploaded_file( $_FILES['paket']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$r   = bumbaru_stampa_raspakuj( $_FILES['paket']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$msg = is_wp_error( $r ) ? 'greska:' . $r->get_error_message() : 'ok:' . $r;
	} elseif ( ! empty( $_FILES['paket']['error'] ) ) {
		$msg = 'greska:Otpremanje nije uspelo (kod ' . (int) $_FILES['paket']['error'] . '). Ako je zip veći od dozvoljenog na serveru (' . size_format( wp_max_upload_size() ) . '), otpremite ga u delovima.';
	}
	set_transient( 'bumbaru_stampa_msg', $msg, 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bumbaru-modeli' ) );
	exit;
} );

// Zamena jednog motiva: novi 3MF iz slajsera ili Fusion-a (ne skalira se; u PORUDZBINA.txt piše skala za slajser).
add_action( 'admin_post_bumbaru_stampa_zameni', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nemate dozvolu.', 403 );
	}
	check_admin_referer( 'bumbaru_stampa_zameni' );
	$id  = isset( $_POST['motiv'] ) ? sanitize_key( wp_unslash( $_POST['motiv'] ) ) : '';
	$msg = 'greska:Izaberite 3MF fajl.';
	if ( $id && ! empty( $_FILES['fajl']['tmp_name'] ) && is_uploaded_file( $_FILES['fajl']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$dir = bumbaru_stampa_dir();
		bumbaru_stampa_zastiti( $dir );
		wp_mkdir_p( $dir . '/zamene' );
		$rel = 'zamene/' . $id . '.3mf';
		move_uploaded_file( $_FILES['fajl']['tmp_name'], $dir . '/' . $rel ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$z          = (array) get_option( 'bumbaru_stampa_zamene', array() );
		$z[ $id ]   = $rel;
		update_option( 'bumbaru_stampa_zamene', $z, false );
		$msg = 'ok:zamenjen ' . $id;
	}
	set_transient( 'bumbaru_stampa_msg', $msg, 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bumbaru-modeli' ) );
	exit;
} );

function bumbaru_page_stampa() {
	bumbaru_admin_head( 'Modeli za štampu', 'Gotovi 3MF fajlovi modlica i proizvoda. Uz svaku porudžbinu sa modlicama (i u Generator modela → Za štampu) jedno dugme skine zip sa tačnim fajlovima: izabrani motivi, broj komada i veličina iz porudžbine (velika 100 %, srednja 80 %, mala 65 %).' );
	$msg = (string) get_transient( 'bumbaru_stampa_msg' );
	if ( $msg ) {
		delete_transient( 'bumbaru_stampa_msg' );
		$ok = 0 === strpos( $msg, 'ok:' );
		echo '<div class="notice notice-' . ( $ok ? 'success' : 'error' ) . '"><p>' . esc_html( $ok ? 'Gotovo (' . substr( $msg, 3 ) . ').' : substr( $msg, 7 ) ) . '</p></div>';
	}
	$mapa = bumbaru_stampa_mapa();
	$ima  = file_exists( bumbaru_stampa_dir() . '/mapa.json' );
	?>
	<div class="bu-card" style="max-width:980px">
		<h2>Paket fajlova</h2>
		<p><?php echo $ima ? 'Paket je otpremljen. Novi paket zamenjuje fajlove sa istim imenom.' : '<strong>Paket još nije otpremljen.</strong> Otpremite bumbaru-modeli-za-stampu.zip.'; // phpcs:ignore ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="bumbaru_stampa_upload" />
			<?php wp_nonce_field( 'bumbaru_stampa_upload' ); ?>
			<input type="file" name="paket" accept=".zip" required />
			<button class="button button-primary">Otpremi paket</button>
			<span class="description">Najveći fajl na ovom serveru: <?php echo esc_html( size_format( wp_max_upload_size() ) ); ?>.</span>
		</form>
	</div>
	<?php
	if ( ! $ima ) {
		echo '</div>';
		return;
	}
	// Proizvodi u mapi (koji postoje na sajtu) i motivi koje kupac može da izabere, a nemaju fajl.
	$redovi = array();
	foreach ( $mapa['proizvodi'] as $slug => $pr ) {
		if ( '_' === substr( $slug, 0, 1 ) || ! is_array( $pr ) ) {
			continue;
		}
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$ids  = array();
		$v    = isset( $pr['vrsta'] ) ? $pr['vrsta'] : '';
		if ( 'jedna' === $v ) {
			$ids = array( $pr['motiv'] );
		} elseif ( in_array( $v, array( 'motivi', 'sastav' ), true ) ) {
			$ids = array_values( (array) $pr['motivi'] );
			if ( $post && function_exists( 'bumbaru_config' ) ) {
				$cfg = bumbaru_config( wc_get_product( $post->ID ) );
				if ( 'motivi' === $v && ! empty( $cfg['motivi']['lista'] ) ) {
					$ids = array();
					foreach ( $cfg['motivi']['lista'] as $m ) {
						$ids[] = isset( $pr['motivi'][ $m['id'] ] ) ? $pr['motivi'][ $m['id'] ] : $m['id'];
					}
				}
				if ( 'sastav' === $v && ! empty( $cfg['sastav']['medaljon'] ) ) {
					$md  = $cfg['sastav']['medaljon'];
					$ids = array_merge( array( isset( $pr['motivi'][ $md ] ) ? $pr['motivi'][ $md ] : $md ), array_diff( $ids, array( 'sv-nikola', 'sv-georgije', 'arh-mihailo', 'sv-jovan', 'sv-dimitrije', 'sv-sava' ) ) );
				}
			}
		}
		$redovi[] = array( $slug, $post, $v, array_values( array_unique( $ids ) ), $pr );
	}
	?>
	<div class="bu-card" style="max-width:980px">
		<h2>Proizvodi i fajlovi</h2>
		<table class="widefat striped">
			<thead><tr><th>Proizvod</th><th>Motivi i fajlovi</th></tr></thead>
			<tbody>
			<?php foreach ( $redovi as $r ) : list( $slug, $post, $v, $ids, $pr ) = $r; ?>
				<tr>
					<td><strong><?php echo esc_html( $post ? get_the_title( $post ) : ( isset( $pr['naziv'] ) ? $pr['naziv'] : $slug ) ); ?></strong><br /><code><?php echo esc_html( $slug ); ?></code><?php echo $post ? ' · ' . esc_html( get_post_status_object( get_post_status( $post ) )->label ) : ' · <em>nije na sajtu</em>'; // phpcs:ignore ?></td>
					<td>
					<?php
					if ( 'gotov' === $v ) {
						$f = bumbaru_stampa_path( $pr['fajl'] );
						echo $f ? esc_html( basename( $f ) . ' · ' . size_format( filesize( $f ) ) ) : '<span style="color:#b32d2e;font-weight:600">nema fajla</span>'; // phpcs:ignore
					} else {
						$parts = array();
						foreach ( $ids as $id ) {
							$m  = isset( $mapa['motivi'][ $id ] ) ? $mapa['motivi'][ $id ] : null;
							$fl = $m ? ( ! empty( $m['po_velicini'] ) ? reset( $m['po_velicini'] ) : ( isset( $m['fajl'] ) ? $m['fajl'] : '' ) ) : '';
							$ok = $fl && bumbaru_stampa_path( $fl );
							$parts[] = $ok ? esc_html( $m['naziv'] ) . ( ! empty( $m['zamenjen'] ) ? ' <em>(zamenjen)</em>' : '' ) : '<span style="color:#b32d2e;font-weight:600">' . esc_html( $m ? $m['naziv'] : $id ) . ': nema fajla</span>';
						}
						echo implode( ', ', $parts ); // phpcs:ignore
					}
					?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="bu-card" style="max-width:980px">
		<h2>Zameni jedan motiv</h2>
		<p class="description">Novi 3MF za jedan motiv (npr. ispravljen pečat). Ostali fajlovi ostaju. Zamenjeni fajl se ne skalira automatski: u PORUDZBINA.txt piše na koliko % da ga skalirate u slajseru.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="bumbaru_stampa_zameni" />
			<?php wp_nonce_field( 'bumbaru_stampa_zameni' ); ?>
			<select name="motiv" required>
				<option value="">Motiv…</option>
				<?php foreach ( $mapa['motivi'] as $id => $m ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $m['naziv'] . ' (' . $id . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="file" name="fajl" accept=".3mf" required />
			<button class="button">Zameni</button>
		</form>
	</div>
	</div>
	<?php
}
