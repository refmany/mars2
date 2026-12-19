<?php
/**
 * Файл: woocommerce/myaccount/my-account.php
 * Назначение: Главная обёртка авторизованного личного кабинета WooCommerce (Заказы, Избранное,
 * Адреса, Данные аккаунта, Выход) с уведомлением о статусе подтверждения email,
 * панелью управления администратора и быстрым переходом в «Журнал и обновления».
 * Подключается: Автоматически WooCommerce для авторизованных пользователей на странице /my-account/.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current_user = wp_get_current_user();
$is_verified  = get_user_meta( $current_user->ID, '_mars2_email_verified', true );
$journal_url  = function_exists( 'mars2_get_journal_url' ) ? mars2_get_journal_url() : home_url( '/journal/' );
$is_admin     = function_exists( 'mars2_is_admin_user' ) && mars2_is_admin_user();
?>

<section class="mars-account-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'MEMBER TERMINAL // MARS²', 'mars2' ); ?></span>
			<span><?php echo esc_html( $current_user->user_email ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'ЛИЧНЫЙ КАБИНЕТ / DASHBOARD', 'mars2' ); ?></h1>
	</header>

	<?php if ( '0' === $is_verified ) : ?>
		<div class="mars-notice mars-notice--warning" role="status">
			<?php esc_html_e( 'Ваш email ещё не подтверждён. Проверьте почту и перейдите по ссылке из письма MARS².', 'mars2' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $is_admin ) : ?>
		<div class="mars-section-head" style="background:var(--mars-surface-gray);">
			<span class="mars-section-title"><?php esc_html_e( 'РЕЖИМ АДМИНИСТРАТОРА // УПРАВЛЕНИЕ САЙТОМ', 'mars2' ); ?></span>
			<div style="display:flex;flex-wrap:wrap;gap:8px;">
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="mars-btn mars-btn--primary">
					<?php esc_html_e( '+ ДОБАВИТЬ ТОВАР ↗', 'mars2' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="mars-btn mars-btn--outline">
					<?php esc_html_e( '+ СОЗДАТЬ СТАТЬЮ ↗', 'mars2' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url() ); ?>" class="mars-btn mars-btn--outline">
					<?php esc_html_e( 'АДМИН-ПАНЕЛЬ ↗', 'mars2' ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>

	<div class="mars-section-head">
		<div>
			<strong style="font-size:0.8125rem;text-transform:uppercase;"><?php esc_html_e( 'ЖУРНАЛ И ОБНОВЛЕНИЯ MARS²', 'mars2' ); ?></strong>
			<p style="font-size:0.75rem;color:var(--mars-text-muted);margin-top:4px;">
				<?php esc_html_e( 'Новые дропы, редакционные материалы и обновления архива для авторизованных участников.', 'mars2' ); ?>
			</p>
		</div>
		<a href="<?php echo esc_url( $journal_url ); ?>" class="mars-btn mars-btn--primary">
			<?php esc_html_e( 'ПЕРЕЙТИ В ЖУРНАЛ И ОБНОВЛЕНИЯ ↗', 'mars2' ); ?>
		</a>
	</div>

	<div class="mars-account-grid">
		<aside class="mars-account-sidebar">
			<?php do_action( 'woocommerce_account_navigation' ); ?>
		</aside>

		<div class="mars-account-content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</section>