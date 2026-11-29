<?php
/**
 * @var array<\app\domain\course\Course> $courses
 */
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Turmas</span>
			</nav>
			<h1 class="page-header-title">Gerenciamento de Turmas</h1>
			<p class="page-header-subtitle">Organize turmas (cohorts), limites de vagas e janelas letivas dos cursos.</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/turmas/novo') ?>" class="edu-btn edu-btn-primary">
				<i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nova Turma
			</a>
		</div>
	</div>

	<?php if ($this->session->flashdata('success')): ?>
		<div class="alert alert-flash alert-flash-success alert-dismissible fade show animate-fade-up" role="alert">
			<i class="bi bi-check-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body"><?= html_escape($this->session->flashdata('success')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if ($this->session->flashdata('error')): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body"><?= html_escape($this->session->flashdata('error')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<!-- Data Table Card with Decoupled Toolbar -->
	<div class="edu-card edu-table-card animate-fade-up animate-delay-1">
		<div class="edu-data-toolbar">
			<div class="edu-toolbar-start">
				<div class="edu-search-box">
					<i class="bi bi-search edu-search-icon" aria-hidden="true"></i>
					<input type="search"
					       class="edu-search-input"
					       id="classes-search-input"
					       placeholder="Buscar por turma ou curso..."
					       aria-label="Buscar turmas">
				</div>
			</div>
			<div class="edu-toolbar-end">
				<select class="edu-toolbar-filter" id="classes-course-filter" aria-label="Filtrar por curso">
					<option value="">Todos os cursos</option>
					<?php if (!empty($courses)): ?>
						<?php foreach ($courses as $course_item): ?>
							<option value="<?= $course_item->get_id() ?>"><?= html_escape($course_item->get_title()) ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>

				<select class="edu-toolbar-filter" id="classes-status-filter" aria-label="Filtrar por status">
					<option value="">Todos os status</option>
					<option value="draft">Rascunho</option>
					<option value="open_enrollment">Inscrições Abertas</option>
					<option value="in_progress">Em Andamento</option>
					<option value="completed">Concluída</option>
					<option value="cancelled">Cancelada</option>
				</select>

				<div class="edu-toolbar-count" id="classes-count" aria-live="polite">
					Carregando contagem...
				</div>
			</div>
		</div>

		<div class="edu-table-responsive">
			<table class="edu-data-table" id="classes-table">
				<thead>
					<tr>
						<th style="width: 70px;">ID</th>
						<th>Turma</th>
						<th>Curso Associado</th>
						<th style="width: 210px;">Período Letivo</th>
						<th style="width: 120px;">Vagas</th>
						<th class="text-center" style="width: 150px;">Status</th>
						<th class="text-center" style="width: 110px;">Ações</th>
					</tr>
				</thead>
				<tbody>
					<!-- Preenchido via DataTables Server-Side -->
				</tbody>
			</table>
		</div>
	</div>
</div>
