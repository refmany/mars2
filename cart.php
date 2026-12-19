<?php
/**
 * Шаблон корзины MARS² с обязательным выбором способа получения (пустые чек-бары при входе)
 * и встроенным блоком выбора ПВЗ СДЭК с интерактивной картой.
 *
 * @package mars2
 */

defined( 'ABSPATH' ) || exit;

if ( WC()->cart->is_empty() ) {
	wc_get_template( 'cart/cart-empty.php' );
	return;
}

$delivery      = function_exists( 'mars2_get_delivery_state' ) ? mars2_get_delivery_state() : array( 'mode' => '', 'pvz_code' => '', 'pvz_address' => '', 'pvz_city' => 'Ростов-на-Дону', 'cost' => 0 );
$items_count   = WC()->cart->get_cart_contents_count();
$store_address = get_theme_mod( 'mars2_store_address', 'г. Ростов-на-Дону, пр. Будённовский, д. 35' );

do_action( 'woocommerce_before_cart' );
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<div class="mars-cart-page">
	<div class="mars-account-section__head">
		<h1 class="mars-account-section__title"><?php esc_html_e( 'КОРЗИНА', 'mars2' ); ?></h1>
		<span class="mars-account-section__count"><?php echo esc_html( $items_count ); ?> POS.</span>
	</div>

	<div class="mars-cart-layout">
		<!-- Левая колонка: товары + блок «Способ получения» + встроенный блок СДЭК ровно под ним -->
		<div class="mars-cart-main">
			<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
				<div class="mars-cart-items">
					<?php
					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
						$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

						if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 ) {
							continue;
						}

						$product_permalink = $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '';
						$thumbnail         = $_product->get_image( 'woocommerce_thumbnail' );
						$size_label        = ! empty( $cart_item['mars2_size'] ) ? $cart_item['mars2_size'] : '';
						?>
						<div class="mars-cart-item">
							<div class="mars-cart-item__media">
								<?php if ( $product_permalink ) : ?>
									<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
								<?php else : ?>
									<?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endif; ?>
							</div>

							<div class="mars-cart-item__body">
								<div class="mars-cart-item__top">
									<h2 class="mars-cart-item__title">
										<?php if ( $product_permalink ) : ?>
											<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo esc_html( $_product->get_name() ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $_product->get_name() ); ?>
										<?php endif; ?>
									</h2>

									<a
										href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>"
										class="mars-cart-item__remove"
										aria-label="<?php esc_attr_e( 'Удалить позицию', 'mars2' ); ?>"
									>✕</a>
								</div>

								<?php if ( $size_label ) : ?>
									<div class="mars-cart-item__meta">РАЗМЕР: <?php echo esc_html( $size_label ); ?></div>
								<?php endif; ?>

								<div class="mars-cart-item__bottom">
									<div class="mars-cart-item__qty">
										<span>КОЛ-ВО: <?php echo esc_html( $cart_item['quantity'] ); ?></span>
									</div>
									<div class="mars-cart-item__price">
										<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</form>

			<!-- Чек-бар выбора способа получения (обязательное поле: при первом входе оба чек-бара пустые) -->
			<div class="mars-delivery-checkbar" id="mars-delivery-checkbar">
				<div class="mars-delivery-checkbar__head">
					<span>СПОСОБ ПОЛУЧЕНИЯ // DELIVERY <abbr class="mars-req" title="Обязательно">*</abbr></span>
					<span class="mars-delivery-checkbar__hint" id="mars-delivery-hint" <?php echo '' === $delivery['mode'] ? '' : 'hidden'; ?>>
						<?php echo '' === $delivery['mode'] ? esc_html__( 'ОБЯЗАТЕЛЬНО ВЫБЕРИТЕ СПОСОБ', 'mars2' ) : ''; ?>
					</span>
				</div>

				<label class="mars-delivery-option <?php echo 'pickup' === $delivery['mode'] ? 'is-selected' : ''; ?>">
					<input
						type="radio"
						name="mars2_cart_delivery_choice"
						value="pickup"
						autocomplete="off"
						<?php checked( 'pickup', $delivery['mode'] ); ?>
					>
					<span class="mars-delivery-option__box" aria-hidden="true"></span>
					<span class="mars-delivery-option__info">
						<strong>Самовывоз из магазина MARS²</strong>
						<small><?php echo esc_html( $store_address ); ?></small>
					</span>
					<span class="mars-delivery-option__price">0 ₽</span>
				</label>

				<label class="mars-delivery-option <?php echo 'cdek' === $delivery['mode'] ? 'is-selected' : ''; ?>" id="mars-cdek-trigger-row">
					<input
						type="radio"
						name="mars2_cart_delivery_choice"
						value="cdek"
						autocomplete="off"
						<?php checked( 'cdek', $delivery['mode'] ); ?>
					>
					<span class="mars-delivery-option__box" aria-hidden="true"></span>
					<span class="mars-delivery-option__info">
						<strong>Доставка СДЭК (до пункта выдачи)</strong>
						<small id="mars-cdek-selected-pvz-label">
							<?php
							if ( 'cdek' === $delivery['mode'] && ! empty( $delivery['pvz_address'] ) ) {
								echo esc_html( 'ПВЗ: ' . $delivery['pvz_address'] );
							} else {
								esc_html_e( 'Нажмите, чтобы выбрать ПВЗ СДЭК и рассчитать доставку', 'mars2' );
							}
							?>
						</small>
					</span>
					<span class="mars-delivery-option__price" id="mars-cdek-option-price">
						<?php echo ( 'cdek' === $delivery['mode'] && $delivery['cost'] > 0 ) ? esc_html( number_format( (float) $delivery['cost'], 0, ',', ' ' ) . ' ₽' ) : 'ВЫБРАТЬ ПВЗ'; ?>
					</span>
				</label>
			</div>

			<!-- Встроенный блок СДЭК: появляется ТОЛЬКО при выборе «Доставка СДЭК», ровно по границам блока выше -->
			<div class="mars-cdek-inline-block" id="mars-cdek-inline-block" <?php echo 'cdek' === $delivery['mode'] ? '' : 'hidden'; ?>>
				<div class="mars-cdek-inline-block__head">
					<span class="mars-cdek-inline-block__kicker">CDEK LOGISTICS // ВЫБОР ПВЗ И РАСЧЁТ ДОСТАВКИ</span>
				</div>

				<div class="mars-cdek-inline-block__toolbar">
					<input
						type="text"
						id="mars-cdek-city-input"
						class="mars-form__input"
						value="<?php echo esc_attr( $delivery['pvz_city'] ?: 'Ростов-на-Дону' ); ?>"
						placeholder="Введите город (например: Москва, Санкт-Петербург, Ростов-на-Дону)"
					>
					<button type="button" class="mars-btn mars-btn--primary" id="mars-cdek-search-city-btn">НАЙТИ ПВЗ</button>
				</div>

				<div class="mars-cdek-inline-block__body">
					<div id="mars-cdek-widget-container" class="mars-cdek-inline-block__map"></div>
					<div class="mars-cdek-inline-block__list" id="mars-cdek-pvz-list"></div>
				</div>
			</div>
		</div>

		<!-- Правая колонка: CART TOTALS / ИТОГ КОРЗИНЫ -->
		<aside class="mars-cart-sidebar" id="mars-cart-totals-wrapper">
			<?php woocommerce_cart_totals(); ?>
		</aside>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var ajaxUrl     = (window.mars2Config && mars2Config.ajaxUrl) ? mars2Config.ajaxUrl : '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
	var nonce       = (window.mars2Config && mars2Config.nonce) ? mars2Config.nonce : '<?php echo esc_js( wp_create_nonce( 'mars2_ajax_nonce' ) ); ?>';

	var checkbar    = document.getElementById('mars-delivery-checkbar');
	var hintEl      = document.getElementById('mars-delivery-hint');
	var inlineBlock = document.getElementById('mars-cdek-inline-block');
	var cityInput   = document.getElementById('mars-cdek-city-input');
	var searchBtn   = document.getElementById('mars-cdek-search-city-btn');
	var pvzListEl   = document.getElementById('mars-cdek-pvz-list');
	var mapBox      = document.getElementById('mars-cdek-widget-container');
	var totalsWrap  = document.getElementById('mars-cart-totals-wrapper');
	var pvzLabel    = document.getElementById('mars-cdek-selected-pvz-label');
	var optionPrice = document.getElementById('mars-cdek-option-price');

	var currentMode = <?php echo wp_json_encode( (string) $delivery['mode'] ); ?>;
	var hasPvz      = <?php echo ( 'cdek' === $delivery['mode'] && ! empty( $delivery['pvz_code'] ) ) ? 'true' : 'false'; ?>;
	var loadedOnce  = false;
	var leafletMap  = null;
	var markersMap  = {};

	function initOrUpdateLeaflet(points, resolvedCity) {
		if (!mapBox) return;

		if (typeof window.L === 'undefined') {
			mapBox.innerHTML = '<div class="mars-cdek-inline-block__loading">Выберите ПВЗ СДЭК из списка справа.</div>';
			return;
		}

		if (!leafletMap) {
			leafletMap = L.map(mapBox, {
				scrollWheelZoom: false,
				attributionControl: false
			}).setView([points[0].lat, points[0].lon], 12);

			L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 18
			}).addTo(leafletMap);
		} else {
			Object.keys(markersMap).forEach(function (k) {
				leafletMap.removeLayer(markersMap[k]);
			});
			markersMap = {};
			leafletMap.setView([points[0].lat, points[0].lon], 12);
		}

		setTimeout(function () {
			if (leafletMap) leafletMap.invalidateSize();
		}, 120);

		var bounds = [];
		points.forEach(function (pvz) {
			bounds.push([pvz.lat, pvz.lon]);
			var pinIcon = L.divIcon({
				className: 'mars-cdek-map-pin',
				html: '<span></span>',
				iconSize: [16, 16],
				iconAnchor: [8, 8]
			});

			var marker = L.marker([pvz.lat, pvz.lon], { icon: pinIcon }).addTo(leafletMap);
			var popupHtml =
				'<div class="mars-cdek-popup">' +
					'<strong>ПВЗ СДЭК #' + pvz.code + '</strong>' +
					'<p>' + pvz.address + '</p>' +
					'<div class="mars-cdek-popup__foot">' +
						'<b>' + pvz.cost + ' ₽</b>' +
						'<button type="button" class="mars-btn mars-btn--primary" data-pick-pvz="' + pvz.code + '">ВЫБРАТЬ</button>' +
					'</div>' +
				'</div>';

			marker.bindPopup(popupHtml);
			marker.on('popupopen', function () {
				var btn = document.querySelector('[data-pick-pvz="' + pvz.code + '"]');
				if (btn) {
					btn.addEventListener('click', function () {
						selectPvzItem(pvz, resolvedCity);
						marker.closePopup();
					});
				}
			});

			markersMap[pvz.code] = marker;
		});

		if (bounds.length > 1) {
			leafletMap.fitBounds(bounds, { padding: [24, 24], maxZoom: 13 });
		}
	}

	function selectPvzItem(pvz, resolvedCity) {
		document.querySelectorAll('.mars-cdek-pvz-card').forEach(function (c) {
			c.classList.toggle('is-chosen', c.getAttribute('data-code') === pvz.code);
		});

		if (leafletMap && markersMap[pvz.code]) {
			leafletMap.setView([pvz.lat, pvz.lon], 15);
		}

		if (pvzLabel) pvzLabel.textContent = 'ПВЗ: ' + pvz.address;
		if (optionPrice) optionPrice.textContent = pvz.cost + ' ₽';
		if (hintEl) hintEl.hidden = true;
		if (checkbar) checkbar.classList.remove('is-error');

		currentMode = 'cdek';
		hasPvz = true;

		syncDeliveryState({
			mode: 'cdek',
			pvz_code: pvz.code,
			pvz_address: pvz.address,
			pvz_city: resolvedCity,
			cost: pvz.cost
		});
	}

	function syncDeliveryState(payload) {
		var formData = new FormData();
		formData.append('action', 'mars2_set_cart_delivery');
		formData.append('nonce', nonce);
		formData.append('mode', payload.mode);
		formData.append('pvz_code', payload.pvz_code || '');
		formData.append('pvz_address', payload.pvz_address || '');
		formData.append('pvz_city', payload.pvz_city || '');
		formData.append('cost', payload.cost || 0);

		fetch(ajaxUrl, { method: 'POST', body: formData })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.success && res.data && totalsWrap) {
					totalsWrap.innerHTML = res.data.totals_html;
				}
			});
	}

	function fetchCdekPvz(cityName) {
		var cleanCity = (cityName || '').trim() || 'Ростов-на-Дону';
		if (pvzListEl) {
			pvzListEl.innerHTML = '<div class="mars-cdek-inline-block__loading">ЗАГРУЗКА ПВЗ И РАСЧЁТ ДОСТАВКИ СДЭК…</div>';
		}

		var fd = new FormData();
		fd.append('action', 'mars2_cdek_search_pvz');
		fd.append('nonce', nonce);
		fd.append('city', cleanCity);

		fetch(ajaxUrl, { method: 'POST', body: fd })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res.success || !res.data || !res.data.points || !res.data.points.length) {
					var errMsg = (res.data && res.data.message) ? res.data.message : 'ПВЗ СДЭК не найдены.';
					pvzListEl.innerHTML = '<div class="mars-cdek-inline-block__loading">' + errMsg + '</div>';
					return;
				}

				var resolvedCity = res.data.city || cleanCity;
				var points = res.data.points;
				loadedOnce = true;

				initOrUpdateLeaflet(points, resolvedCity);
				pvzListEl.innerHTML = '';

				points.forEach(function (pvz) {
					var card = document.createElement('div');
					card.className = 'mars-cdek-pvz-card';
					card.setAttribute('data-code', pvz.code);
					card.innerHTML =
						'<div class="mars-cdek-pvz-card__info">' +
							'<strong>ПВЗ СДЭК #' + pvz.code + '</strong>' +
							'<span>' + pvz.address + '</span>' +
							(pvz.work_time ? '<small>' + pvz.work_time + ' • ' + pvz.period + '</small>' : '') +
						'</div>' +
						'<div class="mars-cdek-pvz-card__right">' +
							'<span class="mars-cdek-pvz-card__cost">' + pvz.cost + ' ₽</span>' +
							'<button type="button" class="mars-btn mars-btn--primary">ВЫБРАТЬ</button>' +
						'</div>';

					card.addEventListener('click', function (e) {
						if (e.target.tagName !== 'BUTTON' && leafletMap && markersMap[pvz.code]) {
							leafletMap.setView([pvz.lat, pvz.lon], 15);
							markersMap[pvz.code].openPopup();
						}
					});

					card.querySelector('button').addEventListener('click', function () {
						selectPvzItem(pvz, resolvedCity);
					});

					pvzListEl.appendChild(card);
				});
			})
			.catch(function () {
				pvzListEl.innerHTML = '<div class="mars-cdek-inline-block__loading">Ошибка соединения с API СДЭК. Повторите запрос.</div>';
			});
	}

	document.querySelectorAll('input[name="mars2_cart_delivery_choice"]').forEach(function (radio) {
		radio.addEventListener('change', function () {
			document.querySelectorAll('.mars-delivery-option').forEach(function (el) {
				el.classList.remove('is-selected');
			});
			this.closest('.mars-delivery-option').classList.add('is-selected');

			if (hintEl) hintEl.hidden = true;
			if (checkbar) checkbar.classList.remove('is-error');

			if (this.value === 'pickup') {
				currentMode = 'pickup';
				hasPvz = false;
				if (inlineBlock) inlineBlock.hidden = true;
				if (pvzLabel) pvzLabel.textContent = 'Нажмите, чтобы выбрать ПВЗ СДЭК и рассчитать доставку';
				if (optionPrice) optionPrice.textContent = 'ВЫБРАТЬ ПВЗ';

				syncDeliveryState({
					mode: 'pickup',
					pvz_code: '',
					pvz_address: '',
					cost: 0
				});
			} else if (this.value === 'cdek') {
				currentMode = 'cdek';
				if (inlineBlock) inlineBlock.hidden = false;
				if (hintEl) {
					hintEl.textContent = 'ВЫБЕРИТЕ ПВЗ СДЭК НИЖЕ';
					hintEl.hidden = false;
				}
				if (!loadedOnce) {
					fetchCdekPvz(cityInput ? cityInput.value : 'Ростов-на-Дону');
				} else if (leafletMap) {
					setTimeout(function () { leafletMap.invalidateSize(); }, 100);
				}
			}
		});
	});

	if (currentMode === 'cdek' && inlineBlock && !inlineBlock.hidden) {
		fetchCdekPvz(cityInput ? cityInput.value : 'Ростов-на-Дону');
	}

	if (searchBtn) {
		searchBtn.addEventListener('click', function () {
			fetchCdekPvz(cityInput.value);
		});
	}
	if (cityInput) {
		cityInput.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				fetchCdekPvz(cityInput.value);
			}
		});
	}

	// Жёсткая блокировка перехода к оплате без выбора чек-бара (как пустое обязательное поле).
	document.addEventListener('click', function (e) {
		var checkoutBtn = e.target.closest('.checkout-button');
		if (!checkoutBtn) return;

		if (!currentMode || (currentMode === 'cdek' && !hasPvz)) {
			e.preventDefault();
			e.stopPropagation();

			if (checkbar) {
				checkbar.classList.add('is-error');
				checkbar.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
			if (hintEl) {
				hintEl.textContent = currentMode === 'cdek'
					? 'ОБЯЗАТЕЛЬНО ВЫБЕРИТЕ ПВЗ СДЭК ИЗ СПИСКА НИЖЕ'
					: 'ОБЯЗАТЕЛЬНО ВЫБЕРИТЕ СПОСОБ ПОЛУЧЕНИЯ';
				hintEl.hidden = false;
			}
		}
	});
});
</script>