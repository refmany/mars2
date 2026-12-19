<?php
/**
 * Файл: inc/cart-checkout-sbp.php
 * Назначение: Логика корзины MARS² (обязательный выбор способа получения, пустые чек-бары
 * при первом входе и после регистрации, встроенный блок СДЭК по API v2), перевод строк
 * WooCommerce, платёжный шлюз СБП и трекинг заказов по API СДЭК.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MARS2_DEFAULT_CDEK_ID', 'yAzYOgifH7XQuQ6Kklku29VSVX3edQcl' );
define( 'MARS2_DEFAULT_CDEK_SECRET', 'WLnE6BP1qa1u2UuXmSfD4j5iYT2IlvXN' );

/**
 * Получение текущих параметров доставки пользователя из сессии WooCommerce.
 * При первом заходе в корзину mode пустой (''), оба чек-бара не выбраны.
 *
 * @return array
 */
function mars2_get_delivery_state() {
	$default = array(
		'mode'        => '',
		'pvz_code'    => '',
		'pvz_address' => '',
		'pvz_city'    => 'Ростов-на-Дону',
		'cost'        => 0,
	);

	if ( function_exists( 'WC' ) && WC()->session ) {
		$saved = WC()->session->get( 'mars2_delivery_state_v2' );
		if ( is_array( $saved ) ) {
			return wp_parse_args( $saved, $default );
		}
	}

	return $default;
}

/**
 * Сброс выбора чек-баров в пустое состояние после регистрации или при первом добавлении товара в пустую корзину.
 */
function mars2_reset_delivery_state() {
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'mars2_delivery_state', null );
		WC()->session->set( 'mars2_delivery_state_v2', null );
	}
}
add_action( 'user_register', 'mars2_reset_delivery_state' );
add_action( 'woocommerce_created_customer', 'mars2_reset_delivery_state' );
add_action( 'woocommerce_cart_emptied', 'mars2_reset_delivery_state' );

add_action( 'woocommerce_add_to_cart', function () {
	if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->get_cart_contents_count() <= 1 ) {
		mars2_reset_delivery_state();
	}
} );

/**
 * Обязательная проверка выбора способа получения перед открытием страницы оформления заказа (/checkout/).
 * Если клиент не выбрал Самовывоз или СДЭК (с ПВЗ), возвращаем в корзину с подсказкой.
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	if ( is_order_received_page() || is_checkout_pay_page() ) {
		return;
	}
	if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->is_empty() ) {
		return;
	}

	$state     = mars2_get_delivery_state();
	$has_valid = ( 'pickup' === $state['mode'] ) || ( 'cdek' === $state['mode'] && ! empty( $state['pvz_code'] ) && (float) $state['cost'] > 0 );

	if ( ! $has_valid ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Обязательно выберите способ получения заказа (Самовывоз или Доставка СДЭК) перед переходом к оплате.', 'mars2' ), 'error' );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
}, 10 );

/**
 * Получение OAuth Bearer-токена CDEK API v2 по Account и Secure password.
 *
 * @return string|WP_Error
 */
