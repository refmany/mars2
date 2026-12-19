<?php
/**
 * Файл: template-parts/cdek-block.php
 * Назначение: Модуль доставки CDEK на главной странице с картой-превью, фирменным знаком
 * и подписью «Курьер / ПВЗ / Самовывоз» строго по визуальному референсу.
 * Подключается: В front-page.php над синим блоком подписки на дропы.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$store_page_url = home_url( '/offline-shop/' );
?>

<section class="mars-cdek-card" aria-label="<?php esc_attr_e( 'Условия доставки СДЭК и самовывоза', 'mars2' ); ?>">
	<a href="<?php echo esc_url( $store_page_url ); ?>" class="mars-cdek-card__map">
		<img
			src="PLACEHOLDER_CDEK_MAP_PREVIEW.jpg"
			alt="<?php esc_attr_e( 'Карта пунктов выдачи СДЭК и самовывоза MARS²', 'mars2' ); ?>"
			loading="lazy"
			class="mars-cdek-card__map-img"
		>
		<span class="mars-cdek-card__pin" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.5">
				<path d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10z" fill="#ffffff"/>
				<circle cx="12" cy="11" r="2.2" fill="#000000"/>
			</svg>
		</span>
	</a>

	<div class="mars-cdek-card__body">
		<div class="mars-cdek-card__brand">
			<span class="mars-cdek-card__dot" aria-hidden="true"></span>
			<strong>CDEK</strong>
		</div>
		<p class="mars-cdek-card__modes">
			<?php esc_html_e( 'Курьер / ПВЗ / Самовывоз', 'mars2' ); ?>
		</p>
	</div>
</section>