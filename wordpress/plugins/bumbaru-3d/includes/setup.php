<?php
/**
 * Podešavanje prodavnice jednim klikom:
 * dinari, Srbija, plaćanje pouzećem, Post Express (besplatno od 2.500 din), stranice i linkovi kao na Astro sajtu.
 */

defined( 'ABSPATH' ) || exit;

/** Napravi ili pronađi stranicu; vraća ID. */
function bumbaru_ensure_page( $slug, $title, $content = '', $reuse_id = 0 ) {
	$page = $reuse_id ? get_post( $reuse_id ) : null;
	if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
		$page = get_page_by_path( $slug );
	}
	$data = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => $content,
	);
	if ( $page ) {
		$data['ID'] = $page->ID;
		// Postojeći tekst stranice se ne briše (osim za korpu i plaćanje, gde mora da stoji šifra obrasca).
		if ( '' === $content ) {
			unset( $data['post_content'] );
		}
		wp_update_post( $data );
		return (int) $page->ID;
	}
	return (int) wp_insert_post( $data );
}

/**
 * Glavno podešavanje. $opts: switch_theme (bool).
 * Vraća spisak urađenog (za prikaz u administraciji).
 */
function bumbaru_setup_store( $opts = array() ) {
	$done = array();
	if ( ! class_exists( 'WooCommerce' ) ) {
		return array( 'WooCommerce nije aktivan.' );
	}

	// Valuta, zemlja, format cene („1.590 din”).
	$set = array(
		'woocommerce_currency'                      => 'RSD',
		'woocommerce_currency_pos'                  => 'right_space',
		'woocommerce_price_thousand_sep'            => '.',
		'woocommerce_price_decimal_sep'             => ',',
		'woocommerce_price_num_decimals'            => '0',
		'woocommerce_default_country'               => 'RS',
		'woocommerce_store_city'                    => 'Leskovac',
		'woocommerce_store_postcode'                => '16000',
		'woocommerce_allowed_countries'             => 'specific',
		'woocommerce_specific_allowed_countries'    => array( 'RS' ),
		'woocommerce_ship_to_countries'             => '',
		'woocommerce_ship_to_destination'           => 'billing',
		'woocommerce_calc_taxes'                    => 'no',
		'woocommerce_enable_coupons'                => 'no',
		'woocommerce_enable_guest_checkout'         => 'yes',
		'woocommerce_cart_redirect_after_add'       => 'no',
		'woocommerce_enable_ajax_add_to_cart'       => 'yes',
		'woocommerce_enable_shipping_calc'          => 'no',
		'woocommerce_shipping_cost_requires_address' => 'no',
		'woocommerce_coming_soon'                   => 'no',
		'woocommerce_store_pages_only'              => 'no',
		'woocommerce_email_from_name'               => 'Bumbaru',
		'woocommerce_weight_unit'                   => 'g',
		'woocommerce_dimension_unit'                => 'cm',
		'woocommerce_checkout_privacy_policy_text'  => 'Podatke iz porudžbine koristimo samo za izradu i dostavu paketa, kako piše u [privacy_policy].',
		'woocommerce_registration_privacy_policy_text' => '',
		'woocommerce_checkout_phone_field'          => 'required',
		'woocommerce_feature_order_attribution_enabled' => 'no',
		'woocommerce_allow_tracking'                => 'no',
		'woocommerce_checkout_company_field'        => 'hidden',
		'woocommerce_checkout_address_2_field'      => 'optional',
		'timezone_string'                           => 'Europe/Belgrade',
		'date_format'                               => 'j. n. Y.',
		'time_format'                               => 'H:i',
		'start_of_week'                             => 1,
		'blogname'                                  => 'Bumbaru',
		'blogdescription'                           => 'Ukrasi za jelku sa imenom i 3D štampa po meri',
	);
	foreach ( $set as $k => $v ) {
		update_option( $k, $v );
	}
	$done[] = 'Valuta: dinar (1.590 din), prodaja samo u Srbiji, bez kupona; kupovina i bez naloga.';

	// Plaćanje pouzećem (jedini način plaćanja).
	update_option( 'woocommerce_cod_settings', array(
		'enabled'            => 'yes',
		'title'              => 'Plaćanje pouzećem',
		'description'        => 'Plaćate gotovinom kuriru kad paket stigne.',
		'instructions'       => 'Plaćate pouzećem: gotovinom kuriru kad paket stigne. Javljamo vam se kad paket krene.',
		'enable_for_methods' => array(),
		'enable_for_virtual' => 'yes',
	) );
	foreach ( array( 'bacs', 'cheque', 'paypal' ) as $g ) {
		$s = get_option( 'woocommerce_' . $g . '_settings', array() );
		if ( ! is_array( $s ) ) {
			$s = array();
		}
		$s['enabled'] = 'no';
		update_option( 'woocommerce_' . $g . '_settings', $s );
	}
	$order = array( 'cod' => 0, 'bacs' => 1, 'cheque' => 2 );
	update_option( 'woocommerce_gateway_order', $order );
	$done[] = 'Plaćanje: pouzećem (ostali načini isključeni).';

	// Dostava: zona Srbija. Od 2.000 din besplatna Post Express, ispod toga kupac plaća kuriru po cenovniku pošte.
	$zone = null;
	foreach ( WC_Shipping_Zones::get_zones() as $z ) {
		if ( 'Srbija' === $z['zone_name'] ) {
			$zone = new WC_Shipping_Zone( $z['id'] );
			break;
		}
	}
	if ( ! $zone ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Srbija' );
		$zone->set_zone_order( 0 );
		$zone->save();
	}
	$zone->set_locations( array( array( 'code' => 'RS', 'type' => 'country' ) ) );
	$zone->save();
	$free = 0;
	$paid = 0;
	foreach ( $zone->get_shipping_methods() as $m ) {
		if ( 'free_shipping' === $m->id ) {
			$free = $m->get_instance_id();
		}
		if ( 'flat_rate' === $m->id ) {
			$paid = $m->get_instance_id();
		}
	}
	if ( ! $free ) {
		$free = $zone->add_shipping_method( 'free_shipping' );
	}
	if ( ! $paid ) {
		$paid = $zone->add_shipping_method( 'flat_rate' );
	}
	$min = (int) get_option( 'bumbaru_free_ship_min', 2500 );
	if ( $free ) {
		$old = (array) get_option( 'woocommerce_free_shipping_' . $free . '_settings', array() );
		// Iznos koji ste sami promenili u WooCommerce → Dostava ostaje.
		$keep = isset( $old['requires'] ) && 'min_amount' === $old['requires'] && (float) $old['min_amount'] > 0;
		update_option( 'woocommerce_free_shipping_' . $free . '_settings', array(
			'title'            => 'Post Express – besplatna dostava',
			'requires'         => 'min_amount',
			'min_amount'       => $keep ? $old['min_amount'] : (string) $min,
			'ignore_discounts' => 'no',
		) );
	}
	if ( $paid ) {
		update_option( 'woocommerce_flat_rate_' . $paid . '_settings', array(
			'title'      => BUMBARU_PAID_SHIP_TITLE,
			'tax_status' => 'none',
			'cost'       => '0',
		) );
	}
	WC_Cache_Helper::get_transient_version( 'shipping', true );
	$done[] = 'Dostava: zona „Srbija”, Post Express, besplatna od ' . bumbaru_free_ship_label() . '; ispod toga kupac plaća kuriru po cenovniku pošte.';

	// Stranice (iste adrese kao na Astro sajtu) i WooCommerce stranice.
	$home    = bumbaru_ensure_page( 'pocetna', 'Početna' );
	$shop    = bumbaru_ensure_page( 'katalog', 'Katalog', '', (int) get_option( 'woocommerce_shop_page_id' ) );
	$cart    = bumbaru_ensure_page( 'korpa', 'Korpa', '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->', (int) get_option( 'woocommerce_cart_page_id' ) );
	$check   = bumbaru_ensure_page( 'placanje', 'Plaćanje', '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->', (int) get_option( 'woocommerce_checkout_page_id' ) );
	$pomeri  = bumbaru_ensure_page( 'po-meri', 'Po meri' );
	$pomoc   = bumbaru_ensure_page( 'pomoc', 'Pomoć' );
	$privacy = bumbaru_ensure_page( 'politika-privatnosti', 'Politika privatnosti', '', (int) get_option( 'wp_page_for_privacy_policy' ) );
	$search  = bumbaru_ensure_page( 'pretraga', 'Pretraga' );
	bumbaru_ensure_new_pages();
	$done  = array_merge( $done, bumbaru_setup_account() );
	update_option( 'woocommerce_shop_page_id', $shop );
	update_option( 'woocommerce_cart_page_id', $cart );
	update_option( 'woocommerce_checkout_page_id', $check );
	update_option( 'wp_page_for_privacy_policy', $privacy );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	// Tekst politike privatnosti je u temi; prazna stranica prikazuje taj tekst.
	$pp = get_post( $privacy );
	if ( $pp && false !== strpos( $pp->post_content, 'wp:heading' ) && false !== strpos( $pp->post_content, 'Suggested text' ) ) {
		wp_update_post( array( 'ID' => $privacy, 'post_content' => '' ) );
	}
	// Stara podrazumevana strana „Sample Page” i „Hello world” nisu potrebne.
	foreach ( array( 'sample-page', 'primer-stranice' ) as $s ) {
		$p = get_page_by_path( $s );
		if ( $p ) {
			wp_trash_post( $p->ID );
		}
	}
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello ) {
		wp_trash_post( $hello->ID );
	}
	$done[] = 'Stranice: Početna, Katalog (/katalog/), Korpa (/korpa/), Plaćanje (/placanje/), Po meri, Pomoć, Politika privatnosti, Pretraga, Akcija, Nađi poklon, Moj nalog (/moj-nalog/).';

	// Linkovi kao na Astro sajtu: /proizvod/<naziv>/ i /katalog/<kategorija>/.
	update_option( 'permalink_structure', '/%postname%/' );
	$perma                     = (array) get_option( 'woocommerce_permalinks', array() );
	$perma['product_base']     = '/proizvod';
	$perma['category_base']    = 'katalog';
	$perma['tag_base']         = 'oznaka';
	$perma['attribute_base']   = '';
	$perma['use_verbose_page_rules'] = false;
	update_option( 'woocommerce_permalinks', $perma );
	$done[] = 'Linkovi: /proizvod/<naziv>/ i /katalog/<kategorija>/, isti kao na starom sajtu.';

	// Tema.
	if ( ! empty( $opts['switch_theme'] ) ) {
		$theme = wp_get_theme( 'bumbaru' );
		if ( $theme->exists() && 'bumbaru' !== get_stylesheet() ) {
			switch_theme( 'bumbaru' );
			$done[] = 'Aktivirana tema Bumbaru.';
		}
	}

	bumbaru_yoast_sync_pages();
	if ( bumbaru_yoast_settings() ) {
		$done[] = 'Yoast SEO: podešen i popunjen (naslovi, opisi, ključne reči).';
	}
	bumbaru_install_defaults();
	update_option( 'bumbaru_store_setup_done', time() );
	update_option( 'bumbaru_flush_rewrite', 1 );
	return $done;
}

