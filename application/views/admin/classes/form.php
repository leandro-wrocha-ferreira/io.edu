<?php
/**
 * @var \app\domain\course_class\CourseClass|null $course_class
 * @var array<\app\domain\course\Course> $courses
 */
$is_edit = !empty($course_class);
$enrollment_starts_val = ($is_edit && $course_class->get_enrollment_starts_at()) ? $course_class->get_enrollment_starts_at()->format('Y-m-d\TH:i') : '';
$enrollment_ends_val = ($is_edit && $course_class->get_enrollment_ends_at()) ? $course_class->get_enrollment_ends_at()->format('Y-m-d\TH:i') : '';
$starts_val = ($is_edit && $course_class->get_starts_at()) ? $course_class->get_starts_at()->format('Y-m-d\TH:i') : '';
$ends_val = ($is_edit && $course_class->get_ends_at()) ? $course_class->get_ends_at()->format('Y-m-d\TH:i') : '';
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
				<span class="active" aria-current="page"><?= $is_edit ? 'Editar' : 'Nova' ?></span>
			</nav>
			<h1 class="page-header-title"><?= $is_edit ? 'Editar Turma' : 'Nova Turma' ?></h1>
			<p class="page-header-subtitle">Defina o curso vinculado, capacidade de vagas e janelas temporais de matrícula e realização.</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/turmas') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar para Listagem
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

	<?php if (validation_errors()): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body small"><?= validation_errors() ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<form action="<?= current_url() ?>" method="POST" id="class-form">
		<div class="row g-4 align-items-start">
			<!-- Left Column (8 cols): Identificação e Janelas -->
			<div class="col-xl-8">
				<div class="edu-form-card animate-fade-up animate-delay-1">
					<!-- Section 1: Identificação -->
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-collection" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Identificação da Turma</h2>
								<p class="edu-form-section-desc">Nome da turma, curso base e observações operacionais.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-md-7 edu-form-field">
								<label class="edu-form-label edu-label-required" for="class-name">Nome da Turma</label>
								<input type="text"
								       class="form-control edu-form-control"
								       id="class-name"
								       name="name"
								       value="<?= html_escape(set_value('name', $is_edit ? $course_class->get_name() : '')) ?>"
								       placeholder="Ex: Turma 2026.1 — Noite"
								       maxlength="255"
								       required>
							</div>

							<div class="col-md-5 edu-form-field">
								<label class="edu-form-label edu-label-required" for="class-course-id">Curso Associado</label>
								<?php $selected_course_id = set_value('course_id', $is_edit ? $course_class->get_course_id() : ''); ?>
								<select class="form-select edu-form-select" id="class-course-id" name="course_id" required>
									<option value="">Selecione um curso...</option>
									<?php if (!empty($courses)): ?>
										<?php foreach ($courses as $course_item): ?>
											<option value="<?= $course_item->get_id() ?>" <?= (string) $selected_course_id === (string) $course_item->get_id() ? 'selected' : '' ?>>
												<?= html_escape($course_item->get_title()) ?>
											</option>
										<?php endforeach; ?>
									<?php endif; ?>
								</select>
							</div>

							<div class="col-12 edu-form-field">
								<label class="edu-form-label" for="class-description">Descrição / Observações</label>
								<textarea class="form-control edu-form-control"
								          id="class-description"
								          name="description"
								          rows="3"
								          placeholder="Informações sobre cronograma, encontros ao vivo ou perfil do grupo..."><?= html_escape(set_value('description', $is_edit ? ($course_class->get_description() ?? '') : '')) ?></textarea>
							</div>
						</div>
					</div>

					<!-- Section 2: Janelas Temporais -->
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-calendar-range" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Janelas de Matrícula e Período Letivo</h2>
								<p class="edu-form-section-desc">Defina datas opcionais de abertura/fechamento de inscrições e realização das aulas.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="enrollment-starts-at">Início das Matrículas</label>
								<input type="datetime-local"
								       class="form-control edu-form-control"
								       id="enrollment-starts-at"
								       name="enrollment_starts_at"
								       value="<?= html_escape(set_value('enrollment_starts_at', $enrollment_starts_val)) ?>">
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="enrollment-ends-at">Fim das Matrículas</label>
								<input type="datetime-local"
								       class="form-control edu-form-control"
								       id="enrollment-ends-at"
								       name="enrollment_ends_at"
								       value="<?= html_escape(set_value('enrollment_ends_at', $enrollment_ends_val)) ?>">
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="starts-at">Início das Aulas</label>
								<input type="datetime-local"
								       class="form-control edu-form-control"
								       id="starts-at"
								       name="starts_at"
								       value="<?= html_escape(set_value('starts_at', $starts_val)) ?>">
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="ends-at">Término das Aulas</label>
								<input type="datetime-local"
								       class="form-control edu-form-control"
								       id="ends-at"
								       name="ends_at"
								       value="<?= html_escape(set_value('ends_at', $ends_val)) ?>">
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Right Column (4 cols Sticky): Status, Vagas e Ações -->
			<div class="col-xl-4">
				<div class="edu-form-card edu-sticky-sidebar animate-fade-up animate-delay-2">
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-sliders" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Status & Capacidade</h2>
								<p class="edu-form-section-desc">Ciclo operacional e limite de vagas.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-12 edu-form-field">
								<label class="edu-form-label edu-label-required" for="class-status">Status da Turma</label>
								<?php $selected_status = set_value('status', $is_edit ? (string) $course_class->get_status() : 'draft'); ?>
								<select class="form-select edu-form-select" id="class-status" name="status" required>
									<option value="draft" <?= $selected_status === 'draft' ? 'selected' : '' ?>>Rascunho</option>
									<option value="open_enrollment" <?= $selected_status === 'open_enrollment' ? 'selected' : '' ?>>Inscrições Abertas</option>
									<option value="in_progress" <?= $selected_status === 'in_progress' ? 'selected' : '' ?>>Em Andamento</option>
									<option value="completed" <?= $selected_status === 'completed' ? 'selected' : '' ?>>Concluída</option>
									<option value="cancelled" <?= $selected_status === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
								</select>
							</div>

							<div class="col-12 edu-form-field">
								<label class="edu-form-label edu-label-required" for="enrollment-limit-type">Limite de Vagas</label>
								<?php
									$current_limit_type = $is_edit ? $course_class->get_enrollment_limit()->get_type() : 'unlimited';
									$selected_limit_type = set_value('enrollment_limit_type', $current_limit_type);
								?>
								<select class="form-select edu-form-select" id="enrollment-limit-type" name="enrollment_limit_type" required>
									<option value="unlimited" <?= $selected_limit_type === 'unlimited' ? 'selected' : '' ?>>Vagas Ilimitadas</option>
									<option value="limited" <?= $selected_limit_type === 'limited' ? 'selected' : '' ?>>Vagas Limitadas</option>
								</select>
							</div>

							<div class="col-12 edu-form-field <?= $selected_limit_type === 'limited' ? '' : 'd-none' ?>" id="max-students-container">
								<label class="edu-form-label edu-label-required" for="max-students">Máximo de Alunos</label>
								<?php
									$current_max_students = ($is_edit && $course_class->get_enrollment_limit()->get_max_students() !== null)
										? (string) $course_class->get_enrollment_limit()->get_max_students()
										: '';
								?>
								<input type="number"
								       class="form-control edu-form-control"
								       id="max-students"
								       name="max_students"
								       min="1"
								       step="1"
								       value="<?= html_escape(set_value('max_students', $current_max_students)) ?>"
								       placeholder="Ex: 40">
								<span class="edu-form-hint">Obrigatório quando o limite de vagas for restrito.</span>
							</div>
						</div>
					</div>

					<div class="edu-form-actions">
						<a href="<?= base_url('admin/turmas') ?>" class="edu-btn edu-btn-secondary">Cancelar</a>
						<button type="submit" class="edu-btn edu-btn-primary" id="btn-submit">
							<i class="bi bi-check-lg me-1" aria-hidden="true"></i> Salvar Turma
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
