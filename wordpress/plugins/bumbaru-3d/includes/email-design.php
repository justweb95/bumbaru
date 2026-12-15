<?php
/**
 * Izgled mejlova (porudžbina primljena, u obradi, završena, nalog…) kao na sajtu:
 * krem pozadina, bela kartica sa tamnim okvirom i „nalepnica” senkom, med-žuto zaglavlje sa logom,
 * tabela porudžbine sa isprekidanim linijama i blok „Šta sledi” u mejlovima kupcu.
 *
 * Boje se zadaju preko opcija WooCommerce-a (pre_option_*), pa važe i kad neko promeni podešavanja,
 * a ostatak ide kroz woocommerce_email_styles (WooCommerce taj CSS upisuje u sam mejl, inline).
 */

defined( 'ABSPATH' ) || exit;

/** Boje sajta (main.css + fun.css). */
function bumbaru_mail_colors() {
	return array(
		'ink'    => '#312018',
		'muted'  => '#4E3E33',
		'honey'  => '#F5C137',
		'hsoft'  => '#FFE7A3',
		'paper'  => '#FFF8EC',
		'raised' => '#F7EDDC',
		'line'   => '#E3D7C5',
		'leaf'   => '#335A22',
		'lsoft'  => '#DDF0D0',
		'sky'    => '#DDEEF7',
		'rose'   => '#FBDCD2',
		'berry'  => '#9A3420',
	);
}

/** Slika iz teme Bumbaru (logo, pčelica). */
function bumbaru_mail_img( $path ) {
	if ( function_exists( 'bu_img' ) ) {
		return bu_img( $path );
	}
	return get_template_directory_uri() . '/assets/img/' . ltrim( $path, '/' );
}

// Boje, logo i tekst u dnu mejla.
$bumbaru_mail_opts = array(
	'woocommerce_email_base_color'            => '#F5C137',
	'woocommerce_email_background_color'      => '#FFF8EC',
	'woocommerce_email_body_background_color' => '#FFFFFF',
	'woocommerce_email_text_color'            => '#312018',
	'woocommerce_email_footer_text_color'     => '#4E3E33',
	'woocommerce_email_header_alignment'      => 'center',
	'woocommerce_email_font_family'           => 'Helvetica',
);
foreach ( $bumbaru_mail_opts as $bumbaru_k => $bumbaru_v ) {
	add_filter( 'pre_option_' . $bumbaru_k, function () use ( $bumbaru_v ) {
		return $bumbaru_v;
	} );
}
unset( $bumbaru_mail_opts, $bumbaru_k, $bumbaru_v );

add_filter( 'pre_option_woocommerce_email_header_image', function () {
	return bumbaru_mail_img( 'brand/logo-tamni.png' );
} );
add_filter( 'pre_option_woocommerce_email_footer_text', function () {
	return 'Bumbaru · ručno pravljeni 3D pokloni · <a href="' . esc_url( home_url( '/' ) ) . '">bumbaru.rs</a><br>Pitanja? Samo odgovorite na ovaj mejl ili pišite na ' . BUMBARU_MAIL . '.';
} );

