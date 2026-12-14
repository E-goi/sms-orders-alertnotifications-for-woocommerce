<?php

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * Helper class
 *
 * @link       https://www.e-goi.com
 * @since      1.0.0
 *
 * @package    Smart_Marketing_Addon_Sms_Order
 * @subpackage Smart_Marketing_Addon_Sms_Order/includes
 */

/**
 * This class defines all generic attributes and methods.
 *
 * @since      1.0.0
 * @package    Smart_Marketing_Addon_Sms_Order
 * @subpackage Smart_Marketing_Addon_Sms_Order/includes
 * @author     E-goi <egoi@egoi.com>
 */
class Smart_Marketing_Addon_Sms_Order_Helper {


	/**
	 * Plugin key.
	 */
	const PLUGINKEY = '2f711c62b1eda65bfed5665fbd2cdfc9';

	/**
	 * E-goi apikey.
	 *
	 * @var string $apikey e-goi apikey.
	 */
	private $apikey;

	/**
	 * Payments descriptions.
	 *
	 * @var array $payment_map all payments descriptions.
	 */
	public $payment_map = array(
		'eupago_multibanco' => array(
			'ent' => '_eupago_multibanco_entidade',
			'ref' => '_eupago_multibanco_referencia',
			'val' => '_order_total',
		),
		'easypay_mb'        => array(
			'ent' => '',
			'ref' => '',
			'val' => '_order_total',
		),
		'easypay_mb_2'      => array(
			'ent' => '',
			'ref' => '',
			'val' => '_order_total',
		),
		'sibs_multibanco'   => array(
			'ent' => '',
			'ref' => '',
			'val' => '_order_total',
		),
		'hipaymultibanco'   => array(
			'ent' => '',
			'ref' => '',
			'val' => '_order_total',
		),
		'lusopaygateway'    => array(// todo:validate name
			'ent' => '',
			'ref' => '',
			'val' => '_order_total',
		),
		/*
		'eupago_mbway' => array(
			'ref' => '_eupago_mbway_referencia',
			'val' => '_order_total'
		),*/
		'multibanco_ifthen_for_woocommerce' => array(
			'ent' => '_multibanco_ifthen_for_woocommerce_ent',
			'ref' => '_multibanco_ifthen_for_woocommerce_ref',
			'val' => '_multibanco_ifthen_for_woocommerce_val',
		),
	);

	/**
	 * Payment foreign table.
	 *
	 * @var array $payment_foreign_table payment foreign table.
	 */
	public $payment_foreign_table = array(
		'easypay_mb'      => array(
			'table'    => 'easypay_notifications',
			'order_id' => 't_key',
			'ref'      => 'ep_reference',
			'ent'      => 'ep_entity',
		),
		'easypay_mb_2'    => array(
			'table'    => 'easypay_notifications_2',
			'order_id' => 't_key',
			'ref'      => 'ep_reference',
			'ent'      => 'ep_entity',
		),
		'sibs_multibanco' => array(
			'table'    => 'sibs_transaction',
			'order_id' => 'order_no',
			'ref'      => 'additional_information',
			'ent'      => 'additional_information',
		),
		'hipaymultibanco' => array(
			'table'    => 'woocommerce_hipay_mb',
			'order_id' => 'order_id',
			'ref'      => 'reference',
			'ent'      => 'entity',
		),
		'lusopaygateway'  => array(
			'table'    => 'magnimeiosreferences',
			'order_id' => 'id_order',
			'ref'      => 'refMB',
			'ent'      => 'entidade',
		),
	);

	/**
	 * Multibanco options.
	 *
	 * @var array $multibanco_bypass multibanco options.
	 */
	public $multibanco_bypass = array( 'lusopaygateway', 'hipaymultibanco', 'easypay_mb', 'easypay_mb_2' );

	/**
	 * Sms information messages.
	 *
	 * @var array $sms_payment_info sms information messages.
	 */
	public $sms_payment_info = array(
		'multibanco' => array(
			'first'    => array(
				'en'    => 'Hello, your order at %shop_name% is waiting for MB payment. Use Ent. %ent% Ref. %ref% Value %total%%currency% Thank you',
				'es'    => 'Hola, su pedido en %shop_name% está esperando el pago MB - Ent. %ent% Ref. %ref% Valor %total%%currency% Gracias',
				'pt'    => 'Olá, a sua encomenda em %shop_name% está aguardar pagamento MB use Ent. %ent% Ref. %ref% Valor %total%%currency% Obrigado',
				'pt_BR' => 'Olá, a sua encomenda em %shop_name% está aguardar pagamento MB use Ent. %ent% Ref. %ref% Valor %total%%currency% Obrigado',
			),
			'reminder' => array(
				'en'    => 'Hello, we remind you that your order at %shop_name% is waiting for MB. Use Ent. %ent% Ref. %ref% Value %total%%currency% Thank you',
				'es'    => 'Hola, recordamos que su pedido en %shop_name% está esperando el pago MB - Ent. %ent% Ref. %ref% Valor %total%%currency% Gracias',
				'pt'    => 'Olá, lembramos que a sua encomenda em %shop_name% está aguardar pagamento MB use Ent. %ent% Ref. %ref% Valor %total%%currency% Obrigado',
				'pt_BR' => 'Olá, lembramos que a sua encomenda em %shop_name% está aguardar pagamento MB use Ent. %ent% Ref. %ref% Valor %total%%currency% Obrigado',
			),
		),
		'billet'     => array(
			'first'    => array( 'pt_BR' => 'Obrigado pela sua encomenda! Pague por %payment_method% usando este Link %billet_url%' ),
			'reminder' => array( 'pt_BR' => 'Olá %billing_name%, relembramos o link para pagamento %billet_url%' ),
		),
	);

