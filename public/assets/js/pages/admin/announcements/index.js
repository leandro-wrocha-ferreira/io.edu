/**
 * Announcements DataTable & management actions script — io.edu LMS
 */
document.addEventListener('DOMContentLoaded', function () {
	const tableEl = document.getElementById('announcements-table');

	if (!tableEl || typeof jQuery === 'undefined' || !jQuery.fn.DataTable) {
		return;
	}

	const searchInput = document.getElementById('announcements-search-input');
	const targetFilter = document.getElementById('announcements-target-filter');
	const countEl = document.getElementById('announcements-count');

	const dt = jQuery(tableEl).DataTable({
		processing: true,
		serverSide: true,
		ajax: {
			url: window.location.origin + '/admin/avisos/dados',
			type: 'GET',
			data: function (params) {
				if (targetFilter && targetFilter.value) {
					params.target_type = targetFilter.value;
				}
			},
			headers: {
				'X-Requested-With': 'XMLHttpRequest'
			}
		},
		columns: [
			{ data: 'id', width: '70px', className: 'text-muted ps-3' },
			{ data: 'title' },
			{ data: 'priority', orderable: false, searchable: false, width: '130px', className: 'text-center' },
			{ data: 'target', orderable: false, searchable: false },
			{ data: 'read_progress', orderable: false, searchable: false, width: '150px', className: 'text-center' },
			{ data: 'created_at', width: '155px', className: 'text-muted' },
			{ data: 'actions', orderable: false, searchable: false, width: '110px', className: 'text-center' }
		],
		language: {
			emptyTable: `
				<div class="edu-table-empty">
					<i class="bi bi-megaphone edu-table-empty-icon" aria-hidden="true"></i>
					<div class="edu-table-empty-title">Nenhum aviso publicado</div>
					<div class="edu-table-empty-desc">Publique o primeiro comunicado segmentado para alunos, turmas ou gestores.</div>
					<a href="/admin/avisos/novo" class="edu-btn edu-btn-primary btn-sm">
						<i class="bi bi-megaphone me-1" aria-hidden="true"></i> Novo Aviso
					</a>
				</div>
			`,
			zeroRecords: `
				<div class="edu-table-empty">
					<i class="bi bi-search edu-table-empty-icon" aria-hidden="true"></i>
					<div class="edu-table-empty-title">Nenhum resultado encontrado</div>
					<div class="edu-table-empty-desc">Não encontramos avisos correspondentes aos filtros informados.</div>
				</div>
			`,
			processing: '<div class="d-flex align-items-center justify-content-center gap-2 py-3"><div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div><span>Carregando avisos...</span></div>'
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

	if (targetFilter) {
		targetFilter.addEventListener('change', function () {
			dt.draw();
		});
	}

	dt.on('draw.dt', function () {
		const info = dt.page.info();
		if (!countEl) {
			return;
		}
		if (info.recordsTotal === 0) {
			countEl.textContent = 'Nenhum aviso publicado';
		} else if (info.recordsDisplay < info.recordsTotal) {
			countEl.textContent = `Exibindo ${info.recordsDisplay} de ${info.recordsTotal} aviso(s)`;
		} else {
			countEl.textContent = `Total de ${info.recordsTotal} aviso(s)`;
		}
	});

	tableEl.addEventListener('click', async function (event) {
		const deleteBtn = event.target.closest('.btn-delete-announcement');
		if (!deleteBtn) {
			return;
		}

		event.preventDefault();

		const deleteUrl = deleteBtn.dataset.deleteUrl;
		const announcementTitle = deleteBtn.dataset.title || 'este aviso';

		if (!deleteUrl) {
			return;
		}

		if (!window.confirm('Deseja realmente excluir "' + announcementTitle + '"? O aviso deixará de aparecer no mural dos destinatários.')) {
			return;
		}

		try {
			await window.Http.post(deleteUrl, {}, deleteBtn);
			dt.ajax.reload(null, false);
		} catch (error) {
			window.alert(error.message || 'Erro ao excluir o aviso.');
		}
	});
});
