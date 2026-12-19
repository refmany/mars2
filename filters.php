<?php
/**
 * Файл: template-parts/filters.php
 * Назначение: Панель фильтрации товаров каталога (боковая панель на ПК и выезжающая
 * панель «ФИЛЬТР» на мобильных). Поддерживает 4 группы параметров:
 * 1) Размер (чекбоксы, таксономия pa_size)
 * 2) Цена (два числовых поля + двойной ползунок диапазона)
 * 3) Цвет (цветные квадраты без скруглений, таксономия pa_color)
 * 4) Вид одежды (категории товаров product_cat)
 * Содержит счётчик активных фильтров и кнопки «Применить» и «Сбросить».
 * Подключается: В woocommerce/archive-product.php через get_template_part( 'template-parts/filters' ).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Текущие выбранные параметры из GET-запроса для предзаполнения при прямом заходе по URL.
$active_sizes = isset( $_GET['size'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['size'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_color = isset( $_GET['color'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['color'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_cats  = isset( $_GET['category'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['category'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$min_price    = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? absint( $_GET['min_price'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$max_price    = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? absint( $_GET['max_price'] ) : 150000; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Получаем термины атрибутов и категорий.
$size_terms = taxonomy_exists( 'pa_size' ) ? get_terms( array( 'taxonomy' => 'pa_size', 'hide_empty' => false ) ) : array();
$color_terms = taxonomy_exists( 'pa_color' ) ? get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => false ) ) : array();
$cat_terms   = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( get_option( 'default_product_cat' ) ) ) ) : array();

// Карта HEX-цветов для стандартных слагов атрибута pa_color.
$color_swatches = array(
	'black'   => '#000000',
	'chernyj' => '#000000',
	'white'   => '#ffffff',
	'belyj'   => '#ffffff',
	'gray'    => '#8a8a8a',
	'grey'    => '#8a8a8a',
	'seryj'   => '#8a8a8a',
	'blue'    => '#0b2be0',
	'sinij'   => '#0b2be0',
	'red'     => '#d91e18',
	'krasnyj' => '#d91e18',
	'green'   => '#1e6b38',
	'zelenyj' => '#1e6b38',
	'beige'   => '#d6c7b2',
	'bezhevyj'=> '#d6c7b2',
	'khaki'   => '#5e6146',
);
?>

<div class="mars-filters-backdrop" id="mars-filters-backdrop" hidden></div>

<aside
	class="mars-filters"
	id="mars-filters-panel"
	aria-label="<?php esc_attr_e( 'Фильтры каталога', 'mars2' ); ?>"
>
	<div class="mars-filters__header">
		<div class="mars-filters__title-wrap">
			<span class="mars-filters__title"><?php esc_html_e( 'ФИЛЬТР', 'mars2' ); ?></span>
			<span class="mars-filters__counter" id="mars-filters-count">0</span>
		</div>
		<button
			type="button"
			class="mars-filters__close"
			id="mars-filters-close"
			aria-label="<?php esc_attr_e( 'Закрыть фильтры', 'mars2' ); ?>"
		>
			<?php echo mars_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	</div>

	<form class="mars-filters__form" id="mars-filters-form">
		<!-- 1. РАЗМЕР (pa_size) -->
		<fieldset class="mars-filter-group">
			<legend class="mars-filter-group__title"><?php esc_html_e( 'РАЗМЕР / SIZE', 'mars2' ); ?></legend>
			<div class="mars-filter-group__options mars-filter-group__options--sizes">
				<?php if ( ! empty( $size_terms ) && ! is_wp_error( $size_terms ) ) : ?>
					<?php foreach ( $size_terms as $term ) : ?>
						<label class="mars-filter-size">
							<input
								type="checkbox"
								name="size[]"
								value="<?php echo esc_attr( $term->slug ); ?>"
								<?php checked( in_array( $term->slug, $active_sizes, true ) ); ?>
							/>
							<span><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php else : ?>
					<?php
					// Резервный список размеров, если атрибут pa_size ещё не заполнен в WooCommerce.
					foreach ( array( 'XS', 'S', 'M', 'L', 'XL', 'XXL' ) as $fallback_size ) :
						$slug = sanitize_title( $fallback_size );
						?>
						<label class="mars-filter-size">
							<input
								type="checkbox"
								name="size[]"
								value="<?php echo esc_attr( $slug ); ?>"
								<?php checked( in_array( $slug, $active_sizes, true ) ); ?>
							/>
							<span><?php echo esc_html( $fallback_size ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</fieldset>

		<!-- 2. ЦЕНА (диапазон: два числовых поля + двойной ползунок) -->
		<fieldset class="mars-filter-group">
			<legend class="mars-filter-group__title"><?php esc_html_e( 'ЦЕНА, ₽ / PRICE', 'mars2' ); ?></legend>
			<div class="mars-price-filter">
				<div class="mars-price-filter__inputs">
					<label class="mars-price-filter__field">
						<span><?php esc_html_e( 'ОТ', 'mars2' ); ?></span>
						<input
							type="number"
							id="mars-price-min-input"
							name="min_price"
							min="0"
							max="150000"
							step="100"
							value="<?php echo esc_attr( $min_price ); ?>"
						/>
					</label>
					<label class="mars-price-filter__field">
						<span><?php esc_html_e( 'ДО', 'mars2' ); ?></span>
						<input
							type="number"
							id="mars-price-max-input"
							name="max_price"
							min="0"
							max="150000"
							step="100"
							value="<?php echo esc_attr( $max_price ); ?>"
						/>
					</label>
				</div>

				<div class="mars-price-slider">
					<div class="mars-price-slider__track">
						<div class="mars-price-slider__range" id="mars-price-slider-range"></div>
					</div>
					<input
						type="range"
						id="mars-price-min-range"
						min="0"
						max="150000"
						step="500"
						value="<?php echo esc_attr( $min_price ); ?>"
						aria-label="<?php esc_attr_e( 'Минимальная цена', 'mars2' ); ?>"
					/>
					<input
						type="range"
						id="mars-price-max-range"
						min="0"
						max="150000"
						step="500"
						value="<?php echo esc_attr( $max_price ); ?>"
						aria-label="<?php esc_attr_e( 'Максимальная цена', 'mars2' ); ?>"
					/>
				</div>
			</div>
		</fieldset>

		<!-- 3. ЦВЕТ (цветные квадраты, pa_color) -->
		<fieldset class="mars-filter-group">
			<legend class="mars-filter-group__title"><?php esc_html_e( 'ЦВЕТ / COLOR', 'mars2' ); ?></legend>
			<div class="mars-filter-group__options mars-filter-group__options--colors">
				<?php if ( ! empty( $color_terms ) && ! is_wp_error( $color_terms ) ) : ?>
					<?php foreach ( $color_terms as $term ) : ?>
						<?php
						$meta_hex = get_term_meta( $term->term_id, 'color_hex', true );
						$hex      = ! empty( $meta_hex )
							? $meta_hex
							: ( isset( $color_swatches[ $term->slug ] ) ? $color_swatches[ $term->slug ] : '#111111' );
						?>
						<label class="mars-filter-color" title="<?php echo esc_attr( $term->name ); ?>">
							<input
								type="checkbox"
								name="color[]"
								value="<?php echo esc_attr( $term->slug ); ?>"
								<?php checked( in_array( $term->slug, $active_color, true ) ); ?>
							/>
							<span class="mars-filter-color__swatch" style="background-color: <?php echo esc_attr( $hex ); ?>;"></span>
							<span class="mars-filter-color__name"><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php else : ?>
					<?php
					$fallback_colors = array(
						'black' => array( 'name' => __( 'Чёрный', 'mars2' ), 'hex' => '#000000' ),
						'white' => array( 'name' => __( 'Белый', 'mars2' ), 'hex' => '#ffffff' ),
						'gray'  => array( 'name' => __( 'Серый', 'mars2' ), 'hex' => '#8a8a8a' ),
						'blue'  => array( 'name' => __( 'Синий', 'mars2' ), 'hex' => '#0b2be0' ),
						'khaki' => array( 'name' => __( 'Хаки', 'mars2' ), 'hex' => '#5e6146' ),
					);
					foreach ( $fallback_colors as $c_slug => $c_data ) :
						?>
						<label class="mars-filter-color" title="<?php echo esc_attr( $c_data['name'] ); ?>">
							<input
								type="checkbox"
								name="color[]"
								value="<?php echo esc_attr( $c_slug ); ?>"
								<?php checked( in_array( $c_slug, $active_color, true ) ); ?>
							/>
							<span class="mars-filter-color__swatch" style="background-color: <?php echo esc_attr( $c_data['hex'] ); ?>;"></span>
							<span class="mars-filter-color__name"><?php echo esc_html( $c_data['name'] ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</fieldset>

		<!-- 4. ВИД ОДЕЖДЫ (категории товаров product_cat) -->
		<fieldset class="mars-filter-group">
			<legend class="mars-filter-group__title"><?php esc_html_e( 'ВИД ОДЕЖДЫ / CATEGORY', 'mars2' ); ?></legend>
			<div class="mars-filter-group__options mars-filter-group__options--list">
				<?php if ( ! empty( $cat_terms ) && ! is_wp_error( $cat_terms ) ) : ?>
					<?php foreach ( $cat_terms as $term ) : ?>
						<label class="mars-checkbox">
							<input
								type="checkbox"
								name="category[]"
								value="<?php echo esc_attr( $term->slug ); ?>"
								<?php checked( in_array( $term->slug, $active_cats, true ) ); ?>
							/>
							<span><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php else : ?>
					<?php
					$fallback_cats = array(
						'outerwear'   => __( 'Куртки и верхняя одежда', 'mars2' ),
						't-shirts'    => __( 'Футболки и лонгсливы', 'mars2' ),
						'hoodies'     => __( 'Худи и свитшоты', 'mars2' ),
						'pants'       => __( 'Брюки и джинсы', 'mars2' ),
						'accessories' => __( 'Аксессуары и носки', 'mars2' ),
						'jewelry'     => __( 'Бижутерия', 'mars2' ),
					);
					foreach ( $fallback_cats as $cat_slug => $cat_label ) :
						?>
						<label class="mars-checkbox">
							<input
								type="checkbox"
								name="category[]"
								value="<?php echo esc_attr( $cat_slug ); ?>"
								<?php checked( in_array( $cat_slug, $active_cats, true ) ); ?>
							/>
							<span><?php echo esc_html( $cat_label ); ?></span>
						</label>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</fieldset>

		<!-- Кнопки управления фильтром -->
		<div class="mars-filters__actions">
			<button type="submit" class="mars-btn mars-btn--primary mars-filters__apply">
				<?php esc_html_e( 'Применить', 'mars2' ); ?>
			</button>
			<button type="button" class="mars-btn mars-btn--outline mars-filters__reset" id="mars-filters-reset">
				<?php esc_html_e( 'Сбросить', 'mars2' ); ?>
			</button>
		</div>
	</form>
</aside>