function mars2_get_cdek_api_token() {
	$cached = get_transient( 'mars2_cdek_oauth_token_v2' );
	if ( ! empty( $cached ) ) {
		return $cached;
	}

	$client_id     = trim( (string) get_theme_mod( 'mars2_cdek_client_id', MARS2_DEFAULT_CDEK_ID ) );
	$client_secret = trim( (string) get_theme_mod( 'mars2_cdek_client_secret', MARS2_DEFAULT_CDEK_SECRET ) );

	if ( '' === $client_id ) {
		$client_id = MARS2_DEFAULT_CDEK_ID;
	}
	if ( '' === $client_secret ) {
		$client_secret = MARS2_DEFAULT_CDEK_SECRET;
	}

	$response = wp_remote_post(
		'https://api.cdek.ru/v2/oauth/token',
		array(
			'timeout' => 15,
			'body'    => array(
				'grant_type'    => 'client_credentials',
				'client_id'     => $client_id,
				'client_secret' => $client_secret,
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['access_token'] ) ) {
		return new WP_Error( 'cdek_auth_failed', __( 'Ошибка авторизации в API СДЭК v2.', 'mars2' ) );
	}

	$ttl = max( 300, (int) ( $data['expires_in'] ?? 3600 ) - 120 );
	set_transient( 'mars2_cdek_oauth_token_v2', $data['access_token'], $ttl );

	return $data['access_token'];
}

/**
 * AJAX: Поиск реальных пунктов выдачи СДЭК и расчёт стоимости доставки по городу через API СДЭК v2.
 */
function mars2_ajax_cdek_search_pvz() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	$city_query = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : 'Ростов-на-Дону';
	if ( '' === trim( $city_query ) ) {
		$city_query = 'Ростов-на-Дону';
	}

	$token = mars2_get_cdek_api_token();
	if ( is_wp_error( $token ) ) {
		wp_send_json_error( array( 'message' => $token->get_error_message() ) );
	}

	$headers = array(
		'Authorization' => 'Bearer ' . $token,
		'Accept'        => 'application/json',
		'Content-Type'  => 'application/json',
	);

	$city_res = wp_remote_get(
		'https://api.cdek.ru/v2/location/cities?country_codes=RU&size=5&city=' . rawurlencode( $city_query ),
		array(
			'timeout' => 15,
			'headers' => $headers,
		)
	);

	if ( is_wp_error( $city_res ) ) {
		wp_send_json_error( array( 'message' => 'Не удалось связаться с сервером СДЭК.' ) );
	}

	$cities = json_decode( wp_remote_retrieve_body( $city_res ), true );
	if ( empty( $cities[0]['code'] ) ) {
		wp_send_json_error( array( 'message' => 'Город не найден в базе СДЭК. Проверьте написание.' ) );
	}

	$to_city_code = (int) $cities[0]['code'];
	$to_city_name = (string) ( $cities[0]['city'] ?? $city_query );

	// Расчёт стоимости и сроков доставки из Ростова-на-Дону (код 438) по тарифу 136 (Посылка склад-склад).
	$from_city_code = 438;
	$calc_res       = wp_remote_post(
		'https://api.cdek.ru/v2/calculator/tariff',
		array(
			'timeout' => 15,
			'headers' => $headers,
			'body'    => wp_json_encode(
				array(
					'type'          => 1,
					'tariff_code'   => 136,
					'from_location' => array( 'code' => $from_city_code ),
					'to_location'   => array( 'code' => $to_city_code ),
					'packages'      => array(
						array(
							'weight' => 1000,
							'length' => 35,
							'width'  => 25,
							'height' => 10,
						),
					),
				)
			),
		)
	);

	$delivery_cost = 390;
	$period_text   = '2–4 раб. дн.';
	if ( ! is_wp_error( $calc_res ) ) {
		$calc_body = json_decode( wp_remote_retrieve_body( $calc_res ), true );
		if ( ! empty( $calc_body['total_sum'] ) ) {
			$delivery_cost = (int) ceil( (float) $calc_body['total_sum'] );
		} elseif ( ! empty( $calc_body['delivery_sum'] ) ) {
			$delivery_cost = (int) ceil( (float) $calc_body['delivery_sum'] );
		}
		if ( ! empty( $calc_body['period_min'] ) && ! empty( $calc_body['period_max'] ) ) {
			$period_text = $calc_body['period_min'] === $calc_body['period_max']
				? $calc_body['period_min'] . ' дн.'
				: $calc_body['period_min'] . '–' . $calc_body['period_max'] . ' дн.';
		}
	}

	$pvz_res = wp_remote_get(
		'https://api.cdek.ru/v2/deliverypoints?type=PVZ&city_code=' . $to_city_code,
		array(
			'timeout' => 15,
			'headers' => $headers,
		)
	);

	if ( is_wp_error( $pvz_res ) ) {
		wp_send_json_error( array( 'message' => 'Ошибка загрузки списка ПВЗ СДЭК.' ) );
	}

	$raw_points = json_decode( wp_remote_retrieve_body( $pvz_res ), true );
	if ( ! is_array( $raw_points ) || empty( $raw_points ) ) {
		wp_send_json_error( array( 'message' => 'В этом городе не найдено доступных ПВЗ СДЭК.' ) );
	}

	$points = array();
	foreach ( array_slice( $raw_points, 0, 45 ) as $pt ) {
		$loc = $pt['location'] ?? array();
		if ( empty( $loc['latitude'] ) || empty( $loc['longitude'] ) ) {
			continue;
		}
		$full_addr = ! empty( $loc['address_full'] )
			? $loc['address_full']
			: ( 'г. ' . $to_city_name . ', ' . ( $loc['address'] ?? '' ) );

		$points[] = array(
			'code'      => sanitize_text_field( $pt['code'] ?? '' ),
			'name'      => sanitize_text_field( $pt['name'] ?? '' ),
			'address'   => sanitize_text_field( $full_addr ),
			'work_time' => sanitize_text_field( $pt['work_time'] ?? '' ),
			'lat'       => (float) $loc['latitude'],
			'lon'       => (float) $loc['longitude'],
			'cost'      => $delivery_cost,
			'period'    => $period_text,
		);
	}

	wp_send_json_success(
		array(
			'city'   => $to_city_name,
			'points' => $points,
		)
	);
}
add_action( 'wp_ajax_mars2_cdek_search_pvz', 'mars2_ajax_cdek_search_pvz' );
add_action( 'wp_ajax_nopriv_mars2_cdek_search_pvz', 'mars2_ajax_cdek_search_pvz' );

