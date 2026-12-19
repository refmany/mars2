<?php
/**
 * Файл: template-parts/product-card.php
 * Назначение: Единая карточка товара для главной страницы, каталога, новинок, архивов брендов
 * и избранного. Содержит рамку 1px, серый фон под фото (#c9c9c9), мини-слайдер галереи
 * со свайпом и точками-индикаторами (как в Яндекс Маркете), кнопку избранного, название,
 * цену в формате «4 800 ₽ // S M L XL» и кнопку «В корзину» в рамке.
 * Подключается: В front-page.php, woocommerce/content-product.php, page-new.php, taxonomy-brand.php.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

/** @var WC_Product|null $product */
global $product;

if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
	$product = wc_get_product( get_the_ID() );
}

if ( ! $product ) {
	return;
}

$product_id   = $product->get_id();
$permalink    = get_permalink( $product_id );
$title        = get_the_title( $product_id );
$price_html   = $product->get_price_html();
$is_wishlist  = mars2_is_in_wishlist( $product_id );
$in_stock     = $product->is_in_stock();

// Собираем массив изображений для мини-слайдера (основное + галерея товара).
$image_ids = array();
$thumb_id  = $product->get_image_id();
if ( $thumb_id ) {
	$image_ids[] = (int) $thumb_id;
}
$gallery_ids = $product->get_gallery_image_ids();
if ( ! empty( $gallery_ids ) ) {
	foreach ( $gallery_ids as $gid ) {
		$image_ids[] = (int) $gid;
	}
}
$image_ids = array_values( array_unique( array_filter( $image_ids ) ) );

// Получаем доступные размеры товара (атрибут pa_size) для строки «4 800 ₽ // S M L XL».
$sizes_list = array();
$size_terms = wc_get_product_terms( $product_id, 'pa_size', array( 'fields' => 'names' ) );
if ( ! empty( $size_terms ) && ! is_wp_error( $size_terms ) ) {
	$sizes_list = $size_terms;
}
$sizes_string = ! empty( $sizes_list ) ? implode( ' ', $sizes_list ) : 'ONE SIZE';
?>

<article <?php wc_product_class( 'mars-card' . ( ! $in_stock ? ' is-sold-out' : '' ), $product ); ?> data-product-id="<?php echo esc_attr( $product_id ); ?>">
	<!-- Верхняя зона карточки: серый фон #c9c9c9, мини-слайдер фото и кнопка избранного -->
	<div class="mars-card__media">
		<?php if ( ! $in_stock ) : ?>
			<span class="mars-card__sold-badge"><?php esc_html_e( 'SOLD OUT', 'mars2' ); ?></span>
		<?php endif; ?>

		<button
			type="button"
			class="mars-card__wish-btn<?php echo $is_wishlist ? ' is-active' : ''; ?>"
			data-product-id="<?php echo esc_attr( $product_id ); ?>"
			aria-label="<?php echo $is_wishlist ? esc_attr__( 'Удалить из избранного', 'mars2' ) : esc_attr__( 'Добавить в избранное', 'mars2' ); ?>"
			aria-pressed="<?php echo $is_wishlist ? 'true' : 'false'; ?>"
		>
			<?php echo $is_wishlist ? mars_icon( 'heart-filled' ) : mars_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<a href="<?php echo esc_url( $permalink ); ?>" class="mars-card__slider" data-card-slider>
			<div class="mars-card__slides">
				<?php if ( ! empty( $image_ids ) ) : ?>
					<?php foreach ( $image_ids as $idx => $img_id ) : ?>
						<?php
						$img_url = wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' );
						$img_alt = get_post_meta( $img_id, '_wp_attachment_image_alt', true );
						if ( empty( $img_alt ) ) {
							$img_alt = $title;
						}
						?>
						<div class="mars-card__slide<?php echo 0 === $idx ? ' is-active' : ''; ?>" data-slide-index="<?php echo esc_attr( $idx ); ?>">
							<img
								src="<?php echo esc_url( $img_url ); ?>"
								alt="<?php echo esc_attr( $img_alt ); ?>"
								loading="lazy"
								class="mars-card__img"
							>
						</div>
					<?php endforeach; ?>
				<?php else : ?>
					<!-- Заглушка для тестовых товаров без фото -->
					<div class="mars-card__slide is-active" data-slide-index="0">
						<div class="mars-card__no-photo">
							<span class="mars-card__no-photo-logo" aria-hidden="true">
								<?php echo mars_icon( 'logo-mars2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<span class="mars-card__no-photo-text"><?php esc_html_e( 'NO IMAGE // ARCHIVE', 'mars2' ); ?></span>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</a>

		<!-- Точки-индикаторы галереи под фото (как на макете и в Яндекс Маркете) -->
		<div class="mars-card__dots" role="tablist" aria-label="<?php esc_attr_e( 'Фотографии товара', 'mars2' ); ?>">
			<?php
			$dots_count = max( 1, count( $image_ids ) );
			for ( $d = 0; $d < $dots_count; $d++ ) :
				?>
				<button
					type="button"
					class="mars-card__dot<?php echo 0 === $d ? ' is-active' : ''; ?>"
					data-dot-index="<?php echo esc_attr( $d ); ?>"
					aria-label="<?php printf( esc_attr__( 'Фото %d', 'mars2' ), $d + 1 ); ?>"
					aria-selected="<?php echo 0 === $d ? 'true' : 'false'; ?>"
				></button>
			<?php endfor; ?>
		</div>
	</div>

	<!-- Нижняя зона карточки: название, цена // размеры, кнопка «В корзину» -->
	<div class="mars-card__body">
		<h3 class="mars-card__title">
			<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>

		<div class="mars-card__bottom">
			<div class="mars-card__price-row">
				<span class="mars-card__price">
					<?php echo ! empty( $price_html ) ? wp_kses_post( $price_html ) : esc_html__( '0 ₽', 'mars2' ); ?>
				</span>
				<span class="mars-card__sizes">
					// <?php echo esc_html( $sizes_string ); ?>
				</span>
			</div>

			<?php if ( ! $in_stock ) : ?>
				<span class="mars-card__cart-btn is-disabled"><?php esc_html_e( 'Sold Out', 'mars2' ); ?></span>
			<?php elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() ) : ?>
				<button
					type="button"
					class="mars-card__cart-btn js-mars-quick-add"
					data-product-id="<?php echo esc_attr( $product_id ); ?>"
				>
					<?php esc_html_e( 'В корзину', 'mars2' ); ?>
				</button>
			<?php else : ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="mars-card__cart-btn">
					<?php esc_html_e( 'В корзину', 'mars2' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</article>