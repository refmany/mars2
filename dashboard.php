<?php
/**
 * Шаблон корневой страницы личного кабинета (/my-account/) — вкладка «Профиль».
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$current_user = isset($current_user ) && is_a( $current_user, 'WP_User' ) ?$current_user : wp_get_current_user();

wc_get_template(
	'myaccount/form-edit-account.php',
	array(
		'user' => $current_user,
	)
);