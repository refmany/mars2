<?php
/**
 * Файл: header.php
 * Назначение: Глобальная шапка сайта MARS². Содержит верхнюю информационную строку,
 * кнопку гамбургера слева, логотип MARS², иконочный блок справа (поиск, избранное, корзина
 * со счётчиком, личный кабинет — самый правый), а также выдвижную строку живого поиска
 * по вещам (6 позиций, 2 столбика по 3 вещи с листанием) и записям влога.
 * Подключается: Во всех шаблонах темы через вызов get_header().
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_logged_in   = is_user_logged_in();
$cart_count     = ($is_logged_in && function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
$wishlist_count =$is_logged_in ? count( mars2_get_wishlist_ids() ) : 0;
$account_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$auth_url       = function_exists( 'mars2_get_auth_redirect_url' ) ? mars2_get_auth_redirect_url() : $account_url;
$wishlist_url   =$is_logged_in
	? ( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'wishlist' ) : $account_url )
	: $auth_url;
$cart_url       =$is_logged_in
	? ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ) )
	: $auth_url;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="screen-reader-text" href="#main-content">
	<?php esc_html_e( 'Перейти к основному содержимому', 'mars2' ); ?>
</a>

<header class="mars-header" role="banner">
	<!-- Верхняя техническая строка -->
	<div class="mars-header__topbar">
		<div class="mars-header__topbar-track">
			<span><?php esc_html_e( 'MARS² RE-SELL & ORIGINAL BRAND // CURATED ARCHIVE & DROPS', 'mars2' ); ?></span>
		</div>
	</div>

	<!-- Основная панель шапки: слева гамбургер + логотип, справа 4 иконки (без видимых вкладок) -->
	<div class="mars-header__bar">
		<div class="mars-header__left">
			<button
				type="button"
				class="mars-header__burger"
				id="mars-burger-btn"
				aria-label="<?php esc_attr_e( 'Открыть меню навигации', 'mars2' ); ?>"
				aria-expanded="false"
				aria-controls="mars-menu-drawer"
			>
				<?php echo mars_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mars-header__logo" aria-label="<?php esc_attr_e( 'MARS² — На главную', 'mars2' ); ?>">
				<?php if ( file_exists( MARS2_LOGO_SOLID_PATH ) ) : ?>
					<img src="<?php echo esc_url( MARS2_LOGO_SOLID_URI ); ?>" alt="<?php esc_attr_e( 'MARS² RE-SELL & ORIGINAL BRAND', 'mars2' ); ?>" class="mars-header__logo-img">
				<?php else : ?>
					<?php echo mars_icon( 'logo-mars2', array( 'class' => 'mars-header__logo-svg' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</a>
		</div>

		<!-- Правый блок иконок строго слева направо: поиск, избранное, корзина, личный кабинет (самый правый) -->
		<div class="mars-header__actions">
			<button
				type="button"
				class="mars-header__action-btn"
				id="mars-search-toggle"
				aria-label="<?php esc_attr_e( 'Поиск по товарам и влогу', 'mars2' ); ?>"
				aria-expanded="false"
				aria-controls="mars-header-search"
			>
				<?php echo mars_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<a
				href="<?php echo esc_url( $wishlist_url ); ?>"
				class="mars-header__action-btn mars-header__wishlist-link"
				aria-label="<?php esc_attr_e( 'Избранное', 'mars2' ); ?>"
			>
				<?php echo mars_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="mars-header__badge mars-header__wishlist-count" data-count="<?php echo esc_attr( $wishlist_count ); ?>">
					<?php echo esc_html( $wishlist_count ); ?>
				</span>
			</a>

			<a
				href="<?php echo esc_url( $cart_url ); ?>"
				class="mars-header__action-btn mars-header__cart-link"
				aria-label="<?php esc_attr_e( 'Корзина', 'mars2' ); ?>"
			>
				<?php echo mars_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="mars-header__cart-count"><?php echo esc_html( $cart_count ); ?></span>
			</a>

			<a
				href="<?php echo esc_url( $account_url ); ?>"
				class="mars-header__action-btn mars-header__account-link"
				aria-label="<?php echo $is_logged_in ? esc_attr__( 'Личный кабинет', 'mars2' ) : esc_attr__( 'Вход в личный кабинет', 'mars2' ); ?>"
			>
				<?php echo mars_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>

	<!-- Выпадающая панель живого поиска (вещи 2×3 с листанием + разделитель + влог) -->
	<div class="mars-header__search-bar" id="mars-header-search" hidden>
		<form role="search" method="get" class="mars-search-form" id="mars-live-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="mars-woocommerce-search-field">
				<?php esc_html_e( 'Поиск по товарам, артикулу, цене и влогу', 'mars2' ); ?>
			</label>
			<input
				type="search"
				id="mars-woocommerce-search-field"
				class="mars-search-form__input"
				placeholder="<?php esc_attr_e( 'ПОИСК: НАЗВАНИЕ, БРЕНД, АРТИКУЛ, ЦЕНА ИЛИ ВЛОГ...', 'mars2' ); ?>"
				value="<?php echo esc_attr( get_search_query() ); ?>"
				name="s"
				autocomplete="off"
			/>
			<input type="hidden" name="post_type" value="product" />
			<button type="submit" class="mars-search-form__submit">
				<?php esc_html_e( 'НАЙТИ ↗', 'mars2' ); ?>
			</button>
			<button type="button" class="mars-search-form__close" id="mars-search-close" aria-label="<?php esc_attr_e( 'Закрыть поиск', 'mars2' ); ?>">
				<?php echo mars_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</form>

		<!-- Выпадающая выдача внутри окна поиска -->
		<div class="mars-search-results" id="mars-search-results" hidden>
			<!-- Секция вещей: 6 позиций (2 столбика по 3 вещи) + пагинация внутри поиска -->
			<div class="mars-search-results__section">
				<div class="mars-search-results__head">
					<span class="mars-search-results__heading" id="mars-search-products-title">
						<?php esc_html_e( 'ВЕЩИ / ITEMS', 'mars2' ); ?>
					</span>
					<div class="mars-search-results__pager" id="mars-search-pager" hidden>
						<button type="button" class="mars-search-results__page-btn" id="mars-search-prev" aria-label="<?php esc_attr_e( 'Предыдущие 6 позиций', 'mars2' ); ?>">←</button>
						<span class="mars-search-results__page-info" id="mars-search-page-info">1 / 1</span>
						<button type="button" class="mars-search-results__page-btn" id="mars-search-next" aria-label="<?php esc_attr_e( 'Следующие 6 позиций', 'mars2' ); ?>">→</button>
					</div>
				</div>
				<div class="mars-search-results__products" id="mars-search-products-grid"></div>
			</div>

			<!-- Разделительная черта между товарами и влогом -->
			<hr class="mars-search-results__divider" />

			<!-- Секция влога -->
			<div class="mars-search-results__section">
				<div class="mars-search-results__head">
					<h3 class="mars-search-results__vlog-title"><?php esc_html_e( 'Влог', 'mars2' ); ?></h3>
				</div>
				<div class="mars-search-results__vlogs" id="mars-search-vlogs-list"></div>
			</div>
		</div>
	</div>
</header>

<?php
// Подключаем выдвижную боковую панель навигации (drawer).
get_template_part( 'template-parts/menu-drawer' );
?>

<main id="main-content" class="mars-main" role="main">