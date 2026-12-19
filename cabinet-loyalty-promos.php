<?php
/**
 * Файл: inc/cabinet-loyalty-promos.php
 * Назначение: МойСклад API (токен в коде), перестройка меню ЛК админа, вкладка «Промокоды»,
 * попап программы лояльности и обязательные поля регистрации MARS².
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MARS2_MOYSKLAD_TOKEN' ) ) {
	define( 'MARS2_MOYSKLAD_TOKEN', '1ffef65ed69013ed135bb3032fcfdd9d49f7d10a' );
}

/**
 * Проверка прав администратора / менеджера магазина для закрытых разделов ЛК.
 *
 * @return bool
 */
function mars2_is_cabinet_admin() {
	return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) );
}

/**
 * Возвращает фиксированный токен МойСклад только из кода.
 *
 * @return string
 */
function mars2_get_moysklad_token() {
	return MARS2_MOYSKLAD_TOKEN;
}

// Перехват старых обращений к настройкам, чтобы токен нельзя было подменить из БД.
add_filter( 'theme_mod_mars2_moysklad_token', 'mars2_get_moysklad_token', 999 );
add_filter( 'option_mars2_moysklad_token', 'mars2_get_moysklad_token', 999 );
add_filter( 'option_moysklad_api_token', 'mars2_get_moysklad_token', 999 );

// Скрываем поля токена МойСклад из Customizer, если они там были зарегистрированы.
add_action( 'customize_register', function ( $wp_customize ) {
	$keys = array( 'mars2_moysklad_token', 'mars2_moysklad_api_key', 'mars2_ms_token' );
	foreach ( $keys as $key ) {
		if ( method_exists( $wp_customize, 'remove_control' ) ) {
			$wp_customize->remove_control( $key );
		}
		if ( method_exists( $wp_customize, 'remove_setting' ) ) {
			$wp_customize->remove_setting( $key );
		}
	}
}, 999 );

/**
 * Базовый запрос к JSON API МойСклад 1.2 (Bearer + обязательный Accept-Encoding: gzip).
 *
 * @param string     $endpoint Относительный путь, например 'entity/assortment?limit=50'.
 * @param string     $method   HTTP-метод.
 * @param array|null $body     Тело запроса для POST/PUT.
 * @return array|WP_Error
 */
function mars2_moysklad_api_request( $endpoint, $method = 'GET', $body = null ) {
	$url  = 'https://api.moysklad.ru/api/remap/1.2/' . ltrim( $endpoint, '/' );
	$args = array(
		'method'     => $method,
		'timeout'    => 20,
		'decompress' => true,
		'headers'    => array(
			'Authorization'   => 'Bearer ' . mars2_get_moysklad_token(),
			'Accept-Encoding' => 'gzip',
			'Accept'          => 'application/json;charset=utf-8',
			'Content-Type'    => 'application/json;charset=utf-8',
		),
	);

	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}

	$response = wp_remote_request( $url, $args );
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code >= 400 ) {
		$err_msg = ! empty( $data['errors'][0]['error'] ) ? $data['errors'][0]['error'] : ( 'HTTP ' . $code );
		return new WP_Error( 'moysklad_http_error', $err_msg );
	}

	return is_array( $data ) ? $data : array();
}

/* ==========================================================================
   1. МЕНЮ ЛК: УБИРАЕМ «МОЙСКЛАД API» И «+ ДОБАВИТЬ ТОВАР», СТАВИМ «ПРОМОКОДЫ»
   ========================================================================== */

add_action( 'init', function () {
	add_rewrite_endpoint( 'promocodes', EP_ROOT | EP_PAGES );
} );

add_filter( 'woocommerce_get_query_vars', function ( $vars ) {
	$vars['promocodes'] = 'promocodes';
	return $vars;
} );

/**
 * URL существующей страницы добавления товара (сохраняется даже после скрытия пункта меню).
 *
 * @return string
 */
function mars2_get_add_product_url() {
	if ( ! empty( $GLOBALS['mars2_detected_add_product_url'] ) ) {
		return $GLOBALS['mars2_detected_add_product_url'];
	}
	$fallback = get_transient( 'mars2_saved_add_product_url' );
	if ( $fallback ) {
		return $fallback;
	}
	return apply_filters( 'mars2_add_product_url', wc_get_account_endpoint_url( 'add-product' ) );
}

