<?php
/**
 * Template Name: Магазин / Офлайн-точка (MARS²)
 * Файл: page-shop.php
 * Назначение: Страница офлайн-магазина MARS²: адрес точки, часы работы, телефон,
 * фото пространства и встроенная карта Яндекса с местом под ссылку «ССЫЛКА».
 * Подключается: Выбирается как шаблон страницы «Магазин» (вкладка «Магазин») в админке WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store_address  = get_theme_mod( 'mars2_store_address', __( 'г. Ростов-на-Дону, пр. Будённовский, д. 35', 'mars2' ) );
$store_hours    = get_theme_mod( 'mars2_store_hours', __( 'Ежедневно с 12:00 до 21:00', 'mars2' ) );
$phone          = get_theme_mod( 'mars2_contact_phone', '+7 988 517-08-04' );
?>

<section class="mars-page mars-store-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'OFFLINE FLAGSHIP', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'PICKUP & SHOWROOM', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'МАГАЗИН / OFFLINE STORE', 'mars2' ); ?></h1>
	</header>

	<div class="mars-store-grid">
		<div class="mars-store-info">
			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'АДРЕС ТОЧКИ / ADDRESS', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text"><?php echo esc_html( $store_address ); ?></p>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'ЧАСЫ РАБОТЫ / HOURS', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text"><?php echo esc_html( $store_hours ); ?></p>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'ТЕЛЕФОН ШОУРУМА', 'mars2' ); ?></span>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $phone ) ); ?>" class="mars-contacts-block__value">
					<?php echo mars_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $phone ); ?></span>
				</a>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'САМОВЫВОЗ ЗАКАЗОВ', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text">
					<?php esc_html_e( 'Бесплатный самовывоз (0 ₽) доступен для всех онлайн-заказов. Примерка перед выкупом в шоуруме MARS².', 'mars2' ); ?>
				</p>
			</div>
		</div>

		<div class="mars-store-photo">
			<img src="PLACEHOLDER_STORE_INTERIOR.jpg" alt="<?php esc_attr_e( 'Интерьер офлайн-магазина MARS²', 'mars2' ); ?>" loading="lazy">
		</div>
	</div>

	<div class="mars-map-section">
		<div class="mars-section-head">
			<h2 class="mars-section-title"><?php esc_html_e( 'СХЕМА ПРОЕЗДА / LOCATION', 'mars2' ); ?></h2>
			<span><?php echo esc_html( $store_address ); ?></span>
		</div>

		<div class="mars-map-frame">
			<div class="mars-map-placeholder">
				<p class="mars-map-placeholder__title"><?php esc_html_e( 'МЕСТО ПОД ИНТЕГРАЦИЮ КАРТЫ // MARS²', 'mars2' ); ?></p>
				<p class="mars-map-placeholder__address"><?php echo esc_html( $store_address ); ?></p>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();