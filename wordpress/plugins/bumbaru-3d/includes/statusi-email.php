<?php
/**
 * Mejl kupcu kad porudžbina pređe u jedan od novih statusa (statusi.php).
 * Izgled je isti kao ostali mejlovi (email-design.php): naslov, pozdrav, tekst, traka sa koracima i porudžbina.
 */

defined( 'ABSPATH' ) || exit;

class Bumbaru_Status_Email extends WC_Email {

	/** @var array Podaci statusa iz bumbaru_statusi(). */
	public $status = array();

	/** @var string Slug statusa (bez wc-). */
	public $slug = '';

	public function __construct( $slug, $s ) {
		$this->slug           = $slug;
		$this->status         = $s;
		$this->id             = 'bumbaru_status_' . str_replace( '-', '_', $slug );
		$this->customer_email = true;
		$this->title          = 'Status porudžbine: ' . $s['naziv'];
		$this->description    = 'Mejl kupcu kad porudžbinu stavite u status „' . $s['naziv'] . '” (' . $s['opis'] . ').';
		$this->email_group    = 'order-updates';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);
		add_action( 'woocommerce_order_status_' . $slug . '_notification', array( $this, 'trigger' ), 10, 2 );
		parent::__construct();
	}

	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();
		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
		}
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	public function get_default_subject() {
		return $this->status['tema'];
	}

	public function get_default_heading() {
		return $this->status['naslov'];
	}

	public function get_default_additional_content() {
		return 'Hvala što ste izabrali Bumbaru! Ako imate pitanje, samo odgovorite na ovaj mejl.';
	}

	private function pozdrav( $order ) {
		$ime = trim( (string) $order->get_billing_first_name() );
		return $ime ? 'Zdravo ' . $ime . ',' : 'Zdravo,';
	}

	public function get_content_html() {
		$order = $this->object;
		$c     = bumbaru_mail_colors();
		ob_start();
		do_action( 'woocommerce_email_header', $this->get_heading(), $this );
		echo '<p>' . esc_html( $this->pozdrav( $order ) ) . '</p>';
		echo '<p>' . esc_html( $this->status['tekst'] ) . '</p>';
		echo bumbaru_status_traka_mail( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( 'poslata' === $this->slug ) {
			$br = bumbaru_posiljka( $order );
			echo '<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:0 0 24px;"><tr><td style="background-color:' . esc_attr( $c['lsoft'] ) . ';border:2px solid ' . esc_attr( $c['ink'] ) . ';border-radius:16px;padding:14px 16px;word-break:break-word;">'
				. '<strong>Za plaćanje kuriru: ' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong>'
				. ( $br ? '<br>Broj pošiljke: <strong>' . esc_html( $br ) . '</strong><br><a href="https://www.posta.rs/lat/alati/pracenje-posiljke.aspx">Pratite paket na posta.rs</a>' : '' )
				. '</td></tr></table>';
		}
		do_action( 'woocommerce_email_order_details', $order, false, false, $this );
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
		$out   = $this->get_heading() . "\n\n" . $this->pozdrav( $order ) . "\n\n" . $this->status['tekst'] . "\n\n";
		$k     = bumbaru_status_korak( $order->get_status() );
		foreach ( bumbaru_status_koraci() as $i => $n ) {
			$out .= ( $i <= $k ? '[x] ' : '[ ] ' ) . $n . "\n";
		}
		if ( 'poslata' === $this->slug && bumbaru_posiljka( $order ) ) {
			$out .= "\nBroj pošiljke: " . bumbaru_posiljka( $order ) . " (praćenje: https://www.posta.rs/lat/alati/pracenje-posiljke.aspx)\n";
		}
		ob_start();
		do_action( 'woocommerce_email_order_details', $order, false, true, $this );
		do_action( 'woocommerce_email_customer_details', $order, false, true, $this );
		$out .= "\n" . ob_get_clean();
		$add  = $this->get_additional_content();
		if ( $add ) {
			$out .= "\n" . wp_strip_all_tags( wptexturize( $add ) ) . "\n";
		}
		return $out;
	}
}
