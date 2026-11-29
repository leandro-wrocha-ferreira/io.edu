/**
 * Class Form Script — io.edu LMS
 *
 * Manages conditional visibility for max_students based on enrollment_limit_type.
 */
document.addEventListener('DOMContentLoaded', function () {
	const limitTypeSelect = document.getElementById('enrollment-limit-type');
	const maxStudentsContainer = document.getElementById('max-students-container');
	const maxStudentsInput = document.getElementById('max-students');

	if (!limitTypeSelect || !maxStudentsContainer || !maxStudentsInput) {
		return;
	}

	function syncLimitFields() {
		const isLimited = limitTypeSelect.value === 'limited';
		if (isLimited) {
			maxStudentsContainer.classList.remove('d-none');
			maxStudentsInput.setAttribute('required', 'required');
		} else {
			maxStudentsContainer.classList.add('d-none');
			maxStudentsInput.removeAttribute('required');
		}
	}

	limitTypeSelect.addEventListener('change', syncLimitFields);
	syncLimitFields();
});