/** Strane iz nove verzije sajta: Akcija i kviz „Nađi poklon” (šablone ima tema). */
function bumbaru_ensure_new_pages() {
	$ids = array();
	foreach ( array( 'akcija' => 'Akcija', 'nadji-poklon' => 'Nađi poklon' ) as $slug => $title ) {
		$p = get_page_by_path( $slug );
		if ( ! $p || 'trash' === $p->post_status ) {
			$ids[ $slug ] = bumbaru_ensure_page( $slug, $title );
		} else {
			$ids[ $slug ] = $p->ID;
		}
	}
	$seo = bumbaru_import_data( 'pages-seo.json' );
	foreach ( $ids as $slug => $id ) {
		if ( isset( $seo[ $slug ] ) && '' === (string) get_post_meta( $id, '_bu_seo_title', true ) ) {
			update_post_meta( $id, '_bu_seo_title', $seo[ $slug ]['title'] );
			update_post_meta( $id, '_bu_seo_desc', $seo[ $slug ]['desc'] );
		}
	}
	return $ids;
}

// Linkovi se osvežavaju na sledećem učitavanju (posle promene osnove linkova WooCommerce-a).
add_action( 'init', function () {
	if ( get_option( 'bumbaru_flush_rewrite' ) ) {
		delete_option( 'bumbaru_flush_rewrite' );
		flush_rewrite_rules();
	}
}, 99 );

// Dinar se prikazuje kao „din”.
add_filter( 'woocommerce_currency_symbol', function ( $symbol, $currency ) {
	return 'RSD' === $currency ? 'din' : $symbol;
}, 10, 2 );

/**
 * Nadogradnja na 2.3: besplatna dostava od 2.500 din (podešavanje, WooCommerce dostava i tekstovi proizvoda i strana)
 * i komplet po izboru za lutkice u pletenom izgledu (irvas, Sneško, Deda Mraz, jelkica).
 */
