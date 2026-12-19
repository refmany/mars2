<?php
/**
 * Файл: woocommerce/checkout/form-checkout.php
 * Назначение: Кастомный шаблон оформления заказа WooCommerce (Checkout).
 * Реализует:
 * - Взаимоисключающие чекбоксы способа получения:
 *   1) «Нужна доставка» — открывает интегратор СДЭК (виджет карты ПВЗ с ключом CDEK_WIDGET_KEY = 'ССЫЛКА',
 *      полями кода/адреса ПВЗ и автоматическим пересчётом стоимости доставки в заказе) и адресные поля.
 *   2) «Самовывоз из магазина» — показывает карту Яндекса с адресом офлайн-магазина (место под ссылку «ССЫЛКА»)
 *      и бесплатную доставку 0 ₽.
 * - Обязательный чекбокс согласия с Публичной офертой перед оплатой.
 * Подключается: Автоматически WooCommerce на странице оформления заказа (/checkout/).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $checkout ) && function_exists( 'WC' ) && method_exists( WC(), 'checkout' ) ) {
	$checkout = WC()->checkout();
}

if ( ! isset( $checkout ) || ! is_object( $checkout ) ) {
	return;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'Для оформления заказа необходимо войти в аккаунт.', 'mars2' ) ) );
	return;
}

$cdek_widget_key = get_theme_mod( 'mars2_cdek_key', MARS2_CDEK_WIDGET_KEY );
$store_address   = get_theme_mod( 'mars2_store_address', __( 'г. Ростов-на-Дону, пр. Будённовский, д. 35', 'mars2' ) );
$store_hours     = get_theme_mod( 'mars2_store_hours', __( 'Ежедневно с 12:00 до 21:00', 'mars2' ) );
?>

<section class="mars-checkout-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'CHECKOUT // ORDER PROCESSING', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'CDEK & OFFLINE PICKUP', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'ОФОРМЛЕНИЕ ЗАКАЗА / CHECKOUT', 'mars2' ); ?></h1>
	</header>

	<form name="checkout" method="post" class="checkout woocommerce-checkout mars-checkout-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">
		<div class="mars-checkout-grid">
			<!-- ЛЕВАЯ КОЛОНКА: ДАННЫЕ ПОКУПАТЕЛЯ + ВЫБОР ДОСТАВКИ СДЭК / САМОВЫВОЗ -->
			<div class="mars-checkout-left">
				<?php if ( $checkout->get_checkout_fields() ) : ?>
					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

					<div class="mars-checkout-section">
						<h2 class="mars-section-title"><?php esc_html_e( 'ДАННЫЕ ПОЛУЧАТЕЛЯ', 'mars2' ); ?></h2>
						<div class="mars-checkout-billing">
							<?php do_action( 'woocommerce_checkout_billing' ); ?>
						</div>
					</div>

					<!-- БЛОК ВЫБОРА СПОСОБА ПОЛУЧЕНИЯ (ВЗАИМОИСКЛЮЧАЮЩИЕ ЧЕКБОКСЫ) -->
					<div class="mars-checkout-section mars-delivery-selector" id="mars-delivery-selector">
						<h2 class="mars-section-title"><?php esc_html_e( 'СПОСОБ ПОЛУЧЕНИЯ', 'mars2' ); ?></h2>

						<input type="hidden" name="mars2_delivery_mode" id="mars2_delivery_mode" value="pickup" />
						<input type="hidden" name="mars2_cdek_pvz_code" id="mars2_cdek_pvz_code" value="" />
						<input type="hidden" name="mars2_cdek_pvz_address" id="mars2_cdek_pvz_address" value="" />
						<input type="hidden" name="mars2_cdek_cost" id="mars2_cdek_cost" value="450" />

						<div class="mars-delivery-toggles">
							<label class="mars-delivery-toggle is-active" for="mars-mode-pickup">
								<input
									type="checkbox"
									id="mars-mode-pickup"
									class="js-mars-delivery-checkbox"
									data-mode="pickup"
									checked
								/>
								<span class="mars-delivery-toggle__box">
									<strong><?php esc_html_e( 'Самовывоз из магазина', 'mars2' ); ?></strong>
									<span><?php esc_html_e( '0 ₽ // Примерка в шоуруме MARS²', 'mars2' ); ?></span>
								</span>
							</label>

							<label class="mars-delivery-toggle" for="mars-mode-cdek">
								<input
									type="checkbox"
									id="mars-mode-cdek"
									class="js-mars-delivery-checkbox"
									data-mode="cdek"
								/>
								<span class="mars-delivery-toggle__box">
									<strong><?php esc_html_e( 'Нужна доставка', 'mars2' ); ?></strong>
									<span><?php esc_html_e( 'СДЭК — ПВЗ на карте или курьер', 'mars2' ); ?></span>
								</span>
							</label>
						</div>

						<!-- ПАНЕЛЬ 1: САМОВЫВОЗ ИЗ МАГАЗИНА (КАРТА ЯНДЕКСА + 0 ₽) -->
						<div class="mars-delivery-panel" id="mars-panel-pickup">
							<div class="mars-pickup-info">
								<p><strong><?php esc_html_e( 'АДРЕС МАГАЗИНА:', 'mars2' ); ?></strong> <?php echo esc_html( $store_address ); ?></p>
								<p><strong><?php esc_html_e( 'ЧАСЫ РАБОТЫ:', 'mars2' ); ?></strong> <?php echo esc_html( $store_hours ); ?></p>
								<p><strong><?php esc_html_e( 'СТОИМОСТЬ:', 'mars2' ); ?></strong> 0 ₽</p>
							</div>

							<div class="mars-map-frame mars-map-frame--checkout">
								<div class="mars-map-placeholder">
									<p class="mars-map-placeholder__title"><?php esc_html_e( 'КАРТА САМОВЫВОЗА // МЕСТО ПОД ИНТЕГРАЦИЮ КАРТЫ', 'mars2' ); ?></p>
									<p class="mars-map-placeholder__address"><?php echo esc_html( $store_address ); ?></p>
								</div>
							</div>
						</div>

						<!-- ПАНЕЛЬ 2: ДОСТАВКА СДЭК (ВИДЖЕТ КАРТЫ ПВЗ + АДРЕСНЫЕ ПОЛЯ) -->
						<div class="mars-delivery-panel" id="mars-panel-cdek" hidden>
							<div class="mars-cdek-widget-box">
								<div class="mars-cdek-widget-box__head">
									<span><?php esc_html_e( 'ИНТЕГРАТОР СДЭК // ВЫБОР ПВЗ НА КАРТЕ', 'mars2' ); ?></span>
									<span id="mars-cdek-selected-badge"><?php esc_html_e( 'ПВЗ НЕ ВЫБРАН', 'mars2' ); ?></span>
								</div>

								<!-- Контейнер для официального виджета СДЭК v3 (CDEKWidget) -->
								<div
									id="mars-cdek-map-widget"
									class="mars-cdek-widget-box__canvas"
									data-cdek-key="<?php echo esc_attr( $cdek_widget_key ); ?>"
								>
									<div class="mars-map-placeholder">
										<p class="mars-map-placeholder__title"><?php esc_html_e( 'КАРТА ПВЗ СДЭК', 'mars2' ); ?></p>
										<p class="mars-map-placeholder__hint">
											<?php esc_html_e( 'Для активации интерактивной карты СДЭК укажите ключ картографического сервиса в CDEK_WIDGET_KEY (сейчас: ССЫЛКА) или выберите тестовый ПВЗ ниже:', 'mars2' ); ?>
										</p>
										<div class="mars-cdek-demo-pvz">
											<button
												type="button"
												class="mars-btn mars-btn--outline js-mars-select-demo-pvz"
												data-pvz-code="RND104"
												data-pvz-address="г. Ростов-на-Дону, ул. Большая Садовая, д. 68 (ПВЗ СДЭК RND104)"
												data-pvz-cost="350"
											>
												<?php esc_html_e( 'ВЫБРАТЬ ПВЗ RND104 (350 ₽)', 'mars2' ); ?>
											</button>
											<button
												type="button"
												class="mars-btn mars-btn--outline js-mars-select-demo-pvz"
												data-pvz-code="MSK112"
												data-pvz-address="г. Москва, ул. Тверская, д. 18 (ПВЗ СДЭК MSK112)"
												data-pvz-cost="490"
											>
												<?php esc_html_e( 'ВЫБРАТЬ ПВЗ MSK112 (490 ₽)', 'mars2' ); ?>
											</button>
										</div>
									</div>
								</div>

								<!-- Ручное поле/отображение выбранного ПВЗ или курьерского адреса -->
								<div class="mars-cdek-fields">
									<div class="mars-form__row">
										<label for="mars-cdek-pvz-display" class="mars-form__label">
											<?php esc_html_e( 'ВЫБРАННЫЙ ПВЗ СДЭК ИЛИ АДРЕС КУРЬЕРСКОЙ ДОСТАВКИ *', 'mars2' ); ?>
										</label>
										<input
											type="text"
											id="mars-cdek-pvz-display"
											class="mars-form__input"
											placeholder="<?php esc_attr_e( 'Выберите пункт на карте или введите адрес доставки...', 'mars2' ); ?>"
										/>
									</div>
								</div>
							</div>

							<div class="mars-checkout-shipping-extra">
								<?php do_action( 'woocommerce_checkout_shipping' ); ?>
							</div>
						</div>
					</div>

					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
				<?php endif; ?>
			</div>

			<!-- ПРАВАЯ КОЛОНКА: СОСТАВ ЗАКАЗА, СОГЛАСИЕ С ОФЕРТОЙ И ОПЛАТА -->
			<div class="mars-checkout-right">
				<div class="mars-checkout-section">
					<h2 id="order_review_heading" class="mars-section-title">
						<?php esc_html_e( 'ВАШ ЗАКАЗ И ОПЛАТА', 'mars2' ); ?>
					</h2>

					<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

					<div id="order_review" class="woocommerce-checkout-review-order">
						<?php do_action( 'woocommerce_checkout_order_review' ); ?>
					</div>

					<!-- Обязательный чекбокс согласия с Публичной офертой перед оплатой -->
					<div class="mars-checkout-consent">
						<label class="mars-checkbox">
							<input type="checkbox" name="mars2_offer_consent" id="mars2_offer_consent" value="1" required />
							<span>
								<?php
								printf(
									/* translators: 1: ссылка на оферту, 2: ссылка на пользовательское соглашение, 3: ссылка на политику */
									wp_kses_post( __( 'Я ознакомлен и принимаю условия <a href="%1$s" target="_blank">Публичной оферты</a>, <a href="%2$s" target="_blank">Пользовательского соглашения</a> и <a href="%3$s" target="_blank">Политики конфиденциальности</a> *', 'mars2' ) ),
									esc_url( home_url( '/public-offer/' ) ),
									esc_url( home_url( '/user-agreement/' ) ),
									esc_url( home_url( '/privacy-policy/' ) )
								);
								?>
							</span>
						</label>
					</div>

					<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
				</div>
			</div>
		</div>
	</form>
</section>

<script>
	// Ключ / ID виджета СДЭК (по умолчанию 'ССЫЛКА', переопределяется в Настройках темы).
	const CDEK_WIDGET_KEY = <?php echo wp_json_encode( $cdek_widget_key ); ?>;
</script>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>