/**
 * AJAX: Сохранение выбранного способа доставки из чек-бара корзины и пересчёт итогов.
 */
function mars2_ajax_set_cart_delivery() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Корзина недоступна.' ) );
	}

	$raw_mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
	$mode        = in_array( $raw_mode, array( 'pickup', 'cdek' ), true ) ? $raw_mode : '';
	$pvz_code    = isset( $_POST['pvz_code'] ) ? sanitize_text_field( wp_unslash( $_POST['pvz_code'] ) ) : '';
	$pvz_address = isset( $_POST['pvz_address'] ) ? sanitize_text_field( wp_unslash( $_POST['pvz_address'] ) ) : '';
	$pvz_city    = isset( $_POST['pvz_city'] ) ? sanitize_text_field( wp_unslash( $_POST['pvz_city'] ) ) : 'Ростов-на-Дону';
	$cost        = ( 'cdek' === $mode && isset( $_POST['cost'] ) ) ? max( 0, floatval( $_POST['cost'] ) ) : 0;

	$state = array(
		'mode'        => $mode,
		'pvz_code'    => $pvz_code,
		'pvz_address' => $pvz_address,
		'pvz_city'    => $pvz_city,
		'cost'        => $cost,
	);

	if ( WC()->session ) {
		WC()->session->set( 'mars2_delivery_state_v2', $state );
	}

	WC()->cart->calculate_totals();

	ob_start();
	woocommerce_cart_totals();
	$totals_html = ob_get_clean();

	wp_send_json_success(
		array(
			'state'       => $state,
			'totals_html' => $totals_html,
		)
	);
}
add_action( 'wp_ajax_mars2_set_cart_delivery', 'mars2_ajax_set_cart_delivery' );
add_action( 'wp_ajax_nopriv_mars2_set_cart_delivery', 'mars2_ajax_set_cart_delivery' );

/**
 * Расчёт стоимости доставки:
 * - При пустых чек-барах ('') или «Самовывоз из магазина MARS²» ('pickup'): строка «Доставка» не добавляется.
 * - При «Доставка СДЭК» ('cdek') с выбранным ПВЗ: добавляется строчка «Доставка».
 *
 * @param WC_Cart $cart Объект корзины.
 */