function bumbaru_migrate_23() {
	global $wpdb;
	if ( get_option( 'bumbaru_migrate_23' ) ) {
		return;
	}
	// Prag za besplatnu dostavu (samo ako je bio 2.000, iznos koji ste sami promenili ostaje).
	if ( 2000 === (int) get_option( 'bumbaru_free_ship_min', 2000 ) ) {
		update_option( 'bumbaru_free_ship_min', 2500 );
	}
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			foreach ( $z['shipping_methods'] as $m ) {
				if ( 'free_shipping' !== $m->id ) {
					continue;
				}
				$key = 'woocommerce_free_shipping_' . $m->get_instance_id() . '_settings';
				$s   = (array) get_option( $key, array() );
				if ( isset( $s['min_amount'] ) && 2000 === (int) $s['min_amount'] ) {
					$s['min_amount'] = '2500';
					update_option( $key, $s );
				}
			}
		}
	}
	// Tekstovi: „od 2.000 din” → „od 2.500 din” (ista dužina, pa i serijalizovani podaci ostaju ispravni).
	$types = "'product','page'";
	$wpdb->query( "UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, 'od 2.000 din', 'od 2.500 din'), post_excerpt = REPLACE(post_excerpt, 'od 2.000 din', 'od 2.500 din') WHERE post_type IN ($types)" ); // phpcs:ignore
	$wpdb->query( "UPDATE {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id SET pm.meta_value = REPLACE(pm.meta_value, 'od 2.000 din', 'od 2.500 din') WHERE p.post_type IN ($types) AND pm.meta_value LIKE '%od 2.000 din%'" ); // phpcs:ignore
	$wpdb->query( "UPDATE {$wpdb->termmeta} SET meta_value = REPLACE(meta_value, 'od 2.000 din', 'od 2.500 din') WHERE meta_value LIKE '%od 2.000 din%'" ); // phpcs:ignore
	$wpdb->query( "UPDATE {$wpdb->term_taxonomy} SET description = REPLACE(description, 'od 2.000 din', 'od 2.500 din') WHERE description LIKE '%od 2.000 din%'" ); // phpcs:ignore
	$site = get_option( 'bumbaru_site', array() );
	if ( is_array( $site ) && isset( $site['ribbon_3'] ) && 'Besplatna dostava od 2.000 din' === $site['ribbon_3'] ) {
		$site['ribbon_3'] = 'Besplatna dostava od 2.500 din';
		update_option( 'bumbaru_site', $site );
	}

	// Lutkice: komplet po izboru (prva dva su štiklirana = komplet od 3), popust po broju lutkica.
	$lutkice = array(
		'irvas-lutkica-pleteni-izgled'     => array( 'snesko-lutkica-pleteni-izgled', 'deda-mraz-lutkica-pleteni-izgled', 'jelkica-pleteni-izgled' ),
		'snesko-lutkica-pleteni-izgled'    => array( 'irvas-lutkica-pleteni-izgled', 'deda-mraz-lutkica-pleteni-izgled', 'jelkica-pleteni-izgled' ),
		'deda-mraz-lutkica-pleteni-izgled' => array( 'snesko-lutkica-pleteni-izgled', 'irvas-lutkica-pleteni-izgled', 'jelkica-pleteni-izgled' ),
		'jelkica-pleteni-izgled'           => array( 'deda-mraz-lutkica-pleteni-izgled', 'snesko-lutkica-pleteni-izgled', 'irvas-lutkica-pleteni-izgled' ),
	);
	foreach ( $lutkice as $slug => $uz ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		if ( ! $post ) {
			continue;
		}
		$cfg = get_post_meta( $post->ID, '_bu_config', true );
		$cfg = is_array( $cfg ) ? $cfg : array();
		// Komplet koji ste sami podesili (sa popustom po broju) ostaje.
		if ( ! empty( $cfg['komplet']['popusti'] ) ) {
			continue;
		}
		$cfg['komplet'] = array( 'uz' => $uz, 'popust' => isset( $cfg['komplet']['popust'] ) ? $cfg['komplet']['popust'] : 10, 'popusti' => '2=10, 3=15, 4=20' );
		update_post_meta( $post->ID, '_bu_config', $cfg );
	}
	wp_cache_flush();
	update_option( 'bumbaru_migrate_23', 1 );
}

/**
 * 2.5: cene ukrasa sa imenom po kalkulatoru (290 din; ako proizvod ima obračun, predlog kalkulatora),
 * popust za više komada 5/7/10 i porodični set povoljniji od pojedinačnih (4 imena 1.090, peto +190).
 * Menja samo stare podrazumevane vrednosti (ono što ste sami promenili ostaje).
 */
