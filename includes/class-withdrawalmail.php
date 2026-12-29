<?php
/**
 * Emails of the withdrawal function: the link in the order emails, the receipt for the shopper and the notice for the shop.
 *
 * @package Mostrador
 */

namespace Mostrador;

defined( 'ABSPATH' ) || exit;

/**
 * WithdrawalMail.
 */
class WithdrawalMail {

	/**
	 * Cron hook that tries the receipt again.
	 */
	const RETRY = 'mostrador_withdrawal_receipt';

	/**
	 * Minutes to wait before each new try.
	 */
	const WAITS = array( 5, 30, 120 );

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( self::RETRY, array( __CLASS__, 'try_again' ), 10, 3 );
		if ( Settings::get( 'withdrawal_fn' ) ) {
			add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'order_email' ), 25, 4 );
		}
	}

	/**
	 * The sentence of the law's own model information (Annex I.A), split around the address.
	 *
	 * @return string With %s for the address.
	 */
	public static function sentence() {
		/* translators: %s: address of the withdrawal page. */
		return __( 'You can also exercise your right of withdrawal online at %s. If you use this online function, we will send you an acknowledgement of receipt of the withdrawal on a durable medium (for example, by email) without undue delay, including its content and the date and time it was submitted.', 'facilo-mostrador' );
	}

	/**
	 * Where to withdraw, in every order email for the customer.
	 *
	 * @param \WC_Order $order         Order.
	 * @param bool      $sent_to_admin Admin copy.
	 * @param bool      $plain_text    Plain text.
	 * @param object    $email         Email.
	 */
	public static function order_email( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin || ! $order instanceof \WC_Order || ! is_object( $email ) || empty( $email->id ) || ! in_array( $email->id, Emails::email_ids(), true ) || '' === Withdrawal::url() || Withdrawal::statements( $order ) ) {
			return;
		}
		$url   = Withdrawal::all_excluded( $order ) ? '' : Withdrawal::url( $order );
		$lines = Withdrawal::exception_lines( $order );
		if ( $plain_text ) {
			echo "\n" . esc_html( wc_strtoupper( __( 'Right of withdrawal', 'facilo-mostrador' ) ) ) . "\n\n";
			if ( '' !== $url ) {
				echo esc_html( Withdrawal::label() ) . ': ' . esc_url_raw( $url ) . "\n\n" . esc_html( sprintf( self::sentence(), Withdrawal::url() ) ) . "\n";
			}
			foreach ( $lines as $line ) {
				echo esc_html( $line ) . "\n";
			}
			return;
		}
		echo '<div style="margin:24px 0 0;"><h2>' . esc_html__( 'Right of withdrawal', 'facilo-mostrador' ) . '</h2>';
		if ( '' !== $url ) {
			echo '<p style="margin:0 0 12px;"><a href="' . esc_url( $url ) . '"><strong>' . esc_html( Withdrawal::label() ) . '</strong></a></p>';
			echo '<p style="margin:0 0 12px;">' . wp_kses_post( sprintf( esc_html( self::sentence() ), '<a href="' . esc_url( $url ) . '">' . esc_html( Withdrawal::url() ) . '</a>' ) ) . '</p>';
		}
		foreach ( $lines as $line ) {
			echo '<p style="margin:0 0 12px;">' . esc_html( $line ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The statement as rows.
	 *
	 * @param array $s Statement.
	 * @return string HTML.
	 */
	private static function rows( array $s ) {
		$rows = array(
			__( 'Name', 'facilo-mostrador' )          => $s['name'],
			__( 'Order', 'facilo-mostrador' )         => $s['order'],
			__( 'Email', 'facilo-mostrador' )         => $s['email'],
			__( 'Date and time', 'facilo-mostrador' ) => Withdrawal::when( $s['time'] ),
		);
		$out  = '';
		foreach ( $rows as $label => $value ) {
			$out .= '<strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '<br>';
		}
		return '<p>' . $out . '</p>';
	}

	/**
	 * Send with the shop's own email design.
	 *
	 * @param string $to      Address.
	 * @param string $subject Subject.
	 * @param string $body    HTML.
	 * @param string $headers Headers.
	 * @return bool
	 */
	private static function send( $to, $subject, $body, $headers = "Content-Type: text/html\r\n" ) {
		$mailer = WC()->mailer();
		return (bool) $mailer->send( $to, $subject, $mailer->wrap_message( $subject, $body ), $headers );
	}

	/**
	 * The shopper's receipt: what they sent, with the date and time.
	 *
	 * @param array $s Statement.
	 * @return bool
	 */
	public static function receipt( array $s ) {
		$body  = '<p>' . esc_html__( 'This is the receipt for your withdrawal. Keep it.', 'facilo-mostrador' ) . '</p>';
		$body .= '<p>' . esc_html__( 'What you sent us:', 'facilo-mostrador' ) . ' ' . esc_html__( 'I withdraw from the contract for this order.', 'facilo-mostrador' ) . '</p>' . self::rows( $s );
		$body .= '<p>' . esc_html__( 'The shop will write to you about the next steps.', 'facilo-mostrador' ) . '</p><p>' . esc_html( Emails::shop_line() ) . '</p>';
		return self::send( $s['email'], __( 'We have received your withdrawal', 'facilo-mostrador' ), $body );
	}

	/**
	 * Address for the shop's notices: the one that gets new orders.
	 *
	 * @return string
	 */
	private static function shop_address() {
		$new = get_option( 'woocommerce_new_order_settings' );
		$to  = is_array( $new ) && ! empty( $new['recipient'] ) ? $new['recipient'] : get_option( 'admin_email' );
		return (string) apply_filters( 'mostrador_withdrawal_recipient', $to );
	}

	/**
	 * Tell the shop.
	 *
	 * @param array $s Statement.
	 */
	public static function notice( array $s ) {
		$order = $s['order_id'] ? wc_get_order( $s['order_id'] ) : null;
		$lines = array( Withdrawal::warning( $s ) );
		if ( ! $s['receipt'] ) {
			$lines[] = __( 'The receipt for the customer hasn\'t gone out. Mostrador will try again, but check your shop\'s email.', 'facilo-mostrador' );
		}
		if ( $order ) {
			$lines = array_merge( $lines, Withdrawal::exception_lines( $order ) );
		}
		$body = '<p>' . esc_html__( 'A customer has withdrawn from an order. Nothing has been refunded: you decide the next step.', 'facilo-mostrador' ) . '</p>' . self::rows( $s );
		foreach ( array_filter( $lines ) as $line ) {
			$body .= '<p>' . esc_html( $line ) . '</p>';
		}
		if ( $order ) {
			$body .= '<p><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'facilo-mostrador' ) . '</a></p>';
		}
		/* translators: %s: order number as the customer typed it. */
		self::send( self::shop_address(), sprintf( __( 'Withdrawal received: order %s', 'facilo-mostrador' ), $s['order'] ), $body, "Content-Type: text/html\r\nReply-To: " . $s['email'] . "\r\n" );
	}

	/**
	 * Schedule another try at the receipt.
	 *
	 * @param array $s   Statement.
	 * @param int   $try Try number, from 1.
	 */
	public static function retry( array $s, $try ) {
		$waits = self::WAITS;
		if ( isset( $waits[ $try - 1 ] ) ) {
			wp_schedule_single_event( time() + $waits[ $try - 1 ] * MINUTE_IN_SECONDS, self::RETRY, array( $s['id'], (int) $s['order_id'], $try ) );
			return;
		}
		$order = $s['order_id'] ? wc_get_order( $s['order_id'] ) : null;
		if ( $order ) {
			$order->add_order_note( __( 'The withdrawal receipt couldn\'t be sent to the customer. Send it yourself, with the date and time of the withdrawal.', 'facilo-mostrador' ) );
		}
	}

	/**
	 * Try the receipt again.
	 *
	 * @param string $id       Statement ID.
	 * @param int    $order_id Order ID.
	 * @param int    $try      Try number.
	 */
	public static function try_again( $id, $order_id, $try ) {
		$s = Withdrawal::get( (string) $id, (int) $order_id );
		if ( ! $s || $s['receipt'] ) {
			return;
		}
		if ( self::receipt( $s ) ) {
			$s['receipt'] = time();
			Withdrawal::store( $s );
			return;
		}
		self::retry( $s, (int) $try + 1 );
	}
}