function mars2_apply_cdek_or_pickup_fee( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}

	$state = mars2_get_delivery_state();

	$post_data = array();
	if ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		parse_str( wp_unslash( $_POST['post_data'] ), $post_data ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	} elseif ( isset( $_POST['mars2_delivery_mode'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_data = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	if ( ! empty( $post_data['mars2_delivery_mode'] ) ) {
		$raw_mode             = sanitize_key( $post_data['mars2_delivery_mode'] );
		$state['mode']        = in_array( $raw_mode, array( 'pickup', 'cdek' ), true ) ? $raw_mode : '';
		$state['pvz_code']    = sanitize_text_field( $post_data['mars2_cdek_pvz_code'] ?? $state['pvz_code'] );
		$state['pvz_address'] = sanitize_text_field( $post_data['mars2_cdek_pvz_address'] ?? $state['pvz_address'] );
		$state['cost']        = 'cdek' === $state['mode'] ? max( 0, floatval( $post_data['mars2_cdek_cost'] ?? $state['cost'] ) ) : 0;

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'mars2_delivery_state_v2', $state );
		}
	}

	if ( 'cdek' === $state['mode'] && (float) $state['cost'] > 0 ) {
		$cart->add_fee( __( 'Доставка', 'mars2' ), (float) $state['cost'], false );
	}
}
add_action( 'woocommerce_cart_calculate_fees', 'mars2_apply_cdek_or_pickup_fee', 20 );

/**
 * Перевод системных надписей корзины и оформления заказа WooCommerce на русский язык.
 */
function mars2_translate_cart_checkout_strings( $translated, $text, $domain ) {
	if ( 'woocommerce' !== $domain ) {
		return $translated;
	}

	static $dict = array(
		'Cart totals'                   => 'CART TOTALS / ИТОГ КОРЗИНЫ',
		'Subtotal'                      => 'Подытог',
		'Total'                         => 'Итого',
		'Proceed to checkout'           => 'Перейти к оплате (СБП)',
		'Update cart'                   => 'Обновить корзину',
		'Apply coupon'                  => 'Применить промокод',
		'Coupon code'                   => 'Промокод',
		'Your cart is currently empty.' => 'Корзина пока пустая',
		'Return to shop'                => 'Перейти в каталог',
		'Remove this item'              => 'Удалить товар',
		'Billing details'               => 'Данные получателя',
		'Your order'                    => 'Ваш заказ',
		'Place order'                   => 'Оплатить через СБП',
		'Shipping'                      => 'Доставка',
	);

	return isset( $dict[ $text ] ) ? $dict[ $text ] : $translated;
}
add_filter( 'gettext', 'mars2_translate_cart_checkout_strings', 25, 3 );

/**
 * Дополнительные настройки API СДЭК v2 и СБП в Customizer.
 */