	/**
	 * Email information messages.
	 *
	 * @var array $email_payment_info email information messages.
	 */
	public $email_payment_info = array(
		'multibanco' => array(
			'reminder' => array(
				'en'    => 'Hello, we remind you that your order at %shop_name% is waiting for MB.

%mb_table%
                
Thank you',
				'es'    => 'Hola, recordamos que su pedido en %shop_name% está esperando el pago MB.

%mb_table%
                
Gracias',
				'pt'    => 'Olá, lembramos que a sua encomenda em %shop_name% está aguardar pagamento MB.

%mb_table%
                
Obrigado',
				'pt_BR' => 'Olá, lembramos que a sua encomenda em %shop_name% está aguardar pagamento MB.
                
%mb_table% 
                
Obrigado',
			),
		),
		'billet'     => array(
			'reminder' => array( 'pt_BR' => 'Olá %billing_name%, relembramos o link para pagamento %billet_url%' ),
		),
	);

	/**
	 * Sms new status information messages.
	 *
	 * @var array $sms_text_new_status Sms new status information messages..
	 */
	public $sms_text_new_status = array(
		'pt'    => array(
			'egoi_sms_order_text_customer_pending'    => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se pendente de pagamento. Obrigado',
			'egoi_sms_order_text_customer_processing' => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se em processamento. Obrigado',
			'egoi_sms_order_text_customer_on-hold'    => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se aguardar confirmação de pagamento. Obrigado',
			'egoi_sms_order_text_customer_completed'  => 'Olá, %billing_name% a sua encomenda em %shop_name% está concluída. Obrigado',
			'egoi_sms_order_text_customer_cancelled'  => 'Olá, %billing_name% a sua encomenda em %shop_name% está cancelada. Obrigado',
			'egoi_sms_order_text_customer_refunded'   => 'Olá, %billing_name% a sua encomenda em %shop_name% foi reembolsada. Obrigado',
			'egoi_sms_order_text_customer_failed'     => 'Olá, %billing_name% a sua encomenda em %shop_name% falhou. Obrigado',
		),
		'en'    => array(
			'egoi_sms_order_text_customer_pending'    => 'Hello, %billing_name% Your order at %shop_name% is pending payment. Thank you',
			'egoi_sms_order_text_customer_processing' => 'Hi, %billing_name% Your order at %shop_name% is currently processing. Thank you',
			'egoi_sms_order_text_customer_on-hold'    => 'Hi, %billing_name% Your order at %shop_name% is waiting for payment confirmation. Thank you',
			'egoi_sms_order_text_customer_completed'  => 'Hi, %billing_name% Your order at %shop_name% is now complete. Thank you',
			'egoi_sms_order_text_customer_cancelled'  => 'Hello, %billing_name% Your order at %shop_name% is canceled. Thank you',
			'egoi_sms_order_text_customer_refunded'   => 'Hi, %billing_name% Your order at %shop_name% was refunded. Thank you',
			'egoi_sms_order_text_customer_failed'     => 'Hello, %billing_name% Your order at %shop_name% failed. Thank you',
		),
		'es'    => array(
			'egoi_sms_order_text_customer_pending'    => 'Hola, %billing_name% su pedido en %shop_name% se encuentra pendiente de pago. Gracias',
			'egoi_sms_order_text_customer_processing' => 'Hola, %billing_name% su pedido en %shop_name% se encuentra en proceso. Gracias',
			'egoi_sms_order_text_customer_on-hold'    => 'Hola, %billing_name% su pedido en %shop_name% está esperando la confirmación de pago. Gracias',
			'egoi_sms_order_text_customer_completed'  => 'Hola, %billing_name% su pedido en %shop_name% ha finalizado. Gracias',
			'egoi_sms_order_text_customer_cancelled'  => 'Hola, %billing_name% su pedido en %shop_name% está cancelada. Gracias',
			'egoi_sms_order_text_customer_refunded'   => 'Hola, %billing_name% su pedido en %shop_name% se ha reembolsado. Gracias',
			'egoi_sms_order_text_customer_failed'     => 'Hola, %billing_name% su pedido en %shop_name% à fracasado. Gracias',
		),
		'pt_BR' => array(
			'egoi_sms_order_text_customer_pending'    => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se pendente de pagamento. Obrigado',
			'egoi_sms_order_text_customer_processing' => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se em processamento. Obrigado',
			'egoi_sms_order_text_customer_on-hold'    => 'Olá, %billing_name% a sua encomenda em %shop_name% encontra-se aguardar confirmação de pagamento. Obrigado',
			'egoi_sms_order_text_customer_completed'  => 'Olá, %billing_name% a sua encomenda em %shop_name% está concluída. Obrigado',
			'egoi_sms_order_text_customer_cancelled'  => 'Olá, %billing_name% a sua encomenda em %shop_name% está cancelada. Obrigado',
			'egoi_sms_order_text_customer_refunded'   => 'Olá, %billing_name% a sua encomenda em %shop_name% foi reembolsada. Obrigado',
			'egoi_sms_order_text_customer_failed'     => 'Olá, %billing_name% a sua encomenda em %shop_name% falhou. Obrigado',
		),
	);

	/**
	 * Currencies.
	 *
	 * @var array $currency currencies.
	 */
	public $currency = array(
		'EUR' => '€',
		'USD' => '$',
		'GBP' => '£',
		'BRL' => 'R$',
	);

	/**
	 * List of SMS text tags.
	 *
	 * @var array $sms_text_tags List of SMS text tags.
	 */
	public $sms_text_tags = array(
		'order_id'       => '%order_id%',
		'order_status'   => '%order_status%',
		'total'          => '%total%',
		'currency'       => '%currency%',
		'payment_method' => '%payment_method%',
		'reference'      => '%ref%',
		'entity'         => '%ent%',
		'shop_name'      => '%shop_name%',
		'billing_name'   => '%billing_name%',
		'billet_URL'     => '%billet_url%',
		'tracking_name'  => '%tracking_name%',
		'tracking_code'  => '%tracking_code%',
		'tracking_url'   => '%tracking_url%',
	);

	/**
	 * List of email text tags.
	 *
	 * @var array email_text_tags List of email text tags.
	 */
	public $email_text_tags = array(
		'order_id'       => '%order_id%',
		'order_status'   => '%order_status%',
		'total'          => '%total%',
		'currency'       => '%currency%',
		'payment_method' => '%payment_method%',
		'reference'      => '%ref%',
		'entity'         => '%ent%',
		'shop_name'      => '%shop_name%',
		'billing_name'   => '%billing_name%',
		'billet_URL'     => '%billet_url%',
		'tracking_name'  => '%tracking_name%',
		'tracking_code'  => '%tracking_code%',
		'tracking_url'   => '%tracking_url%',
		'mb_table'       => '%mb_table%',
	);

