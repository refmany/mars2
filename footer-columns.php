<?php
/**
 * Файл: template-parts/footer-columns.php
 * Назначение: Три колонки подвала сайта MARS²:
 * - Колонка 1: все вкладки сайта в едином порядке из mars2_get_nav_items()
 * - Колонка 2: заголовок «Юридическая информация» и четыре ссылки:
 *   «Политика конфиденциальности», «Пользовательское соглашение», «Публичная оферта», «Политика cookie»
 * - Колонка 3: «Контакты» — иконки Telegram и VK (с href="ССЫЛКА" и комментарием <!-- ВСТАВИТЬ ССЫЛКУ -->),
 *   иконка письма + email, иконка телефона + +7 988 517-08-04 (tel:+79999999999).
 * Подключается: В footer.php через get_template_part( 'template-parts/footer-columns' ).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nav_items = mars2_get_nav_items();
$phone     = get_theme_mod( 'mars2_contact_phone', '+7 988 517-08-04' );
$email     = get_theme_mod( 'mars2_contact_email', 'Mars.showroom2@gmail.com' );
$tg_url    = get_theme_mod( 'mars2_telegram_url', MARS2_TELEGRAM_URL );
$vk_url    = get_theme_mod( 'mars2_vk_url', MARS2_VK_URL );
?>

<div class="mars-footer__grid">
	<!-- Колонка 1: Навигация сайта (единый порядок вкладок) -->
	<div class="mars-footer__col">
		<h2 class="mars-footer__heading"><?php esc_html_e( 'Навигация', 'mars2' ); ?></h2>
		<ul class="mars-footer__list">
			<?php foreach ( $nav_items as $item ) : ?>
				<li>
					<a href="<?php echo esc_url( $item['url'] ); ?>" class="mars-footer__link">
						<?php echo esc_html( $item['title'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<!-- Колонка 2: Юридическая информация -->
	<div class="mars-footer__col">
		<h2 class="mars-footer__heading"><?php esc_html_e( 'Юридическая информация', 'mars2' ); ?></h2>
		<ul class="mars-footer__list">
			<li>
				<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>" class="mars-footer__link">
					<?php esc_html_e( 'Политика конфиденциальности', 'mars2' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( home_url( '/user-agreement/' ) ); ?>" class="mars-footer__link">
					<?php esc_html_e( 'Пользовательское соглашение', 'mars2' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( home_url( '/public-offer/' ) ); ?>" class="mars-footer__link">
					<?php esc_html_e( 'Публичная оферта', 'mars2' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>" class="mars-footer__link">
					<?php esc_html_e( 'Политика cookie', 'mars2' ); ?>
				</a>
			</li>
		</ul>
	</div>

	<!-- Колонка 3: Контакты -->
	<div class="mars-footer__col">
		<h2 class="mars-footer__heading"><?php esc_html_e( 'Контакты', 'mars2' ); ?></h2>
		<div class="mars-footer__contacts">
			<div class="mars-footer__socials">
				<!-- ВСТАВИТЬ ССЫЛКУ -->
				<a
					href="<?php echo esc_attr( $tg_url ); ?>"
					class="mars-footer__social-btn"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="Telegram"
				>
					<?php echo mars_icon( 'telegram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>TELEGRAM</span>
				</a>

				<!-- ВСТАВИТЬ ССЫЛКУ -->
				<a
					href="<?php echo esc_attr( $vk_url ); ?>"
					class="mars-footer__social-btn"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="VK"
				>
					<?php echo mars_icon( 'vk' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>VK</span>
				</a>
			</div>

			<a href="mailto:<?php echo esc_attr( $email ); ?>" class="mars-footer__contact-row">
				<?php echo mars_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $email ); ?></span>
			</a>

			<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $phone ) ); ?>" class="mars-footer__contact-row">
				<?php echo mars_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $phone ); ?></span>
			</a>
		</div>
	</div>
</div>