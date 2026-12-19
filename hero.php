<?php
/**
 * Файл: template-parts/hero.php
 * Назначение: Первый экран (Hero-блок) главной страницы:
 * единая полноширинная фотография модели из рандомного пула (одна и та же картинка адаптируется
 * по ширине для ПК и мобильных с центрированием модели по центру кадра),
 * наложение текстового блока с затемнением справа на ПК и снизу в адаптивной версии.
 * Подключается: В front-page.php через get_template_part( 'template-parts/hero', null, array( 'hero_photo' => ... ) ).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
if ( empty( $shop_url ) || '#' === $shop_url ) {
	$shop_url = home_url( '/shop/' );
}

$hero_photo = ! empty( $args['hero_photo'] ) ? $args['hero_photo'] : '';
if ( empty( $hero_photo ) && function_exists( 'mars2_get_random_model_photos' ) ) {
	$rand_photos = mars2_get_random_model_photos( 1 );
	$hero_photo  = $rand_photos[0] ?? 'PLACEHOLDER_HERO_MAIN.jpg';
}
?>

<section class="mars-hero" aria-label="<?php esc_attr_e( 'MARS² — Главный баннер', 'mars2' ); ?>">
	<div class="mars-hero__frame">
		<!-- Четыре угловые метки-кропмарки -->
		<span class="mars-hero__crop mars-hero__crop--tl" aria-hidden="true"></span>
		<span class="mars-hero__crop mars-hero__crop--tr" aria-hidden="true"></span>
		<span class="mars-hero__crop mars-hero__crop--bl" aria-hidden="true"></span>
		<span class="mars-hero__crop mars-hero__crop--br" aria-hidden="true"></span>

		<div class="mars-hero__stage">
			<div class="mars-hero__kicker">
				<?php esc_html_e( 'EST. 2015 // РОСТОВ-НА-ДОНУ', 'mars2' ); ?>
			</div>

			<!-- Единая случайная фотография модели для ПК и мобильной версии (модель по центру кадра) -->
			<img
				src="<?php echo esc_url( $hero_photo ); ?>"
				alt="<?php esc_attr_e( 'MARS² — Независимый концептуальный магазин одежды', 'mars2' ); ?>"
				class="mars-hero__main-img"
				loading="eager"
				referrerpolicy="no-referrer"
			>

			<!-- Контурный логотип MARS² поверх фото -->
			<div class="mars-hero__outline-logo" aria-hidden="true">
				<?php echo mars_icon( 'logo-mars2-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<!-- Текстовый блок поверх фото: справа с затемнением на ПК, снизу с затемнением на мобильных -->
			<div class="mars-hero__overlay">
				<div class="mars-hero__info-body">
					<h1 class="mars-hero__title">
						<?php esc_html_e( 'MARS² // НЕЗАВИСИМЫЙ ВЗГЛЯД НА ОДЕЖДУ С 2015 ГОДА', 'mars2' ); ?>
					</h1>
					<p class="mars-hero__desc">
						<?php esc_html_e( 'Независимый концептуальный магазин одежды в Ростове-на-Дону. Авторский отбор, выразительные силуэты, внимание к материалам и дизайн, за которым стоит позиция.', 'mars2' ); ?>
					</p>
				</div>

				<div class="mars-hero__info-footer">
					<a href="<?php echo esc_url( $shop_url ); ?>" class="mars-hero__cta">
						<span><?php esc_html_e( 'В каталог', 'mars2' ); ?></span>
						<span class="mars-hero__cta-arrow" aria-hidden="true">↗</span>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>
