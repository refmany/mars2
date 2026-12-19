/**
 * Файл: assets/js/card-slider.js
 * Назначение: Интерактивные галереи и аккордеоны товаров:
 * 1) Мини-слайдер фотографий в карточках каталога (свайп пальцем и клик по точкам-индикаторам,
 *    как в мобильной версии Яндекс Маркета, с делегированием событий для динамически подгружаемых карточек)
 * 2) Галерея на странице товара (переключение по миниатюрам, свайп на мобильных, полноэкранный зум по клику)
 * 3) Аккордеоны «Уходовые рекомендации» и «Как подобрать размер» с плавной анимацией и поддержкой клавиатуры.
 * Подключается: Через wp_enqueue_script('mars2-card-slider') в functions.php.
 */

(function () {
	'use strict';

	/**
	 * Переключение активного слайда и точки в карточке товара.
	 */
	function setCardSlide(card, targetIndex) {
		const slides = Array.from(card.querySelectorAll('.mars-card__slide'));
		const dots = Array.from(card.querySelectorAll('.mars-card__dot'));
		if (!slides.length) return;

		const total = slides.length;
		const normalizedIndex = ((targetIndex % total) + total) % total;

		slides.forEach((slide, idx) => {
			slide.classList.toggle('is-active', idx === normalizedIndex);
		});

		dots.forEach((dot, idx) => {
			const active = idx === normalizedIndex;
			dot.classList.toggle('is-active', active);
			dot.setAttribute('aria-selected', active ? 'true' : 'false');
		});

		card.setAttribute('data-current-slide', String(normalizedIndex));
	}

	/* ==========================================================================
	   1. МИНИ-СЛАЙДЕР В КАРТОЧКЕ КАТАЛОГА (ТОЧКИ + TOUCH-СВАЙП)
	   ========================================================================== */
	document.addEventListener('click', (e) => {
		const dot = e.target.closest('.mars-card__dot');
		if (!dot) return;

		e.preventDefault();
		e.stopPropagation();

		const card = dot.closest('.mars-card');
		const index = Number(dot.getAttribute('data-dot-index') || 0);
		if (card) {
			setCardSlide(card, index);
		}
	});

	let touchStartX = 0;
	let touchStartY = 0;
	let activeSwipeCard = null;
	let didSwipe = false;

	document.addEventListener(
		'touchstart',
		(e) => {
			const slider = e.target.closest('[data-card-slider]');
			if (!slider || e.touches.length !== 1) return;

			activeSwipeCard = slider.closest('.mars-card');
			touchStartX = e.touches[0].clientX;
			touchStartY = e.touches[0].clientY;
			didSwipe = false;
		},
		{ passive: true }
	);

	document.addEventListener(
		'touchend',
		(e) => {
			if (!activeSwipeCard || !e.changedTouches.length) return;

			const deltaX = e.changedTouches[0].clientX - touchStartX;
			const deltaY = e.changedTouches[0].clientY - touchStartY;

			if (Math.abs(deltaX) > 32 && Math.abs(deltaX) > Math.abs(deltaY)) {
				const current = Number(activeSwipeCard.getAttribute('data-current-slide') || 0);
				const next = deltaX < 0 ? current + 1 : current - 1;
				setCardSlide(activeSwipeCard, next);
				didSwipe = true;
			}
			activeSwipeCard = null;
		},
		{ passive: true }
	);

	// Блокируем переход по ссылке карточки, если пользователь только что сделал горизонтальный свайп.
	document.addEventListener(
		'click',
		(e) => {
			if (didSwipe && e.target.closest('[data-card-slider]')) {
				e.preventDefault();
				didSwipe = false;
			}
		},
		true
	);

	/* ==========================================================================
	   2. ГАЛЕРЕЯ НА СТРАНИЦЕ ТОВАРА (МИНИАТЮРЫ, СВАЙП, ПОЛНОЭКРАННЫЙ ЗУМ)
	   ========================================================================== */
	const productGallery = document.getElementById('mars-product-gallery');
	if (productGallery) {
		const slides = Array.from(productGallery.querySelectorAll('[data-gallery-slide]'));
		const thumbs = Array.from(productGallery.querySelectorAll('[data-gallery-index]'));
		const dots = Array.from(productGallery.querySelectorAll('[data-gallery-dot]'));
		const stage = document.getElementById('mars-product-stage');
		let currentGalleryIdx = 0;

		const goToGallerySlide = (index) => {
			if (!slides.length) return;
			const total = slides.length;
			currentGalleryIdx = ((index % total) + total) % total;

			slides.forEach((s, i) => s.classList.toggle('is-active', i === currentGalleryIdx));
			thumbs.forEach((t, i) => {
				const active = i === currentGalleryIdx;
				t.classList.toggle('is-active', active);
				t.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			dots.forEach((d, i) => d.classList.toggle('is-active', i === currentGalleryIdx));
		};

		thumbs.forEach((thumb) => {
			thumb.addEventListener('click', () => {
				goToGallerySlide(Number(thumb.getAttribute('data-gallery-index') || 0));
			});
		});

		dots.forEach((dot) => {
			dot.addEventListener('click', () => {
				goToGallerySlide(Number(dot.getAttribute('data-gallery-dot') || 0));
			});
		});

		if (stage && slides.length > 1) {
			let gStartX = 0;
			let gStartY = 0;

			stage.addEventListener(
				'touchstart',
				(e) => {
					if (e.touches.length === 1) {
						gStartX = e.touches[0].clientX;
						gStartY = e.touches[0].clientY;
					}
				},
				{ passive: true }
			);

			stage.addEventListener(
				'touchend',
				(e) => {
					if (!e.changedTouches.length) return;
					const dx = e.changedTouches[0].clientX - gStartX;
					const dy = e.changedTouches[0].clientY - gStartY;
					if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
						goToGallerySlide(dx < 0 ? currentGalleryIdx + 1 : currentGalleryIdx - 1);
					}
				},
				{ passive: true }
			);
		}
	}

	// Полноэкранный зум по клику на фото товара.
	const zoomModal = document.getElementById('mars-zoom-modal');
	const zoomModalImg = document.getElementById('mars-zoom-modal-img');
	const zoomCloseBtn = document.getElementById('mars-zoom-close');

	function closeZoomModal() {
		if (!zoomModal || zoomModal.hidden) return;
		zoomModal.hidden = true;
		if (zoomModalImg) zoomModalImg.src = '';
		document.body.style.overflow = '';
	}

	if (zoomModal && zoomModalImg) {
		document.addEventListener('click', (e) => {
			const trigger = e.target.closest('.js-mars-zoom-trigger');
			if (!trigger) return;

			const fullSrc = trigger.getAttribute('data-zoom-src') || trigger.getAttribute('src');
			if (!fullSrc) return;

			zoomModalImg.src = fullSrc;
			zoomModalImg.alt = trigger.getAttribute('alt') || '';
			zoomModal.hidden = false;
			document.body.style.overflow = 'hidden';
			if (zoomCloseBtn) zoomCloseBtn.focus();
		});

		zoomModal.addEventListener('click', (e) => {
			if (e.target === zoomModal || e.target === zoomModalImg) {
				closeZoomModal();
			}
		});

		if (zoomCloseBtn) {
			zoomCloseBtn.addEventListener('click', closeZoomModal);
		}

		document.addEventListener('keydown', (e) => {
			if (e.key === 'Escape' && !zoomModal.hidden) {
				closeZoomModal();
			}
		});
	}

	/* ==========================================================================
	   3. АККОРДЕОНЫ («УХОДОВЫЕ РЕКОМЕНДАЦИИ» И «КАК ПОДОБРАТЬ РАЗМЕР»)
	   ========================================================================== */
	const accordions = document.querySelectorAll('[data-mars-accordion]');
	accordions.forEach((accordion) => {
		const triggers = Array.from(accordion.querySelectorAll('.mars-accordion__trigger'));

		triggers.forEach((trigger, index) => {
			trigger.addEventListener('click', () => {
				const panelId = trigger.getAttribute('aria-controls');
				const panel = panelId ? document.getElementById(panelId) : null;
				if (!panel) return;

				const isOpen = trigger.getAttribute('aria-expanded') === 'true';

				if (isOpen) {
					trigger.setAttribute('aria-expanded', 'false');
					panel.style.maxHeight = panel.scrollHeight + 'px';
					requestAnimationFrame(() => {
						panel.style.maxHeight = '0px';
					});
					setTimeout(() => {
						panel.hidden = true;
						panel.style.maxHeight = '';
					}, 240);
				} else {
					panel.hidden = false;
					trigger.setAttribute('aria-expanded', 'true');
					panel.style.maxHeight = '0px';
					requestAnimationFrame(() => {
						panel.style.maxHeight = panel.scrollHeight + 'px';
					});
					setTimeout(() => {
						panel.style.maxHeight = '';
					}, 240);
				}
			});

			// Навигация стрелками вверх/вниз с клавиатуры между заголовками аккордеона.
			trigger.addEventListener('keydown', (e) => {
				if (e.key === 'ArrowDown') {
					e.preventDefault();
					const next = triggers[(index + 1) % triggers.length];
					next.focus();
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					const prev = triggers[(index - 1 + triggers.length) % triggers.length];
					prev.focus();
				}
			});
		});
	});
})();