	/**
	 * E-goi API Client.
	 *
	 * @var SoapClient
	 */
	protected $egoi_api_client;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		try {
			require_once plugin_dir_path( __DIR__ ) . '../smart-marketing-for-wp/includes/class-egoi-for-wp-apiv3.php';

			$apikey       = get_option( 'egoi_api_key' );
			$this->apikey = $apikey['api_key'];

			$this->egoi_api_client = new EgoiApiV3( $this->apikey );

			$result = $this->egoi_api_client->ping();

			if(!$result){
				$this->egoi_api_client = false;
			}
		} catch ( Exception $e ) {
			$this->egoi_api_client = false;
		}

	}

	/**
	 * Get soap error.
	 *
	 * @return bool
	 */
	public function smsonw_get_soap_error() {
		if ( empty( $this->egoi_api_client ) ) {
			return true;
		}
		return false;
	}


	/**
	 * Get order status.
	 *
	 * @return array
	 */
	public function smsonw_get_order_statuses() {
		return array(
			'pending'    => __( 'Pending payment', 'smart-marketing-addon-sms-order' ),
			'processing' => __( 'Processing', 'smart-marketing-addon-sms-order' ),
			'on-hold'    => __( 'On Hold', 'smart-marketing-addon-sms-order' ),
			'completed'  => __( 'Completed', 'smart-marketing-addon-sms-order' ),
			'cancelled'  => __( 'Cancelled', 'smart-marketing-addon-sms-order' ),
			'refunded'   => __( 'Refunded', 'smart-marketing-addon-sms-order' ),
			'failed'     => __( 'Failed', 'smart-marketing-addon-sms-order' ),
		);
	}

	/**
	 * Get languages.
	 *
	 * @return array
	 */
	public function smsonw_get_languages() {
		return array(
			'en'    => __( 'English', 'smart-marketing-addon-sms-order' ),
			'es'    => __( 'Spanish', 'smart-marketing-addon-sms-order' ),
			'pt'    => __( 'Portuguese', 'smart-marketing-addon-sms-order' ),
			'pt_BR' => __( 'Brazilian Portuguese', 'smart-marketing-addon-sms-order' ),
		);
	}

	/**
	 * Get payment methods.
	 *
	 * @return array
	 */
	public function smsonw_get_payment_methods() {
		return array(
			'multibanco' => __( 'Multibanco (euPago, IfthenPay, easypay, hipaymultibanco, sibs, lusopay)', 'smart-marketing-addon-sms-order' ),
			'billet'     => __( 'PagSeguro', 'smart-marketing-addon-sms-order' ),
		);
	}

	/**
	 * Function to get cellphone senders from E-goi account
	 *
	 * @return array with senders
	 */
	public function smsonw_get_senders() {
		try{
			
			if ( empty( $this->egoi_api_client ) ) {
				return array();
			}
	
			return json_decode( $this->egoi_api_client->getSenders( 'cellphone' ) );
		}catch (Exception $e){
			return array();
		}
	}

	  
	/**
	 * Get Balance.
	 *
	 * @return string
	 */
	public function smsonw_get_balance() {

		try{
			
			if ( empty( $this->egoi_api_client ) ) {
				return '0.00$';
			}
	
			$response = $this->egoi_api_client->getMyAccount(false);

			return $response['balance_info']['balance'] . $this->currency[ $response['balance_info']['currency']];

		}catch (Exception $e){
			return '0.00$';
		}
	}

	/**
	 * Get not paid orders over 48 hours.
	 *
	 * @param double $time Time duration.
	 *
	 * @return mixed
	 */
	public function smsonw_get_not_paid_orders( $time ) {

		$recipients = json_decode( get_option( 'egoi_sms_order_recipients' ), true );
		$limit_time = 3600 * 96;
		$seconds    = 172800;

		if ( ! empty( $recipients[ $time ] ) ) {
			$seconds = 3600 * (int) $recipients[ $time ];
		}

		$args = array(
			'status'       => array(
				'pending',
				'on-hold',
				'wc-on-hold',
				'wc-pending',
			),
			'date_created' => ( time() - $limit_time ) . '...' . ( time() - $seconds ),
			'limit'        => -1,
		);
		return wc_get_orders( $args );
	}

	/**
	 * Get SMS text from configs
	 *
	 * @param string $recipient_type Recipient type.
	 * @param array  $order order information.
	 *
	 * @return bool|mixed
	 */
	public function smsonw_get_sms_order_message( $recipient_type, $order ) {
		$recipients = json_decode( get_option( 'egoi_sms_order_recipients' ), true );
		$texts      = json_decode( get_option( 'egoi_sms_order_texts' ), true );
		$lang       = $this->smsonw_get_lang( $order['billing']['country'] );

		if ( isset( $texts[ $lang ][ 'egoi_sms_order_text_' . $recipient_type . '_' . $order['status'] ] )
			&& isset( $recipients[ 'egoi_sms_order_' . $recipient_type . '_' . $order['status'] ] )
			&& 1 == $recipients[ 'egoi_sms_order_' . $recipient_type . '_' . $order['status'] ]
		) {
			return $this->smsonw_get_tags_content( $order, $texts[ $lang ][ 'egoi_sms_order_text_' . $recipient_type . '_' . $order['status'] ] );
		} elseif ( isset( $this->sms_text_new_status[ $lang ][ 'egoi_sms_order_text_' . $recipient_type . '_' . $order['status'] ] )
			&& isset( $recipients[ 'egoi_sms_order_' . $recipient_type . '_' . $order['status'] ] )
			&& 1 == $recipients[ 'egoi_sms_order_' . $recipient_type . '_' . $order['status'] ]
		) {
			return $this->smsonw_get_tags_content( $order, $this->sms_text_new_status[ $lang ][ 'egoi_sms_order_text_' . $recipient_type . '_' . $order['status'] ] );
		}
		return false;
	}

	/**
	 * Get language.
	 *
	 * @param string $country Country code.
	 *
	 * @return bool|string
	 */
	public function smsonw_get_lang( $country ) {
		$country_codes = unserialize( EFWP_COUNTRY_CODES );
		$lang          = $country_codes[ $country ]['language'];
		$lang_allowed  = array( 'en', 'pt', 'es' );
		if ( 'pt-BR' === $lang ) {
			return 'pt_BR';
		} elseif ( in_array( substr( $lang, 0, 2 ), $lang_allowed ) ) {
			return substr( $lang, 0, 2 );
		}
		return 'en';
	}

	/**
	 * Get data table.
	 *
	 * @param string $method Method.
	 * @param string $action Action.
	 * @param string $order_id Order id.
	 */
	private function priv_get_data_table( $method, $action, $order_id ) {
		global $wpdb;

		$easy_pay_query = sprintf(
			"SELECT %s as %s FROM %s%s WHERE %s = '%s'",
			$this->payment_foreign_table[ $method ][ $action ], // $method=easy_pay $action=ref|ent result = ep_reference|ep_entity.
			$action,
			$wpdb->prefix,
			$this->payment_foreign_table[ $method ]['table'],
			$this->payment_foreign_table[ $method ]['order_id'],
			$order_id
		);

		$result = $wpdb->get_results( $wpdb->prepare( $easy_pay_query ), ARRAY_A );
		if ( 'sibs_multibanco' === $method ) {
			$ent_eref = explode( '|', $result[0][ $action ] );
			if ( 'ref' === $action ) {
				return $ent_eref[1];
			} else {
				return $ent_eref[0];
			}
		}

		if ( ! empty( $result[0][ $action ] ) ) {
			return $result[0][ $action ];
		}
	}

	/**
	 * Get order payment instructions.
	 *
	 * @param string $order Order.
	 * @param string $field Field.
	 *
	 * @return bool
	 */
	public function smsonw_get_payment_data( $order, $field ) {
		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			// HPOS usage is enabled.
			$order = wc_get_order($order['id'] );

			if(isset( $this->payment_map[ $order->get_payment_method() ][ $field ] ) ){
				$payment_field = $this->payment_map[ $order->get_payment_method() ][ $field ];

				return $order->get_meta( $payment_field );
			}

		} else {
			// Traditional CPT-based orders are in use.
			$order_meta = get_post_meta( $order['id'] );

			if ( key_exists( $order['payment_method'], $this->payment_foreign_table ) ) {
				return $this->priv_get_data_table( $order['payment_method'], $field, $order['id'] );
			}

			if ( isset( $this->payment_map[ $order['payment_method'] ][ $field ] ) ) {
				$payment_field = $this->payment_map[ $order['payment_method'] ][ $field ];
				return $order_meta[ $payment_field ][0];
			}
		}
		
		return false;
	}

	/**
	 * Prepare recipient to E-goi.
	 *
	 * @param string $phone Phone.
	 * @param string $country CountryCode.
	 * @param string $prefix Prefix.
	 */
	public function smsonw_get_valid_recipient( $phone, $country, $prefix = null ) {
		$prefix    = preg_replace( '/[^0-9]/', '', $prefix );
		$recipient = preg_replace( '/[^0-9]/', '', $phone );

		if ( $prefix ) {
			return $prefix . '-' . $recipient;
		} elseif ( $country ) {

			$prefixes = unserialize( EFWP_COUNTRY_CODES );
			$len      = strlen( $prefixes[ $country ]['prefix'] );
			if ( substr( $recipient, 0, $len ) !== $prefixes[ $country ]['prefix'] ) {
				return $prefixes[ $country ]['prefix'] . '-' . $recipient;
			} else {
				return substr( $recipient, 0, $len ) . '-' . substr( $recipient, $len );
			}
		} else {
			if ( ! file_exists( plugin_dir_path( __DIR__ ) . '../smart-marketing-for-wp/includes/class-egoi-for-wp.php' ) ) {
				return $phone;
			}
			require_once plugin_dir_path( __DIR__ ) . '../smart-marketing-for-wp/includes/class-egoi-for-wp.php';
			if ( ! class_exists( 'Egoi_For_Wp' ) || ! method_exists( 'Egoi_For_Wp', 'smsnf_get_valid_phone' ) ) {
				return $phone; }
			$phone = Egoi_For_Wp::smsnf_get_valid_phone( $phone );
		}

		return $phone;
	}

	/**
	 * Replace tags with order data.
	 *
	 * @param string $order Order.
	 * @param string $message Message.
	 * @param mixed  $billet_code Code.
	 * @param bool   $html        True when the message is sent as HTML (e-mail): the text and every tag value
	 *                            are escaped, only the Multibanco table keeps its markup.
	 * @return string
	 */
	public function smsonw_get_tags_content( $order, $message, $billet_code = false, $html = false ) {
		$codes        = $this->smsonw_get_tracking_codes( $order['id'] );
		$carriers     = $this->smsonw_get_tracking_carriers( true );
		$carriers_url = $this->smsonw_get_tracking_carriers_urls( true );

		$entity    = $this->smsonw_get_payment_data( $order, 'ent' );
		$reference = $this->smsonw_get_payment_data( $order, 'ref' );
		$lang      = $this->smsonw_get_lang( $order['billing']['country'] );
		$mb_image  = plugin_dir_url( __FILE__ ) . '../admin/img/multibanco-logo.png';

		$tags = array(
			'%order_id%'       => $order['id'],
			'%order_status%'   => $order['status'],
			'%total%'          => $order['total'],
			'%currency%'       => $order['currency'],
			'%payment_method%' => $order['payment_method'],
			'%ref%'            => $this->smsonw_get_payment_data( $order, 'ref' ),
			'%ent%'            => $this->smsonw_get_payment_data( $order, 'ent' ),
			'%shop_name%'      => get_bloginfo( 'name' ),
			'%billing_name%'   => $this->smsonw_clean_customer_text( $order['billing']['first_name'] . ' ' . $order['billing']['last_name'] ),

			'%tracking_name%'  => ( isset( $codes[0]['carrier'] ) && isset( $carriers[ $codes[0]['carrier'] ] ) )
				? $carriers[ $codes[0]['carrier'] ]
				: '',

			'%tracking_code%'  => ( isset( $codes[0]['tracking_code'] ) )
				? $codes[0]['tracking_code']
				: '',

			'%tracking_url%'   => ( isset( $carriers_url[ $codes[0]['carrier'] ] ) )
				? $carriers_url[ $codes[0]['carrier'] ]
				: '',
			'%mb_table%'       => $this->smsonw_get_mb_table_html(
				$entity,
				$reference,
				$order['total'] . $order['currency'],
				$mb_image,
				$lang
			),
		);

		if ( $billet_code ) {
			$tags['%billet_url%'] = get_site_url( null, '/wp-json/smsonw/v1/billet?c=' . $billet_code );
			$order_data           = wc_get_order( $order['id'] );
			$data                 = $order_data->get_meta( '_wc_pagseguro_payment_data' );
			if ( strpos( $data['method'], 'Billet' ) !== false ) {
				$tags['%payment_method%'] = 'Boleto';
			} elseif ( strpos( $data['method'], 'Bank Transfer' ) !== false ) {
				$tags['%payment_method%'] = 'Transferência Bancária';
			}
		}

		if ( false === $reference ) {
			$message = str_replace( 'Ref. %ref%', '', $message );
			unset( $tags['%ref%'] );
		}
		if ( false === $entity ) {
			$message = str_replace( 'Ent. %ent%', '', $message );
			unset( $tags['%ent%'] );
		}

		if ( $html ) {
			$message = esc_html( $message );
			foreach ( $tags as $tag => $content ) {
				if ( '%mb_table%' !== $tag ) {
					$tags[ $tag ] = esc_html( (string) $content );
				}
			}
		}

		// One pass: text that comes from a tag value (e.g. a billing name such as "%mb_table%") is never expanded again.
		return strtr( $message, array_map( 'strval', $tags ) );
	}

	/**
	 * Get Multibanco html table.
	 *
	 * @param string $entity Entity number.
	 * @param string $reference Reference number.
	 * @param double $total Value.
	 * @param string $img_src MB image source.
	 * @param string $lang Language.
	 */
	public function smsonw_get_mb_table_html( $entity, $reference, $total, $img_src, $lang ) {
		$img = '';
		$ins = 'Payment instructions';
		$ent = 'Entity: ';
		$ref = 'Reference: ';
		$val = 'Value: ';

		if ( 'es' === $lang ) {
			$ins = 'Instrucciones de pago';
			$ent = 'Entidad: ';
			$ref = 'Referencia: ';
			$val = 'valor: ';
		} elseif ( 'pt' === $lang || 'pt-BR' === $lang ) {
			$ins = 'Instruções de pagamento';
			$ent = 'Entidade: ';
			$ref = 'Referência: ';
			$val = 'Valor: ';
		}

		$entity    = esc_html( (string) $entity );
		$reference = esc_html( (string) $reference );
		$total     = esc_html( (string) $total );

		$img = '<img src="' . esc_url( $img_src ) . '" style="width:70%;display:block;margin-left: auto; margin-right: auto; padding:10px 0 10px 0">';

		$content = '<table style="width:50%;margin-left: auto !important; margin-right: auto !important;" >
        <tbody>
        <tr>
          <th colspan="2" style="width:100%;padding:10px 10px 10px 10px">' . $ins . ' ' . $img . '</th>
        </tr>
        <tr >
          <td style="padding:20px 0px 10px 0px">
            ' . $ent . '</td>
            <td style="text-align:right;">' . $entity . '</td>
        </tr>
        <tr>
        <td style="padding:10px 0px 10px 0px">' . $ref . '</td>
        <td style="text-align:right;">' . $reference . '</td>
        </tr>
        <tr>
        <td style="padding:10px 0px 20px 0px">' . $val . '</td>
        <td style="text-align:right;">' . $total . '</td>
        </tr>
        </tbody>
      </table>';

		return $content;
	}

	/**
	 * Method to send SMS
	 *
	 * @param string $recipient Recipient.
	 * @param string $message Message to deliver.
	 * @param string $type Message type.
	 * @param string $order_id Order id.
	 * @param bool   $gsm If the sending message is sent with gsm format.
	 * @param int    $max_count Max sms sent.
	 *
	 * @return mixed
	 */
	public function smsonw_send_sms( $recipient, $message, $type, $order_id, $gsm = false, $max_count = 3 ) {
		$url = 'https://slingshot.egoiapp.com/api/v2/sms/messages/action/send/single';

		$sender = json_decode( get_option( 'egoi_sms_order_sender' ), true );

		if ( empty( $sender['sender_hash'] ) ) {
			return false;
		}

		// GSM 03.38 only when the text allows it, otherwise unicode (accents like "ã" or "ç" are not GSM).
		$encoding = $this->smsonw_is_gsm_text( $message ) ? 'gsm0338' : 'unicode';

		$sms_params = array(
			'to'       => $recipient,
			// The option key is legacy: it stores the sender_id returned by the senders API.
			'from'     => $sender['sender_hash'],
			'textBody' => $message,
			'encoding' => $encoding,
			'maxCount' => (int) $max_count,
		);

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'body'    => wp_json_encode( $sms_params ),
				'headers' => array(
					'Apikey'       => $this->apikey,
					'Content-Type' => 'application/json',
				),
			)
		);

		// Never break the checkout because of the SMS.
		if ( is_wp_error( $response ) ) {
			error_log( 'smart-marketing-addon-sms-order: order ' . $order_id . ' (' . $type . '): ' . $response->get_error_message() );
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			error_log( 'smart-marketing-addon-sms-order: order ' . $order_id . ' (' . $type . '): HTTP ' . $code );
			return false;
		}

		$sms_counter = get_option( 'egoi_sms_counter' );
		$counter     = $sms_counter ? $sms_counter + 1 : 1;
		update_option( 'egoi_sms_counter', $counter );

		return wp_json_encode( wp_remote_retrieve_body( $response ) );
	}

	/**
	 * Check if a text only has GSM 03.38 characters.
	 *
	 * @param string $text Text to check.
	 *
	 * @return bool
	 */
	public function smsonw_is_gsm_text( $text ) {
		$gsm = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€\f";
		return 1 === preg_match( '/^[' . preg_quote( $gsm, '/' ) . ']*$/u', $text );
	}

	/**
	 * Read the customer SMS notification option of an order (HPOS compatible).
	 *
	 * @param int $order_id Order id.
	 *
	 * @return bool
	 */
	public function smsonw_get_order_notification_option( $order_id ) {
		$order = wc_get_order( $order_id );

		return $order ? (bool) $order->get_meta( 'egoi_notification_option' ) : false;
	}

	/**
	 * Method to send SMS
	 *
	 * @param string $email Email to send information.
	 * @param string $message Message to be sent.
	 * @param string $order Order.
	 *
	 * @return mixed
	 */
	public function smsonw_send_email( $email, $message, $order ) {

		$subject = '[' . get_bloginfo( 'name' ) . ']:' . __( 'Order', 'smart-marketing-addon-sms-order' ) . ' #' . $order . ' - ' . __( 'Payment reminder', 'smart-marketing-addon-sms-order' );
		// $message comes from smsonw_get_tags_content( ..., true ): already escaped, except the Multibanco table.
		$content = str_replace( array( '\n' ), '<br>', $message );

		$title     = get_bloginfo( 'name' );
		$thumbnail = '';
		$blog_info = array(
			'title'       => get_bloginfo( 'name' ),
			'url'         => home_url( '/' ),
			'description' => get_bloginfo( 'description' ),
		);

		$template_file = apply_filters( 'egoi_email_remider', plugin_dir_path( __DIR__ ) . '../smart-marketing-for-wp/admin/partials/emailcampaignwidget/email_campaign.php', $title, $content, $thumbnail, $blog_info );

		ob_start();
		include $template_file;
		$template = ob_get_contents();
		ob_end_clean();

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$result = wp_mail( $email, $subject, '<td><tr>' . $template . '</tr></td>', $headers );

		return $result;
	}

	/**
	 * Clean text typed by the customer before it goes into an SMS or e-mail sent by the shop.
	 *
	 * Removes HTML, links and domain names, and limits the length, so the shop messages
	 * cannot carry attacker text such as phishing links.
	 *
	 * @param string $text       Customer text (e.g. billing name).
	 * @param int    $max_length Maximum length.
	 *
	 * @return string
	 */
	public function smsonw_clean_customer_text( $text, $max_length = 50 ) {
		$text = wp_strip_all_tags( (string) $text );
		// Only characters used in names: no ":", "/", "@", "%", "<", ">" left to build a link or a tag.
		$text = preg_replace( "/[^\\p{L}\\p{M}\\p{N} '.\\-]+/u", ' ', $text );
		// Then drop anything that still looks like a domain name ("evil.pt", "www.evil.com") or an IPv4 address.
		$text = preg_replace( '/[\\p{L}\\p{N}-]+(?:\\.[\\p{L}\\p{N}-]+)*\\.[\\p{L}]{2,}/u', ' ', $text );
		$text = preg_replace( '/\\d{1,3}(?:\\s*\\.\\s*\\d{1,3}){3}/u', ' ', $text );
		$text = trim( preg_replace( '/\\s+/u', ' ', $text ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max_length ) : substr( $text, 0, $max_length );
	}

	/**
	 * Whether a recipient in the "prefix-number" format is an E.164 compliant number.
	 *
	 * @param string $recipient Recipient.
	 *
	 * @return bool
	 */
	public static function smsonw_is_valid_recipient( $recipient ) {
		if ( ! is_string( $recipient ) || ! preg_match( '/^([1-9][0-9]{0,3})-([0-9]{4,14})$/', $recipient, $parts ) ) {
			return false;
		}
		$total = strlen( $parts[1] ) + strlen( $parts[2] );
		return $total >= 7 && $total <= 15;
	}

	/**
	 * Send an SMS triggered by an order (status change, payment data, reminder).
	 *
	 * Orders can be created by anyone through the checkout, so these SMS are limited:
	 * - the customer number must be valid, with a cap per number (stops flooding one person);
	 * - orders placed by guests, or by accounts without any paid order (anyone can register), have a cap
	 *   per customer IP and a global cap per hour. The order IP comes from forwarding headers and can be
	 *   forged, so the global cap is what bounds the cost.
	 *
	 * @param string       $recipient Recipient ("prefix-number").
	 * @param string       $message   Message.
	 * @param string       $type      SMS type.
	 * @param WC_Order|int $order     Order.
	 * @param bool         $customer  True for the customer SMS, false for the shop admin SMS.
	 *
	 * @return mixed|false Result of smsonw_send_sms, or false when the SMS was not sent.
	 */
	public function smsonw_send_order_sms( $recipient, $message, $type, $order, $customer = true ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order );
		}
		if ( ! $order ) {
			return false;
		}

		if ( $customer ) {
			$recipient = self::smsonw_strip_national_zeros( $recipient );
			if ( ! self::smsonw_is_valid_recipient( $recipient ) ) {
				return false;
			}
		}

		$limits = array();

		if ( $customer ) {
			$limits[] = array( 'egoi_sms_order_num_' . md5( $recipient ), (int) apply_filters( 'egoi_sms_order_max_per_number', 6, $order ), DAY_IN_SECONDS );
		}

		if ( ! self::smsonw_is_trusted_customer( $order ) ) {
			$ip = (string) $order->get_customer_ip_address();
			if ( '' !== $ip ) {
				$limits[] = array( 'egoi_sms_order_ip_' . md5( $ip ), (int) apply_filters( 'egoi_sms_order_max_per_ip', 20, $order ), HOUR_IN_SECONDS );
			}
			$limits[] = array( 'egoi_sms_order_guest_total', (int) apply_filters( 'egoi_sms_order_max_guest_per_hour', 100, $order ), HOUR_IN_SECONDS );
		}

		// Check every limit before counting, so a blocked SMS does not use up the other limits.
		foreach ( $limits as $limit ) {
			if ( self::smsonw_limit_reached( $limit[0], $limit[1] ) ) {
				return false;
			}
		}
		foreach ( $limits as $limit ) {
			self::smsonw_limit_hit( $limit[0], $limit[2] );
		}

		return $this->smsonw_send_sms( $recipient, $message, $type, $order->get_id() );
	}

	/**
	 * Keep a color only if it is a hex color or a plain CSS color name ("red"); anything else gives "".
	 *
	 * Used when saving the settings and when printing them inside <style>, so values saved by older versions are covered.
	 *
	 * @param mixed $value Color.
	 *
	 * @return string
	 */
	public static function smsonw_css_color( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		$hex   = sanitize_hex_color( $value );
		if ( $hex ) {
			return $hex;
		}
		return preg_match( '/^[a-z]{3,20}$/i', $value ) ? $value : '';
	}

	/**
	 * Whether the order belongs to a customer account with at least one completed order.
	 *
	 * "Completed" is set by the shop, unlike "paying customer", which WooCommerce sets as soon as an
	 * order is processing (a cash on delivery order is processing without any payment).
	 *
	 * @param WC_Order $order Order.
	 *
	 * @return bool
	 */
	private static function smsonw_is_trusted_customer( $order ) {
		static $cache = array();

		$customer_id = (int) $order->get_customer_id();
		if ( $customer_id <= 0 ) {
			return false;
		}
		if ( ! isset( $cache[ $customer_id ] ) ) {
			$completed               = wc_get_orders(
				array(
					'customer_id' => $customer_id,
					'status'      => array( 'wc-completed' ),
					'limit'       => 1,
					'return'      => 'ids',
				)
			);
			$cache[ $customer_id ] = ! empty( $completed );
		}
		return $cache[ $customer_id ];
	}

	/**
	 * Remove the leading zeros of the national number ("351-0912..." -> "351-912..."), so the same phone
	 * written in another way cannot get around the per number cap.
	 *
	 * @param string $recipient Recipient ("prefix-number").
	 *
	 * @return string
	 */
	public static function smsonw_strip_national_zeros( $recipient ) {
		if ( is_string( $recipient ) && preg_match( '/^([1-9][0-9]{0,3})-0+([0-9]+)$/', $recipient, $parts ) ) {
			return $parts[1] . '-' . $parts[2];
		}
		return $recipient;
	}

	/**
	 * Counter with a fixed window: every call counts one hit; returns true when the limit is exceeded.
	 *
	 * @param string $key    Transient key.
	 * @param int    $max    Maximum hits per window.
	 * @param int    $window Window length in seconds.
	 *
	 * @return bool
	 */
	private static function smsonw_limit_exceeded( $key, $max, $window ) {
		if ( self::smsonw_limit_reached( $key, $max ) ) {
			return true;
		}
		self::smsonw_limit_hit( $key, $window );
		return false;
	}

	/**
	 * Whether the counter already reached the limit in the current window.
	 *
	 * @param string $key Transient key.
	 * @param int    $max Maximum hits per window.
	 *
	 * @return bool
	 */
	private static function smsonw_limit_reached( $key, $max ) {
		$counter = self::smsonw_limit_get( $key );
		return $counter['hits'] >= $max;
	}

	/**
	 * Count one hit. The window end is fixed at the first hit, so steady traffic cannot keep it open forever.
	 *
	 * @param string $key    Transient key.
	 * @param int    $window Window length in seconds.
	 */
	private static function smsonw_limit_hit( $key, $window ) {
		$counter = self::smsonw_limit_get( $key );
		if ( 0 === $counter['hits'] ) {
			$counter['until'] = time() + $window;
		}
		$counter['hits']++;
		set_transient( $key, $counter, max( 1, $counter['until'] - time() ) );
	}

	/**
	 * Read a counter; an expired or legacy value counts as empty.
	 *
	 * @param string $key Transient key.
	 *
	 * @return array{hits:int,until:int}
	 */
	private static function smsonw_limit_get( $key ) {
		$counter = get_transient( $key );
		if ( ! is_array( $counter ) || ! isset( $counter['hits'], $counter['until'] ) || (int) $counter['until'] <= time() ) {
			return array(
				'hits'  => 0,
				'until' => 0,
			);
		}
		return array(
			'hits'  => (int) $counter['hits'],
			'until' => (int) $counter['until'],
		);
	}

	/**
	 * Validate a public phone input and normalize it to the "prefix-number" format.
	 *
	 * The full number must be E.164 compliant: a 1 to 4 digit country code that does not
	 * start with 0, and at most 15 digits in total.
	 *
	 * @param string $prefix Country calling code.
	 * @param string $number Subscriber number.
	 *
	 * @return string|false Normalized "prefix-number" or false when invalid.
	 */
	public static function smsonw_normalize_public_phone( $prefix, $number ) {
		$prefix = preg_replace( '/[\s+]/', '', (string) $prefix );
		$number = preg_replace( '/[\s\-().]/', '', (string) $number );

		if ( ! preg_match( '/^[1-9][0-9]{0,3}$/', $prefix ) || ! preg_match( '/^[0-9]{4,14}$/', $number ) ) {
			return false;
		}

		$total = strlen( $prefix ) + strlen( $number );
		if ( $total < 7 || $total > 15 ) {
			return false;
		}

		return $prefix . '-' . $number;
	}

	/**
	 * Per client IP rate limit for public (unauthenticated) actions.
	 *
	 * Every call counts one hit. Returns true when the limit for the current window is exceeded.
	 *
	 * @param string $action Action name.
	 * @param int    $max    Maximum hits allowed per window.
	 * @param int    $window Window length in seconds.
	 *
	 * @return bool
	 */
	public static function smsonw_public_rate_limit_exceeded( $action, $max, $window ) {
		// Only REMOTE_ADDR is used: forwarding headers are client controlled.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';

		return self::smsonw_limit_exceeded( 'egoi_sms_rl_' . md5( $action . '|' . $ip ), $max, $window );
	}

	/**
	 * Save logs in /logs/smart-marketing-addon-sms-order.log
	 *
	 * @param string $log Logs.
	 */
	public function smsonw_save_logs( $log ) {
		$path = dirname( __FILE__ ) . '/logs/';

		$file = fopen( $path . 'smart-marketing-addon-sms-order.log', 'a+' );
		fwrite( $file, $log . "\xA" );
		fclose( $file );
	}

	/**
	 * Div to success notices.
	 */
	public function smsonw_admin_notice_success() {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Changes saved successfully', 'smart-marketing-addon-sms-order' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Div to error notices.
	 */
	public function smsonw_admin_notice_error() {
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'Irks! An error has occurred.', 'smart-marketing-addon-sms-order' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Return all (not all) possible positions for price drop button.
	 *
	 * @return array|string
	 */
	public static function smsonw_admin_follow_price_positions() {
		return array(
			'woocommerce_before_single_product'         => 'Before Single Product',
			'woocommerce_before_single_product_summary' => 'Before Single Product Summary',
			'woocommerce_after_single_product_summary'  => 'After Single Product Summary',
			'woocommerce_product_thumbnails'            => 'Before Single Product Thumbnails',
			'woocommerce_single_product_summary'        => 'Single Product Summary',
			'woocommerce_simple_add_to_cart'            => 'Before add to cart Button',
			'woocommerce_after_add_to_cart_button'      => 'After add to cart Button',
			'woocommerce_after_add_to_cart_form'        => 'After add to cart form',
			'woocommerce_grouped_add_to_cart'           => 'Before add to cart Button in grouped products',
		);
	}

	/**
	 * Sanitize field.
	 *
	 * @param string $field Field.
	 */
	public function smsonw_sanitize_boolean_field( $field ) {
		if ( isset( $_POST[ $field ] ) && filter_var( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), FILTER_VALIDATE_BOOLEAN ) ) {
			return filter_var( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), FILTER_SANITIZE_NUMBER_INT );
		} else {
			return 0;
		}
	}

	/**
	 * Check notification option.
	 *
	 * @param string $order_id Order id.
	 * @return bool|int
	 */
	public function smsonw_check_notification_option( $order_id ) {
		$recipient_options = json_decode( get_option( 'egoi_sms_order_recipients' ), true );

		if ( $recipient_options['notification_option'] ) {
			return $this->smsonw_get_order_notification_option( $order_id );
		} else {
			return 1;
		}
	}

	/**
	 * Get payment method option.
	 *
	 * @param string $order_payment_method Order payment method.
	 */
	public function smsonw_get_option_payment_method( $order_payment_method ) {
		if ( strpos( $order_payment_method, 'multibanco' ) !== false || in_array( $order_payment_method, $this->multibanco_bypass ) ) {
			return 'multibanco';
		} elseif ( strpos( $order_payment_method, 'pagseguro' ) !== false ) {
			return 'billet';
		}

		return $order_payment_method;
	}

	/**
	 * Ping method.
	 *
	 * @return array|mixed
	 */
	public static function ping( $apikey ) {
		try {
			wp_remote_post(
				'https://api.egoiapp.com/ping',
				array(
					'body'    => wp_json_encode( array() ),
					'headers' => array(
						'Content-Type' => 'application/json',
						'Pluginkey'    => self::PLUGINKEY,
						'Apikey'       => $apikey,
					),
				)
			);
			return true;

		} catch ( Exception $e ) {
			return false;
		}
	}

	/**
	 * Short a link using transacional.
	 *
	 * @param string $link Original link.
	 * @param string $name Name.
	 *
	 * @return array
	 */
	public function shortener( $link, $name = '' ) {
		$slingshot = 'https://slingshot.egoiapp.com';

		$data = array(
			'name'         => ( '' === $name ) ? $link : $name,
			'originalLink' => $link,
		);

		$payload = wp_json_encode( $data );

		$egoi_info = wp_remote_request(
			$slingshot . '/api/v2/shortener',
			array(
				'method'  => 'POST',
				'timeout' => 30,
				'body'    => $payload,
				'headers' => array(
					'Apikey'       => $this->apikey,
					'Content-Type' => 'application/json',
				),
			)
		);
		$egoi_info = is_wp_error( $egoi_info ) ? '{}' : $egoi_info['body'];

		return $egoi_info;
	}

	/**
	 * Get tracking codes from order.
	 *
	 * @param  WC_Order|int $order Order ID or order data.
	 *
	 * @return array
	 */
	public function smsonw_get_tracking_codes( $order ) {

		if ( is_numeric( $order ) ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof WC_Order ) { // order not found.
			return array();
		}

		if ( method_exists( $order, 'get_meta' ) ) {
			$codes = $order->get_meta( '_tracking_code_egoi' );
		} else {
			$codes = isset( $order->_tracking_code_egoi ) ? isset( $order->_tracking_code_egoi ) : '[]';
		}

		return json_decode( $codes, true );
	}


	/**
	 * Get tracking carriers.
	 *
	 * @param boolean $flag Boolean.
	 */
	public function smsonw_get_tracking_carriers( $flag = false ) {
		$methods = WC()->shipping->get_shipping_methods();
		$output  = array();
		foreach ( $methods as $key => $value ) {

			if ( empty( ( is_array( $value ) ? $value['method_title'] : $value->method_title ) ) ) {
				continue;
			}

			$output[ $key ] = is_array( $value ) ? $value['method_title'] : $value->method_title;
		}

		if ( false === $flag ) {
			return $output;
		}

		$customs = $this->smsonw_get_custom_tracking_carriers();
		foreach ( $customs as $custom ) {
			$output[ $custom['carrier'] ] = $custom['carrier'];
		}
		return $output;
	}

	/**
	 * Get tracking carriers urls.
	 *
	 * @param boolean $flag Boolean.
	 */
	public function smsonw_get_tracking_carriers_urls( $flag = false ) {
		$objs = get_option( 'egoi_tracking_carriers_urls' );

		$objs_costum = ( true === $flag ) ? $this->smsonw_get_custom_tracking_carriers() : array();

		if ( empty( $objs ) ) {
			$objs = array();
		} else {
			$objs = json_decode( $objs, true );
		}

		foreach ( $objs_costum as $costum ) {
			$objs[ $costum['carrier'] ] = $costum['url'];
		}

		return $objs;
	}

	/**
	 * Get custom tracking carriers.
	 */
	public function smsonw_get_custom_tracking_carriers() {
		$objs = get_option( 'egoi_custom_carriers' );
		if ( empty( $objs ) ) {
			return array();
		}
		$objs = json_decode( $objs, true );
		return ( json_last_error() !== JSON_ERROR_NONE ) ? array() : $objs;
	}



}
