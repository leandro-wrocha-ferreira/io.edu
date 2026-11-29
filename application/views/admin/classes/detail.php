<?php
/**
 * @var \app\domain\course_class\CourseClass $course_class
 */
$status_slug = (string) $course_class->get_status();
$status_badge = match ($status_slug) {
	'open_enrollment' => '<span class="edu-badge edu-badge-success edu-badge-dot">Inscrições Abertas</span>',
	'in_progress' => '<span class="edu-badge edu-badge-primary edu-badge-dot">Em Andamento</span>',
	'completed' => '<span class="edu-badge edu-badge-neutral">Concluída</span>',
	'cancelled' => '<span class="edu-badge edu-badge-danger">Cancelada</span>',
	default => '<span class="edu-badge edu-badge-warning">Rascunho</span>',
};
$limit = $course_class->get_enrollment_limit();
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<a href="<?= base_url('admin/turmas') ?>">Turmas</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page"><?= html_escape($course_class->get_name()) ?></span>
			</nav>
			<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
				<h1 class="page-header-title mb-0"><?= html_escape($course_class->get_name()) ?></h1>
				<?= $status_badge ?>
			</div>
			<p class="page-header-subtitle mb-0">
				Curso vinculado: <strong><?= html_escape($course_class->get_course_title() ?? 'Curso #' . $course_class->get_course_id()) ?></strong>
			</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/turmas') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar
			</a>
			<a href="<?= base_url('admin/turmas/' . $course_class->get_id() . '/editar') ?>" class="edu-btn edu-btn-primary">
				<i class="bi bi-pencil me-1" aria-hidden="true"></i> Editar Turma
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

	<div class="row g-4 animate-fade-up animate-delay-1">
		<div class="col-lg-8">
			<div class="edu-card">
				<div class="edu-card-header">
					<h2 class="edu-card-title h6 mb-0">Resumo Operacional</h2>
				</div>
				<div class="edu-card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<div class="p-3 rounded-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
								<div class="small text-muted mb-1">Capacidade de Vagas</div>
								<div class="fw-bold" style="color: var(--edu-text-heading);">
									<?= $limit->is_limited() ? (int) $limit->get_max_students() . ' vagas limitadas' : 'Vagas ilimitadas' ?>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="p-3 rounded-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
								<div class="small text-muted mb-1">Janela de Matrículas</div>
								<div class="fw-bold" style="color: var(--edu-text-heading);">
									<?= $course_class->get_enrollment_starts_at() ? $course_class->get_enrollment_starts_at()->format('d/m/Y H:i') : '—' ?>
									até
									<?= $course_class->get_enrollment_ends_at() ? $course_class->get_enrollment_ends_at()->format('d/m/Y H:i') : '—' ?>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="p-3 rounded-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
								<div class="small text-muted mb-1">Período Letivo</div>
								<div class="fw-bold" style="color: var(--edu-text-heading);">
									<?= $course_class->get_starts_at() ? $course_class->get_starts_at()->format('d/m/Y H:i') : '—' ?>
									até
									<?= $course_class->get_ends_at() ? $course_class->get_ends_at()->format('d/m/Y H:i') : '—' ?>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="p-3 rounded-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
								<div class="small text-muted mb-1">Descrição</div>
								<div style="color: var(--edu-text-main);">
									<?= html_escape($course_class->get_description() ?: 'Nenhuma descrição informada.') ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-4">
			<div class="edu-card">
				<div class="edu-card-header">
					<h2 class="edu-card-title h6 mb-0">Alterar Status</h2>
				</div>
				<div class="edu-card-body">
					<form action="<?= base_url('admin/turmas/' . $course_class->get_id() . '/status') ?>" method="POST">
						<div class="mb-3">
							<label for="quick-class-status" class="edu-form-label">Status Operacional</label>
							<select class="form-select edu-form-select" id="quick-class-status" name="status" required>
								<option value="draft" <?= $status_slug === 'draft' ? 'selected' : '' ?>>Rascunho</option>
								<option value="open_enrollment" <?= $status_slug === 'open_enrollment' ? 'selected' : '' ?>>Inscrições Abertas</option>
								<option value="in_progress" <?= $status_slug === 'in_progress' ? 'selected' : '' ?>>Em Andamento</option>
								<option value="completed" <?= $status_slug === 'completed' ? 'selected' : '' ?>>Concluída</option>
								<option value="cancelled" <?= $status_slug === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
							</select>
						</div>
						<button type="submit" class="edu-btn edu-btn-primary w-100">
							<i class="bi bi-check-lg me-1" aria-hidden="true"></i> Atualizar Status
						</button>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
