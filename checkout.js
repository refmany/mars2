/**
 * Файл: assets/js/checkout.js
 * Назначение: Логика оформления заказа (woocommerce/checkout/form-checkout.php):
 * - Взаимоисключающие чекбоксы «Самовывоз из магазина» (0 ₽ + карта Яндекса)
 *   и «Нужна доставка» (СДЭК — виджет карты ПВЗ + адресные поля)
 * - Пересчёт стоимости доставки через триггер WooCommerce `update_checkout`
 * - Обработка выбора ПВЗ СДЭК (через официальный виджет при наличии ключа CDEK_WIDGET_KEY
 *   или через быстрый выбор/ручной ввод адреса ПВЗ) и запись данных в скрытые поля заказа.
 * Подключается: Через wp_enqueue_script('mars2-checkout') в functions.php.
 */

(function () {
	'use strict';

	const selectorBox = document.getElementById('mars-delivery-selector');
	if (!selectorBox) return;

	const modeInput = document.getElementById('mars2_delivery_mode');
	const pvzCodeInput = document.getElementById('mars2_cdek_pvz_code');
	const pvzAddressInput = document.getElementById('mars2_cdek_pvz_address');
	const cdekCostInput = document.getElementById('mars2_cdek_cost');

	const pickupCheckbox = document.getElementById('mars-mode-pickup');
	const cdekCheckbox = document.getElementById('mars-mode-cdek');
	const pickupPanel = document.getElementById('mars-panel-pickup');
	const cdekPanel = document.getElementById('mars-panel-cdek');

	const pvzDisplayInput = document.getElementById('mars-cdek-pvz-display');
	const pvzSelectedBadge = document.getElementById('mars-cdek-selected-badge');
	const cdekCanvas = document.getElementById('mars-cdek-map-widget');

	/**
	 * Вызов стандартного события WooCommerce для пересчёта итогов и доставки.
	 */
	function triggerWooCommerceRecalc() {
		if (window.jQuery) {
			window.jQuery(document.body).trigger('update_checkout');
		}
	}

	/**
	 * Переключение взаимоисключающего режима: 'pickup' | 'cdek'.
	 */
	function setDeliveryMode(mode) {
		const isCdek = mode === 'cdek';

		if (pickupCheckbox) {
			pickupCheckbox.checked = !isCdek;
			const label = pickupCheckbox.closest('.mars-delivery-toggle');
			if (label) label.classList.toggle('is-active', !isCdek);
		}

		if (cdekCheckbox) {
			cdekCheckbox.checked = isCdek;
			const label = cdekCheckbox.closest('.mars-delivery-toggle');
			if (label) label.classList.toggle('is-active', isCdek);
		}

		if (pickupPanel) pickupPanel.hidden = isCdek;
		if (cdekPanel) cdekPanel.hidden = !isCdek;
		if (modeInput) modeInput.value = isCdek ? 'cdek' : 'pickup';

		if (isCdek) {
			initCdekWidgetIfAvailable();
		}

		triggerWooCommerceRecalc();
	}

	if (pickupCheckbox) {
		pickupCheckbox.addEventListener('change', () => {
			setDeliveryMode(pickupCheckbox.checked ? 'pickup' : 'cdek');
		});
	}

	if (cdekCheckbox) {
		cdekCheckbox.addEventListener('change', () => {
			setDeliveryMode(cdekCheckbox.checked ? 'cdek' : 'pickup');
		});
	}

	/**
	 * Запись выбранного ПВЗ СДЭК и обновление итогов заказа.
	 */
	function applyCdekPvzSelection({ code, address, cost }) {
		if (pvzCodeInput) pvzCodeInput.value = code || '';
		if (pvzAddressInput) pvzAddressInput.value = address || '';
		if (cdekCostInput && typeof cost !== 'undefined') {
			cdekCostInput.value = String(cost);
		}
		if (pvzDisplayInput) {
			pvzDisplayInput.value = address || '';
		}
		if (pvzSelectedBadge) {
			pvzSelectedBadge.textContent = code ? `ПВЗ: ${code} (${cost} ₽)` : 'АДРЕС УКАЗАН';
		}

		// Синхронизируем с основным полем адреса WooCommerce, если оно присутствует.
		const billingAddr = document.getElementById('billing_address_1');
		if (billingAddr && address) {
			billingAddr.value = address;
		}

		triggerWooCommerceRecalc();
	}

	// Обработка тестовых кнопок выбора ПВЗ (до подключения боевого ключа API).
	document.addEventListener('click', (e) => {
		const demoBtn = e.target.closest('.js-mars-select-demo-pvz');
		if (!demoBtn) return;

		e.preventDefault();
		applyCdekPvzSelection({
			code: demoBtn.getAttribute('data-pvz-code') || '',
			address: demoBtn.getAttribute('data-pvz-address') || '',
			cost: Number(demoBtn.getAttribute('data-pvz-cost') || 450)
		});
	});

	// Ручной ввод адреса доставки в поле ПВЗ.
	if (pvzDisplayInput) {
		pvzDisplayInput.addEventListener('change', () => {
			const val = pvzDisplayInput.value.trim();
			if (pvzAddressInput) pvzAddressInput.value = val;
			if (pvzSelectedBadge) {
				pvzSelectedBadge.textContent = val ? 'АДРЕС УКАЗАН' : 'ПВЗ НЕ ВЫБРАН';
			}
			triggerWooCommerceRecalc();
		});
	}

	/**
	 * Инициализация официального виджета СДЭК v3 (CDEKWidget), если задан валидный ключ.
	 */
	let cdekWidgetInitialized = false;
	function initCdekWidgetIfAvailable() {
		if (cdekWidgetInitialized || !cdekCanvas) return;

		const key = cdekCanvas.getAttribute('data-cdek-key') || '';
		if (!key || key === 'ССЫЛКА') return;

		if (typeof window.CDEKWidget === 'function') {
			cdekWidgetInitialized = true;
			cdekCanvas.innerHTML = '';

			new window.CDEKWidget({
				from: 'Ростов-на-Дону',
				root: 'mars-cdek-map-widget',
				apiKey: key,
				servicePath: '/wp-json/mars2/v1/cdek-service',
				defaultLocation: 'Ростов-на-Дону',
				onChoose: function (deliveryMode, tariff, address) {
					const pvzCode = address && address.code ? address.code : 'COURIER';
					const pvzAddr =
						address && address.address
							? `${address.city || ''}, ${address.address}`
							: '';
					const deliverySum =
						tariff && typeof tariff.delivery_sum !== 'undefined'
							? Number(tariff.delivery_sum)
							: 450;

					applyCdekPvzSelection({
						code: pvzCode,
						address: pvzAddr,
						cost: deliverySum
					});
				}
			});
		}
	}
})();