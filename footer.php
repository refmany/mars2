<?php
/**
 * Файл: footer.php
 * Назначение: Глобальный подвал сайта MARS². Подключает три колонки навигации/документов/контактов
 * через template-parts/footer-columns.php, строку копирайта «© MARS² 2026» и баннер согласия cookie.
 * Подключается: Во всех шаблонах темы через вызов get_footer().
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main><!-- #main-content -->

<footer class="mars-footer" role="contentinfo">
	<?php get_template_part( 'template-parts/footer-columns' ); ?>

	<div class="mars-footer__bottom">
		<div class="mars-footer__copy">
			<?php esc_html_e( '© MARS² 2026', 'mars2' ); ?>
		</div>
		<div class="mars-footer__system">
			<?php esc_html_e( 'ALL RIGHTS RESERVED // RE-SELL & ORIGINAL BRAND', 'mars2' ); ?>
		</div>
	</div>
</footer>

<?php
// Баннер согласия с использованием cookie.
get_template_part( 'template-parts/cookie-banner' );
?>

<?php wp_footer(); ?>
</body>
</html>