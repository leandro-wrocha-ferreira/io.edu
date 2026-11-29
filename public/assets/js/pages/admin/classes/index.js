/**
 * Classes DataTable script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const tableEl = document.getElementById('classes-table');

	if (!tableEl || typeof jQuery === 'undefined' || !jQuery.fn.DataTable) {
		return;
	}

	const searchInput = document.getElementById('classes-search-input');
	const courseFilter = document.getElementById('classes-course-filter');
	const statusFilter = document.getElementById('classes-status-filter');

	const dt = jQuery(tableEl).DataTable({
		processing: true,
		serverSide: true,
		ajax: {
			url: window.location.origin + '/admin/turmas/dados',
			type: 'GET',
			data: function (params) {
				if (courseFilter && courseFilter.value) {
					params.course_id = courseFilter.value;
				}
				if (statusFilter && statusFilter.value) {
					params.status = statusFilter.value;
				}
			},
			headers: {
				'X-Requested-With': 'XMLHttpRequest'
			}
		},
		columns: [
			{ data: 'id', width: '70px', className: 'text-muted ps-3' },
			{ data: 'name' },
			{ data: 'course' },
			{ data: 'period', orderable: false, searchable: false, width: '210px', className: 'text-muted' },
			{ data: 'capacity', orderable: false, searchable: false, width: '120px' },
			{ data: 'status', orderable: false, searchable: false, width: '150px', className: 'text-center' },
			{ data: 'actions', orderable: false, searchable: false, width: '110px', className: 'text-center' }
		],
		language: {
			emptyTable: `
				<div class="edu-table-empty">
					<i class="bi bi-collection edu-table-empty-icon" aria-hidden="true"></i>
					<div class="edu-table-empty-title">Nenhuma turma cadastrada</div>
					<div class="edu-table-empty-desc">Crie a primeira turma vinculada a um curso para gerenciar vagas e calendário.</div>
					<a href="/admin/turmas/novo" class="edu-btn edu-btn-primary btn-sm">
						<i class="bi bi-plus-lg me-1"></i> Nova Turma
					</a>
				</div>
			`,
			zeroRecords: `
				<div class="edu-table-empty">
					<i class="bi bi-search edu-table-empty-icon" aria-hidden="true"></i>
					<div class="edu-table-empty-title">Nenhum resultado encontrado</div>
					<div class="edu-table-empty-desc">Não encontramos turmas correspondentes aos filtros informados.</div>
				</div>
			`,
			processing: '<div class="d-flex align-items-center justify-content-center gap-2 py-3"><div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div><span>Carregando turmas...</span></div>'
		},
		pageLength: 25,
		order: [[0, 'desc']],
		dom: 'rt<"d-flex flex-wrap align-items-center justify-content-between p-3 border-top"ip>'
	});

	if (searchInput) {
		let debounceTimer;
		searchInput.addEventListener('input', function () {
			clearTimeout(debounceTimer);
			debounceTimer = setTimeout(function () {
				dt.search(searchInput.value).draw();
			}, 300);
		});
	}

	if (courseFilter) {
		courseFilter.addEventListener('change', function () {
			dt.draw();
		});
	}

	if (statusFilter) {
		statusFilter.addEventListener('change', function () {
			dt.draw();
		});
	}

	dt.on('draw.dt', function () {
		const info = dt.page.info();
		const countEl = document.getElementById('classes-count');
		if (countEl) {
			if (info.recordsTotal === 0) {
				countEl.textContent = 'Nenhuma turma cadastrada';
			} else if (info.recordsDisplay < info.recordsTotal) {
				countEl.textContent = `Exibindo ${info.recordsDisplay} de ${info.recordsTotal} turmas`;
			} else {
				countEl.textContent = `Total de ${info.recordsTotal} turma(s)`;
			}
		}
	});
});
