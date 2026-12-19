<?php
/**
 * Файл: template-parts/menu-drawer.php
 * Назначение: Вертикальная выезжающая слева панель навигации на всю высоту экрана (в духе scandalis.ru).
 * Включает вертикальный корешок «МЕНЮ // ▪» под углом 90°, нумерованные вкладки 01–07,
 * закрытие по крестику, клику вне панели и клавише Escape, с фокус-ловушкой и aria-атрибутами.
 * Подключается: В header.php через get_template_part( 'template-parts/menu-drawer' ).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nav_items = mars2_get_nav_items();
?>

<div class="mars-drawer-backdrop" id="mars-drawer-backdrop" hidden></div>

<aside
	class="mars-drawer"
	id="mars-menu-drawer"
	role="dialog"
	aria-modal="true"
	aria-label="<?php esc_attr_e( 'Главное меню сайта', 'mars2' ); ?>"
	hidden
>
	<!-- Вертикальная полоса по правому краю панели с подписью «МЕНЮ», повёрнутой на 90° -->
	<div class="mars-drawer__spine" aria-hidden="true">
		<span class="mars-drawer__spine-label"><?php esc_html_e( 'МЕНЮ // ▪', 'mars2' ); ?></span>
	</div>

	<div class="mars-drawer__inner">
		<div class="mars-drawer__top">
			<span class="mars-drawer__code"><?php esc_html_e( 'NAV // MARS² SYSTEM', 'mars2' ); ?></span>
			<button
				type="button"
				class="mars-drawer__close"
				id="mars-drawer-close"
				aria-label="<?php esc_attr_e( 'Закрыть меню', 'mars2' ); ?>"
			>
				<?php echo mars_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>

		<nav class="mars-drawer__nav" aria-label="<?php esc_attr_e( 'Разделы магазина', 'mars2' ); ?>">
			<ul class="mars-drawer__list">
				<?php foreach ( $nav_items as $item ) : ?>
					<li class="mars-drawer__item<?php echo $item['is_active'] ? ' is-active' : ''; ?>">
						<a
							href="<?php echo esc_url( $item['url'] ); ?>"
							class="mars-drawer__link"
							<?php echo $item['is_active'] ? 'aria-current="page"' : ''; ?>
						>
							<span class="mars-drawer__title"><?php echo esc_html( $item['title'] ); ?></span>
							<span class="mars-drawer__arrow" aria-hidden="true">↗</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="mars-drawer__footer">
			<div class="mars-drawer__socials">
				<!-- ВСТАВИТЬ ССЫЛКУ -->
				<a href="<?php echo esc_url( get_theme_mod( 'mars2_telegram_url', MARS2_TELEGRAM_URL ) ); ?>" class="mars-drawer__social-link" target="_blank" rel="noopener noreferrer">
					<?php echo mars_icon( 'telegram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>TELEGRAM</span>
				</a>
				<!-- ВСТАВИТЬ ССЫЛКУ -->
				<a href="<?php echo esc_url( get_theme_mod( 'mars2_vk_url', MARS2_VK_URL ) ); ?>" class="mars-drawer__social-link" target="_blank" rel="noopener noreferrer">
					<?php echo mars_icon( 'vk' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>VK</span>
				</a>
			</div>
			<p class="mars-drawer__meta"><?php esc_html_e( 'MARS² RE-SELL & ORIGINAL BRAND', 'mars2' ); ?></p>
		</div>
	</div>
</aside>