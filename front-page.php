<?php
/**
 * Файл: front-page.php
 * Назначение: Главная страница интернет-магазина MARS².
 * Структура секций:
 * 1) Hero-баннер (единая полноширинная фотография модели из случайного пула с затемнением и текстом)
 * 2) Модели (блок 1 — 4 случайные фотографии моделей из пула, меняются при обновлении)
 * 3) Активная продажа (блок 1 — тематические сезонные позиции; обозначено только в коде)
 * 4) Модели (блок 2 — 4 случайные фотографии моделей из пула, меняются при обновлении)
 * 5) Активная продажа (блок 2 — тематические сезонные позиции; обозначено только в коде)
 * 6) Нижняя модульная сетка: Бренды A–Z / А–Я | Новинки | Доставка CDEK + Подписка на дропы.
 * Подключается: Автоматически WordPress для статической главной страницы.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// Выбираем 9 уникальных случайных фото моделей на текущий показ страницы (1 для Hero + 4 + 4 для блоков моделей).
$random_models = function_exists( 'mars2_get_random_model_photos' ) ? mars2_get_random_model_photos( 9 ) : array();
$hero_photo    = $random_models[0] ?? 'PLACEHOLDER_HERO_MAIN.jpg';
?>

<!-- 1. HERO-СЕКЦИЯ (ПОЛНОШИРИННОЕ ФОТО С НАЛОЖЕНИЕМ ТЕКСТА И ЗАТЕМНЕНИЕМ) -->
<?php get_template_part( 'template-parts/hero', null, array( 'hero_photo' => $hero_photo ) ); ?>

<!-- РАЗДЕЛИТЕЛЬ -->
<?php
get_template_part(
	'template-parts/marquee',
	null,
	array(
		'text' => __( 'NEW DROP // 2026 // RE-SELL & ORIGINAL ARCHIVE // MARS²', 'mars2' ),
	)
);
?>

<!-- 2. БЛОК: МОДЕЛИ (ЧАСТЬ 1 — РАНДОМНЫЙ ПУЛ ФОТО МОДЕЛЕЙ) -->
<section class="mars-lookbook mars-lookbook--part-1" data-mars-section="models-1" aria-label="<?php esc_attr_e( 'Лукбук сезона 2026 — Часть 1', 'mars2' ); ?>">
	<div class="mars-lookbook__row mars-lookbook__row--models">
		<?php
		$models_block_1 = array(
			array(
				'img'   => $random_models[1] ?? 'PLACEHOLDER_PHOTO_01.jpg',
				'alt'   => __( 'MARS² Lookbook — Outerwear', 'mars2' ),
				'align' => 'center',
				'tone'  => 'white',
				'tag'   => 'OUTERWEAR',
			),
			array(
				'img'   => $random_models[2] ?? 'PLACEHOLDER_PHOTO_02.jpg',
				'alt'   => __( 'MARS² Lookbook — Archive', 'mars2' ),
				'align' => 'bottom-left',
				'tone'  => 'white',
				'tag'   => 'ARCHIVE',
			),
			array(
				'img'   => $random_models[3] ?? 'PLACEHOLDER_PHOTO_03.jpg',
				'alt'   => __( 'MARS² Lookbook — Drop 26', 'mars2' ),
				'align' => 'top-right',
				'tone'  => 'white',
				'tag'   => 'DROP 26',
			),
			array(
				'img'   => $random_models[4] ?? 'PLACEHOLDER_PHOTO_04.jpg',
				'alt'   => __( 'MARS² Lookbook — Denim & Cargo', 'mars2' ),
				'align' => 'center',
				'tone'  => 'white',
				'tag'   => 'DENIM',
			),
		);
		foreach ( $models_block_1 as $slot ) :
			?>
			<article class="mars-lookbook__slot mars-lookbook__slot--logo-<?php echo esc_attr( $slot['align'] ); ?> mars-lookbook__slot--tone-<?php echo esc_attr( $slot['tone'] ); ?>">
				<img src="<?php echo esc_url( $slot['img'] ); ?>" alt="<?php echo esc_attr( $slot['alt'] ); ?>" loading="lazy" referrerpolicy="no-referrer" class="mars-lookbook__img">
				<div class="mars-lookbook__overlay-logo" aria-hidden="true">
					<?php echo mars_icon( 'logo-mars2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<span class="mars-lookbook__caption"><?php echo esc_html( $slot['tag'] ); ?></span>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<!-- РАЗДЕЛИТЕЛЬ -->
<?php
get_template_part(
	'template-parts/marquee',
	null,
	array(
		'text' => __( 'WINTER SELECTION // OUTERWEAR & SHELL // MARS²', 'mars2' ),
	)
);
?>

<!-- 3. БЛОК: АКТИВНАЯ ПРОДАЖА #1 (ТЕМАТИЧЕСКИЕ ПОЗИЦИИ — СЕЗОН: КУРТКИ) -->
<?php
get_template_part(
	'template-parts/active-sale',
	null,
	array(
		'slot'     => 1,
		'category' => 'outerwear',
		'offset'   => 0,
	)
);
?>

<!-- РАЗДЕЛИТЕЛЬ -->
<?php
get_template_part(
	'template-parts/marquee',
	null,
	array(
		'text' => __( 'NEW DROP // 2026 // INDEPENDENT SELECTION // MARS²', 'mars2' ),
	)
);
?>

<!-- 4. БЛОК: МОДЕЛИ (ЧАСТЬ 2 — РАНДОМНЫЙ ПУЛ ФОТО МОДЕЛЕЙ) -->
<section class="mars-lookbook mars-lookbook--part-2" data-mars-section="models-2" aria-label="<?php esc_attr_e( 'Лукбук сезона 2026 — Часть 2', 'mars2' ); ?>">
	<div class="mars-lookbook__row mars-lookbook__row--models">
		<?php
		$models_block_2 = array(
			array(
				'img'   => $random_models[5] ?? 'PLACEHOLDER_PHOTO_05.jpg',
				'alt'   => __( 'MARS² Lookbook — Knitwear', 'mars2' ),
				'align' => 'top-left',
				'tone'  => 'white',
				'tag'   => 'KNIT',
			),
			array(
				'img'   => $random_models[6] ?? 'PLACEHOLDER_PHOTO_06.jpg',
				'alt'   => __( 'MARS² Lookbook — Heavy Jersey', 'mars2' ),
				'align' => 'center',
				'tone'  => 'white',
				'tag'   => 'JERSEY',
			),
			array(
				'img'   => $random_models[7] ?? 'PLACEHOLDER_PHOTO_07.jpg',
				'alt'   => __( 'MARS² Lookbook — Tech Shell', 'mars2' ),
				'align' => 'bottom-right',
				'tone'  => 'white',
				'tag'   => 'SHELL',
			),
			array(
				'img'   => $random_models[8] ?? 'PLACEHOLDER_PHOTO_08.jpg',
				'alt'   => __( 'MARS² Lookbook — Editorial', 'mars2' ),
				'align' => 'center',
				'tone'  => 'white',
				'tag'   => 'EDITORIAL',
			),
		);
		foreach ( $models_block_2 as $slot ) :
			?>
			<article class="mars-lookbook__slot mars-lookbook__slot--logo-<?php echo esc_attr( $slot['align'] ); ?> mars-lookbook__slot--tone-<?php echo esc_attr( $slot['tone'] ); ?>">
				<img src="<?php echo esc_url( $slot['img'] ); ?>" alt="<?php echo esc_attr( $slot['alt'] ); ?>" loading="lazy" referrerpolicy="no-referrer" class="mars-lookbook__img">
				<div class="mars-lookbook__overlay-logo" aria-hidden="true">
					<?php echo mars_icon( 'logo-mars2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<span class="mars-lookbook__caption"><?php echo esc_html( $slot['tag'] ); ?></span>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<!-- РАЗДЕЛИТЕЛЬ -->
<?php
get_template_part(
	'template-parts/marquee',
	null,
	array(
		'text' => __( 'ORIGINAL BRAND // CURATED SELECTION // ROSTOV-ON-DON // MARS²', 'mars2' ),
	)
);
?>

<!-- 5. БЛОК: АКТИВНАЯ ПРОДАЖА #2 (ТЕМАТИЧЕСКИЕ ПОЗИЦИИ — КАПСУЛА СЕЗОНА) -->
<?php
get_template_part(
	'template-parts/active-sale',
	null,
	array(
		'slot'     => 2,
		'category' => 'hoodies',
		'offset'   => 4,
	)
);
?>

<!-- 6. НИЖНЯЯ МОДУЛЬНАЯ СЕТКА ГЛАВНОЙ СТРАНИЦЫ (БРЕНДЫ A-Z | НОВИНКИ | СДЭК + ПОДПИСКА) -->
<section class="mars-home-grid" aria-label="<?php esc_attr_e( 'Бренды, новинки и доставка', 'mars2' ); ?>">
	<!-- Левая колонка: Алфавитный индекс брендов A-Z / А-Я -->
	<div class="mars-home-grid__brands">
		<?php get_template_part( 'template-parts/brand-index', null, array( 'compact' => true ) ); ?>
	</div>

	<!-- Центральная колонка: НОВИНКИ / NEW ARRIVALS -->
	<div class="mars-home-grid__new">
		<div class="mars-section-head">
			<h2 class="mars-section-title"><?php esc_html_e( 'НОВИНКИ / NEW ARRIVALS', 'mars2' ); ?></h2>
			<a href="<?php echo esc_url( function_exists( 'mars2_get_new_page_url' ) ? mars2_get_new_page_url() : home_url( '/new/' ) ); ?>" class="mars-section-link">
				<?php esc_html_e( 'ВСЕ НОВИНКИ ↗', 'mars2' ); ?>
			</a>
		</div>

		<?php
		$new_products = function_exists( 'mars2_get_new_arrivals_query' )
			? mars2_get_new_arrivals_query( 4, 1 )
			: new WP_Query(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);
		?>

		<?php if ( $new_products->have_posts() ) : ?>
			<div class="mars-products-grid mars-products-grid--home">
				<?php
				while ( $new_products->have_posts() ) :
					$new_products->the_post();
					get_template_part( 'template-parts/product-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="mars-empty-state">
				<?php esc_html_e( 'Товары скоро появятся в каталоге.', 'mars2' ); ?>
			</p>
		<?php endif; ?>
	</div>

	<!-- Правая колонка: Блок СДЭК сверху + синий блок ПОДПИСКА НА ДРОПЫ снизу -->
	<aside class="mars-home-grid__sidebar">
		<?php get_template_part( 'template-parts/cdek-block' ); ?>
		<?php get_template_part( 'template-parts/subscribe-block' ); ?>
	</aside>
</section>

<?php
get_footer();