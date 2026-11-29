<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Centros de Custo</span>
			</nav>
			<h1 class="page-header-title">Centros de Custo</h1>
			<p class="page-header-subtitle">Gerencie os centros de custo para agrupamento financeiro e faturamento de cursos.</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/centros-de-custo/novo') ?>" class="edu-btn edu-btn-primary">
				<i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Novo Centro de Custo
			</a>
		</div>
	</div>

	<!-- Context Tabs Navigation -->
	<div class="edu-nav-tabs mt-2 mb-4 animate-fade-up">
		<a href="<?= base_url('admin/categorias') ?>" class="edu-nav-tab">
			<i class="bi bi-tags me-1" aria-hidden="true"></i> Categorias Pedagógicas
		</a>
		<a href="<?= base_url('admin/centros-de-custo') ?>" class="edu-nav-tab active">
			<i class="bi bi-diagram-3 me-1" aria-hidden="true"></i> Centros de Custo
		</a>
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
					<input type="search" class="edu-search-input" id="cost-centers-search-input" placeholder="Buscar por código, nome ou descrição..." aria-label="Buscar centros de custo">
				</div>
			</div>
			<div class="edu-toolbar-end">
				<div class="edu-toolbar-count" id="cost-centers-count" aria-live="polite">
					Carregando contagem...
				</div>
			</div>
		</div>

		<div class="edu-table-responsive">
			<table class="edu-data-table" id="cost-centers-table">
				<thead>
					<tr>
						<th style="width: 70px;">ID</th>
						<th>Nome do Centro de Custo</th>
						<th>Descrição</th>
						<th class="text-center" style="width: 120px;">Status</th>
						<th style="width: 160px;">Cadastrado em</th>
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