add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$new_items    = array();
	$promo_added  = false;
	$is_admin     = mars2_is_cabinet_admin();
	$ms_slugs     = array( 'moysklad', 'moysklad-api', 'ms-api', 'mars2-moysklad' );
	$add_slugs    = array( 'add-product', 'new-product', 'create-product', 'mars2-add-product' );

	$str_contains = function ( $haystack, $needle ) {
		$h = function_exists( 'mb_strtolower' ) ? mb_strtolower( $haystack, 'UTF-8' ) : strtolower( $haystack );
		$n = function_exists( 'mb_strtolower' ) ? mb_strtolower( $needle, 'UTF-8' ) : strtolower( $needle );
		return false !== strpos( $h, $n );
	};

	foreach ( $items as $slug => $label ) {
		// Убираем вкладку «МОЙСКЛАД API».
		if ( in_array( $slug, $ms_slugs, true ) || $str_contains( $label, 'мойсклад' ) ) {
			continue;
		}

		// Убираем «+ ДОБАВИТЬ ТОВАР», запоминаем его URL и ставим на его место «ПРОМОКОДЫ».
		if ( in_array( $slug, $add_slugs, true ) || $str_contains( $label, 'добавить товар' ) ) {
			$detected_url = wc_get_account_endpoint_url( $slug );
			$GLOBALS['mars2_detected_add_product_url'] = $detected_url;
			set_transient( 'mars2_saved_add_product_url', $detected_url, DAY_IN_SECONDS );

			if ( $is_admin && ! $promo_added ) {
				$new_items['promocodes'] = __( 'ПРОМОКОДЫ', 'mars2' );
				$promo_added             = true;
			}
			continue;
		}

		$new_items[ $slug ] = $label;

		// Резервная позиция: сразу после «НЕОПУБЛИКОВАННЫЕ», если пункт добавления не нашёлся по имени.
		if ( $is_admin && ! $promo_added && $str_contains( $label, 'неопубликованн' ) ) {
			$new_items['promocodes'] = __( 'ПРОМОКОДЫ', 'mars2' );
			$promo_added             = true;
		}
	}

	if ( $is_admin && ! $promo_added ) {
		$logout = null;
		if ( isset( $new_items['customer-logout'] ) ) {
			$logout = $new_items['customer-logout'];
			unset( $new_items['customer-logout'] );
		}
		$new_items['promocodes'] = __( 'ПРОМОКОДЫ', 'mars2' );
		if ( null !== $logout ) {
			$new_items['customer-logout'] = $logout;
		}
	}

	return $new_items;
}, 999 );

/**
 * AJAX: Синхронизация с МойСклад по кнопке справа от заголовка «НЕОПУБЛИКОВАННЫЕ».
 */
function mars2_ajax_moysklad_sync_now() {
	check_ajax_referer( 'mars2_cabinet_nonce', 'nonce' );

	if ( ! mars2_is_cabinet_admin() ) {
		wp_send_json_error( array( 'message' => 'Недостаточно прав.' ) );
	}

	// Запускаем реальный импортёр темы: новые позиции попадают в черновики,
	// существующим обновляются остатки и цены по связке _mars2_ms_id.
	if ( ! function_exists( 'mars2_sync_from_moysklad' ) ) {
		wp_send_json_error( array( 'message' => 'Импортёр МойСклад не найден.' ) );
	}
	$sync = mars2_sync_from_moysklad();
	if ( is_wp_error( $sync ) ) {
		wp_send_json_error( array( 'message' => 'Ошибка МойСклад API: ' . $sync->get_error_message() ) );
	}

	wp_send_json_success(
		array(
			'message' => sprintf(
				'Синхронизация завершена. Добавлено в неопубликованные: %1$d; обновлено остатков: %2$d.',
				(int) ( $sync['created'] ?? 0 ),
				(int) ( $sync['updated'] ?? 0 )
			),
		)
	);
}
add_action( 'wp_ajax_mars2_moysklad_sync_now', 'mars2_ajax_moysklad_sync_now' );

/**
 * Выводим кнопки «СИНХРОНИЗИРОВАТЬ МОЙСКЛАД» и «+ ДОБАВИТЬ ТОВАР» справа от заголовка
 * «НЕОПУБЛИКОВАННЫЕ ТОВАРЫ (МОЙСКЛАД / ОЧЕРЕДЬ ПУБЛИКАЦИИ)».
 */
