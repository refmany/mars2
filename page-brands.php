<?php
/**
 * Template Name: Бренды (MARS²)
 * Файл: page-brands.php
 * Назначение: Страница всех брендов таксономии `brand`. Выводит вертикальную алфавитную навигацию
 * A–Z / А–Я слева (с плавным якорным скроллом и подсветкой активной буквы) и сгруппированный
 * по буквам список брендов справа, где каждый бренд ведёт на архив /brand/{slug}.
 * Подключается: Выбирается как шаблон страницы «Бренды» в админке WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<section class="mars-page mars-brands-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'BRAND DIRECTORY', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'CURATED ARCHIVE & ORIGINAL LABELS', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'БРЕНДЫ / BRANDS', 'mars2' ); ?></h1>
	</header>

	<?php
	// Подключаем полную версию алфавитного каталога брендов (compact => false).
	get_template_part(
		'template-parts/brand-index',
		null,
		array(
			'compact' => false,
		)
	);
	?>
</section>

<?php
get_footer();