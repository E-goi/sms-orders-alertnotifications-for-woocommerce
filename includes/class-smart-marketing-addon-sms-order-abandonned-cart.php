<?php

/**
 * Class Smart_Marketing_Addon_Sms_Order_Abandoned_Cart
 */
class Smart_Marketing_Addon_Sms_Order_Abandoned_Cart {

	const SESSION_TAG_UID             = 'egoi_tracking_uid';
	const SESSION_TAG_RECOVER         = 'sid_eg';
	const EGOI_ABANDONED_CART_STANDBY = 'standby';
	const EGOI_ABANDONED_CART_SEND    = 'send';
	const EGOI_ABANDONED_CART_CLICKED = 'clicked';
	// The "woocommerce" prefix makes WooCommerce bind guest nonces to the customer session.
	const NONCE_ACTION                = 'woocommerce-egoi-public-modal-cellphone';
	const CART_TRANSIENT_PREFIX       = 'egoi_sms_ac_cart_';

	// Public cellphone submissions allowed per client IP per hour.
	const RATE_LIMIT_MAX    = 5;
	const RATE_LIMIT_WINDOW = HOUR_IN_SECONDS;

	protected $helper;

	/**
	 * @return false
	 */
	public function start() {
		if ( ! function_exists( 'WC' ) || empty( WC()->cart ) || empty( WC()->session ) || WC()->cart->is_empty() ) {
			return false;
		}
		$abandoned_cart_obj = json_decode( get_option( 'egoi_sms_abandoned_cart' ), true );

		if ( ! empty( $abandoned_cart_obj['enable'] ) && $abandoned_cart_obj['enable'] == 'on' ) {
			$this->helper = new Smart_Marketing_Addon_Sms_Order_Helper();

			$wooSessionKey = $this->getCartSession();

			if ( ! empty( $wooSessionKey ) && ! empty( $_POST['action'] ) && 'egoiSaveCellphone' === sanitize_text_field( wp_unslash( $_POST['action'] ) ) ) {
				$this->saveCellphoneFromPopup();
			}

			$cellPhone = $this->isKnowNumber();

			if ( empty( $cellPhone ) ) {
				require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-smart-marketing-addon-sms-order-cellphone-popup.php';
				$popUp = new Smart_Marketing_Addon_Sms_Order_Cellphone_Popup();
				$popUp->print_popup();
			} else {

				if ( ! empty( $wooSessionKey ) ) {
					$items = $this->getCartBySessionId( $wooSessionKey );

					if ( ! empty( $items ) ) {
						return $this->manageEgoiAbandonedCart( $wooSessionKey, $cellPhone );
					}
				}
			}
		}
	}

	/**
	 * Validates the popup submission (nonce, rate limit, E.164) and stores the phone in the WooCommerce session.
	 *
	 * @return bool
	 */
	private function saveCellphoneFromPopup() {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return false;
		}

		if ( empty( $_POST['prefixEgoiphone'] ) || empty( $_POST['egoiPhone'] ) ) {
			return false;
		}

		if ( Smart_Marketing_Addon_Sms_Order_Helper::smsonw_public_rate_limit_exceeded( 'abandoned_cart_cellphone', self::RATE_LIMIT_MAX, self::RATE_LIMIT_WINDOW ) ) {
			return false;
		}

		$cellphone = Smart_Marketing_Addon_Sms_Order_Helper::smsonw_normalize_public_phone(
			sanitize_text_field( wp_unslash( $_POST['prefixEgoiphone'] ) ),
			sanitize_text_field( wp_unslash( $_POST['egoiPhone'] ) )
		);

		if ( empty( $cellphone ) ) {
			return false;
		}

