<?php
/**
 * Online withdrawal function (TRLGDCU art. 106 bis): the page, the links, the products
 * without a right of withdrawal and the record on the order. It never refunds anything.
 *
 * @package Mostrador
 */

namespace Mostrador;

defined( 'ABSPATH' ) || exit;

/**
 * Withdrawal.
 */
class Withdrawal {

	/**
	 * Option with the page ID. Kept apart from the settings, so a settings export never carries it.
	 */
	const PAGE = 'mostrador_withdrawal_function_page';

	/**
	 * Order meta with the statements sent from the order's own email.
	 */
	const META = '_mostrador_withdrawal';

	/**
	 * Option with the statements that match no order, or came from another email.
	 */
	const LOOSE = 'mostrador_withdrawals_loose';

	/**
	 * Most statements kept in LOOSE. The shop also gets each one by email.
	 */
	const LOOSE_MAX = 100;

	/**
	 * Product meta with the reason for no right of withdrawal.
	 */
	const EXCEPTION = '_mostrador_no_withdrawal';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'gettext_facilo-mostrador', array( __CLASS__, 'spanish' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'product_line' ), 60, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'order_screen' ) );
		WithdrawalForm::boot();
		WithdrawalMail::boot();
		if ( ! Settings::get( 'withdrawal_fn' ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'bar' ), 5 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'account_action' ), 20, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'order_box' ), 20 );
		add_action( 'woocommerce_view_order', array( __CLASS__, 'order_box' ), 20 );
	}

	/**
	 * Spanish wording for shoppers when WordPress has no Spanish pack for the plugin,
	 * because the law fixes the text of the link and of the button.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Source text.
	 * @return string
	 */
	public static function spanish( $translation, $text ) {
		static $map = null;
		if ( $translation !== $text ) {
			return $translation;
		}
		$locale = determine_locale();
		if ( 'es_ES' !== $locale && ! I18n::falls_back( $locale ) ) {
			return $translation;
		}
		if ( null === $map ) {
			$map = (array) include MOSTRADOR_DIR . 'data/withdrawal-es.php';
		}
		return isset( $map[ $text ] ) ? $map[ $text ] : $translation;
	}

	/**
	 * Whether the function is on. It stays off beside another withdrawal plugin, so there are never two buttons.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return Settings::get( 'withdrawal_fn' ) && '' === SiteCheck::withdrawal_plugin();
	}

	/**
	 * Address of the published page, or '' when the function is off or the page is missing.
	 *
	 * @param \WC_Order|null $order Order to fill in. Only its number travels in the address.
	 * @return string
	 */
	public static function url( $order = null ) {
		if ( ! self::enabled() ) {
			return '';
		}
		$id = (int) get_option( self::PAGE );
		if ( ! $id || 'publish' !== get_post_status( $id ) || '' !== (string) get_post_field( 'post_password', $id ) ) {
			return '';
		}
		$url = (string) apply_filters( 'mostrador_withdrawal_url', (string) get_permalink( $id ) );
		return $order ? add_query_arg( 'mostrador_order', rawurlencode( $order->get_order_number() ), $url ) : $url;
	}

	/**
	 * Create the page, or bring it back.
	 *
	 * @return int Page ID.
	 */
	public static function ensure() {
		$switched = switch_to_locale( get_locale() );
		$title    = __( 'Withdraw from your contract', 'facilo-mostrador' );
		if ( $switched ) {
			restore_previous_locale();
		}
		$slug = sanitize_title( $title );
		$id   = (int) get_option( self::PAGE );
		if ( ! $id || 'page' !== get_post_type( $id ) ) {
			// After a reinstall, reuse the page made before instead of adding a "-2" copy.
			$old = get_page_by_path( $slug, OBJECT, 'page' );
			$id  = $old && false !== strpos( (string) $old->post_content, 'wp:mostrador/withdrawal' ) ? (int) $old->ID : 0;
		}
		if ( $id ) {
			if ( 'trash' === get_post_status( $id ) ) {
				wp_untrash_post( $id );
			}
			if ( 'publish' !== get_post_status( $id ) || '' !== (string) get_post_field( 'post_password', $id ) ) {
				wp_update_post(
					array(
						'ID'            => $id,
						'post_status'   => 'publish',
						'post_password' => '',
					)
				);
			}
		} else {
			$id = (int) wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $title,
					'post_name'      => $slug,
					'post_content'   => '<!-- wp:mostrador/withdrawal /-->',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				)
			);
		}
		update_option( self::PAGE, $id );
		return $id;
	}

	// ---------- Links ----------

	/**
	 * Text of the link, as the law words it.
	 *
	 * @return string
	 */
	public static function label() {
		return __( 'Withdraw from contract here', 'facilo-mostrador' );
	}

	/**
	 * Small stylesheet, on every page because the link is on every page.
	 */
	public static function enqueue() {
		if ( '' !== self::url() ) {
			wp_enqueue_style( 'mostrador-withdrawal', MOSTRADOR_URL . 'assets/styles/withdrawal.css', array(), MOSTRADOR_VERSION );
		}
	}

	/**
	 * The link at the foot of every page.
	 */
	public static function bar() {
		if ( ! Settings::get( 'withdrawal_bar' ) || is_embed() ) {
			return;
		}
		$url = self::url();
		if ( '' !== $url ) {
			echo '<div class="mostrador-withdrawal-bar"><a href="' . esc_url( $url ) . '">' . esc_html( self::label() ) . '</a></div>';
		}
	}

	/**
	 * What an order shows: 'link', 'none' (every product is excluded), 'sent' or ''.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function state( $order ) {
		if ( '' === self::url() || ! $order->has_status( (array) apply_filters( 'mostrador_withdrawal_statuses', array( 'on-hold', 'processing', 'completed' ) ) ) ) {
			return '';
		}
		if ( self::statements( $order ) ) {
			return 'sent';
		}
		// The 14 days count from delivery, which the shop doesn't record, so the link stays for a good while longer.
		$done = $order->get_date_completed();
		$days = (int) apply_filters( 'mostrador_withdrawal_days', 60, $order );
		if ( $done && $done->getTimestamp() < time() - $days * DAY_IN_SECONDS ) {
			return '';
		}
		return self::all_excluded( $order ) ? 'none' : 'link';
	}

	/**
	 * Button in the list of orders in My account.
	 *
	 * @param array     $actions Actions.
	 * @param \WC_Order $order   Order.
	 * @return array
	 */
	public static function account_action( $actions, $order ) {
		if ( $order instanceof \WC_Order && 'link' === self::state( $order ) ) {
			$actions['mostrador-withdrawal'] = array(
				'url'  => self::url( $order ),
				'name' => self::label(),
			);
		}
		return $actions;
	}

	/**
	 * Line under the order, on the thank-you page and in My account.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function order_box( $order_id ) {
		$order = wc_get_order( $order_id );
		$state = $order instanceof \WC_Order ? self::state( $order ) : '';
		if ( '' === $state ) {
			return;
		}
		echo '<div class="mostrador-withdrawal-order">';
		if ( 'link' === $state ) {
			echo '<p><a href="' . esc_url( self::url( $order ) ) . '">' . esc_html( self::label() ) . '</a></p>';
		} elseif ( 'sent' === $state ) {
			$all = self::statements( $order );
			/* translators: %s: date and time. */
			echo '<p>' . esc_html( sprintf( __( 'You sent your withdrawal from this order on %s.', 'facilo-mostrador' ), self::when( end( $all )['time'] ) ) ) . '</p>';
		}
		foreach ( self::exception_lines( $order ) as $line ) {
			echo '<p>' . esc_html( $line ) . '</p>';
		}
		echo '</div>';
	}

	// ---------- Products without a right of withdrawal (art. 103) ----------

	/**
	 * Reasons: key => [ label for the owner, line for the shopper, whether nothing is left of the right ].
	 *
	 * @return array
	 */
	public static function reasons() {
		return array(
			'custom'     => array( __( 'Made to order or personalised', 'facilo-mostrador' ), __( 'No right of withdrawal: it is made to order or personalised.', 'facilo-mostrador' ), true ),
			'perishable' => array( __( 'Spoils or expires quickly', 'facilo-mostrador' ), __( 'No right of withdrawal: it can spoil or expire quickly.', 'facilo-mostrador' ), true ),
			'sealed'     => array( __( 'Sealed for health or hygiene', 'facilo-mostrador' ), __( 'You lose the right of withdrawal if you open the seal, for health or hygiene reasons.', 'facilo-mostrador' ), false ),
			'mixed'      => array( __( 'Mixed with other goods after delivery', 'facilo-mostrador' ), __( 'No right of withdrawal: once delivered, it cannot be separated from other goods.', 'facilo-mostrador' ), true ),
			'media'      => array( __( 'Sealed music, video or software', 'facilo-mostrador' ), __( 'You lose the right of withdrawal if you open the seal.', 'facilo-mostrador' ), false ),
			'press'      => array( __( 'Newspapers and magazines', 'facilo-mostrador' ), __( 'No right of withdrawal: it is a newspaper or magazine.', 'facilo-mostrador' ), true ),
			'dated'      => array( __( 'Booking for a set date', 'facilo-mostrador' ), __( 'No right of withdrawal: it is a booking for a set date.', 'facilo-mostrador' ), true ),
		);
	}

	/**
	 * Line under the price on the product's own page.
	 *
	 * @param string      $html    Price HTML.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function product_line( $html, $product ) {
		if ( ! $product instanceof \WC_Product || ( is_admin() && ! wp_doing_ajax() ) || $product->is_type( 'variation' ) || ! PriceNotes::is_main( $product ) ) {
			return $html;
		}
		$reason = (string) $product->get_meta( self::EXCEPTION );
		$all    = self::reasons();
		return isset( $all[ $reason ] ) ? $html . '<span class="mostrador-notes mostrador-no-withdrawal">' . esc_html( $all[ $reason ][1] ) . '</span>' : $html;
	}

	/**
	 * Exceptions of an order: [ product name, line for the shopper, nothing left of the right ].
	 *
	 * @param \WC_Order $order Order.
	 * @return array[] By item ID; items with the normal right are left out.
	 */
	public static function exceptions( $order ) {
		$out     = array();
		$all     = self::reasons();
		$consent = Checkout::order_consent( $order );
		foreach ( $order->get_items() as $item_id => $item ) {
			$product = wc_get_product( $item->get_product_id() );
			if ( ! $product ) {
				continue;
			}
			$reason = (string) $product->get_meta( self::EXCEPTION );
			if ( isset( $all[ $reason ] ) ) {
				$out[ $item_id ] = array( $item->get_name(), $all[ $reason ][1], $all[ $reason ][2] );
			} elseif ( '' !== $consent && 'digital' === $product->get_meta( '_mostrador_digital' ) ) {
				$out[ $item_id ] = array( $item->get_name(), __( 'No right of withdrawal: it is digital content, and you agreed to receive it straight away.', 'facilo-mostrador' ), true );
			}
		}
		return $out;
	}

	/**
	 * The exceptions as "Product: reason".
	 *
	 * @param \WC_Order $order Order.
	 * @return string[]
	 */
	public static function exception_lines( $order ) {
		$out = array();
		foreach ( self::exceptions( $order ) as $e ) {
			$out[] = wp_strip_all_tags( $e[0] ) . ': ' . $e[1];
		}
		return $out;
	}

	/**
	 * Whether no product of the order keeps any right of withdrawal.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function all_excluded( $order ) {
		$items = count( $order->get_items() );
		$full  = array_filter( wp_list_pluck( self::exceptions( $order ), 2 ) );
		return $items > 0 && count( $full ) === $items;
	}

	// ---------- Statements ----------

	/**
	 * Date and time in the shop's time zone.
	 *
	 * @param int $time Timestamp.
	 * @return string
	 */
	public static function when( $time ) {
		return wp_date( get_option( 'date_format', 'd/m/Y' ) . ' H:i:s', (int) $time ) . ' (' . wp_timezone_string() . ')';
	}

	/**
	 * Statements recorded on an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return array[]
	 */
	public static function statements( $order ) {
		$all = $order->get_meta( self::META );
		return is_array( $all ) ? array_values( $all ) : array();
	}

	/**
	 * Statements that match no order, or came from another email. Oldest first.
	 *
	 * @return array[]
	 */
	public static function loose() {
		$all = get_option( self::LOOSE, array() );
		return is_array( $all ) ? array_values( $all ) : array();
	}

	/**
	 * Save the list of loose statements.
	 *
	 * @param array[] $all Statements.
	 */
	public static function save_loose( $all ) {
		update_option( self::LOOSE, array_slice( array_values( $all ), -self::LOOSE_MAX ), false );
	}

	/**
	 * Order numbers the shopper may have meant: "#123", "123, only the blue shirt", "Order 123".
	 *
	 * @param string $typed What they typed.
	 * @return string[]
	 */
	private static function numbers( $typed ) {
		$out = array( $typed );
		foreach ( preg_split( '/[\s,;]+/u', $typed ) as $part ) {
			if ( preg_match( '/\d/', $part ) ) {
				$out[] = $part;
			}
		}
		$out = array_map(
			static function ( $n ) {
				return strtolower( trim( $n, " \t#.:()nNºª°" ) );
			},
			$out
		);
		return array_values( array_unique( array_filter( $out, 'strlen' ) ) );
	}

	/**
	 * Find the order. A signed-in customer's own orders match whatever email they give for the receipt.
	 *
	 * @param string $typed Order number as typed.
	 * @param string $email Email as typed.
	 * @return array [ \WC_Order|null, whether it is this person's order ].
	 */
	public static function find( $typed, $email ) {
		$numbers = self::numbers( $typed );
		$orders  = wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => 100,
				'type'          => 'shop_order',
			)
		);
		if ( is_user_logged_in() ) {
			$mine   = array(
				'customer_id' => get_current_user_id(),
				'limit'       => 100,
				'type'        => 'shop_order',
			);
			$orders = array_merge( $orders, wc_get_orders( $mine ) );
		}
		foreach ( $numbers as $number ) {
			foreach ( $orders as $order ) {
				if ( strtolower( (string) $order->get_order_number() ) === $number ) {
					return array( $order, true );
				}
			}
		}
		foreach ( $numbers as $number ) {
			$order = ctype_digit( $number ) && strlen( $number ) < 19 ? wc_get_order( (int) $number ) : null;
			if ( $order instanceof \WC_Order && 'shop_order' === $order->get_type() && $number === (string) $order->get_order_number() ) {
				$same = strtolower( (string) $order->get_billing_email() ) === strtolower( $email );
				return array( $order, $same );
			}
		}
		return array( null, false );
	}

	/**
	 * Record a statement and send both emails. The shopper is told the same whether or not an order matched.
	 *
	 * @param string $name  Name.
	 * @param string $typed Order as typed.
	 * @param string $email Email for the receipt.
	 * @return array The statement.
	 */
	public static function record( $name, $typed, $email ) {
		list( $order, $own ) = self::find( $typed, $email );

		$s = array(
			'id'       => wp_generate_password( 20, false ),
			'time'     => time(),
			'name'     => $name,
			'order'    => $typed,
			'email'    => $email,
			'order_id' => $order ? $order->get_id() : 0,
			'own'      => $own ? 1 : 0,
			'receipt'  => 0,
		);
		self::store( $s );
		if ( $order ) {
			$order->add_order_note(
				$own
					/* translators: 1: date and time, 2: email address. */
					? sprintf( __( 'The customer withdrew from this order on %1$s. Receipt address: %2$s. Nothing has been refunded.', 'facilo-mostrador' ), self::when( $s['time'] ), $email )
					/* translators: %s: date and time. */
					: sprintf( __( 'Someone sent a withdrawal for this order on %s from an email that isn\'t the order\'s. Check who sent it. You have the details by email and in Mostrador, Settings, Emails.', 'facilo-mostrador' ), self::when( $s['time'] ) )
			);
		}
		$s['receipt'] = WithdrawalMail::receipt( $s ) ? time() : 0;
		if ( $s['receipt'] ) {
			self::store( $s );
		} else {
			WithdrawalMail::retry( $s, 1 );
		}
		WithdrawalMail::notice( $s );
		do_action( 'mostrador_withdrawal_received', $s );
		return $s;
	}

	/**
	 * Add or update a statement where it belongs.
	 *
	 * @param array $s Statement.
	 */
	public static function store( array $s ) {
		$order = $s['own'] ? wc_get_order( $s['order_id'] ) : null;
		$all   = array_column( $order ? self::statements( $order ) : self::loose(), null, 'id' );

		$all[ $s['id'] ] = $s;
		if ( $order ) {
			$order->update_meta_data( self::META, array_values( $all ) );
			$order->save();
		} else {
			self::save_loose( $all );
		}
	}

	/**
	 * Find a statement again.
	 *
	 * @param string $id       Statement ID.
	 * @param int    $order_id Order ID, 0 for a loose one.
	 * @return array|null
	 */
	public static function get( $id, $order_id ) {
		$order = $order_id ? wc_get_order( $order_id ) : null;
		$all   = array_column( array_merge( $order instanceof \WC_Order ? self::statements( $order ) : array(), self::loose() ), null, 'id' );
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Latest statements, newest first.
	 *
	 * @param int $limit How many.
	 * @return array[]
	 */
	public static function latest( $limit = 10 ) {
		$all    = self::loose();
		$orders = wc_get_orders(
			array(
				'meta_key'     => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one admin tab, few rows.
				'meta_compare' => 'EXISTS',
				'limit'        => 50,
				'orderby'      => 'modified',
				'order'        => 'DESC',
				'type'         => 'shop_order',
			)
		);
		foreach ( $orders as $order ) {
			$all = array_merge( $all, self::statements( $order ) );
		}
		usort(
			$all,
			static function ( $a, $b ) {
				return $b['time'] - $a['time'];
			}
		);
		return array_slice( $all, 0, $limit );
	}

	/**
	 * What the shop should know about a statement, or ''.
	 *
	 * @param array $s Statement.
	 * @return string
	 */
	public static function warning( array $s ) {
		if ( ! $s['order_id'] ) {
			return __( 'No order matches. Look for it by name or email.', 'facilo-mostrador' );
		}
		return $s['own'] ? '' : __( 'The email isn\'t the one on the order. Check who sent it first.', 'facilo-mostrador' );
	}

	/**
	 * The record on the order's admin screen.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function order_screen( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$all = self::statements( $order );
		foreach ( self::loose() as $s ) {
			if ( $order->get_id() === (int) $s['order_id'] ) {
				$all[] = $s;
			}
		}
		foreach ( $all as $s ) {
			echo '<p class="form-field form-field-wide mostrador-withdrawal-record"><strong>' . esc_html__( 'Withdrawal received', 'facilo-mostrador' ) . '</strong><br>';
			echo esc_html( self::when( $s['time'] ) ) . '<br>' . esc_html( $s['name'] . ' · ' . $s['email'] ) . '<br>' . esc_html( $s['order'] );
			$notes = array_filter( array( self::warning( $s ), $s['receipt'] ? '' : __( 'The receipt hasn\'t been sent.', 'facilo-mostrador' ) ) );
			foreach ( array_merge( $notes, self::exception_lines( $order ) ) as $line ) {
				echo '<br><em>' . esc_html( $line ) . '</em>';
			}
			echo '</p>';
		}
	}
}