function bumbaru_migrate_25() {
	if ( get_option( 'bumbaru_migrate_25' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_bu_config' ) ); // phpcs:ignore
	foreach ( $ids as $id ) {
		$p   = wc_get_product( $id );
		$cfg = get_post_meta( $id, '_bu_config', true );
		if ( ! $p || ! is_array( $cfg ) || empty( $cfg['type'] ) ) {
			continue;
		}
		if ( 'ukras' === $cfg['type'] ) {
			if ( ! isset( $cfg['kolicina'] ) || ( is_string( $cfg['kolicina'] ) && '2=5, 3=10, 5=15' === bumbaru_tiers_to_text( bumbaru_parse_tiers( $cfg['kolicina'] ) ) ) ) {
				$cfg['kolicina'] = '5=10, 7=15, 10=20';
				update_post_meta( $id, '_bu_config', $cfg );
			}
			if ( ! bumbaru_calc_sync_price( $p ) && 390 === (int) $p->get_regular_price( 'edit' ) ) {
				$p->set_regular_price( '290' );
				$p->save();
			}
		} elseif ( 'set' === $cfg['type'] ) {
			if ( 1590 === (int) $p->get_regular_price( 'edit' ) ) {
				$p->set_regular_price( '1090' );
				$p->save();
			}
			if ( isset( $cfg['set_extra'] ) && 390 === (int) $cfg['set_extra'] ) {
				$cfg['set_extra'] = 190;
				update_post_meta( $id, '_bu_config', $cfg );
			}
		}
	}
	update_option( 'bumbaru_migrate_25', 1 );
}

/**
 * 2.5: bez stalnih precrtanih („starih”) cena u opcijama (npr. [300 / 350] → [300]): precrtana cena mora biti
 * cena koju je proizvod zaista imao pre popusta. Prave akcije (akcija kategorije, akcijska cena) ostaju.
 */
function bumbaru_migrate_25b() {
	if ( get_option( 'bumbaru_migrate_25b' ) ) {
		return;
	}
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_bu_config' ) ); // phpcs:ignore
	foreach ( $ids as $id ) {
		$cfg = get_post_meta( $id, '_bu_config', true );
		if ( is_array( $cfg ) && ! empty( $cfg['options'] ) && is_string( $cfg['options'] ) ) {
			$new = preg_replace( '/\[(\d+(?:[.,]\d+)?)\s*\/\s*\d+(?:[.,]\d+)?\]/', '[$1]', $cfg['options'] );
			if ( $new !== $cfg['options'] ) {
				$cfg['options'] = $new;
				update_post_meta( $id, '_bu_config', $cfg );
			}
		}
	}
	// Lutkice u pletenom izgledu: mala 490 din (bila 590).
	foreach ( array( 'irvas-lutkica-pleteni-izgled', 'snesko-lutkica-pleteni-izgled', 'jelkica-pleteni-izgled', 'deda-mraz-lutkica-pleteni-izgled' ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$cfg  = $post ? get_post_meta( $post->ID, '_bu_config', true ) : null;
		if ( is_array( $cfg ) && isset( $cfg['options'] ) && is_string( $cfg['options'] ) && false !== strpos( $cfg['options'], 'Mali [590]' ) ) {
			$cfg['options'] = str_replace( 'Mali [590]', 'Mali [490]', $cfg['options'] );
			update_post_meta( $post->ID, '_bu_config', $cfg );
			$p = wc_get_product( $post->ID );
			if ( $p && 590 === (int) $p->get_regular_price( 'edit' ) ) {
				$p->set_regular_price( '490' );
				$p->save();
			}
		}
	}
	update_option( 'bumbaru_migrate_25b', 1 );
}

/**
 * 2.6 Novogodišnja ponuda: cene, popust za različite proizvode (lutkice, spiralna jelka, jelka sa postoljem, rebrasta
 * tacna) umesto kompleta kod lutkica i spiralne jelke, popust za ukrase sa imenom 2/3/4+ kom, akcija −10% samo za
 * ukrase sa imenom (NG-01, NG-17), mini jelka (NG-07) i jelkica u pletenom izgledu (NG-13) na upit.
 * Cene ovih proizvoda više ne prate kalkulator. Nove proizvode (rotirajući ukras NG-17, jelka sa postoljem NG-18,
 * rebrasta ovalna tacna DM-04), prave fotografije i tekstove upisuje uvoz (Bumbaru 3D → Uvoz), korak po korak.
 */
function bumbaru_ng26_cene() {
	return array(
		// slug => [ redovna cena ('' = na upit), opcije (null = ne menja se) ]
		'irvas-lutkica-pleteni-izgled'     => array( 490, 'Veličina = Mali [490] | Srednji [890] | Veliki [1290]' ),
		'snesko-lutkica-pleteni-izgled'    => array( 490, 'Veličina = Mali [490] | Srednji [890] | Veliki [1290]' ),
		'deda-mraz-lutkica-pleteni-izgled' => array( 490, 'Veličina = Mali [490] | Srednji [890] | Veliki [1290]' ),
		'spiralna-jelka-sa-zvezdom'        => array( 590, 'Veličina = Mala [590] | Velika [1490] | Par: mala i velika [2190]' ),
		'jelka-sa-postoljem'               => array( 590, '' ),
		'rebrasta-ovalna-tacna'            => array( 590, null ),
		'ukras-za-jelku-sa-imenom'         => array( 390, null ),
		'rotirajuci-ukras-sa-imenom'       => array( 390, null ),
		'porodicni-set-ukrasa-sa-imenima'  => array( 1120, null ),
		'jelkica-pleteni-izgled'           => array( '', 'Veličina = Mali | Srednji | Veliki' ),
	);
}

function bumbaru_migrate_ng26() {
	if ( get_option( 'bumbaru_migrate_ng26' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$log = array();
	// Akcija −10% samo za ukrase sa imenom.
	$ak = get_option( 'bumbaru_akcija', null );
	$ak = wp_parse_args( is_array( $ak ) ? $ak : array(), bumbaru_akcija_defaults() );
	if ( '' === trim( (string) $ak['samo'] ) ) {
		$ak['samo'] = 'NG-01, NG-17';
		update_option( 'bumbaru_akcija', $ak );
		$log[] = 'Akcija: samo NG-01, NG-17';
	}
	$id_of = function ( $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		return $post ? (int) $post->ID : 0;
	};
	// Tacna iz prve verzije 2.6 (ako je napravljena) dobija novo ime, adresu i šifru; stara adresa se preusmerava.
	$stara = $id_of( 'novogodisnja-tacna-za-figure' );
	if ( $stara && ! $id_of( 'rebrasta-ovalna-tacna' ) ) {
		wp_update_post( array( 'ID' => $stara, 'post_name' => 'rebrasta-ovalna-tacna', 'post_title' => 'Rebrasta ovalna tacna' ) );
		$t = wc_get_product( $stara );
		if ( $t ) {
			try {
				$t->set_sku( 'DM-04' );
				$t->save();
			} catch ( Exception $e ) { // phpcs:ignore
			}
		}
		$log[] = 'Tacna: rebrasta-ovalna-tacna (DM-04)';
	}
	// Cene, opcije, konfigurator (proizvodi koji još ne postoje dobiju cenu pri uvozu).
	foreach ( bumbaru_ng26_cene() as $slug => $v ) {
		$id = $id_of( $slug );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p ) {
			continue;
		}
		$p->set_regular_price( (string) $v[0] );
		$p->set_sale_price( '' );
		$p->set_date_on_sale_from( null );
		$p->set_date_on_sale_to( null );
		if ( '' === $v[0] && 'publish' !== $p->get_status() ) {
			$p->set_status( 'publish' ); // na upit, ali na sajtu
		}
		$p->save();
		$cfg = get_post_meta( $id, '_bu_config', true );
		$cfg = is_array( $cfg ) ? $cfg : array();
		if ( null !== $v[1] ) {
			$cfg['options'] = $v[1];
		}
		if ( bumbaru_grupa_slug( $id ) && 'rebrasta-ovalna-tacna' !== $slug ) {
			unset( $cfg['komplet'] ); // umesto kompleta važi popust za različite proizvode
		}
		if ( 'ukras-za-jelku-sa-imenom' === $slug ) {
			$cfg['kolicina'] = '2=10, 3=15, 4=20';
		}
		if ( 'porodicni-set-ukrasa-sa-imenima' === $slug ) {
			$cfg['set_extra'] = 280; // 5 imena = 1.400 din
		}
		update_post_meta( $id, '_bu_config', $cfg );
		// Cena ostaje ova i kad se sačuvaju „Troškovi i zarada” ili cene filamenta.
		$calc = get_post_meta( $id, '_bu_calc', true );
		if ( is_array( $calc ) && ( ! isset( $calc['prati'] ) || ! empty( $calc['prati'] ) ) ) {
			$calc['prati'] = 0;
			update_post_meta( $id, '_bu_calc', $calc );
			$log[] = 'Kalkulator ne prati: ' . $slug;
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $id );
		}
		$log[] = $slug . ' = ' . ( '' === $v[0] ? 'na upit' : $v[0] );
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' ); // keš stranica (LiteSpeed), ako postoji
	update_option( 'bumbaru_migrate_ng26', 1 );
	update_option( 'bumbaru_migrate_ng26_log', $log, false );
}

/**
 * 2.6.2: čuvanje proizvoda u administraciji brisalo je motive ukrasa i dužinu imena (polja nisu bila u obrascu).
 * Vraća ih: rotirajući ukras ima samo motiv „Rotirajući” i ime do 10 slova, ukras sa imenom i set 4 motiva.
 */
function bumbaru_migrate_262() {
	if ( get_option( 'bumbaru_migrate_262' ) ) {
		return;
	}
	$popravi = array(
		'rotirajuci-ukras-sa-imenom'      => array( 'motivi_ukras' => array( 'okretni' ), 'ime_max' => 10 ),
		'ukras-za-jelku-sa-imenom'        => array( 'motivi_ukras' => array( 'zvezde', 'masna', 'kapa', 'pahulja' ) ),
		'porodicni-set-ukrasa-sa-imenima' => array( 'motivi_ukras' => array( 'zvezde', 'masna', 'kapa', 'pahulja' ) ),
	);
	foreach ( $popravi as $slug => $vrednosti ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		if ( ! $post ) {
			continue;
		}
		$cfg = get_post_meta( $post->ID, '_bu_config', true );
		$cfg = is_array( $cfg ) ? $cfg : array();
		foreach ( $vrednosti as $k => $v ) {
			if ( empty( $cfg[ $k ] ) || ( 'ime_max' === $k && 12 === (int) $cfg[ $k ] ) ) {
				$cfg[ $k ] = $v;
			}
		}
		update_post_meta( $post->ID, '_bu_config', $cfg );
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_262', 1 );
}

/**
 * 2.6.3: „Napravite svoj novogodišnji set” (NG-19) sa pregledom na tacni; jelka sa postoljem ima jednu visinu (15 cm) i cenu 590 din. „Mini jelka za sto” (NG-07) više ne postoji
 * (postala je jelka sa postoljem): sklanja se sa sajta, a njena adresa vodi na jelku sa postoljem.
 */
function bumbaru_migrate_263() {
	if ( get_option( 'bumbaru_migrate_263' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$jelka = get_page_by_path( 'jelka-sa-postoljem', OBJECT, 'product' );
	if ( $jelka ) {
		$cfg = get_post_meta( $jelka->ID, '_bu_config', true );
		$cfg = is_array( $cfg ) ? $cfg : array();
		$cfg['options'] = '';
		update_post_meta( $jelka->ID, '_bu_config', $cfg );
		$p = wc_get_product( $jelka->ID );
		if ( $p ) {
			$p->set_regular_price( '590' );
			$p->save();
		}
		wc_delete_product_transients( $jelka->ID );
	}
	// Napravite svoj set (NG-19): kupac dodaje i skida tacnu i figure, pregled na tacni (scena.php).
	$set = get_page_by_path( 'novogodisnji-set-na-tacni', OBJECT, 'product' );
	if ( $set ) {
		update_post_meta( $set->ID, '_bu_config', array(
			'type'    => 'scena',
			'options' => '',
			'scena'   => array(
				'uz'  => array( 'rebrasta-ovalna-tacna', 'deda-mraz-lutkica-pleteni-izgled', 'snesko-lutkica-pleteni-izgled', 'irvas-lutkica-pleteni-izgled', 'spiralna-jelka-sa-zvezdom', 'jelka-sa-postoljem' ),
				'max' => 4,
				'poc' => array( 'rebrasta-ovalna-tacna', 'deda-mraz-lutkica-pleteni-izgled', 'irvas-lutkica-pleteni-izgled', 'snesko-lutkica-pleteni-izgled' ),
			),
		) );
		wp_update_post( array( 'ID' => $set->ID, 'post_title' => 'Napravite svoj novogodišnji set' ) );
		wc_delete_product_transients( $set->ID );
	}
	$mini = get_page_by_path( 'mini-jelka-za-sto', OBJECT, 'product' );
	if ( $mini && 'publish' === $mini->post_status ) {
		wp_update_post( array( 'ID' => $mini->ID, 'post_status' => 'draft' ) );
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_263', 1 );
}

// Stara adresa mini jelke vodi na jelku sa postoljem.
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	if ( 'mini-jelka-za-sto' === basename( $path ) ) {
		$jelka = get_page_by_path( 'jelka-sa-postoljem', OBJECT, 'product' );
		if ( $jelka ) {
			wp_safe_redirect( get_permalink( $jelka->ID ), 301 );
			exit;
		}
	}
} );

/**
 * 2.6.4: ukras sa imenom i porodični set opet nude sve motive (2.6.2 ih je svela na 4), a rotirajući ukras
 * nudi svoj motiv kao izabran i ostale za promenu. Prvi motiv na listi je izabran kad se strana otvori,
 * pa klik na proizvod iz kataloga otvara baš taj motiv. Popust za ukrase sa imenom: 3=10, 5=15, 7=20.
 */
function bumbaru_migrate_264() {
	if ( get_option( 'bumbaru_migrate_264' ) ) {
		return;
	}
	$svi     = array( 'zvezde', 'masna', 'kapa', 'pahulja', 'pahulje', 'pahulje-masna', 'planine', 'grancica' );
	$popravi = array(
		'ukras-za-jelku-sa-imenom'        => $svi,
		'porodicni-set-ukrasa-sa-imenima' => $svi,
		'rotirajuci-ukras-sa-imenom'      => array_merge( array( 'okretni' ), $svi ),
	);
	foreach ( $popravi as $slug => $motivi ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		if ( ! $post ) {
			continue;
		}
		$cfg                 = get_post_meta( $post->ID, '_bu_config', true );
		$cfg                 = is_array( $cfg ) ? $cfg : array();
		$cfg['motivi_ukras'] = $motivi;
		if ( 'porodicni-set-ukrasa-sa-imenima' !== $slug ) {
			$cfg['kolicina'] = '3=10, 5=15, 7=20'; // popust za ukrase: od 3. komada 10%, od 5. 15%, od 7. 20%
		}
		update_post_meta( $post->ID, '_bu_config', $cfg );
	}
	// Utisci kupaca se čuvaju kao WooCommerce recenzije: uključene, sa zvezdicama, odobrava ih prodavnica.
	update_option( 'woocommerce_enable_reviews', 'yes' );
	update_option( 'woocommerce_enable_review_rating', 'yes' );
	update_option( 'woocommerce_review_rating_required', 'yes' );
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_264', 1 );
}

/**
 * 2.6.5: CS2 mapa u ramu (PK-02). Dodaci „A4 ram sa staklom” i „A4 glossy foto papir + štampa” i filament „PLA bež”
 * se dodaju u postojeće liste (po oznaci; ono što je već upisano ostaje). Proizvod pravi uvoz (poruka u administraciji),
 * a obračun cene ide iz data/products.json („calc”), samo ako proizvod još nema svoj obračun.
 */
function bumbaru_migrate_265() {
	if ( get_option( 'bumbaru_migrate_265' ) ) {
		return;
	}
	$dodaj = function ( $opcija, $podrazumevano, $novi ) {
		$lista = get_option( $opcija );
		if ( ! is_array( $lista ) ) {
			return; // opcija još ne postoji: bumbaru_install_defaults() upisuje podrazumevane (sa novim stavkama)
		}
		$ids   = wp_list_pluck( $lista, 'id' );
		$izmen = false;
		foreach ( $podrazumevano as $x ) {
			if ( in_array( $x['id'], $novi, true ) && ! in_array( $x['id'], $ids, true ) ) {
				$lista[] = $x;
				$izmen   = true;
			}
		}
		if ( $izmen ) {
			update_option( $opcija, array_values( $lista ) );
		}
	};
	$dodaj( 'bumbaru_extras', bumbaru_default_extras(), array( 'ram-a4', 'foto-papir-a4' ) );
	$dodaj( 'bumbaru_filaments', bumbaru_default_filaments(), array( 'pla-bez' ) );
	// Ako je proizvod već tu (npr. uvoz pre ove nadogradnje), dobija obračun iz paketa.
	if ( function_exists( 'bumbaru_import_calc' ) ) {
		foreach ( bumbaru_import_data( 'products.json' ) as $p ) {
			if ( ! empty( $p['calc'] ) ) {
				$post = get_page_by_path( $p['slug'], OBJECT, 'product' );
				if ( $post ) {
					bumbaru_import_calc( $post->ID, $p['calc'] );
				}
			}
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_265', 1 );
}

/**
 * 2.6.7: lutkice u pletenom izgledu (irvas, sneško, Deda Mraz, jelkica) više nemaju veličinu „Privezak” (bila 450 din,
 * pa je kartica u katalogu pisala „od 450 din”, a strana proizvoda 490). Privezak je na upit, preko poruke.
 * Opcije i tekstovi (kratak opis, opis, uvod, karakteristike, pitanja, SEO) dolaze iz data/products.json.
 */
function bumbaru_migrate_267() {
	if ( get_option( 'bumbaru_migrate_267' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$slugs = array( 'irvas-lutkica-pleteni-izgled', 'snesko-lutkica-pleteni-izgled', 'deda-mraz-lutkica-pleteni-izgled', 'jelkica-pleteni-izgled' );
	$paket = array();
	foreach ( bumbaru_import_data( 'products.json' ) as $p ) {
		if ( in_array( $p['slug'], $slugs, true ) ) {
			$paket[ $p['slug'] ] = $p;
		}
	}
	foreach ( $slugs as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$prod = $post ? wc_get_product( $post->ID ) : null;
		if ( ! $prod ) {
			continue;
		}
		$id  = $prod->get_id();
		$cfg = get_post_meta( $id, '_bu_config', true );
		if ( is_array( $cfg ) && isset( $cfg['options'] ) && is_string( $cfg['options'] ) ) {
			$cfg['options'] = preg_replace( '/\s*\|\s*Privezak(\s*\[[^\]]*\])?/u', '', $cfg['options'] );
			update_post_meta( $id, '_bu_config', $cfg );
		}
		if ( isset( $paket[ $slug ] ) ) {
			$p = $paket[ $slug ];
			$prod->set_short_description( $p['short'] );
			$prod->set_description( implode( "\n\n", $p['about'] ) );
			$prod->save();
			$specs = array();
			foreach ( $p['specs'] as $s ) {
				$specs[] = $s[0] . ' | ' . $s[1];
			}
			$faq = array();
			foreach ( $p['faq'] as $x ) {
				$faq[] = $x['q'] . ' | ' . $x['a'];
			}
			update_post_meta( $id, '_bu_lead', $p['lead'] );
			update_post_meta( $id, '_bu_specs', implode( "\n", $specs ) );
			update_post_meta( $id, '_bu_faq', implode( "\n", $faq ) );
			update_post_meta( $id, '_bu_seo_title', $p['seoTitle'] );
			update_post_meta( $id, '_bu_seo_desc', $p['meta'] );
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $id );
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_267', 1 );
}

/** 2.7: rečenice o roku za Novu godinu (16. 12. / 20. 12.) se brišu iz tekstova. */
function bumbaru_bez_roka( $s ) {
	if ( ! is_string( $s ) || ( false === strpos( $s, '16. 12' ) && false === strpos( $s, '20. 12' ) && false === strpos( $s, 'Stiže li do Nove godine?' ) ) ) {
		return $s;
	}
	$parovi = array(
		' Za Novu godinu porudžbine sa imenom primamo do 16. 12.'      => '',
		'Za Novu godinu porudžbine sa imenom primamo do 16. 12.'       => '',
		', plaćate pouzećem, a porudžbine sa imenom primamo do 16. 12.' => ' i plaćate pouzećem.',
		' Porudžbine sa imenom primamo do 16. 12, a ostale do 20. 12.' => '',
		'Porudžbine sa imenom primamo do 16. 12, a ostale do 20. 12.'  => '',
		'Stiže ako poručite do 16. 12. '                               => '',
		'; za Novu godinu poslednja porudžbina 16. 12.'                => '',
		'; za Novu godinu do 16. 12.'                                  => '',
		'Sa imenom do 16. 12, ostale porudžbine do 20. 12.'            => 'Proizvodi sa imenom: izrada 1–2 radna dana.',
		'Poručite do 16. 12. i stiže pre Nove godine.'                 => '',
		'Stiže li do Nove godine?'                                     => 'Za koliko stiže?',
	);
	return trim( strtr( $s, $parovi ) );
}

/** Proizvod po adresi (i nacrt), ili null. */
function bumbaru_p27( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'product' );
	return $post && 'trash' !== $post->post_status ? wc_get_product( $post->ID ) : null;
}

/**
 * 2.7: bez roka 16. 12. u tekstovima, privesci Deda Mraz i irvas „Nema na stanju”, bajkovita slova postaju stil
 * u „Privezak sa imenom” (stari proizvod je nacrt, adresa vodi na novi), četiri nova proizvoda kao nacrt.
 */
function bumbaru_migrate_27() {
	if ( get_option( 'bumbaru_migrate_27' ) ) {
		return;
	}
	global $wpdb;
	// 1. Tekstovi proizvoda (opis, kratak opis, Bumbaru polja) i kategorija.
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status <> 'trash' AND ( post_content LIKE '%16. 12%' OR post_excerpt LIKE '%16. 12%' OR post_content LIKE '%20. 12%' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ids = array_merge( $ids, $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_bu\\_%' AND ( meta_value LIKE '%16. 12%' OR meta_value LIKE '%20. 12%' OR meta_value LIKE '%Stiže li do Nove godine?%' )" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $pid ) {
		$post = get_post( $pid );
		if ( ! $post ) {
			continue;
		}
		$c = bumbaru_bez_roka( $post->post_content );
		$e = bumbaru_bez_roka( $post->post_excerpt );
		if ( $c !== $post->post_content || $e !== $post->post_excerpt ) {
			wp_update_post( array( 'ID' => $pid, 'post_content' => $c, 'post_excerpt' => $e ) );
		}
		foreach ( array( '_bu_lead', '_bu_specs', '_bu_details', '_bu_faq', '_bu_seo_title', '_bu_seo_desc' ) as $k ) {
			$v = get_post_meta( $pid, $k, true );
			if ( is_string( $v ) && bumbaru_bez_roka( $v ) !== $v ) {
				update_post_meta( $pid, $k, bumbaru_bez_roka( $v ) );
			}
		}
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( bumbaru_bez_roka( $t->description ) !== $t->description ) {
			wp_update_term( $t->term_id, 'product_cat', array( 'description' => bumbaru_bez_roka( $t->description ) ) );
		}
		foreach ( get_term_meta( $t->term_id ) as $k => $vals ) {
			$v = maybe_unserialize( $vals[0] );
			if ( is_string( $v ) && bumbaru_bez_roka( $v ) !== $v ) {
				update_term_meta( $t->term_id, $k, bumbaru_bez_roka( $v ) );
			} elseif ( is_array( $v ) ) {
				$n = map_deep( $v, 'bumbaru_bez_roka' );
				if ( $n !== $v ) {
					update_term_meta( $t->term_id, $k, $n );
				}
			}
		}
	}
	$site = get_option( 'bumbaru_site' );
	if ( is_array( $site ) ) {
		foreach ( array( 'ribbon_ng', 'ng_deadline', 'ribbon_stalna', 'ribbon_2', 'ribbon_3' ) as $k ) {
			if ( isset( $site[ $k ] ) && is_string( $site[ $k ] ) && ( false !== strpos( $site[ $k ], '16. 12' ) || false !== strpos( $site[ $k ], '20. 12' ) ) ) {
				$site[ $k ] = 'ribbon_ng' === $k ? 'Proizvodi sa imenom: izrada 1–2 radna dana.' : bumbaru_bez_roka( $site[ $k ] );
			}
		}
		update_option( 'bumbaru_site', $site );
	}

	// 2. Privesci Deda Mraz i irvas: nema na stanju (vraća se u proizvodu → Zalihe).
	foreach ( array( 'privezak-deda-mraz', 'privezak-irvas' ) as $slug ) {
		$p = bumbaru_p27( $slug );
		if ( $p ) {
			$p->set_stock_status( 'outofstock' );
			$p->save();
		}
	}

	// 3. Bajkovita slova: stil u „Privezak sa imenom” (sa fotografijom), stari proizvod je nacrt.
	$glavni = bumbaru_p27( 'privezak-sa-imenom' );
	$baj    = bumbaru_p27( 'privezak-sa-imenom-bajkovita-slova' );
	if ( $glavni ) {
		$cfg = get_post_meta( $glavni->get_id(), '_bu_config', true );
		$cfg = is_array( $cfg ) ? $cfg : array();
		$st  = isset( $cfg['keychain']['stilovi'] ) ? (array) $cfg['keychain']['stilovi'] : array( 'pisana', 'stampana' );
		if ( ! in_array( 'bajka', $st, true ) ) {
			$st[] = 'bajka';
		}
		$cfg['type']                   = isset( $cfg['type'] ) ? $cfg['type'] : 'privezak';
		$cfg['keychain']['stilovi']    = $st;
		$cfg['keychain']['sareno']     = false;
		update_post_meta( $glavni->get_id(), '_bu_config', $cfg );
		if ( $baj && $baj->get_image_id() ) {
			$gal = $glavni->get_gallery_image_ids();
			$img = (int) $baj->get_image_id();
			$full = $baj->get_gallery_image_ids();
			$add  = $full ? (int) $full[0] : $img; // cela fotografija iz galerije, ako postoji
			if ( ! in_array( $add, array_map( 'intval', $gal ), true ) && $add !== (int) $glavni->get_image_id() ) {
				$gal[] = $add;
				$glavni->set_gallery_image_ids( $gal );
				$glavni->save();
			}
		}
	}
	if ( $baj && 'draft' !== $baj->get_status() ) {
		$baj->set_status( 'draft' );
		$baj->save();
	}

	// 4. Novi proizvodi iz paketa (nacrt, bez fotografija): dodaju se samo ako ih još nema.
	if ( function_exists( 'bumbaru_import_product' ) ) {
		foreach ( bumbaru_import_data( 'products.json' ) as $i => $p ) {
			if ( in_array( $p['slug'], array( 'zidni-drzac-za-srafcigere', 'zidni-drzac-za-kutiju-rukavica', 'organizator-za-kesice-zacina', 'kutijica-za-3-cigarete-i-upaljac' ), true ) && ! bumbaru_p27( $p['slug'] ) ) {
				bumbaru_import_product( $i );
			}
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_27', 1 );
}

// Stari proizvod „Privezak sa imenom, bajkovita slova” → „Privezak sa imenom” sa izabranim bajkovitim slovima.
add_action( 'template_redirect', function () {
	if ( ! is_404() && ! is_singular( 'product' ) ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 'privezak-sa-imenom-bajkovita-slova' !== basename( $path ) ) {
		return;
	}
	$p = get_page_by_path( 'privezak-sa-imenom-bajkovita-slova', OBJECT, 'product' );
	if ( $p && 'publish' === $p->post_status ) {
		return; // ako ga opet objavite, radi kao ranije
	}
	$cilj = get_page_by_path( 'privezak-sa-imenom', OBJECT, 'product' );
	if ( $cilj ) {
		wp_safe_redirect( add_query_arg( 'stil', 'bajka', get_permalink( $cilj ) ), 301 );
		exit;
	}
} );

/** 2.7.3: rok izrade 1–2 radna dana (kao u 2.6.7), i u tekstovima u bazi i u traci na vrhu. */
function bumbaru_rok_12( $s ) {
	return is_string( $s ) ? strtr( $s, array( '3–5 radnih dana' => '1–2 radna dana', '3–5 radna dana' => '1–2 radna dana', '3–5 dana' => '1–2 dana' ) ) : $s;
}
function bumbaru_migrate_273() {
	if ( get_option( 'bumbaru_migrate_273' ) ) {
		return;
	}
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND ( post_content LIKE '%3–5 %' OR post_excerpt LIKE '%3–5 %' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ids = array_merge( $ids, $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_bu\\_%' AND meta_value LIKE '%3–5 %'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $pid ) {
		$post = get_post( $pid );
		if ( $post && ( bumbaru_rok_12( $post->post_content ) !== $post->post_content || bumbaru_rok_12( $post->post_excerpt ) !== $post->post_excerpt ) ) {
			wp_update_post( array( 'ID' => $pid, 'post_content' => bumbaru_rok_12( $post->post_content ), 'post_excerpt' => bumbaru_rok_12( $post->post_excerpt ) ) );
		}
		foreach ( array( '_bu_lead', '_bu_specs', '_bu_details', '_bu_faq', '_bu_seo_title', '_bu_seo_desc' ) as $k ) {
			$v = get_post_meta( $pid, $k, true );
			if ( is_string( $v ) && bumbaru_rok_12( $v ) !== $v ) {
				update_post_meta( $pid, $k, bumbaru_rok_12( $v ) );
			}
		}
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( bumbaru_rok_12( $t->description ) !== $t->description ) {
			wp_update_term( $t->term_id, 'product_cat', array( 'description' => bumbaru_rok_12( $t->description ) ) );
		}
		foreach ( get_term_meta( $t->term_id ) as $k => $vals ) {
			$v = maybe_unserialize( $vals[0] );
			$n = is_array( $v ) ? map_deep( $v, 'bumbaru_rok_12' ) : bumbaru_rok_12( $v );
			if ( $n !== $v ) {
				update_term_meta( $t->term_id, $k, $n );
			}
		}
	}
	$site = get_option( 'bumbaru_site' );
	if ( is_array( $site ) ) {
		$n = map_deep( $site, 'bumbaru_rok_12' );
		if ( $n !== $site ) {
			update_option( 'bumbaru_site', $n );
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_273', 1 );
}

/**
 * 2.7.8: novi proizvod „Trkačka staza u ramu” (PK-03, tip „staza”). Pravi se odmah iz data/products.json
 * (sa cenom 2.290 din i pregledima), bez celog uvoza; ostali proizvodi se ne diraju.
 */
function bumbaru_migrate_278() {
	if ( get_option( 'bumbaru_migrate_278' ) || ! function_exists( 'wc_get_product' ) || ! function_exists( 'bumbaru_import_product' ) ) {
		return;
	}
	// Troškovi (vlasnik, 16. 12. 2026): ram Jysk 325 din, sjajni papir 130 g 2,5 din i 250 g 5 din po listu,
	// mastilo i kutija za ram se upisuju naknadno, papirna slama ~70 din po paketu.
	$lista = get_option( 'bumbaru_extras' );
	if ( is_array( $lista ) ) {
		$po_id = array();
		foreach ( bumbaru_default_extras() as $x ) {
			$po_id[ $x['id'] ] = $x;
		}
		$ima = array();
		foreach ( $lista as $k => $x ) {
			$ima[] = $x['id'];
			if ( in_array( $x['id'], array( 'ram-a4', 'foto-papir-a4' ), true ) ) {
				$lista[ $k ]['price'] = $po_id[ $x['id'] ]['price'];
				$lista[ $k ]['name']  = $po_id[ $x['id'] ]['name'];
			}
		}
		foreach ( array( 'foto-papir-a4-250', 'mastilo-a4', 'kutija-ram', 'slama' ) as $id ) {
			if ( ! in_array( $id, $ima, true ) ) {
				$lista[] = $po_id[ $id ];
			}
		}
		update_option( 'bumbaru_extras', array_values( $lista ) );
	}
	if ( ! get_page_by_path( 'trkacka-staza-u-ramu', OBJECT, 'product' ) && ! wc_get_product_id_by_sku( 'PK-03' ) ) {
		if ( function_exists( 'bumbaru_import_terms' ) ) {
			bumbaru_import_terms();
		}
		foreach ( bumbaru_import_data( 'products.json' ) as $i => $p ) {
			if ( 'PK-03' === $p['id'] ) {
				bumbaru_import_product( $i ); // upisuje i obračun (calc, prati = 0: cena ostaje 2.290)
				break;
			}
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_278', 1 );
}

/**
 * 2.8.0: novi proizvod „Slovo za bebu sa imenom” (PK-04, tip „slovo”, 3.490 din, ukras +200 din).
 * Pravi se iz data/products.json (sa slikama pregleda), ako ga još nema; ostali proizvodi se ne diraju.
 */
function bumbaru_migrate_280() {
	if ( get_option( 'bumbaru_migrate_280' ) || ! function_exists( 'wc_get_product' ) || ! function_exists( 'bumbaru_import_product' ) ) {
		return;
	}
	if ( ! get_page_by_path( 'slovo-za-bebu', OBJECT, 'product' ) ) {
		if ( function_exists( 'bumbaru_import_terms' ) ) {
			bumbaru_import_terms();
		}
		foreach ( bumbaru_import_data( 'products.json' ) as $i => $p ) {
			if ( 'slovo-za-bebu' === $p['slug'] ) {
				bumbaru_import_product( $i ); // upisuje i obračun (calc, prati = 0: cena ostaje 3.490)
				break;
			}
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_280', 1 );
}

/**
 * 2.9.0: novi proizvod „MotoGP staza u ramu” (PK-05, tip „staza”, serija „moto”, 2.290 din kao F1 staza).
 * Pravi se iz data/products.json (sa slikama pregleda) samo ako ga još nema. Ostali proizvodi, kategorije, cene i
 * fotografije se ne diraju. Poruka „Uvezi proizvode” se sklanja: uvoz bi vratio nazive i fotografije iz paketa preko onih
 * koje je vlasnik promenio u administraciji, a za ovaj proizvod nije potreban.
 */
function bumbaru_migrate_290() {
	if ( get_option( 'bumbaru_migrate_290' ) || ! function_exists( 'wc_get_product' ) || ! function_exists( 'bumbaru_import_product' ) ) {
		return;
	}
	// Odmah posle nadogradnje više otvaranja sajta može da stigne u isto vreme: proizvod pravi samo jedno (brava 5 minuta).
	$brava = (int) get_option( 'bumbaru_migrate_290_brava' );
	if ( $brava && time() - $brava < 5 * MINUTE_IN_SECONDS ) {
		return;
	}
	delete_option( 'bumbaru_migrate_290_brava' );
	if ( ! add_option( 'bumbaru_migrate_290_brava', time(), '', false ) ) {
		return;
	}
	$id   = wc_get_product_id_by_sku( 'PK-05' );
	$post = $id ? null : get_page_by_path( 'motogp-staza-u-ramu', OBJECT, 'product' );
	$id   = $post ? $post->ID : $id;
	if ( ! $id ) {
		if ( ! term_exists( 'auto-i-moto', 'product_cat' ) && function_exists( 'bumbaru_import_terms' ) ) {
			bumbaru_import_terms();
		}
		foreach ( bumbaru_import_data( 'products.json' ) as $i => $p ) {
			if ( 'PK-05' === $p['id'] ) {
				bumbaru_import_product( $i ); // upisuje i obračun (calc, prati = 0: cena ostaje 2.290)
				break;
			}
		}
		$id = wc_get_product_id_by_sku( 'PK-05' );
		if ( $id ) {
			$product = wc_get_product( $id );
			$uz      = array_filter( array( wc_get_product_id_by_sku( 'PK-03' ), wc_get_product_id_by_sku( 'PK-02' ) ) );
			$product->set_upsell_ids( array_values( array_map( 'intval', $uz ) ) );
			$product->save();
			if ( function_exists( 'bumbaru_yoast_active' ) && bumbaru_yoast_active() ) {
				bumbaru_yoast_sync_product( $id );
			}
		}
	}
	if ( ! $id ) {
		return; // nije uspelo: pokušava ponovo za 5 minuta, iz administracije (admin_init ispod)
	}
	delete_option( 'bumbaru_update_notice' );
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_290', 1 );
	delete_option( 'bumbaru_migrate_290_brava' );
}
add_action( 'admin_init', 'bumbaru_migrate_290' );

/**
 * 3.2.1 (ranije 3.2.0): „Božićna dekoracija za sto sa prezimenom i podmetačima” (PK-06) i „Božićni podmetači za čaše sa držačem i prezimenom” (PK-07).
 * Prave se iz data/products.json kao NACRTI, a postojeći nacrt iz 3.1.x se osveži. Objavljen proizvod se ne dira.
 * Ostali proizvodi, kategorije, cene i fotografije se ne diraju.
 */
function bumbaru_migrate_321() {
	if ( get_option( 'bumbaru_migrate_321' ) || ! function_exists( 'wc_get_product' ) || ! function_exists( 'bumbaru_import_product' ) ) {
		return;
	}
	// Proizvode pravi samo jedno otvaranje sajta (brava 5 minuta), kao u 2.9.0.
	$brava = (int) get_option( 'bumbaru_migrate_321_brava' );
	if ( $brava && time() - $brava < 5 * MINUTE_IN_SECONDS ) {
		return;
	}
	delete_option( 'bumbaru_migrate_321_brava' );
	if ( ! add_option( 'bumbaru_migrate_321_brava', time(), '', false ) ) {
		return;
	}
	$novi = array( 'PK-06', 'PK-07' );
	$ids  = array();
	foreach ( bumbaru_import_data( 'products.json' ) as $i => $p ) {
		if ( ! in_array( $p['id'], $novi, true ) ) {
			continue;
		}
		$post = get_page_by_path( $p['slug'], OBJECT, 'product' );
		$id   = $post ? $post->ID : wc_get_product_id_by_sku( $p['id'] );
		if ( ! $id || 'draft' === get_post_status( $id ) ) {
			bumbaru_import_product( $i );
			$id = wc_get_product_id_by_sku( $p['id'] );
			if ( $id && function_exists( 'bumbaru_yoast_active' ) && bumbaru_yoast_active() ) {
				bumbaru_yoast_sync_product( $id );
			}
			if ( $id ) {
				// uvoz postojećem proizvodu ne menja cenu, pa se nacrtu upisuje ovde
				$product = wc_get_product( $id );
				$product->set_regular_price( (string) $p['price'] );
				$product->save();
				$ids[ $p['id'] ] = (int) $id;
			}
		} else {
			$ids[ $p['id'] ] = 0; // već postoji: ne diramo ga
		}
	}
	if ( count( $ids ) < count( $novi ) ) {
		return; // nije uspelo: pokušava ponovo za 5 minuta, iz administracije
	}
	if ( $ids['PK-06'] && $ids['PK-07'] ) {
		foreach ( array( 'PK-06' => 'PK-07', 'PK-07' => 'PK-06' ) as $a => $b ) {
			$product = wc_get_product( $ids[ $a ] );
			$product->set_upsell_ids( array( $ids[ $b ] ) );
			$product->save();
		}
	}
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	update_option( 'bumbaru_migrate_321', 1 );
	delete_option( 'bumbaru_migrate_321_brava' );
}
add_action( 'admin_init', 'bumbaru_migrate_321' );
