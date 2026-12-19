<?php
/**
 * Шаблон вкладки «Заказы» (Активные заказы + История заказов) в стилистике MARS²
 * с трансляцией актуального статуса доставки из API СДЭК.
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$all_orders = wc_get_orders(
	array(
		'customer' => get_current_user_id(),
		'limit'    => -1,
		'orderby'  => 'date',
		'order'    => 'DESC',
	)
);

// При каждом открытии вкладки «Заказы» сбрасываем 15-минутный кеш СДЭК:
// статус будет запрошен заново с сервера для каждого заказа доставки.
foreach ( $all_orders as $refresh_order ) {
	if ( 'cdek' === $refresh_order->get_meta( '_mars2_delivery_mode' ) ) {
		delete_transient( 'mars2_cdek_status_' . $refresh_order->get_id() );
	}
}

$active_statuses = array( 'pending', 'processing', 'on-hold' );
$active_orders   = array();
$history_orders  = array();

foreach ( $all_orders as $order ) {
	if ( in_array( $order->get_status(), $active_statuses, true ) ) {
		$active_orders[] = $order;
	} else {
		$history_orders[] = $order;
	}
}

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>

<div class="mars-account-section mars-account-orders">
	<!-- Блок 1: Активные заказы -->
	<div class="mars-orders-block">
		<h2 class="mars-account-section__title"><?php esc_html_e( 'АКТИВНЫЕ ЗАКАЗЫ', 'mars2' ); ?></h2>

		<?php if ( empty( $active_orders ) ) : ?>
			<p class="mars-orders-empty-text"><?php esc_html_e( 'Активных заказов нет', 'mars2' ); ?></p>
		<?php else : ?>
			<div class="mars-orders-list">
				<?php
				foreach ( $active_orders as $order ) :
					$cdek_info = function_exists( 'mars2_get_cdek_order_status' )
						? mars2_get_cdek_order_status( $order )
						: array(
							'status_label' => wc_get_order_status_name( $order->get_status() ),
							'track_number' => '',
						);
					?>
					<div class="mars-order-card">
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'ЗАКАЗ', 'mars2' ); ?></span>
							<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'ДАТА', 'mars2' ); ?></span>
							<span><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'd.m.Y' ) ); ?></span>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'СТАТУС', 'mars2' ); ?></span>
							<span class="mars-order-status mars-order-status--active">
								<?php echo esc_html( $cdek_info['status_label'] ); ?>
								<?php if ( ! empty( $cdek_info['track_number'] ) ) : ?>
									<br><small>Трек СДЭК: <?php echo esc_html( $cdek_info['track_number'] ); ?></small>
								<?php endif; ?>
							</span>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'СУММА', 'mars2' ); ?></span>
							<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
						</div>
						<div class="mars-order-card__action">
							<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="mars-btn mars-btn--outline">
								<?php esc_html_e( 'ПОДРОБНЕЕ ↗', 'mars2' ); ?>
							</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Блок 2: История заказов + иллюстрация пакета MARS² при пустой истории -->
	<div class="mars-orders-block mars-orders-block--history">
		<h2 class="mars-account-section__title"><?php esc_html_e( 'ИСТОРИЯ ЗАКАЗОВ', 'mars2' ); ?></h2>

		<?php if ( empty( $history_orders ) ) : ?>
			<div class="mars-account-empty-box">
				<div class="mars-account-empty-box__content">
					<p class="mars-orders-empty-text"><?php esc_html_e( 'Заказов нет', 'mars2' ); ?></p>
					<?php if ( empty( $active_orders ) ) : ?>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="mars-btn mars-btn--primary" style="margin-top:16px;">
							<?php esc_html_e( 'ПЕРЕЙТИ В КАТАЛОГ ↗', 'mars2' ); ?>
						</a>
					<?php endif; ?>
				</div>

				<!-- Фирменный пакет MARS² в 1px сетке -->
				<div class="mars-account-empty-box__art" aria-hidden="true">
					<svg viewBox="0 0 180 180" fill="none">
						<path d="M64 56V42C64 27.6 75.6 16 90 16C104.4 16 116 27.6 116 42V56" stroke="currentColor" stroke-width="2.5"/>
						<rect x="28" y="56" width="124" height="106" fill="#0A0A0A" stroke="#0A0A0A" stroke-width="1.5"/>
						<path d="M126 56L152 82M112 56L152 96M136 82L116 102M152 110L128 134" stroke="#0038FF" stroke-width="3"/>
						<text x="42" y="144" fill="#FFFFFF" font-family="JetBrains Mono, monospace" font-weight="700" font-size="18" letter-spacing="1">MARS²</text>
					</svg>
				</div>
			</div>
		<?php else : ?>
			<div class="mars-orders-list">
				<?php
				foreach ( $history_orders as $order ) :
					$cdek_info = function_exists( 'mars2_get_cdek_order_status' )
						? mars2_get_cdek_order_status( $order )
						: array(
							'status_label' => wc_get_order_status_name( $order->get_status() ),
							'track_number' => '',
						);
					?>
					<div class="mars-order-card">
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'ЗАКАЗ', 'mars2' ); ?></span>
							<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'ДАТА', 'mars2' ); ?></span>
							<span><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'd.m.Y' ) ); ?></span>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'СТАТУС', 'mars2' ); ?></span>
							<span class="mars-order-status">
								<?php echo esc_html( $cdek_info['status_label'] ); ?>
								<?php if ( ! empty( $cdek_info['track_number'] ) ) : ?>
									<br><small>Трек СДЭК: <?php echo esc_html( $cdek_info['track_number'] ); ?></small>
								<?php endif; ?>
							</span>
						</div>
						<div class="mars-order-card__col">
							<span class="mars-order-card__label"><?php esc_html_e( 'СУММА', 'mars2' ); ?></span>
							<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
						</div>
						<div class="mars-order-card__action">
							<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="mars-btn mars-btn--outline">
								<?php esc_html_e( 'СМОТРЕТЬ ↗', 'mars2' ); ?>
							</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>