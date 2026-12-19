<?php
/**
 * Временный роутер для локального предпросмотра темы MARS² без установки WordPress, WooCommerce и MySQL.
 * Запуск из папки темы mars2:
 *   php -S localhost:8000 preview.php
 * (также работает при запуске `php -S localhost:8000` — index.php автоматически подключит preview.php).
 * Откройте в браузере: http://localhost:8000/
 *
 * ВАЖНО: перед переносом темы на боевой WordPress удалите файл preview.php.
 */

// Включаем показ ошибок только в режиме локального предпросмотра, чтобы не было молчаливого белого экрана.
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$uri_path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );

// Отдаём напрямую ТОЛЬКО статические ассеты (CSS, JS, SVG, изображения, шрифты).
// PHP-файлы (например, /preview.php или /index.php) НИКОГДА не пропускаем через return false,
// иначе встроенный сервер PHP отдаст пустой белый экран.
$static_extensions = array( 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'map' );
$requested_ext     = strtolower( pathinfo( $uri_path, PATHINFO_EXTENSION ) );

if ( '' !== $requested_ext && in_array( $requested_ext, $static_extensions, true ) ) {
	$full_static_path = __DIR__ . $uri_path;
	if ( file_exists( $full_static_path ) && ! is_dir( $full_static_path ) ) {
		return false;
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'COOKIEPATH' ) ) {
	define( 'COOKIEPATH', '/' );
}
if ( ! defined( 'COOKIE_DOMAIN' ) ) {
	define( 'COOKIE_DOMAIN', '' );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

// Определяем текущую страницу (поддержка /?page=..., /?s=... и красивых путей /brands/, /cart/ и т.д.).
$current_page = isset( $_GET['page'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $_GET['page'] ) ) : '';
if ( '' === $current_page ) {
	if ( ! empty( $_GET['s'] ) ) {
		$current_page = 'catalog';
	} else {
		$path_trimmed = trim( $uri_path, '/' );
		$path_routes  = array(
			''               => 'home',
			'index.php'      => 'home',
			'preview.php'    => 'home',
			'brands'         => 'brands',
			'new'            => 'new',
			'shop'           => 'catalog',
			'catalog'        => 'catalog',
			'about'          => 'about',
			'contacts'       => 'contacts',
			'offline-shop'   => 'contacts',
			'cart'           => 'cart',
			'checkout'       => 'checkout',
			'my-account'     => 'account',
			'account'        => 'account',
			'privacy-policy' => 'privacy',
			'user-agreement' => 'terms',
			'terms'          => 'terms',
			'public-offer'   => 'offer',
			'cookie-policy'  => 'cookies',
		);
		$current_page = $path_routes[ $path_trimmed ] ?? 'home';
	}
}

// ==============================================================================
// ЭМУЛЯЦИЯ БАЗОВЫХ ФУНКЦИЙ WORDPRESS
// ==============================================================================
function add_action( $hook, $cb, $p = 10, $a = 1 ) {}
function add_filter( $hook, $cb, $p = 10, $a = 1 ) {}
function do_action( $hook, ...$args ) {
	// Автоматически рендерим основные блоки WooCommerce при вызове стандартных хуков.
	if ( 'woocommerce_checkout_billing' === $hook ) {
		woocommerce_checkout_billing();
	} elseif ( 'woocommerce_checkout_shipping' === $hook ) {
		woocommerce_checkout_shipping();
	} elseif ( 'woocommerce_checkout_order_review' === $hook ) {
		woocommerce_checkout_order_review();
	} elseif ( 'woocommerce_account_navigation' === $hook ) {
		woocommerce_account_navigation();
	} elseif ( 'woocommerce_account_content' === $hook ) {
		woocommerce_account_content();
	} elseif ( 'woocommerce_cart_collaterals' === $hook ) {
		woocommerce_cart_collaterals();
	}
}
function apply_filters( $hook, $val, ...$args ) { return $val; }
function load_theme_textdomain( $d, $p = '' ) {}
function add_theme_support( $f, $a = array() ) {}
function register_nav_menus( $l = array() ) {}
function register_taxonomy( $t, $o, $a = array() ) {}
function taxonomy_exists( $t ) { return in_array( $t, array( 'brand', 'pa_size', 'pa_color', 'product_cat' ), true ); }
function term_exists( $term, $taxonomy = '' ) { return null; }
function get_term_meta( $term_id, $key = '', $single = false ) { return ''; }
function post_type_exists( $p ) { return true; }
function add_rewrite_endpoint( $e, $p ) {}
function flush_rewrite_rules() {}

function __( $t, $d = 'default' ) { return $t; }
function _e( $t, $d = 'default' ) { echo $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $t, $d = 'default' ) { return esc_html( $t ); }
function esc_html_e( $t, $d = 'default' ) { echo esc_html( $t ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $t, $d = 'default' ) { return esc_attr( $t ); }
function esc_attr_e( $t, $d = 'default' ) { echo esc_attr( $t ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $u ) { return (string) $u; }
function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function wp_kses_post( $t ) { return (string) $t; }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); }
function wp_trim_words( $t, $n = 20, $m = '…' ) {
	$clean = strip_tags( (string) $t );
	$words = preg_split( '/\s+/u', trim( $clean ) );
	if ( ! is_array( $words ) || count( $words ) <= $n ) {
		return $clean;
	}
	return implode( ' ', array_slice( $words, 0, $n ) ) . $m;
}
function wpautop( $t ) { return '<p>' . nl2br( esc_html( $t ) ) . '</p>'; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $s ) { return filter_var( trim( (string) $s ), FILTER_SANITIZE_EMAIL ); }
function sanitize_title( $s ) { return strtolower( preg_replace( '/[^a-zA-Z0-9_-]+/', '-', trim( (string) $s ) ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_file_name( $s ) { return preg_replace( '/[^a-zA-Z0-9._-]/', '', (string) $s ); }
function absint( $v ) { return abs( (int) $v ); }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function is_ssl() { return false; }
function is_admin() { return false; }
function is_wp_error( $v ) { return false; }
function current_time( $t ) { return date( 'Y-m-d H:i:s' ); }
function wp_json_encode( $d, $o = 0 ) { return json_encode( $d, $o ); }
function wp_parse_args( $a, $d = array() ) { return array_merge( $d, is_array( $a ) ? $a : array() ); }
function checked( $c, $cur = true, $e = true ) { $r = ( $c == $cur ) ? 'checked="checked"' : ''; if ( $e ) echo $r; return $r; }
function selected( $s, $cur = true, $e = true ) { $r = ( $s == $cur ) ? 'selected="selected"' : ''; if ( $e ) echo $r; return $r; }
function wp_mail( $to, $subject, $message, $headers = '' ) { return true; }
function wp_link_pages( $args = array() ) {}
function previous_post_link( $format = '', $link = '' ) {}
function next_post_link( $format = '', $link = '' ) {}
function get_the_archive_title() { return 'ЖУРНАЛ / BLOG'; }
function get_the_archive_description() { return ''; }
function get_post_field( $field, $post_id = 0 ) { return ''; }
function get_userdata( $uid ) { return (object) array( 'ID' => $uid, 'user_email' => 'Mars.showroom2@gmail.com' ); }
function wp_generate_password( $len = 12, $spec = true ) { return bin2hex( random_bytes( max( 4, (int) ( $len / 2 ) ) ) ); }
function update_post_meta( $id, $k, $v ) { return true; }
function wp_set_object_terms( $id, $t, $tax ) { return array(); }
function wp_get_nav_menu_items( $m ) { return array(); }

function get_template_directory() { return __DIR__; }
function get_template_directory_uri() { return ''; }
function get_stylesheet_uri() { return '/style.css'; }
function home_url( $path = '/' ) {
	$map = array(
		'/'                => '/?page=home',
		'/brands/'         => '/?page=brands',
		'/new/'            => '/?page=new',
		'/shop/'           => '/?page=catalog',
		'/about/'          => '/?page=about',
		'/contacts/'       => '/?page=contacts',
		'/offline-shop/'   => '/?page=contacts',
		'/cart/'           => '/?page=cart',
		'/checkout/'       => '/?page=checkout',
		'/privacy-policy/' => '/?page=privacy',
		'/user-agreement/' => '/?page=terms',
		'/public-offer/'   => '/?page=offer',
		'/cookie-policy/'  => '/?page=cookies',
	);
	return $map[ $path ] ?? $path;
}
function admin_url( $p = '' ) { return '/?ajax=1'; }
function add_query_arg( $k, $v = '', $u = '' ) {
	global $current_page;
	if ( is_array( $k ) ) {
		return '/?page=' . $current_page;
	}
	return ( $u ?: '/?page=brands' ) . '&' . urlencode( $k ) . '=' . urlencode( $v );
}
function untrailingslashit( $s ) { return rtrim( (string) $s, '/\\' ); }
function get_nav_menu_locations() { return array(); }
function get_theme_mod( $k, $def = '' ) { return $def; }
function get_option( $k, $def = false ) { return 'woocommerce_enable_myaccount_registration' === $k ? 'yes' : $def; }
function update_option( $k, $v, $a = null ) { return true; }
function is_user_logged_in() { return isset( $_GET['logged_in'] ); }
function get_current_user_id() { return is_user_logged_in() ? 1 : 0; }
function wp_get_current_user() { return (object) array( 'ID' => 1, 'user_email' => 'Mars.showroom2@gmail.com' ); }
function get_user_meta( $u, $k, $s = false ) { return '_mars2_wishlist' === $k ? array( 101, 102 ) : '1'; }
function update_user_meta( $u, $k, $v ) {}
function delete_user_meta( $u, $k ) {}
function wp_login_url() { return '/?page=account'; }
function wp_lostpassword_url() { return '/?page=account#lost'; }
function wp_nonce_field( $a = -1, $n = '_wpnonce' ) { echo '<input type="hidden" name="' . esc_attr( $n ) . '" value="preview_nonce">'; }
function wp_create_nonce( $a = -1 ) { return 'preview_nonce'; }
function wp_verify_nonce( $n, $a = -1 ) { return true; }
function check_ajax_referer( $a, $q = false ) { return true; }
function wp_send_json_success( $d = null ) { header( 'Content-Type: application/json; charset=UTF-8' ); echo json_encode( array( 'success' => true, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }
function wp_send_json_error( $d = null ) { header( 'Content-Type: application/json; charset=UTF-8' ); echo json_encode( array( 'success' => false, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }

// Накопление стилей и скриптов темы для вывода в wp_head() / wp_footer().
$GLOBALS['mars2_styles']  = array();
$GLOBALS['mars2_scripts'] = array();
$GLOBALS['mars2_l10n']    = '';

function wp_enqueue_style( $h, $src = '', $deps = array(), $v = false ) {
	if ( $src ) $GLOBALS['mars2_styles'][ $h ] = $src;
}
function wp_enqueue_script( $h, $src = '', $deps = array(), $v = false, $f = false ) {
	if ( $src ) $GLOBALS['mars2_scripts'][ $h ] = $src;
}
function wp_localize_script( $h, $obj, $data ) {
	$GLOBALS['mars2_l10n'] .= '<script>window.' . $obj . ' = ' . json_encode( $data, JSON_UNESCAPED_UNICODE ) . ';</script>' . "\n";
}
function wp_head() {
	echo '<title>MARS² RE-SELL &amp; ORIGINAL BRAND</title>' . "\n";
	foreach ( $GLOBALS['mars2_styles'] as $src ) {
		echo '<link rel="stylesheet" href="' . esc_attr( $src ) . '">' . "\n";
	}
}
function wp_footer() {
	echo $GLOBALS['mars2_l10n'];
	foreach ( $GLOBALS['mars2_scripts'] as $src ) {
		echo '<script src="' . esc_attr( $src ) . '"></script>' . "\n";
	}
}
function wp_body_open() {}
function language_attributes() { echo 'lang="ru"'; }
function bloginfo( $k ) { echo 'charset' === $k ? 'UTF-8' : 'MARS²'; }
function body_class( $c = '' ) { echo 'class="mars2-preview ' . esc_attr( $c ) . '"'; }
function post_class( $c = '' ) { echo 'class="' . esc_attr( $c ) . '"'; }
function get_search_query() { return isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : ''; }
function get_query_var( $k, $d = 1 ) { return $d; }
function get_queried_object() {
	$slug = isset( $_GET['slug'] ) ? sanitize_title( $_GET['slug'] ) : 'aether-lab';
	return (object) array( 'term_id' => 1, 'name' => strtoupper( str_replace( '-', ' ', $slug ) ), 'slug' => $slug );
}

function is_front_page() { global $current_page; return 'home' === $current_page; }
function is_home() { return false; }
function is_page( $p = '' ) {
	global $current_page;
	if ( is_array( $p ) ) {
		return in_array( $current_page, $p, true );
	}
	return $current_page === $p;
}
function is_page_template( $t = '' ) {
	global $current_page;
	if ( 'page-brands.php' === $t ) return 'brands' === $current_page;
	if ( 'page-new.php' === $t ) return 'new' === $current_page;
	return false;
}
function is_tax( $t = '' ) { global $current_page; return 'brand' === $current_page; }
function is_search() { return ! empty( $_GET['s'] ); }
function is_shop() { global $current_page; return 'catalog' === $current_page; }
function is_product_taxonomy() { return false; }
function is_product_category() { return false; }
function is_product() { global $current_page; return 'product' === $current_page; }
function is_account_page() { global $current_page; return 'account' === $current_page; }
function is_checkout() { global $current_page; return 'checkout' === $current_page; }
function is_cart() { global $current_page; return 'cart' === $current_page; }
function single_cat_title() { echo 'OUTERWEAR'; }
function single_post_title() { echo 'MARS²'; }

// ==============================================================================
// МОК-КЛАССЫ WOOCOMMERCE (WC_Product, WC_Checkout, WC())
// ==============================================================================
class WC_Product {
	public $id;
	public $title;
	public $price;
	public $brand;
	public $desc;
	public function __construct( $id, $title, $price, $brand = 'MARS²', $desc = '' ) {
		$this->id    = $id;
		$this->title = $title;
		$this->price = $price;
		$this->brand = $brand;
		$this->desc  = $desc ?: 'Лимитированная позиция из дропа MARS² 2026. Плотный хлопок 480 г/м², индустриальная графика.';
	}
	public function exists() { return true; }
	public function get_id() { return $this->id; }
	public function get_name() { return $this->title; }
	public function get_price_html() { return number_format( $this->price, 0, '', ' ' ) . ' ₽'; }
	public function get_image_id() { return 0; }
	public function get_gallery_image_ids() { return array(); }
	public function get_sku() { return 'MARS2-' . $this->id; }
	public function get_short_description() { return $this->desc; }
	public function get_image( $s = '' ) { return '<div style="padding:20px;text-align:center;font-size:11px;">MARS² ITEM</div>'; }
	public function is_type( $t ) { return 'simple' === $t; }
	public function is_purchasable() { return true; }
	public function is_in_stock() { return true; }
	public function is_visible() { return true; }
	public function is_sold_individually() { return false; }
	public function get_max_purchase_quantity() { return 10; }
	public function get_permalink( $item = null ) { return '/?page=product&id=' . $this->id; }
}

class WC_Checkout_Mock {
	public function is_registration_enabled() { return true; }
	public function is_registration_required() { return false; }
	public function get_checkout_fields() { return array( 'billing' => array() ); }
}

$GLOBALS['mars2_demo_products'] = array(
	101 => new WC_Product( 101, 'MARS² UTILITY T-SHIRT', 4800, 'MARS²', 'Базовая футболка MARS² из плотного хлопка 480 г/м².' ),
	102 => new WC_Product( 102, 'VOLCHOK HEAVY GRAPHIC T-SHIRT', 5400, 'VOLCHOK', 'Графический принт, свободный силуэт 2026.' ),
	103 => new WC_Product( 103, 'FANTOMAZ ARCHIVE L/S', 6200, 'FANTOMAZ', 'Лонгслив с принтом на рукавах, 100% хлопок.' ),
	104 => new WC_Product( 104, 'PROTOCOL.DETROIT TECH SHELL JACKET', 14900, 'PROTOCOL.DETROIT', 'Зимняя мембранная куртка с проклеенными швами и утяжками.' ),
	105 => new WC_Product( 105, 'MATSUMURA CARGO PANTS', 9800, 'MATSUMURA', 'Широкие карго-брюки из рипстопа с накладными карманами.' ),
	106 => new WC_Product( 106, 'MOLOKOSTORE HEAVY HOODIE', 8900, 'MOLOKOSTORE', 'Худи оверсайз 520 г/м² с металлической фурнитурой.' ),
	107 => new WC_Product( 107, 'FUCK YOU WATCHING BOMBER', 18500, 'FUCK YOU WATCHING', 'Архивный зимний нейлоновый бомбер из лимитированной коллекции.' ),
	108 => new WC_Product( 108, 'A.SOUL DISTRESSED DENIM', 11200, 'A.soul', 'Джинсы прямого кроя с выразительной конструкцией.' ),
	109 => new WC_Product( 109, 'ZRD TACTICAL VEST', 7600, 'ZRD', 'Утилитарный разгрузочный жилет с карманами.' ),
	110 => new WC_Product( 110, 'KUL’TURA OVERSIZE CREWNECK', 7900, 'KUL’TURA', 'Плотный свитшот со спущенным плечом и вышивкой.' ),
);

$GLOBALS['mars2_demo_vlogs'] = array(
	array(
		'id'      => 201,
		'title'   => 'АРХИВ ТЕХНОЛОГИЧНОГО РЕСЕЙЛА 2026',
		'date'    => '10.11.2026',
		'content' => 'Обзор редких айтемов сезона 2026: мембранные куртки AETHER LAB, архивный деним и проверка подлинности в шоуруме MARS².',
		'url'     => '/?page=about',
	),
	array(
		'id'      => 202,
		'title'   => 'КАК МЫ СОЗДАВАЛИ КАПСУЛУ MARS² UTILITY',
		'date'    => '04.11.2026',
		'content' => 'Разбор лекал, плотного футера 480 г/м² и трафаретной печати для базовой футболки MARS² UTILITY T-SHIRT (артикул 101).',
		'url'     => '/?page=about',
	),
	array(
		'id'      => 203,
		'title'   => 'ГИД ПО УХОДУ ЗА ТЯЖЁЛЫМ ТРИКОТАЖЕМ И МЕМБРАНОЙ',
		'date'    => '28.10.2026',
		'content' => 'Рекомендации по стирке при 30 градусах, сохранению принтов и защите водоотталкивающих покрытий верхней одежды.',
		'url'     => '/?page=about',
	),
);

function wc_get_product( $id ) {
	return $GLOBALS['mars2_demo_products'][ $id ] ?? $GLOBALS['mars2_demo_products'][101];
}
function wc_get_order( $id ) { return null; }
function wc_add_notice( $msg, $type = 'success' ) {}
function wc_get_page_permalink( $p ) { return 'myaccount' === $p ? '/?page=account' : '/?page=catalog'; }
function wc_get_account_endpoint_url( $e ) { return '/?page=account&logged_in=1'; }
function wc_get_cart_url() { return '/?page=cart'; }
function wc_get_checkout_url() { return '/?page=checkout'; }
function wc_get_cart_remove_url( $k ) { return '#remove'; }
function wc_get_product_terms( $id, $tax, $args = array() ) { return array( 'S', 'M', 'L', 'XL' ); }
function wc_product_class( $c = '', $p = null ) { echo 'class="' . esc_attr( $c ) . '"'; }
function wc_coupons_enabled() { return true; }
function wc_get_formatted_cart_item_data( $i ) { return 'Размер: L'; }
function woocommerce_quantity_input( $a ) { return '<input type="number" class="qty" value="1" min="1">'; }
function woocommerce_wp_textarea_input( $a ) {}
function woocommerce_breadcrumb() { echo '<a href="/?page=home">ГЛАВНАЯ</a> / <a href="/?page=catalog">КАТАЛОГ</a> / ' . esc_html( get_the_title() ); }
function woocommerce_template_single_add_to_cart() {
	$pid = get_the_ID();
	echo '<form class="cart">';
	if ( function_exists( 'mars2_render_simple_product_size_selector' ) ) {
		mars2_render_simple_product_size_selector();
	}
	echo '<div class="quantity"><input type="number" class="qty" value="1" min="1"></div><button type="button" class="single_add_to_cart_button js-mars-quick-add" data-product-id="' . esc_attr( $pid ) . '">В корзину</button></form>';
}
function woocommerce_checkout_billing() {
	echo '<p class="form-row"><label>Имя и фамилия *</label><input type="text" class="input-text" placeholder="Иван Иванов"></p>';
	echo '<p class="form-row"><label>Телефон *</label><input type="tel" class="input-text" placeholder="+7 988 517-08-04"></p>';
	echo '<p class="form-row"><label>Email *</label><input type="email" class="input-text" placeholder="client@example.ru"></p>';
}
function woocommerce_checkout_shipping() {}
function woocommerce_checkout_order_review() {
	echo '<table class="woocommerce-checkout-review-order-table"><tbody><tr><th>MARS² UTILITY T-SHIRT × 1</th><td class="product-total">4 800 ₽</td></tr></tbody><tfoot><tr class="order-total"><th>ИТОГО</th><td>4 800 ₽</td></tr></tfoot></table>';
	echo '<button type="submit" id="place_order">ПОДТВЕРДИТЬ И ОПЛАТИТЬ ↗</button>';
}
function woocommerce_account_navigation() {
	echo '<nav class="woocommerce-MyAccount-navigation"><ul><li class="woocommerce-MyAccount-navigation-link is-active"><a href="/?page=account&logged_in=1">Заказы</a></li><li class="woocommerce-MyAccount-navigation-link"><a href="/?page=account&logged_in=1">Избранное</a></li><li class="woocommerce-MyAccount-navigation-link"><a href="/?page=account">Выйти</a></li></ul></nav>';
}
function woocommerce_account_content() {
	echo '<p>Добро пожаловать в личный кабинет MARS². Активных заказов пока нет.</p>';
}
function woocommerce_cart_collaterals() {
	echo '<div class="cart_totals"><h2>ИТОГ КОРЗИНЫ</h2><table class="shop_table"><tr><th>Подытог</th><td>4 800 ₽</td></tr></table><a href="/?page=checkout" class="checkout-button">ПЕРЕЙТИ К ОФОРМЛЕНИЮ ↗</a></div>';
}
function WC() {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new class {
			public $cart;
			private $checkout_obj;
			public function __construct() {
				$this->checkout_obj = new WC_Checkout_Mock();
				$this->cart         = new class {
					public function get_cart_contents_count() { return 1; }
					public function add_to_cart( $id, $q ) { return true; }
					public function get_cart() {
						return array(
							'item1' => array(
								'data'       => $GLOBALS['mars2_demo_products'][101],
								'product_id' => 101,
								'quantity'   => 1,
							),
						);
					}
					public function get_product_price( $p ) { return $p->get_price_html(); }
					public function get_product_subtotal( $p, $q ) { return $p->get_price_html(); }
				};
			}
			public function checkout() { return $this->checkout_obj; }
		};
	}
	return $instance;
}

// Мок WP_Query для товаров и статей.
class WP_Query {
	public $posts = array();
	public $found_posts = 4;
	public $max_num_pages = 1;
	private $idx = -1;
	public function __construct( $args = array() ) {
		if ( isset( $args['post_type'] ) && 'post' === $args['post_type'] ) {
			$this->posts = array_map(
				function ( $v ) {
					return (object) array(
						'ID'           => $v['id'],
						'post_title'   => $v['title'],
						'post_date'    => $v['date'],
						'post_content' => $v['content'],
					);
				},
				$GLOBALS['mars2_demo_vlogs']
			);
			$this->found_posts = count( $this->posts );
		} else {
			$limit  = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 40;
			$offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
			$all    = array_values( $GLOBALS['mars2_demo_products'] );
			$this->posts       = array_slice( $all, $offset, $limit );
			$this->found_posts = count( $this->posts );
		}
	}
	public function have_posts() { return ( $this->idx + 1 ) < count( $this->posts ); }
	public function the_post() {
		$this->idx++;
		$current = $this->posts[ $this->idx ];
		if ( $current instanceof WC_Product ) {
			$GLOBALS['product'] = $current;
			$GLOBALS['post']    = (object) array( 'ID' => $current->id, 'post_title' => $current->title );
		} else {
			$GLOBALS['post'] = $current;
		}
	}
}
function have_posts() {
	if ( ! isset( $GLOBALS['main_q'] ) ) {
		$GLOBALS['main_q'] = new WP_Query();
		if ( is_product() && ! empty( $_GET['id'] ) ) {
			$GLOBALS['main_q']->posts = array( wc_get_product( absint( $_GET['id'] ) ) );
		}
	}
	return $GLOBALS['main_q']->have_posts();
}
function the_post() { $GLOBALS['main_q']->the_post(); }
function wp_reset_postdata() {}
function get_the_ID() { return $GLOBALS['post']->ID ?? 101; }
function the_ID() { echo get_the_ID(); }
function get_the_title( $id = 0 ) {
	if ( $id && isset( $GLOBALS['mars2_demo_products'][ $id ] ) ) {
		return $GLOBALS['mars2_demo_products'][ $id ]->title;
	}
	return $GLOBALS['post']->post_title ?? 'MARS² UTILITY T-SHIRT';
}
function the_title() { echo esc_html( get_the_title() ); }
function the_title_attribute() { echo esc_attr( get_the_title() ); }
function get_permalink( $id = 0 ) { return '/?page=product&id=' . ( $id ?: get_the_ID() ); }
function the_permalink() { echo esc_url( get_permalink() ); }
function get_the_content() {
	global $current_page;
	if ( in_array( $current_page, array( 'privacy', 'terms', 'offer', 'cookies' ), true ) ) {
		return '';
	}
	return $GLOBALS['post']->post_content ?? 'Плотный футер диагонального плетения, свободный крой, трафаретная печать MARS².';
}
function the_content() { echo '<p>' . esc_html( get_the_content() ) . '</p>'; }
function get_the_excerpt() { return $GLOBALS['post']->post_content ?? 'Обзор ключевых айтемов сезона и особенности работы с архивными материалами.'; }
function get_the_date( $f = 'd.m.Y', $id = null ) { return $GLOBALS['post']->post_date ?? '17.11.2026'; }
function has_post_thumbnail() { return false; }
function the_post_thumbnail( $s = '', $a = array() ) {}
function wp_get_attachment_image_url( $id, $s = '' ) { return ''; }
function get_post_meta( $id, $k, $s = false ) { return ''; }
function get_terms( $args = array() ) {
	$tax = $args['taxonomy'] ?? '';
	if ( 'brand' === $tax ) {
		$names = array(
			'A.soul',
			'FANTOMAZ',
			'FUCK YOU WATCHING',
			'KUL’TURA',
			'MARS²',
			'MATSUMURA',
			'MOLOKOSTORE',
			'PROTOCOL.DETROIT',
			'VOLCHOK',
			'ZRD',
		);
		$out = array();
		foreach ( $names as $i => $n ) {
			$out[] = (object) array(
				'term_id' => $i + 1,
				'name'    => $n,
				'slug'    => sanitize_title( $n ),
				'count'   => 3,
			);
		}
		return $out;
	}
	return array();
}
function get_the_terms( $id, $tax ) { return get_terms( array( 'taxonomy' => $tax ) ); }
function get_term_link( $t ) { return '/?page=brand&slug=' . ( $t->slug ?? 'aether-lab' ); }
function term_description( $id, $t ) { return 'Архивные и актуальные позиции бренда в селекции MARS².'; }
function get_category_by_slug( $s ) { return null; }
function get_category_link( $id ) { return '/?page=about'; }
function paginate_links( $a = array() ) { return ''; }

function get_template_part( $slug, $name = null, $args = array() ) {
	$file = __DIR__ . '/' . $slug . ( $name ? '-' . $name : '' ) . '.php';
	if ( file_exists( $file ) ) {
		require $file;
	}
}
function get_header( $n = '' ) { require __DIR__ . '/header.php'; }
function get_footer( $n = '' ) { require __DIR__ . '/footer.php'; }

// Подключаем реальный functions.php темы и запускаем регистрацию стилей/скриптов.
require_once __DIR__ . '/functions.php';
mars2_enqueue_assets();

// Эмуляция AJAX-запросов (корзина, избранное, подписка, фильтрация каталога, живой поиск).
if ( isset( $_GET['ajax'] ) ) {
	$action = $_POST['action'] ?? '';
	if ( 'mars2_add_to_cart' === $action ) {
		wp_send_json_success( array( 'cart_count' => 2, 'message' => 'Добавлено в корзину' ) );
	}
	if ( 'mars2_toggle_wishlist' === $action ) {
		wp_send_json_success( array( 'added' => true, 'count' => 3 ) );
	}
	if ( 'mars2_subscribe_drop' === $action ) {
		wp_send_json_success( array( 'message' => 'ПОДПИСКА ОФОРМЛЕНА (DEMO).' ) );
	}
	if ( 'mars2_load_products' === $action ) {
		ob_start();
		foreach ( $GLOBALS['mars2_demo_products'] as $prod ) {
			$GLOBALS['product'] = $prod;
			get_template_part( 'template-parts/product-card' );
		}
		wp_send_json_success(
			array(
				'html'        => ob_get_clean(),
				'found_posts' => count( $GLOBALS['mars2_demo_products'] ),
				'max_pages'   => 1,
				'paged'       => 1,
				'has_more'    => false,
			)
		);
	}
	if ( 'mars2_live_search' === $action ) {
		$q     = trim( (string) ( $_POST['q'] ?? '' ) );
		$paged = max( 1, (int) ( $_POST['paged'] ?? 1 ) );
		$q_low = mb_strtolower( $q, 'UTF-8' );
		$q_num = preg_replace( '/\s+/u', '', $q_low );

		$matched_prods = array();
		foreach ( $GLOBALS['mars2_demo_products'] as $prod ) {
			$haystack = mb_strtolower( $prod->title . ' ' . $prod->brand . ' ' . $prod->get_sku() . ' ' . $prod->price . ' ' . $prod->desc, 'UTF-8' );
			if ( '' !== $q_low && ( false !== strpos( $haystack, $q_low ) || ( '' !== $q_num && false !== strpos( str_replace( ' ', '', $haystack ), $q_num ) ) ) ) {
				$matched_prods[] = array(
					'id'    => $prod->id,
					'title' => $prod->title,
					'price' => $prod->get_price_html(),
					'sku'   => $prod->get_sku(),
					'brand' => $prod->brand,
					'url'   => $prod->get_permalink(),
					'image' => '',
				);
			}
		}

		$per_page  = 6;
		$total     = count( $matched_prods );
		$max_pages = $total > 0 ? (int) ceil( $total / $per_page ) : 0;
		$paged     = $max_pages > 0 ? min( $paged, $max_pages ) : 1;
		$slice     = array_slice( $matched_prods, ( $paged - 1 ) * $per_page, $per_page );

		$matched_vlogs = array();
		foreach ( $GLOBALS['mars2_demo_vlogs'] as $vlog ) {
			$vhay = mb_strtolower( $vlog['title'] . ' ' . $vlog['content'] . ' ' . $vlog['date'], 'UTF-8' );
			if ( '' !== $q_low && false !== strpos( $vhay, $q_low ) ) {
				$matched_vlogs[] = array(
					'id'      => $vlog['id'],
					'title'   => $vlog['title'],
					'date'    => $vlog['date'],
					'excerpt' => wp_trim_words( $vlog['content'], 16, '…' ),
					'url'     => $vlog['url'],
				);
			}
		}

		wp_send_json_success(
			array(
				'products'           => $slice,
				'products_total'     => $total,
				'products_paged'     => $paged,
				'products_max_pages' => $max_pages,
				'vlogs'              => $matched_vlogs,
			)
		);
	}
}

// Маршрутизация страниц для предпросмотра.
$routes = array(
	'home'     => '/front-page.php',
	'brands'   => '/page-brands.php',
	'brand'    => '/taxonomy-brand.php',
	'new'      => '/page-new.php',
	'catalog'  => '/woocommerce/archive-product.php',
	'product'  => '/woocommerce/single-product.php',
	'about'    => '/page-about.php',
	'contacts' => '/page-contacts.php',
	'shop'     => '/page-contacts.php',
	'privacy'  => '/page-legal-privacy.php',
	'terms'    => '/page-legal-terms.php',
	'offer'    => '/page-legal-offer.php',
	'cookies'  => '/page-legal-cookies.php',
	'cart'     => '/woocommerce/cart/cart.php',
	'checkout' => '/woocommerce/checkout/form-checkout.php',
	'account'  => '/woocommerce/myaccount/form-login.php',
);

if ( 'account' === $current_page && is_user_logged_in() ) {
	$routes['account'] = '/woocommerce/myaccount/my-account.php';
}

// Подготавливаем $checkout для шаблона оформления заказа.
$checkout = WC()->checkout();

// Для шаблонов WooCommerce (cart, checkout, myaccount), которые не вызывают get_header() внутри себя.
$standalone_wc = in_array( $current_page, array( 'cart', 'checkout', 'account' ), true );
if ( $standalone_wc ) {
	get_header();
}

require __DIR__ . ( $routes[ $current_page ] ?? '/front-page.php' );

if ( $standalone_wc ) {
	get_footer();
}