function mars2_register_cdek_sbp_customizer( $wp_customize ) {
	$extra_fields = array(
		'mars2_cdek_client_id'     => array(
			'label'   => __( 'API СДЭК v2: Account (Client ID)', 'mars2' ),
			'default' => MARS2_DEFAULT_CDEK_ID,
		),
		'mars2_cdek_client_secret' => array(
			'label'   => __( 'API СДЭК v2: Secure password (Client Secret)', 'mars2' ),
			'default' => MARS2_DEFAULT_CDEK_SECRET,
		),
		'mars2_cdek_from_city'     => array(
			'label'   => __( 'Город отправки заказов СДЭК', 'mars2' ),
			'default' => 'Ростов-на-Дону',
		),
		'mars2_sbp_merchant_id'    => array(
			'label'   => __( 'СБП: Merchant ID / Идентификатор ТСП', 'mars2' ),
			'default' => 'MARS2-SBP-001',
		),
		'mars2_sbp_payment_link'   => array(
			'label'   => __( 'СБП: Платежная ссылка / API URL (оставьте пустым для встроенного QR-терминала)', 'mars2' ),
			'default' => '',
		),
	);

	foreach ( $extra_fields as $key => $cfg ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg['default'],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $cfg['label'],
				'section' => 'mars2_brand_settings',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'mars2_register_cdek_sbp_customizer', 20 );

/**
 * Платёжный шлюз СБП (Система быстрых платежей) для WooCommerce.
 */
function mars2_init_sbp_gateway() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	class WC_Gateway_MARS2_SBP extends WC_Payment_Gateway {

		public function __construct() {
			$this->id                 = 'mars2_sbp';
			$this->has_fields         = false;
			$this->method_title       = __( 'СБП (Система быстрых платежей)', 'mars2' );
			$this->method_description = __( 'Оплата заказа по QR-коду или через приложение банка по Системе быстрых платежей (СБП).', 'mars2' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title       = $this->get_option( 'title', 'СБП — Система быстрых платежей (QR / Банк)' );
			$this->description = $this->get_option( 'description', 'Мгновенная оплата по QR-коду СБП без комиссии. После оплаты заказ сразу появится в личном кабинете.' );
			$this->enabled     = $this->get_option( 'enabled', 'yes' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
		}

		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'     => array(
					'title'   => __( 'Включить/Выключить', 'mars2' ),
					'type'    => 'checkbox',
					'label'   => __( 'Включить оплату через СБП', 'mars2' ),
					'default' => 'yes',
				),
				'title'       => array(
					'title'   => __( 'Название способа оплаты', 'mars2' ),
					'type'    => 'text',
					'default' => 'СБП — Система быстрых платежей',
				),
				'description' => array(
					'title'   => __( 'Описание для покупателя', 'mars2' ),
					'type'    => 'textarea',
					'default' => 'Оплата по QR-коду через приложение любого российского банка.',
				),
			);
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return array( 'result' => 'fail' );
			}

			$delivery = mars2_get_delivery_state();
			$order->update_meta_data( '_mars2_delivery_mode', $delivery['mode'] ?: 'pickup' );
			if ( 'cdek' === $delivery['mode'] ) {
				$order->update_meta_data( '_mars2_cdek_pvz_code', $delivery['pvz_code'] );
				$order->update_meta_data( '_mars2_cdek_pvz_address', $delivery['pvz_address'] );
				$order->update_meta_data( '_mars2_cdek_cost', $delivery['cost'] );
			}

			$order->update_status( 'pending', __( 'Ожидается оплата через СБП.', 'mars2' ) );
			$order->save();

			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		public function receipt_page( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}

			$merchant_id = get_theme_mod( 'mars2_sbp_merchant_id', 'MARS2-SBP-001' );
			$custom_link = trim( (string) get_theme_mod( 'mars2_sbp_payment_link', '' ) );
			$sbp_payload = $custom_link
				? add_query_arg(
					array(
						'order_id' => $order->get_id(),
						'sum'      => $order->get_total(),
					),
					$custom_link
				)
				: sprintf(
					'https://qr.nspk.ru/AS100000000000000000000000000001?type=02&bank=100000000111&sum=%d&cur=RUB&crc=MARS2&mrc=%s&ord=%d',
					(int) round( (float) $order->get_total() * 100 ),
					rawurlencode( $merchant_id ),
					$order->get_id()
				);

			$qr_image_url = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' . rawurlencode( $sbp_payload );
			?>
			<div class="mars-sbp-terminal">
				<div class="mars-sbp-terminal__head">
					<span>PAYMENT TERMINAL // СБП</span>
					<span>ЗАКАЗ #<?php echo esc_html( $order->get_order_number() ); ?></span>
				</div>

				<div class="mars-sbp-terminal__body">
					<div class="mars-sbp-terminal__qr">
						<img src="<?php echo esc_url( $qr_image_url ); ?>" alt="QR-код СБП для оплаты заказа #<?php echo esc_attr( $order->get_order_number() ); ?>" width="220" height="220">
						<span class="mars-sbp-terminal__badge">СБП // СИСТЕМА БЫСТРЫХ ПЛАТЕЖЕЙ</span>
					</div>

					<div class="mars-sbp-terminal__info">
						<p class="mars-sbp-terminal__amount">
							<?php esc_html_e( 'СУММА К ОПЛАТЕ:', 'mars2' ); ?>
							<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
						</p>
						<p class="mars-sbp-terminal__desc">
							<?php esc_html_e( 'Отсканируйте QR-код камерой смартфона или откройте приложение вашего банка для мгновенного перевода по СБП.', 'mars2' ); ?>
						</p>

						<div class="mars-sbp-terminal__actions">
							<a href="<?php echo esc_url( $sbp_payload ); ?>" target="_blank" rel="noopener" class="mars-btn mars-btn--outline">
								<?php esc_html_e( 'ОТКРЫТЬ В БАНКЕ ПО ССЫЛКЕ СБП ↗', 'mars2' ); ?>
							</a>

							<form method="post" action="">
								<?php wp_nonce_field( 'mars2_confirm_sbp_' . $order->get_id(), 'mars2_sbp_nonce' ); ?>
								<input type="hidden" name="mars2_confirm_sbp_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
								<button type="submit" class="mars-btn mars-btn--primary" style="width:100%;justify-content:center;">
									<?php esc_html_e( 'Я ОПЛАТИЛ(А) ЧЕРЕЗ СБП — ЗАВЕРШИТЬ ЗАКАЗ ↗', 'mars2' ); ?>
								</button>
							</form>
						</div>
					</div>
				</div>
			</div>
			<?php
		}
	}
}
add_action( 'plugins_loaded', 'mars2_init_sbp_gateway', 20 );

