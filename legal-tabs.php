<?php
/**
 * Файл: template-parts/legal-tabs.php
 * Назначение: Единая навигационная полоса вкладок между юридическими документами MARS²:
 * «Политика конфиденциальности», «Пользовательское соглашение», «Публичная оферта», «Политика cookie».
 * Подключается: В шаблонах page-legal-privacy.php, page-legal-terms.php, page-legal-offer.php, page-legal-cookies.php.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$active_tab = isset( $args['active'] ) ? (string) $args['active'] : '';

$legal_tabs = array(
	array(
		'slug'  => 'privacy',
		'title' => __( 'Политика конфиденциальности', 'mars2' ),
		'url'   => home_url( '/privacy-policy/' ),
	),
	array(
		'slug'  => 'terms',
		'title' => __( 'Пользовательское соглашение', 'mars2' ),
		'url'   => home_url( '/user-agreement/' ),
	),
	array(
		'slug'  => 'offer',
		'title' => __( 'Публичная оферта', 'mars2' ),
		'url'   => home_url( '/public-offer/' ),
	),
	array(
		'slug'  => 'cookies',
		'title' => __( 'Политика cookie', 'mars2' ),
		'url'   => home_url( '/cookie-policy/' ),
	),
);
?>
<nav class="mars-legal-tabs" aria-label="<?php esc_attr_e( 'Юридические документы MARS²', 'mars2' ); ?>">
	<?php foreach ( $legal_tabs as $tab ) : ?>
		<?php $is_active = ( $active_tab === $tab['slug'] ); ?>
		<a
			href="<?php echo esc_url( $tab['url'] ); ?>"
			class="mars-legal-tabs__link<?php echo $is_active ? ' is-active' : ''; ?>"
			<?php echo $is_active ? 'aria-current="page"' : ''; ?>
		>
			<?php echo esc_html( $tab['title'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>
