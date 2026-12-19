<?php
/**
 * Файл: template-parts/active-sale.php
 * Назначение: Секция «АКТИВНАЯ ПРОДАЖА» (внутреннее обозначение в коде).
 * Выводит тематическую подборку сезонных позиций (например, зимние куртки / outerwear)
 * без отображения названия «Активная продажа» на витрине сайта.
 * Подключается: В front-page.php в порядке: модели — активная продажа — модели — активная продажа.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slot_num      = ! empty( $args['slot'] ) ? absint( $args['slot'] ) : 1;
$category_slug = ! empty( $args['category'] ) ? sanitize_title( $args['category'] ) : '';
$offset        = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;

$query_args = array(
	'post_type'      => 'product',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'offset'         => $offset,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'meta_query'     => array(
		array(
			'key'     => '_stock_status',
			'value'   => 'instock',
			'compare' => '=',
		),
	),
);

if ( ! empty( $category_slug ) && function_exists( 'term_exists' ) && term_exists( $category_slug, 'product_cat' ) ) {
	$query_args['tax_query'] = array(
		array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $category_slug,
		),
	);
}

$active_sale_query = new WP_Query( $query_args );

// Если в тематической категории меньше 4 товаров, добираем актуальными позициями в наличии.
if ( ! $active_sale_query->have_posts() && ! empty( $query_args['tax_query'] ) ) {
	unset( $query_args['tax_query'] );
	$active_sale_query = new WP_Query( $query_args );
}
?>

<!-- СЕКЦИЯ: АКТИВНАЯ ПРОДАЖА (БЛОК <?php echo esc_html( $slot_num ); ?> — ТЕМАТИЧЕСКИЕ СЕЗОННЫЕ ПОЗИЦИИ) -->
<section
	class="mars-active-sale mars-active-sale--slot-<?php echo esc_attr( $slot_num ); ?>"
	data-mars-section="active-sale"
	data-active-sale-slot="<?php echo esc_attr( $slot_num ); ?>"
	aria-label="<?php esc_attr_e( 'Тематическая подборка сезона', 'mars2' ); ?>"
>
	<?php if ( $active_sale_query->have_posts() ) : ?>
		<div class="mars-products-grid mars-active-sale__grid">
			<?php
			while ( $active_sale_query->have_posts() ) :
				$active_sale_query->the_post();
				get_template_part( 'template-parts/product-card' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	<?php endif; ?>
</section>
