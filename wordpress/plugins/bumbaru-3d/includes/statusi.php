<?php
/**
 * Statusi porudžbine za kupca (2.6.6): Potvrđena → Štampa se → Čeka kurira → Poslata.
 *
 * – Četiri nova statusa uz WooCommerce-ove (Na čekanju, U obradi, Završena, Otkazana…).
 * – Za svaki status kupac dobija mejl (WooCommerce → Podešavanja → Mejlovi, može da se isključi ili promeni tekst).
 * – U mejlu i u nalogu kupca (pregled porudžbine) je traka sa koracima: gde je porudžbina sada.
 * – Uz „Poslata” može da se upiše broj pošiljke (Post Express); kupac ga dobija u mejlu i vidi u nalogu.
 * – Porudžbine „Potvrđena” i „Štampa se” su i dalje u generatoru u „Za štampu”.
 */

defined( 'ABSPATH' ) || exit;

/** Novi statusi: slug (bez wc-) → naziv, naslov i tekst mejla, boja oznake u adminu. */
function bumbaru_statusi() {
	return array(
		'potvrdjena'  => array(
			'naziv'  => 'Potvrđena',
			'opis'   => 'Videli smo porudžbinu i potvrdili je',
			'tema'   => 'Potvrdili smo vašu porudžbinu #{order_number}',
			'naslov' => 'Porudžbina je potvrđena',
			'tekst'  => 'Videli smo vašu porudžbinu i sve je u redu. Uskoro počinjemo izradu. Ako ima ime, još jednom ga proveravamo pre štampe.',
			'boja'   => array( '#DDEEF7', '#1F4E6B' ),
		),
		'stampa'      => array(
			'naziv'  => 'Štampa se',
			'opis'   => 'Porudžbina je na 3D štampaču',
			'tema'   => 'Vaša porudžbina #{order_number} se štampa',
			'naslov' => 'Vaši pokloni se štampaju',
			'tekst'  => 'Porudžbina je na 3D štampaču. Štampa obično traje nekoliko sati, a veće porudžbine se štampaju preko noći. Javićemo vam kad bude spakovana.',
			'boja'   => array( '#FFE7A3', '#6B4E00' ),
		),
		'ceka-kurira' => array(
			'naziv'  => 'Čeka kurira',
			'opis'   => 'Paket je spakovan, kurir dolazi po njega',
			'tema'   => 'Porudžbina #{order_number} je spakovana',
			'naslov' => 'Paket je spreman',
			'tekst'  => 'Spakovali smo vašu porudžbinu i zakazali slanje. Kurir Post Express-a dolazi po paket, obično sledećeg radnog dana.',
			'boja'   => array( '#F3E3FA', '#5B2A73' ),
		),
		'poslata'     => array(
			'naziv'  => 'Poslata',
			'opis'   => 'Paket je poslat, čeka da ga preuzmete',
			'tema'   => 'Porudžbina #{order_number} je na putu',
			'naslov' => 'Paket je na putu',
			'tekst'  => 'Poslali smo vašu porudžbinu Post Express-om. Stiže za 1–2 radna dana. Plaćate kuriru kad preuzmete paket.',
			'boja'   => array( '#DDF0D0', '#335A22' ),
		),
	);
}

/** Koraci za kupca (traka u mejlu i nalogu) i na kom je koraku status porudžbine (0–4, -1 = otkazana i sl.). */
function bumbaru_status_koraci() {
	return array( 'Primljena', 'Potvrđena', 'Štampa se', 'Čeka kurira', 'Poslata' );
}
function bumbaru_status_korak( $status ) {
	$map = array(
		'pending'     => 0,
		'on-hold'     => 0,
		'processing'  => 0,
		'potvrdjena'  => 1,
		'stampa'      => 2,
		'ceka-kurira' => 3,
		'poslata'     => 4,
		'completed'   => 5,
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : -1;
}

add_action( 'init', function () {
	foreach ( bumbaru_statusi() as $slug => $s ) {
		register_post_status( 'wc-' . $slug, array(
			'label'                     => $s['naziv'],
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: broj porudžbina */
			'label_count'               => _n_noop( $s['naziv'] . ' <span class="count">(%s)</span>', $s['naziv'] . ' <span class="count">(%s)</span>' ), // phpcs:ignore
		) );
	}
} );

// Redosled u listi statusa: posle „U obradi”.
add_filter( 'wc_order_statuses', function ( $st ) {
	$novi = array();
	foreach ( bumbaru_statusi() as $slug => $s ) {
		$novi[ 'wc-' . $slug ] = $s['naziv'];
	}
	$out = array();
	foreach ( $st as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'wc-processing' === $k ) {
			$out = array_merge( $out, $novi );
			$novi = array();
		}
	}
	return array_merge( $out, $novi );
} );

