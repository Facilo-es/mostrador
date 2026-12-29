<?php
/**
 * The withdrawal form: two plain steps that work without JavaScript, for guests too.
 *
 * @package Mostrador
 */

namespace Mostrador;

defined( 'ABSPATH' ) || exit;

/**
 * WithdrawalForm.
 */
class WithdrawalForm {

	/**
	 * Statements accepted per hour from one address. High, because some shops see every visitor behind one proxy address.
	 */
	const LIMIT = 30;

	/**
	 * What this request shows: step, values and errors.
	 *
	 * @var array
	 */
	private static $view = array(
		'step'   => 'form',
		'values' => array(),
		'errors' => array(),
	);

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 5 );
	}

	/**
	 * Block and shortcode.
	 */
	public static function register() {
		register_block_type( MOSTRADOR_DIR . 'blocks/withdrawal', array( 'render_callback' => array( __CLASS__, 'render' ) ) );
		add_shortcode( 'mostrador_withdrawal', array( __CLASS__, 'render' ) );
	}

	/**
	 * Clean the three fields.
	 *
	 * @param array $raw Unslashed input.
	 * @return array name, order, email.
	 */
	public static function clean( array $raw ) {
		$out = array();
		foreach ( array(
			'name'  => 100,
			'order' => 200,
			'email' => 200,
		) as $key => $max ) {
			$value       = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
			$out[ $key ] = trim( mb_substr( $value, 0, $max ) );
		}
		return $out;
	}

	/**
	 * Errors by field.
	 *
	 * @param array $v Clean values.
	 * @return array
	 */
	public static function errors( array $v ) {
		$errors = array();
		// Links have no place here, and the receipt would carry them to somebody's inbox.
		$link = '#://|www\.#i';
		if ( '' === $v['name'] || preg_match( $link, $v['name'] ) ) {
			$errors['name'] = __( 'Write your name.', 'facilo-mostrador' );
		}
		if ( '' === $v['order'] || preg_match( $link, $v['order'] ) ) {
			$errors['order'] = __( 'Write the order number.', 'facilo-mostrador' );
		}
		if ( ! is_email( $v['email'] ) ) {
			$errors['email'] = __( 'Write a valid email address.', 'facilo-mostrador' );
		}
		return $errors;
	}

	/**
	 * Transient key for the visitor's address: a salted hash that lasts an hour.
	 *
	 * @return string
	 */
	private static function limit_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = (string) apply_filters( 'mostrador_client_ip', $ip );
		return 'mostrador_wdl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * Count one more and say whether it is over the limit.
	 *
	 * @return bool
	 */
	private static function over_limit() {
		$key  = self::limit_key();
		$data = get_transient( $key );
		if ( ! is_array( $data ) || $data['until'] <= time() ) {
			$data = array(
				'n'     => 0,
				'until' => time() + HOUR_IN_SECONDS,
			);
		}
		++$data['n'];
		set_transient( $key, $data, max( 60, $data['until'] - time() ) );
		return $data['n'] > (int) apply_filters( 'mostrador_withdrawal_limit', self::LIMIT );
	}

	/**
	 * Keep page caches away from anything personal.
	 */
	private static function no_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the constant cache plugins look for.
		}
		nocache_headers();
	}

	/**
	 * Take the posted step before the page is printed.
	 *
	 * There is no nonce on purpose: guests use this form on cached pages, where a nonce would expire,
	 * and it changes nothing for the visitor's session. It only records what they type.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification -- see above.
		if ( ! Withdrawal::enabled() || ! is_singular() ) {
			return;
		}
		if ( isset( $_GET['mostrador_done'] ) ) {
			self::no_cache();
			$done = get_transient( 'mostrador_wd_' . preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['mostrador_done'] ) ) ) );
			if ( is_array( $done ) ) {
				self::$view = array(
					'step'   => 'done',
					'values' => $done,
					'errors' => array(),
				);
			}
			return;
		}
		if ( ! isset( $_POST['mostrador_wd'] ) || ! is_array( $_POST['mostrador_wd'] ) ) {
			if ( is_user_logged_in() && has_block( 'mostrador/withdrawal' ) ) {
				self::no_cache();
			}
			return;
		}
		self::no_cache();
		$raw    = wp_unslash( $_POST['mostrador_wd'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitises each field.
		$step   = isset( $raw['step'] ) && is_scalar( $raw['step'] ) ? sanitize_key( $raw['step'] ) : '';
		$values = self::clean( $raw );
		// phpcs:enable WordPress.Security.NonceVerification
		$errors = 'edit' === $step ? array() : self::errors( $values );

		self::$view = array(
			'step'   => 'edit' === $step || $errors ? 'form' : 'confirm',
			'values' => $values,
			'errors' => $errors,
		);
		// The hidden field only a bot fills in.
		if ( 'confirm' !== $step || $errors || ! empty( $raw['web'] ) ) {
			return;
		}

		// A double click lands on the first result instead of recording it twice.
		$same  = 'mostrador_wdd_' . md5( strtolower( implode( '|', $values ) ) );
		$token = get_transient( $same );
		if ( ! $token ) {
			if ( self::over_limit() ) {
				self::$view['errors'] = array( 'limit' => self::contact() );
				return;
			}
			$token = wp_generate_password( 32, false );
			set_transient( $same, $token, 15 * MINUTE_IN_SECONDS );
			$s = Withdrawal::record( $values['name'], $values['order'], $values['email'] );
			// Only what they typed goes back: nothing about whether the order exists.
			set_transient(
				'mostrador_wd_' . $token,
				array(
					'name'  => $s['name'],
					'order' => $s['order'],
					'email' => $s['email'],
					'time'  => $s['time'],
					'sent'  => $s['receipt'] ? 1 : 0,
				),
				HOUR_IN_SECONDS
			);
		}
		wp_safe_redirect( add_query_arg( 'mostrador_done', $token, get_permalink( get_queried_object_id() ) ) . '#mostrador-withdrawal' );
		exit;
	}

	/**
	 * The way out when the form can't be used.
	 *
	 * @return string
	 */
	private static function contact() {
		/* translators: %s: the shop's email address. */
		return sprintf( __( 'The form can\'t take this right now. Write to us at %s and your withdrawal counts just the same.', 'facilo-mostrador' ), sanitize_email( (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) ) );
	}

	/**
	 * What a logged-in customer finds filled in, plus the order number from the link they followed.
	 *
	 * @return array
	 */
	private static function prefill() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only fills in a field; clean() sanitises it.
		$out  = self::clean( array( 'order' => isset( $_GET['mostrador_order'] ) ? wp_unslash( $_GET['mostrador_order'] ) : '' ) );
		$user = wp_get_current_user();
		if ( $user->exists() ) {
			$customer     = new \WC_Customer( $user->ID );
			$name         = trim( $customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name() );
			$out['name']  = '' !== $name ? $name : $user->display_name;
			$out['email'] = $customer->get_billing_email() ? $customer->get_billing_email() : $user->user_email;
			// An order on their account knows best who bought it. An email match isn't enough: anyone can type any billing email.
			$order = '' !== $out['order'] ? Withdrawal::find( $out['order'], $out['email'] )[0] : null;
			if ( $order && $order->get_customer_id() === $user->ID ) {
				$out['name']  = trim( $order->get_formatted_billing_full_name() ) ? trim( $order->get_formatted_billing_full_name() ) : $out['name'];
				$out['email'] = $order->get_billing_email() ? $order->get_billing_email() : $out['email'];
			}
		}
		return $out;
	}

	/**
	 * The three fields: key => [ label, input type, autocomplete, hint ].
	 *
	 * @return array
	 */
	private static function fields() {
		return array(
			'name'  => array( __( 'Your name', 'facilo-mostrador' ), 'text', 'name', '' ),
			'order' => array( __( 'Order number', 'facilo-mostrador' ), 'text', 'off', __( 'It is in your order email. To return only part of the order, add which products.', 'facilo-mostrador' ) ),
			'email' => array( __( 'Email for your receipt', 'facilo-mostrador' ), 'email', 'email', '' ),
		);
	}

	/**
	 * Summary list of a statement.
	 *
	 * @param array $v Values, with time once sent.
	 * @return string
	 */
	private static function summary( array $v ) {
		$out = '<dl class="mostrador-withdrawal-summary">';
		foreach ( self::fields() as $key => $f ) {
			$out .= '<div><dt>' . esc_html( $f[0] ) . '</dt><dd>' . esc_html( $v[ $key ] ) . '</dd></div>';
		}
		if ( ! empty( $v['time'] ) ) {
			$out .= '<div><dt>' . esc_html__( 'Date and time', 'facilo-mostrador' ) . '</dt><dd>' . esc_html( Withdrawal::when( $v['time'] ) ) . '</dd></div>';
		}
		return $out . '</dl>';
	}

	/**
	 * Print the current step.
	 *
	 * @return string
	 */
	public static function render() {
		wp_enqueue_style( 'mostrador-withdrawal', MOSTRADOR_URL . 'assets/styles/withdrawal.css', array(), MOSTRADOR_VERSION );
		$editor = defined( 'REST_REQUEST' ) && REST_REQUEST;
		if ( ! $editor && ! Withdrawal::enabled() ) {
			return '<div class="mostrador-withdrawal"><p>' . esc_html( self::contact() ) . '</p></div>';
		}
		$step   = self::$view['step'];
		$v      = self::$view['values'] ? self::$view['values'] : self::prefill();
		$errors = self::$view['errors'];
		$out    = '<div class="mostrador-withdrawal" id="mostrador-withdrawal">';

		if ( 'done' === $step ) {
			$out .= '<div role="status"><h2>' . esc_html__( 'We have received your withdrawal', 'facilo-mostrador' ) . '</h2>';
			$sent = $v['sent']
				/* translators: %s: email address. */
				? __( 'We have sent the receipt to %s. The shop will write to you about the next steps.', 'facilo-mostrador' )
				/* translators: %s: email address. */
				: __( 'The receipt for %s has not gone out yet, and we will try again shortly. Save or print this page in the meantime.', 'facilo-mostrador' );
			return $out . '<p>' . esc_html( sprintf( $sent, $v['email'] ) ) . '</p></div>' . self::summary( $v ) . '</div>';
		}

		$out .= '<form method="post" action="' . esc_url( get_permalink( get_queried_object_id() ) . '#mostrador-withdrawal' ) . '">';
		if ( isset( $errors['limit'] ) ) {
			$out .= '<p class="mostrador-withdrawal-error" role="alert">' . esc_html( $errors['limit'] ) . '</p>';
		}
		if ( 'confirm' === $step ) {
			$out .= '<h2>' . esc_html__( 'Check your details and confirm', 'facilo-mostrador' ) . '</h2>';
			$out .= '<p>' . esc_html__( 'I withdraw from the contract for this order.', 'facilo-mostrador' ) . '</p>' . self::summary( $v );
			foreach ( array( 'name', 'order', 'email' ) as $key ) {
				$out .= '<input type="hidden" name="mostrador_wd[' . $key . ']" value="' . esc_attr( $v[ $key ] ) . '">';
			}
			$out .= '<p class="mostrador-withdrawal-hp" aria-hidden="true"><input type="text" name="mostrador_wd[web]" value="" tabindex="-1" autocomplete="off"></p>';
			$out .= '<p class="mostrador-withdrawal-actions"><button type="submit" class="button alt wp-element-button" name="mostrador_wd[step]" value="confirm">' . esc_html__( 'Confirm withdrawal', 'facilo-mostrador' ) . '</button> ';
			$out .= '<button type="submit" class="mostrador-withdrawal-back" name="mostrador_wd[step]" value="edit">' . esc_html__( 'Change the details', 'facilo-mostrador' ) . '</button></p>';
			return $out . '</form></div>';
		}

		$out .= '<p>' . esc_html__( 'Tell us which order you want to withdraw from. You don\'t need to give a reason.', 'facilo-mostrador' ) . '</p>';
		foreach ( self::fields() as $key => $f ) {
			$id   = 'mostrador-wd-' . $key;
			$desc = array_filter( array( '' !== $f[3] ? $id . '-hint' : '', isset( $errors[ $key ] ) ? $id . '-error' : '' ) );
			$out .= '<p class="mostrador-withdrawal-field"><label for="' . $id . '">' . esc_html( $f[0] ) . '</label>';
			$out .= '<input type="' . $f[1] . '" id="' . $id . '" name="mostrador_wd[' . $key . ']" value="' . esc_attr( $v[ $key ] ) . '" autocomplete="' . $f[2] . '" maxlength="' . ( 'name' === $key ? 100 : 200 ) . '" required';
			$out .= ( $desc ? ' aria-describedby="' . esc_attr( implode( ' ', $desc ) ) . '"' : '' ) . ( isset( $errors[ $key ] ) ? ' aria-invalid="true"' : '' ) . '>';
			$out .= '' !== $f[3] ? '<small id="' . $id . '-hint">' . esc_html( $f[3] ) . '</small>' : '';
			$out .= isset( $errors[ $key ] ) ? '<span class="mostrador-withdrawal-error" id="' . $id . '-error" role="alert">' . esc_html( $errors[ $key ] ) . '</span>' : '';
			$out .= '</p>';
		}
		$out .= '<p class="mostrador-withdrawal-actions"><button type="submit" class="button wp-element-button" name="mostrador_wd[step]" value="review">' . esc_html__( 'Continue', 'facilo-mostrador' ) . '</button></p>';
		return $out . '</form></div>';
	}
}
