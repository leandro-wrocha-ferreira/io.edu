document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	function syncCartBadges(count) {
		const numericCount = parseInt(count, 10) || 0;
		const badges = document.querySelectorAll('[data-cart-badge]');

		badges.forEach(function (badge) {
			badge.textContent = numericCount > 99 ? '99+' : String(numericCount);
			if (numericCount > 0) {
				badge.classList.remove('d-none');
			} else {
				badge.classList.add('d-none');
			}
		});
	}

	function showCartFeedback(message, variant, cartUrl) {
		const mainContainer = document.querySelector('#main-content .container') || document.getElementById('main-content');
		if (!mainContainer) {
			return;
		}

		const existingAlert = document.getElementById('jsCartFeedbackAlert');
		if (existingAlert) {
			existingAlert.remove();
		}

		const alertElement = document.createElement('div');
		alertElement.id = 'jsCartFeedbackAlert';
		alertElement.className = 'edu-alert edu-alert-' + variant + ' alert-dismissible fade show mb-3';
		alertElement.setAttribute('role', 'alert');
		alertElement.setAttribute('aria-live', 'polite');

		const iconElement = document.createElement('i');
		iconElement.className = 'bi ' + (variant === 'danger' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') + ' edu-alert-icon';
		iconElement.setAttribute('aria-hidden', 'true');

		const bodyElement = document.createElement('div');
		bodyElement.className = 'edu-alert-body';
		bodyElement.textContent = message;

		if (cartUrl && variant === 'success') {
			const linkElement = document.createElement('a');
			linkElement.href = cartUrl;
			linkElement.className = 'fw-semibold ms-2';
			linkElement.textContent = 'Ver Carrinho';
			bodyElement.appendChild(linkElement);
		}

		const closeButton = document.createElement('button');
		closeButton.type = 'button';
		closeButton.className = 'btn-close';
		closeButton.setAttribute('data-bs-dismiss', 'alert');
		closeButton.setAttribute('aria-label', 'Fechar');

		alertElement.appendChild(iconElement);
		alertElement.appendChild(bodyElement);
		alertElement.appendChild(closeButton);

		mainContainer.prepend(alertElement);
	}

	const addForms = document.querySelectorAll('.js-add-to-cart-form');
	addForms.forEach(function (formElement) {
		formElement.addEventListener('submit', async function (event) {
			if (typeof Http === 'undefined') {
				return;
			}
			event.preventDefault();

			const submitButton = formElement.querySelector('button[type="submit"]');
			const cartUrl = formElement.action.replace(/\/adicionar\/?$/, '');

			try {
				const responseData = await Http.post(formElement.action, new FormData(formElement), submitButton);
				if (responseData && responseData.cart_count !== undefined) {
					syncCartBadges(responseData.cart_count);
				}
				showCartFeedback((responseData && responseData.message) || 'Curso adicionado ao carrinho.', 'success', cartUrl);
			} catch (error) {
				showCartFeedback(error.message || 'Não foi possível adicionar o curso ao carrinho.', 'danger');
			}
		});
	});

	const updateClassForms = document.querySelectorAll('.js-update-class-form');
	updateClassForms.forEach(function (formElement) {
		const selectElement = formElement.querySelector('.js-cart-class-select');
		const submitButton = formElement.querySelector('button[type="submit"]');

		if (selectElement) {
			selectElement.addEventListener('change', function () {
				if (selectElement.value) {
					formElement.requestSubmit();
				}
			});
		}

		formElement.addEventListener('submit', async function (event) {
			if (typeof Http === 'undefined') {
				return;
			}
			event.preventDefault();

			try {
				await Http.post(formElement.action, new FormData(formElement), submitButton);
				window.location.reload();
			} catch (error) {
				showCartFeedback(error.message || 'Não foi possível atualizar a turma.', 'danger');
			}
		});
	});

	const removeForms = document.querySelectorAll('.js-remove-cart-form, .js-clear-cart-form');
	removeForms.forEach(function (formElement) {
		formElement.addEventListener('submit', async function (event) {
			if (typeof Http === 'undefined') {
				return;
			}
			event.preventDefault();

			const submitButton = formElement.querySelector('button[type="submit"]');

			try {
				const responseData = await Http.post(formElement.action, new FormData(formElement), submitButton);
				if (responseData && responseData.cart_count !== undefined) {
					syncCartBadges(responseData.cart_count);
				}
				window.location.reload();
			} catch (error) {
				showCartFeedback(error.message || 'Não foi possível atualizar o carrinho.', 'danger');
			}
		});
	});
});