// Generator: potvrđene i one koje se štampaju su i dalje „Za štampu”.
add_filter( 'bumbaru_gen_active_statuses', function ( $s ) {
	return array_values( array_unique( array_merge( $s, array( 'potvrdjena', 'stampa' ) ) ) );
} );

// Izveštaji WooCommerce-a broje i nove statuse.
add_filter( 'woocommerce_reports_order_statuses', function ( $s ) {
	return is_array( $s ) ? array_values( array_unique( array_merge( $s, array_keys( bumbaru_statusi() ) ) ) ) : $s;
} );

// Grupna promena statusa u listi porudžbina („Promeni status u …”); WooCommerce sam obradi mark_*.
$bumbaru_bulk = function ( $a ) {
	foreach ( bumbaru_statusi() as $slug => $s ) {
		$a[ 'mark_' . $slug ] = 'Promeni status u „' . $s['naziv'] . '”';
	}
	return $a;
};
add_filter( 'bulk_actions-edit-shop_order', $bumbaru_bulk, 20 );
add_filter( 'bulk_actions-woocommerce_page_wc-orders', $bumbaru_bulk, 20 );
unset( $bumbaru_bulk );

// Boje oznaka statusa u listi porudžbina.
add_action( 'admin_head', function () {
	$css = '';
	foreach ( bumbaru_statusi() as $slug => $s ) {
		$css .= '.order-status.status-' . $slug . '{background:' . $s['boja'][0] . ';color:' . $s['boja'][1] . '}';
	}
	echo '<style>' . $css . '</style>'; // phpcs:ignore
} );

// Mejlovi: WooCommerce šalje mejl kad porudžbina pređe u novi status (akcija ide kroz red mejlova).
add_filter( 'woocommerce_email_actions', function ( $a ) {
	foreach ( array_keys( bumbaru_statusi() ) as $slug ) {
		$a[] = 'woocommerce_order_status_' . $slug;
	}
	return $a;
} );

add_filter( 'woocommerce_email_classes', function ( $emails ) {
	if ( ! class_exists( 'WC_Email' ) ) {
		return $emails;
	}
	if ( ! class_exists( 'Bumbaru_Status_Email' ) ) {
		require_once BUMBARU3D_DIR . 'includes/statusi-email.php';
	}
	foreach ( bumbaru_statusi() as $slug => $s ) {
		$emails[ 'Bumbaru_Status_' . $slug ] = new Bumbaru_Status_Email( $slug, $s );
	}
	return $emails;
} );

/* ——— Broj pošiljke (Post Express) ——— */

function bumbaru_posiljka( $order ) {
	return $order ? trim( (string) $order->get_meta( '_bu_posiljka' ) ) : '';
}

add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	echo '<p class="form-field form-field-wide"><label for="bu_posiljka">Broj pošiljke (Post Express)</label>'
		. '<input type="text" id="bu_posiljka" name="bu_posiljka" value="' . esc_attr( bumbaru_posiljka( $order ) ) . '" placeholder="npr. PE123456789RS" style="width:100%" />'
		. '<span class="description">Upišite pre nego što status postavite na „Poslata”, pa ga kupac dobije u mejlu.</span></p>';
} );

