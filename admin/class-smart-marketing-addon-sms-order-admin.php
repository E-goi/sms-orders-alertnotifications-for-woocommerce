<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://www.e-goi.com
 * @since      1.0.0
 *
 * @package    Smart_Marketing_Addon_Sms_Order
 * @subpackage Smart_Marketing_Addon_Sms_Order/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Smart_Marketing_Addon_Sms_Order
 * @subpackage Smart_Marketing_Addon_Sms_Order/admin
 * @author     E-goi <egoi@egoi.com>
 */
class Smart_Marketing_Addon_Sms_Order_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * The ID of parent of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $parent_plugin_name    The ID of parent of this plugin.
	 */
	private $parent_plugin_name = 'egoi-for-wp';

	private $apikey;

	protected $helper;

	public $sms_sent = false;

	/**
	 * The plugin screen hook suffix.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_screen_hook_suffix    The plugin screen hook suffix.
	 */
	private $plugin_screen_hook_suffix;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->helper = new Smart_Marketing_Addon_Sms_Order_Helper();

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

		$apikey       = get_option( 'egoi_api_key' );
		$this->apikey = $apikey['api_key'];

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function smsonw_enqueue_styles() {

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/smart-marketing-addon-sms-order-admin.min.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function smsonw_enqueue_scripts( $hook ) {

			$allowed_hooks = array( 'post.php', 'woocommerce_page_wc-orders', $this->plugin_screen_hook_suffix );
			if ( ! in_array( $hook, $allowed_hooks, true ) ) {
				return;
			}

			wp_enqueue_script( 'smsonw-meta-box-ajax-script', plugin_dir_url( __FILE__ ) . 'js/smsonw_order_action_sms_meta_box.min.js', array( 'jquery' ), $this->version );
			wp_localize_script(
				'smsonw-meta-box-ajax-script',
				'smsonw_meta_box_ajax_object',
				array(
					'ajax_url'   => admin_url( 'admin-ajax.php' ),
					'ajax_nonce' => wp_create_nonce( 'egoi_send_order_sms' ),
				)
			);
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/smart-marketing-addon-sms-order-admin.min.js', array( 'jquery' ), $this->version, false );
			wp_localize_script(
				$this->plugin_name,
				'smsonw_config_ajax_object',
				array(
					'ajax_url'   => admin_url( 'admin-ajax.php' ),
					'ajax_nonce' => wp_create_nonce( 'egoi_add_custom_carrier' ),
				)
			);

	}

	/**
	 * Add an options page to smart marketing menu
	 *
	 * @since  1.0.0
	 */
	public function smsonw_add_options_page() {
		$this->plugin_screen_hook_suffix = add_submenu_page(
			$this->parent_plugin_name,
			__( 'SMS Notifications', 'smart-marketing-addon-sms-order' ),
			__( 'SMS Notifications', 'smart-marketing-addon-sms-order' ),
			'manage_options',
			'smart-marketing-addon-sms-order-config',
			array( $this, 'smsonw_display_plugin_sms_order_config' )
		);
	}

	/**
	 * Render the options page for plugin
	 *
	 * @since  1.0.0
	 */
	public function smsonw_display_plugin_sms_order_config() {
		include_once 'partials/smart-marketing-addon-sms-order-admin-config.php';
	}

	/**
	 * Save sms order configs in WordPress options
	 *
	 * @param $post array
	 *
	 * @return bool
	 */
	public function smsonw_process_config_form( $post ) {

		try {
			$form_id = sanitize_text_field( wp_unslash( $post['form_id'] ) );
			check_admin_referer( $form_id );

			if ( isset( $form_id ) && 'form-sms-order-senders' == $form_id ) {

				$sender = array(
					'sender_hash'  => sanitize_text_field( $post['sender_hash'] ),
					'admin_prefix' => filter_var( sanitize_text_field( $post['admin_prefix'] ), FILTER_SANITIZE_NUMBER_INT ),
					'admin_phone'  => sanitize_text_field( $post['admin_phone'] ),
				);

				$recipients = array();
				foreach ( $this->helper->smsonw_get_order_statuses() as $status => $name ) {
					$recipients = array_merge(
						$recipients,
						array(
							'egoi_sms_order_customer_' . $status => $this->helper->smsonw_sanitize_boolean_field( 'egoi_sms_order_customer_' . $status ),
							'egoi_sms_order_admin_' . $status => $this->helper->smsonw_sanitize_boolean_field( 'egoi_sms_order_admin_' . $status ),
						)
					);
				}

				$egoi_reminders_time       = (int) filter_var( sanitize_text_field( wp_unslash( $post['egoi_reminders_time'] ) ), FILTER_SANITIZE_NUMBER_INT );
				$egoi_email_reminders_time = (int) filter_var( sanitize_text_field( wp_unslash( $post['egoi_email_reminders_time'] ) ), FILTER_SANITIZE_NUMBER_INT );
				// $egoi_reminders_billet_time = (int) filter_var($post['egoi_reminders_billet_time'], FILTER_SANITIZE_NUMBER_INT);

				$recipients = array_merge(
					$recipients,
					array(
						'notification_option'         => $this->helper->smsonw_sanitize_boolean_field( 'notification_option' ),
						'egoi_payment_info'           => $this->helper->smsonw_sanitize_boolean_field( 'egoi_payment_info' ),
						'egoi_reminders'              => $this->helper->smsonw_sanitize_boolean_field( 'egoi_reminders' ),
						'egoi_email_reminders'        => $this->helper->smsonw_sanitize_boolean_field( 'egoi_email_reminders' ),
						'egoi_reminders_time'         => empty( $egoi_reminders_time ) ? 48 : $egoi_reminders_time,
						'egoi_email_reminders_time'   => empty( $egoi_email_reminders_time ) ? 48 : $egoi_email_reminders_time,
						'egoi_payment_info_billet'    => $this->helper->smsonw_sanitize_boolean_field( 'egoi_payment_info_billet' ),
						'egoi_reminders_billet'       => $this->helper->smsonw_sanitize_boolean_field( 'egoi_reminders_billet' ),
						'egoi_email_reminders_billet' => $this->helper->smsonw_sanitize_boolean_field( 'egoi_email_reminders_billet' ),
					// 'egoi_reminders_billet_time' => empty($egoi_reminders_billet_time) ? 48 : $egoi_reminders_billet_time
					)
				);

				update_option( 'egoi_sms_order_sender', wp_json_encode( $sender ) );
				if ( $post['sender_hash'] == 'off' ) {
					delete_option( 'egoi_sms_order_sender' );
				}
				update_option( 'egoi_sms_order_recipients', wp_json_encode( $recipients ) );

			} elseif ( isset( $form_id ) && 'form-sms-order-texts' == $form_id ) {

				$texts = json_decode( get_option( 'egoi_sms_order_texts' ), true );
				$lang  = sanitize_text_field( $post['sms_text_language'] );

				foreach ( $this->helper->smsonw_get_order_statuses() as $status => $name ) {
					if ( trim( $post[ 'egoi_sms_order_text_customer_' . $status ] ) != '' ) {
						$messages[ 'egoi_sms_order_text_customer_' . $status ] = sanitize_textarea_field( trim($post[ 'egoi_sms_order_text_customer_' . $status ]) );
					}
					if ( trim( $post[ 'egoi_sms_order_text_admin_' . $status ] ) != '' ) {
						$messages[ 'egoi_sms_order_text_admin_' . $status ] = sanitize_textarea_field( trim($post[ 'egoi_sms_order_text_admin_' . $status ]) );

					}
				}

				$texts[ $lang ] = $messages;

				update_option( 'egoi_sms_order_texts', wp_json_encode( $texts ) );

			} elseif ( isset( $form_id ) && 'form-sms-order-payment-texts' == $form_id ) {

				$texts  = json_decode( get_option( 'egoi_sms_order_payment_texts' ), true );
				$method = sanitize_text_field( $post['sms_payment_method'] );

				foreach ( $this->helper->smsonw_get_languages() as $code => $lang ) {
					if ( trim( $post[ 'egoi_sms_order_payment_text_' . $code ] ) != '' ) {
						$messages[ 'egoi_sms_order_payment_text_' . $code ] = sanitize_textarea_field( $post[ 'egoi_sms_order_payment_text_' . $code ] );
					}
					if ( trim( $post[ 'egoi_sms_order_reminder_text_' . $code ] ) != '' ) {
						$messages[ 'egoi_sms_order_reminder_text_' . $code ] = sanitize_textarea_field( $post[ 'egoi_sms_order_reminder_text_' . $code ] );
					}
				}

				$texts[ $method ] = $messages;

				update_option( 'egoi_sms_order_payment_texts', wp_json_encode( $texts ) );

			} elseif ( isset( $form_id ) && 'form-email-order-payment-texts' == $form_id ) {

				$texts  = json_decode( get_option( 'egoi_email_order_payment_texts' ), true );
				$method = sanitize_text_field( $post['email_payment_method'] );

				foreach ( $this->helper->smsonw_get_languages() as $code => $lang ) {
					if ( trim( $post[ 'egoi_sms_order_reminder_email_text_' . $code ] ) != '' ) {
						$messages[ 'egoi_sms_order_reminder_email_text_' . $code ] = sanitize_textarea_field( $post[ 'egoi_sms_order_reminder_email_text_' . $code ] );
					}
				}

				$texts[ $method ] = $messages;

				update_option( 'egoi_email_order_payment_texts', wp_json_encode( $texts ) );

			} elseif ( isset( $form_id ) && $form_id == 'form-sms-order-tests' ) {

				$prefix  = filter_var( $post['recipient_prefix'], FILTER_SANITIZE_NUMBER_INT );
				$phone   = sanitize_text_field( $post['recipient_phone'] );
				$message = sanitize_textarea_field( $post['message'] );

				$recipient = $this->helper->smsonw_get_valid_recipient( $phone, null, $prefix );
				$response  = $this->helper->smsonw_send_sms( $recipient, $message, 'test', 0 );

				if ( isset( $response->errorCode ) ) {
					return false;
				}
			} elseif ( isset( $form_id ) && $form_id == 'form-sms-order-tracking-texts' ) {
				unset(
					$post['_wpnonce'],
					$post['_wp_http_referer'],
					$post['form_id']
				);

				update_option( 'egoi_tracking_carriers_urls', wp_json_encode( $post ) );

			} elseif ( isset( $form_id ) && $form_id == 'form-sms-follow-price' ) {
				$follow_price = $this->smsonw_sanitize_popup_settings( $post, array( 'follow_price_message' ) );

				if ( ! isset( $follow_price['follow_price_position'] ) || ! array_key_exists( $follow_price['follow_price_position'], $this->helper->smsonw_admin_follow_price_positions() ) ) {
					$follow_price['follow_price_position'] = 'woocommerce_single_product_summary';
				}

				update_option( 'egoi_sms_follow_price', wp_json_encode( $follow_price ) );
			} elseif ( isset( $form_id ) && $form_id == 'form-sms-order-abandoned-cart' ) {
				update_option( 'egoi_sms_abandoned_cart', wp_json_encode( $this->smsonw_sanitize_popup_settings( $post, array( 'message' ) ) ) );
			}
			return true;
		} catch ( Exception $e ) {
			$this->helper->smsonw_save_logs( 'process_config_form: ' . $e->getMessage() );
		}

	}

	/**
	 * Sanitize the Follow Price / Abandoned Cart settings form.
	 *
	 * Colors must be hex colors or color names, textarea fields keep line breaks, every other field is plain text.
	 *
	 * @param array    $post            Submitted form.
	 * @param string[] $textarea_fields Fields that are multi-line messages.
	 *
	 * @return array
	 */
	private function smsonw_sanitize_popup_settings( $post, $textarea_fields = array() ) {
		unset( $post['_wpnonce'], $post['_wp_http_referer'], $post['form_id'] );

		$clean = array();
		foreach ( $post as $key => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			$key   = sanitize_key( $key );
			$value = wp_unslash( $value );

			if ( substr( $key, -6 ) === '_color' ) {
				// Hex color, or a plain CSS color name such as "red".
				$value         = trim( $value );
				$color         = sanitize_hex_color( $value );
				$clean[ $key ] = $color ? $color : ( preg_match( '/^[a-z]{3,20}$/i', $value ) ? $value : '' );
			} elseif ( in_array( $key, $textarea_fields, true ) ) {
				$clean[ $key ] = sanitize_textarea_field( $value );
			} else {
				$clean[ $key ] = sanitize_text_field( $value );
			}
		}
		return $clean;
	}

	/**
	 * Process SMS reminders (CRON every fifteen minutes)
	 */
	public function smsonw_sms_order_reminder() {
		try {

			if ( date( 'G' ) >= 10 && date( 'G' ) <= 22 ) {

				global $wpdb;

				$table_name = $wpdb->prefix . 'egoi_sms_order_reminders';

				$order_ids = $wpdb->get_col( "SELECT DISTINCT order_id FROM {$table_name}" );

				$orders = $this->helper->smsonw_get_not_paid_orders( 'egoi_reminders_time' );

				if ( isset( $orders ) ) {

					$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );
					$count             = 0;

					foreach ( $orders as $order ) {

						if ( $count >= 40 ) {
							break;
						}

						$order_data = $order->get_data();

						if ( $recipient_options['notification_option'] ) {
							$sms_notification = $this->helper->smsonw_get_order_notification_option( $order->get_id() );
						} else {
							$sms_notification = 1;
						}

						$lang           = $this->helper->smsonw_get_lang( $order->get_billing_country() );
						$messages       = json_decode( get_option( 'egoi_sms_order_payment_texts' ), true );
						$payment_method = $this->helper->smsonw_get_option_payment_method( $order->get_payment_method() );
						$text           = isset( $messages[ $payment_method ][ 'egoi_sms_order_reminder_text_' . $lang ] )
							? $messages[ $payment_method ][ 'egoi_sms_order_reminder_text_' . $lang ]
							: $this->helper->sms_payment_info[ $payment_method ]['reminder'][ $lang ];
						$send_message   = false;

						if ( ! $order->is_paid() && ! in_array( $order->get_id(), $order_ids ) && $sms_notification &&
							$recipient_options['egoi_reminders'] && array_key_exists( $order->get_payment_method(), $this->helper->payment_map ) ) {

							$message      = $this->helper->smsonw_get_tags_content( $order_data, $text );
							$send_message = $message ? true : false;

						} elseif ( ! $order->is_paid() && ! in_array( $order->get_id(), $order_ids ) && $sms_notification &&
							$recipient_options['egoi_reminders_billet'] && $order_data['payment_method'] == 'pagseguro' ) {

							$code = $this->smsonw_get_billet_code( $order->get_id() );
							if ( $code ) {
								$message      = $this->helper->smsonw_get_tags_content( $order_data, $text, $code );
								$send_message = $message ? true : false;
							}
						}

						if ( $send_message ) {
							$recipient = $this->helper->smsonw_get_valid_recipient( $order->get_billing_phone(), $order->get_billing_country() );
							$this->helper->smsonw_send_order_sms( $recipient, $message, $order->get_status(), $order );
							$count++;

							$wpdb->insert(
								$table_name,
								array(
									'time'     => current_time( 'mysql' ),
									'order_id' => $order->get_id(),
								)
							);
						}
					}
				}
			}
		} catch ( Exception $e ) {
			$this->helper->smsonw_save_logs( 'sms_order_reminder: ' . $e->getMessage() );
		}
	}

	/**
	 * Process SMS reminders (CRON every fifteen minutes)
	 */
	public function smsonw_email_order_reminder() {
		try {

			global $wpdb;

			$table_name = $wpdb->prefix . 'egoi_email_order_reminders';

			$order_ids = $wpdb->get_col( "SELECT DISTINCT order_id FROM {$table_name}" );

			$orders = $this->helper->smsonw_get_not_paid_orders( 'egoi_email_reminders_time' );

			if ( isset( $orders ) ) {

				$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );
				$count             = 0;

				foreach ( $orders as $order ) {

					if ( $count >= 40 ) {
						break;
					}

					$order_data = $order->get_data();

					$lang           = $this->helper->smsonw_get_lang( $order->get_billing_country() );
					$messages       = json_decode( get_option( 'egoi_email_order_payment_texts' ), true );
					$payment_method = $this->helper->smsonw_get_option_payment_method( $order->get_payment_method() );
					$text           = isset( $messages[ $payment_method ][ 'egoi_sms_order_reminder_email_text_' . $lang ] )
						? $messages[ $payment_method ][ 'egoi_sms_order_reminder_email_text_' . $lang ]
						: $this->helper->email_payment_info[ $payment_method ]['reminder'][ $lang ];
					$send_message   = false;

					if ( ! $order->is_paid() && ! in_array( $order->get_id(), $order_ids ) &&
						$recipient_options['egoi_email_reminders'] && array_key_exists( $order->get_payment_method(), $this->helper->payment_map ) ) {
							set_transient( 'teste_egoi_1', $order->get_data() );

						$message      = $this->helper->smsonw_get_tags_content( $order_data, $text );
						$send_message = $message ? true : false;

					} elseif ( ! $order->is_paid() && ! in_array( $order->get_id(), $order_ids ) &&
						$recipient_options['egoi_email_reminders_billet'] && 'pagseguro' == $order_data['payment_method'] ) {

						$code = $this->smsonw_get_billet_code( $order->get_id() );
						if ( $code ) {
							$message      = $this->helper->smsonw_get_tags_content( $order_data, $text, $code );
							$send_message = $message ? true : false;
						}
					}

					if ( $send_message && ! empty( $order_data['billing']['email'] ) ) {

						$this->helper->smsonw_send_email( $order_data['billing']['email'], $message, $order->get_id() );
						$count++;

						$wpdb->insert(
							$table_name,
							array(
								'time'     => current_time( 'mysql' ),
								'order_id' => $order->get_id(),
							)
						);
					}
				}
			}
		} catch ( Exception $e ) {
			$this->helper->smsonw_save_logs( 'email_order_reminder: ' . $e->getMessage() );
		}
	}

	/**
	 * Send SMS when order status changed
	 *
	 * @param $order_id
	 * @return bool
	 */
	public function smsonw_order_send_sms_new_status( $order_id ) {

		if ( ! $this->sms_sent ) {
			$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );

			if ( $recipient_options['notification_option'] ) {
				$order = wc_get_order( $order_id );
				$sms_notification = $this->helper->smsonw_get_order_notification_option( $order->get_id() );
			} else {
				$sms_notification = 1;
			}

			$sender = json_decode( get_option( 'egoi_sms_order_sender' ), true );

			if ( empty( $sender ) ) {
				return false;
			}

			$order = wc_get_order( $order_id )->get_data();

			$types = array( 'admin' => $sender['admin_prefix'] . '-' . $sender['admin_phone'] );
			if ( $sms_notification ) {
				$types['customer'] = $order['billing']['phone'];
			}

			foreach ( $types as $type => $phone ) {
				$message = $this->helper->smsonw_get_sms_order_message( $type, $order );
				if ( $message !== false ) {
					$recipient = $type == 'customer' ? $this->helper->smsonw_get_valid_recipient( $phone, $order['billing']['country'] ) : $phone;
					$this->helper->smsonw_send_order_sms( $recipient, $message, $order['status'], $order['id'], 'customer' === $type );
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * Send SMS with payment instructions when order is closed
	 *
	 * @param $order_id
	 */
	public function smsonw_order_send_sms_payment_data( $order_id ) {

		$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );

		$order = wc_get_order( $order_id )->get_data();

		if ( $recipient_options['notification_option'] ) {
			$sms_notification = $this->helper->smsonw_get_order_notification_option( $order_id );
		} else {
			$sms_notification = 1;
		}

		$send_message   = false;
		$lang           = $this->helper->smsonw_get_lang( $order['billing']['country'] );
		$messages       = json_decode( get_option( 'egoi_sms_order_payment_texts' ), true );
		$payment_method = $this->helper->smsonw_get_option_payment_method( $order['payment_method'] );
		$text           = isset( $messages[ $payment_method ][ 'egoi_sms_order_payment_text_' . $lang ] )
			? $messages[ $payment_method ][ 'egoi_sms_order_payment_text_' . $lang ]
			: $this->helper->sms_payment_info[ $payment_method ]['first'][ $lang ];

		if ( $sms_notification && $recipient_options['egoi_payment_info'] && array_key_exists( $order['payment_method'], $this->helper->payment_map ) ) {

			$message      = $this->helper->smsonw_get_tags_content( $order, $text );
			$send_message = $message ? true : false;

		} elseif ( $sms_notification && $recipient_options['egoi_payment_info_billet'] && $payment_method == 'billet' ) {

			$code = $this->smsonw_save_billet( $order_id );
			if ( $code ) {
				$message      = $this->helper->smsonw_get_tags_content( $order, $text, $code );
				$send_message = $message ? true : false;
			}
		}

		if ( $send_message ) {
			$recipient = $this->helper->smsonw_get_valid_recipient( $order['billing']['phone'], $order['billing']['country'] );
			$this->helper->smsonw_send_order_sms( $recipient, $message, 'order', $order_id );
			$this->sms_sent = true;
		}
	}

	/**
	 * Add SMS meta box to order admin page
	 */
	public function smsonw_order_add_sms_meta_box() {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) && wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
		? wc_get_page_screen_id( 'shop-order' )
		: 'shop_order';

		add_meta_box(
			'woocommerce-order-my-custom',
			__( 'Send SMS to buyer', 'smart-marketing-addon-sms-order' ),
			array( $this, 'smsonw_order_display_sms_meta_box' ),
			$screen,
			'side',
			'core'
		);

	}

	/**
	 * Add tracking number meta box to order admin page
	 */
	public function smsonw_order_add_track_number_box() {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) && wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
		? wc_get_page_screen_id( 'shop-order' )
		: 'shop_order';
		add_meta_box(
			'woocommerce-order-my-custom-tracking',
			__( 'SMS Tracking code', 'smart-marketing-addon-sms-order' ),
			array( $this, 'smsonw_order_display_tracking_meta_box' ),
			$screen,
			'side',
			'core'
		);
	}

	/**
	 * The meta box content
	 *
	 * @param $post
	 */
	public function smsonw_order_display_tracking_meta_box( $post ) {
		$order    = wc_get_order( $post->ID )->get_data();
		$codes    = $this->helper->smsonw_get_tracking_codes( $post->ID );
		$carriers = $this->helper->smsonw_get_tracking_carriers( true );
		?>
			<div class="wide" id="egoi_tracking_for_sms">
				<input type="hidden" name="egoi_sms_order_id" id="egoi_send_order_sms_order_id"
					   value="<?php echo esc_attr( $order['id'] ); ?>"/>
				<input type="hidden" name="egoi_sms_order_country" id="egoi_send_order_sms_order_country"
					   value="<?php echo esc_attr( $order['billing']['country'] ); ?>"/>

				<div class="smsonw-tracking-code__list">
					<strong><?php esc_html_e( 'Tracking code:', 'smart-marketing-addon-sms-order' ); ?></strong>
					<ul>
						<?php if(isset($codes) && !empty($codes)) {
							foreach ( $codes as $val ) { ?>
							<li id="<?php echo esc_attr( $val['tracking_code'] ); ?>">
								<span class="tracking-code-link"><?php echo esc_html( $carriers[ $val['carrier'] ] . ': ' ); ?></span>
								<a href="#" class="tracking-code-link" title="<?php echo esc_attr( $carriers[ $val['carrier'] ] ); ?>"><?php echo esc_html( $val['tracking_code'] ); ?></a>
								<a class="egoi_close_x select2-selection__clear" id="tracking-<?php echo esc_attr( $val['tracking_code'] ); ?>"  href="#" >×</a>
								</li>
						<?php }} ?>
					</ul>
				</div>
				<div class="wide" id="egoi_tracking_for_sms_insert" <?php echo ( ! empty( $codes ) ) ? 'disabled' : ''; ?> style="<?php echo ( ! empty( $codes ) ) ? 'display: none;' : ''; ?>">
					<label for="egoi-add-tracking-code"><?php esc_html_e( 'Add tracking code', 'smart-marketing-addon-sms-order' ); ?></label>
					<input type="text" id="egoi-add-tracking-code" value="" style="width: 100%;"/>
					<div style="display: flex;flex-direction: row;flex-wrap: nowrap;">
						<select id="egoi_add_tracking_carrier" style="height: 28px !important;width: 100%;box-sizing: border-box;float: left;">
							<option value=""><?php esc_html_e( 'Select an option...', 'smart-marketing-addon-sms-order' ); ?></option>
							<?php foreach ( $carriers as $key => $carrier ) { ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $carrier ); ?></option>
							<?php } ?>
						</select>
						<div id="egoi_add_tracking" class="button wc-reload" disabled ><span><?php esc_html_e( 'Apply', 'smart-marketing-addon-sms-order' ); ?></span></div>
					</div>
				</div>
			</div>

		<style>
			.egoi_close_x{

				color: #444;
				margin-left: .4em;
				text-decoration: none;
				vertical-align: baseline;
			}
		</style>
		<?php
	}

	/**
	 * The meta box content
	 *
	 * @param $post
	 */
	public function smsonw_order_display_sms_meta_box( $post ) {

		$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );
		$order             = wc_get_order( $post->ID )->get_data();

		if ( $recipient_options['notification_option'] ) {
			$sms_notification = $this->helper->smsonw_get_order_notification_option( $post->ID );
		} else {
			$sms_notification = 1;
		}

		if ( $sms_notification ) {
			$recipient = $order['billing']['phone'];
			?>
			<div id="egoi_send_order_sms">
				<input type="hidden" name="egoi_sms_order_id" id="egoi_send_order_sms_order_id"
					   value="<?php echo esc_attr( $order['id'] ); ?>"/>
				<input type="hidden" name="egoi_sms_order_country" id="egoi_send_order_sms_order_country"
					   value="<?php echo esc_attr( $order['billing']['country'] ); ?>"/>
				<input type="hidden" name="egoi_sms_recipient" id="egoi_send_order_sms_recipient"
					   value="<?php echo esc_attr( $recipient ); ?>"/>
				<p>
					<label for="egoi_send_order_sms_message"><?php esc_html_e( 'Message', 'smart-marketing-addon-sms-order' ); ?></label><br>
					<textarea name="egoi_sms_message" id="egoi_send_order_sms_message" style="width: 100%;"></textarea>
				</p>
				<p>
					<button type="button" class="button" id="egoi_send_order_sms_button"><?php esc_html_e( 'Send', 'smart-marketing-addon-sms-order' ); ?></button>
					<span id="egoi_send_order_sms_error" style="display: none; color: red;"><?php esc_html_e( 'You can\'t send a empty SMS', 'smart-marketing-addon-sms-order' ); ?></span>
					<span id="egoi_send_order_sms_notice" style="display: none;"><?php esc_html_e( 'Sending... Wait please', 'smart-marketing-addon-sms-order' ); ?></span>
				</p>
			</div>
			<?php
		} else {
			esc_html_e( 'The customer doesn\'t want to receive sms', 'smart-marketing-addon-sms-order' );
		}
	}

	/**
	 * Send SMS and add note to admin order page
	 */
	public function smsonw_order_action_sms_meta_box() {
		check_ajax_referer( 'egoi_send_order_sms', 'security' );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( -1, 403 );
		}

		$cellphone = isset( $_POST['recipient'] ) ? sanitize_text_field( wp_unslash( $_POST['recipient'] ) ) : '';
		$country   = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$message   = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
		$order_id  = isset( $_POST['order_id'] ) ? sanitize_key( $_POST['order_id'] ) : '';

		$recipient = $this->helper->smsonw_get_valid_recipient( $cellphone, $country );

		$result = $this->helper->smsonw_send_sms( $recipient, $message, 'order', $order_id );

		if ( ! isset( $result->errorCode ) ) {
			$order = wc_get_order( $order_id );
			$order->add_order_note( 'SMS: ' . esc_html( $message ) );

			$note = array(
				'message' => 'SMS: ' . esc_html( $message ),
				'date'    => esc_html( __( 'added on', 'smart-marketing-addon-sms-order' ) . ' ' . current_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ),
			);
			echo wp_json_encode( $note );
		} else {
			echo wp_json_encode( $result );
		}
		wp_die();
	}

	/**
	 * Add track number
	 */
	public function smsonw_order_add_tracking_number() {
		check_ajax_referer( 'egoi_send_order_sms', 'security' );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( -1, 403 );
		}

		$order_id      = ! empty( $_POST['order_id'] ) ? sanitize_key( $_POST['order_id'] ) : '';
		$tracking_code = ! empty( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$carrier       = ! empty( $_POST['carrier'] ) ? sanitize_text_field( wp_unslash( $_POST['carrier'] ) ) : '';
		$order         = wc_get_order( $order_id );

		if ( method_exists( $order, 'get_meta' ) ) {
			$obj = $order->get_meta( '_tracking_code_egoi' );
		} else {
			$obj = $order->correios_tracking_code;
		}

		$obj = json_decode( $obj, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			$obj = array();
		}

		foreach ( $obj as $track ) {
			if ( false !== array_search( $tracking_code, array_column( $track, 'tracking_code' ) ) ) {
				echo wp_json_encode( array( 'ERROR' => 'ALREADY_EXISTS' ) );
				wp_die();
			}
		}

		$obj[] = array(
			'carrier'       => $carrier,
			'tracking_code' => $tracking_code,
		);

		$order->update_meta_data( '_tracking_code_egoi', wp_json_encode( $obj ) );
		$order->save();


		$order->add_order_note( sprintf( __( 'Added a E-goi tracking: %s', 'smart-marketing-addon-sms-order' ), $tracking_code ) );
		echo wp_json_encode( array( 'RESPONSE' => 'SUCCESS' ) );
		wp_die();
	}

	/*
	 * Delete tracking number
	 * */
	public function smsonw_order_delete_tracking_number() {
		check_ajax_referer( 'egoi_send_order_sms', 'security' );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( -1, 403 );
		}
		$order_id      = ! empty( $_POST['order_id'] ) ? sanitize_key( $_POST['order_id'] ) : 0;
		$tracking_code = ! empty( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$order         = wc_get_order( $order_id );

		if ( method_exists( $order, 'get_meta' ) ) {
			$obj = $order->get_meta( '_tracking_code_egoi' );
		} else {
			$obj = $order->correios_tracking_code;
		}

		$obj = $this->jsonValidOrEmpryArray( $obj );

		$newObjs = array();
		foreach ( $obj as $track ) {
			if ( false == array_search( $tracking_code, array_column( $track, 'tracking_code' ) ) ) {
				continue;
			}
			$newObjs[] = $track;
		}

		$order->update_meta_data( '_tracking_code_egoi', wp_json_encode( $newObjs ) );
		$order->save();
		
		$order->add_order_note( sprintf( __( 'Removed a E-goi tracking: %s', 'woocommerce-correios' ), $tracking_code ) );
		echo wp_json_encode( array( 'RESPONSE' => 'SUCCESS' ) );
		wp_die();
	}

	public function smsonw_add_custom_carrier() {
		check_ajax_referer( 'egoi_add_custom_carrier', 'security' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1, 403 );
		}
		$carrier = ! empty( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$url     = ! empty( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$obj     = get_option( 'egoi_custom_carriers' );

		$obj = $this->jsonValidOrEmpryArray( $obj );

		if ( false !== array_search( $carrier, array_column( $obj, 'carrier' ) ) ) {
			echo wp_json_encode( array( 'ERROR' => __( 'One carrier with the same name already exists!', 'smart-marketing-addon-sms-order' ) ) );
			wp_die();
		}

		$obj[] = array(
			'carrier' => $carrier,
			'url'     => $url,
		);

		update_option( 'egoi_custom_carriers', wp_json_encode( array_values( $obj ) ) );

		echo wp_json_encode( array( 'RESPONSE' => 'SUCCESS' ) );
		wp_die();
	}

	public function smsonw_remove_custom_carrier() {
		check_ajax_referer( 'egoi_add_custom_carrier', 'security' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1, 403 );
		}
		$carrier = ! empty( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$obj     = get_option( 'egoi_custom_carriers' );

		$obj = $this->jsonValidOrEmpryArray( $obj );

		if ( false !== $index = array_search( $carrier, array_column( $obj, 'carrier' ) ) ) {
			unset( $obj[ $index ] );
			update_option( 'egoi_custom_carriers', wp_json_encode( array_values( $obj ) ) );
			echo wp_json_encode( array( 'RESPONSE' => $obj ) );
			wp_die();
		}
		echo wp_json_encode( array( 'ERROR' => __( 'The carrier you are trying to delete was not found.', 'smart-marketing-addon-sms-order' ) ) );
		wp_die();
	}

	private function jsonValidOrEmpryArray( $obj ) {
		$obj = json_decode( $obj, true );
		if ( json_last_error() !== JSON_ERROR_NONE || empty( $obj ) ) {
			$obj = array();
		}
		return $obj;
	}


	/**
	 * Show a error notice if don't have WooCommerce
	 */
	public function smsonw_woocommerce_dependency_notice() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			?>
			<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'To use this plugin, you first need to install WooCommerce', 'smart-marketing-addon-sms-order' ); ?></p>
			</div>
			<?php
		}
	}

	function smsonw_save_billet( $order_id ) {
		$order = wc_get_order( $order_id );
		$data  = $order->get_meta( '_wc_pagseguro_payment_data' );
		if ( isset( $data['link'] ) ) {
			global $wpdb;

			// Unguessable code for the public billet link (column is VARCHAR(16): 8 random bytes = 16 hex).
			$code = bin2hex( random_bytes( 8 ) );

			$wpdb->insert(
				"{$wpdb->prefix}egoi_sms_order_billets",
				array(
					'time'     => current_time( 'mysql' ),
					'order_id' => $order_id,
					'link'     => $data['link'],
					'code'     => $code,
				)
			);

			return $code;
		}
		return false;
	}

	function smsonw_get_billet_code( $order_id ) {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( "SELECT code FROM {$wpdb->prefix}egoi_sms_order_billets WHERE order_id = %s", array( $order_id ) ) );
	}

	function smsonw_billet_endpoint() {
		register_rest_route(
			'smsonw/v1',
			'/billet',
			array(
				'methods'  => 'GET',
				'callback' => array( $this, 'smsonw_billet_redirect' ),
				'permission_callback' => function() {return true;},
				'args'     => array(
					'c' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	function smsonw_billet_redirect( WP_REST_Request $request ) {
		$params = $request->get_query_params( 'c' );

		global $wpdb;

		$link = $wpdb->get_var( $wpdb->prepare( "SELECT link FROM {$wpdb->prefix}egoi_sms_order_billets WHERE code = %s", array( $params['c'] ) ) );

		if ( $link ) {
			wp_redirect( $link );
			exit;
		}
		return 'Not Found';
	}

	/**
	 * Process SMS reminders for abandoned carts (CRON every fifteen minutes)
	 */
	function smsonw_sms_abandoned_cart_process() {

		try {

			if ( date( 'G' ) >= 10 && date( 'G' ) <= 22 ) {
				global $wpdb;

				$table_name = $wpdb->prefix . 'egoi_sms_abandoned_carts';
				$limit_time = 3600 * 96;
				$seconds    = 172800;
				$recipients = json_decode( get_option( 'egoi_sms_order_recipients' ), true );

				if ( ! empty( $recipients['egoi_reminders_time'] ) ) {
					$seconds = 3600 * (int) $recipients['egoi_reminders_time'];
				}

				$startTime = date( 'Y-m-d H:i:s', ( time() - $limit_time ) );
				$endTime   = date( 'Y-m-d H:i:s', ( time() - $seconds ) );

				$filterStatus = 'standby';

				$abandonedCarts = $wpdb->get_results( $wpdb->prepare( "SELECT id, woo_session_key, php_session_key, cellphone FROM {$table_name} WHERE `time` BETWEEN %s AND %s AND status=%s", array( $startTime, $endTime, $filterStatus ) ) );

				if ( ! empty( $abandonedCarts ) ) {
					$count = 0;

					$abandoned_cart_obj = json_decode( get_option( 'egoi_sms_abandoned_cart' ), true );

					foreach ( $abandonedCarts as $cart ) {

						$cart = (array) $cart;

						if ( $count >= 40 ) {
							break;
						}

						$cartUrl = self::getCartUrl( $cart['woo_session_key'], $cart['php_session_key'] );

						if ( empty( $cartUrl ) ) {
							$wpdb->update( $table_name, array( 'status' => 'cart_not_found' ), array( 'id' => $cart['id'] ) );
							continue;
						}

						$shortUrl = json_decode( $this->helper->shortener( $cartUrl, 'wp egoi cart recover' ), true );
						if ( ! empty( $shortUrl['fullLink'] ) ) {
							$cartUrl = $shortUrl['fullLink'];
						}
						$message = null;

						if ( ! empty( $abandoned_cart_obj['message'] ) ) {

							$message = str_replace( array( '%shop_name%', '%link%' ), array( get_bloginfo( 'name' ), $cartUrl ), $abandoned_cart_obj['message'] );

							if ( ! empty( $message ) ) {

								$mesageSend = $this->helper->smsonw_send_sms( $cart['cellphone'], $message, 'abandoned_cart', 0 );

								if ( ! empty( $mesageSend ) ) {
									if ( isset( $mesageSend->errorCode ) ) {
										return false;
									}
									$wpdb->update( $table_name, array( 'status' => 'send' ), array( 'id' => $cart['id'] ) );
								}
								$count++;
							}
						}
					}
				}
			}
		} catch ( Exception $e ) {
			$this->helper->smsonw_save_logs( 'sms_abandoned_cart_process: ' . $e->getMessage() );
		}
	}

	/**
	 * @param $new
	 */
	function update_the_product_price( $new ) {
		$follow_price = json_decode( get_option( 'egoi_sms_follow_price' ), true );
		if ( empty( $follow_price['follow_price_enable'] ) || 'on' !== $follow_price['follow_price_enable'] ) {
			return;
		}
		if ( empty( $follow_price['follow_price_message'] ) || '' === trim( $follow_price['follow_price_message'] ) ) {
			return;
		}

		$product_id = is_object( $new ) && method_exists( $new, 'get_id' ) ? (int) $new->get_id() : 0;
		if ( $product_id <= 0 ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		if ( $new->get_regular_price() != $product->get_regular_price()
		|| $new->get_price() != $product->get_price()
		|| $new->get_sale_price() != $product->get_sale_price() ) {
			$mobiles = $this->getAllMobilesToNotify( $product_id );
			if ( empty( $mobiles ) ) {
				return;
			}

			// Clear the subscriptions first so a repeated save cannot send the same notification again.
			global $wpdb;
			$wpdb->delete( "{$wpdb->prefix}egoi_sms_follow_price", array( 'product_id' => $product_id ), array( '%d' ) );

			$message = $this->prepareMessage( $follow_price['follow_price_message'], $product_id, $product->get_name() );
			foreach ( $mobiles as $notify ) {
				$this->helper->smsonw_send_sms( $notify['mobile'], $message, 'test', 0 );
			}
		}
	}

	function getAllMobilesToNotify( $product_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT mobile From {$wpdb->prefix}egoi_sms_follow_price where  product_id = %s", array( $product_id ) ), ARRAY_A );
	}

	function prepareMessage( $message, $product_id, $product_name ) {
		$url = get_permalink( $product_id );

		$follow_price = json_decode( get_option( 'egoi_sms_follow_price' ), true );
		if ( isset( $follow_price['follow_price_shortener'] ) && $follow_price['follow_price_shortener'] == 'on' ) {
			$url = $this->helper->shortener( $url );
			$url = json_decode($url)->fullLink;
		}

		$message = str_replace( array( '%shop_name%', '%link%', '%product_name%', '%product%' ), array( get_bloginfo( 'name' ), $url, $product_name, $product_name ), $message );

		return str_replace( '%link%', $url, $message );
	}

	/**
	 * Builds the recovery link for an abandoned cart and stores a server side snapshot of its content.
	 *
	 * The link only carries the server generated token (sid_eg); the cart is rebuilt from the snapshot.
	 *
	 * @param string $wc_session WooCommerce session key.
	 * @param string $token      Recovery token stored for the abandoned cart.
	 * @return string|false
	 */
	public static function getCartUrl( $wc_session, $token ) {
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-smart-marketing-addon-sms-order-abandonned-cart.php';

		// Records queued before 2.0.7 used a client controlled cookie as token: never send them.
		if ( ! Smart_Marketing_Addon_Sms_Order_Abandoned_Cart::isServerToken( $token ) ) {
			return false;
		}

		$cartArray = Smart_Marketing_Addon_Sms_Order_Abandoned_Cart::getCartBySessionId( $wc_session );
		if ( empty( $cartArray ) ) {
			return false;
		}

		Smart_Marketing_Addon_Sms_Order_Abandoned_Cart::storeCartSnapshot( $token, $cartArray );

		return add_query_arg( 'sid_eg', $token, wc_get_checkout_url() );
	}

    /**
     * Execute cron tasks every fifteen minutes.
     */
    public function smsonw_execute_cron_tasks() {
        $this->smsonw_sms_order_reminder();
        $this->smsonw_email_order_reminder();
        $this->smsonw_sms_abandoned_cart_process();
    }

}