// Stilovi (dodaju se posle WooCommerce-ovih, pa ih nadjačavaju).
add_filter( 'woocommerce_email_styles', function ( $css ) {
	$c    = bumbaru_mail_colors();
	$font = "'Geologica', 'Segoe UI', Helvetica, Arial, sans-serif";
	$css .= "
body, #wrapper { background-color: {$c['paper']} !important; }
#wrapper { padding: 32px 12px !important; }
#template_container { background-color: #ffffff !important; border: 2px solid {$c['ink']} !important; border-radius: 28px !important; box-shadow: 6px 6px 0 {$c['ink']} !important; overflow: hidden; }
#template_header_image { padding: 8px 0 18px !important; }
#template_header_image img, #template_header_image p img { max-width: 200px !important; height: auto !important; }
#template_header { background-color: {$c['honey']} !important; background-image: linear-gradient(115deg, {$c['hsoft']} 0%, #FFF5D6 48%, {$c['sky']} 100%) !important; border-bottom: 2px solid {$c['ink']} !important; border-radius: 26px 26px 0 0 !important; color: {$c['ink']} !important; }
#header_wrapper { padding: 30px 40px 26px !important; }
#template_header h1, #header_wrapper h1 { color: {$c['ink']} !important; font-family: {$font} !important; font-size: 28px !important; font-weight: 800 !important; line-height: 1.2 !important; text-align: center !important; text-shadow: none !important; margin: 0 !important; }
#body_content { background-color: #ffffff !important; }
#body_content_inner, #body_content_inner p, #body_content td, #body_content th { color: {$c['ink']} !important; font-family: {$font} !important; font-size: 15px !important; line-height: 1.6 !important; }
#body_content_inner { padding: 6px 0 !important; }
h2, h3 { color: {$c['ink']} !important; font-family: {$font} !important; font-weight: 800 !important; }
h2 { font-size: 19px !important; margin: 26px 0 12px !important; }
h2 a { color: {$c['ink']} !important; text-decoration: none !important; }
h3 { font-size: 16px !important; }
a, .link { color: {$c['leaf']} !important; font-weight: 700; }
.td, table.td { border-color: {$c['line']} !important; color: {$c['ink']} !important; }
table.td { border: 2px solid {$c['ink']} !important; border-radius: 18px !important; border-collapse: separate !important; border-spacing: 0 !important; overflow: hidden; }
table.td thead th { background-color: {$c['sky']} !important; border: 0 !important; font-weight: 800 !important; }
table.td tbody td, table.td tbody th { border: 0 !important; border-top: 2px dashed {$c['line']} !important; }
table.td tfoot th, table.td tfoot td { border: 0 !important; border-top: 2px dashed {$c['line']} !important; background-color: {$c['paper']} !important; }
table.td tfoot tr:last-child th, table.td tfoot tr:last-child td { background-color: {$c['hsoft']} !important; font-size: 17px !important; font-weight: 800 !important; }
.order_item td img { border: 2px solid {$c['ink']} !important; border-radius: 12px !important; }
.wc-item-meta, .wc-item-meta li, .wc-item-meta p { color: {$c['muted']} !important; font-size: 13px !important; }
address.address, .address { background-color: {$c['paper']} !important; border: 2px solid {$c['ink']} !important; border-radius: 18px !important; padding: 14px 16px !important; color: {$c['ink']} !important; font-style: normal !important; }
#addresses td { padding: 0 6px !important; }
#template_footer #credit, #template_footer #credit p, #credit { color: {$c['muted']} !important; font-family: {$font} !important; font-size: 13px !important; line-height: 1.6 !important; text-align: center !important; }
#template_footer #credit a, #credit a { color: {$c['ink']} !important; }
.bu-mail-steps td { font-family: {$font} !important; }
/* Tabela porudžbine ima okvir: WooCommerce prvoj i poslednjoj koloni skida unutrašnji razmak (padding 0),
   pa su reči udarale u okvir i ispadale iz njega. Svaka ćelija dobija razmak, a duge reči (mejl, adresa) se lome. */
#body_content table.td > thead > tr > th, #body_content table.td > tbody > tr > td, #body_content table.td > tbody > tr > th,
#body_content table.td > tfoot > tr > th, #body_content table.td > tfoot > tr > td,
#body_content table.email-order-details > thead > tr > th:first-child, #body_content table.email-order-details > tbody > tr > td:first-child,
#body_content table.email-order-details > tfoot > tr > th:first-child, #body_content table.email-order-details > tfoot > tr > td:first-child { padding-left: 16px !important; }
#body_content table.td > thead > tr > th, #body_content table.td > tbody > tr > td, #body_content table.td > tbody > tr > th,
#body_content table.td > tfoot > tr > th, #body_content table.td > tfoot > tr > td,
#body_content table.email-order-details > thead > tr > th:last-child, #body_content table.email-order-details > tbody > tr > td:last-child,
#body_content table.email-order-details > tfoot > tr > th:last-child, #body_content table.email-order-details > tfoot > tr > td:last-child { padding-right: 16px !important; }
#body_content table.td > thead > tr > th, #body_content table.td > tbody > tr > td, #body_content table.td > tbody > tr > th,
#body_content table.td > tfoot > tr > th, #body_content table.td > tfoot > tr > td { padding-top: 12px !important; padding-bottom: 12px !important; overflow-wrap: break-word; }
/* Količina i cena se ne lome (inače tabela na telefonu deli „2.490 din” u tri reda). */
#body_content table.email-order-details > thead > tr > th + th, #body_content table.email-order-details > tbody > tr > td + td { white-space: nowrap; }
#body_content .email-order-details tbody tr:last-child td { padding-bottom: 14px !important; }
#body_content .email-order-details tfoot tr:first-child td, #body_content .email-order-details tfoot tr:first-child th { padding-top: 14px !important; }
#body_content .wc-item-meta p, .email-order-item-meta { overflow-wrap: anywhere; }
/* Zbir (Svega / Dostava / Ukupno / Način plaćanja): novi WooCommerce mejlovi ga crtaju u posebnoj (ugnježdenoj)
   tabeli sa okvirom, pa pravila iznad (samo direktna deca) ne stižu do ćelija i tekst udara u okvir. */
#body_content table.td tfoot th, #body_content table.td tfoot td,
#body_content table.order-totals th, #body_content table.order-totals td,
#body_content .order-totals th, #body_content .order-totals td,
#body_content tr.order-totals > th, #body_content tr.order-totals > td { padding: 10px 16px !important; }
#body_content table.td tfoot tr:first-child th, #body_content table.td tfoot tr:first-child td,
#body_content .order-totals:first-child > th, #body_content .order-totals:first-child > td { padding-top: 16px !important; }
#body_content table.td tfoot tr:last-child th, #body_content table.td tfoot tr:last-child td,
#body_content .order-totals:last-child > th, #body_content .order-totals:last-child > td { padding-bottom: 16px !important; }
#template_container { box-sizing: border-box; max-width: 100% !important; }
#body_content .order-item-data td { padding: 0 !important; }
#body_content .email-order-item-thumbnail { padding-right: 10px !important; }
address.address, .address { word-break: break-all !important; }
#body_content_inner { overflow-wrap: break-word; }
@media screen and (max-width: 600px) {
  #wrapper { padding: 16px 10px 16px 8px !important; }
  #template_container { box-shadow: 4px 4px 0 {$c['ink']} !important; }
  #header_wrapper { padding: 22px 18px 18px !important; }
  #template_header h1, #header_wrapper h1 { font-size: 22px !important; }
  #body_content_inner_cell { padding: 16px 14px !important; }
  #body_content table.td > thead > tr > th, #body_content table.td > tbody > tr > td, #body_content table.td > tbody > tr > th,
  #body_content table.td > tfoot > tr > th, #body_content table.td > tfoot > tr > td { padding: 10px 10px !important; font-size: 14px !important; }
  .bu-mail-steps td.bu-step { display: block !important; width: 100% !important; padding: 0 0 8px !important; }
  #addresses td { display: block !important; width: 100% !important; padding: 0 0 10px !important; }
}
";
	return $css;
} );

