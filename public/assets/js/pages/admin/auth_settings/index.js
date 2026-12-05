/**
 * Admin Auth Settings page script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const copyButtons = document.querySelectorAll('.js-copy-redirect-uri');
	const toggleButtons = document.querySelectorAll('.js-toggle-secret');

	if (copyButtons.length > 0) {
		copyButtons.forEach(function (button) {
			button.addEventListener('click', async function () {
				const targetId = button.getAttribute('data-copy-target');
				const targetInput = targetId ? document.getElementById(targetId) : null;
				if (!targetInput) {
					return;
				}

				const originalHtml = button.innerHTML;
				try {
					if (navigator.clipboard && navigator.clipboard.writeText) {
						await navigator.clipboard.writeText(targetInput.value);
					} else {
						targetInput.select();
						document.execCommand('copy');
					}
					button.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i> Copiado';
					setTimeout(function () {
						button.innerHTML = originalHtml;
					}, 2000);
				} catch (error) {
					targetInput.select();
				}
			});
		});
	}

	if (toggleButtons.length > 0) {
		toggleButtons.forEach(function (button) {
			button.addEventListener('click', function () {
				const targetId = button.getAttribute('data-secret-target');
				const secretInput = targetId ? document.getElementById(targetId) : null;
				const icon = button.querySelector('i');
				if (!secretInput) {
					return;
				}

				const isPassword = secretInput.getAttribute('type') === 'password';
				secretInput.setAttribute('type', isPassword ? 'text' : 'password');
				if (icon) {
					icon.classList.toggle('bi-eye', !isPassword);
					icon.classList.toggle('bi-eye-slash', isPassword);
				}
			});
		});
	}
});