// Upiše broj pre promene statusa (WooCommerce menja status posle ove akcije), pa je broj već u mejlu „Poslata”.
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	if ( ! isset( $_POST['bu_posiljka'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$order->update_meta_data( '_bu_posiljka', sanitize_text_field( wp_unslash( $_POST['bu_posiljka'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$order->save_meta_data();
}, 5 );

/** Traka sa koracima (HTML za mejl: tabele i inline stilovi; radi i u Gmail-u i Outlook-u). */
function bumbaru_status_traka_mail( $order ) {
	$k = bumbaru_status_korak( $order->get_status() );
	if ( $k < 0 ) {
		return '';
	}
	$c   = bumbaru_mail_colors();
	$out = '<table class="bu-mail-track" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:4px 0 24px;border-collapse:separate;border-spacing:0;table-layout:fixed;"><tr>';
	foreach ( bumbaru_status_koraci() as $i => $naziv ) {
		$gotovo = $i <= $k;
		$sad    = $i === $k;
		$out   .= '<td valign="top" align="center" style="padding:0 2px;text-align:center;">'
			. '<div style="height:8px;border-radius:4px;background-color:' . ( $gotovo ? $c['leaf'] : $c['line'] ) . ';margin:0 0 8px;font-size:0;line-height:0;">&nbsp;</div>'
			. '<div style="display:inline-block;width:26px;height:26px;line-height:26px;border-radius:13px;border:2px solid ' . $c['ink'] . ';background-color:' . ( $sad ? $c['honey'] : ( $gotovo ? $c['lsoft'] : '#ffffff' ) ) . ';font-size:13px;font-weight:800;color:' . $c['ink'] . ';">' . ( $gotovo && ! $sad ? '✓' : ( $i + 1 ) ) . '</div>'
			. '<div style="margin-top:6px;font-size:12px;line-height:1.3;font-weight:' . ( $sad ? '800' : '600' ) . ';color:' . ( $gotovo ? $c['ink'] : $c['muted'] ) . ';word-break:break-word;">' . esc_html( $naziv ) . '</div></td>';
	}
	return $out . '</tr></table>';
}

/** Traka sa koracima u nalogu kupca (pregled porudžbine). */
add_action( 'woocommerce_view_order', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$k = bumbaru_status_korak( $order->get_status() );
	if ( $k < 0 ) {
		return;
	}
	$st  = bumbaru_statusi();
	$s   = $order->get_status();
	echo '<section class="bu-track" aria-label="Gde je porudžbina"><ol>';
	foreach ( bumbaru_status_koraci() as $i => $naziv ) {
		$cls = $i < $k ? 'done' : ( $i === $k ? 'now' : '' );
		echo '<li class="' . esc_attr( $cls ) . '"' . ( $i === $k ? ' aria-current="step"' : '' ) . '><span class="n">' . ( $i < $k || 5 === $k ? '✓' : ( $i + 1 ) ) . '</span><span class="t">' . esc_html( $naziv ) . '</span></li>';
	}
	echo '</ol>';
	if ( isset( $st[ $s ] ) ) {
		echo '<p class="bu-track-txt"><strong>' . esc_html( $st[ $s ]['naslov'] ) . '.</strong> ' . esc_html( $st[ $s ]['tekst'] ) . '</p>';
	}
	$br = bumbaru_posiljka( $order );
	if ( $br ) {
		echo '<p class="bu-track-txt">Broj pošiljke: <strong>' . esc_html( $br ) . '</strong> · <a href="https://www.posta.rs/lat/alati/pracenje-posiljke.aspx" target="_blank" rel="noopener">pratite paket na posta.rs</a></p>';
	}
	echo '</section>';
}, 5 );

add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	echo '<style>
.bu-track{margin:0 0 24px;padding:16px;border:2px solid var(--ink,#312018);border-radius:20px;background:#fff}
.bu-track ol{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;margin:0;padding:0;list-style:none}
.bu-track li{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;font-size:13px;line-height:1.25;color:var(--ink-muted,#4E3E33);border-top:6px solid var(--line,#E3D7C5);padding-top:10px;border-radius:3px}
.bu-track li.done,.bu-track li.now{border-top-color:var(--leaf,#335A22);color:var(--ink,#312018)}
.bu-track li.now{font-weight:800}
.bu-track .n{width:30px;height:30px;border-radius:50%;border:2px solid var(--ink,#312018);display:inline-flex;align-items:center;justify-content:center;font-weight:800;background:#fff}
.bu-track li.done .n{background:#DDF0D0}
.bu-track li.now .n{background:var(--honey,#F5C137)}
.bu-track-txt{margin:14px 0 0}
@media (max-width:420px){.bu-track li{font-size:11px}.bu-track .n{width:26px;height:26px}}
</style>';
} );
