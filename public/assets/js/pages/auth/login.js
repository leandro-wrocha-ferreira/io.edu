/**
 * Login page interaction script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const passwordSection = document.getElementById('auth-password-section');
	const magicLinkSection = document.getElementById('auth-magic-link-section');
	const showMagicBtn = document.getElementById('btn-show-magic-link');
	const showPasswordBtn = document.getElementById('btn-show-password');
	const passwordEmailInput = document.getElementById('email');
	const magicEmailInput = document.getElementById('magic-link-email');

	if (!passwordSection || !magicLinkSection) {
		return;
	}

	if (showMagicBtn) {
		showMagicBtn.addEventListener('click', function (event) {
			event.preventDefault();
			if (passwordEmailInput && magicEmailInput && passwordEmailInput.value && !magicEmailInput.value) {
				magicEmailInput.value = passwordEmailInput.value;
			}
			passwordSection.classList.add('d-none');
			magicLinkSection.classList.remove('d-none');
			showMagicBtn.setAttribute('aria-expanded', 'true');
			if (showPasswordBtn) {
				showPasswordBtn.setAttribute('aria-expanded', 'false');
			}
			if (magicEmailInput) {
				magicEmailInput.focus();
			}
		});
	}

	if (showPasswordBtn) {
		showPasswordBtn.addEventListener('click', function () {
			if (magicEmailInput && passwordEmailInput && magicEmailInput.value && !passwordEmailInput.value) {
				passwordEmailInput.value = magicEmailInput.value;
			}
			magicLinkSection.classList.add('d-none');
			passwordSection.classList.remove('d-none');
			showPasswordBtn.setAttribute('aria-expanded', 'true');
			if (showMagicBtn) {
				showMagicBtn.setAttribute('aria-expanded', 'false');
			}
			if (passwordEmailInput) {
				passwordEmailInput.focus();
			}
		});
	}
});
