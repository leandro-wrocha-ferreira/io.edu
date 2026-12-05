document.addEventListener('DOMContentLoaded', function () {
	const form = document.getElementById('studentCheckoutForm');
	const methodRadios = document.querySelectorAll('.js-payment-method-radio');
	const cardSection = document.getElementById('creditCardFields');
	const cardRequiredFields = document.querySelectorAll('.js-card-required');
	const submitButton = document.getElementById('checkoutSubmitBtn');

	const docInput = document.getElementById('checkout-document');
	const docFeedback = document.getElementById('documentFeedback');
	const phoneInput = document.getElementById('checkout-phone');
	const cepInput = document.getElementById('checkout-cep');
	const cepFeedback = document.getElementById('cepFeedback');
	const streetInput = document.getElementById('checkout-street');
	const numberInput = document.getElementById('checkout-number');
	const neighborhoodInput = document.getElementById('checkout-neighborhood');
	const cityInput = document.getElementById('checkout-city');
	const stateInput = document.getElementById('checkout-state');

	const cardNumberInput = document.getElementById('card-number');
	const cardMonthInput = document.getElementById('card-exp-month');
	const cardYearInput = document.getElementById('card-exp-year');
	const cardCvvInput = document.getElementById('card-cvv');

	function onlyDigits(value) {
		return (value || '').replace(/\D+/g, '');
	}

	function formatCpfCnpj(rawValue) {
		const digits = onlyDigits(rawValue).slice(0, 14);
		if (digits.length <= 11) {
			return digits
				.replace(/^(\d{3})(\d)/, '$1.$2')
				.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
				.replace(/\.(\d{3})(\d)/, '.$1-$2');
		}
		return digits
			.replace(/^(\d{2})(\d)/, '$1.$2')
			.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
			.replace(/\.(\d{3})(\d)/, '.$1/$2')
			.replace(/(\d{4})(\d)/, '$1-$2');
	}

	function isValidCpf(cpf) {
		if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) {
			return false;
		}
		for (let target = 9; target < 11; target++) {
			let sum = 0;
			for (let index = 0; index < target; index++) {
				sum += parseInt(cpf.charAt(index), 10) * ((target + 1) - index);
			}
			const digit = ((10 * sum) % 11) % 10;
			if (parseInt(cpf.charAt(target), 10) !== digit) {
				return false;
			}
		}
		return true;
	}

	function isValidCnpj(cnpj) {
		if (cnpj.length !== 14 || /^(\d)\1{13}$/.test(cnpj)) {
			return false;
		}
		const weightsFirst = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
		let sumFirst = 0;
		for (let index = 0; index < 12; index++) {
			sumFirst += parseInt(cnpj.charAt(index), 10) * weightsFirst[index];
		}
		const remFirst = sumFirst % 11;
		const digitFirst = remFirst < 2 ? 0 : 11 - remFirst;
		if (parseInt(cnpj.charAt(12), 10) !== digitFirst) {
			return false;
		}

		const weightsSecond = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
		let sumSecond = 0;
		for (let index = 0; index < 13; index++) {
			sumSecond += parseInt(cnpj.charAt(index), 10) * weightsSecond[index];
		}
		const remSecond = sumSecond % 11;
		const digitSecond = remSecond < 2 ? 0 : 11 - remSecond;
		return parseInt(cnpj.charAt(13), 10) === digitSecond;
	}

	function validateDocumentField() {
		if (!docInput) {
			return true;
		}
		const digits = onlyDigits(docInput.value);
		const valid = digits.length === 11 ? isValidCpf(digits) : (digits.length === 14 ? isValidCnpj(digits) : false);
		if (!valid && digits.length > 0) {
			docInput.classList.add('is-invalid');
			if (docFeedback) {
				docFeedback.textContent = 'Informe um CPF ou CNPJ válido.';
			}
			return false;
		}
		docInput.classList.remove('is-invalid');
		if (docFeedback) {
			docFeedback.textContent = '';
		}
		return digits.length === 11 || digits.length === 14;
	}

	function formatPhone(rawValue) {
		const digits = onlyDigits(rawValue).slice(0, 11);
		if (digits.length <= 10) {
			return digits
				.replace(/^(\d{2})(\d)/, '($1) $2')
				.replace(/(\d{4})(\d)/, '$1-$2');
		}
		return digits
			.replace(/^(\d{2})(\d)/, '($1) $2')
			.replace(/(\d{5})(\d)/, '$1-$2');
	}

	function formatCep(rawValue) {
		const digits = onlyDigits(rawValue).slice(0, 8);
		return digits.replace(/^(\d{5})(\d)/, '$1-$2');
	}

	let lastLookedUpCep = '';
	function lookupCep() {
		if (!cepInput || !form) {
			return;
		}
		const digits = onlyDigits(cepInput.value);
		if (digits.length !== 8 || digits === lastLookedUpCep) {
			return;
		}
		lastLookedUpCep = digits;
		const baseUrl = form.getAttribute('data-cep-url');
		if (!baseUrl) {
			return;
		}

		if (cepFeedback) {
			cepFeedback.textContent = 'Consultando CEP...';
		}

		fetch(baseUrl + digits, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (data && data.found) {
					if (streetInput && data.street) {
						streetInput.value = data.street;
					}
					if (neighborhoodInput && data.neighborhood) {
						neighborhoodInput.value = data.neighborhood;
					}
					if (cityInput && data.city) {
						cityInput.value = data.city;
					}
					if (stateInput && data.state) {
						stateInput.value = data.state;
					}
					if (cepFeedback) {
						cepFeedback.textContent = data.source === 'database'
							? 'Endereço carregado do cache.'
							: 'Endereço encontrado e salvo.';
					}
					if (numberInput && numberInput.value.trim() === '') {
						numberInput.focus();
					}
				} else if (cepFeedback) {
					cepFeedback.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
				}
			})
			.catch(function () {
				if (cepFeedback) {
					cepFeedback.textContent = 'Não foi possível consultar o CEP. Preencha manualmente.';
				}
			});
	}

	function toggleCardFields() {
		if (!cardSection) {
			return;
		}
		const selected = document.querySelector('.js-payment-method-radio:checked');
		const isCard = selected && selected.value === 'credit_card';
		cardSection.classList.toggle('d-none', !isCard);

		cardRequiredFields.forEach(function (field) {
			field.required = Boolean(isCard);
		});
		if (phoneInput) {
			phoneInput.required = Boolean(isCard);
		}
		if (cepInput) {
			cepInput.required = Boolean(isCard);
		}
		if (numberInput) {
			numberInput.required = Boolean(isCard);
		}
	}

	if (docInput) {
		docInput.value = formatCpfCnpj(docInput.value);
		docInput.addEventListener('input', function () {
			docInput.value = formatCpfCnpj(docInput.value);
		});
		docInput.addEventListener('blur', validateDocumentField);
	}

	if (phoneInput) {
		phoneInput.value = formatPhone(phoneInput.value);
		phoneInput.addEventListener('input', function () {
			phoneInput.value = formatPhone(phoneInput.value);
		});
	}

	if (cepInput) {
		cepInput.value = formatCep(cepInput.value);
		cepInput.addEventListener('input', function () {
			cepInput.value = formatCep(cepInput.value);
			if (onlyDigits(cepInput.value).length === 8) {
				lookupCep();
			}
		});
		cepInput.addEventListener('blur', lookupCep);
	}

	if (cardNumberInput) {
		cardNumberInput.addEventListener('input', function () {
			const digits = onlyDigits(cardNumberInput.value).slice(0, 16);
			cardNumberInput.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
		});
	}
	if (cardMonthInput) {
		cardMonthInput.addEventListener('input', function () {
			cardMonthInput.value = onlyDigits(cardMonthInput.value).slice(0, 2);
		});
	}
	if (cardYearInput) {
		cardYearInput.addEventListener('input', function () {
			cardYearInput.value = onlyDigits(cardYearInput.value).slice(0, 4);
		});
	}
	if (cardCvvInput) {
		cardCvvInput.addEventListener('input', function () {
			cardCvvInput.value = onlyDigits(cardCvvInput.value).slice(0, 4);
		});
	}

	methodRadios.forEach(function (radio) {
		radio.addEventListener('change', toggleCardFields);
	});
	toggleCardFields();

	if (form && submitButton) {
		form.addEventListener('submit', function (event) {
			const isFreeInput = form.querySelector('input[name="is_free"]');
			const isFree = isFreeInput && isFreeInput.value === '1';
			if (!isFree && !validateDocumentField()) {
				event.preventDefault();
				if (docInput) {
					docInput.focus();
				}
				return;
			}
			submitButton.disabled = true;
		});
	}
});
