<?php
/**
 * Файл: taxonomy-brand.php
 * Назначение: Архив товаров конкретного бренда (/brand/{slug}).
 * Выводит название и описание бренда, сетку товаров (4 колонки на ПК, 2 на мобильных)
 * и бесконечную подгрузку следующих позиций бренда.
 * Подключается: Автоматически иерархией шаблонов WordPress при открытии термина таксономии `brand`.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$term       = get_queried_object();
$brand_slug = ( $term && ! is_wp_error( $term ) ) ? $term->slug : '';
$brand_name = ( $term && ! is_wp_error( $term ) ) ? $term->name : __( 'Бренд', 'mars2' );
$brand_desc = ($term && ! is_wp_error( $term ) ) ? term_description( $term->term_id, 'brand' ) : '';

$paged = max( 1, get_query_var( 'paged' ) );
$query = new WP_Query(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 40,
		'paged'          => $paged,
		'tax_query'      => array(
			array(
				'taxonomy' => 'brand',
				'field'    => 'slug',
				'terms'    => $brand_slug,
			),
		),
	)
);
?>

<section class="mars-catalog-page mars-brand-archive">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<a href="<?php echo esc_url( home_url( '/brands/' ) ); ?>" class="mars-back-link">
				<?php esc_html_e( '← ВСЕ БРЕНДЫ / ALL BRANDS', 'mars2' ); ?>
			</a>
			<span>
				<?php
				printf(
					/* translators: %d: количество товаров */
					esc_html__( 'ПОЗИЦИЙ В НАЛИЧИИ: %d', 'mars2' ),
					(int) $query->found_posts
				);
				?>
			</span>
		</div>
		<h1 class="mars-page-title"><?php echo esc_html( $brand_name ); ?></h1>
		<?php if ( ! empty( $brand_desc ) ) : ?>
			<div class="mars-page-header__desc"><?php echo wp_kses_post( $brand_desc ); ?></div>
		<?php endif; ?>
	</header>

	<div class="mars-catalog-body mars-catalog-body--full">
		<div
			class="mars-products-grid"
			id="mars-products-grid"
			data-paged="1"
			data-max-pages="<?php echo esc_attr( (int) $query->max_num_pages ); ?>"
			data-per-page="40"
			data-brand="<?php echo esc_attr( $brand_slug ); ?>"
			data-orderby="date"
		>
			<?php
			if ( $query->have_posts() ) :
				while ( $query->have_posts() ) :
					$query->the_post();
					get_template_part( 'template-parts/product-card' );
				endwhile;
				wp_reset_postdata();
			else :
				?>
				<p class="mars-empty-state"><?php esc_html_e( 'Товары данного бренда временно отсутствуют.', 'mars2' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="mars-infinite-status" id="mars-infinite-status" aria-live="polite">
			<span class="mars-infinite-loader" id="mars-infinite-loader" hidden>
				<?php esc_html_e( 'ЗАГРУЗКА…', 'mars2' ); ?>
			</span>
			<span class="mars-infinite-end" id="mars-infinite-end" <?php echo ( (int) $query->max_num_pages <= 1 ) ? '' : 'hidden'; ?>>
				<?php esc_html_e( 'ТОВАРЫ ЗАКОНЧИЛИСЬ', 'mars2' ); ?>
			</span>
		</div>
		<div id="mars-scroll-sentinel" class="mars-scroll-sentinel" aria-hidden="true"></div>
	</div>
</section>

<?php
get_footer();