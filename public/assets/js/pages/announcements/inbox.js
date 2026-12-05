/**
 * Announcements inbox interactive mark-as-read script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	function updateUnreadBadges(unreadCount) {
		const normalizedCount = Math.max(0, Number(unreadCount) || 0);
		document.querySelectorAll('[data-unread-badge]').forEach(function (badge) {
			if (badge.dataset.unreadBadge === 'summary') {
				badge.textContent = normalizedCount + ' não lido(s)';
				return;
			}

			badge.textContent = normalizedCount > 99 ? '99+' : String(normalizedCount);
			badge.classList.toggle('d-none', normalizedCount <= 0);
		});
	}

	function replaceWithReadPill(cardEl, formattedDate) {
		const unreadPill = cardEl.querySelector('.js-unread-pill');
		if (!unreadPill) {
			return;
		}

		const readPill = document.createElement('span');
		readPill.className = 'edu-badge edu-badge-success js-read-pill';

		const icon = document.createElement('i');
		icon.className = 'bi bi-check2-all me-1';
		icon.setAttribute('aria-hidden', 'true');

		readPill.appendChild(icon);
		readPill.appendChild(document.createTextNode('Visto em ' + (formattedDate || 'agora')));

		unreadPill.replaceWith(readPill);
	}

	document.addEventListener('submit', async function (event) {
		const form = event.target.closest('.js-mark-read-form');
		if (!form || !window.Http) {
			return;
		}

		event.preventDefault();

		const submitButton = form.querySelector('.js-mark-read-btn');
		const url = (submitButton && submitButton.dataset.url) ? submitButton.dataset.url : form.getAttribute('action');
		if (!url) {
			return;
		}

		try {
			const response = await window.Http.post(url, {}, submitButton);
			const payload = response && response.data ? response.data : {};
			const cardEl = form.closest('.announcement-inbox-card');

			if (cardEl) {
				cardEl.classList.remove('border-primary');
				replaceWithReadPill(cardEl, payload.read_at_formatted || payload.read_at || '');
			}

			form.remove();

			if (typeof payload.unread_count !== 'undefined') {
				updateUnreadBadges(payload.unread_count);
			}
		} catch (error) {
			window.alert(error.message || 'Não foi possível marcar o aviso como lido.');
		}
	});
});
