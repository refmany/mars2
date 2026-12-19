<?php
/**
 * Файл: woocommerce/single-product.php
 * Назначение: Внутренняя страница товара (карточка товара) WooCommerce.
 * Включает:
 * - Галерею товара (миниатюры + главное фото, полноэкранный зум по клику, свайп на мобильных)
 * - Название, ссылку на бренд из таксономии `brand`, артикул, цену, выбор размера
 *   (стандартные вариации WooCommerce или выбор размера для штучных Re-Sell позиций),
 *   кнопки «В корзину» и «В избранное»
 * - Структурированный аккордеон с плавной анимацией и управлением с клавиатуры:
 *   «Состав и характеристики», «Уходовые рекомендации», «Как подобрать размер», «Доставка и возврат»
 * - Секцию «Похожие позиции» внизу страницы.
 * Подключается: Автоматически WooCommerce при открытии страницы товара.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header( 'shop' );
?>

<div class="mars-single-product-wrap">
	<?php
	while ( have_posts() ) :
		the_post();

		/** @var WC_Product|null $product */
		global $product;

		if ( ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( get_the_ID() );
		}

		if ( ! $product ) {
			continue;
		}

		$product_id    = $product->get_id();
		$is_wishlist   = mars2_is_in_wishlist( $product_id );
		$brand_terms   = get_the_terms( $product_id, 'brand' );
		$primary_brand = ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) ? $brand_terms[0] : null;

		// Собираем все фото товара.
		$gallery_images = array();
		$main_image_id  = $product->get_image_id();
		if ( $main_image_id ) {
			$gallery_images[] = (int) $main_image_id;
		}
		$attachment_ids = $product->get_gallery_image_ids();
		if ( ! empty( $attachment_ids ) ) {
			foreach ( $attachment_ids as $att_id ) {
				$gallery_images[] = (int) $att_id;
			}
		}
		$gallery_images = array_values( array_unique( array_filter( $gallery_images ) ) );

		// Мета-поля и тексты-заглушки для разделов карточки товара.
		$composition_text = get_post_meta( $product_id, '_mars2_composition', true );
		if ( empty( trim( (string) $composition_text ) ) ) {
			$composition_text = __( '100% плотный хлопок (480 г/м²). Свободный крой, спущенная линия плеча, износостойкая шелкография. Позиция прошла аутентификацию и проверку качества MARS².', 'mars2' );
		}

		$care_text = get_post_meta( $product_id, '_mars2_care_instructions', true );
		if ( empty( trim( (string) $care_text ) ) ) {
			$care_text = __( 'Деликатная машинная или ручная стирка при температуре не выше 30°C, предварительно вывернув изделие наизнанку. Не использовать отбеливатели и хлорсодержащие средства. Сушить в расправленном виде вдали от прямых источников тепла. Гладить с изнаночной стороны при низкой температуре, избегая зоны принтов и фурнитуры.', 'mars2' );
		}

		$size_guide_text = get_post_meta( $product_id, '_mars2_size_guide', true );
		if ( empty( trim( (string) $size_guide_text ) ) ) {
			$size_guide_text = __( 'Изделие выполнено в свободном силуэте (relaxed / boxy fit). Для классической посадки рекомендуем выбирать ваш привычный размер; для более выраженного оверсайза — на один размер больше. Параметры модели на фото: рост 185 см, грудь 96 см, размер L.', 'mars2' );
		}

		$delivery_text = __( 'Доставка курьерской службой СДЭК до ПВЗ или двери по всей России, а также бесплатный самовывоз (0 ₽) с примеркой из офлайн-магазина MARS². Возврат и обмен в течение 7 календарных дней при сохранении товарного вида, бирок и пломб.', 'mars2' );

		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		?>

		<?php do_action( 'woocommerce_before_single_product' ); ?>

		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'mars-product', $product ); ?>>
			<!-- Хлебные крошки -->
			<nav class="mars-breadcrumbs" aria-label="<?php esc_attr_e( 'Навигационная цепочка', 'mars2' ); ?>">
				<?php woocommerce_breadcrumb(); ?>
			</nav>

			<div class="mars-product__grid">
				<!-- ЛЕВАЯ ЧАСТЬ: ГАЛЕРЕЯ (МИНИАТЮРЫ + БОЛЬШОЕ ФОТО + СВАЙП + ЗУМ) -->
				<div class="mars-product-gallery" id="mars-product-gallery">
					<?php if ( count( $gallery_images ) > 1 ) : ?>
						<div class="mars-product-gallery__thumbs" role="tablist" aria-label="<?php esc_attr_e( 'Миниатюры товара', 'mars2' ); ?>">
							<?php foreach ( $gallery_images as $idx => $img_id ) : ?>
								<?php $thumb_url = wp_get_attachment_image_url( $img_id, 'woocommerce_gallery_thumbnail' ); ?>
								<button
									type="button"
									class="mars-product-gallery__thumb<?php echo 0 === $idx ? ' is-active' : ''; ?>"
									data-gallery-index="<?php echo esc_attr( $idx ); ?>"
									aria-label="<?php printf( esc_attr__( 'Показать изображение %d', 'mars2' ), $idx + 1 ); ?>"
									aria-selected="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
								>
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy">
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="mars-product-gallery__stage" id="mars-product-stage">
						<?php if ( ! empty( $gallery_images ) ) : ?>
							<?php foreach ( $gallery_images as $idx => $img_id ) : ?>
								<?php
								$large_url = wp_get_attachment_image_url( $img_id, 'woocommerce_single' );
								$full_url  = wp_get_attachment_image_url( $img_id, 'full' );
								$alt_text  = get_post_meta( $img_id, '_wp_attachment_image_alt', true );
								if ( empty( $alt_text ) ) {
									$alt_text = get_the_title();
								}
								?>
								<div
									class="mars-product-gallery__slide<?php echo 0 === $idx ? ' is-active' : ''; ?>"
									data-gallery-slide="<?php echo esc_attr( $idx ); ?>"
								>
									<img
										src="<?php echo esc_url( $large_url ); ?>"
										data-zoom-src="<?php echo esc_url( $full_url ); ?>"
										alt="<?php echo esc_attr( $alt_text ); ?>"
										class="mars-product-gallery__img js-mars-zoom-trigger"
									>
								</div>
							<?php endforeach; ?>
							<span class="mars-product-gallery__zoom-hint" aria-hidden="true">
								<?php esc_html_e( '[ + ZOOM ]', 'mars2' ); ?>
							</span>
						<?php else : ?>
							<div class="mars-product-gallery__slide is-active">
								<div class="mars-card__no-photo mars-card__no-photo--single">
									<span class="mars-card__no-photo-logo" aria-hidden="true">
										<?php echo mars_icon( 'logo-mars2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</span>
									<span class="mars-card__no-photo-text"><?php esc_html_e( 'MARS² ARCHIVE ITEM // NO PHOTO', 'mars2' ); ?></span>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( count( $gallery_images ) > 1 ) : ?>
							<div class="mars-product-gallery__dots">
								<?php foreach ( $gallery_images as $idx => $img_id ) : ?>
									<button
										type="button"
										class="mars-card__dot<?php echo 0 === $idx ? ' is-active' : ''; ?>"
										data-gallery-dot="<?php echo esc_attr( $idx ); ?>"
										aria-label="<?php printf( esc_attr__( 'Слайд %d', 'mars2' ), $idx + 1 ); ?>"
									></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- ПРАВАЯ ЧАСТЬ: ОПИСАНИЕ, РАЗМЕР, ПОКУПКА И АККОРДЕОНЫ -->
				<div class="mars-product__summary">
					<div class="mars-product__meta-top">
						<?php if ( $primary_brand ) : ?>
							<a href="<?php echo esc_url( get_term_link( $primary_brand ) ); ?>" class="mars-product__brand">
								<?php echo esc_html( $primary_brand->name ); ?> ↗
							</a>
						<?php else : ?>
							<span class="mars-product__brand"><?php esc_html_e( 'MARS² ORIGINAL', 'mars2' ); ?></span>
						<?php endif; ?>

						<?php if ( $product->get_sku() ) : ?>
							<span class="mars-product__sku">
								<?php echo esc_html__( 'АРТ:', 'mars2' ) . ' ' . esc_html( $product->get_sku() ); ?>
							</span>
						<?php endif; ?>
					</div>

					<h1 class="mars-product__title"><?php the_title(); ?></h1>

					<div class="mars-product__price">
						<?php echo wp_kses_post( $product->get_price_html() ); ?>
					</div>

					<?php
					$condition_label = get_post_meta( $product_id, '_mars2_condition', true );
					if ( empty( trim( (string) $condition_label ) ) ) {
						$condition_label = __( 'NEW / AUTHENTICATED ARCHIVE', 'mars2' );
					}
					?>
					<div class="mars-product__condition-bar" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 10px;border:1px solid var(--mars-border);background:var(--mars-surface-gray);font-size:0.75rem;text-transform:uppercase;">
						<span><strong><?php esc_html_e( 'СОСТОЯНИЕ:', 'mars2' ); ?></strong> <?php echo esc_html( $condition_label ); ?></span>
						<a href="#mars-acc-size-btn" onclick="document.getElementById('mars-acc-size-btn').click();" style="text-decoration:underline;font-weight:700;">
							<?php esc_html_e( 'ЗАМЕРЫ И РАЗМЕРЫ ↓', 'mars2' ); ?>
						</a>
					</div>

					<?php if ( $product->get_short_description() ) : ?>
						<div class="mars-product__short-desc">
							<?php echo wp_kses_post( apply_filters( 'woocommerce_short_description', $product->get_short_description() ) ); ?>
						</div>
					<?php endif; ?>

					<!-- Выбор размера и добавление в корзину (размер для простых товаров выводится через хук woocommerce_before_add_to_cart_button) -->
					<div class="mars-product__purchase">
						<?php woocommerce_template_single_add_to_cart(); ?>

						<button
							type="button"
							class="mars-btn mars-btn--outline mars-product__wish-btn<?php echo $is_wishlist ? ' is-active' : ''; ?>"
							data-product-id="<?php echo esc_attr( $product_id ); ?>"
							aria-pressed="<?php echo $is_wishlist ? 'true' : 'false'; ?>"
						>
							<?php echo $is_wishlist ? mars_icon( 'heart-filled' ) : mars_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span>
								<?php echo $is_wishlist ? esc_html__( 'В ИЗБРАННОМ', 'mars2' ) : esc_html__( 'В ИЗБРАННОЕ', 'mars2' ); ?>
							</span>
						</button>
					</div>

					<?php if ( get_the_content() ) : ?>
						<div class="mars-product__description">
							<?php the_content(); ?>
						</div>
					<?php endif; ?>

					<!-- Аккордеон с характеристиками, уходом, размерной сеткой и доставкой -->
					<div class="mars-accordion" data-mars-accordion>
						<div class="mars-accordion__item">
							<h2 class="mars-accordion__heading">
								<button
									type="button"
									class="mars-accordion__trigger"
									aria-expanded="true"
									aria-controls="mars-acc-composition"
									id="mars-acc-composition-btn"
								>
									<span><?php esc_html_e( 'Состав и характеристики', 'mars2' ); ?></span>
									<span class="mars-accordion__icon" aria-hidden="true">+</span>
								</button>
							</h2>
							<div
								id="mars-acc-composition"
								class="mars-accordion__panel"
								role="region"
								aria-labelledby="mars-acc-composition-btn"
							>
								<div class="mars-accordion__content">
									<?php echo wp_kses_post( wpautop( $composition_text ) ); ?>
								</div>
							</div>
						</div>

						<div class="mars-accordion__item">
							<h2 class="mars-accordion__heading">
								<button
									type="button"
									class="mars-accordion__trigger"
									aria-expanded="false"
									aria-controls="mars-acc-care"
									id="mars-acc-care-btn"
								>
									<span><?php esc_html_e( 'Уходовые рекомендации', 'mars2' ); ?></span>
									<span class="mars-accordion__icon" aria-hidden="true">+</span>
								</button>
							</h2>
							<div
								id="mars-acc-care"
								class="mars-accordion__panel"
								role="region"
								aria-labelledby="mars-acc-care-btn"
								hidden
							>
								<div class="mars-accordion__content">
									<?php echo wp_kses_post( wpautop( $care_text ) ); ?>
								</div>
							</div>
						</div>

						<div class="mars-accordion__item">
							<h2 class="mars-accordion__heading">
								<button
									type="button"
									class="mars-accordion__trigger"
									aria-expanded="false"
									aria-controls="mars-acc-size"
									id="mars-acc-size-btn"
								>
									<span><?php esc_html_e( 'Как подобрать размер', 'mars2' ); ?></span>
									<span class="mars-accordion__icon" aria-hidden="true">+</span>
								</button>
							</h2>
							<div
								id="mars-acc-size"
								class="mars-accordion__panel"
								role="region"
								aria-labelledby="mars-acc-size-btn"
								hidden
							>
								<div class="mars-accordion__content">
									<?php echo wp_kses_post( wpautop( $size_guide_text ) ); ?>
								</div>
							</div>
						</div>

						<div class="mars-accordion__item">
							<h2 class="mars-accordion__heading">
								<button
									type="button"
									class="mars-accordion__trigger"
									aria-expanded="false"
									aria-controls="mars-acc-delivery"
									id="mars-acc-delivery-btn"
								>
									<span><?php esc_html_e( 'Доставка и возврат', 'mars2' ); ?></span>
									<span class="mars-accordion__icon" aria-hidden="true">+</span>
								</button>
							</h2>
							<div
								id="mars-acc-delivery"
								class="mars-accordion__panel"
								role="region"
								aria-labelledby="mars-acc-delivery-btn"
								hidden
							>
								<div class="mars-accordion__content">
									<?php echo wp_kses_post( wpautop( $delivery_text ) ); ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Блок похожих позиций -->
		<?php
		$related_query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 4,
				'post__not_in'   => array( $product_id ),
				'orderby'        => 'rand',
			)
		);
		if ( $related_query->have_posts() ) :
			?>
			<section class="mars-related-products" aria-label="<?php esc_attr_e( 'Похожие позиции', 'mars2' ); ?>">
				<div class="mars-section-head">
					<h2 class="mars-section-title"><?php esc_html_e( 'ПОХОЖИЕ ПОЗИЦИИ / YOU MAY ALSO LIKE', 'mars2' ); ?></h2>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="mars-section-link">
						<?php esc_html_e( 'В КАТАЛОГ ↗', 'mars2' ); ?>
					</a>
				</div>
				<div class="mars-products-grid mars-products-grid--related">
					<?php
					while ( $related_query->have_posts() ) :
						$related_query->the_post();
						get_template_part( 'template-parts/product-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</section>
		<?php endif; ?>

		<!-- Модальное окно полноэкранного зума изображения -->
		<div class="mars-zoom-modal" id="mars-zoom-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Увеличенное изображение товара', 'mars2' ); ?>" hidden>
			<button type="button" class="mars-zoom-modal__close" id="mars-zoom-close" aria-label="<?php esc_attr_e( 'Закрыть просмотр', 'mars2' ); ?>">
				<?php echo mars_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<img src="" alt="" id="mars-zoom-modal-img" class="mars-zoom-modal__img">
		</div>

		<?php do_action( 'woocommerce_after_single_product' ); ?>
	<?php endwhile; ?>
</div>

<?php
get_footer( 'shop' );