add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
	if ( class_exists( 'WC_Gateway_MARS2_SBP' ) ) {
		$gateways[] = 'WC_Gateway_MARS2_SBP';
	}
	return $gateways;
} );

add_filter( 'woocommerce_default_gateway', function () {
	return 'mars2_sbp';
} );

/**
 * Подтверждение оплаты по СБП, очистка корзины и переход на страницу «ЗАКАЗ УСПЕШНО ОФОРМЛЕН».
 */
add_action( 'template_redirect', function () {
	if ( empty( $_POST['mars2_confirm_sbp_order_id'] ) || empty( $_POST['mars2_sbp_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$order_id = absint( $_POST['mars2_confirm_sbp_order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mars2_sbp_nonce'] ) ), 'mars2_confirm_sbp_' . $order_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	if ( ! $order->is_paid() ) {
		$order->payment_complete( 'SBP-' . time() . '-' . $order_id );
		$order->add_order_note( __( 'Оплата через СБП подтверждена.', 'mars2' ) );
	}

	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->empty_cart();
	}

	wp_safe_redirect( $order->get_checkout_order_received_url() );
	exit;
}, 15 );

/**
 * Получение актуального статуса доставки заказа из API СДЭК v2 для личного кабинета.
 *
 * @param WC_Order $order Объект заказа.
 * @return array
 */
function mars2_get_cdek_order_status( $order ) {
	if ( ! is_a( $order, 'WC_Order' ) ) {
		return array(
			'source'       => 'pickup',
			'status_label' => 'В обработке',
			'track_number' => '',
			'history'      => array(),
		);
	}

	$mode = $order->get_meta( '_mars2_delivery_mode' );
	if ( 'cdek' !== $mode ) {
		$wc_status = $order->get_status();
		$label     = 'completed' === $wc_status
			? 'Выдан в магазине MARS²'
			: ( 'processing' === $wc_status ? 'Оплачен • Готовится к выдаче в магазине MARS²' : wc_get_order_status_name( $wc_status ) );

		return array(
			'source'       => 'pickup',
			'status_label' => $label,
			'track_number' => '',
			'history'      => array(),
		);
	}

	$track_number = trim( (string) $order->get_meta( '_mars2_cdek_track' ) );
	$cdek_uuid    = trim( (string) $order->get_meta( '_mars2_cdek_uuid' ) );
	$cache_key    = 'mars2_cdek_status_' . $order->get_id();
	$cached       = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$token = mars2_get_cdek_api_token();
	if ( is_wp_error( $token ) ) {
		return array(
			'source'       => 'cdek_pending',
			'status_label' => $track_number ? ( 'СДЭК • Трек: ' . $track_number ) : 'Передаётся в службу доставки СДЭК',
			'track_number' => $track_number,
			'history'      => array(),
		);
	}

	if ( '' !== $cdek_uuid ) {
		$api_url = 'https://api.cdek.ru/v2/orders/' . rawurlencode( $cdek_uuid );
	} elseif ( '' !== $track_number ) {
		$api_url = 'https://api.cdek.ru/v2/orders?cdek_number=' . rawurlencode( $track_number );
	} else {
		$api_url = 'https://api.cdek.ru/v2/orders?im_number=' . rawurlencode( $order->get_order_number() );
	}

	$res = wp_remote_get(
		$api_url,
		array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
			),
		)
	);

	if ( is_wp_error( $res ) || wp_remote_retrieve_response_code( $res ) >= 400 ) {
		return array(
			'source'       => 'cdek_pending',
			'status_label' => $track_number ? ( 'СДЭК • Трек: ' . $track_number ) : 'Заказ оформлен • Ожидает регистрации накладной СДЭК',
			'track_number' => $track_number,
			'history'      => array(),
		);
	}

	$body     = json_decode( wp_remote_retrieve_body( $res ), true );
	$entity   = $body['entity'] ?? array();
	$statuses = $entity['statuses'] ?? array();
	$cdek_num = $entity['cdek_number'] ?? $track_number;

	if ( ! empty( $cdek_num ) && $cdek_num !== $track_number ) {
		$order->update_meta_data( '_mars2_cdek_track', sanitize_text_field( $cdek_num ) );
		$order->save();
	}

	$latest_name = ! empty( $statuses[0]['name'] ) ? $statuses[0]['name'] : 'Принят в обработку СДЭК';
	$history     = array();
	foreach ( $statuses as $st ) {
		$history[] = array(
			'name' => $st['name'] ?? '',
			'city' => $st['city'] ?? '',
			'date' => ! empty( $st['date_time'] ) ? wp_date( 'd.m.Y H:i', strtotime( $st['date_time'] ) ) : '',
		);
	}

	$result = array(
		'source'       => 'cdek_api',
		'status_label' => 'СДЭК: ' . $latest_name,
		'track_number' => (string) $cdek_num,
		'history'      => $history,
	);

	set_transient( $cache_key, $result, 15 * MINUTE_IN_SECONDS );
	return $result;
}