		WC()->session->set( self::SESSION_TAG_UID, $cellphone );
		return true;
	}

	/**
	 * @param int $order_id
	 *
	 * @return false
	 */
	public function convertCart( $order_id = 0 ) {
		if ( ! function_exists( 'WC' ) || empty( WC()->session ) ) {
			return false;
		}

		$token = self::sanitizeToken( WC()->session->get( self::SESSION_TAG_RECOVER ) );
		if ( empty( $token ) ) {// didnt came from sms url
			return false;
		}

		try {
			global $wpdb;
			$wpdb->update(
				$wpdb->prefix . 'egoi_sms_abandoned_carts',
				array(
					'status'   => 'sold',
					'order_id' => $order_id,
				),
				array( 'php_session_key' => $token )
			);
			WC()->session->set( self::SESSION_TAG_RECOVER, null );
		} catch ( Exception $e ) {
			// do nothing
		}
	}

	/**
	 * Restores the cart from an SMS recovery link.
	 *
	 * The sid_eg token must match a stored record whose SMS was sent, and it can be used once.
	 * The cart content is loaded from server side data, never from the query string.
	 *
	 * @return bool
	 */
	public static function recoverCartFromLink() {
		if ( empty( $_GET['sid_eg'] ) || ! function_exists( 'WC' ) || empty( WC()->cart ) || empty( WC()->session ) ) {
			return false;
		}

		$token = self::sanitizeToken( wp_unslash( $_GET['sid_eg'] ) );
		if ( empty( $token ) ) {
			return false;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'egoi_sms_abandoned_carts';

		$record = $wpdb->get_row( $wpdb->prepare( "SELECT id, woo_session_key FROM {$table} WHERE php_session_key = %s AND status = %s LIMIT 1", array( $token, self::EGOI_ABANDONED_CART_SEND ) ), ARRAY_A );
		if ( empty( $record ) ) {
			return false;
		}

		// Single use: only the request that moves the record out of "send" restores the cart.
		$updated = $wpdb->update(
			$table,
			array( 'status' => self::EGOI_ABANDONED_CART_CLICKED ),
			array(
				'id'     => $record['id'],
				'status' => self::EGOI_ABANDONED_CART_SEND,
			)
		);
		if ( empty( $updated ) ) {
			return false;
		}

		$items = get_transient( self::CART_TRANSIENT_PREFIX . $token );
		delete_transient( self::CART_TRANSIENT_PREFIX . $token );
		if ( empty( $items ) || ! is_array( $items ) ) {
			// Links sent before the cart snapshot existed: fall back to the stored WooCommerce session.
			$items = self::getCartBySessionId( $record['woo_session_key'] );
		}
		if ( empty( $items ) ) {
			return false;
		}

		WC()->session->set( self::SESSION_TAG_RECOVER, $token );

		// The customer is back: drop any other pending reminder of this session.
		$customer_id = WC()->session->get_customer_id();
		if ( ! empty( $customer_id ) ) {
			$wpdb->delete(
				$table,
				array(
					'woo_session_key' => (string) $customer_id,
					'status'          => self::EGOI_ABANDONED_CART_STANDBY,
				)
			);
		}

		add_filter( 'wc_add_to_cart_message_html', '__return_false' );
		WC()->cart->empty_cart();
		foreach ( $items as $product_id => $quantity ) {
			$product_id = absint( $product_id );
			$quantity   = max( 1, absint( $quantity ) );
			if ( ! $product_id || ! wc_get_product( $product_id ) ) {
				continue;
			}
			WC()->cart->add_to_cart( $product_id, $quantity );
		}

		return true;
	}

	/**
	 * Stores a server side snapshot of the cart for a recovery token.
	 *
	 * @param string $token Recovery token.
	 * @param array  $items product_id => quantity.
	 */
	public static function storeCartSnapshot( $token, $items ) {
		$token = self::sanitizeToken( $token );
		if ( empty( $token ) || empty( $items ) || ! is_array( $items ) ) {
			return;
		}
		set_transient( self::CART_TRANSIENT_PREFIX . $token, $items, 7 * DAY_IN_SECONDS );
	}

	/**
	 * Keeps only the characters a recovery token can have.
	 *
	 * @param mixed $token Token.
	 * @return string
	 */
	public static function sanitizeToken( $token ) {
		if ( ! is_string( $token ) ) {
			return '';
		}
		// "-" and "_" are kept so links sent before 2.0.7 (PHP session ids) still match.
		return substr( preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $token ) ), 0, 64 );
	}

	/**
	 * Whether the token was generated server side by this plugin (32 hex chars).
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	public static function isServerToken( $token ) {
		return is_string( $token ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $token );
	}


	/**
	 * @return bool|string
	 */
	private function isKnowNumber() {
		$cellphone = $this->getCellphoneLogged();
		// not logged
		if ( $cellphone === false ) {
			$cellphone = WC()->session->get( self::SESSION_TAG_UID );
			if ( empty( $cellphone ) || ! is_string( $cellphone ) ) {
				return false;
			}
			$cellphone = sanitize_text_field( $cellphone );
		} elseif ( $cellphone === '' ) {// logged but no phone
			return false;
		}
		return $cellphone;
	}

	/**
	 * WooCommerce session key resolved server side (never read from raw cookies).
	 *
	 * @return string|false
	 */
	private function getCartSession() {
		if ( ! WC()->session->has_session() ) {
			return false;
		}

		$customer_id = WC()->session->get_customer_id();

		return ! empty( $customer_id ) ? (string) $customer_id : false;
	}

	/**
	 * @param $wc_session
	 * @return array|false
	 */
	public static function getCartBySessionId( $wc_session ) {

		global $wpdb;

		$result = $wpdb->get_var( $wpdb->prepare( 'SELECT session_value FROM ' . $wpdb->prefix . 'woocommerce_sessions WHERE session_key = %s', array( $wc_session ) ) );
		if ( empty( $result ) ) {
			return false;
		}
		$session = maybe_unserialize( $result );
		if ( ! is_array( $session ) || empty( $session['cart'] ) ) {
			return false;
		}
		$cart = maybe_unserialize( $session['cart'] );
		if ( ! is_array( $cart ) ) {
			return false;
		}

		$output = array();
		foreach ( $cart as $item ) {
			if ( ! empty( $item['variation_id'] ) ) {
				$output[ $item['variation_id'] ] = $item['quantity'];
				continue;
			}
			$output[ $item['product_id'] ] = $item['quantity'];
		}
		return $output;
	}

	/**
	 * Manages Egoi Abandoned Carts
	 *
	 * @param string $wooSessionKey
	 * @param string $cellPhone
	 * @return bool
	 */
	private function manageEgoiAbandonedCart( $wooSessionKey, $cellPhone ) {
		global $wpdb;

		if ( ! empty( WC()->session->get( self::SESSION_TAG_RECOVER ) ) ) {// came from sms url so is recovering the cart
			return false;
		}

		if ( empty( $wooSessionKey ) || empty( $cellPhone ) ) {
			return false;
		}

		// Server generated, unguessable recovery token sent in the SMS link (sid_eg).
		$token = bin2hex( random_bytes( 16 ) );
		$table = $wpdb->prefix . 'egoi_sms_abandoned_carts';

		$wpdb->delete(
			$table,
			array(
				'woo_session_key' => $wooSessionKey,
				'status'          => self::EGOI_ABANDONED_CART_STANDBY,
			)
		);

		// One pending reminder per phone number.
		$wpdb->delete(
			$table,
			array(
				'cellphone' => $cellPhone,
				'status'    => self::EGOI_ABANDONED_CART_STANDBY,
			)
		);

		$wpdb->insert(
			$table,
			array(
				'time'            => current_time( 'mysql' ),
				'woo_session_key' => $wooSessionKey,
				'php_session_key' => $token,
				'cellphone'       => $cellPhone,
				'status'          => self::EGOI_ABANDONED_CART_STANDBY,
			)
		);

		return true;
	}

	/**
	 * Return false if not logged
	 * empty string if cellphone is not found
	 *
	 * @return bool | string
	 */
	private function getCellphoneLogged() {
		$current_user = wp_get_current_user();
		if ( ! $current_user->exists() ) {
			return false;
		}
		$billing_phone   = get_user_meta( $current_user->ID, 'billing_phone', true );
		$billing_country = get_user_meta( $current_user->ID, 'billing_country', true );
		if ( empty( $billing_phone ) ) {
			return '';}
		return $this->helper->smsonw_get_valid_recipient( $billing_phone, $billing_country );
	}
}
