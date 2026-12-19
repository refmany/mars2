<?php
/**
 * Файл: functions.php
 * Назначение: Основной функциональный файл темы MARS². Подключение стилей и скриптов,
 * поддержка WooCommerce, регистрация таксономии брендов и тестовых данных,
 * AJAX-фильтрация и бесконечная подгрузка каталога, избранное, подписка на дропы,
 * валидация регистрации с подтверждением email, интеграция СДЭК и самовывоза при оформлении заказа,
 * кастомный личный кабинет с гамбургер-меню и модуль интеграции с МойСклад.
 * Подключается: Автоматически ядром WordPress при загрузке темы.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Базовые константы темы и пути к логотипам/деталям из брендбука.
 */
define( 'MARS2_VERSION', '1.2.3' );
define( 'MARS2_DIR', get_template_directory() );
define( 'MARS2_URI', get_template_directory_uri() );

/**
 * Полифиллы mb_strtoupper, mb_strtolower и mb_substr на случай, если в локальном PHP (Windows)
 * не включено расширение ext-mbstring в php.ini.
 */
if ( ! function_exists( 'mb_strtoupper' ) ) {
	function mb_strtoupper( $str, $encoding = 'UTF-8' ) {
		$lower = array( 'а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п','р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я' );
		$upper = array( 'А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М','Н','О','П','Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ','Ы','Ь','Э','Ю','Я' );
		return strtoupper( str_replace( $lower, $upper, (string) $str ) );
	}
}

if ( ! function_exists( 'mb_strtolower' ) ) {
	function mb_strtolower( $str, $encoding = 'UTF-8' ) {
		$lower = array( 'а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п','р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я' );
		$upper = array( 'А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М','Н','О','П','Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ','Ы','Ь','Э','Ю','Я' );
		return strtolower( str_replace( $upper, $lower, (string) $str ) );
	}
}

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( $str, $start, $length = null, $encoding = 'UTF-8' ) {
		preg_match_all( '/./us', (string) $str, $matches );
		$chars = $matches[0] ?? array();
		return implode( '', array_slice( $chars, (int) $start, null === $length ? null : (int) $length ) );
	}
}

// Пути к логотипам и графическим элементам MARS² (в /assets/icons/).
define( 'MARS2_LOGO_SOLID_PATH', MARS2_DIR . '/assets/icons/MII-black-branding-stories.png' );
define( 'MARS2_LOGO_SOLID_URI', MARS2_URI . '/assets/icons/MII-black-branding-stories.png' );
define( 'MARS2_LOGO_OUTLINE_PATH', MARS2_DIR . '/assets/icons/logo-mars2-outline.svg' );
define( 'MARS2_LOGO_OUTLINE_URI', MARS2_URI . '/assets/icons/logo-mars2-outline.svg' );
define( 'MARS2_HALFTONE_ARCS_PATH', MARS2_DIR . '/assets/icons/halftone-arcs.svg' );
define( 'MARS2_HALFTONE_ARCS_URI', MARS2_URI . '/assets/icons/halftone-arcs.svg' );
define( 'MARS2_LOGO_OVAL_PATH', MARS2_DIR . '/assets/icons/logo-mars2-oval.svg' );
define( 'MARS2_LOGO_OVAL_URI', MARS2_URI . '/assets/icons/logo-mars2-oval.svg' );

// Константы-заглушки для внешних ссылок и ключей (замените на боевые значения).
if ( ! defined( 'MARS2_CDEK_WIDGET_KEY' ) ) {
	define( 'MARS2_CDEK_WIDGET_KEY', 'ССЫЛКА' ); // ВСТАВИТЬ КЛЮЧ / ID ВИДЖЕТА СДЭК
}
if ( ! defined( 'MARS2_TELEGRAM_URL' ) ) {
	define( 'MARS2_TELEGRAM_URL', 'https://t.me/marsshowroom' );
}
if ( ! defined( 'MARS2_VK_URL' ) ) {
	define( 'MARS2_VK_URL', 'https://vk.ru/mars_showroom' );
}

// Подключение SEO-модуля (метатеги, OpenGraph, noindex, Schema.org).
if ( file_exists( MARS2_DIR . '/inc/seo.php' ) ) {
	require_once MARS2_DIR . '/inc/seo.php';
}

// Подключение модуля корзины, доставки СДЭК/Самовывоз и оплаты по СБП.
if ( file_exists( MARS2_DIR . '/inc/cart-checkout-sbp.php' ) ) {
	require_once MARS2_DIR . '/inc/cart-checkout-sbp.php';
}

// Подключение модуля кабинета: фиксированный API МойСклад, регистрация, лояльность и промокоды.
if ( file_exists( MARS2_DIR . '/inc/cabinet-loyalty-promos.php' ) ) {
	require_once MARS2_DIR . '/inc/cabinet-loyalty-promos.php';
}

/**
 * Хелпер для вывода тематических SVG-иконок и логотипов из /assets/icons/.
 * Все иконки выполнены в стиле сайта: линия 1.5px, прямые углы, currentColor, без заливок.
 *
 * @param string $name Имя файла иконки без расширения .svg.
 * @param array  $args Дополнительные атрибуты: class, label, width, height.
 * @return string HTML/SVG код иконки.
 */
function mars_icon( $name, $args = array() ) {
	$safe_name = sanitize_file_name( $name );
	$defaults  = array(
		'class'  => 'mars-icon mars-icon--' . $safe_name,
		'label'  => '',
		'width'  => '',
		'height' => '',
	);
	$args      = wp_parse_args( $args, $defaults );
	$file_path = MARS2_DIR . '/assets/icons/' . $safe_name . '.svg';
	$svg       = '';

	if ( file_exists( $file_path ) ) {
		$svg = file_get_contents( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	} else {
		// Встроенный резервный набор SVG на случай, если файл ещё не загружен на сервер.
		$fallbacks = array(
			'menu'               => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
			'close'              => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><line x1="4" y1="4" x2="20" y2="20"/><line x1="20" y1="4" x2="4" y2="20"/></svg>',
			'search'             => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><rect x="3" y="3" width="13" height="13"/><line x1="16" y1="16" x2="21" y2="21"/></svg>',
			'heart'              => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="12,20 3,11 3,5 8,5 12,9 16,5 21,5 21,11"/></svg>',
			'heart-filled'       => '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="12,20 3,11 3,5 8,5 12,9 16,5 21,5 21,11"/></svg>',
			'cart'               => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="4,8 20,8 18,20 6,20"/><polyline points="8,8 8,4 16,4 16,8"/></svg>',
			'user'               => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><rect x="8" y="3" width="8" height="8"/><polyline points="4,21 4,15 20,15 20,21"/></svg>',
			'telegram'           => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="21,4 3,11 9,14 18,7 12,15 17,20"/></svg>',
			'vk'                 => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polyline points="3,7 7,17 11,17 11,7"/><polyline points="11,12 16,7"/><polyline points="11,12 17,17"/></svg>',
			'mail'               => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><rect x="3" y="5" width="18" height="14"/><polyline points="3,6 12,13 21,6"/></svg>',
			'phone'              => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="4,4 9,4 11,9 8,11 13,16 15,13 20,15 20,20 15,20 4,9"/></svg>',
			'arrow-up-right'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><line x1="6" y1="18" x2="18" y2="6"/><polyline points="8,6 18,6 18,16"/></svg>',
			'filter'             => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><line x1="3" y1="6" x2="21" y2="6"/><rect x="7" y="4" width="4" height="4" fill="currentColor"/><line x1="3" y1="12" x2="21" y2="12"/><rect x="14" y="10" width="4" height="4" fill="currentColor"/><line x1="3" y1="18" x2="21" y2="18"/><rect x="9" y="16" width="4" height="4" fill="currentColor"/></svg>',
			'chevron-down'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polyline points="5,9 12,16 19,9"/></svg>',
			'logo-mars2'         => '<svg viewBox="0 0 360 96" fill="currentColor" aria-label="MARS²"><g transform="skewY(-7) translate(0, 22)"><path d="M4 58V10h19l15 25 15-25h19v48H55V31L40 55h-4L21 31v27H4z"/><path d="M84 58l23-48h20l23 48h-18l-4-9h-22l-4 9H84zm28-22h11l-5.5-13-5.5 13z"/><path d="M160 58V10h42c11 0 17 5 17 14 0 7-4 12-10 14l12 20h-19l-10-18h-15v18h-17zm17-30h21c3 0 5-1.5 5-4s-2-4-5-4h-21v8z"/><path d="M231 44h17c1 3 4 4 11 4 6 0 9-1.2 9-3.5 0-2.5-3-3.2-13-4.3-16-1.8-23-5-23-15.2C232 14.5 241 9 258 9c17 0 26 5.5 27 15h-17c-1-2.5-4-4-10-4-5 0-8 1.2-8 3.3 0 2.3 3 3 13 4.2 16 1.8 23 5.2 23 15.5 0 11-9 16-27 16-18 0-27-5.5-28-15z"/><path d="M294 60v-7c0-5 3-8 10-9l9-1.3c3-.4 4-1.2 4-2.5 0-1.5-1.5-2.3-4.5-2.3-3.2 0-4.8 1-5 3H294c.4-6 5.5-9.5 18.5-9.5 12.5 0 18 3.5 18 9.5 0 4.8-3 7.5-9.5 8.5l-9 1.3c-2.5.4-3.5 1-3.5 2.2h22V60H294z"/></g></svg>',
			'logo-mars2-outline' => '<svg viewBox="0 0 640 210" fill="none" stroke="currentColor" stroke-width="2" aria-label="MARS²"><g transform="rotate(-11 320 115)"><path d="M18 165V42h44l34 58 34-58h44v123h-40V95l-34 56h-8L58 95v70H18z"/><path d="M196 165l52-123h46l52 123h-42l-9-22h-50l-9 22h-40zm64-52h26l-13-32-13 32z"/><path d="M362 165V42h96c25 0 38 12 38 33 0 16-9 27-23 32l27 58h-44l-22-48h-32v48h-40zm40-72h48c7 0 11-3.5 11-9.5s-4-9.5-11-9.5h-48v19z"/><path d="M518 131h39c2 7 9 10 25 10 14 0 21-3 21-8.5 0-6-7-7.5-30-10-36-4-52-12-52-36 0-25 20-38 59-38 39 0 59 13 61 36h-39c-2-6-9-9.5-22-9.5-12 0-18 3-18 8 0 5.5 7 7 30 9.8 36 4.2 52 12.5 52 37 0 26-21 38-61 38-41 0-62-13-65-37z"/></g><path d="M555 152v-15c0-11 6-17 21-19l19-2.8c6-.9 8-2.5 8-5.2 0-3.2-3-5-9.5-5-6.8 0-10 2.2-10.5 6.5h-28c.8-13 12-20.5 39-20.5 26 0 38 7.5 38 20.5 0 10.5-6.5 16-20 18l-19 2.8c-5.2.8-7.5 2.2-7.5 4.7h46V152h-76z"/></svg>',
		);
		$svg       = isset( $fallbacks[ $safe_name ] ) ? $fallbacks[ $safe_name ] : '';
	}

	if ( empty( $svg ) ) {
		return '';
	}

	$extra_attrs = ' class="' . esc_attr( $args['class'] ) . '"';
	if ( ! empty( $args['label'] ) ) {
		$extra_attrs .= ' role="img" aria-label="' . esc_attr( $args['label'] ) . '"';
	} else {
		$extra_attrs .= ' aria-hidden="true"';
	}
	if ( ! empty( $args['width'] ) ) {
		$extra_attrs .= ' width="' . esc_attr( $args['width'] ) . '"';
	}
	if ( ! empty( $args['height'] ) ) {
		$extra_attrs .= ' height="' . esc_attr( $args['height'] ) . '"';
	}

	return preg_replace( '/<svg\b/', '<svg' . $extra_attrs, $svg, 1 );
}

/**
 * Базовая настройка возможностей темы MARS².
 */
function mars2_theme_setup() {
	load_theme_textdomain( 'mars2', MARS2_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Поддержка WooCommerce и галереи карточки товара.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_rows'    => 10,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => __( 'Основное меню MARS² (единый порядок вкладок)', 'mars2' ),
		)
	);
}
add_action( 'after_setup_theme', 'mars2_theme_setup' );

/**
 * Единый источник навигации сайта.
 * Порядок вкладок везде одинаковый:
 * Главная, Бренды, Новинки, Каталог, О бренде, Магазин и контакты.
 *
 * @return array[] Массив пунктов меню с ключами title, url, slug, is_active.
 */
function mars2_get_nav_items() {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	if ( empty( $shop_url ) || '#' === $shop_url ) {
		$shop_url = home_url( '/shop/' );
	}

	$items = array(
		array(
			'slug'  => 'home',
			'title' => __( 'Главная', 'mars2' ),
			'url'   => home_url( '/' ),
		),
		array(
			'slug'  => 'brands',
			'title' => __( 'Бренды', 'mars2' ),
			'url'   => home_url( '/brands/' ),
		),
		array(
			'slug'  => 'new',
			'title' => __( 'Новинки', 'mars2' ),
			'url'   => home_url( '/new/' ),
		),
		array(
			'slug'  => 'catalog',
			'title' => __( 'Каталог', 'mars2' ),
			'url'   => $shop_url,
		),
		array(
			'slug'  => 'about',
			'title' => __( 'О бренде', 'mars2' ),
			'url'   => home_url( '/about/' ),
		),
		array(
			'slug'  => 'contacts',
			'title' => __( 'Магазин и контакты', 'mars2' ),
			'url'   => home_url( '/contacts/' ),
		),
	);

	// Если в админке назначено меню 'primary', берём пункты из него в том же порядке.
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$menu_items = wp_get_nav_menu_items( $locations['primary'] );
		if ( ! empty( $menu_items ) && ! is_wp_error( $menu_items ) ) {
			$custom_items = array();
			foreach ( $menu_items as $m_item ) {
				if ( (int) $m_item->menu_item_parent === 0 ) {
					$custom_items[] = array(
						'slug'  => sanitize_title( $m_item->title ),
						'title' => $m_item->title,
						'url'   => $m_item->url,
					);
				}
			}
			if ( ! empty( $custom_items ) ) {
				$items = $custom_items;
			}
		}
	}

	$current_url = untrailingslashit( home_url( add_query_arg( array() ) ) );
	foreach ( $items as &$item ) {
		$item_url          = untrailingslashit( strtok( $item['url'], '?' ) );
		$item['is_active'] = ( $current_url === $item_url );
	}
	unset( $item );

	return apply_filters( 'mars2_nav_items', $items );
}

