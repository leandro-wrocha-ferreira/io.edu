/**
 * Announcement creation segmentation & recipient picker script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const targetTypeSelect = document.getElementById('announcement-target-type');
	if (!targetTypeSelect) {
		return;
	}

	const panelSingleStudent = document.getElementById('target-panel-single-student');
	const panelCourseClass = document.getElementById('target-panel-course-class');
	const panelSelectedStudents = document.getElementById('target-panel-selected-students');
	const panelAdminRole = document.getElementById('target-panel-admin-role');

	const singleStudentSearch = document.getElementById('single-student-search');
	const singleStudentSelect = document.getElementById('recipient-user-id');

	const courseSelect = document.getElementById('target-course-id');
	const classSelect = document.getElementById('target-class-id');
	const selectedStudentsSearch = document.getElementById('selected-students-search');
	const selectedStudentsContainer = document.getElementById('selected-students-container');

	const selectedRecipientIds = new Set();
	let hiddenInputsContainer = null;
	if (selectedStudentsContainer) {
		hiddenInputsContainer = document.createElement('div');
		hiddenInputsContainer.id = 'selected-recipient-hidden-inputs';
		hiddenInputsContainer.className = 'd-none';
		selectedStudentsContainer.parentNode.insertBefore(hiddenInputsContainer, selectedStudentsContainer.nextSibling);

		selectedStudentsContainer.querySelectorAll('input[name="recipient_user_ids[]"]:checked').forEach(function (checkbox) {
			selectedRecipientIds.add(String(checkbox.value));
		});
	}

	function syncHiddenRecipientInputs() {
		if (!hiddenInputsContainer) {
			return;
		}
		hiddenInputsContainer.innerHTML = '';
		const isSelectedStudentsMode = targetTypeSelect.value === 'selected_class_students';
		selectedRecipientIds.forEach(function (studentId) {
			const hiddenInput = document.createElement('input');
			hiddenInput.type = 'hidden';
			hiddenInput.name = 'recipient_user_ids[]';
			hiddenInput.value = studentId;
			hiddenInput.disabled = !isSelectedStudentsMode;
			hiddenInputsContainer.appendChild(hiddenInput);
		});
	}

	function togglePanels() {
		const targetType = targetTypeSelect.value;

		if (panelSingleStudent) {
			panelSingleStudent.classList.toggle('d-none', targetType !== 'single_student');
		}
		if (panelCourseClass) {
			const needsCourseOrClass = targetType === 'all_class_students' || targetType === 'selected_class_students';
			panelCourseClass.classList.toggle('d-none', !needsCourseOrClass);
		}
		if (panelSelectedStudents) {
			panelSelectedStudents.classList.toggle('d-none', targetType !== 'selected_class_students');
		}
		if (panelAdminRole) {
			panelAdminRole.classList.toggle('d-none', targetType !== 'admin_role');
		}

		if (targetType === 'selected_class_students') {
			loadEligibleClassStudents();
		}
		syncHiddenRecipientInputs();
	}

	function filterClassesByCourse() {
		if (!courseSelect || !classSelect) {
			return;
		}

		const selectedCourseId = courseSelect.value;
		let currentClassStillVisible = false;

		Array.from(classSelect.options).forEach(function (option) {
			if (!option.value) {
				option.hidden = false;
				return;
			}

			const optionCourseId = option.dataset.courseId || '';
			const shouldShow = !selectedCourseId || optionCourseId === selectedCourseId;
			option.hidden = !shouldShow;
			option.disabled = !shouldShow;

			if (shouldShow && option.value === classSelect.value) {
				currentClassStillVisible = true;
			}
		});

		if (classSelect.value && !currentClassStillVisible) {
			classSelect.value = '';
		}
	}

	async function searchSingleStudents() {
		if (!singleStudentSearch || !singleStudentSelect || !window.Http) {
			return;
		}

		const searchTerm = singleStudentSearch.value.trim();
		const currentSelectedValue = singleStudentSelect.value;
		const params = new URLSearchParams();
		if (searchTerm) {
			params.set('search', searchTerm);
		}

		try {
			const result = await window.Http.get(window.location.origin + '/admin/avisos/alunos-opcoes?' + params.toString());
			const students = Array.isArray(result.data) ? result.data : [];

			singleStudentSelect.innerHTML = '';
			const defaultOption = document.createElement('option');
			defaultOption.value = '';
			defaultOption.textContent = 'Selecione um aluno...';
			singleStudentSelect.appendChild(defaultOption);

			students.forEach(function (student) {
				const option = document.createElement('option');
				option.value = String(student.id);
				option.textContent = `${student.name} (${student.email})`;
				if (String(student.id) === String(currentSelectedValue)) {
					option.selected = true;
				}
				singleStudentSelect.appendChild(option);
			});
		} catch (error) {
			// Keep existing options silently on transient search error
		}
	}

	function renderSelectedStudentsMessage(messageText, isError) {
		if (!selectedStudentsContainer) {
			return;
		}
		selectedStudentsContainer.innerHTML = '';
		const col = document.createElement('div');
		col.className = 'col-12 small ' + (isError ? 'text-danger' : 'text-edu-muted');
		col.textContent = messageText;
		selectedStudentsContainer.appendChild(col);
	}

	async function loadEligibleClassStudents() {
		if (!selectedStudentsContainer || targetTypeSelect.value !== 'selected_class_students' || !window.Http) {
			return;
		}

		const courseId = courseSelect ? courseSelect.value : '';
		const classId = classSelect ? classSelect.value : '';
		const searchTerm = selectedStudentsSearch ? selectedStudentsSearch.value.trim() : '';

		if (!courseId && !classId) {
			renderSelectedStudentsMessage('Selecione um curso ou turma acima para carregar os alunos elegíveis.', false);
			return;
		}

		const params = new URLSearchParams();
		if (courseId) {
			params.set('course_id', courseId);
		}
		if (classId) {
			params.set('class_id', classId);
		}
		if (searchTerm) {
			params.set('search', searchTerm);
		}

		renderSelectedStudentsMessage('Carregando alunos elegíveis...', false);

		try {
			const result = await window.Http.get(window.location.origin + '/admin/avisos/alunos-opcoes?' + params.toString());
			const students = Array.isArray(result.data) ? result.data : [];

			if (students.length === 0) {
				renderSelectedStudentsMessage('Nenhum aluno com matrícula ativa encontrado para o escopo selecionado.', false);
				return;
			}

			selectedStudentsContainer.innerHTML = '';
			students.forEach(function (student) {
				const studentId = String(student.id);
				const col = document.createElement('div');
				col.className = 'col-md-6';

				const wrapper = document.createElement('label');
				wrapper.className = 'd-flex align-items-center gap-2 p-2 rounded-2 border';
				wrapper.style.borderColor = 'var(--edu-border)';
				wrapper.style.backgroundColor = 'var(--edu-bg-surface)';
				wrapper.style.cursor = 'pointer';

				const checkbox = document.createElement('input');
				checkbox.type = 'checkbox';
				checkbox.value = studentId;
				checkbox.className = 'form-check-input mt-0';
				checkbox.checked = selectedRecipientIds.has(studentId);
				checkbox.addEventListener('change', function () {
					if (checkbox.checked) {
						selectedRecipientIds.add(studentId);
					} else {
						selectedRecipientIds.delete(studentId);
					}
					syncHiddenRecipientInputs();
				});

				const meta = document.createElement('span');
				meta.className = 'small';
				const strongName = document.createElement('strong');
				strongName.textContent = student.name;
				const emailSpan = document.createElement('span');
				emailSpan.className = 'text-edu-muted d-block';
				emailSpan.textContent = student.email;

				meta.appendChild(strongName);
				meta.appendChild(emailSpan);
				wrapper.appendChild(checkbox);
				wrapper.appendChild(meta);
				col.appendChild(wrapper);
				selectedStudentsContainer.appendChild(col);
			});
		} catch (error) {
			renderSelectedStudentsMessage(error.message || 'Erro ao carregar os alunos matriculados.', true);
		}
	}

	targetTypeSelect.addEventListener('change', togglePanels);

	if (courseSelect) {
		courseSelect.addEventListener('change', function () {
			filterClassesByCourse();
			loadEligibleClassStudents();
		});
	}

	if (classSelect) {
		classSelect.addEventListener('change', function () {
			loadEligibleClassStudents();
		});
	}

	if (singleStudentSearch) {
		let singleSearchTimer;
		singleStudentSearch.addEventListener('input', function () {
			clearTimeout(singleSearchTimer);
			singleSearchTimer = setTimeout(searchSingleStudents, 300);
		});
	}

	if (selectedStudentsSearch) {
		let classStudentsSearchTimer;
		selectedStudentsSearch.addEventListener('input', function () {
			clearTimeout(classStudentsSearchTimer);
			classStudentsSearchTimer = setTimeout(loadEligibleClassStudents, 300);
		});
	}

	filterClassesByCourse();
	togglePanels();
});