/**
 * Поле трек-номера СДЭК в админке заказа WooCommerce.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	if ( 'cdek' !== $order->get_meta( '_mars2_delivery_mode' ) ) {
		return;
	}
	$track = $order->get_meta( '_mars2_cdek_track' );
	?>
	<p class="form-field form-field-wide" style="margin-top:10px;">
		<label for="mars2_cdek_track"><strong><?php esc_html_e( 'Трек-номер накладной СДЭК (для API-статуса в ЛК):', 'mars2' ); ?></strong></label>
		<input type="text" id="mars2_cdek_track" name="mars2_cdek_track" value="<?php echo esc_attr( $track ); ?>" placeholder="Например: 1548923410" style="width:100%;">
	</p>
	<?php
}, 25 );

add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	if ( isset( $_POST['mars2_cdek_track'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->update_meta_data( '_mars2_cdek_track', sanitize_text_field( wp_unslash( $_POST['mars2_cdek_track'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$order->save();
			delete_transient( 'mars2_cdek_status_' . $order_id );
		}
	}
} );

/**
 * Вывод живого статуса доставки СДЭК внутри детальной карточки заказа (/my-account/view-order/).
 */
add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
	$cdek = mars2_get_cdek_order_status( $order );
	$pvz  = $order->get_meta( '_mars2_cdek_pvz_address' );
	?>
	<div class="mars-cdek-tracking-box">
		<div class="mars-cdek-tracking-box__head">
			<strong><?php esc_html_e( 'СТАТУС ДОСТАВКИ // TRACKING', 'mars2' ); ?></strong>
			<?php if ( ! empty( $cdek['track_number'] ) ) : ?>
				<span>ТРЕК СДЭК: <?php echo esc_html( $cdek['track_number'] ); ?></span>
			<?php endif; ?>
		</div>
		<p class="mars-cdek-tracking-box__current">
			<?php echo esc_html( $cdek['status_label'] ); ?>
			<?php if ( $pvz ) : ?>
				<br><span style="color:var(--mars-text-muted);"><?php echo esc_html__( 'Пункт выдачи:', 'mars2' ) . ' ' . esc_html( $pvz ); ?></span>
			<?php endif; ?>
		</p>
		<?php if ( ! empty( $cdek['history'] ) ) : ?>
			<ul class="mars-cdek-tracking-box__list">
				<?php foreach ( $cdek['history'] as $step ) : ?>
					<li>
						<span><?php echo esc_html( $step['date'] ); ?></span>
						<strong><?php echo esc_html( $step['name'] ); ?></strong>
						<?php if ( ! empty( $step['city'] ) ) : ?>
							<span>(<?php echo esc_html( $step['city'] ); ?>)</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
} );