add_action( 'wp_footer', function () {
	if ( ! mars2_is_cabinet_admin() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}

	$add_url = mars2_get_add_product_url();
	$nonce   = wp_create_nonce( 'mars2_cabinet_nonce' );
	$ajax    = admin_url( 'admin-ajax.php' );
	?>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var content = document.querySelector('.woocommerce-MyAccount-content');
		if (!content || content.querySelector('.mars-unpub-actions')) return;

		var candidates = content.querySelectorAll('h1, h2, h3, h4, .mars-account-section__title');
		var heading = null;
		candidates.forEach(function (el) {
			if (!heading && el.textContent && el.textContent.toUpperCase().indexOf('НЕОПУБЛИКОВАННЫЕ ТОВАРЫ') !== -1) {
				heading = el;
			}
		});
		if (!heading) return;

		var bar = document.createElement('div');
		bar.className = 'mars-unpub-head';
		heading.parentNode.insertBefore(bar, heading);
		bar.appendChild(heading);

		var actions = document.createElement('div');
		actions.className = 'mars-unpub-actions';
		actions.innerHTML =
			'<button type="button" class="mars-btn mars-btn--outline" id="mars-ms-sync-btn">СИНХРОНИЗИРОВАТЬ МОЙСКЛАД</button>' +
			'<a href="<?php echo esc_url( $add_url ); ?>" class="mars-btn mars-btn--primary">+ ДОБАВИТЬ ТОВАР</a>';
		bar.appendChild(actions);

		var statusEl = document.createElement('div');
		statusEl.className = 'mars-unpub-sync-status';
		statusEl.id = 'mars-ms-sync-status';
		statusEl.hidden = true;
		bar.parentNode.insertBefore(statusEl, bar.nextSibling);

		var syncBtn = document.getElementById('mars-ms-sync-btn');
		if (syncBtn) {
			syncBtn.addEventListener('click', function () {
				syncBtn.disabled = true;
				syncBtn.textContent = 'СИНХРОНИЗАЦИЯ…';
				statusEl.hidden = false;
				statusEl.className = 'mars-unpub-sync-status';
				statusEl.textContent = 'Подключение к API МойСклад…';

				var fd = new FormData();
				fd.append('action', 'mars2_moysklad_sync_now');
				fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');

				fetch('<?php echo esc_url( $ajax ); ?>', { method: 'POST', body: fd })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						statusEl.textContent = (res.data && res.data.message) ? res.data.message : 'Готово.';
						statusEl.classList.add(res.success ? 'is-ok' : 'is-err');
					})
					.catch(function () {
						statusEl.textContent = 'Ошибка соединения при синхронизации.';
						statusEl.classList.add('is-err');
					})
					.finally(function () {
						syncBtn.disabled = false;
						syncBtn.textContent = 'СИНХРОНИЗИРОВАТЬ МОЙСКЛАД';
					});
			});
		}
	});
	</script>
	<?php
} );

/* ==========================================================================
   2. ВСПЛЫВАЮЩЕЕ ОКНО ПРОГРАММЫ ЛОЯЛЬНОСТИ ДЛЯ НЕАВТОРИЗОВАННЫХ ГОСТЕЙ
   ========================================================================== */

add_action( 'wp_footer', function () {
	if ( is_user_logged_in() || is_admin() ) {
		return;
	}
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return;
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return;
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return;
	}

	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
	?>
	<div class="mars-loyalty-modal" id="mars-loyalty-modal" aria-hidden="true" hidden>
		<div class="mars-loyalty-modal__backdrop" data-close-loyalty></div>
		<div class="mars-loyalty-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="mars-loyalty-title">
			<div class="mars-loyalty-modal__head">
				<span>MARS² CLUB // LOYALTY</span>
				<button type="button" class="mars-loyalty-modal__close" data-close-loyalty aria-label="Закрыть">✕</button>
			</div>
			<div class="mars-loyalty-modal__body">
				<h2 id="mars-loyalty-title" class="mars-loyalty-modal__title">
					Зарегистрируйтесь на сайте и станьте участником программы лояльности
				</h2>
				<p class="mars-loyalty-modal__text">
					Получайте закрытые промокоды, ранний доступ к дропам и удобное отслеживание заказов СДЭК прямо в личном кабинете.
				</p>
				<div class="mars-loyalty-modal__actions">
					<a href="<?php echo esc_url( $account_url ); ?>" class="mars-btn mars-btn--primary" id="mars-loyalty-cta">
						ЗАРЕГИСТРИРОВАТЬСЯ ↗
					</a>
					<button type="button" class="mars-btn mars-btn--outline" data-close-loyalty>
						ПОЗЖЕ
					</button>
				</div>
			</div>
		</div>
	</div>
	<script>
	(function () {
		var modal = document.getElementById('mars-loyalty-modal');
		if (!modal) return;

		var storageKey = 'mars2_loyalty_popup_dismissed_at';
		var cooldownMs = 7 * 24 * 60 * 60 * 1000;
		var lastClosed = 0;

		try {
			lastClosed = parseInt(localStorage.getItem(storageKey) || '0', 10);
		} catch (e) {}

		if (lastClosed && (Date.now() - lastClosed) < cooldownMs) {
			return;
		}

		function closeModal() {
			modal.hidden = true;
			modal.setAttribute('aria-hidden', 'true');
			try {
				localStorage.setItem(storageKey, String(Date.now()));
			} catch (e) {}
		}

		function openModal() {
			modal.hidden = false;
			modal.setAttribute('aria-hidden', 'false');
		}

		setTimeout(openModal, 4000);

		modal.querySelectorAll('[data-close-loyalty]').forEach(function (el) {
			el.addEventListener('click', closeModal);
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !modal.hidden) {
				closeModal();
			}
		});
	})();
	</script>
	<?php
} );

