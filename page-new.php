<?php
/**
 * Template Name: Новинки (MARS²)
 * Файл: page-new.php
 * Назначение: Страница «Новинки» — выводит сетку новинок через единый источник
 * mars2_get_new_arrivals_query() (по 40 позиций), с бесконечной подгрузкой
 * через IntersectionObserver и флагом data-new-only="1".
 * Подключается: Выбирается как шаблон страницы «Новинки» в админке WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$new_query = function_exists( 'mars2_get_new_arrivals_query' )
	? mars2_get_new_arrivals_query( 40, 1 )
	: new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 40,
			'paged'          => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
?>

<section class="mars-catalog-page mars-new-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'NEW ARRIVALS // SEASON 2026', 'mars2' ); ?></span>
			<span>
				<?php
				printf(
					/* translators: %d: количество новинок */
					esc_html__( 'ПОСТУПЛЕНИЙ: %d', 'mars2' ),
					(int) $new_query->found_posts
				);
				?>
			</span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'НОВИНКИ / NEW ARRIVALS', 'mars2' ); ?></h1>
	</header>

	<div class="mars-catalog-body mars-catalog-body--full">
		<div
			class="mars-products-grid"
			id="mars-products-grid"
			data-paged="1"
			data-max-pages="<?php echo esc_attr( (int) $new_query->max_num_pages ); ?>"
			data-per-page="40"
			data-orderby="date"
			data-new-only="1"
		>
			<?php
			if ( $new_query->have_posts() ) :
				while ( $new_query->have_posts() ) :
					$new_query->the_post();
					get_template_part( 'template-parts/product-card' );
				endwhile;
				wp_reset_postdata();
			else :
				?>
				<p class="mars-empty-state"><?php esc_html_e( 'Новых поступлений пока нет.', 'mars2' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="mars-infinite-status" id="mars-infinite-status" aria-live="polite">
			<span class="mars-infinite-loader" id="mars-infinite-loader" hidden>
				<?php esc_html_e( 'ЗАГРУЗКА…', 'mars2' ); ?>
			</span>
			<span class="mars-infinite-end" id="mars-infinite-end" <?php echo ( (int) $new_query->max_num_pages <= 1 ) ? '' : 'hidden'; ?>>
				<?php esc_html_e( 'ТОВАРЫ ЗАКОНЧИЛИСЬ', 'mars2' ); ?>
			</span>
		</div>
		<div id="mars-scroll-sentinel" class="mars-scroll-sentinel" aria-hidden="true"></div>
	</div>
</section>

<?php
get_footer();