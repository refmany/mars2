<?php
/**
 * Шаблон вкладки «Профиль» (Account Details) в стилистике MARS².
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

$user_id = get_current_user_id();
$phone   = get_user_meta( $user_id, 'billing_phone', true );

do_action( 'woocommerce_before_edit_account_form' );
?>

<div class="mars-account-section mars-account-profile">
	<div class="mars-account-section__head">
		<h2 class="mars-account-section__title"><?php esc_html_e( 'ПРОФИЛЬ', 'mars2' ); ?></h2>
		<span class="mars-account-section__sub">ID // #<?php echo esc_html( $user_id ); ?></span>
	</div>

	<form class="woocommerce-EditAccountForm edit-account mars-form" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
		<?php do_action( 'woocommerce_edit_account_form_start' ); ?>

		<div class="mars-profile-grid">
			<!-- Левая колонка: Личные данные -->
			<div class="mars-profile-grid__col">
				<div class="mars-profile-grid__group-title"><?php esc_html_e( 'ЛИЧНЫЕ ДАННЫЕ', 'mars2' ); ?></div>

				<div class="mars-form__row">
					<label for="account_first_name" class="mars-form__label"><?php esc_html_e( 'ИМЯ *', 'mars2' ); ?></label>
					<input type="text" class="mars-form__input" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" required />
				</div>

				<div class="mars-form__row">
					<label for="account_last_name" class="mars-form__label"><?php esc_html_e( 'ФАМИЛИЯ *', 'mars2' ); ?></label>
					<input type="text" class="mars-form__input" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" required />
				</div>

				<div class="mars-form__row">
					<label for="account_display_name" class="mars-form__label"><?php esc_html_e( 'ОТОБРАЖАЕМОЕ ИМЯ *', 'mars2' ); ?></label>
					<input type="text" class="mars-form__input" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required />
				</div>

				<div class="mars-form__row">
					<label for="billing_phone" class="mars-form__label"><?php esc_html_e( 'МОБИЛЬНЫЙ ТЕЛЕФОН', 'mars2' ); ?></label>
					<input type="tel" class="mars-form__input" name="billing_phone" id="billing_phone" autocomplete="tel" placeholder="+7 (___) ___-__-__" value="<?php echo esc_attr( $phone ); ?>" />
				</div>
			</div>

			<!-- Правая колонка: Почта и смена пароля -->
			<div class="mars-profile-grid__col">
				<div class="mars-profile-grid__group-title"><?php esc_html_e( 'КОНТАКТЫ И БЕЗОПАСНОСТЬ', 'mars2' ); ?></div>

				<div class="mars-form__row">
					<label for="account_email" class="mars-form__label"><?php esc_html_e( 'ЭЛЕКТРОННАЯ ПОЧТА *', 'mars2' ); ?></label>
					<input type="email" class="mars-form__input" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $user->user_email ); ?>" required />
				</div>

				<div class="mars-form__row">
					<label for="password_current" class="mars-form__label"><?php esc_html_e( 'ТЕКУЩИЙ ПАРОЛЬ (ОСТАВЬТЕ ПУСТЫМ, ЕСЛИ НЕ МЕНЯЕТЕ)', 'mars2' ); ?></label>
					<input type="password" class="mars-form__input" name="password_current" id="password_current" autocomplete="off" />
				</div>

				<div class="mars-form__row">
					<label for="password_1" class="mars-form__label"><?php esc_html_e( 'НОВЫЙ ПАРОЛЬ', 'mars2' ); ?></label>
					<input type="password" class="mars-form__input" name="password_1" id="password_1" autocomplete="off" />
				</div>

				<div class="mars-form__row">
					<label for="password_2" class="mars-form__label"><?php esc_html_e( 'ПОДТВЕРДИТЕ НОВЫЙ ПАРОЛЬ', 'mars2' ); ?></label>
					<input type="password" class="mars-form__input" name="password_2" id="password_2" autocomplete="off" />
				</div>
			</div>
		</div>

		<?php do_action( 'woocommerce_edit_account_form' ); ?>

		<div class="mars-profile-actions">
			<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
			<button type="submit" class="mars-btn mars-btn--primary" name="save_account_details" value="<?php esc_attr_e( 'Сохранить изменения', 'mars2' ); ?>">
				<?php esc_html_e( 'СОХРАНИТЬ ИЗМЕНЕНИЯ ↗', 'mars2' ); ?>
			</button>
			<input type="hidden" name="action" value="save_account_details" />
		</div>

		<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
	</form>
</div>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>