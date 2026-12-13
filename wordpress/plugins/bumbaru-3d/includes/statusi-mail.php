<?php
/**
 * Mejl kupcu kad porudžbina pređe u Štampa se / Čeka kurira / Poslata, sa trakom napretka
 * (Primljena → Potvrđena → Štampa se → Čeka kurira → Poslata), kao u 2.6.7.
 */

defined( 'ABSPATH' ) || exit;

/** Tekstovi mejlova po statusu. */
function bumbaru_statusi_mejlovi() {
	return array(
		'stampa-se'   => array(
			'korak'   => 3,
			'subject' => 'Vaša porudžbina #{order_number} se štampa',
			'heading' => 'Vaši pokloni se štampaju',
			'tekst'   => 'Porudžbina je na 3D štampaču. Štampa obično traje nekoliko sati, a veće porudžbine se štampaju preko noći. Javićemo vam kad bude spakovana.',
		),
		'ceka-kurira' => array(
			'korak'   => 4,
			'subject' => 'Porudžbina #{order_number} je spakovana',
			'heading' => 'Paket je spreman',
			'tekst'   => 'Spakovali smo vašu porudžbinu i zakazali slanje. Kurir Post Express-a dolazi po paket, obično sledećeg radnog dana.',
		),
		'poslata'     => array(
			'korak'   => 5,
			'subject' => 'Porudžbina #{order_number} je na putu',
			'heading' => 'Paket je na putu',
			'tekst'   => 'Poslali smo vašu porudžbinu Post Express-om. Stiže za 1–2 radna dana. Plaćate kuriru kad preuzmete paket.',
			'iznos'   => true,
		),
	);
}

/** Traka napretka (HTML za mejl): koraci pre trenutnog su ✓, trenutni je žut. */
function bumbaru_mail_traka( $korak ) {
	$koraci = array( 'Primljena', 'Potvrđena', 'Štampa se', 'Čeka kurira', 'Poslata' );
	$h      = '<table class="bu-mail-track" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:4px 0 24px;border-collapse:separate;border-spacing:0;table-layout:fixed"><tr>';
	foreach ( $koraci as $i => $naziv ) {
		$n     = $i + 1;
		$gotov = $n < $korak;
		$sad   = $n === $korak;
		$bar   = ( $gotov || $sad ) ? '#335A22' : '#E3D7C5';
		$krug  = $gotov ? '#DDF0D0' : ( $sad ? '#F5C137' : '#ffffff' );
		$h    .= '<td valign="top" align="center" style="padding:0 2px;text-align:center">'
			. '<div style="height:8px;border-radius:4px;background-color:' . $bar . ';margin:0 0 8px;font-size:0;line-height:0">&nbsp;</div>'
			. '<div style="display:inline-block;width:26px;height:26px;line-height:26px;border-radius:13px;border:2px solid #312018;background-color:' . $krug . ';font-size:13px;font-weight:800;color:#312018">' . ( $gotov ? '✓' : $n ) . '</div>'
			. '<div style="margin-top:6px;font-size:12px;line-height:1.3;font-weight:' . ( $sad ? 800 : 600 ) . ';color:' . ( $gotov || $sad ? '#312018' : '#4E3E33' ) . ';word-break:break-word">' . esc_html( $naziv ) . '</div></td>';
	}
	return $h . '</tr></table>';
}

class Bumbaru_Email_Status extends WC_Email {
	public $bu_slug;
	public $bu_m;

	public function __construct( $slug, $m ) {
		$this->bu_slug        = $slug;
		$this->bu_m           = $m;
		$labels               = bumbaru_statusi();
		$this->id             = 'bumbaru_status_' . str_replace( '-', '_', $slug );
		$this->customer_email = true;
		$this->title          = 'Status porudžbine: ' . $labels[ $slug ][0];
		$this->description    = 'Mejl kupcu kad porudžbina pređe u status „' . $labels[ $slug ][0] . '”, sa trakom napretka.';
		$this->placeholders   = array( '{order_number}' => '', '{order_date}' => '' );
		add_action( 'woocommerce_order_status_' . $slug . '_notification', array( $this, 'trigger' ), 10, 2 );
		parent::__construct();
	}

	public function get_default_subject() {
		return $this->bu_m['subject'];
	}

	public function get_default_heading() {
		return $this->bu_m['heading'];
	}

	public function get_default_additional_content() {
		return 'Hvala što ste izabrali Bumbaru! Ako imate pitanje, samo odgovorite na ovaj mejl.';
	}

	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();
		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->placeholders['{order_number}'] = $order->get_order_number();
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
		}
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	/** Uputstvo za plaćanje (pouzeće) iz podešavanja načina plaćanja. */
	private function uputstvo( $order ) {
		$gw = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$pm = $order->get_payment_method();
		return isset( $gw[ $pm ] ) && ! empty( $gw[ $pm ]->instructions ) ? (string) $gw[ $pm ]->instructions : '';
	}

	public function get_content_html() {
		$order = $this->object;
		ob_start();
		do_action( 'woocommerce_email_header', $this->get_heading(), $this );
		echo '<p>' . esc_html( sprintf( 'Zdravo %s,', $order->get_billing_first_name() ) ) . '</p>';
		echo '<p>' . esc_html( $this->bu_m['tekst'] ) . '</p>';
		echo bumbaru_mail_traka( (int) $this->bu_m['korak'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $this->bu_m['iznos'] ) && 'cod' === $order->get_payment_method() ) {
			echo '<table role="presentation" width="100%" style="margin:0 0 18px"><tr><td style="background:#FFF5D6;border:2px solid #312018;border-radius:14px;padding:12px 16px;text-align:center"><b>Za plaćanje kuriru: ' . wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) . '</b></td></tr></table>';
		}
		$u = $this->uputstvo( $order );
		if ( $u ) {
			echo wp_kses_post( wpautop( wptexturize( $u ) ) );
		}
		do_action( 'woocommerce_email_order_details', $order, false, false, $this );
		do_action( 'woocommerce_email_order_meta', $order, false, false, $this );
		do_action( 'woocommerce_email_customer_details', $order, false, false, $this );
		$add = $this->get_additional_content();
		if ( $add ) {
			echo wp_kses_post( wpautop( wptexturize( $add ) ) );
		}
		do_action( 'woocommerce_email_footer', $this );
		return ob_get_clean();
	}

	public function get_content_plain() {
		$order = $this->object;
		$t     = $this->get_heading() . "\n\n" . sprintf( 'Zdravo %s,', $order->get_billing_first_name() ) . "\n\n" . $this->bu_m['tekst'] . "\n\n";
		$t    .= 'Primljena → Potvrđena → Štampa se → Čeka kurira → Poslata (sada: korak ' . (int) $this->bu_m['korak'] . ")\n\n";
		if ( ! empty( $this->bu_m['iznos'] ) && 'cod' === $order->get_payment_method() ) {
			$t .= 'Za plaćanje kuriru: ' . wp_strip_all_tags( wc_price( $order->get_total() ) ) . "\n\n";
		}
		$t .= 'Porudžbina #' . $order->get_order_number() . "\n\n" . $this->get_additional_content();
		return $t;
	}
}
