<?php
/**
 * Файл: woocommerce/archive-product.php
 * Назначение: Главный шаблон каталога товаров WooCommerce (Магазин, категории, результаты поиска).
 * Реализует сетку 4 колонки на ПК и 2 колонки на мобильных (заполнение слева направо ряд за рядом),
 * боковую панель фильтров на ПК и выезжающую панель «ФИЛЬТР» на мобильных, сортировку,
 * а также бесконечную AJAX-подгрузку по 40 товаров через IntersectionObserver с сохранением фильтров в URL.
 * Подключается: Автоматически WooCommerce при открытии каталога и архивов таксономий товаров.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header( 'shop' );

// Считываем активные фильтры из URL для первичного серверного рендера.
$active_sizes = isset( $_GET['size'] ) ? array_filter( array_map( 'sanitize_title', (array) wp_unslash( $_GET['size'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_color = isset( $_GET['color'] ) ? array_filter( array_map( 'sanitize_title', (array) wp_unslash( $_GET['color'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_cats  = isset( $_GET['category'] ) ? array_filter( array_map( 'sanitize_title', (array) wp_unslash( $_GET['category'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$min_price    = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? floatval( $_GET['min_price'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$max_price    = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? floatval( $_GET['max_price'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$orderby      = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'date'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Если открыт архив конкретной категории товаров, учитываем её.
if ( is_product_category() ) {
	$queried_cat = get_queried_object();
	if ( $queried_cat && ! is_wp_error( $queried_cat ) && ! in_array( $queried_cat->slug, $active_cats, true ) ) {
		$active_cats[] = $queried_cat->slug;
	}
}

$tax_query  = array( 'relation' => 'AND' );
$meta_query = array( 'relation' => 'AND' );

if ( ! empty( $active_sizes ) ) {
	$tax_query[] = array(
		'taxonomy' => 'pa_size',
		'field'    => 'slug',
		'terms'    => $active_sizes,
		'operator' => 'IN',
	);
}

if ( ! empty( $active_color ) ) {
	$tax_query[] = array(
		'taxonomy' => 'pa_color',
		'field'    => 'slug',
		'terms'    => $active_color,
		'operator' => 'IN',
	);
}

if ( ! empty( $active_cats ) ) {
	$tax_query[] = array(
		'taxonomy' => 'product_cat',
		'field'    => 'slug',
		'terms'    => $active_cats,
		'operator' => 'IN',
	);
}

if ( null !== $min_price || null !== $max_price ) {
	$price_clause = array(
		'key'  => '_price',
		'type' => 'NUMERIC',
	);
	if ( null !== $min_price && null !== $max_price ) {
		$price_clause['value']   = array( $min_price, $max_price );
		$price_clause['compare'] = 'BETWEEN';
	} elseif ( null !== $min_price ) {
		$price_clause['value']   = $min_price;
		$price_clause['compare'] = '>=';
	} else {
		$price_clause['value']   = $max_price;
		$price_clause['compare'] = '<=';
	}
	$meta_query[] = $price_clause;
}

$query_args = array(
	'post_type'      => 'product',
	'post_status'    => 'publish',
	'posts_per_page' => 40,
	'paged'          => 1,
	'tax_query'      => $tax_query,
	'meta_query'     => $meta_query,
);

if ( is_search() && get_search_query() ) {
	$query_args['s'] = get_search_query();
}

switch ( $orderby ) {
	case 'price':
		$query_args['meta_key'] = '_price';
		$query_args['orderby']  = 'meta_value_num';
		$query_args['order']    = 'ASC';
		break;
	case 'price-desc':
		$query_args['meta_key'] = '_price';
		$query_args['orderby']  = 'meta_value_num';
		$query_args['order']    = 'DESC';
		break;
	case 'date':
	default:
		$query_args['orderby'] = 'date';
		$query_args['order']   = 'DESC';
		break;
}

$catalog_query = new WP_Query( $query_args );
?>

<section class="mars-catalog-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'CATALOGUE // ALL ITEMS', 'mars2' ); ?></span>
			<span id="mars-catalog-found">
				<?php
				printf(
					/* translators: %d: количество найденных товаров */
					esc_html__( 'НАЙДЕНО ПОЗИЦИЙ: %d', 'mars2' ),
					(int) $catalog_query->found_posts
				);
				?>
			</span>
		</div>
		<h1 class="mars-page-title">
			<?php
			if ( is_search() ) {
				printf(
					/* translators: %s: поисковый запрос */
					esc_html__( 'ПОИСК: «%s»', 'mars2' ),
					esc_html( get_search_query() )
				);
			} elseif ( is_product_category() ) {
				single_cat_title();
			} else {
				esc_html_e( 'КАТАЛОГ / CATALOG', 'mars2' );
			}
			?>
		</h1>
	</header>

	<!-- Панель управления над сеткой: кнопка «ФИЛЬТР» (для мобильных/планшетов) и сортировка -->
	<div class="mars-catalog-toolbar">
		<button
			type="button"
			class="mars-catalog-toolbar__filter-btn"
			id="mars-mobile-filter-open"
			aria-expanded="false"
			aria-controls="mars-filters-panel"
		>
			<?php echo mars_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'ФИЛЬТР', 'mars2' ); ?></span>
			<span class="mars-catalog-toolbar__badge" id="mars-mobile-filter-count">0</span>
		</button>

		<div class="mars-catalog-toolbar__sort">
			<label for="mars-catalog-orderby" class="mars-catalog-toolbar__sort-label">
				<?php esc_html_e( 'СОРТИРОВКА:', 'mars2' ); ?>
			</label>
			<select id="mars-catalog-orderby" class="mars-catalog-toolbar__select" name="orderby">
				<option value="date" <?php selected( $orderby, 'date' ); ?>>
					<?php esc_html_e( 'СНАЧАЛА НОВЫЕ', 'mars2' ); ?>
				</option>
				<option value="price" <?php selected( $orderby, 'price' ); ?>>
					<?php esc_html_e( 'ЦЕНА: ПО ВОЗРАСТАНИЮ', 'mars2' ); ?>
				</option>
				<option value="price-desc" <?php selected( $orderby, 'price-desc' ); ?>>
					<?php esc_html_e( 'ЦЕНА: ПО УБЫВАНИЮ', 'mars2' ); ?>
				</option>
			</select>
		</div>
	</div>

	<!-- Двухколоночный каркас: слева фильтры, справа сетка 4 колонки (ПК) / 2 колонки (моб.) -->
	<div class="mars-catalog-layout">
		<?php get_template_part( 'template-parts/filters' ); ?>

		<div class="mars-catalog-body">
			<div
				class="mars-products-grid"
				id="mars-products-grid"
				data-paged="1"
				data-max-pages="<?php echo esc_attr( (int) $catalog_query->max_num_pages ); ?>"
				data-per-page="40"
				data-orderby="<?php echo esc_attr( $orderby ); ?>"
			>
				<?php
				if ( $catalog_query->have_posts() ) :
					while ( $catalog_query->have_posts() ) :
						$catalog_query->the_post();
						get_template_part( 'template-parts/product-card' );
					endwhile;
					wp_reset_postdata();
				else :
					?>
					<div class="mars-empty-state">
						<p><?php esc_html_e( 'По выбранным параметрам товары не найдены.', 'mars2' ); ?></p>
					</div>
				<?php endif; ?>
			</div>

			<!-- Статусы бесконечной подгрузки -->
			<div class="mars-infinite-status" id="mars-infinite-status" aria-live="polite">
				<span class="mars-infinite-loader" id="mars-infinite-loader" hidden>
					<?php esc_html_e( 'ЗАГРУЗКА…', 'mars2' ); ?>
				</span>
				<span class="mars-infinite-end" id="mars-infinite-end" <?php echo ( (int) $catalog_query->max_num_pages <= 1 && $catalog_query->found_posts > 0 ) ? '' : 'hidden'; ?>>
					<?php esc_html_e( 'ТОВАРЫ ЗАКОНЧИЛИСЬ', 'mars2' ); ?>
				</span>
			</div>

			<div id="mars-scroll-sentinel" class="mars-scroll-sentinel" aria-hidden="true"></div>
		</div>
	</div>
</section>

<?php
get_footer( 'shop' );