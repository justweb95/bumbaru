<?php
/**
 * Početna po sezoni. Menja se sama po datumu (vreme u Srbiji), stara novogodišnja nije obrisana:
 *   ng      1. novembar – 31. decembar   delovi/pocetna-nova-godina.php
 *   bozic   1. – 6. januar               delovi/pocetna.php
 *   redovna ostatak godine               delovi/pocetna.php
 * Administrator može da vidi svaku unapred: /?pocetna=ng, /?pocetna=bozic, /?pocetna=redovna.
 */
defined( 'ABSPATH' ) || exit;

function bu_sad() {
	return new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Belgrade' ) );
}

function bu_pocetna_faza() {
	$f = isset( $_GET['pocetna'] ) ? sanitize_key( wp_unslash( $_GET['pocetna'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $f, array( 'ng', 'bozic', 'redovna' ), true ) && current_user_can( 'manage_options' ) ) {
		return $f;
	}
	$md = (int) bu_sad()->format( 'nd' );
	if ( $md >= 1101 ) {
		return 'ng';
	}
	return $md <= 106 ? 'bozic' : 'redovna';
}

/** Poslednji dan za porudžbine pred Božić. Za sledeću godinu dopišite novi red (dan izaberite po radnim danima pošte). */
function bu_bozic_rok() {
	$rokovi = array(
		'2027' => array( '2027-01-03', 'nedelje, 3. januara', 'Naručeno do nedelje šaljemo u ponedeljak, 4. januara.' ),
	);
	$s = bu_sad();
	$g = $s->format( 'Y' );
	if ( 'bozic' !== bu_pocetna_faza() || ! isset( $rokovi[ $g ] ) || $s->format( 'Y-m-d' ) > $rokovi[ $g ][0] ) {
		return null;
	}
	return array( 'do' => $rokovi[ $g ][1], 'slanje' => $rokovi[ $g ][2], 'iso' => $rokovi[ $g ][0] . 'T23:59:59+01:00' );
}

/** Dve sledeće slave za koje imamo set, najviše 45 dana unapred. */
function bu_sledece_slave() {
	$sve  = array(
		array( '01-20', 'Sveti Jovan', 'slavski-set-modlica-sveti-jovan', 'poc/jovan.webp' ),
		array( '01-27', 'Sveti Sava', 'slavski-set-modlica-sveti-sava', 'poc/sava.webp' ),
		array( '05-06', 'Đurđevdan', 'slavski-set-modlica-sveti-georgije', '' ),
		array( '11-08', 'Mitrovdan', 'slavski-set-modlica-sveti-dimitrije', '' ),
		array( '11-21', 'Aranđelovdan', 'slavski-set-modlica-arhangel-mihailo', '' ),
		array( '12-19', 'Sveti Nikola', 'slavski-set-modlica-sveti-nikola', '' ),
	);
	$dani = array( 'Nedelja', 'Ponedeljak', 'Utorak', 'Sreda', 'Četvrtak', 'Petak', 'Subota' );
	$mes  = array( '', 'januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul', 'avgust', 'septembar', 'oktobar', 'novembar', 'decembar' );
	$s    = bu_sad()->setTime( 0, 0 );
	$out  = array();
	foreach ( $sve as $x ) {
		$d = new DateTimeImmutable( $s->format( 'Y' ) . '-' . $x[0], $s->getTimezone() );
		$n = (int) round( ( $d->getTimestamp() - $s->getTimestamp() ) / 86400 );
		$p = ( $n > 0 && $n <= 45 ) ? bu_product_by_slug( $x[2] ) : null;
		if ( $p ) {
			$out[] = array(
				'ime'   => $x[1],
				'dan'   => $dani[ (int) $d->format( 'w' ) ] . ', ' . $d->format( 'j' ) . '. ' . $mes[ (int) $d->format( 'n' ) ],
				'url'   => get_permalink( $p->get_id() ),
				'slika' => $x[3] ? bu_img( $x[3] ) : bu_card_img( $p ),
				'cena'  => bu_price_text( $p ),
			);
		}
	}
	return array_slice( $out, 0, 2 );
}

/** Prvi objavljen proizvod sa spiska adresa (adresa na sajtu ume da se razlikuje od one u pluginu). */
function bu_prvi( $slugs ) {
	foreach ( (array) $slugs as $s ) {
		$p = bu_product_by_slug( $s );
		if ( $p ) {
			return array( 'url' => get_permalink( $p->get_id() ), 'cena' => bu_price_text( $p ) );
		}
	}
	return null;
}

function bu_bozic_url() {
	return add_query_arg( 'filter', 'bozic', bu_cat_url( 'slavske-modlice' ) );
}

function bu_pocetna_faq() {
	return array(
		array( 'q' => 'Kako se poručuje?', 'a' => 'Izaberite proizvod, upišite ime ili izaberite boju i kliknite „Poruči preko sajta”: upišete ime, adresu i telefon i potvrdite porudžbinu, bez naloga. Ili kliknite „Poruči preko Messengera”, pa se poruka sa vašim izborom složi sama. <a href="' . esc_url( bu_page_url( 'pomoc' ) ) . '#kako-poruciti">Više u Pomoći</a>' ),
		array( 'q' => 'Kako se plaća?', 'a' => 'Pouzećem, kuriru kad paket stigne. Kartica i nalog nisu potrebni. <a href="' . esc_url( bu_page_url( 'pomoc' ) ) . '#placanje">Više u Pomoći</a>' ),
		array( 'q' => 'Koliko košta dostava?', 'a' => 'Za porudžbine od ' . bu_free_ship_label() . ' dostava je besplatna, a ispod toga je plaćate kuriru po cenovniku Post Express-a. Paket stiže za 1–2 radna dana od slanja. <a href="' . esc_url( bu_page_url( 'pomoc' ) ) . '#dostava">Više u Pomoći</a>' ),
		array( 'q' => 'Kada stiže?', 'a' => 'Proizvodi sa imenom se prave 1–2 radna dana, a kurir nosi još 1–2 radna dana. <a href="' . esc_url( bu_page_url( 'pomoc' ) ) . '#rokovi">Više u Pomoći</a>' ),
		array( 'q' => 'Mogu li ime da napišem ćirilicom?', 'a' => 'Možete. Štampamo tačno kako upišete, latinicom ili ćirilicom.' ),
		array( 'q' => 'Mogu li da pošaljem poklon na drugu adresu?', 'a' => 'Možete, ali primalac plaća kuriru, jer je plaćanje pouzećem.' ),
		array( 'q' => 'Mogu li da vratim proizvod?', 'a' => 'Proizvode bez imena u roku od 14 dana od prijema. Proizvode sa imenom samo zbog greške ili oštećenja. <a href="' . esc_url( bu_page_url( 'pomoc' ) ) . '#reklamacije-i-povracaj">Više u Pomoći</a>' ),
	);
}

function bu_pocetna_faq_ld( $faq ) {
	$faq_ld = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array() );
	foreach ( $faq as $f ) {
		$faq_ld['mainEntity'][] = array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f['a'] ) ) );
	}
	bu_add_jsonld( $faq_ld );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_front_page() ) {
		wp_enqueue_style( 'bumbaru-pocetna', get_template_directory_uri() . '/assets/css/pocetna.css', array( 'bumbaru-fun' ), BUMBARU_THEME_VERSION );
	}
}, 21 );

/** Da li je na početnoj još upisan naslov za jelke, a sezona je prošla. */
function bu_pocetna_stari_seo( $naslov ) {
	return 'ng' !== bu_pocetna_faza() && 0 === strpos( $naslov, 'Ukrasi za jelku' );
}

// Isto i kad naslove ispisuje Yoast.
foreach ( array( 'wpseo_title' => 'title', 'wpseo_opengraph_title' => 'title', 'wpseo_twitter_title' => 'title', 'wpseo_metadesc' => 'desc', 'wpseo_opengraph_desc' => 'desc', 'wpseo_twitter_description' => 'desc' ) as $bu_f => $bu_k ) {
	add_filter( $bu_f, function ( $v ) use ( $bu_k ) {
		if ( ! is_front_page() || empty( $GLOBALS['bu_seo'][ $bu_k ] ) ) {
			return $v;
		}
		$upisan = (string) get_post_meta( (int) get_option( 'page_on_front' ), '_yoast_wpseo_title', true );
		return bu_pocetna_stari_seo( $upisan ) ? $GLOBALS['bu_seo'][ $bu_k ] : $v;
	}, 20 );
}