/**
 * Подключение шрифтов, стилей и скриптов из /assets/.
 */
function mars2_enqueue_assets() {
	// Моноширинный шрифт JetBrains Mono с поддержкой кириллицы.
	wp_enqueue_style(
		'mars2-fonts',
		'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&display=swap',
		array(),
		null
	);

	// Главный style.css (переменные :root и сброс).
	wp_enqueue_style( 'mars2-style', get_stylesheet_uri(), array( 'mars2-fonts' ), MARS2_VERSION );

	// Базовые модульные стили.
	wp_enqueue_style( 'mars2-base', MARS2_URI . '/assets/css/base.css', array( 'mars2-style' ), MARS2_VERSION );
	wp_enqueue_style( 'mars2-header', MARS2_URI . '/assets/css/header.css', array( 'mars2-base' ), MARS2_VERSION );
	wp_enqueue_style( 'mars2-footer', MARS2_URI . '/assets/css/footer.css', array( 'mars2-base' ), MARS2_VERSION );

	// Условное подключение стилей по страницам.
	if ( is_front_page() ) {
		wp_enqueue_style( 'mars2-home', MARS2_URI . '/assets/css/home.css', array( 'mars2-base' ), MARS2_VERSION );
	}

	if (
		( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) ||
		is_page_template( 'page-new.php' ) ||
		is_page_template( 'page-brands.php' ) ||
		( function_exists( 'is_page' ) && is_page( array( 'brands', 'new' ) ) ) ||
		is_tax( 'brand' ) ||
		is_search()
	) {
		wp_enqueue_style( 'mars2-catalog', MARS2_URI . '/assets/css/catalog.css', array( 'mars2-base' ), MARS2_VERSION );
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_style( 'mars2-product', MARS2_URI . '/assets/css/product.css', array( 'mars2-base' ), MARS2_VERSION );
	}

	if ( ( function_exists( 'is_account_page' ) && is_account_page() ) || is_page( 'my-account' ) ) {
		wp_enqueue_style( 'mars2-account', MARS2_URI . '/assets/css/account.css', array( 'mars2-base' ), MARS2_VERSION );
	}

	if (
		( function_exists( 'is_checkout' ) && is_checkout() ) ||
		( function_exists( 'is_cart' ) && is_cart() ) ||
		( function_exists( 'is_account_page' ) && is_account_page() ) ||
		is_page( 'my-account' )
	) {
		wp_enqueue_style( 'mars2-checkout', MARS2_URI . '/assets/css/checkout.css', array( 'mars2-base' ), MARS2_VERSION );
	}

	// Скрипты интерфейса.
	wp_enqueue_script( 'mars2-menu', MARS2_URI . '/assets/js/menu.js', array(), MARS2_VERSION, true );
	wp_enqueue_script( 'mars2-card-slider', MARS2_URI . '/assets/js/card-slider.js', array(), MARS2_VERSION, true );
	wp_enqueue_script( 'mars2-catalog', MARS2_URI . '/assets/js/catalog.js', array(), MARS2_VERSION, true );
	wp_enqueue_script( 'mars2-checkout', MARS2_URI . '/assets/js/checkout.js', array(), MARS2_VERSION, true );

	// Передача данных в JS.
	wp_localize_script(
		'mars2-menu',
		'mars2Config',
		array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'mars2_ajax_nonce' ),
			'cdekWidgetKey' => get_theme_mod( 'mars2_cdek_key', MARS2_CDEK_WIDGET_KEY ),
			'i18n'          => array(
				'loading'      => __( 'ЗАГРУЗКА…', 'mars2' ),
				'noMoreItems'  => __( 'ТОВАРЫ ЗАКОНЧИЛИСЬ', 'mars2' ),
				'addToCart'    => __( 'В корзину', 'mars2' ),
				'addedToCart'  => __( 'В корзине ✓', 'mars2' ),
				'errorGeneric' => __( 'Ошибка запроса. Попробуйте ещё раз.', 'mars2' ),
				'pwWeak'       => __( 'СЛАБЫЙ ПАРОЛЬ', 'mars2' ),
				'pwMedium'     => __( 'СРЕДНИЙ ПАРОЛЬ', 'mars2' ),
				'pwStrong'     => __( 'НАДЁЖНЫЙ ПАРОЛЬ', 'mars2' ),
				'pwMismatch'   => __( 'ПАРОЛИ НЕ СОВПАДАЮТ', 'mars2' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'mars2_enqueue_assets' );

/**
 * Отключение стандартных стилей WooCommerce, чтобы полностью контролировать сетку 1px.
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Регистрация пользовательской таксономии `brand` для товаров WooCommerce.
 */
function mars2_register_brand_taxonomy() {
	$labels = array(
		'name'          => __( 'Бренды', 'mars2' ),
		'singular_name' => __( 'Бренд', 'mars2' ),
		'search_items'  => __( 'Найти бренд', 'mars2' ),
		'all_items'     => __( 'Все бренды', 'mars2' ),
		'edit_item'     => __( 'Редактировать бренд', 'mars2' ),
		'update_item'   => __( 'Обновить бренд', 'mars2' ),
		'add_new_item'  => __( 'Добавить новый бренд', 'mars2' ),
		'new_item_name' => __( 'Название нового бренда', 'mars2' ),
		'menu_name'     => __( 'Бренды', 'mars2' ),
	);

	register_taxonomy(
		'brand',
		array( 'product' ),
		array(
			'hierarchical'      => false,
			'labels'            => $labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'brand',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'mars2_register_brand_taxonomy', 5 );

/**
 * Создание тестовых брендов и тестовых товаров при активации темы (с защитой от дублей).
 */
function mars2_seed_demo_brands_and_products() {
	if ( ! taxonomy_exists( 'brand' ) || ! post_type_exists( 'product' ) ) {
		return;
	}

	if ( get_option( 'mars2_brands_seeded_v2' ) ) {
		return;
	}

	$demo_brands = array(
		'A.soul',
		'FANTOMAZ',
		'FUCK YOU WATCHING',
		'PROTOCOL.DETROIT',
		'MOLOKOSTORE',
		'MATSUMURA',
		'MARS²',
		'ZRD',
		'KUL’TURA',
		'VOLCHOK',
	);

	$prices = array( 4800, 5400, 6200, 7900, 9500, 11800, 14200 );

	foreach ( $demo_brands as $brand_index => $brand_name ) {
		$existing_term = term_exists( $brand_name, 'brand' );
		if ( $existing_term ) {
			$term_id = is_array( $existing_term ) ? (int) $existing_term['term_id'] : (int) $existing_term;
		} else {
			$inserted = wp_insert_term(
				$brand_name,
				'brand',
				array(
					'slug'        => sanitize_title( $brand_name ),
					'description' => sprintf(
						/* translators: %s: название бренда */
						__( 'Архивные и актуальные позиции бренда %s в селекции MARS².', 'mars2' ),
						$brand_name
					),
				)
			);
			if ( is_wp_error( $inserted ) ) {
				continue;
			}
			$term_id = (int) $inserted['term_id'];
		}

		$existing_products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'fields'         => 'ids',
				'tax_query'      => array(
					array(
						'taxonomy' => 'brand',
						'field'    => 'term_id',
						'terms'    => $term_id,
					),
				),
			)
		);

		$needed = 3 - count( $existing_products );
		for ( $i = 1; $i <= $needed; $i++ ) {
			$item_num = count( $existing_products ) + $i;
			$price    = $prices[ ( $brand_index + $item_num ) % count( $prices ) ];

			$product_id = wp_insert_post(
				array(
					'post_title'   => sprintf( 'TEST ITEM // %s #%d', $brand_name, $item_num ),
					'post_content' => __( 'Тестовая позиция каталога MARS² RE-SELL & ORIGINAL BRAND. Архивная и капсульная селекция.', 'mars2' ),
					'post_status'  => 'publish',
					'post_type'    => 'product',
				)
			);

			if ( ! is_wp_error( $product_id ) && $product_id > 0 ) {
				wp_set_object_terms( $product_id, array( $term_id ), 'brand' );
				wp_set_object_terms( $product_id, 'simple', 'product_type' );
				update_post_meta( $product_id, '_regular_price', (string) $price );
				update_post_meta( $product_id, '_price', (string) $price );
				update_post_meta( $product_id, '_stock_status', 'instock' );
				update_post_meta( $product_id, '_visibility', 'visible' );
				update_post_meta( $product_id, '_sku', 'MARS2-' . sanitize_title( $brand_name ) . '-' . $item_num );
			}
		}
	}

	update_option( 'mars2_brands_seeded_v2', 1 );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'mars2_seed_demo_brands_and_products' );

/**
 * Дополнительные мета-поля в карточке товара в админке:
 * «Уходовые рекомендации» и «Как подобрать размер».
 */
function mars2_add_product_custom_fields() {
	echo '<div class="options_group">';

	woocommerce_wp_textarea_input(
		array(
			'id'          => '_mars2_care_instructions',
			'label'       => __( 'Уходовые рекомендации (MARS²)', 'mars2' ),
			'placeholder' => __( 'Деликатная стирка при 30°C, вывернув наизнанку. Не отбеливать, не сушить в барабане.', 'mars2' ),
			'desc_tip'    => true,
			'description' => __( 'Выводится в раскрывающемся блоке «Уходовые рекомендации» в карточке товара.', 'mars2' ),
		)
	);

	woocommerce_wp_textarea_input(
		array(
			'id'          => '_mars2_size_guide',
			'label'       => __( 'Как подобрать размер (MARS²)', 'mars2' ),
			'placeholder' => __( 'Свободный крой (oversize). Рекомендуем брать ваш стандартный размер. Параметры модели: рост 184 см, размер L.', 'mars2' ),
			'desc_tip'    => true,
			'description' => __( 'Выводится в раскрывающемся блоке «Как подобрать размер» в карточке товара.', 'mars2' ),
		)
	);

	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'mars2_add_product_custom_fields' );

/**
 * Сохранение мета-полей ухода и размерной сетки товара.
 *
 * @param int $post_id ID товара.
 */
function mars2_save_product_custom_fields( $post_id ) {
	if ( isset( $_POST['_mars2_care_instructions'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta(
			$post_id,
			'_mars2_care_instructions',
			sanitize_textarea_field( wp_unslash( $_POST['_mars2_care_instructions'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
	}
	if ( isset( $_POST['_mars2_size_guide'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta(
			$post_id,
			'_mars2_size_guide',
			sanitize_textarea_field( wp_unslash( $_POST['_mars2_size_guide'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
	}
}
add_action( 'woocommerce_process_product_meta', 'mars2_save_product_custom_fields' );

/**
 * Получение списка ID товаров в избранном текущего пользователя (из user_meta или cookie).
 *
 * @return int[]
 */
function mars2_get_wishlist_ids() {
	$ids = array();

	if ( is_user_logged_in() ) {
		$saved = get_user_meta( get_current_user_id(), '_mars2_wishlist', true );
		if ( is_array( $saved ) ) {
			$ids = array_map( 'absint', $saved );
		}
	} elseif ( ! empty( $_COOKIE['mars2_wishlist'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_COOKIE['mars2_wishlist'] ) );
		$ids = array_map( 'absint', explode( ',', $raw ) );
	}

	return array_values( array_filter( array_unique( $ids ) ) );
}

/**
 * Проверка, находится ли товар в избранном.
 *
 * @param int $product_id ID товара.
 * @return bool
 */
function mars2_is_in_wishlist( $product_id ) {
	return in_array( absint( $product_id ), mars2_get_wishlist_ids(), true );
}

/**
 * AJAX: Добавление/удаление товара из избранного.
 */
function mars2_ajax_toggle_wishlist() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => __( 'Некорректный товар.', 'mars2' ) ) );
	}

	$ids   = mars2_get_wishlist_ids();
	$added = false;

	if ( in_array( $product_id, $ids, true ) ) {
		$ids = array_values( array_diff( $ids, array( $product_id ) ) );
	} else {
		$ids[] = $product_id;
		$added = true;
	}

	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), '_mars2_wishlist', $ids );
	}

	setcookie( 'mars2_wishlist', implode( ',', $ids ), time() + 30 * DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), false );

	wp_send_json_success(
		array(
			'added' => $added,
			'count' => count( $ids ),
			'ids'   => $ids,
		)
	);
}
add_action( 'wp_ajax_mars2_toggle_wishlist', 'mars2_ajax_toggle_wishlist' );
add_action( 'wp_ajax_nopriv_mars2_toggle_wishlist', 'mars2_ajax_toggle_wishlist' );

/**
 * AJAX: Фильтрация и бесконечная подгрузка товаров (по 40 штук).
 */
function mars2_ajax_load_products() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	$paged    = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
	$per_page = isset( $_POST['per_page'] ) ? min( 60, max( 1, absint( $_POST['per_page'] ) ) ) : 40;
	$orderby  = isset( $_POST['orderby'] ) ? sanitize_key( wp_unslash( $_POST['orderby'] ) ) : 'date';

	$tax_query  = array( 'relation' => 'AND' );
	$meta_query = array( 'relation' => 'AND' );

	// Фильтр по размеру (pa_size).
	if ( ! empty( $_POST['size'] ) ) {
		$sizes = array_map( 'sanitize_title', (array) wp_unslash( $_POST['size'] ) );
		$sizes = array_filter( $sizes );
		if ( ! empty( $sizes ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pa_size',
				'field'    => 'slug',
				'terms'    => $sizes,
				'operator' => 'IN',
			);
		}
	}

	// Фильтр по цвету (pa_color).
	if ( ! empty( $_POST['color'] ) ) {
		$colors = array_map( 'sanitize_title', (array) wp_unslash( $_POST['color'] ) );
		$colors = array_filter( $colors );
		if ( ! empty( $colors ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pa_color',
				'field'    => 'slug',
				'terms'    => $colors,
				'operator' => 'IN',
			);
		}
	}

	// Фильтр по виду одежды / категории (product_cat).
	if ( ! empty( $_POST['category'] ) ) {
		$cats = array_map( 'sanitize_title', (array) wp_unslash( $_POST['category'] ) );
		$cats = array_filter( $cats );
		if ( ! empty( $cats ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $cats,
				'operator' => 'IN',
			);
		}
	}

	// Фильтр по бренду (brand).
	if ( ! empty( $_POST['brand'] ) ) {
		$brands = array_map( 'sanitize_title', (array) wp_unslash( $_POST['brand'] ) );
		$brands = array_filter( $brands );
		if ( ! empty( $brands ) ) {
			$tax_query[] = array(
				'taxonomy' => 'brand',
				'field'    => 'slug',
				'terms'    => $brands,
				'operator' => 'IN',
			);
		}
	}

	// Фильтр по диапазону цен.
	$min_price = isset( $_POST['min_price'] ) && '' !== $_POST['min_price'] ? floatval( $_POST['min_price'] ) : null;
	$max_price = isset( $_POST['max_price'] ) && '' !== $_POST['max_price'] ? floatval( $_POST['max_price'] ) : null;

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

	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'tax_query'      => $tax_query,
		'meta_query'     => $meta_query,
	);

	switch ( $orderby ) {
		case 'price':
			$args['meta_key'] = '_price';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'ASC';
			break;
		case 'price-desc':
			$args['meta_key'] = '_price';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'date':
		default:
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
	}

	$query = new WP_Query( $args );

	ob_start();
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/product-card' );
		}
		wp_reset_postdata();
	}
	$html = ob_get_clean();

	wp_send_json_success(
		array(
			'html'        => $html,
			'found_posts' => (int) $query->found_posts,
			'max_pages'   => (int) $query->max_num_pages,
			'paged'       => $paged,
			'has_more'    => $paged < (int) $query->max_num_pages,
		)
	);
}
add_action( 'wp_ajax_mars2_load_products', 'mars2_ajax_load_products' );
add_action( 'wp_ajax_nopriv_mars2_load_products', 'mars2_ajax_load_products' );

/**
 * AJAX: Подписка на дропы (синий блок с проверкой 152-ФЗ).
 */
function mars2_ajax_subscribe_drop() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$consent = isset( $_POST['consent'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['consent'] ) );

	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Введите корректный адрес электронной почты.', 'mars2' ) ) );
	}

	if ( ! $consent ) {
		wp_send_json_error( array( 'message' => __( 'Необходимо согласие на обработку персональных данных (152-ФЗ).', 'mars2' ) ) );
	}

	$subscribers = get_option( 'mars2_drop_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}

	if ( isset( $subscribers[ $email ] ) ) {
		wp_send_json_success( array( 'message' => __( 'ВЫ УЖЕ ПОДПИСАНЫ НА ДРОПЫ MARS².', 'mars2' ) ) );
	}

	$subscribers[ $email ] = array(
		'date'    => current_time( 'mysql' ),
		'consent' => true,
	);
	update_option( 'mars2_drop_subscribers', $subscribers, false );

	wp_send_json_success( array( 'message' => __( 'ПОДПИСКА ОФОРМЛЕНА. МЫ УВЕДОМИМ О НОВОМ ДРОПЕ.', 'mars2' ) ) );
}
add_action( 'wp_ajax_mars2_subscribe_drop', 'mars2_ajax_subscribe_drop' );
add_action( 'wp_ajax_nopriv_mars2_subscribe_drop', 'mars2_ajax_subscribe_drop' );

/**
 * AJAX: Быстрое добавление простого товара в корзину из карточки.
 */
function mars2_ajax_add_to_cart() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( array( 'message' => __( 'WooCommerce не активен.', 'mars2' ) ) );
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$quantity   = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;

	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		wp_send_json_error( array( 'message' => __( 'Товар не найден.', 'mars2' ) ) );
	}

	// Если товар вариативный, отправляем пользователя в карточку выбора размера.
	if ( $product->is_type( 'variable' ) ) {
		wp_send_json_success(
			array(
				'redirect' => get_permalink( $product_id ),
			)
		);
	}

	$added = WC()->cart->add_to_cart( $product_id, $quantity );
	if ( ! $added ) {
		wp_send_json_error( array( 'message' => __( 'Не удалось добавить товар в корзину.', 'mars2' ) ) );
	}

	wp_send_json_success(
		array(
			'cart_count' => WC()->cart->get_cart_contents_count(),
			'message'    => __( 'Добавлено в корзину', 'mars2' ),
		)
	);
}
add_action( 'wp_ajax_mars2_add_to_cart', 'mars2_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_mars2_add_to_cart', 'mars2_ajax_add_to_cart' );

