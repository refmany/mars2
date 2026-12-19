<?php
/**
 * Блок CART TOTALS / ИТОГ КОРЗИНЫ для темы MARS² с поддержкой промокодов.
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$delivery      = function_exists( 'mars2_get_delivery_state' ) ? mars2_get_delivery_state() : array( 'mode' => '', 'pvz_code' => '', 'pvz_address' => '', 'cost' => 0 );
$is_ready      = ( 'pickup' === $delivery['mode'] ) || ( 'cdek' === $delivery['mode'] && ! empty( $delivery['pvz_code'] ) && (float) $delivery['cost'] > 0 );
$has_free_ship = function_exists( 'mars2_cart_has_free_shipping_coupon' ) && mars2_cart_has_free_shipping_coupon();
?>
<div class="cart_totals mars-cart-totals">
	<div class="mars-cart-totals__head">
		<h2>CART TOTALS / ИТОГ КОРЗИНЫ</h2>
	</div>

	<table class="mars-cart-totals__table" cellspacing="0">
		<tbody>
			<tr class="cart-subtotal">
				<th><?php esc_html_e( 'Подытог', 'mars2' ); ?></th>
				<td data-title="<?php esc_attr_e( 'Подытог', 'mars2' ); ?>"><?php wc_cart_totals_subtotal_html(); ?></td>
			</tr>

			<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
				<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
					<th>
						<?php echo esc_html( 'Промокод: ' . strtoupper( $code ) ); ?>
						<button type="button" class="mars-cart-coupon__remove" data-remove-coupon="<?php echo esc_attr( $code ); ?>" aria-label="Удалить промокод">✕</button>
					</th>
					<td>
						<?php
						if ( $coupon->get_free_shipping() && (float) $coupon->get_amount() <= 0 ) {
							esc_html_e( 'Бесплатная доставка', 'mars2' );
						} else {
							wc_cart_totals_coupon_html( $coupon );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>

			<?php if ( 'cdek' === $delivery['mode'] && (float) $delivery['cost'] > 0 ) : ?>
				<?php if ( $has_free_ship ) : ?>
					<tr class="fee mars-cart-totals__shipping-row">
						<th>
							<?php esc_html_e( 'Доставка', 'mars2' ); ?>
							<?php if ( ! empty( $delivery['pvz_address'] ) ) : ?>
								<small class="mars-cart-totals__pvz-note"><?php echo esc_html( $delivery['pvz_address'] ); ?></small>
							<?php endif; ?>
						</th>
						<td data-title="<?php esc_attr_e( 'Доставка', 'mars2' ); ?>">0 ₽</td>
					</tr>
				<?php else : ?>
					<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
						<tr class="fee mars-cart-totals__shipping-row">
							<th>
								<?php esc_html_e( 'Доставка', 'mars2' ); ?>
								<?php if ( ! empty( $delivery['pvz_address'] ) ) : ?>
									<small class="mars-cart-totals__pvz-note"><?php echo esc_html( $delivery['pvz_address'] ); ?></small>
								<?php endif; ?>
							</th>
							<td data-title="<?php esc_attr_e( 'Доставка', 'mars2' ); ?>"><?php wc_cart_totals_fee_html( $fee ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			<?php endif; ?>

			<tr class="order-total">
				<th><?php esc_html_e( 'Итого', 'mars2' ); ?></th>
				<td data-title="<?php esc_attr_e( 'Итого', 'mars2' ); ?>"><?php wc_cart_totals_order_total_html(); ?></td>
			</tr>
		</tbody>
	</table>

	<div class="mars-cart-coupon">
		<div class="mars-cart-coupon__row">
			<input type="text" id="mars-cart-coupon-input" class="mars-form__input" placeholder="ПРОМОКОД">
			<button type="button" class="mars-btn mars-btn--outline" id="mars-cart-apply-coupon">ПРИМЕНИТЬ</button>
		</div>
		<div id="mars-cart-coupon-msg" class="mars-cart-coupon__msg" hidden></div>
	</div>

	<div class="wc-proceed-to-checkout mars-cart-totals__actions">
		<a
			href="<?php echo esc_url( wc_get_checkout_url() ); ?>"
			class="checkout-button mars-btn mars-btn--primary <?php echo $is_ready ? '' : 'is-locked'; ?>"
			aria-disabled="<?php echo $is_ready ? 'false' : 'true'; ?>"
			style="width:100%;justify-content:center;"
		>
			<?php esc_html_e( 'ПЕРЕЙТИ К ОПЛАТЕ (СБП) ↗', 'mars2' ); ?>
		</a>
		<?php if ( ! $is_ready ) : ?>
			<p class="mars-cart-totals__lock-note">
				<?php esc_html_e( 'Выберите «Самовывоз» или ПВЗ «СДЭК», чтобы перейти к оплате', 'mars2' ); ?>
			</p>
		<?php endif; ?>
	</div>
</div>