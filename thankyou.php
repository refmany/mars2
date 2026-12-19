<?php
/**
 * Страница подтверждения заказа MARS² («ЗАКАЗ УСПЕШНО ОФОРМЛЕН»).
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$orders_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url( '/my-account/orders/' );
?>

<div class="mars-thankyou-page">
	<?php if ( $order ) : ?>
		<div class="mars-account-section__head">
			<h1 class="mars-account-section__title"><?php esc_html_e( 'ЗАКАЗ УСПЕШНО ОФОРМЛЕН', 'mars2' ); ?></h1>
			<span class="mars-account-section__count">ORDER #<?php echo esc_html( $order->get_order_number() ); ?></span>
		</div>

		<div class="mars-thankyou-box">
			<div class="mars-thankyou-box__grid">
				<div class="mars-thankyou-box__cell">
					<span class="mars-thankyou-box__label">НОМЕР ЗАКАЗА</span>
					<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
				</div>
				<div class="mars-thankyou-box__cell">
					<span class="mars-thankyou-box__label">ДАТА</span>
					<strong><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'd.m.Y H:i' ) ); ?></strong>
				</div>
				<div class="mars-thankyou-box__cell">
					<span class="mars-thankyou-box__label">СПОСОБ ОПЛАТЫ</span>
					<strong><?php echo esc_html( $order->get_payment_method_title() ?: 'СБП' ); ?></strong>
				</div>
				<div class="mars-thankyou-box__cell">
					<span class="mars-thankyou-box__label">ИТОГО ОПЛАЧЕНО</span>
					<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
				</div>
			</div>

			<?php
			$delivery_mode = $order->get_meta( '_mars2_delivery_mode' );
			$pvz_address   = $order->get_meta( '_mars2_cdek_pvz_address' );
			?>
			<div class="mars-thankyou-box__delivery">
				<span class="mars-thankyou-box__label">ПОЛУЧЕНИЕ ЗАКАЗА</span>
				<?php if ( 'cdek' === $delivery_mode ) : ?>
					<p><strong>Доставка СДЭК</strong><?php echo $pvz_address ? ' — ' . esc_html( $pvz_address ) : ''; ?></p>
				<?php else : ?>
					<p><strong>Самовывоз из магазина MARS²</strong> (0 ₽)</p>
				<?php endif; ?>
			</div>

			<div class="mars-thankyou-box__actions">
				<a href="<?php echo esc_url( $orders_url ); ?>" class="mars-btn mars-btn--primary">
					<?php esc_html_e( 'ПЕРЕЙТИ В ЗАКАЗЫ (ЛИЧНЫЙ КАБИНЕТ) ↗', 'mars2' ); ?>
				</a>
			</div>
		</div>
	<?php else : ?>
		<div class="mars-account-section__head">
			<h1 class="mars-account-section__title"><?php esc_html_e( 'ЗАКАЗ УСПЕШНО ОФОРМЛЕН', 'mars2' ); ?></h1>
		</div>
		<div class="mars-thankyou-box">
			<a href="<?php echo esc_url( $orders_url ); ?>" class="mars-btn mars-btn--primary">
				<?php esc_html_e( 'ПЕРЕЙТИ В ЗАКАЗЫ ↗', 'mars2' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>