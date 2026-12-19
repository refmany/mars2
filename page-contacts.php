<?php
/**
 * Template Name: Магазин и контакты (MARS²)
 * Файл: page-contacts.php
 * Назначение: Объединённая страница офлайн-магазина и контактов MARS²:
 * адрес точки, часы работы, телефон +7 988 517-08-04, email, мессенджеры (Telegram, VK),
 * фото шоурума, интерактивная карта Яндекса и форма обратной связи.
 * Подключается: Выбирается как шаблон страницы «Магазин и контакты» в админке WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form_status  = '';
$form_message = '';
$val_name     = '';
$val_email    = '';
$val_msg      = '';

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['mars2_contact_submit'] ) ) {
	$nonce = isset( $_POST['mars2_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['mars2_contact_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'mars2_contact_action' ) ) {
		$form_status  = 'error';
		$form_message = __( 'Ошибка проверки безопасности (nonce). Обновите страницу и повторите отправку.', 'mars2' );
	} else {
		$val_name  = isset( $_POST['contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_name'] ) ) : '';
		$val_email = isset( $_POST['contact_email'] ) ? sanitize_email( wp_unslash( $_POST['contact_email'] ) ) : '';
		$val_msg   = isset( $_POST['contact_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['contact_message'] ) ) : '';
		$consent   = isset( $_POST['contact_consent'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['contact_consent'] ) );

		if ( empty( $val_name ) || ! is_email( $val_email ) || empty( $val_msg ) ) {
			$form_status  = 'error';
			$form_message = __( 'Заполните имя, корректный email и текст обращения.', 'mars2' );
		} elseif ( ! $consent ) {
			$form_status  = 'error';
			$form_message = __( 'Необходимо согласие на обработку персональных данных.', 'mars2' );
		} else {
			$to      = get_theme_mod( 'mars2_contact_email', get_option( 'admin_email' ) );
			$subject = sprintf(
				/* translators: %s: имя отправителя */
				__( 'MARS² — Обращение с сайта от %s', 'mars2' ),
				$val_name
			);
			$body    = sprintf(
				"Имя: %s\nEmail: %s\n\nСообщение:\n%s",
				$val_name,
				$val_email,
				$val_msg
			);
			$headers = array(
				'Content-Type: text/plain; charset=UTF-8',
				'Reply-To: ' . $val_name . ' <' . $val_email . '>',
			);

			if ( wp_mail( $to, $subject, $body, $headers ) ) {
				$form_status  = 'success';
				$form_message = __( 'СООБЩЕНИЕ ОТПРАВЛЕНО. КОМАНДА MARS² СВЯЖЕТСЯ С ВАМИ В БЛИЖАЙШЕЕ ВРЕМЯ.', 'mars2' );
				$val_name     = '';
				$val_email    = '';
				$val_msg      = '';
			} else {
				$form_status  = 'error';
				$form_message = __( 'Не удалось отправить письмо на сервере. Напишите нам напрямую на email или в Telegram.', 'mars2' );
			}
		}
	}
}

get_header();

$store_address  = get_theme_mod( 'mars2_store_address', __( 'г. Ростов-на-Дону, пр. Будённовский, д. 35', 'mars2' ) );
$store_hours    = get_theme_mod( 'mars2_store_hours', __( 'Ежедневно с 12:00 до 21:00', 'mars2' ) );
$phone          = get_theme_mod( 'mars2_contact_phone', '+7 988 517-08-04' );
$email          = get_theme_mod( 'mars2_contact_email', 'Mars.showroom2@gmail.com' );
$tg             = get_theme_mod( 'mars2_telegram_url', MARS2_TELEGRAM_URL );
$vk             = get_theme_mod( 'mars2_vk_url', MARS2_VK_URL );
?>

