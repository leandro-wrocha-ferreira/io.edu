/**
 * Announcement detail page confirmation handler — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const deleteForms = document.querySelectorAll('.js-confirm-delete-form');
	deleteForms.forEach(function (form) {
		form.addEventListener('submit', function (event) {
			const message = form.dataset.confirm || 'Deseja realmente excluir este aviso?';
			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});
	});
});
