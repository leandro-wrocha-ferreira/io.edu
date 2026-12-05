<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Mural de Avisos</span>
			</nav>
			<h1 class="page-header-title">Mural de Avisos e Notificações</h1>
			<p class="page-header-subtitle">Publique comunicados segmentados para alunos, turmas ou perfis administrativos e acompanhe as leituras individuais.</p>
		</div>
		<div class="page-header-actions d-flex flex-wrap gap-2">
			<a href="<?= base_url('admin/avisos/recebidos') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-inbox me-1" aria-hidden="true"></i> Avisos Recebidos
			</a>
			<a href="<?= base_url('admin/avisos/novo') ?>" class="edu-btn edu-btn-primary">
				<i class="bi bi-megaphone me-1" aria-hidden="true"></i> Novo Aviso
			</a>
		</div>
	</div>

	<?php if ($this->session->flashdata('success')): ?>
		<div class="alert alert-flash alert-flash-success alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-check-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body"><?= html_escape($this->session->flashdata('success')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if ($this->session->flashdata('error')): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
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
					       id="announcements-search-input"
					       placeholder="Buscar por título, mensagem ou remetente..."
					       aria-label="Buscar avisos">
				</div>
			</div>
			<div class="edu-toolbar-end">
				<select class="edu-toolbar-filter" id="announcements-target-filter" aria-label="Filtrar por público-alvo">
					<option value="">Todos os públicos</option>
					<option value="all_students">Todos os alunos</option>
					<option value="single_student">Aluno específico</option>
					<option value="selected_class_students">Alunos selecionados</option>
					<option value="all_class_students">Todos de curso/turma</option>
					<option value="admin_role">Perfil administrativo</option>
				</select>
				<div class="edu-toolbar-count" id="announcements-count" aria-live="polite">
					Carregando contagem...
				</div>
			</div>
		</div>

		<div class="edu-table-responsive">
			<table class="edu-data-table" id="announcements-table">
				<thead>
					<tr>
						<th style="width: 70px;">ID</th>
						<th>Título</th>
						<th class="text-center" style="width: 130px;">Prioridade</th>
						<th>Público-Alvo</th>
						<th class="text-center" style="width: 150px;">Leituras</th>
						<th style="width: 155px;">Enviado em</th>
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