/**
 * Обновление счётчика корзины в шапке через стандартные WooCommerce Cart Fragments.
 *
 * @param array $fragments Фрагменты DOM.
 * @return array
 */
function mars2_cart_count_fragment( $fragments ) {
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['span.mars-header__cart-count'] = '<span class="mars-header__cart-count">' . esc_html( $count ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'mars2_cart_count_fragment' );

/**
 * ============================================================================
 * ЛИЧНЫЙ КАБИНЕТ MARS²: ПОРЯДОК ВКЛАДОК, ПРОФИЛЬ НА /my-account/, КОРЗИНА, ИЗБРАННОЕ И ДРОВЕР
 * ============================================================================
 */

/**
 * Регистрация эндпоинта «Избранное» в личном кабинете WooCommerce.
 */
function mars2_add_wishlist_account_endpoint() {
	add_rewrite_endpoint( 'wishlist', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'mars2_add_wishlist_account_endpoint' );

/**
 * Единый порядок вкладок личного кабинета:
 * Профиль (корень /my-account/), Корзина, Заказы, Адреса, Избранное,
 * [вкладки администратора], Выйти.
 *
 * @param array $items Исходные пункты меню WooCommerce.
 * @return array
 */
function mars2_account_menu_items( $items ) {
	$ordered = array(
		'dashboard'    => __( 'Профиль', 'mars2' ),
		'cart'         => __( 'Корзина', 'mars2' ),
		'orders'       => __( 'Заказы', 'mars2' ),
		'edit-address' => __( 'Адреса', 'mars2' ),
		'wishlist'     => __( 'Избранное', 'mars2' ),
	);

	if ( function_exists( 'mars2_is_shop_admin' ) && mars2_is_shop_admin() ) {
		$draft_count = wp_count_posts( 'product' );
		$unpublished = ( isset( $draft_count->draft ) ? (int) $draft_count->draft : 0 )
		             + ( isset( $draft_count->pending ) ? (int) $draft_count->pending : 0 );

		$ordered['admin-unpublished'] = sprintf( __( 'Неопубликованные (%d)', 'mars2' ), $unpublished );
		$ordered['admin-add-product'] = __( '+ Добавить товар', 'mars2' );
		$ordered['admin-articles']    = __( 'Статьи / Журнал', 'mars2' );
		$ordered['admin-brands']      = __( 'Бренды', 'mars2' );
	}

	$ordered['customer-logout'] = __( 'Выйти', 'mars2' );

	return $ordered;
}
add_filter( 'woocommerce_account_menu_items', 'mars2_account_menu_items', 99 );

/**
 * Привязка URL для вкладок «Профиль» (корень /my-account/) и «Корзина» (/cart/).
 */
function mars2_account_endpoint_urls( $url, $endpoint, $value, $permalink ) {
	if ( 'edit-account' === $endpoint ) {
		return wc_get_page_permalink( 'myaccount' );
	}
	if ( 'cart' === $endpoint && function_exists( 'wc_get_cart_url' ) ) {
		return wc_get_cart_url();
	}
	return $url;
}
add_filter( 'woocommerce_get_endpoint_url', 'mars2_account_endpoint_urls', 10, 4 );

/**
 * Перевод отдельной страницы /wishlist/ внутрь личного кабинета /my-account/wishlist/.
 */
function mars2_wishlist_page_redirect() {
	if ( is_admin() ) {
		return;
	}
	if ( is_page( 'wishlist' ) && function_exists( 'wc_get_account_endpoint_url' ) ) {
		wp_safe_redirect( wc_get_account_endpoint_url( 'wishlist' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'mars2_wishlist_page_redirect' );

/**
 * Сохранение мобильного телефона во вкладке «Профиль» (form-edit-account.php).
 *
 * @param int $user_id ID пользователя.
 */
function mars2_save_account_phone( $user_id ) {
	if ( isset( $_POST['billing_phone'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_user_meta(
			$user_id,
			'billing_phone',
			sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
	}
}
add_action( 'woocommerce_save_account_details', 'mars2_save_account_phone' );

/**
 * Вывод вкладки «Избранное» внутри Личного кабинета в стилистике MARS².
 */
function mars2_wishlist_endpoint_content() {
	$ids      = mars2_get_wishlist_ids();
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	?>
	<div class="mars-account-section mars-account-wishlist">
		<div class="mars-account-section__head">
			<h2 class="mars-account-section__title"><?php esc_html_e( 'ИЗБРАННОЕ', 'mars2' ); ?></h2>
			<?php if ( ! empty( $ids ) ) : ?>
				<span class="mars-account-section__count"><?php echo esc_html( count( $ids ) ); ?> POS.</span>
			<?php endif; ?>
		</div>

		<?php if ( empty( $ids ) ) : ?>
			<div class="mars-account-empty-box">
				<div class="mars-account-empty-box__content">
					<p class="mars-account-empty-box__title"><?php esc_html_e( 'Избранных товаров пока нет', 'mars2' ); ?></p>
					<p class="mars-account-empty-box__desc">
						<?php esc_html_e( 'Сохраняйте архивные и актуальные позиции из каталога нажатием на иконку сердечка, чтобы вернуться к ним позже.', 'mars2' ); ?>
					</p>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="mars-btn mars-btn--primary">
						<?php esc_html_e( 'ПЕРЕЙТИ В КАТАЛОГ ↗', 'mars2' ); ?>
					</a>
				</div>
				<div class="mars-account-empty-box__art" aria-hidden="true">
					<svg viewBox="0 0 140 140" fill="none" stroke="currentColor" stroke-width="1.5">
						<polygon points="70,114 20,64 20,32 48,32 70,54 92,32 120,32 120,64"/>
						<line x1="20" y1="48" x2="120" y2="48" stroke-dasharray="3 3"/>
					</svg>
				</div>
			</div>
		<?php else : ?>
			<?php
			$query = new WP_Query(
				array(
					'post_type'      => 'product',
					'post__in'       => $ids,
					'orderby'        => 'post__in',
					'posts_per_page' => 40,
				)
			);
			?>
			<div class="mars-products-grid mars-products-grid--account">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					get_template_part( 'template-parts/product-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_account_wishlist_endpoint', 'mars2_wishlist_endpoint_content' );

/**
 * Перевод системных строк WooCommerce в личном кабинете («Адреса», форма адреса,
 * «Детали заказа», системные уведомления профиля) на русский язык.
 *
 * @param string $translated Текущий перевод.
 * @param string $text       Исходная строка WooCommerce на английском.
 * @param string $domain     Текстовый домен.
 * @return string
 */
function mars2_translate_myaccount_strings( $translated, $text, $domain ) {
	if ( 'woocommerce' !== $domain ) {
		return $translated;
	}

	static $map = array(
		'The following addresses will be used on the checkout page by default.' => 'Следующие адреса будут использоваться при оформлении заказа по умолчанию.',
		'Billing address'                     => 'Платёжный адрес',
		'Shipping address'                    => 'Адрес доставки',
		'Edit'                                => 'Изменить',
		'Add'                                 => 'Добавить',
		'You have not set up this type of address yet.' => 'Вы ещё не указали этот адрес.',
		'Save address'                        => 'Сохранить адрес',
		'Address changed successfully.'       => 'Адрес успешно сохранён.',
		'Account details changed successfully.' => 'Данные профиля успешно сохранены.',
		'Your current password is incorrect.' => 'Неверный текущий пароль.',
		'Please fill out all password fields.' => 'Заполните все поля для смены пароля.',
		'New passwords do not match.'         => 'Новые пароли не совпадают.',
		'Please enter your current password.' => 'Введите текущий пароль.',
		'First name'                          => 'Имя',
		'Last name'                           => 'Фамилия',
		'Display name'                        => 'Отображаемое имя',
		'Company name'                        => 'Компания',
		'Country / Region'                    => 'Страна / Регион',
		'Street address'                      => 'Улица, дом, квартира',
		'House number and street name'        => 'Номер дома и название улицы',
		'Apartment, suite, unit, etc.'        => 'Квартира, офис, подъезд и т. д.',
		'Town / City'                         => 'Город',
		'State / County'                      => 'Область / Край',
		'Postcode / ZIP'                      => 'Почтовый индекс',
		'Phone'                               => 'Телефон',
		'Email address'                       => 'Электронная почта',
		'Order details'                       => 'Детали заказа',
		'Order updates'                       => 'Обновления заказа',
		'Product'                             => 'Товар',
		'Total'                               => 'Итого',
		'Subtotal:'                           => 'Подытог:',
		'Payment method:'                     => 'Способ оплаты:',
		'Total:'                              => 'Итого:',
		'Note:'                               => 'Комментарий:',
		'Order #%1$s was placed on %2$s and is currently %3$s.' => 'Заказ #%1$s оформлен %2$s. Текущий статус: %3$s.',
		'Are you sure you want to log out?'   => 'Вы уверены, что хотите выйти из аккаунта?',
		'Confirm and log out'                 => 'Подтвердить выход',
		'Order'                               => 'Заказ',
		'Date'                                => 'Дата',
		'Status'                              => 'Статус',
		'Actions'                             => 'Действия',
		'View'                                => 'Смотреть',
	);

	if ( isset( $map[ $text ] ) ) {
		return $map[ $text ];
	}

	return $translated;
}
add_filter( 'gettext', 'mars2_translate_myaccount_strings', 20, 3 );

/**
 * Выезжающий гамбургер-дровер личного кабинета при клике на иконку профиля в шапке (ПК + адаптив)
 * и прямой переход на /my-account/wishlist/ при клике на иконку «Избранное».
 */
function mars2_render_account_drawer() {
	if ( ! function_exists( 'wc_get_account_menu_items' ) ) {
		return;
	}
	$wishlist_url = wc_get_account_endpoint_url( 'wishlist' );
	$account_url  = wc_get_page_permalink( 'myaccount' );
	$is_logged_in = is_user_logged_in();
	$current_user = $is_logged_in ? wp_get_current_user() : null;
	?>
	<style>
		.mars-account-drawer-overlay {
			position: fixed;
			inset: 0;
			background: rgba(10, 10, 10, 0.45);
			z-index: 99998;
		}
		.mars-account-drawer {
			position: fixed;
			top: 0;
			right: 0;
			width: min(380px, 100vw);
			height: 100vh;
			background: #ffffff;
			border-left: 1px solid #0a0a0a;
			z-index: 99999;
			display: flex;
			flex-direction: column;
			transform: translateX(100%);
			transition: transform 0.25s ease;
		}
		.mars-account-drawer.is-open {
			transform: translateX(0);
		}
		.mars-account-drawer__header {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			padding: 18px 20px;
			border-bottom: 1px solid #0a0a0a;
		}
		.mars-account-drawer__meta {
			display: flex;
			flex-direction: column;
			gap: 4px;
			min-width: 0;
		}
		.mars-account-drawer__kicker {
			font-size: 0.65rem;
			color: #666666;
			letter-spacing: 0.08em;
		}
		.mars-account-drawer__user {
			font-size: 0.8rem;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.mars-account-drawer__close {
			width: 36px;
			height: 36px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			background: transparent;
			border: 1px solid #0a0a0a;
			cursor: pointer;
			flex-shrink: 0;
		}
		.mars-account-drawer__nav {
			display: flex;
			flex-direction: column;
			overflow-y: auto;
		}
		.mars-account-drawer__link {
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 16px 20px;
			font-size: 0.8rem;
			font-weight: 500;
			text-transform: uppercase;
			letter-spacing: 0.05em;
			color: #0a0a0a;
			text-decoration: none;
			border-bottom: 1px solid #0a0a0a;
			transition: background 0.15s ease, color 0.15s ease;
		}
		.mars-account-drawer__link:hover,
		.mars-account-drawer__link.is-active {
			background: #0a0a0a;
			color: #ffffff;
		}
		.mars-account-drawer__guest {
			padding: 24px 20px;
			font-size: 0.8rem;
			line-height: 1.5;
		}
	</style>

	<div class="mars-account-drawer-overlay" id="mars-account-drawer-overlay" hidden></div>
	<aside
		class="mars-account-drawer"
		id="mars-account-drawer"
		aria-hidden="true"
		aria-label="<?php esc_attr_e( 'Меню личного кабинета', 'mars2' ); ?>"
	>
		<div class="mars-account-drawer__header">
			<div class="mars-account-drawer__meta">
				<span class="mars-account-drawer__kicker">MEMBER TERMINAL // MARS²</span>
				<strong class="mars-account-drawer__user">
					<?php echo $is_logged_in ? esc_html( $current_user->user_email ) : esc_html__( 'ЛИЧНЫЙ КАБИНЕТ', 'mars2' ); ?>
				</strong>
			</div>
			<button type="button" class="mars-account-drawer__close" id="mars-account-drawer-close" aria-label="<?php esc_attr_e( 'Закрыть меню', 'mars2' ); ?>">
				<?php echo function_exists( 'mars_icon' ) ? mars_icon( 'close' ) : '✕'; ?>
			</button>
		</div>

		<?php if ( $is_logged_in ) : ?>
			<nav class="mars-account-drawer__nav">
				<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
					<a
						href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"
						class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?> mars-account-drawer__link"
					>
						<span><?php echo esc_html( $label ); ?></span>
						<span aria-hidden="true">↗</span>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php else : ?>
			<div class="mars-account-drawer__guest">
				<p><?php esc_html_e( 'Войдите в аккаунт для доступа к профилю, заказам и избранному.', 'mars2' ); ?></p>
				<a href="<?php echo esc_url( $account_url ); ?>" class="mars-btn mars-btn--primary" style="width:100%;justify-content:center;">
					<?php esc_html_e( 'ВОЙТИ / РЕГИСТРАЦИЯ ↗', 'mars2' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</aside>

	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var isLoggedIn  = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
		var wishlistUrl = <?php echo wp_json_encode( esc_url_raw( $wishlist_url ) ); ?>;
		var accountUrl  = <?php echo wp_json_encode( esc_url_raw( $account_url ) ); ?>;
		var drawer      = document.getElementById('mars-account-drawer');
		var overlay     = document.getElementById('mars-account-drawer-overlay');
		var closeBtn    = document.getElementById('mars-account-drawer-close');

		// 1. Кнопка «Избранное» (сердечко) в шапке всегда перебрасывает сразу на страницу /my-account/wishlist/.
		var wishlistTriggers = new Set();
		document.querySelectorAll('header a, .mars-header a, .site-header a').forEach(function (link) {
			var href    = link.getAttribute('href') || '';
			var isHeart = href.indexOf('wishlist') !== -1 || link.querySelector('.mars-icon--heart, .mars-icon--heart-filled') !== null;
			if (isHeart) {
				link.setAttribute('href', wishlistUrl);
				link.setAttribute('data-mars-wishlist-link', '1');
				wishlistTriggers.add(link);
			}
		});

		if (!drawer || !overlay) return;

		function openAccountDrawer() {
			drawer.classList.add('is-open');
			drawer.setAttribute('aria-hidden', 'false');
			overlay.hidden = false;
			document.body.style.overflow = 'hidden';
		}

		function closeAccountDrawer() {
			drawer.classList.remove('is-open');
			drawer.setAttribute('aria-hidden', 'true');
			overlay.hidden = true;
			document.body.style.overflow = '';
		}

		// 2. Клик по иконке личного кабинета в шапке (на ПК и мобильных) открывает гамбургер-дровер ЛК.
		document.querySelectorAll('header a, header button, .mars-header a, .mars-header button, .site-header a, .site-header button').forEach(function (el) {
			if (wishlistTriggers.has(el) || el.hasAttribute('data-mars-wishlist-link')) {
				return;
			}
			var href      = el.getAttribute('href') || '';
			var label     = (el.getAttribute('aria-label') || '') + ' ' + (el.getAttribute('title') || '');
			var isUserBtn = el.querySelector('.mars-icon--user') !== null
				|| (href.indexOf('my-account') !== -1 && href.indexOf('wishlist') === -1)
				|| /кабинет|профиль|аккаунт|account/i.test(label);

			if (isUserBtn) {
				el.addEventListener('click', function (e) {
					if (isLoggedIn) {
						e.preventDefault();
						e.stopPropagation();
						if (drawer.classList.contains('is-open')) {
							closeAccountDrawer();
						} else {
							openAccountDrawer();
						}
					} else if (el.tagName === 'BUTTON' || !href || href === '#') {
						e.preventDefault();
						window.location.href = accountUrl;
					}
				});
			}
		});

		if (closeBtn) closeBtn.addEventListener('click', closeAccountDrawer);
		overlay.addEventListener('click', closeAccountDrawer);
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
				closeAccountDrawer();
			}
		});
	});
	</script>
	<?php
}
add_action( 'wp_footer', 'mars2_render_account_drawer', 99 );

/**
 * Личный кабинет: серверная валидация регистрации (повтор пароля, согласие с офертой и политикой,
 * генерация токена подтверждения email).
 */
function mars2_validate_registration_fields( $username, $email, $validation_errors ) {
	$password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$password_2 = isset( $_POST['password_2'] ) ? (string) wp_unslash( $_POST['password_2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$consent    = isset( $_POST['mars2_legal_consent'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['mars2_legal_consent'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( strlen( $password ) < 8 ) {
		$validation_errors->add( 'mars2_weak_password', __( 'Пароль должен содержать минимум 8 символов.', 'mars2' ) );
	}

	if ( $password !== $password_2 ) {
		$validation_errors->add( 'mars2_password_mismatch', __( 'Пароли не совпадают. Проверьте повтор пароля.', 'mars2' ) );
	}

	if ( ! $consent ) {
		$validation_errors->add( 'mars2_consent_required', __( 'Необходимо согласие с Пользовательским соглашением, Политикой конфиденциальности и Публичной офертой.', 'mars2' ) );
	}

	return $validation_errors;
}
add_filter( 'woocommerce_registration_errors', 'mars2_validate_registration_fields', 10, 3 );

/**
 * Отправка письма со ссылкой подтверждения email после создания аккаунта.
 *
 * @param int $customer_id ID пользователя.
 */
function mars2_send_email_verification_on_register( $customer_id ) {
	$user = get_userdata( $customer_id );
	if ( ! $user ) {
		return;
	}

	$token = wp_generate_password( 32, false );
	update_user_meta( $customer_id, '_mars2_email_verified', '0' );
	update_user_meta( $customer_id, '_mars2_verify_token', $token );
	update_user_meta( $customer_id, '_mars2_legal_consent_date', current_time( 'mysql' ) );

	$verify_url = add_query_arg(
		array(
			'mars2_verify' => $token,
			'uid'          => $customer_id,
		),
		wc_get_page_permalink( 'myaccount' )
	);

	$subject = __( 'MARS² — Подтверждение регистрации', 'mars2' );
	$message = sprintf(
		/* translators: %s: ссылка подтверждения */
		__( "Добро пожаловать в MARS² RE-SELL & ORIGINAL BRAND.\n\nДля подтверждения вашего email перейдите по ссылке:\n%s\n\nЕсли вы не регистрировались на сайте, проигнорируйте это письмо.", 'mars2' ),
		esc_url_raw( $verify_url )
	);

	wp_mail( $user->user_email, $subject, $message );
}
add_action( 'woocommerce_created_customer', 'mars2_send_email_verification_on_register' );

/**
 * Обработка перехода по ссылке подтверждения email в личном кабинете.
 */
function mars2_handle_email_verification_link() {
	if ( empty( $_GET['mars2_verify'] ) || empty( $_GET['uid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$uid          = absint( $_GET['uid'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$token        = sanitize_text_field( wp_unslash( $_GET['mars2_verify'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$stored_token = (string) get_user_meta( $uid, '_mars2_verify_token', true );

	if ( $uid && ! empty( $stored_token ) && hash_equals( $stored_token, $token ) ) {
		update_user_meta( $uid, '_mars2_email_verified', '1' );
		delete_user_meta( $uid, '_mars2_verify_token' );
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Ваш email успешно подтверждён.', 'mars2' ), 'success' );
		}
	} elseif ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( __( 'Ссылка подтверждения недействительна или устарела.', 'mars2' ), 'error' );
	}
}
add_action( 'template_redirect', 'mars2_handle_email_verification_link' );

/**
 * Валидация обязательного согласия с публичной офертой и выбранного ПВЗ при заказе.
 */
function mars2_validate_checkout_fields() {
	$offer_ok = isset( $_POST['mars2_offer_consent'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['mars2_offer_consent'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! $offer_ok ) {
		wc_add_notice( __( 'Для оформления заказа необходимо принять условия Публичной оферты и Пользовательского соглашения.', 'mars2' ), 'error' );
	}

	$mode = isset( $_POST['mars2_delivery_mode'] ) ? sanitize_key( wp_unslash( $_POST['mars2_delivery_mode'] ) ) : 'pickup'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( 'cdek' === $mode ) {
		$pvz  = isset( $_POST['mars2_cdek_pvz_address'] ) ? sanitize_text_field( wp_unslash( $_POST['mars2_cdek_pvz_address'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$addr = isset( $_POST['billing_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $pvz ) && empty( $addr ) ) {
			wc_add_notice( __( 'Выберите пункт выдачи СДЭК на карте или укажите адрес курьерской доставки.', 'mars2' ), 'error' );
		}
	}
}
add_action( 'woocommerce_checkout_process', 'mars2_validate_checkout_fields' );

/**
 * Сохранение данных СДЭК / Самовывоза в мета-данные заказа WooCommerce.
 *
 * @param int $order_id ID заказа.
 */
function mars2_save_checkout_order_meta( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$mode = isset( $_POST['mars2_delivery_mode'] ) ? sanitize_key( wp_unslash( $_POST['mars2_delivery_mode'] ) ) : 'pickup'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$order->update_meta_data( '_mars2_delivery_mode', $mode );

	if ( 'cdek' === $mode ) {
		if ( ! empty( $_POST['mars2_cdek_pvz_code'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$order->update_meta_data( '_mars2_cdek_pvz_code', sanitize_text_field( wp_unslash( $_POST['mars2_cdek_pvz_code'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( ! empty( $_POST['mars2_cdek_pvz_address'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$order->update_meta_data( '_mars2_cdek_pvz_address', sanitize_text_field( wp_unslash( $_POST['mars2_cdek_pvz_address'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( isset( $_POST['mars2_cdek_cost'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$order->update_meta_data( '_mars2_cdek_cost', floatval( $_POST['mars2_cdek_cost'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}

	$order->save();
}
add_action( 'woocommerce_checkout_update_order_meta', 'mars2_save_checkout_order_meta' );

/**
 * Отображение выбранного способа получения (СДЭК ПВЗ / Самовывоз) в админке заказа.
 *
 * @param WC_Order $order Объект заказа.
 */
function mars2_display_admin_order_delivery_meta( $order ) {
	$mode = $order->get_meta( '_mars2_delivery_mode' );
	if ( ! $mode ) {
		return;
	}
	echo '<div class="order_data_column"><h4>' . esc_html__( 'Доставка MARS²', 'mars2' ) . '</h4>';
	if ( 'cdek' === $mode ) {
		echo '<p><strong>' . esc_html__( 'Способ:', 'mars2' ) . '</strong> ' . esc_html__( 'СДЭК', 'mars2' ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Код ПВЗ:', 'mars2' ) . '</strong> ' . esc_html( $order->get_meta( '_mars2_cdek_pvz_code' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Адрес ПВЗ:', 'mars2' ) . '</strong> ' . esc_html( $order->get_meta( '_mars2_cdek_pvz_address' ) ) . '</p>';
	} else {
		echo '<p><strong>' . esc_html__( 'Способ:', 'mars2' ) . '</strong> ' . esc_html__( 'Самовывоз из магазина (0 ₽)', 'mars2' ) . '</p>';
	}
	echo '</div>';
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'mars2_display_admin_order_delivery_meta' );

/**
 * Настройки темы в Customizer (ссылки на карты, СДЭК, соцсети, адрес магазина).
 *
 * @param WP_Customize_Manager $wp_customize Менеджер Customizer.
 */
function mars2_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'mars2_brand_settings',
		array(
			'title'    => __( 'Настройки MARS² (СДЭК и Контакты)', 'mars2' ),
			'priority' => 30,
		)
	);

	$fields = array(
		'mars2_cdek_key'      => array(
			'label'   => __( 'Ключ / ID виджета СДЭК', 'mars2' ),
			'default' => MARS2_CDEK_WIDGET_KEY,
		),
		'mars2_telegram_url'  => array(
			'label'   => __( 'Ссылка Telegram', 'mars2' ),
			'default' => MARS2_TELEGRAM_URL,
		),
		'mars2_vk_url'        => array(
			'label'   => __( 'Ссылка VK', 'mars2' ),
			'default' => MARS2_VK_URL,
		),
		'mars2_store_address' => array(
			'label'   => __( 'Адрес офлайн-магазина', 'mars2' ),
			'default' => __( 'г. Ростов-на-Дону, пр. Будённовский, д. 35', 'mars2' ),
		),
		'mars2_store_hours'   => array(
			'label'   => __( 'Часы работы магазина', 'mars2' ),
			'default' => __( 'Ежедневно с 12:00 до 21:00', 'mars2' ),
		),
		'mars2_contact_phone' => array(
			'label'   => __( 'Телефон', 'mars2' ),
			'default' => '+7 988 517-08-04',
		),
		'mars2_contact_email' => array(
			'label'   => __( 'Email', 'mars2' ),
			'default' => 'Mars.showroom2@gmail.com',
		),
	);

	foreach ( $fields as $key => $cfg ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg['default'],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $cfg['label'],
				'section' => 'mars2_brand_settings',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'mars2_customize_register' );

/**
 * Бизнес-логика Re-Sell: вывод выбора размера внутри формы покупки для простых товаров
 * и сохранение выбранного размера в корзине и заказе WooCommerce.
 */
function mars2_render_simple_product_size_selector() {
	global $product;
	if ( ! is_a( $product, 'WC_Product' ) || $product->is_type( 'variable' ) ) {
		return;
	}

	$product_id = $product->get_id();
	$item_sizes = wc_get_product_terms( $product_id, 'pa_size', array( 'fields' => 'names' ) );
	if ( empty( $item_sizes ) || is_wp_error( $item_sizes ) ) {
		$item_sizes = array( 'ONE SIZE' );
	}
	?>
	<div class="mars-product__size-box">
		<span class="mars-product__size-label"><?php esc_html_e( 'РАЗМЕР / SIZE:', 'mars2' ); ?></span>
		<div class="mars-product__size-list">
			<?php foreach ( $item_sizes as $idx => $s_name ) : ?>
				<label class="mars-filter-size">
					<input type="radio" name="mars2_selected_size" value="<?php echo esc_attr( $s_name ); ?>" <?php checked( 0, $idx ); ?>>
					<span><?php echo esc_html( $s_name ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_before_add_to_cart_button', 'mars2_render_simple_product_size_selector' );

function mars2_save_size_to_cart_item( $cart_item_data, $product_id ) {
	if ( ! empty( $_POST['mars2_selected_size'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$cart_item_data['mars2_size'] = sanitize_text_field( wp_unslash( $_POST['mars2_selected_size'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'mars2_save_size_to_cart_item', 10, 2 );

function mars2_display_size_in_cart_and_order( $item_data, $cart_item ) {
	if ( ! empty( $cart_item['mars2_size'] ) ) {
		$item_data[] = array(
			'key'   => __( 'Размер', 'mars2' ),
			'value' => $cart_item['mars2_size'],
		);
	}
	return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'mars2_display_size_in_cart_and_order', 10, 2 );

function mars2_save_size_to_order_item( $item, $cart_item_key, $values ) {
	if ( ! empty( $values['mars2_size'] ) ) {
		$item->add_meta_data( __( 'Размер', 'mars2' ), $values['mars2_size'], true );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'mars2_save_size_to_order_item', 10, 3 );

/**
 * AJAX: Встроенный живой поиск по товарам (6 позиций: 2 столбика по 3 вещи с пагинацией)
 * и записям влога (по заголовку, содержанию, артикулу, цене, бренду — частичное и полное
 * совпадение слов и цифр).
 */
function mars2_ajax_live_search() {
	check_ajax_referer( 'mars2_ajax_nonce', 'nonce' );

	$raw_query = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
	$paged     = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
	$per_page  = 6;

	if ( '' === trim( $raw_query ) ) {
		wp_send_json_success(
			array(
				'products'           => array(),
				'products_total'     => 0,
				'products_paged'     => 1,
				'products_max_pages' => 0,
				'vlogs'              => array(),
			)
		);
	}

	global $wpdb;
	$like_term   = '%' . $wpdb->esc_like( $raw_query ) . '%';
	$digits_only = preg_replace( '/\s+/u', '', $raw_query );
	$like_digits = '%' . $wpdb->esc_like( $digits_only ) . '%';

	// 1. Поиск подходящих ID товаров по названию, описанию, артикулу (_sku), цене (_price) и таксономиям.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$matched_product_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT p.ID
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key IN ('_sku', '_price', '_regular_price'))
			LEFT JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id)
			LEFT JOIN {$wpdb->term_taxonomy} tt ON (tr.term_taxonomy_id = tt.term_taxonomy_id AND tt.taxonomy IN ('brand', 'product_cat', 'pa_size', 'pa_color'))
			LEFT JOIN {$wpdb->terms} t ON (tt.term_id = t.term_id)
			WHERE p.post_type = 'product'
			  AND p.post_status = 'publish'
			  AND (
				p.post_title LIKE %s
				OR p.post_content LIKE %s
				OR p.post_excerpt LIKE %s
				OR pm.meta_value LIKE %s
				OR REPLACE(pm.meta_value, ' ', '') LIKE %s
				OR t.name LIKE %s
			  )
			ORDER BY p.post_date DESC",
			$like_term,
			$like_term,
			$like_term,
			$like_term,
			$like_digits,
			$like_term
		)
	);

	$matched_product_ids = array_map( 'absint', (array) $matched_product_ids );
	$products_total      = count( $matched_product_ids );
	$products_max_pages  = $products_total > 0 ? (int) ceil( $products_total / $per_page ) : 0;
	$paged               = $products_max_pages > 0 ? min( $paged, $products_max_pages ) : 1;
	$offset              = ( $paged - 1 ) * $per_page;
	$page_ids            = array_slice( $matched_product_ids, $offset, $per_page );

	$products_data = array();
	foreach ( $page_ids as $pid ) {
		$prod = wc_get_product( $pid );
		if ( ! $prod ) {
			continue;
		}
		$brand_terms = get_the_terms( $pid, 'brand' );
		$brand_name  = ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) ? $brand_terms[0]->name : 'MARS²';
		$thumb_url   = wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_thumbnail' );

		$products_data[] = array(
			'id'    => $pid,
			'title' => get_the_title( $pid ),
			'price' => wp_strip_all_tags( $prod->get_price_html() ),
			'sku'   => $prod->get_sku(),
			'brand' => $brand_name,
			'url'   => get_permalink( $pid ),
			'image' => $thumb_url ? $thumb_url : '',
		);
	}

	// 2. Поиск по записям влога (заголовок, содержание, дата — частичное/полное совпадение слов и цифр).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$matched_vlog_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT p.ID
			FROM {$wpdb->posts} p
			WHERE p.post_type = 'post'
			  AND p.post_status = 'publish'
			  AND (
				p.post_title LIKE %s
				OR p.post_content LIKE %s
				OR p.post_excerpt LIKE %s
				OR DATE_FORMAT(p.post_date, '%%d.%%m.%%Y') LIKE %s
			  )
			ORDER BY p.post_date DESC
			LIMIT 6",
			$like_term,
			$like_term,
			$like_term,
			$like_term
		)
	);

	$vlogs_data = array();
	foreach ( array_map( 'absint', (array) $matched_vlog_ids ) as $vid ) {
		$raw_content  = wp_strip_all_tags( get_post_field( 'post_content', $vid ) );
		$snippet      = wp_trim_words( $raw_content, 16, '…' );
		$vlogs_data[] = array(
			'id'      => $vid,
			'title'   => get_the_title( $vid ),
			'date'    => get_the_date( 'd.m.Y', $vid ),
			'excerpt' => $snippet,
			'url'     => get_permalink( $vid ),
		);
	}

	wp_send_json_success(
		array(
			'products'           => $products_data,
			'products_total'     => $products_total,
			'products_paged'     => $paged,
			'products_max_pages' => $products_max_pages,
			'vlogs'              => $vlogs_data,
		)
	);
}
add_action( 'wp_ajax_mars2_live_search', 'mars2_ajax_live_search' );
add_action( 'wp_ajax_nopriv_mars2_live_search', 'mars2_ajax_live_search' );

/**
 * Пул фотографий моделей MARS² для рандомного заполнения главной страницы.
 *
 * @param int $count Количество уникальных фото, которое нужно вернуть.
 * @return string[] Массив URL изображений.
 */
function mars2_get_random_model_photos( $count = 9 ) {
	$pool = array();

	$local_dir = MARS2_DIR . '/assets/images/models';
	if ( is_dir( $local_dir ) ) {
		$files = scandir( $local_dir );
		if ( is_array( $files ) ) {
			foreach ( $files as $file ) {
				if ( preg_match( '/\.(jpe?g|png|webp)$/i', $file ) ) {
					$pool[] = MARS2_URI . '/assets/images/models/' . rawurlencode( $file );
				}
			}
		}
	}

	if ( empty( $pool ) ) {
		$pool = array(
			'https://drive.google.com/thumbnail?id=1LaN9uh5yZezs_lQI1GjHCfto_WpHUXkF&sz=w1600',
			'https://drive.google.com/thumbnail?id=1cCcom3dfytn8CHIbDkbMJjwh0ZHMQzcJ&sz=w1600',
			'https://drive.google.com/thumbnail?id=1b08dAF_FcweYE4xphMlFVtSwzjuUPgaS&sz=w1600',
			'https://drive.google.com/thumbnail?id=1l7WjOYSFf1dFZUL9Si-9JZB8KqcCr8r8&sz=w1600',
			'https://drive.google.com/thumbnail?id=1RvHMsqZjXCPYur9gIOKaWgjybS-QB5er&sz=w1600',
			'https://drive.google.com/thumbnail?id=10WLs0Ef-MKQrkqCR7ObLlSId6kJWMHLy&sz=w1600',
			'https://drive.google.com/thumbnail?id=17aJFZupvSatFWeKcsSo1O0tONXi00bfO&sz=w1600',
			'https://drive.google.com/thumbnail?id=1o4esGZ6G5IXe9Fn2RgKfWbT1Bi5RbqdC&sz=w1600',
			'https://drive.google.com/thumbnail?id=1qF4QVryXYwA66FVUb9m3tG8pHH4Q2WKs&sz=w1600',
			'https://drive.google.com/thumbnail?id=1jfsmub0Gxh50SCRGWz_nkDv7rmwcp7ap&sz=w1600',
			'https://drive.google.com/thumbnail?id=13F4wouYLbfVMqGQqMfgBZy2yIWrO2FhO&sz=w1600',
			'https://drive.google.com/thumbnail?id=1P6GSbSCBpey1CB_dq-mFXi8Sc9E1E_0o&sz=w1600',
			'https://drive.google.com/thumbnail?id=1MsI66VUbf2PZOyUEJ_z6OLCbPjYZ8hkb&sz=w1600',
			'https://drive.google.com/thumbnail?id=1wMwkGA32q6iBzuWTzLE8bx50xuYIzouF&sz=w1600',
			'https://drive.google.com/thumbnail?id=1SVRD2k8yWwF5-ZddNdqfjP5Qi5ENmsSq&sz=w1600',
			'https://drive.google.com/thumbnail?id=1J5l9Mcyl5MyLUvpTkGKb7kElXl730Eva&sz=w1600',
			'https://drive.google.com/thumbnail?id=1mPtPnn4vctiBH8FO-S20FQa-h6MqLE9H&sz=w1600',
			'https://drive.google.com/thumbnail?id=1v9gSjJgLCtIxNrU5cq0dFvG2okKaP6Fv&sz=w1600',
			'https://drive.google.com/thumbnail?id=1Jr-KgfzwrFrlzjwUg6xK9M38Pm9jLquX&sz=w1600',
			'https://drive.google.com/thumbnail?id=1PQeKQDkEE9iuHbEivttIzJIgPGB31DU2&sz=w1600',
			'https://drive.google.com/thumbnail?id=1tL-d-C_daCoJtJZ8wo79DtQdSj9rcoKZ&sz=w1600',
			'https://drive.google.com/thumbnail?id=1FltUI4s8G2MR88cW_bFyLviWvgE_R44i&sz=w1600',
			'https://drive.google.com/thumbnail?id=10OpnvYC99rOdra_XNIZKNcN4zvLLbxeB&sz=w1600',
			'https://drive.google.com/thumbnail?id=16gtiKmLxedb-JJRlV7NrktgOeWS8oG-z&sz=w1600',
			'https://drive.google.com/thumbnail?id=10k8HZ0tnSzCToG1l2rPSNFDfbYiZOElU&sz=w1600',
			'https://drive.google.com/thumbnail?id=1v-SsjRX-5W08PI7H-wSeuLCRyOuC0v1D&sz=w1600',
			'https://drive.google.com/thumbnail?id=11DDhUdVodLX9uVbaHCWM-ppttAnsu0O3&sz=w1600',
			'https://drive.google.com/thumbnail?id=1KrscvvbVCgo8t9cWmIGSkYIuKgeoEpTs&sz=w1600',
			'https://drive.google.com/thumbnail?id=1iZn594CynbuxtOeIydZ1x8R5n5t9ghDd&sz=w1600',
			'https://drive.google.com/thumbnail?id=1y0Vyj1_bHjgUoAzeuT1rpKVbismVDz8L&sz=w1600',
			'https://drive.google.com/thumbnail?id=1aEcbhin99o1JkK4XXrxLgVZNkdr5uZ9i&sz=w1600',
			'https://drive.google.com/thumbnail?id=1Csal3ne6sVaS18dMLutRNVEsCUZ78b3r&sz=w1600',
			'https://drive.google.com/thumbnail?id=18Pq6740_4NB5bZoTKyHBtPreMA_PN2vU&sz=w1600',
			'https://drive.google.com/thumbnail?id=1GAfBEziyPJRIuG14h4kq5a-r4jrf0L0r&sz=w1600',
			'https://drive.google.com/thumbnail?id=1gpkCLUtQc_OcXKEL5QZXuC54tAriVJux&sz=w1600',
			'https://drive.google.com/thumbnail?id=1krRMwpPwld3okQ9baNEuorG3KpRL_S5a&sz=w1600',
			'https://drive.google.com/thumbnail?id=1n2bX_LAtT5rxypDpbAgySerSAyfusfMf&sz=w1600',
			'https://drive.google.com/thumbnail?id=1HbYn8vZGrVbRnIbIgxoX2YabSpH5N3dP&sz=w1600',
			'https://drive.google.com/thumbnail?id=1Nagth71o1---1rL5agtwZMij5kvOwFfg&sz=w1600',
			'https://drive.google.com/thumbnail?id=1dIQ6P7aPYIYY6tXFSdsuChDlrxBiSbk_&sz=w1600',
			'https://drive.google.com/thumbnail?id=1oJ9h561lC2k0jUd4LtpVqzZt4lXfKrGv&sz=w1600',
			'https://drive.google.com/thumbnail?id=1T6x_vVZdZk57Nm8umB3DaIqPWW3cmTfx&sz=w1600',
			'https://drive.google.com/thumbnail?id=1rM26d423zfgQpPk9iBce1dwPmRa5ARML&sz=w1600',
			'https://drive.google.com/thumbnail?id=1tVWuEuFwjebaP6lUlI8qRFnunWVkQSlz&sz=w1600',
			'https://drive.google.com/thumbnail?id=1XPeXbVZ5pjS-t5cROsjzqh1UITyQu_x6&sz=w1600',
			'https://drive.google.com/thumbnail?id=18j6HQl9I0OSZmOFwLwPWfxXsvuxImMnQ&sz=w1600',
			'https://drive.google.com/thumbnail?id=1AoeZ9cyUzJW_6D1-T0gV9SG6ggbozovv&sz=w1600',
			'https://drive.google.com/thumbnail?id=1S-e9j0F4eVLUJFZcvxEMpW4IzT4Z4BM5&sz=w1600',
			'https://drive.google.com/thumbnail?id=17Er2Y-OIzv9_njCIMHj6eTfhQhBlLIy8&sz=w1600',
			'https://drive.google.com/thumbnail?id=16mC2Jv4bsWvPyAz544VMRI9PqeEr614j&sz=w1600',
			'https://drive.google.com/thumbnail?id=1W0yWYBJGkjopjUtpKmsvFnUGbPd4JI9v&sz=w1600',
			'https://drive.google.com/thumbnail?id=15Ijp6WILHQGftuiZ555CgsVnQaoFGKdu&sz=w1600',
			'https://drive.google.com/thumbnail?id=1IGT_Nlr5vFGfupIcyLOEoKEEVLaMRamG&sz=w1600',
			'https://drive.google.com/thumbnail?id=1JyMzvUFptEn0A9lPiSEeQfxup1UnOJ79&sz=w1600',
		);
	}

	shuffle( $pool );

	$result = array();
	$total  = count( $pool );
	if ( 0 === $total ) {
		return $result;
	}

	for ( $i = 0; $i < $count; $i++ ) {
		$result[] = $pool[ $i % $total ];
	}

	return $result;
}

/**
 * Автоматическое создание базовых категорий одежды (включая «Бижутерия») в WooCommerce.
 */
function mars2_seed_default_categories() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	if ( get_option( 'mars2_cats_seeded_v1' ) ) {
		return;
	}

	$default_cats = array(
		'outerwear'   => 'Куртки и верхняя одежда',
		't-shirts'    => 'Футболки и лонгсливы',
		'hoodies'     => 'Худи и свитшоты',
		'pants'       => 'Брюки и джинсы',
		'accessories' => 'Аксессуары и носки',
		'jewelry'     => 'Бижутерия',
	);

	foreach ( $default_cats as $slug => $name ) {
		if ( ! term_exists( $slug, 'product_cat' ) && ! term_exists( $name, 'product_cat' ) ) {
			wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		}
	}

	update_option( 'mars2_cats_seeded_v1', 1 );
}
add_action( 'init', 'mars2_seed_default_categories', 21 );

/**
 * ============================================================================
 * МОДУЛЬ АДМИНИСТРАТОРА MARS² В ЛИЧНОМ КАБИНЕТЕ И СИНХРОНИЗАЦИЯ С МОЙСКЛАД
 * ============================================================================
 */

/**
 * Надёжное получение URL личного кабинета (исключает попадание в index.php).
 */
function mars2_get_account_url() {
	$page_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
	if ( $page_id > 0 && get_post( $page_id ) ) {
		return get_permalink( $page_id );
	}
	$page = get_page_by_path( 'my-account' );
	if ( $page ) {
		update_option( 'woocommerce_myaccount_page_id', $page->ID );
		return get_permalink( $page->ID );
	}
	return wp_login_url();
}

/**
 * Гарантируем наличие страницы /my-account/ и актуальных правил ЧПУ.
 */
function mars2_ensure_myaccount_and_rewrites() {
	$endpoints = array(
		'wishlist',
		'admin-unpublished',
		'admin-add-product',
		'admin-articles',
		'admin-brands',
	);
	foreach ( $endpoints as $ep ) {
		add_rewrite_endpoint( $ep, EP_ROOT | EP_PAGES );
	}

	if ( ! get_option( 'mars2_rewrites_flushed_v4' ) ) {
		$page = get_page_by_path( 'my-account' );
		if ( ! $page ) {
			$new_id = wp_insert_post(
				array(
					'post_title'   => 'Личный кабинет',
					'post_name'    => 'my-account',
					'post_content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->',
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( $new_id && ! is_wp_error( $new_id ) ) {
				update_option( 'woocommerce_myaccount_page_id', $new_id );
			}
		} elseif ( (int) get_option( 'woocommerce_myaccount_page_id' ) !== (int) $page->ID ) {
			update_option( 'woocommerce_myaccount_page_id', $page->ID );
		}
		flush_rewrite_rules();
		update_option( 'mars2_rewrites_flushed_v4', 1 );
	}
}
add_action( 'init', 'mars2_ensure_myaccount_and_rewrites', 20 );

/**
 * Проверка прав администратора магазина.
 */
function mars2_is_shop_admin() {
	return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'administrator' ) );
}

/**
 * Сохранение мета-поля «Состав и характеристики» в стандартной админке WP.
 */
add_action( 'woocommerce_product_options_general_product_data', function () {
	echo '<div class="options_group">';
	woocommerce_wp_textarea_input(
		array(
			'id'    => '_mars2_composition',
			'label' => __( 'Состав и характеристики (MARS²)', 'mars2' ),
		)
	);
	echo '</div>';
} );

add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
	if ( isset( $_POST['_mars2_composition'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $post_id, '_mars2_composition', sanitize_textarea_field( wp_unslash( $_POST['_mars2_composition'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
} );

/**
 * Хелпер: привязка таксономий (бренд, тип/категория, цвет, размер) и полей товара.
 */
function mars2_apply_product_structured_data( $product_id, $data ) {
	if ( ! empty( $data['brand'] ) ) {
		$brand_name = sanitize_text_field( $data['brand'] );
		$term       = term_exists( $brand_name, 'brand' );
		if ( ! $term ) {
			$term = wp_insert_term( $brand_name, 'brand', array( 'slug' => sanitize_title( $brand_name ) ) );
		}
		if ( ! is_wp_error( $term ) ) {
			$tid = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
			wp_set_object_terms( $product_id, array( $tid ), 'brand', false );
		}
	}

	if ( ! empty( $data['category'] ) ) {
		$cat_name = sanitize_text_field( $data['category'] );
		$cat_term = term_exists( $cat_name, 'product_cat' );
		if ( ! $cat_term ) {
			$cat_term = wp_insert_term( $cat_name, 'product_cat', array( 'slug' => sanitize_title( $cat_name ) ) );
		}
		if ( ! is_wp_error( $cat_term ) ) {
			$cid = is_array( $cat_term ) ? (int) $cat_term['term_id'] : (int) $cat_term;
			wp_set_object_terms( $product_id, array( $cid ), 'product_cat', false );
		}
	}

	$attributes = get_post_meta( $product_id, '_product_attributes', true );
	if ( ! is_array( $attributes ) ) {
		$attributes = array();
	}

	foreach ( array( 'pa_color' => 'color', 'pa_size' => 'size' ) as $tax => $key ) {
		if ( ! empty( $data[ $key ] ) && taxonomy_exists( $tax ) ) {
			$val  = sanitize_text_field( $data[ $key ] );
			$term = term_exists( $val, $tax );
			if ( ! $term ) {
				$term = wp_insert_term( $val, $tax, array( 'slug' => sanitize_title( $val ) ) );
			}
			if ( ! is_wp_error( $term ) ) {
				$tid = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
				wp_set_object_terms( $product_id, array( $tid ), $tax, false );
				$attributes[ $tax ] = array(
					'name'         => $tax,
					'value'        => '',
					'position'     => count( $attributes ),
					'is_visible'   => 1,
					'is_variation' => 0,
					'is_taxonomy'  => 1,
				);
			}
		}
	}
	update_post_meta( $product_id, '_product_attributes', $attributes );

	if ( isset( $data['price'] ) && '' !== $data['price'] ) {
		$price = (string) max( 0, floatval( $data['price'] ) );
		update_post_meta( $product_id, '_regular_price', $price );
		update_post_meta( $product_id, '_price', $price );
	}

	if ( isset( $data['quantity'] ) && '' !== $data['quantity'] ) {
		$qty = max( 0, (int) $data['quantity'] );
		update_post_meta( $product_id, '_manage_stock', 'yes' );
		update_post_meta( $product_id, '_stock', $qty );
		update_post_meta( $product_id, '_stock_status', $qty > 0 ? 'instock' : 'outofstock' );
	}

	if ( isset( $data['composition'] ) ) {
		update_post_meta( $product_id, '_mars2_composition', sanitize_textarea_field( $data['composition'] ) );
	}
	if ( isset( $data['care'] ) ) {
		update_post_meta( $product_id, '_mars2_care_instructions', sanitize_textarea_field( $data['care'] ) );
	}
	if ( isset( $data['size_guide'] ) ) {
		update_post_meta( $product_id, '_mars2_size_guide', sanitize_textarea_field( $data['size_guide'] ) );
	}
}

/**
 * Парсер строки товара из МойСклад.
 */
function mars2_parse_moysklad_item_row( $raw_line, $quantity = 0 ) {
	$clean_line = trim( preg_replace( '/\s+/u', ' ', (string) $raw_line ) );
	$parts      = array_map( 'trim', preg_split( '/\s*[,;|]\s*/u', $clean_line ) );
	$parts      = array_values( array_filter( $parts, static function ( $v ) {
		return '' !== $v;
	} ) );

	return array(
		'title'    => $parts[0] ?? $clean_line,
		'brand'    => $parts[1] ?? '',
		'category' => $parts[2] ?? '',
		'color'    => $parts[3] ?? '',
		'size'     => $parts[4] ?? '',
		'quantity' => max( 0, (int) $quantity ),
	);
}

/**
 * Запрос к REST API МойСклад (JSON API 1.2) по Bearer-токену.
 */
function mars2_moysklad_request( $endpoint, $method = 'GET', $body = null ) {
	// Единая точка API: токен берётся из фиксированной серверной конфигурации модуля кабинета.
	if ( function_exists( 'mars2_moysklad_api_request' ) ) {
		return mars2_moysklad_api_request( $endpoint, $method, $body );
	}
	return new WP_Error( 'moysklad_module_missing', __( 'Модуль интеграции МойСклад не подключён.', 'mars2' ) );
}

/**
 * Импорт товаров и остатков из МойСклад.
 */
function mars2_sync_from_moysklad() {
	$assortment = mars2_moysklad_request( 'entity/assortment?limit=1000' );
	if ( is_wp_error( $assortment ) ) {
		return $assortment;
	}

	$rows    = $assortment['rows'] ?? array();
	$created = 0;
	$updated = 0;

	foreach ( $rows as $row ) {
		$type = $row['meta']['type'] ?? '';
		if ( ! in_array( $type, array( 'product', 'variant' ), true ) ) {
			continue;
		}

		$ms_id    = sanitize_text_field( $row['id'] ?? '' );
		$raw_name = (string) ( $row['name'] ?? '' );
		$qty      = isset( $row['quantity'] ) ? (int) round( (float) $row['quantity'] ) : (int) round( (float) ( $row['stock'] ?? 0 ) );
		$sku      = sanitize_text_field( $row['article'] ?? ( $row['code'] ?? '' ) );

		$price_rub = 0;
		if ( ! empty( $row['salePrices'][0]['value'] ) ) {
			$price_rub = round( ( (float) $row['salePrices'][0]['value'] ) / 100 );
		}

		$parsed = mars2_parse_moysklad_item_row( $raw_name, $qty );
		if ( '' === $parsed['title'] ) {
			continue;
		}

		$existing = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_mars2_ms_id',
						'value' => $ms_id,
					),
				),
			)
		);

		if ( ! empty( $existing ) ) {
			$product_id = (int) $existing[0];
			update_post_meta( $product_id, '_manage_stock', 'yes' );
			update_post_meta( $product_id, '_stock', $parsed['quantity'] );
			update_post_meta( $product_id, '_stock_status', $parsed['quantity'] > 0 ? 'instock' : 'outofstock' );
			if ( $price_rub > 0 ) {
				update_post_meta( $product_id, '_regular_price', (string) $price_rub );
				update_post_meta( $product_id, '_price', (string) $price_rub );
			}
			$updated++;
		} else {
			$product_id = wp_insert_post(
				array(
					'post_title'   => $parsed['title'],
					'post_excerpt' => '',
					'post_content' => '',
					'post_status'  => 'draft',
					'post_type'    => 'product',
				)
			);
			if ( $product_id && ! is_wp_error( $product_id ) ) {
				wp_set_object_terms( $product_id, 'simple', 'product_type' );
				update_post_meta( $product_id, '_mars2_ms_id', $ms_id );
				update_post_meta( $product_id, '_mars2_ms_raw_name', $raw_name );
				if ( '' !== $sku ) {
					update_post_meta( $product_id, '_sku', $sku );
				}
				$parsed['price'] = $price_rub;
				mars2_apply_product_structured_data( $product_id, $parsed );
				$created++;
			}
		}
	}

	update_option( 'mars2_moysklad_last_sync', current_time( 'mysql' ) );
	return array(
		'created' => $created,
		'updated' => $updated,
	);
}

/**
 * Обратная синхронизация товара в МойСклад.
 */
function mars2_push_product_to_moysklad( $product_id ) {
	if ( '' === trim( (string) get_option( 'mars2_moysklad_token', '' ) ) ) {
		return;
	}
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return;
	}

	$brands = get_the_terms( $product_id, 'brand' );
	$cats   = get_the_terms( $product_id, 'product_cat' );
	$colors = wc_get_product_terms( $product_id, 'pa_color', array( 'fields' => 'names' ) );
	$sizes  = wc_get_product_terms( $product_id, 'pa_size', array( 'fields' => 'names' ) );

	$formatted_name = implode(
		', ',
		array_filter(
			array(
				$product->get_name(),
				( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : '',
				( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0]->name : '',
				! empty( $colors ) ? $colors[0] : '',
				! empty( $sizes ) ? $sizes[0] : '',
			)
		)
	);

	$payload = array(
		'name'        => $formatted_name,
		'article'     => $product->get_sku() ?: ( 'MARS2-' . $product_id ),
		'description' => wp_strip_all_tags( $product->get_short_description() ),
		'salePrices'  => array(
			array(
				'value' => (float) $product->get_regular_price() * 100,
			),
		),
	);

	$ms_id = get_post_meta( $product_id, '_mars2_ms_id', true );
	if ( $ms_id ) {
		mars2_moysklad_request( 'entity/product/' . rawurlencode( $ms_id ), 'PUT', $payload );
	} else {
		$res = mars2_moysklad_request( 'entity/product', 'POST', $payload );
		if ( ! is_wp_error( $res ) && ! empty( $res['id'] ) ) {
			update_post_meta( $product_id, '_mars2_ms_id', sanitize_text_field( $res['id'] ) );
		}
	}
}

/**
 * Списание остатка в МойСклад при оформлении заказа на сайте.
 */
add_action( 'woocommerce_reduce_order_stock', function ( $order ) {
	if ( '' === trim( (string) get_option( 'mars2_moysklad_token', '' ) ) || ! is_a( $order, 'WC_Order' ) ) {
		return;
	}
	$org  = mars2_moysklad_request( 'entity/organization?limit=1' );
	$stor = mars2_moysklad_request( 'entity/store?limit=1' );
	if ( is_wp_error( $org ) || is_wp_error( $stor ) || empty( $org['rows'][0]['meta'] ) || empty( $stor['rows'][0]['meta'] ) ) {
		return;
	}

	$positions = array();
	foreach ( $order->get_items() as $item ) {
		$pid   = $item->get_product_id();
		$ms_id = get_post_meta( $pid, '_mars2_ms_id', true );
		if ( $ms_id ) {
			$positions[] = array(
				'quantity'   => (float) $item->get_quantity(),
				'assortment' => array(
					'meta' => array(
						'href'      => 'https://api.moysklad.ru/api/remap/1.2/entity/product/' . rawurlencode( $ms_id ),
						'type'      => 'product',
						'mediaType' => 'application/json',
					),
				),
			);
		}
	}

	if ( ! empty( $positions ) ) {
		mars2_moysklad_request(
			'entity/loss',
			'POST',
			array(
				'organization' => array( 'meta' => $org['rows'][0]['meta'] ),
				'store'        => array( 'meta' => $stor['rows'][0]['meta'] ),
				'description'  => 'Продажа на сайте MARS² — Заказ #' . $order->get_order_number(),
				'positions'    => $positions,
			)
		);
	}
} );

/**
 * Загрузка фото или GIF с сохранением анимации GIF.
 */
function mars2_handle_media_upload( $file_key, $post_id = 0 ) {
	if ( empty( $_FILES[ $file_key ]['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$att_id = media_handle_upload( $file_key, $post_id );
	return is_wp_error( $att_id ) ? 0 : (int) $att_id;
}

/**
 * ВКЛАДКА АДМИНА 1: НЕОПУБЛИКОВАННЫЕ ТОВАРЫ
 */
add_action( 'woocommerce_account_admin-unpublished_endpoint', function () {
	if ( ! mars2_is_shop_admin() ) {
		return;
	}

	if ( ! empty( $_POST['mars2_save_unpublished_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mars2_save_unpublished_nonce'] ) ), 'mars2_save_unpublished' ) ) {
		$pid = absint( $_POST['product_id'] ?? 0 );
		if ( $pid && 'product' === get_post_type( $pid ) ) {
			$publish_now = isset( $_POST['publish_now'] );
			wp_update_post(
				array(
					'ID'           => $pid,
					'post_title'   => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
					'post_excerpt' => wp_kses_post( wp_unslash( $_POST['short_desc'] ?? '' ) ),
					'post_content' => wp_kses_post( wp_unslash( $_POST['full_desc'] ?? '' ) ),
					'post_status'  => $publish_now ? 'publish' : 'draft',
				)
			);

			mars2_apply_product_structured_data(
				$pid,
				array(
					'brand'       => wp_unslash( $_POST['brand'] ?? '' ),
					'category'    => wp_unslash( $_POST['category'] ?? '' ),
					'color'       => wp_unslash( $_POST['color'] ?? '' ),
					'size'        => wp_unslash( $_POST['size'] ?? '' ),
					'price'       => wp_unslash( $_POST['price'] ?? '' ),
					'quantity'    => wp_unslash( $_POST['quantity'] ?? '' ),
					'composition' => wp_unslash( $_POST['composition'] ?? '' ),
					'care'        => wp_unslash( $_POST['care'] ?? '' ),
					'size_guide'  => wp_unslash( $_POST['size_guide'] ?? '' ),
				)
			);

			$photo_id = mars2_handle_media_upload( 'product_photo', $pid );
			if ( $photo_id ) {
				set_post_thumbnail( $pid, $photo_id );
			}

			if ( $publish_now ) {
				mars2_push_product_to_moysklad( $pid );
				echo '<div class="mars-notice mars-notice--success">' . esc_html__( 'Товар опубликован на сайте и синхронизирован с МойСклад.', 'mars2' ) . '</div>';
			} else {
				echo '<div class="mars-notice mars-notice--success">' . esc_html__( 'Изменения сохранены в черновике.', 'mars2' ) . '</div>';
			}
		}
	}

	$drafts = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'draft', 'pending' ),
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	echo '<h2 class="mars-section-title" style="margin-bottom:16px;">' . esc_html__( 'НЕОПУБЛИКОВАННЫЕ ТОВАРЫ (МОЙСКЛАД / ОЧЕРЕДЬ ПУБЛИКАЦИИ)', 'mars2' ) . '</h2>';

	if ( ! $drafts->have_posts() ) {
		echo '<p class="mars-empty-state">' . esc_html__( 'Неопубликованных товаров сейчас нет.', 'mars2' ) . '</p>';
		return;
	}

	while ( $drafts->have_posts() ) :
		$drafts->the_post();
		$pid         = get_the_ID();
		$prod        = wc_get_product( $pid );
		$brands      = get_the_terms( $pid, 'brand' );
		$cats        = get_the_terms( $pid, 'product_cat' );
		$colors      = wc_get_product_terms( $pid, 'pa_color', array( 'fields' => 'names' ) );
		$sizes       = wc_get_product_terms( $pid, 'pa_size', array( 'fields' => 'names' ) );
		$brand_val   = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : '';
		$cat_val     = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
		$color_val   = ! empty( $colors ) ? $colors[0] : '';
		$size_val    = ! empty( $sizes ) ? $sizes[0] : '';
		$composition = get_post_meta( $pid, '_mars2_composition', true );
		$care        = get_post_meta( $pid, '_mars2_care_instructions', true );
		$size_guide  = get_post_meta( $pid, '_mars2_size_guide', true );
		?>
		<form method="post" enctype="multipart/form-data" class="mars-form" style="border:1px solid var(--mars-border);padding:16px;margin-bottom:20px;">
			<?php wp_nonce_field( 'mars2_save_unpublished', 'mars2_save_unpublished_nonce' ); ?>
			<input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>">

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'НАЗВАНИЕ ТОВАРА *', 'mars2' ); ?></label>
				<input type="text" name="title" class="mars-form__input" value="<?php echo esc_attr( get_the_title() ); ?>" required>
			</div>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'БРЕНД', 'mars2' ); ?></label>
					<input type="text" name="brand" class="mars-form__input" value="<?php echo esc_attr( $brand_val ); ?>">
				</div>
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'ТИП / КАТЕГОРИЯ', 'mars2' ); ?></label>
					<input type="text" name="category" class="mars-form__input" value="<?php echo esc_attr( $cat_val ); ?>">
				</div>
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'ЦВЕТ', 'mars2' ); ?></label>
					<input type="text" name="color" class="mars-form__input" value="<?php echo esc_attr( $color_val ); ?>">
				</div>
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'РАЗМЕР', 'mars2' ); ?></label>
					<input type="text" name="size" class="mars-form__input" value="<?php echo esc_attr( $size_val ); ?>">
				</div>
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'ЦЕНА (₽)', 'mars2' ); ?></label>
					<input type="number" name="price" class="mars-form__input" value="<?php echo esc_attr( $prod ? $prod->get_regular_price() : '' ); ?>">
				</div>
				<div class="mars-form__row">
					<label class="mars-form__label"><?php esc_html_e( 'КОЛИЧЕСТВО (ШТ.)', 'mars2' ); ?></label>
					<input type="number" name="quantity" class="mars-form__input" value="<?php echo esc_attr( $prod ? (int) $prod->get_stock_quantity() : 1 ); ?>">
				</div>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'ОПИСАНИЕ ПОД НАЗВАНИЕМ И КНОПКОЙ «В ИЗБРАННОЕ»', 'mars2' ); ?></label>
				<textarea name="short_desc" rows="2" class="mars-form__input"><?php echo esc_textarea( get_the_excerpt() ); ?></textarea>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'ПОДРОБНОЕ ОПИСАНИЕ ТОВАРА', 'mars2' ); ?></label>
				<textarea name="full_desc" rows="3" class="mars-form__input"><?php echo esc_textarea( get_the_content() ); ?></textarea>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'СОСТАВ И ХАРАКТЕРИСТИКИ', 'mars2' ); ?></label>
				<textarea name="composition" rows="2" class="mars-form__input"><?php echo esc_textarea( $composition ); ?></textarea>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'УХОДОВЫЕ РЕКОМЕНДАЦИИ', 'mars2' ); ?></label>
				<textarea name="care" rows="2" class="mars-form__input"><?php echo esc_textarea( $care ); ?></textarea>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'КАК ПОДОБРАТЬ РАЗМЕР', 'mars2' ); ?></label>
				<textarea name="size_guide" rows="2" class="mars-form__input"><?php echo esc_textarea( $size_guide ); ?></textarea>
			</div>

			<div class="mars-form__row">
				<label class="mars-form__label"><?php esc_html_e( 'ФОТО ТОВАРА', 'mars2' ); ?></label>
				<input type="file" name="product_photo" accept="image/*">
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px;">
				<button type="submit" name="save_draft" value="1" class="mars-btn mars-btn--outline"><?php esc_html_e( 'СОХРАНИТЬ ЧЕРНОВИК', 'mars2' ); ?></button>
				<button type="submit" name="publish_now" value="1" class="mars-btn mars-btn--primary"><?php esc_html_e( 'ОПУБЛИКОВАТЬ НА САЙТЕ ↗', 'mars2' ); ?></button>
			</div>
		</form>
		<?php
	endwhile;
	wp_reset_postdata();
} );

/**
 * ВКЛАДКА АДМИНА 2: ДОБАВЛЕНИЕ ТОВАРА С САЙТА
 */
add_action( 'woocommerce_account_admin-add-product_endpoint', function () {
	if ( ! mars2_is_shop_admin() ) {
		return;
	}

	if ( ! empty( $_POST['mars2_create_product_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mars2_create_product_nonce'] ) ), 'mars2_create_product' ) ) {
		$status = isset( $_POST['as_draft'] ) ? 'draft' : 'publish';
		$pid    = wp_insert_post(
			array(
				'post_title'   => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
				'post_excerpt' => wp_kses_post( wp_unslash( $_POST['short_desc'] ?? '' ) ),
				'post_content' => wp_kses_post( wp_unslash( $_POST['full_desc'] ?? '' ) ),
				'post_status'  => $status,
				'post_type'    => 'product',
			)
		);

		if ( $pid && ! is_wp_error( $pid ) ) {
			wp_set_object_terms( $pid, 'simple', 'product_type' );
			if ( ! empty( $_POST['sku'] ) ) {
				update_post_meta( $pid, '_sku', sanitize_text_field( wp_unslash( $_POST['sku'] ) ) );
			}
			mars2_apply_product_structured_data(
				$pid,
				array(
					'brand'       => wp_unslash( $_POST['brand'] ?? '' ),
					'category'    => wp_unslash( $_POST['category'] ?? '' ),
					'color'       => wp_unslash( $_POST['color'] ?? '' ),
					'size'        => wp_unslash( $_POST['size'] ?? '' ),
					'price'       => wp_unslash( $_POST['price'] ?? '' ),
					'quantity'    => wp_unslash( $_POST['quantity'] ?? 1 ),
					'composition' => wp_unslash( $_POST['composition'] ?? '' ),
					'care'        => wp_unslash( $_POST['care'] ?? '' ),
					'size_guide'  => wp_unslash( $_POST['size_guide'] ?? '' ),
				)
			);
			$photo_id = mars2_handle_media_upload( 'product_photo', $pid );
			if ( $photo_id ) {
				set_post_thumbnail( $pid, $photo_id );
			}
			mars2_push_product_to_moysklad( $pid );
			echo '<div class="mars-notice mars-notice--success">' . esc_html__( 'Товар успешно создан и передан в МойСклад.', 'mars2' ) . '</div>';
		}
	}
	?>
	<h2 class="mars-section-title" style="margin-bottom:16px;"><?php esc_html_e( 'ДОБАВЛЕНИЕ ТОВАРА ЧЕРЕЗ САЙТ', 'mars2' ); ?></h2>
	<form method="post" enctype="multipart/form-data" class="mars-form">
		<?php wp_nonce_field( 'mars2_create_product', 'mars2_create_product_nonce' ); ?>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'НАЗВАНИЕ *', 'mars2' ); ?></label>
			<input type="text" name="title" class="mars-form__input" required>
		</div>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'БРЕНД', 'mars2' ); ?></label><input type="text" name="brand" class="mars-form__input"></div>
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ТИП ОДЕЖДЫ', 'mars2' ); ?></label><input type="text" name="category" class="mars-form__input"></div>
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ЦВЕТ', 'mars2' ); ?></label><input type="text" name="color" class="mars-form__input"></div>
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'РАЗМЕР', 'mars2' ); ?></label><input type="text" name="size" class="mars-form__input"></div>
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ЦЕНА (₽) *', 'mars2' ); ?></label><input type="number" name="price" class="mars-form__input" required></div>
			<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'КОЛИЧЕСТВО *', 'mars2' ); ?></label><input type="number" name="quantity" value="1" class="mars-form__input" required></div>
		</div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ОПИСАНИЕ ПОД НАЗВАНИЕМ И «В ИЗБРАННОЕ»', 'mars2' ); ?></label><textarea name="short_desc" rows="2" class="mars-form__input"></textarea></div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ПОЛНОЕ ОПИСАНИЕ', 'mars2' ); ?></label><textarea name="full_desc" rows="3" class="mars-form__input"></textarea></div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'СОСТАВ И ХАРАКТЕРИСТИКИ', 'mars2' ); ?></label><textarea name="composition" rows="2" class="mars-form__input"></textarea></div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'УХОДОВЫЕ РЕКОМЕНДАЦИИ', 'mars2' ); ?></label><textarea name="care" rows="2" class="mars-form__input"></textarea></div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'КАК ПОДОБРАТЬ РАЗМЕР', 'mars2' ); ?></label><textarea name="size_guide" rows="2" class="mars-form__input"></textarea></div>
		<div class="mars-form__row"><label class="mars-form__label"><?php esc_html_e( 'ФОТОГРАФИЯ ТОВАРА', 'mars2' ); ?></label><input type="file" name="product_photo" accept="image/*"></div>
		<div style="display:flex;gap:10px;">
			<button type="submit" name="publish_now" value="1" class="mars-btn mars-btn--primary"><?php esc_html_e( 'ОПУБЛИКОВАТЬ ТОВАР ↗', 'mars2' ); ?></button>
			<button type="submit" name="as_draft" value="1" class="mars-btn mars-btn--outline"><?php esc_html_e( 'В НЕОПУБЛИКОВАННЫЕ', 'mars2' ); ?></button>
		</div>
	</form>
	<?php
} );

/**
 * ВКЛАДКА АДМИНА 3: КАСТОМНЫЕ СТАТЬИ С ПРИКРЕПЛЕНИЕМ ФОТО ИЛИ GIF-ФАЙЛОВ
 */
add_action( 'woocommerce_account_admin-articles_endpoint', function () {
	if ( ! mars2_is_shop_admin() ) {
		return;
	}

	if ( ! empty( $_POST['mars2_create_article_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mars2_create_article_nonce'] ) ), 'mars2_create_article' ) ) {
		$journal_cat = get_category_by_slug( 'journal' );
		if ( ! $journal_cat ) {
			$inserted_cat = wp_insert_term( 'Журнал', 'category', array( 'slug' => 'journal' ) );
			$cat_id       = ! is_wp_error( $inserted_cat ) ? (int) $inserted_cat['term_id'] : 1;
		} else {
			$cat_id = (int) $journal_cat->term_id;
		}

		$content = wp_kses_post( wp_unslash( $_POST['article_content'] ?? '' ) );
		$post_id = wp_insert_post(
			array(
				'post_title'    => sanitize_text_field( wp_unslash( $_POST['article_title'] ?? '' ) ),
				'post_content'  => $content,
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_category' => array( $cat_id ),
			)
		);

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			$cover_id = mars2_handle_media_upload( 'article_cover', $post_id );
			if ( $cover_id ) {
				set_post_thumbnail( $post_id, $cover_id );
			}

			$inline_id = mars2_handle_media_upload( 'article_inline_media', $post_id );
			if ( $inline_id ) {
				$media_url       = wp_get_attachment_url( $inline_id );
				$updated_content = $content . "\n\n<figure class=\"mars-article-media\"><img src=\"" . esc_url( $media_url ) . "\" alt=\"\" loading=\"lazy\"></figure>";
				wp_update_post(
					array(
						'ID'           => $post_id,
						'post_content' => $updated_content,
					)
				);
			}

			echo '<div class="mars-notice mars-notice--success">' . esc_html__( 'Статья опубликована в журнале MARS².', 'mars2' ) . '</div>';
		}
	}
	?>
	<h2 class="mars-section-title" style="margin-bottom:16px;"><?php esc_html_e( 'СОЗДАНИЕ КАСТОМНОЙ СТАТЬИ (ФОТО / GIF)', 'mars2' ); ?></h2>
	<form method="post" enctype="multipart/form-data" class="mars-form">
		<?php wp_nonce_field( 'mars2_create_article', 'mars2_create_article_nonce' ); ?>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'ЗАГОЛОВОК СТАТЬИ *', 'mars2' ); ?></label>
			<input type="text" name="article_title" class="mars-form__input" required>
		</div>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'ОБЛОЖКА СТАТЬИ (JPG, PNG, WEBP ИЛИ АНИМИРОВАННЫЙ GIF)', 'mars2' ); ?></label>
			<input type="file" name="article_cover" accept="image/jpeg,image/png,image/webp,image/gif">
		</div>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'ТЕКСТ СТАТЬИ *', 'mars2' ); ?></label>
			<textarea name="article_content" rows="8" class="mars-form__input" required></textarea>
		</div>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'ПРИКРЕПИТЬ ДОПОЛНИТЕЛЬНОЕ ФОТО ИЛИ GIF В СТАТЬЮ', 'mars2' ); ?></label>
			<input type="file" name="article_inline_media" accept="image/jpeg,image/png,image/webp,image/gif">
		</div>
		<button type="submit" class="mars-btn mars-btn--primary"><?php esc_html_e( 'ОПУБЛИКОВАТЬ СТАТЬЮ ↗', 'mars2' ); ?></button>
	</form>
	<?php
} );

/**
 * ВКЛАДКА АДМИНА 4: ДОБАВЛЕНИЕ БРЕНДОВ С САЙТА
 */
add_action( 'woocommerce_account_admin-brands_endpoint', function () {
	if ( ! mars2_is_shop_admin() ) {
		return;
	}

	if ( ! empty( $_POST['mars2_create_brand_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mars2_create_brand_nonce'] ) ), 'mars2_create_brand' ) ) {
		$brand_name = sanitize_text_field( wp_unslash( $_POST['brand_name'] ?? '' ) );
		$brand_desc = sanitize_textarea_field( wp_unslash( $_POST['brand_desc'] ?? '' ) );
		if ( '' !== $brand_name ) {
			$res = wp_insert_term(
				$brand_name,
				'brand',
				array(
					'slug'        => sanitize_title( $brand_name ),
					'description' => $brand_desc,
				)
			);
			if ( ! is_wp_error( $res ) ) {
				echo '<div class="mars-notice mars-notice--success">' . esc_html__( 'Бренд добавлен в индекс A–Z / А–Я.', 'mars2' ) . '</div>';
			} else {
				echo '<div class="mars-notice mars-notice--error">' . esc_html( $res->get_error_message() ) . '</div>';
			}
		}
	}
	?>
	<h2 class="mars-section-title" style="margin-bottom:16px;"><?php esc_html_e( 'ДОБАВЛЕНИЕ БРЕНДА НА САЙТ', 'mars2' ); ?></h2>
	<form method="post" class="mars-form">
		<?php wp_nonce_field( 'mars2_create_brand', 'mars2_create_brand_nonce' ); ?>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'НАЗВАНИЕ БРЕНДА *', 'mars2' ); ?></label>
			<input type="text" name="brand_name" class="mars-form__input" required>
		</div>
		<div class="mars-form__row">
			<label class="mars-form__label"><?php esc_html_e( 'ОПИСАНИЕ БРЕНДА', 'mars2' ); ?></label>
			<textarea name="brand_desc" rows="3" class="mars-form__input"></textarea>
		</div>
		<button type="submit" class="mars-btn mars-btn--primary"><?php esc_html_e( 'ДОБАВИТЬ БРЕНД ↗', 'mars2' ); ?></button>
	</form>
	<?php
} );

/**
 * Жёсткая привязка шаблона page.php для страницы личного кабинета /my-account/.
 */
add_action( 'init', function () {
	$myaccount_id = (int) get_option( 'woocommerce_myaccount_page_id' );
	if ( $myaccount_id > 0 && (int) get_option( 'page_for_posts' ) === $myaccount_id ) {
		update_option( 'page_for_posts', 0 );
	}
}, 25 );

add_filter( 'template_include', function ( $template ) {
	if ( is_page( 'my-account' ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		$page_tpl = get_template_directory() . '/page.php';
		if ( file_exists( $page_tpl ) ) {
			return $page_tpl;
		}
	}
	return $template;
}, 99 );