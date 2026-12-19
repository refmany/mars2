<?php
/**
 * Файл: template-parts/cookie-banner.php
 * Назначение: Баннер согласия на использование файлов cookie внизу экрана.
 * Сохраняет выбор пользователя в cookie `mars2_cookie_consent` сроком на 180 дней.
 * Подключается: В footer.php перед закрывающим тегом </body>.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! empty( $_COOKIE['mars2_cookie_consent'] ) ) {
	return;
}
?>

<div
	class="mars-cookie-banner"
	id="mars-cookie-banner"
	role="region"
	aria-label="<?php esc_attr_e( 'Уведомление об использовании файлов cookie', 'mars2' ); ?>"
>
	<div class="mars-cookie-banner__text">
		<?php
		printf(
			/* translators: %s: ссылка на политику cookie */
			wp_kses_post( __( 'Мы используем файлы cookie для работы корзины, избранного и персонализации каталога. Продолжая пользоваться сайтом, вы соглашаетесь с <a href="%s">Политикой cookie</a>.', 'mars2' ) ),
			esc_url( home_url( '/cookie-policy/' ) )
		);
		?>
	</div>

	<div class="mars-cookie-banner__actions">
		<button type="button" class="mars-btn mars-btn--primary" id="mars-cookie-accept">
			<?php esc_html_e( 'ПРИНЯТЬ', 'mars2' ); ?>
		</button>
		<button type="button" class="mars-btn mars-btn--outline" id="mars-cookie-decline">
			<?php esc_html_e( 'ТОЛЬКО НЕОБХОДИМЫЕ', 'mars2' ); ?>
		</button>
	</div>
</div>