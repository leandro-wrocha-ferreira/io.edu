document.addEventListener('DOMContentLoaded', function () {
	const copyButtons = document.querySelectorAll('.js-copy-text');
	copyButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			const targetId = button.getAttribute('data-target');
			const input = targetId ? document.getElementById(targetId) : null;
			if (!input) {
				return;
			}
			navigator.clipboard.writeText(input.value).then(function () {
				const originalText = button.textContent;
				button.textContent = 'Copiado!';
				setTimeout(function () {
					button.textContent = originalText;
				}, 2000);
			});
		});
	});

	const container = document.getElementById('orderDetailContainer');
	if (!container) {
		return;
	}

	const status = container.getAttribute('data-order-status');
	const statusUrl = container.getAttribute('data-status-url');
	if (status !== 'pending' || !statusUrl) {
		return;
	}

	const pollInterval = setInterval(function () {
		fetch(statusUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (data && data.order_status && data.order_status !== 'pending') {
					clearInterval(pollInterval);
					window.location.reload();
				}
			})
			.catch(function () {
				// Ignore transient polling errors
			});
	}, 5000);
});