<section class="mars-page mars-contacts-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'OFFLINE FLAGSHIP & SUPPORT', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'PICKUP // SHOWROOM // RE-SELL', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php esc_html_e( 'МАГАЗИН И КОНТАКТЫ / STORE & CONTACTS', 'mars2' ); ?></h1>
	</header>

	<!-- Блок 1: Офлайн-точка и фото пространства -->
	<div class="mars-store-grid">
		<div class="mars-store-info">
			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'АДРЕС ТОЧКИ / ADDRESS', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text"><?php echo esc_html( $store_address ); ?></p>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'ЧАСЫ РАБОТЫ / HOURS', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text"><?php echo esc_html( $store_hours ); ?></p>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'САМОВЫВОЗ ЗАКАЗОВ', 'mars2' ); ?></span>
				<p class="mars-contacts-block__text">
					<?php esc_html_e( 'Бесплатный самовывоз (0 ₽) доступен для всех онлайн-заказов. Примерка перед выкупом в шоуруме MARS².', 'mars2' ); ?>
				</p>
			</div>
		</div>

		<div class="mars-store-photo">
			<img src="PLACEHOLDER_STORE_INTERIOR.jpg" alt="<?php esc_attr_e( 'Интерьер офлайн-магазина MARS²', 'mars2' ); ?>" loading="lazy">
		</div>
	</div>

	<!-- Блок 2: Прямые контакты и форма обратной связи -->
	<div class="mars-contacts-grid">
		<div class="mars-contacts-info">
			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'ТЕЛЕФОН / PHONE', 'mars2' ); ?></span>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $phone ) ); ?>" class="mars-contacts-block__value">
					<?php echo mars_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $phone ); ?></span>
				</a>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'ЭЛЕКТРОННАЯ ПОЧТА / EMAIL', 'mars2' ); ?></span>
				<a href="mailto:<?php echo esc_attr( $email ); ?>" class="mars-contacts-block__value">
					<?php echo mars_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $email ); ?></span>
				</a>
			</div>

			<div class="mars-contacts-block">
				<span class="mars-contacts-block__label"><?php esc_html_e( 'МЕССЕНДЖЕРЫ И СОЦСЕТИ', 'mars2' ); ?></span>
				<div class="mars-contacts-socials">
					<!-- ВСТАВИТЬ ССЫЛКУ -->
					<a href="<?php echo esc_url( $tg ); ?>" class="mars-btn mars-btn--outline" target="_blank" rel="noopener noreferrer">
						<?php echo mars_icon( 'telegram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>TELEGRAM ↗</span>
					</a>
					<!-- ВСТАВИТЬ ССЫЛКУ -->
					<a href="<?php echo esc_url( $vk ); ?>" class="mars-btn mars-btn--outline" target="_blank" rel="noopener noreferrer">
						<?php echo mars_icon( 'vk' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>VK ↗</span>
					</a>
				</div>
			</div>
		</div>

		<div class="mars-contacts-form-wrap">
			<h2 class="mars-section-title"><?php esc_html_e( 'ОБРАТНАЯ СВЯЗЬ / MESSAGE', 'mars2' ); ?></h2>

			<?php if ( ! empty( $form_message ) ) : ?>
				<div class="mars-notice mars-notice--<?php echo esc_attr( $form_status ); ?>" role="alert">
					<?php echo esc_html( $form_message ); ?>
				</div>
			<?php endif; ?>

			<form method="post" class="mars-form" novalidate>
				<?php wp_nonce_field( 'mars2_contact_action', 'mars2_contact_nonce' ); ?>

				<div class="mars-form__row">
					<label for="mars-contact-name" class="mars-form__label">
						<?php esc_html_e( 'ВАШЕ ИМЯ *', 'mars2' ); ?>
					</label>
					<input
						type="text"
						id="mars-contact-name"
						name="contact_name"
						class="mars-form__input"
						value="<?php echo esc_attr( $val_name ); ?>"
						required
					/>
				</div>

				<div class="mars-form__row">
					<label for="mars-contact-email" class="mars-form__label">
						<?php esc_html_e( 'EMAIL *', 'mars2' ); ?>
					</label>
					<input
						type="email"
						id="mars-contact-email"
						name="contact_email"
						class="mars-form__input"
						value="<?php echo esc_attr( $val_email ); ?>"
						required
					/>
				</div>

				<div class="mars-form__row">
					<label for="mars-contact-message" class="mars-form__label">
						<?php esc_html_e( 'СООБЩЕНИЕ (ВОПРОС ПО ЗАКАЗУ ИЛИ RE-SELL) *', 'mars2' ); ?>
					</label>
					<textarea
						id="mars-contact-message"
						name="contact_message"
						rows="5"
						class="mars-form__textarea"
						required
					><?php echo esc_textarea( $val_msg ); ?></textarea>
				</div>

				<div class="mars-form__row">
					<label class="mars-checkbox">
						<input type="checkbox" name="contact_consent" value="1" required />
						<span>
							<?php
							printf(
								/* translators: %s: ссылка на политику */
								wp_kses_post( __( 'Согласен с <a href="%s" target="_blank">Политикой конфиденциальности</a> (152-ФЗ)', 'mars2' ) ),
								esc_url( home_url( '/privacy-policy/' ) )
							);
							?>
						</span>
					</label>
				</div>

				<button type="submit" name="mars2_contact_submit" value="1" class="mars-btn mars-btn--primary">
					<?php esc_html_e( 'ОТПРАВИТЬ СООБЩЕНИЕ ↗', 'mars2' ); ?>
				</button>
			</form>
		</div>
	</div>

	<!-- Блок 3: Место под интеграцию карты -->
	<div class="mars-map-section">
		<div class="mars-section-head">
			<h2 class="mars-section-title"><?php esc_html_e( 'СХЕМА ПРОЕЗДА / LOCATION', 'mars2' ); ?></h2>
			<span><?php echo esc_html( $store_address ); ?></span>
		</div>

		<div class="mars-map-frame">
			<div class="mars-map-placeholder">
				<p class="mars-map-placeholder__title"><?php esc_html_e( 'МЕСТО ПОД ИНТЕГРАЦИЮ КАРТЫ // MARS²', 'mars2' ); ?></p>
				<p class="mars-map-placeholder__address"><?php echo esc_html( $store_address ); ?></p>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
