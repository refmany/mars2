/**
 * Файл: assets/js/catalog.js
 * Назначение: Логика фильтрации и бесконечной подгрузки товаров каталога:
 * - Выездная панель «ФИЛЬТР» на мобильных и планшетах
 * - Двойной ползунок диапазона цены + синхронизация с числовыми полями ОТ / ДО
 * - Подсчёт активных выбранных фильтров
 * - AJAX-фильтрация без перезагрузки страницы с сохранением параметров в URL (history.pushState)
 * - Бесконечная подгрузка следующих 40 товаров через IntersectionObserver
 *   с индикаторами «ЗАГРУЗКА…» и «ТОВАРЫ ЗАКОНЧИЛИСЬ» (включая режим новинок data-new-only="1").
 * Подключается: Через wp_enqueue_script('mars2-catalog') в functions.php.
 */

(function () {
	'use strict';

	const config = window.mars2Config || {
		ajaxUrl: '/wp-admin/admin-ajax.php',
		nonce: '',
		i18n: {}
	};

	const grid = document.getElementById('mars-products-grid');
	if (!grid) return;

	const filterForm = document.getElementById('mars-filters-form');
	const filterPanel = document.getElementById('mars-filters-panel');
	const filterBackdrop = document.getElementById('mars-filters-backdrop');
	const mobileFilterOpenBtn = document.getElementById('mars-mobile-filter-open');
	const mobileFilterCloseBtn = document.getElementById('mars-filters-close');
	const filterResetBtn = document.getElementById('mars-filters-reset');
	const orderbySelect = document.getElementById('mars-catalog-orderby');

	const filterCountBadges = [
		document.getElementById('mars-filters-count'),
		document.getElementById('mars-mobile-filter-count')
	].filter(Boolean);

	const foundCounterEl = document.getElementById('mars-catalog-found');
	const loaderEl = document.getElementById('mars-infinite-loader');
	const endEl = document.getElementById('mars-infinite-end');
	const sentinelEl = document.getElementById('mars-scroll-sentinel');

	// Элементы двойного ползунка цены.
	const minInput = document.getElementById('mars-price-min-input');
	const maxInput = document.getElementById('mars-price-max-input');
	const minRange = document.getElementById('mars-price-min-range');
	const maxRange = document.getElementById('mars-price-max-range');
	const sliderRangeFill = document.getElementById('mars-price-slider-range');

	const PRICE_MIN_LIMIT = 0;
	const PRICE_MAX_LIMIT = 150000;
	let isLoading = false;

	/* ==========================================================================
	   1. МОБИЛЬНАЯ ПАНЕЛЬ ФИЛЬТРОВ (ОТКРЫТИЕ / ЗАКРЫТИЕ)
	   ========================================================================== */
	function openMobileFilters() {
		if (!filterPanel) return;
		filterPanel.classList.add('is-open');
		if (filterBackdrop) filterBackdrop.hidden = false;
		if (mobileFilterOpenBtn) mobileFilterOpenBtn.setAttribute('aria-expanded', 'true');
		document.body.style.overflow = 'hidden';
	}

	function closeMobileFilters() {
		if (!filterPanel) return;
		filterPanel.classList.remove('is-open');
		if (filterBackdrop) filterBackdrop.hidden = true;
		if (mobileFilterOpenBtn) mobileFilterOpenBtn.setAttribute('aria-expanded', 'false');
		document.body.style.overflow = '';
	}

	if (mobileFilterOpenBtn) {
		mobileFilterOpenBtn.addEventListener('click', openMobileFilters);
	}
	if (mobileFilterCloseBtn) {
		mobileFilterCloseBtn.addEventListener('click', closeMobileFilters);
	}
	if (filterBackdrop) {
		filterBackdrop.addEventListener('click', closeMobileFilters);
	}
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && filterPanel && filterPanel.classList.contains('is-open')) {
			closeMobileFilters();
		}
	});

	/* ==========================================================================
	   2. ДВОЙНОЙ ПОЛЗУНОК ДИАПАЗОНА ЦЕНЫ
	   ========================================================================== */
	function updatePriceSliderVisual() {
		if (!minRange || !maxRange || !sliderRangeFill) return;
		const minVal = Number(minRange.value);
		const maxVal = Number(maxRange.value);
		const leftPercent = ((minVal - PRICE_MIN_LIMIT) / (PRICE_MAX_LIMIT - PRICE_MIN_LIMIT)) * 100;
		const rightPercent = 100 - ((maxVal - PRICE_MIN_LIMIT) / (PRICE_MAX_LIMIT - PRICE_MIN_LIMIT)) * 100;

		sliderRangeFill.style.left = Math.max(0, Math.min(100, leftPercent)) + '%';
		sliderRangeFill.style.right = Math.max(0, Math.min(100, rightPercent)) + '%';
	}

	if (minRange && maxRange && minInput && maxInput) {
		minRange.addEventListener('input', () => {
			let minVal = Number(minRange.value);
			const maxVal = Number(maxRange.value);
			if (minVal > maxVal) {
				minVal = maxVal;
				minRange.value = String(minVal);
			}
			minInput.value = String(minVal);
			updatePriceSliderVisual();
		});

		maxRange.addEventListener('input', () => {
			const minVal = Number(minRange.value);
			let maxVal = Number(maxRange.value);
			if (maxVal < minVal) {
				maxVal = minVal;
				maxRange.value = String(maxVal);
			}
			maxInput.value = String(maxVal);
			updatePriceSliderVisual();
		});

		minInput.addEventListener('change', () => {
			let val = Math.max(PRICE_MIN_LIMIT, Math.min(PRICE_MAX_LIMIT, Number(minInput.value || 0)));
			const maxVal = Number(maxInput.value || PRICE_MAX_LIMIT);
			if (val > maxVal) val = maxVal;
			minInput.value = String(val);
			minRange.value = String(val);
			updatePriceSliderVisual();
		});

		maxInput.addEventListener('change', () => {
			let val = Math.max(PRICE_MIN_LIMIT, Math.min(PRICE_MAX_LIMIT, Number(maxInput.value || PRICE_MAX_LIMIT)));
			const minVal = Number(minInput.value || PRICE_MIN_LIMIT);
			if (val < minVal) val = minVal;
			maxInput.value = String(val);
			maxRange.value = String(val);
			updatePriceSliderVisual();
		});

		updatePriceSliderVisual();
	}

	/* ==========================================================================
	   3. ПОДСЧЁТ ВЫБРАННЫХ ФИЛЬТРОВ И СБОР ПАРАМЕТРОВ
	   ========================================================================== */
	function collectFilterState() {
		const state = {
			size: [],
			color: [],
			category: [],
			brand: [],
			min_price: '',
			max_price: '',
			orderby: orderbySelect ? orderbySelect.value : (grid.getAttribute('data-orderby') || 'date'),
			new_only: grid.getAttribute('data-new-only') === '1' ? '1' : ''
		};

		// Если мы находимся на странице архива бренда (/brand/{slug}), сохраняем бренд.
		const fixedBrand = grid.getAttribute('data-brand');
		if (fixedBrand) {
			state.brand.push(fixedBrand);
		}

		let activeCount = 0;

		if (filterForm) {
			filterForm.querySelectorAll('input[name="size[]"]:checked').forEach((cb) => {
				state.size.push(cb.value);
				activeCount++;
			});

			filterForm.querySelectorAll('input[name="color[]"]:checked').forEach((cb) => {
				state.color.push(cb.value);
				activeCount++;
			});

			filterForm.querySelectorAll('input[name="category[]"]:checked').forEach((cb) => {
				state.category.push(cb.value);
				activeCount++;
			});

			const minVal = minInput ? Number(minInput.value || 0) : PRICE_MIN_LIMIT;
			const maxVal = maxInput ? Number(maxInput.value || PRICE_MAX_LIMIT) : PRICE_MAX_LIMIT;

			if (minVal > PRICE_MIN_LIMIT) {
				state.min_price = String(minVal);
				activeCount++;
			}
			if (maxVal < PRICE_MAX_LIMIT) {
				state.max_price = String(maxVal);
				activeCount++;
			}
		}

		filterCountBadges.forEach((badge) => {
			badge.textContent = String(activeCount);
			badge.setAttribute('data-count', String(activeCount));
		});

		return state;
	}

	/**
	 * Синхронизация выбранных фильтров с адресной строкой браузера.
	 */
	function syncStateToUrl(state) {
		if (!window.history || !window.history.pushState) return;
		const url = new URL(window.location.href);

		['size[]', 'color[]', 'category[]', 'min_price', 'max_price', 'orderby'].forEach((key) => {
			url.searchParams.delete(key);
		});

		state.size.forEach((v) => url.searchParams.append('size[]', v));
		state.color.forEach((v) => url.searchParams.append('color[]', v));
		state.category.forEach((v) => url.searchParams.append('category[]', v));

		if (state.min_price !== '') url.searchParams.set('min_price', state.min_price);
		if (state.max_price !== '') url.searchParams.set('max_price', state.max_price);
		if (state.orderby && state.orderby !== 'date') url.searchParams.set('orderby', state.orderby);

		window.history.pushState({}, '', url.toString());
	}

	/* ==========================================================================
	   4. AJAX-ЗАГРУЗКА ТОВАРОВ (ФИЛЬТРАЦИЯ + БЕСКОНЕЧНАЯ ПРОКРУТКА)
	   ========================================================================== */
	function fetchProducts({ paged = 1, append = false } = {}) {
		if (isLoading) return;
		isLoading = true;

		const state = collectFilterState();
		const perPage = Number(grid.getAttribute('data-per-page') || 40);

		if (loaderEl) loaderEl.hidden = false;
		if (endEl && !append) endEl.hidden = true;

		const body = new URLSearchParams();
		body.append('action', 'mars2_load_products');
		body.append('nonce', config.nonce);
		body.append('paged', String(paged));
		body.append('per_page', String(perPage));
		body.append('orderby', state.orderby);

		if (state.new_only === '1') {
			body.append('new_only', '1');
		}

		state.size.forEach((v) => body.append('size[]', v));
		state.color.forEach((v) => body.append('color[]', v));
		state.category.forEach((v) => body.append('category[]', v));
		state.brand.forEach((v) => body.append('brand[]', v));

		if (state.min_price !== '') body.append('min_price', state.min_price);
		if (state.max_price !== '') body.append('max_price', state.max_price);

		fetch(config.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then((res) => res.json())
			.then((response) => {
				if (!response || !response.success) return;

				const data = response.data;
				if (append) {
					if (data.html) {
						grid.insertAdjacentHTML('beforeend', data.html);
					}
				} else {
					grid.innerHTML =
						data.html ||
						'<div class="mars-empty-state"><p>По выбранным параметрам товары не найдены.</p></div>';
					syncStateToUrl(state);
				}

				grid.setAttribute('data-paged', String(data.paged));
				grid.setAttribute('data-max-pages', String(data.max_pages));

				if (foundCounterEl && typeof data.found_posts === 'number') {
					foundCounterEl.textContent = 'НАЙДЕНО ПОЗИЦИЙ: ' + data.found_posts;
				}

				if (endEl) {
					endEl.hidden = Boolean(data.has_more) || data.found_posts === 0;
				}
			})
			.finally(() => {
				isLoading = false;
				if (loaderEl) loaderEl.hidden = true;
			});
	}

	// Первичный подсчёт фильтров при загрузке страницы.
	collectFilterState();

	if (filterForm) {
		filterForm.addEventListener('submit', (e) => {
			e.preventDefault();
			closeMobileFilters();
			fetchProducts({ paged: 1, append: false });
		});
	}

	if (filterResetBtn && filterForm) {
		filterResetBtn.addEventListener('click', () => {
			filterForm.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
				cb.checked = false;
			});
			if (minInput && minRange) {
				minInput.value = String(PRICE_MIN_LIMIT);
				minRange.value = String(PRICE_MIN_LIMIT);
			}
			if (maxInput && maxRange) {
				maxInput.value = String(PRICE_MAX_LIMIT);
				maxRange.value = String(PRICE_MAX_LIMIT);
			}
			updatePriceSliderVisual();
			closeMobileFilters();
			fetchProducts({ paged: 1, append: false });
		});
	}

	if (orderbySelect) {
		orderbySelect.addEventListener('change', () => {
			grid.setAttribute('data-orderby', orderbySelect.value);
			fetchProducts({ paged: 1, append: false });
		});
	}

	/* ==========================================================================
	   5. БЕСКОНЕЧНАЯ ПОДГРУЗКА ПО 40 ТОВАРОВ ЧЕРЕЗ INTERSECTIONOBSERVER
	   ========================================================================== */
	if ('IntersectionObserver' in window && sentinelEl) {
		const infiniteObserver = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (!entry.isIntersecting || isLoading) return;

					const currentPaged = Number(grid.getAttribute('data-paged') || 1);
					const maxPages = Number(grid.getAttribute('data-max-pages') || 1);

					if (currentPaged < maxPages) {
						fetchProducts({ paged: currentPaged + 1, append: true });
					}
				});
			},
			{
				rootMargin: '320px 0px',
				threshold: 0
			}
		);

		infiniteObserver.observe(sentinelEl);
	}
})();