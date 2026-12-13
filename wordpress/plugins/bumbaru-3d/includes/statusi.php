<?php
/**
 * Statusi porudžbina za radionicu (2.7.3, kao u 2.6.7): Čeka potvrdu → U izradi → Štampa se → Čeka kurira → Poslata
 * (pa Završeno kad stigne). Uz Štampa se, Čeka kurira i Poslata kupac dobija mejl sa trakom napretka (statusi-mail.php).
 *
 * Statusi su sada deo plugina, pa ne nestaju pri otpremanju nove verzije. Ako u bazi postoje porudžbine
 * sa nekim drugim statusom koji WooCommerce ne poznaje (npr. iz ranije izmene na serveru), on se takođe
 * prijavi, sa imenom iz adrese statusa, da se te porudžbine vide u spisku i mogu prebaciti.
 */

defined( 'ABSPATH' ) || exit;

/** Bumbaru statusi: slug (bez wc-) => [naziv, boja pozadine, boja teksta]. */
function bumbaru_statusi() {
	return array(
		'stampa-se'    => array( 'Štampa se', '#F5C137', '#312018' ),
		'ceka-kurira'  => array( 'Čeka kurira', '#E9DCC9', '#5A4A3E' ),
		'poslata'      => array( 'Poslata', '#D7E8F5', '#1D4F73' ),
	);
}

/** Statusi koji postoje u bazi, a niko ih ne prijavljuje (keš 1 h). */
function bumbaru_statusi_nepoznati() {
	$c = get_transient( 'bumbaru_statusi_baza' );
	if ( false === $c ) {
		global $wpdb;
		$c   = array();
		$t   = $wpdb->prefix . 'wc_orders';
		$ima = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$s1  = $ima ? (array) $wpdb->get_col( "SELECT DISTINCT status FROM {$t}" ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$s2  = (array) $wpdb->get_col( "SELECT DISTINCT post_status FROM {$wpdb->posts} WHERE post_type = 'shop_order'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( array_unique( array_merge( $s1, $s2 ) ) as $s ) {
			if ( is_string( $s ) && 0 === strpos( $s, 'wc-' ) ) {
				$c[] = $s;
			}
		}
		set_transient( 'bumbaru_statusi_baza', $c, HOUR_IN_SECONDS );
	}
	return $c;
}

add_action( 'init', function () {
	foreach ( bumbaru_statusi() as $slug => $s ) {
		register_post_status( 'wc-' . $slug, array(
			'label'                     => $s[0],
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: broj porudžbina */
			'label_count'               => _n_noop( $s[0] . ' <span class="count">(%s)</span>', $s[0] . ' <span class="count">(%s)</span>' ),
		) );
	}
}, 9 );

add_filter( 'wc_order_statuses', function ( $statusi ) {
	$novi = array();
	// Nazivi kao ranije: „Čeka potvrdu” (pouzeće, još nije potvrđena) i „U izradi” (potvrđena).
	if ( isset( $statusi['wc-pending'] ) ) {
		$statusi['wc-pending'] = 'Čeka potvrdu';
	}
	if ( isset( $statusi['wc-processing'] ) ) {
		$statusi['wc-processing'] = 'U izradi';
	}
	foreach ( $statusi as $k => $v ) {
		$novi[ $k ] = $v;
		if ( 'wc-processing' === $k ) {
			foreach ( bumbaru_statusi() as $slug => $s ) {
				$novi[ 'wc-' . $slug ] = $s[0];
			}
		}
	}
	foreach ( bumbaru_statusi() as $slug => $s ) {
		if ( ! isset( $novi[ 'wc-' . $slug ] ) ) {
			$novi[ 'wc-' . $slug ] = $s[0];
		}
	}
	// Porudžbine sa statusom koji niko ne prijavljuje se inače ne vide nigde u adminu.
	foreach ( bumbaru_statusi_nepoznati() as $s ) {
		if ( ! isset( $novi[ $s ] ) && ! in_array( $s, array( 'wc-checkout-draft' ), true ) ) {
			$novi[ $s ] = ucfirst( str_replace( '-', ' ', substr( $s, 3 ) ) );
		}
	}
	return $novi;
} );

// Nepoznati statusi iz baze: prijava da se porudžbine vide u spisku.
add_action( 'init', function () {
	$poznati = array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed', 'wc-checkout-draft' );
	foreach ( bumbaru_statusi_nepoznati() as $s ) {
		if ( in_array( $s, $poznati, true ) || isset( bumbaru_statusi()[ substr( $s, 3 ) ] ) || get_post_status_object( $s ) ) {
			continue;
		}
		$l = ucfirst( str_replace( '-', ' ', substr( $s, 3 ) ) );
		register_post_status( $s, array(
			'label'                     => $l,
			'public'                    => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			'label_count'               => _n_noop( $l . ' <span class="count">(%s)</span>', $l . ' <span class="count">(%s)</span>' ),
		) );
	}
}, 20 );

add_action( 'woocommerce_order_status_changed', function () {
	delete_transient( 'bumbaru_statusi_baza' );
} );

// Porudžbine u ovim statusima se mogu menjati i računaju se kao plaćene (pouzeće se naplaćuje na isporuci).
add_filter( 'wc_order_is_editable', function ( $ok, $order ) {
	return $ok || $order->has_status( array( 'stampa-se' ) );
}, 10, 2 );
add_filter( 'woocommerce_order_is_paid_statuses', function ( $s ) {
	return array_merge( $s, array( 'poslata' ) );
} );

// Grupne akcije u spisku porudžbina (stari i novi spisak, HPOS).
foreach ( array( 'bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders' ) as $bumbaru_h ) {
	add_filter( $bumbaru_h, function ( $a ) {
		foreach ( bumbaru_statusi() as $slug => $s ) {
			$a[ 'mark_' . $slug ] = 'Promeni status na „' . mb_strtolower( $s[0], 'UTF-8' ) . '”';
		}
		return $a;
	}, 30 );
}

// Boje oznaka statusa u spisku porudžbina.
add_action( 'admin_head', function () {
	$scr = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $scr || ! in_array( $scr->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders', 'shop_order' ), true ) ) {
		return;
	}
	echo '<style>';
	foreach ( bumbaru_statusi() as $slug => $s ) {
		echo '.order-status.status-' . esc_attr( $slug ) . '{background:' . esc_attr( $s[1] ) . ';color:' . esc_attr( $s[2] ) . '}';
	}
	echo '</style>';
} );

// Mejlovi kupcu za Štampa se, Čeka kurira i Poslata (WooCommerce → Podešavanja → E-pošta, mogu da se isključe).
add_filter( 'woocommerce_email_actions', function ( $a ) {
	foreach ( array_keys( bumbaru_statusi() ) as $slug ) {
		$a[] = 'woocommerce_order_status_' . $slug;
	}
	return $a;
} );
add_filter( 'woocommerce_email_classes', function ( $c ) {
	require_once __DIR__ . '/statusi-mail.php';
	foreach ( bumbaru_statusi_mejlovi() as $slug => $m ) {
		$c[ 'Bumbaru_Status_' . str_replace( '-', '_', $slug ) ] = new Bumbaru_Email_Status( $slug, $m );
	}
	return $c;
} );
