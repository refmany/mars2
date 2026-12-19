<?php
/**
 * Файл: template-parts/subscribe-block.php
 * Назначение: Акцентный синий блок (#0b2be0) «ПОДПИСКА НА ДРОПЫ» строго по макету:
 * поле email в белой рамке 1px, чекбокс согласия на обработку персональных данных (152-ФЗ)
 * со ссылкой на Политику конфиденциальности, AJAX-отправка с мгновенным откликом.
 * Подключается: В front-page.php в правой колонке нижней сетки.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$privacy_url = home_url( '/privacy-policy/' );
?>

<section class="mars-subscribe" aria-labelledby="mars-subscribe-heading">
	<h2 id="mars-subscribe-heading" class="mars-subscribe__title">
		<?php esc_html_e( 'ПОДПИСКА НА ДРОПЫ', 'mars2' ); ?>
	</h2>

	<form class="mars-subscribe__form" id="mars-subscribe-form" novalidate>
		<div class="mars-subscribe__input-wrap">
			<label for="mars-subscribe-email" class="screen-reader-text">
				<?php esc_html_e( 'Электронная почта', 'mars2' ); ?>
			</label>
			<input
				type="email"
				id="mars-subscribe-email"
				name="email"
				class="mars-subscribe__input"
				placeholder="email"
				required
			/>
			<button type="submit" class="mars-subscribe__submit" aria-label="<?php esc_attr_e( 'Подписаться на дропы', 'mars2' ); ?>">
				↗
			</button>
		</div>

		<label class="mars-subscribe__consent">
			<input type="checkbox" name="consent" value="1" required />
			<span>
				<?php
				printf(
					/* translators: %s: URL политики конфиденциальности */
					wp_kses_post( __( 'Согласен с <a href="%s" target="_blank">политикой персональных данных</a> (152-ФЗ)', 'mars2' ) ),
					esc_url( $privacy_url )
				);
				?>
			</span>
		</label>

		<div class="mars-subscribe__status" id="mars-subscribe-status" aria-live="polite"></div>
	</form>
</section>