/* ==========================================================================
   3. ОБЯЗАТЕЛЬНЫЕ ПОЛЯ ПРИ РЕГИСТРАЦИИ (ИМЯ, ФАМИЛИЯ, «ОТКУДА УЗНАЛИ»)
   ========================================================================== */

/**
 * Допустимые варианты источника трафика при регистрации.
 *
 * @return array
 */
function mars2_get_referral_options() {
	return array(
		'telegram'    => 'Телеграм',
		'yandex_maps' => 'Яндекс Карты',
		'2gis'        => '2ГИС',
		'vk'          => 'ВКонтакте',
		'street'      => 'Увидели на улице',
		'friends'     => 'Рекомендация друзей',
	);
}

add_action( 'woocommerce_register_form', function () {
	$first_name = isset( $_POST['reg_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_first_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$last_name  = isset( $_POST['reg_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_last_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$referral   = isset( $_POST['reg_referral_source'] ) ? sanitize_key( wp_unslash( $_POST['reg_referral_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$options    = mars2_get_referral_options();
	?>
	<div class="mars-reg-extra">
		<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
			<label for="reg_first_name"><?php esc_html_e( 'Имя', 'mars2' ); ?>&nbsp;<span class="required">*</span></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="reg_first_name" id="reg_first_name" autocomplete="given-name" value="<?php echo esc_attr( $first_name ); ?>" required>
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
			<label for="reg_last_name"><?php esc_html_e( 'Фамилия', 'mars2' ); ?>&nbsp;<span class="required">*</span></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="reg_last_name" id="reg_last_name" autocomplete="family-name" value="<?php echo esc_attr( $last_name ); ?>" required>
		</p>
		<div class="clear"></div>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="reg_referral_source"><?php esc_html_e( 'Откуда узнали', 'mars2' ); ?>&nbsp;<span class="required">*</span></label>
			<select class="woocommerce-Input mars-reg-select" name="reg_referral_source" id="reg_referral_source" required>
				<option value=""><?php esc_html_e( '— Выберите вариант —', 'mars2' ); ?></option>
				<?php foreach ( $options as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $referral, $val ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
	</div>
	<?php
} );

// Серверная проверка обязательных полей — регистрацию нельзя обойти даже через DevTools.
add_action( 'woocommerce_register_post', function ( $username, $email, $errors ) {
	$first_name = isset( $_POST['reg_first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['reg_first_name'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$last_name  = isset( $_POST['reg_last_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['reg_last_name'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$referral   = isset( $_POST['reg_referral_source'] ) ? sanitize_key( wp_unslash( $_POST['reg_referral_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$options    = mars2_get_referral_options();

	if ( '' === $first_name ) {
		$errors->add( 'reg_first_name_error', __( 'Пожалуйста, укажите имя.', 'mars2' ) );
	}
	if ( '' === $last_name ) {
		$errors->add( 'reg_last_name_error', __( 'Пожалуйста, укажите фамилию.', 'mars2' ) );
	}
	if ( '' === $referral || ! array_key_exists( $referral, $options ) ) {
		$errors->add( 'reg_referral_error', __( 'Пожалуйста, выберите вариант в поле «Откуда узнали».', 'mars2' ) );
	}
}, 10, 3 );

// Клиентская страховка для формы регистрации (если браузер/тема отключает нативный submit).
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || is_user_logged_in() ) {
		return;
	}
	?>
	<script>
	document.addEventListener('submit', function (e) {
		var form = e.target.closest('.woocommerce-form-register');
		if (!form) return;

		var f = form.querySelector('#reg_first_name');
		var l = form.querySelector('#reg_last_name');
		var r = form.querySelector('#reg_referral_source');
		var missing = false;

		[f, l, r].forEach(function (field) {
			if (!field) return;
			var empty = !field.value || !field.value.trim();
			field.classList.toggle('is-invalid', empty);
			if (empty) missing = true;
		});

		if (missing) {
			e.preventDefault();
			var notice = form.querySelector('.mars-reg-inline-error');
			if (!notice) {
				notice = document.createElement('p');
				notice.className = 'mars-reg-inline-error';
				notice.textContent = 'Заполните имя, фамилию и выберите, откуда узнали о MARS².';
				form.appendChild(notice);
			}
		}
	}, true);
	</script>
	<?php
} );

// Сохраняем имя, фамилию и источник при создании аккаунта.
add_action( 'woocommerce_created_customer', function ( $customer_id ) {
	$options = mars2_get_referral_options();

	if ( isset( $_POST['reg_first_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$first = sanitize_text_field( wp_unslash( $_POST['reg_first_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_user_meta( $customer_id, 'first_name', $first );
		update_user_meta( $customer_id, 'billing_first_name', $first );
	}
	if ( isset( $_POST['reg_last_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$last = sanitize_text_field( wp_unslash( $_POST['reg_last_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_user_meta( $customer_id, 'last_name', $last );
		update_user_meta( $customer_id, 'billing_last_name', $last );
	}
	$full = trim( ( get_user_meta( $customer_id, 'first_name', true ) ) . ' ' . ( get_user_meta( $customer_id, 'last_name', true ) ) );
	if ( '' !== $full ) {
		wp_update_user(
			array(
				'ID'           => $customer_id,
				'display_name' => $full,
			)
		);
	}
	if ( isset( $_POST['reg_referral_source'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$source = sanitize_key( wp_unslash( $_POST['reg_referral_source'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( array_key_exists( $source, $options ) ) {
			update_user_meta( $customer_id, '_mars2_referral_source', $source );
		}
	}
} );

// Выводим источник в профиле пользователя wp-admin и колонке таблицы «Пользователи».
add_action( 'show_user_profile', 'mars2_render_admin_referral_field' );
add_action( 'edit_user_profile', 'mars2_render_admin_referral_field' );
function mars2_render_admin_referral_field( $user ) {
	$options = mars2_get_referral_options();
	$val     = get_user_meta( $user->ID, '_mars2_referral_source', true );
	$label   = isset( $options[ $val ] ) ? $options[ $val ] : 'Не указано';
	?>
	<h3>MARS² // Регистрация</h3>
	<table class="form-table">
		<tr>
			<th><label>Откуда узнал</label></th>
			<td><strong><?php echo esc_html( $label ); ?></strong></td>
		</tr>
	</table>
	<?php
}

add_filter( 'manage_users_columns', function ( $cols ) {
	$cols['mars2_referral'] = 'Откуда узнали';
	return $cols;
} );

add_filter( 'manage_users_custom_column', function ( $out, $column, $user_id ) {
	if ( 'mars2_referral' !== $column ) {
		return $out;
	}
	$options = mars2_get_referral_options();
	$val     = get_user_meta( $user_id, '_mars2_referral_source', true );
	return isset( $options[ $val ] ) ? esc_html( $options[ $val ] ) : '—';
}, 10, 3 );

/* ==========================================================================
   4. ВКЛАДКА «ПРОМОКОДЫ» В ЛК АДМИНИСТРАТОРА + ПРИМЕНЕНИЕ В КОРЗИНЕ
   ========================================================================== */

/**
 * Проверяет, применён ли сейчас в корзине промокод с бесплатной доставкой.
 *
 * @return bool
 */
function mars2_cart_has_free_shipping_coupon() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		$coupon = new WC_Coupon( $code );
		if ( $coupon->get_id() && $coupon->get_free_shipping() ) {
			return true;
		}
	}
	return false;
}

/**
 * Рендер таблицы всех созданных промокодов для вкладки админа.
 *
 * @return string
 */
function mars2_render_promocodes_table_rows() {
	$coupons = get_posts(
		array(
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	if ( empty( $coupons ) ) {
		return '<tr><td colspan="5" class="mars-promo-empty">Промокоды ещё не созданы.</td></tr>';
	}

	$html = '';
	foreach ( $coupons as $post ) {
		$c = new WC_Coupon( $post->ID );
		if ( ! $c->get_id() ) {
			continue;
		}
		$code       = strtoupper( $c->get_code() );
		$dtype      = $c->get_discount_type();
		$amount     = (float) $c->get_amount();
		$is_free    = $c->get_free_shipping();
		$used_count = (int) $c->get_usage_count();

		if ( $is_free && $amount <= 0 ) {
			$type_label = 'Бесплатная доставка';
			$val_label  = '0 ₽ доставка';
		} elseif ( 'percent' === $dtype ) {
			$type_label = 'Процентная скидка';
			$val_label  = rtrim( rtrim( number_format( $amount, 2, '.', '' ), '0' ), '.' ) . ' %';
		} else {
			$type_label = 'Фиксированная сумма';
			$val_label  = number_format( $amount, 0, ',', ' ' ) . ' ₽';
		}

		$html .= '<tr>';
		$html .= '<td><strong>' . esc_html( $code ) . '</strong></td>';
		$html .= '<td>' . esc_html( $type_label ) . '</td>';
		$html .= '<td>' . esc_html( $val_label ) . '</td>';
		$html .= '<td>' . esc_html( $used_count ) . '</td>';
		$html .= '<td style="text-align:right;"><button type="button" class="mars-btn mars-btn--outline mars-promo-delete-btn" data-coupon-id="' . esc_attr( $c->get_id() ) . '">УДАЛИТЬ</button></td>';
		$html .= '</tr>';
	}

	return $html;
}

add_action( 'woocommerce_account_promocodes_endpoint', function () {
	if ( ! mars2_is_cabinet_admin() ) {
		echo '<p>' . esc_html__( 'Доступ к разделу промокодов разрешён только администратору.', 'mars2' ) . '</p>';
		return;
	}

	$nonce = wp_create_nonce( 'mars2_cabinet_nonce' );
	$ajax  = admin_url( 'admin-ajax.php' );
	?>
	<div class="mars-promos-panel">
		<div class="mars-account-section__head">
			<h2 class="mars-account-section__title">ПРОМОКОДЫ // СОЗДАНИЕ И УПРАВЛЕНИЕ</h2>
		</div>

		<form id="mars-promo-create-form" class="mars-promo-form" autocomplete="off">
			<div class="mars-promo-form__row">
				<div class="mars-promo-form__field">
					<label for="mars-promo-code">Промокод</label>
					<input
						type="text"
						id="mars-promo-code"
						name="coupon_code"
						class="mars-form__input"
						placeholder="Например: MARS10"
						required
					>
				</div>

				<div class="mars-promo-form__field">
					<label for="mars-promo-type">Тип бонуса</label>
					<select id="mars-promo-type" name="discount_type" class="mars-form__input">
						<option value="percent">Процентная скидка (%)</option>
						<option value="fixed_cart">Определённая сумма (₽)</option>
						<option value="free_shipping">Бесплатная доставка</option>
					</select>
				</div>

				<div class="mars-promo-form__field" id="mars-promo-value-wrap">
					<label for="mars-promo-value" id="mars-promo-value-label">Процент скидки (%)</label>
					<input
						type="number"
						id="mars-promo-value"
						name="coupon_amount"
						class="mars-form__input"
						min="1"
						max="100"
						step="1"
						placeholder="Например: 10"
						required
					>
				</div>

				<div class="mars-promo-form__submit">
					<button type="submit" class="mars-btn mars-btn--primary" id="mars-promo-submit-btn">СОЗДАТЬ</button>
				</div>
			</div>
			<div id="mars-promo-msg" class="mars-promo-msg" hidden></div>
		</form>

		<div class="mars-promo-table-wrap">
			<table class="mars-promo-table">
				<thead>
					<tr>
						<th>Код</th>
						<th>Тип</th>
						<th>Бонус</th>
						<th>Использований</th>
						<th style="text-align:right;">Действие</th>
					</tr>
				</thead>
				<tbody id="mars-promo-table-body">
					<?php echo mars2_render_promocodes_table_rows(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</tbody>
			</table>
		</div>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var form       = document.getElementById('mars-promo-create-form');
		var codeInput  = document.getElementById('mars-promo-code');
		var typeSelect = document.getElementById('mars-promo-type');
		var valWrap    = document.getElementById('mars-promo-value-wrap');
		var valLabel   = document.getElementById('mars-promo-value-label');
		var valInput   = document.getElementById('mars-promo-value');
		var msgEl      = document.getElementById('mars-promo-msg');
		var tbody      = document.getElementById('mars-promo-table-body');
		var ajaxUrl    = '<?php echo esc_url( $ajax ); ?>';
		var nonce      = '<?php echo esc_js( $nonce ); ?>';

		function updateValueField() {
			var t = typeSelect.value;
			if (t === 'free_shipping') {
				valWrap.hidden = true;
				valInput.required = false;
				valInput.value = '';
			} else if (t === 'percent') {
				valWrap.hidden = false;
				valInput.required = true;
				valLabel.textContent = 'Процент скидки (%)';
				valInput.min = '1';
				valInput.max = '100';
				valInput.placeholder = 'Например: 10';
			} else {
				valWrap.hidden = false;
				valInput.required = true;
				valLabel.textContent = 'Сумма скидки (₽)';
				valInput.min = '1';
				valInput.removeAttribute('max');
				valInput.placeholder = 'Например: 1000';
			}
		}

		typeSelect.addEventListener('change', updateValueField);
		updateValueField();

		codeInput.addEventListener('input', function () {
			this.value = this.value.toUpperCase().replace(/\s+/g, '');
		});

		function showMsg(text, ok) {
			msgEl.hidden = false;
			msgEl.textContent = text;
			msgEl.className = 'mars-promo-msg ' + (ok ? 'is-ok' : 'is-err');
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var fd = new FormData(form);
			fd.append('action', 'mars2_create_coupon');
			fd.append('nonce', nonce);

			fetch(ajaxUrl, { method: 'POST', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					showMsg((res.data && res.data.message) ? res.data.message : 'Готово.', res.success);
					if (res.success && res.data && res.data.rows_html) {
						tbody.innerHTML = res.data.rows_html;
						form.reset();
						updateValueField();
					}
				})
				.catch(function () {
					showMsg('Ошибка при создании промокода.', false);
				});
		});

		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.mars-promo-delete-btn');
			if (!btn) return;
			if (!confirm('Удалить этот промокод?')) return;

			var fd = new FormData();
			fd.append('action', 'mars2_delete_coupon');
			fd.append('nonce', nonce);
			fd.append('coupon_id', btn.getAttribute('data-coupon-id'));

			fetch(ajaxUrl, { method: 'POST', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					showMsg((res.data && res.data.message) ? res.data.message : 'Готово.', res.success);
					if (res.success && res.data && res.data.rows_html) {
						tbody.innerHTML = res.data.rows_html;
					}
				});
		});
	});
	</script>
	<?php
} );

// AJAX: Создание промокода в WooCommerce (WC_Coupon).
add_action( 'wp_ajax_mars2_create_coupon', function () {
	check_ajax_referer( 'mars2_cabinet_nonce', 'nonce' );

	if ( ! mars2_is_cabinet_admin() ) {
		wp_send_json_error( array( 'message' => 'Недостаточно прав.' ) );
	}

	$raw_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
	$code     = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $raw_code ) : strtolower( trim( $raw_code ) );
	$type     = isset( $_POST['discount_type'] ) ? sanitize_key( wp_unslash( $_POST['discount_type'] ) ) : 'percent';
	$amount   = isset( $_POST['coupon_amount'] ) ? floatval( str_replace( ',', '.', wp_unslash( $_POST['coupon_amount'] ) ) ) : 0;

	if ( '' === $code ) {
		wp_send_json_error( array( 'message' => 'Введите название промокода.' ) );
	}
	if ( function_exists( 'wc_get_coupon_id_by_code' ) && wc_get_coupon_id_by_code( $code ) ) {
		wp_send_json_error( array( 'message' => 'Такой промокод уже существует.' ) );
	}

	$coupon = new WC_Coupon();
	$coupon->set_code( $code );
	$coupon->set_status( 'publish' );

	if ( 'free_shipping' === $type ) {
		$coupon->set_discount_type( 'fixed_cart' );
		$coupon->set_amount( 0 );
		$coupon->set_free_shipping( true );
	} elseif ( 'percent' === $type ) {
		if ( $amount <= 0 || $amount > 100 ) {
			wp_send_json_error( array( 'message' => 'Процент скидки должен быть от 1 до 100.' ) );
		}
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( $amount );
		$coupon->set_free_shipping( false );
	} elseif ( 'fixed_cart' === $type ) {
		if ( $amount <= 0 ) {
			wp_send_json_error( array( 'message' => 'Укажите сумму скидки больше 0 ₽.' ) );
		}
		$coupon->set_discount_type( 'fixed_cart' );
		$coupon->set_amount( $amount );
		$coupon->set_free_shipping( false );
	} else {
		wp_send_json_error( array( 'message' => 'Неверный тип промокода.' ) );
	}

	$coupon->save();

	wp_send_json_success(
		array(
			'message'   => 'Промокод ' . strtoupper( $code ) . ' создан.',
			'rows_html' => mars2_render_promocodes_table_rows(),
		)
	);
} );

// AJAX: Удаление промокода.
add_action( 'wp_ajax_mars2_delete_coupon', function () {
	check_ajax_referer( 'mars2_cabinet_nonce', 'nonce' );

	if ( ! mars2_is_cabinet_admin() ) {
		wp_send_json_error( array( 'message' => 'Недостаточно прав.' ) );
	}

	$coupon_id = isset( $_POST['coupon_id'] ) ? absint( $_POST['coupon_id'] ) : 0;
	if ( ! $coupon_id || 'shop_coupon' !== get_post_type( $coupon_id ) ) {
		wp_send_json_error( array( 'message' => 'Промокод не найден.' ) );
	}

	$coupon = new WC_Coupon( $coupon_id );
	$coupon->delete( true );

	wp_send_json_success(
		array(
			'message'   => 'Промокод удалён.',
			'rows_html' => mars2_render_promocodes_table_rows(),
		)
	);
} );

// AJAX: Применение и удаление промокода прямо в корзине (работает через делегирование событий).
function mars2_ajax_apply_coupon() {
	check_ajax_referer( 'mars2_coupon_nonce', 'nonce' );
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Корзина недоступна.' ) );
	}

	$raw_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
	$code     = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $raw_code ) : strtolower( trim( $raw_code ) );

	if ( '' === $code ) {
		wp_send_json_error( array( 'message' => 'Введите промокод.' ) );
	}

	wc_clear_notices();
	$applied = WC()->cart->apply_coupon( $code );
	WC()->cart->calculate_totals();

	$err_notices = wc_get_notices( 'error' );
	wc_clear_notices();

	ob_start();
	woocommerce_cart_totals();
	$totals_html = ob_get_clean();

	if ( ! $applied || ! empty( $err_notices ) ) {
		$first = ! empty( $err_notices[0] ) ? $err_notices[0] : 'Промокод недействителен.';
		$msg   = is_array( $first ) ? ( $first['notice'] ?? 'Промокод недействителен.' ) : $first;
		wp_send_json_error(
			array(
				'message'     => wp_strip_all_tags( $msg ),
				'totals_html' => $totals_html,
			)
		);
	}

	wp_send_json_success(
		array(
			'message'     => 'Промокод ' . strtoupper( $code ) . ' применён.',
			'totals_html' => $totals_html,
		)
	);
}
add_action( 'wp_ajax_mars2_apply_coupon', 'mars2_ajax_apply_coupon' );
add_action( 'wp_ajax_nopriv_mars2_apply_coupon', 'mars2_ajax_apply_coupon' );

function mars2_ajax_remove_coupon() {
	check_ajax_referer( 'mars2_coupon_nonce', 'nonce' );
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Корзина недоступна.' ) );
	}

	$raw_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
	$code     = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $raw_code ) : strtolower( trim( $raw_code ) );

	if ( '' !== $code ) {
		WC()->cart->remove_coupon( $code );
		wc_clear_notices();
		WC()->cart->calculate_totals();
	}

	ob_start();
	woocommerce_cart_totals();
	$totals_html = ob_get_clean();

	wp_send_json_success( array( 'totals_html' => $totals_html ) );
}
add_action( 'wp_ajax_mars2_remove_coupon', 'mars2_ajax_remove_coupon' );
add_action( 'wp_ajax_nopriv_mars2_remove_coupon', 'mars2_ajax_remove_coupon' );

// Делегированные обработчики промокода в корзине (не слетают после AJAX-перерисовки totals).
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	$nonce = wp_create_nonce( 'mars2_coupon_nonce' );
	$ajax  = admin_url( 'admin-ajax.php' );
	?>
	<script>
	document.addEventListener('click', function (e) {
		var applyBtn = e.target.closest('#mars-cart-apply-coupon');
		if (applyBtn) {
			var input = document.getElementById('mars-cart-coupon-input');
			var msg   = document.getElementById('mars-cart-coupon-msg');
			var wrap  = document.getElementById('mars-cart-totals-wrapper');
			if (!input) return;

			var fd = new FormData();
			fd.append('action', 'mars2_apply_coupon');
			fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
			fd.append('coupon_code', input.value.trim());

			fetch('<?php echo esc_url( $ajax ); ?>', { method: 'POST', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res.data && res.data.totals_html && wrap) {
						wrap.innerHTML = res.data.totals_html;
					}
					var freshMsg = document.getElementById('mars-cart-coupon-msg');
					if (freshMsg && res.data && res.data.message) {
						freshMsg.hidden = false;
						freshMsg.textContent = res.data.message;
						freshMsg.className = 'mars-cart-coupon__msg ' + (res.success ? 'is-ok' : 'is-err');
					} else if (msg && res.data && res.data.message) {
						msg.hidden = false;
						msg.textContent = res.data.message;
					}
				});
			return;
		}

		var removeBtn = e.target.closest('[data-remove-coupon]');
		if (removeBtn) {
			var wrapRm = document.getElementById('mars-cart-totals-wrapper');
			var fdRm = new FormData();
			fdRm.append('action', 'mars2_remove_coupon');
			fdRm.append('nonce', '<?php echo esc_js( $nonce ); ?>');
			fdRm.append('coupon_code', removeBtn.getAttribute('data-remove-coupon'));

			fetch('<?php echo esc_url( $ajax ); ?>', { method: 'POST', body: fdRm })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res.success && res.data && res.data.totals_html && wrapRm) {
						wrapRm.innerHTML = res.data.totals_html;
					}
				});
		}
	});
	</script>
	<?php
} );