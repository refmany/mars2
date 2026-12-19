/**
 * Файл: assets/js/menu.js
 * Назначение: Глобальная интерактивность интерфейса MARS²:
 * - Выдвижное вертикальное меню (drawer) с фокус-ловушкой, закрытием по крестику, клику вне и Esc
 * - Выдвижная панель поиска WooCommerce в шапке
 * - Быстрое добавление товара в корзину из карточки (AJAX)
 * - Добавление/удаление товаров из избранного с обновлением счётчика в шапке (AJAX)
 * - Форма подписки на дропы в синем блоке (AJAX + проверка 152-ФЗ)
 * - Баннер согласия на использование cookie
 * - Алфавитный скролл-спай и плавный переход на странице брендов
 * - Переключение вкладок Вход/Регистрация, индикатор надёжности пароля и проверка совпадения паролей.
 * Подключается: Через wp_enqueue_script('mars2-menu') в functions.php.
 */

(function () {
	'use strict';

	const config = window.mars2Config || {
		ajaxUrl: '/wp-admin/admin-ajax.php',
		nonce: '',
		i18n: {}
	};

	/**
	 * Получение всех фокусируемых элементов внутри контейнера для фокус-ловушки.
	 */
	function getFocusableElements(container) {
		if (!container) return [];
		return Array.from(
			container.querySelectorAll(
				'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			)
		).filter((el) => !el.hasAttribute('hidden') && el.offsetParent !== null);
	}

	/* ==========================================================================
	   1. ВЕРТИКАЛЬНОЕ ВЫДВИЖНОЕ МЕНЮ (MENU DRAWER) С ФОКУС-ЛОВУШКОЙ
	   ========================================================================== */
	const burgerBtn = document.getElementById('mars-burger-btn');
	const drawer = document.getElementById('mars-menu-drawer');
	const drawerBackdrop = document.getElementById('mars-drawer-backdrop');
	const drawerCloseBtn = document.getElementById('mars-drawer-close');
	let lastFocusedBeforeDrawer = null;

	function openDrawer() {
		if (!drawer || !burgerBtn) return;
		lastFocusedBeforeDrawer = document.activeElement;
		drawer.hidden = false;
		if (drawerBackdrop) drawerBackdrop.hidden = false;
		burgerBtn.setAttribute('aria-expanded', 'true');
		document.body.style.overflow = 'hidden';

		requestAnimationFrame(() => {
			drawer.classList.add('is-open');
			const focusables = getFocusableElements(drawer);
			if (focusables.length) {
				focusables[0].focus();
			}
		});
	}

	function closeDrawer() {
		if (!drawer || !burgerBtn || drawer.hidden) return;
		drawer.classList.remove('is-open');
		burgerBtn.setAttribute('aria-expanded', 'false');
		document.body.style.overflow = '';

		setTimeout(() => {
			drawer.hidden = true;
			if (drawerBackdrop) drawerBackdrop.hidden = true;
			if (lastFocusedBeforeDrawer && typeof lastFocusedBeforeDrawer.focus === 'function') {
				lastFocusedBeforeDrawer.focus();
			}
		}, 240);
	}

	if (burgerBtn && drawer) {
		burgerBtn.addEventListener('click', () => {
			const isExpanded = burgerBtn.getAttribute('aria-expanded') === 'true';
			if (isExpanded) {
				closeDrawer();
			} else {
				openDrawer();
			}
		});

		if (drawerCloseBtn) {
			drawerCloseBtn.addEventListener('click', closeDrawer);
		}

		if (drawerBackdrop) {
			drawerBackdrop.addEventListener('click', closeDrawer);
		}

		// Фокус-ловушка и закрытие по Escape.
		drawer.addEventListener('keydown', (e) => {
			if (e.key === 'Escape') {
				e.preventDefault();
				closeDrawer();
				return;
			}

			if (e.key === 'Tab') {
				const focusables = getFocusableElements(drawer);
				if (!focusables.length) return;
				const first = focusables[0];
				const last = focusables[focusables.length - 1];

				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});
	}

	/* ==========================================================================
	   2. ВСТРОЕННЫЙ ЖИВОЙ ПОИСК ПО ВЕЩАМ (6 ПОЗИЦИЙ 2×3 С ЛИСТАНИЕМ) И ВЛОГУ
	   ========================================================================== */
	const searchToggleBtn = document.getElementById('mars-search-toggle');
	const searchBar = document.getElementById('mars-header-search');
	const searchCloseBtn = document.getElementById('mars-search-close');
	const searchInput = document.getElementById('mars-woocommerce-search-field');
	const searchForm = document.getElementById('mars-live-search-form');
	const searchResultsBox = document.getElementById('mars-search-results');
	const searchProductsGrid = document.getElementById('mars-search-products-grid');
	const searchProductsTitle = document.getElementById('mars-search-products-title');
	const searchPager = document.getElementById('mars-search-pager');
	const searchPrevBtn = document.getElementById('mars-search-prev');
	const searchNextBtn = document.getElementById('mars-search-next');
	const searchPageInfo = document.getElementById('mars-search-page-info');
	const searchVlogsList = document.getElementById('mars-search-vlogs-list');

	let searchDebounceTimer = null;
	let currentSearchQuery = '';
	let currentSearchPage = 1;
	let currentSearchMaxPages = 1;

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function renderLiveSearchResults(data) {
		if (!searchResultsBox || !searchProductsGrid || !searchVlogsList) return;

		const products = Array.isArray(data.products) ? data.products : [];
		const vlogs = Array.isArray(data.vlogs) ? data.vlogs : [];
		const totalProducts = Number(data.products_total || 0);
		currentSearchPage = Number(data.products_paged || 1);
		currentSearchMaxPages = Number(data.products_max_pages || 1);

		if (searchProductsTitle) {
			searchProductsTitle.textContent = `ВЕЩИ / ITEMS (${totalProducts})`;
		}

		if (searchPager && searchPageInfo && searchPrevBtn && searchNextBtn) {
			if (currentSearchMaxPages > 1) {
				searchPager.hidden = false;
				searchPageInfo.textContent = `${currentSearchPage} / ${currentSearchMaxPages}`;
				searchPrevBtn.disabled = currentSearchPage <= 1;
				searchNextBtn.disabled = currentSearchPage >= currentSearchMaxPages;
			} else {
				searchPager.hidden = true;
			}
		}

		if (products.length) {
			searchProductsGrid.innerHTML = products
				.map((item) => {
					const mediaHtml = item.image
						? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">`
						: '<span style="font-size:10px;font-weight:700;">MARS²</span>';
					const metaParts = [item.brand, item.sku].filter(Boolean).join(' // ');
					return `
						<a href="${escapeHtml(item.url)}" class="mars-search-item">
							<div class="mars-search-item__thumb">${mediaHtml}</div>
							<div class="mars-search-item__body">
								<span class="mars-search-item__meta">${escapeHtml(metaParts)}</span>
								<span class="mars-search-item__title">${escapeHtml(item.title)}</span>
								<span class="mars-search-item__price">${escapeHtml(item.price)}</span>
							</div>
						</a>
					`;
				})
				.join('');
		} else {
			searchProductsGrid.innerHTML =
				'<div class="mars-search-results__empty">ПОДХОДЯЩИХ ВЕЩЕЙ НЕ НАЙДЕНО.</div>';
		}

		if (vlogs.length) {
			searchVlogsList.innerHTML = vlogs
				.map(
					(vlog) => `
					<a href="${escapeHtml(vlog.url)}" class="mars-search-vlog">
						<div class="mars-search-vlog__top">
							<span>${escapeHtml(vlog.title)}</span>
							<span class="mars-search-vlog__date">${escapeHtml(vlog.date)}</span>
						</div>
						<p class="mars-search-vlog__excerpt">${escapeHtml(vlog.excerpt)}</p>
					</a>
				`
				)
				.join('');
		} else {
			searchVlogsList.innerHTML =
				'<div class="mars-search-results__empty">ПОДХОДЯЩИХ ЗАПИСЕЙ ВО ВЛОГЕ НЕ НАЙДЕНО.</div>';
		}

		searchResultsBox.hidden = false;
	}

	function executeLiveSearch(query, paged) {
		const trimmed = (query || '').trim();
		currentSearchQuery = trimmed;

		if (!trimmed) {
			if (searchResultsBox) searchResultsBox.hidden = true;
			return;
		}

		const formData = new URLSearchParams();
		formData.append('action', 'mars2_live_search');
		formData.append('nonce', config.nonce);
		formData.append('q', trimmed);
		formData.append('paged', String(paged || 1));

		fetch(config.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: formData.toString()
		})
			.then((res) => res.json())
			.then((response) => {
				if (response && response.success && response.data) {
					renderLiveSearchResults(response.data);
				}
			})
			.catch(() => {});
	}

	function openSearch() {
		if (!searchBar || !searchToggleBtn) return;
		searchBar.hidden = false;
		searchToggleBtn.setAttribute('aria-expanded', 'true');
		if (searchInput) {
			searchInput.focus();
			if (searchInput.value.trim()) {
				executeLiveSearch(searchInput.value, 1);
			}
		}
	}

	function closeSearch() {
		if (!searchBar || !searchToggleBtn || searchBar.hidden) return;
		searchBar.hidden = true;
		searchToggleBtn.setAttribute('aria-expanded', 'false');
		searchToggleBtn.focus();
	}

	if (searchToggleBtn && searchBar) {
		searchToggleBtn.addEventListener('click', () => {
			if (searchBar.hidden) {
				openSearch();
			} else {
				closeSearch();
			}
		});

		if (searchCloseBtn) {
			searchCloseBtn.addEventListener('click', closeSearch);
		}

		if (searchInput) {
			searchInput.addEventListener('input', () => {
				clearTimeout(searchDebounceTimer);
				searchDebounceTimer = setTimeout(() => {
					executeLiveSearch(searchInput.value, 1);
				}, 200);
			});
		}

		if (searchForm) {
			searchForm.addEventListener('submit', (e) => {
				if (searchInput && searchInput.value.trim()) {
					e.preventDefault();
					executeLiveSearch(searchInput.value, 1);
				}
			});
		}

		if (searchPrevBtn) {
			searchPrevBtn.addEventListener('click', () => {
				if (currentSearchPage > 1) {
					executeLiveSearch(currentSearchQuery, currentSearchPage - 1);
				}
			});
		}

		if (searchNextBtn) {
			searchNextBtn.addEventListener('click', () => {
				if (currentSearchPage < currentSearchMaxPages) {
					executeLiveSearch(currentSearchQuery, currentSearchPage + 1);
				}
			});
		}

		document.addEventListener('keydown', (e) => {
			if (e.key === 'Escape' && !searchBar.hidden) {
				closeSearch();
			}
		});
	}

	/* ==========================================================================
	   3. БЫСТРОЕ ДОБАВЛЕНИЕ В КОРЗИНУ ИЗ КАРТОЧКИ (AJAX)
	   ========================================================================== */
	document.addEventListener('click', (e) => {
		const btn = e.target.closest('.js-mars-quick-add');
		if (!btn) return;

		e.preventDefault();
		if (btn.disabled) return;

		const productId = btn.getAttribute('data-product-id');
		if (!productId) return;

		const originalText = btn.textContent.trim();
		btn.disabled = true;
		btn.textContent = '…';

		const formData = new URLSearchParams();
		formData.append('action', 'mars2_add_to_cart');
		formData.append('nonce', config.nonce);
		formData.append('product_id', productId);
		formData.append('quantity', '1');

		fetch(config.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: formData.toString()
		})
			.then((res) => res.json())
			.then((response) => {
				if (response && response.success) {
					if (response.data && response.data.redirect) {
						window.location.href = response.data.redirect;
						return;
					}
					btn.textContent = (config.i18n && config.i18n.addedToCart) || 'В корзине ✓';
					const cartBadges = document.querySelectorAll('.mars-header__cart-count');
					cartBadges.forEach((badge) => {
						badge.textContent = String(response.data.cart_count || 0);
					});
					setTimeout(() => {
						btn.textContent = originalText;
						btn.disabled = false;
					}, 1400);
				} else {
					btn.textContent = originalText;
					btn.disabled = false;
				}
			})
			.catch(() => {
				btn.textContent = originalText;
				btn.disabled = false;
			});
	});

	/* ==========================================================================
	   4. ИЗБРАННОЕ (WISHLIST AJAX)
	   ========================================================================== */
	const svgHeartOutline =
		'<svg class="mars-icon mars-icon--heart" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="12,20 3,11 3,5 8,5 12,9 16,5 21,5 21,11"/></svg>';
	const svgHeartFilled =
		'<svg class="mars-icon mars-icon--heart-filled" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"><polygon points="12,20 3,11 3,5 8,5 12,9 16,5 21,5 21,11"/></svg>';

	document.addEventListener('click', (e) => {
		const wishBtn = e.target.closest('.mars-card__wish-btn, .mars-product__wish-btn');
		if (!wishBtn) return;

		e.preventDefault();
		const productId = wishBtn.getAttribute('data-product-id');
		if (!productId) return;

		const formData = new URLSearchParams();
		formData.append('action', 'mars2_toggle_wishlist');
		formData.append('nonce', config.nonce);
		formData.append('product_id', productId);

		fetch(config.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: formData.toString()
		})
			.then((res) => res.json())
			.then((response) => {
				if (!response || !response.success) return;

				const added = Boolean(response.data.added);
				const count = Number(response.data.count || 0);

				// Обновляем все кнопки для этого товара на странице.
				document.querySelectorAll(`[data-product-id="${productId}"].mars-card__wish-btn, [data-product-id="${productId}"].mars-product__wish-btn`).forEach((btn) => {
					btn.classList.toggle('is-active', added);
					btn.setAttribute('aria-pressed', added ? 'true' : 'false');

					if (btn.classList.contains('mars-product__wish-btn')) {
						btn.innerHTML = (added ? svgHeartFilled : svgHeartOutline) + '<span>' + (added ? 'В ИЗБРАННОМ' : 'В ИЗБРАННОЕ') + '</span>';
					} else {
						btn.innerHTML = added ? svgHeartFilled : svgHeartOutline;
					}
				});

				// Обновляем счётчик в шапке.
				document.querySelectorAll('.mars-header__wishlist-count').forEach((badge) => {
					badge.textContent = String(count);
					badge.setAttribute('data-count', String(count));
				});
			});
	});

	/* ==========================================================================
	   5. ПОДПИСКА НА ДРОПЫ (СИНИЙ БЛОК #0B2BE0)
	   ========================================================================== */
	const subscribeForm = document.getElementById('mars-subscribe-form');
	const subscribeStatus = document.getElementById('mars-subscribe-status');

	if (subscribeForm && subscribeStatus) {
		subscribeForm.addEventListener('submit', (e) => {
			e.preventDefault();

			const emailInput = subscribeForm.querySelector('input[name="email"]');
			const consentInput = subscribeForm.querySelector('input[name="consent"]');
			const emailVal = emailInput ? emailInput.value.trim() : '';
			const consentVal = consentInput && consentInput.checked ? '1' : '0';

			if (!emailVal || !emailVal.includes('@')) {
				subscribeStatus.textContent = 'ВВЕДИТЕ КОРРЕКТНЫЙ EMAIL.';
				return;
			}
			if (consentVal !== '1') {
				subscribeStatus.textContent = 'ПОДТВЕРДИТЕ СОГЛАСИЕ НА ОБРАБОТКУ ДАННЫХ (152-ФЗ).';
				return;
			}

			subscribeStatus.textContent = (config.i18n && config.i18n.loading) || 'ЗАГРУЗКА…';

			const formData = new URLSearchParams();
			formData.append('action', 'mars2_subscribe_drop');
			formData.append('nonce', config.nonce);
			formData.append('email', emailVal);
			formData.append('consent', consentVal);

			fetch(config.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: formData.toString()
			})
				.then((res) => res.json())
				.then((response) => {
					if (response && response.success) {
						subscribeStatus.textContent = response.data.message;
						subscribeForm.reset();
					} else {
						subscribeStatus.textContent =
							(response && response.data && response.data.message) ||
							'ОШИБКА ОТПРАВКИ.';
					}
				})
				.catch(() => {
					subscribeStatus.textContent = 'ОШИБКА СЕТИ. ПОВТОРИТЕ ПОПЫТКУ.';
				});
		});
	}

	/* ==========================================================================
	   6. БАННЕР СОГЛАСИЯ COOKIE
	   ========================================================================== */
	const cookieBanner = document.getElementById('mars-cookie-banner');
	const cookieAccept = document.getElementById('mars-cookie-accept');
	const cookieDecline = document.getElementById('mars-cookie-decline');

	function setCookieConsent(value) {
		const maxAge = 180 * 24 * 60 * 60;
		document.cookie = `mars2_cookie_consent=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`;
		if (cookieBanner) {
			cookieBanner.hidden = true;
		}
	}

	if (cookieBanner) {
		if (cookieAccept) {
			cookieAccept.addEventListener('click', () => setCookieConsent('all'));
		}
		if (cookieDecline) {
			cookieDecline.addEventListener('click', () => setCookieConsent('necessary'));
		}
	}

	/* ==========================================================================
	   7. АЛФАВИТНАЯ ФИЛЬТРАЦИЯ ПЕРЕЧНЯ БРЕНДОВ НА СТРАНИЦЕ /brands/
	   ========================================================================== */
	const brandDirectory = document.querySelector('.mars-brands-widget--full[data-brand-directory]');
	if (brandDirectory) {
		const filterTriggers = Array.from(brandDirectory.querySelectorAll('[data-filter-letter]'));
		const brandItems = Array.from(brandDirectory.querySelectorAll('[data-brand-letter]'));

		filterTriggers.forEach((trigger) => {
			trigger.addEventListener('click', (e) => {
				e.preventDefault();
				const selected = trigger.getAttribute('data-filter-letter') || 'ALL';

				filterTriggers.forEach((btn) => {
					btn.classList.toggle('is-active', btn.getAttribute('data-filter-letter') === selected);
				});

				brandItems.forEach((item) => {
					const itemLetter = item.getAttribute('data-brand-letter');
					item.hidden = selected !== 'ALL' && itemLetter !== selected;
				});
			});
		});
	}

	/* ==========================================================================
	   8. ЛИЧНЫЙ КАБИНЕТ: ВКЛАДКИ ВХОД/РЕГИСТРАЦИЯ И ПРОВЕРКА ПАРОЛЯ
	   ========================================================================== */
	const authTabButtons = document.querySelectorAll('.mars-auth-tabs__btn');
	const authPanels = document.querySelectorAll('.mars-auth-panel');

	if (authTabButtons.length && authPanels.length) {
		authTabButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				const targetId = btn.getAttribute('aria-controls');
				authTabButtons.forEach((b) => {
					const isCurrent = b === btn;
					b.classList.toggle('is-active', isCurrent);
					b.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
				});
				authPanels.forEach((panel) => {
					const isMatch = panel.id === targetId;
					panel.classList.toggle('is-active', isMatch);
					panel.hidden = !isMatch;
				});
			});
		});
	}

	const regPasswordInput = document.getElementById('reg_password');
	const regPasswordConfirm = document.getElementById('reg_password_2');
	const pwMeter = document.getElementById('mars-pw-meter');
	const pwLabel = document.getElementById('mars-pw-label');
	const pwMatchHint = document.getElementById('mars-pw-match-hint');
	const registerForm = document.getElementById('mars-register-form');

	function evaluatePasswordStrength(pw) {
		if (!pw) return 0;
		let score = 0;
		if (pw.length >= 8) score++;
		if (/[A-ZА-Я]/.test(pw) && /[a-zа-я]/.test(pw)) score++;
		if (/[0-9]/.test(pw) && /[^A-Za-zА-Яа-я0-9]/.test(pw)) score++;
		return Math.max(1, Math.min(3, score));
	}

	if (regPasswordInput && pwMeter && pwLabel) {
		regPasswordInput.addEventListener('input', () => {
			const val = regPasswordInput.value;
			const level = evaluatePasswordStrength(val);
			pwMeter.setAttribute('data-strength', String(level));

			if (level === 0) {
				pwLabel.textContent = '';
			} else if (level === 1) {
				pwLabel.textContent = (config.i18n && config.i18n.pwWeak) || 'СЛАБЫЙ ПАРОЛЬ';
			} else if (level === 2) {
				pwLabel.textContent = (config.i18n && config.i18n.pwMedium) || 'СРЕДНИЙ ПАРОЛЬ';
			} else {
				pwLabel.textContent = (config.i18n && config.i18n.pwStrong) || 'НАДЁЖНЫЙ ПАРОЛЬ';
			}
		});
	}

	if (regPasswordInput && regPasswordConfirm && pwMatchHint) {
		const checkMatch = () => {
			if (!regPasswordConfirm.value) {
				pwMatchHint.textContent = '';
				pwMatchHint.classList.remove('is-error');
				return true;
			}
			const matches = regPasswordInput.value === regPasswordConfirm.value;
			pwMatchHint.textContent = matches
				? ''
				: (config.i18n && config.i18n.pwMismatch) || 'ПАРОЛИ НЕ СОВПАДАЮТ';
			pwMatchHint.classList.toggle('is-error', !matches);
			return matches;
		};

		regPasswordConfirm.addEventListener('input', checkMatch);
		regPasswordInput.addEventListener('input', checkMatch);

		if (registerForm) {
			registerForm.addEventListener('submit', (e) => {
				if (!checkMatch()) {
					e.preventDefault();
					regPasswordConfirm.focus();
				}
			});
		}
	}

	/* ==========================================================================
	   9. СКРЫТИЕ ИКОНКИ БИТОГО ФОТО ДЛЯ ЗАГЛУШЕК PLACEHOLDER_*.jpg
	   ========================================================================== */
	function hideBrokenPlaceholder(img) {
		if (!img || img.tagName !== 'IMG') return;
		const src = img.getAttribute('src') || '';
		if (src.indexOf('PLACEHOLDER_') !== -1 || img.classList.contains('mars-lookbook__img') || img.classList.contains('mars-hero__main-img') || Boolean(img.closest('.mars-about-zigzag__media'))) {
			img.style.opacity = '0';
		}
	}

	document.addEventListener(
		'error',
		(e) => {
			hideBrokenPlaceholder(e.target);
		},
		true
	);

	document.querySelectorAll('img[src*="PLACEHOLDER_"]').forEach((img) => {
		if (img.complete && img.naturalWidth === 0) {
			img.style.opacity = '0';
		}
	});
})();
