<?php
/**
 * Файл: woocommerce/myaccount/form-login.php
 * Назначение: Страница входа и регистрации в личном кабинете (референс логики: scandalis.ru/account-login/).
 * Реализует переключение вкладок «ВХОД / LOGIN» и «РЕГИСТРАЦИЯ / REGISTER»,
 * регистрацию по email и паролю с повторным вводом пароля, индикатором надёжности пароля,
 * обязательным чекбоксом согласия с политикой и офертой, ссылкой «Забыли пароль?»,
 * а также клиентской и серверной валидацией.
 * Подключается: Автоматически WooCommerce для неавторизованных пользователей на странице /my-account/.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_customer_login_form' );
?>

<section class="mars-auth-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'ACCOUNT // ACCESS TERMINAL', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'MARS² MEMBER AREA', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'ЛИЧНЫЙ КАБИНЕТ / ACCOUNT', 'mars2' ); ?></h1>
	</header>

	<?php if ( ! empty( $_GET['auth_required'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="mars-notice mars-notice--warning" style="max-width:520px;margin:20px auto 0;" role="alert">
			<?php esc_html_e( 'ДЛЯ ДОСТУПА К КОРЗИНЕ И ИЗБРАННОМУ НЕОБХОДИМО ВОЙТИ В АККАУНТ ИЛИ ЗАРЕГИСТРИРОВАТЬСЯ.', 'mars2' ); ?>
		</div>
	<?php endif; ?>

	<div class="mars-auth-box" id="customer_login">
		<!-- Переключатель вкладок Вход / Регистрация -->
		<div class="mars-auth-tabs" role="tablist">
			<button
				type="button"
				class="mars-auth-tabs__btn is-active"
				role="tab"
				aria-selected="true"
				aria-controls="mars-tab-login"
				id="mars-tab-btn-login"
			>
				<?php esc_html_e( 'ВХОД', 'mars2' ); ?>
			</button>

			<?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
				<button
					type="button"
					class="mars-auth-tabs__btn"
					role="tab"
					aria-selected="false"
					aria-controls="mars-tab-register"
					id="mars-tab-btn-register"
				>
					<?php esc_html_e( 'РЕГИСТРАЦИЯ', 'mars2' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<!-- ВКЛАДКА 1: ВХОД -->
		<div class="mars-auth-panel is-active" id="mars-tab-login" role="tabpanel" aria-labelledby="mars-tab-btn-login">
			<form class="woocommerce-form woocommerce-form-login login mars-form" method="post">
				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<?php if ( ! empty( $_GET['redirect_to'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<input type="hidden" name="redirect_to" value="<?php echo esc_url( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>">
				<?php endif; ?>

				<div class="mars-form__row">
					<label for="username" class="mars-form__label">
						<?php esc_html_e( 'EMAIL ИЛИ ЛОГИН *', 'mars2' ); ?>
					</label>
					<input
						type="text"
						class="mars-form__input"
						name="username"
						id="username"
						autocomplete="username"
						value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
						required
					/>
				</div>

				<div class="mars-form__row">
					<label for="password" class="mars-form__label">
						<?php esc_html_e( 'ПАРОЛЬ *', 'mars2' ); ?>
					</label>
					<input
						class="mars-form__input"
						type="password"
						name="password"
						id="password"
						autocomplete="current-password"
						required
					/>
				</div>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<div class="mars-auth-row-between">
					<label class="mars-checkbox">
						<input name="rememberme" type="checkbox" id="rememberme" value="forever" />
						<span><?php esc_html_e( 'Запомнить меня', 'mars2' ); ?></span>
					</label>

					<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="mars-auth-lost-link">
						<?php esc_html_e( 'Забыли пароль?', 'mars2' ); ?>
					</a>
				</div>

				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>

				<button type="submit" class="mars-btn mars-btn--primary mars-auth-submit" name="login" value="<?php esc_attr_e( 'Войти', 'mars2' ); ?>">
					<?php esc_html_e( 'ВОЙТИ В КАБИНЕТ ↗', 'mars2' ); ?>
				</button>

				<?php do_action( 'woocommerce_login_form_end' ); ?>
			</form>
		</div>

		<!-- ВКЛАДКА 2: РЕГИСТРАЦИЯ -->
		<?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
			<div class="mars-auth-panel" id="mars-tab-register" role="tabpanel" aria-labelledby="mars-tab-btn-register" hidden>
				<form method="post" class="woocommerce-form woocommerce-form-register register mars-form" id="mars-register-form" <?php do_action( 'woocommerce_register_form_tag' ); ?>>
					<?php do_action( 'woocommerce_register_form_start' ); ?>

					<div class="mars-form__row">
						<label for="reg_email" class="mars-form__label">
							<?php esc_html_e( 'EMAIL *', 'mars2' ); ?>
						</label>
						<input
							type="email"
							class="mars-form__input"
							name="email"
							id="reg_email"
							autocomplete="email"
							value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
							required
						/>
					</div>

					<div class="mars-form__row">
						<label for="reg_password" class="mars-form__label">
							<?php esc_html_e( 'ПАРОЛЬ (МИНИМУМ 8 СИМВОЛОВ) *', 'mars2' ); ?>
						</label>
						<input
							type="password"
							class="mars-form__input"
							name="password"
							id="reg_password"
							autocomplete="new-password"
							minlength="8"
							required
						/>
						<!-- Индикатор надёжности пароля -->
						<div class="mars-pw-meter" id="mars-pw-meter" aria-live="polite">
							<div class="mars-pw-meter__bars">
								<span class="mars-pw-meter__bar"></span>
								<span class="mars-pw-meter__bar"></span>
								<span class="mars-pw-meter__bar"></span>
							</div>
							<span class="mars-pw-meter__label" id="mars-pw-label"></span>
						</div>
					</div>

					<div class="mars-form__row">
						<label for="reg_password_2" class="mars-form__label">
							<?php esc_html_e( 'ПОВТОР ПАРОЛЯ *', 'mars2' ); ?>
						</label>
						<input
							type="password"
							class="mars-form__input"
							name="password_2"
							id="reg_password_2"
							autocomplete="new-password"
							minlength="8"
							required
						/>
						<span class="mars-pw-match-hint" id="mars-pw-match-hint" aria-live="polite"></span>
					</div>

					<?php do_action( 'woocommerce_register_form' ); ?>

					<div class="mars-form__row">
						<label class="mars-checkbox">
							<input type="checkbox" name="mars2_legal_consent" id="mars2_legal_consent" value="1" required />
							<span>
								<?php
								printf(
									/* translators: 1: ссылка на пользовательское соглашение, 2: ссылка на политику конфиденциальности, 3: ссылка на оферту */
									wp_kses_post( __( 'Согласен с <a href="%1$s" target="_blank">Пользовательским соглашением</a>, <a href="%2$s" target="_blank">Политикой конфиденциальности</a> и <a href="%3$s" target="_blank">Публичной офертой</a> *', 'mars2' ) ),
									esc_url( home_url( '/user-agreement/' ) ),
									esc_url( home_url( '/privacy-policy/' ) ),
									esc_url( home_url( '/public-offer/' ) )
								);
								?>
							</span>
						</label>
					</div>

					<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>

					<button type="submit" class="mars-btn mars-btn--primary mars-auth-submit" name="register" value="<?php esc_attr_e( 'Зарегистрироваться', 'mars2' ); ?>">
						<?php esc_html_e( 'СОЗДАТЬ АККАУНТ ↗', 'mars2' ); ?>
					</button>

					<?php do_action( 'woocommerce_register_form_end' ); ?>
				</form>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>