/** Blok „Šta sledi” iznad tabele, samo u mejlovima kupcu kad je porudžbina primljena / u obradi. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text, $email ) {
	if ( $sent_to_admin || ! is_object( $email ) || ! in_array( $email->id, array( 'customer_processing_order', 'customer_on_hold_order' ), true ) ) {
		return;
	}
	if ( $plain_text ) {
		echo "\nŠta sledi:\n1. Porudžbina je primljena.\n2. Izrada (3D štampa): 1–2 radna dana. Ako ima ime, proveravamo ga pre štampe.\n3. Šaljemo Post Express-om (1–2 radna dana), plaćate pouzećem.\n\n";
		return;
	}
	$c     = bumbaru_mail_colors();
	$koraci = array(
		array( '1', 'Primljeno', 'Porudžbina je stigla do nas.', $c['lsoft'] ),
		array( '2', 'Izrada', '1–2 radna dana. Ime proveravamo pre štampe.', $c['hsoft'] ),
		array( '3', 'Slanje', 'Post Express 1–2 dana, plaćate pouzećem.', $c['sky'] ),
	);
	?>
	<table class="bu-mail-steps" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:4px 0 26px;border-collapse:separate;border-spacing:0;">
		<tr>
			<td colspan="3" style="padding:0 0 10px;font-size:17px;font-weight:800;color:<?php echo esc_attr( $c['ink'] ); ?>;">
				<img src="<?php echo esc_url( bumbaru_mail_img( 'brand/pcelica.png' ) ); ?>" alt="" width="28" height="28" style="vertical-align:middle;margin-right:6px;border:0;" />Šta sledi
			</td>
		</tr>
		<tr>
			<?php foreach ( $koraci as $i => $k ) : ?>
				<td class="bu-step" valign="top" width="33%" style="padding:<?php echo 0 === $i ? '0 6px 0 0' : ( 2 === $i ? '0 0 0 6px' : '0 3px' ); ?>;">
					<div style="background-color:<?php echo esc_attr( $k[3] ); ?>;border:2px solid <?php echo esc_attr( $c['ink'] ); ?>;border-radius:16px;padding:10px 10px 12px;color:<?php echo esc_attr( $c['ink'] ); ?>;">
						<span style="display:inline-block;width:26px;height:26px;line-height:26px;border-radius:13px;background-color:#ffffff;border:2px solid <?php echo esc_attr( $c['ink'] ); ?>;text-align:center;font-weight:800;font-size:13px;"><?php echo esc_html( $k[0] ); ?></span>
						<div style="margin:8px 0 2px;font-weight:800;font-size:15px;"><?php echo esc_html( $k[1] ); ?></div>
						<div style="font-size:13px;line-height:1.45;color:<?php echo esc_attr( $c['muted'] ); ?>;"><?php echo esc_html( $k[2] ); ?></div>
					</div>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>
	<?php
}, 5, 4 );
