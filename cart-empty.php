<?php
/**
 * Шаблон пустой корзины MARS².
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>

<div class="mars-cart-page mars-cart-page--empty">
	<div class="mars-account-section__head">
		<h1 class="mars-account-section__title"><?php esc_html_e( 'КОРЗИНА', 'mars2' ); ?></h1>
		<span class="mars-account-section__count">0 POS.</span>
	</div>

	<div class="mars-cart-empty-state">
		<p class="mars-cart-empty-state__text"><?php esc_html_e( 'Корзина пока пустая', 'mars2' ); ?></p>
		<a href="<?php echo esc_url( $shop_url ); ?>" class="mars-btn mars-btn--primary">
			<?php esc_html_e( 'ПЕРЕЙТИ В КАТАЛОГ ↗', 'mars2' ); ?>
		</a>
	</div>
</div>