<?php
/**
 * @var array<\app\domain\course\Course> $courses
 * @var array<\app\domain\course_class\CourseClass> $classes
 * @var array<\app\domain\identity\Role> $admin_roles
 * @var array<\app\domain\identity\User> $students
 */
$selected_target = set_value('target_type', 'all_students');
$selected_priority = set_value('priority', 'normal');
$selected_course_id = set_value('target_course_id', '');
$selected_class_id = set_value('target_class_id', '');
$selected_role_id = set_value('target_role_id', '');
$selected_single_student_id = set_value('recipient_user_id', '');
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<a href="<?= base_url('admin/avisos') ?>">Mural de Avisos</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Novo Aviso</span>
			</nav>
			<h1 class="page-header-title">Enviar Novo Aviso</h1>
			<p class="page-header-subtitle">Configure o conteúdo do comunicado e defina o público destinatário com rastreamento individual de leitura.</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/avisos') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar ao Mural
			</a>
		</div>
	</div>

	<?php if ($this->session->flashdata('error')): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body"><?= html_escape($this->session->flashdata('error')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if (validation_errors()): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body small"><?= validation_errors() ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?= form_open('admin/avisos/novo', ['id' => 'announcement-create-form']) ?>
		<div class="edu-form-card animate-fade-up animate-delay-1">
			<!-- Section 1: Conteúdo do Aviso -->
			<div class="edu-form-section">
				<div class="edu-form-section-header">
					<div class="edu-form-section-icon">
						<i class="bi bi-megaphone" aria-hidden="true"></i>
					</div>
					<div>
						<h2 class="edu-form-section-title">Conteúdo do Comunicado</h2>
						<p class="edu-form-section-desc">Defina título, nível de prioridade e a mensagem que será exibida no mural dos destinatários.</p>
					</div>
				</div>

				<div class="row g-3">
					<div class="col-md-8 edu-form-field">
						<label class="edu-form-label edu-label-required" for="announcement-title">Título do Aviso</label>
						<input type="text"
						       class="form-control edu-form-control"
						       id="announcement-title"
						       name="title"
						       maxlength="200"
						       value="<?= html_escape(set_value('title', '')) ?>"
						       placeholder="Ex: Cronograma atualizado das aulas ao vivo"
						       required>
						<span class="edu-form-hint">Máximo de 200 caracteres.</span>
					</div>

					<div class="col-md-4 edu-form-field">
						<label class="edu-form-label edu-label-required" for="announcement-priority">Prioridade</label>
						<select class="form-select edu-form-select" id="announcement-priority" name="priority" required>
							<option value="normal" <?= $selected_priority === 'normal' ? 'selected' : '' ?>>Normal</option>
							<option value="important" <?= $selected_priority === 'important' ? 'selected' : '' ?>>Importante</option>
							<option value="urgent" <?= $selected_priority === 'urgent' ? 'selected' : '' ?>>Urgente</option>
						</select>
					</div>

					<div class="col-12 edu-form-field">
						<label class="edu-form-label edu-label-required" for="announcement-body">Mensagem</label>
						<textarea class="form-control edu-form-control"
						          id="announcement-body"
						          name="body"
						          rows="6"
						          placeholder="Escreva o comunicado completo para os destinatários..."
						          required><?= html_escape(set_value('body', '')) ?></textarea>
					</div>
				</div>
			</div>

			<!-- Section 2: Segmentação de Público-Alvo -->
			<div class="edu-form-section">
				<div class="edu-form-section-header">
					<div class="edu-form-section-icon">
						<i class="bi bi-people" aria-hidden="true"></i>
					</div>
					<div>
						<h2 class="edu-form-section-title">Público-Alvo e Segmentação</h2>
						<p class="edu-form-section-desc">Escolha exatamente quem receberá este aviso. Cada destinatário terá controle individual de leitura.</p>
					</div>
				</div>

				<div class="row g-3">
					<div class="col-md-6 edu-form-field">
						<label class="edu-form-label edu-label-required" for="announcement-target-type">Tipo de Destinatário</label>
						<select class="form-select edu-form-select" id="announcement-target-type" name="target_type" required>
							<option value="all_students" <?= $selected_target === 'all_students' ? 'selected' : '' ?>>Todos os alunos ativos</option>
							<option value="single_student" <?= $selected_target === 'single_student' ? 'selected' : '' ?>>Apenas um aluno específico</option>
							<option value="selected_class_students" <?= $selected_target === 'selected_class_students' ? 'selected' : '' ?>>Alunos selecionados de um curso ou turma</option>
							<option value="all_class_students" <?= $selected_target === 'all_class_students' ? 'selected' : '' ?>>Todos os alunos de um curso ou turma</option>
							<option value="admin_role" <?= $selected_target === 'admin_role' ? 'selected' : '' ?>>Membros de um perfil administrativo</option>
						</select>
					</div>
				</div>

				<!-- Panel: Single Student -->
				<div class="mt-3 p-3 rounded-3 d-none"
				     id="target-panel-single-student"
				     style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
					<div class="row g-3">
						<div class="col-md-6 edu-form-field mb-0">
							<label class="edu-form-label" for="single-student-search">Filtrar aluno por nome ou e-mail</label>
							<input type="search"
							       class="form-control edu-form-control"
							       id="single-student-search"
							       placeholder="Digite para buscar aluno...">
						</div>
						<div class="col-md-6 edu-form-field mb-0">
							<label class="edu-form-label edu-label-required" for="recipient-user-id">Aluno Destinatário</label>
							<select class="form-select edu-form-select" id="recipient-user-id" name="recipient_user_id">
								<option value="">Selecione um aluno...</option>
								<?php if (!empty($students)): ?>
									<?php foreach ($students as $student_item): ?>
										<option value="<?= (int) $student_item->get_id() ?>" <?= (string) $selected_single_student_id === (string) $student_item->get_id() ? 'selected' : '' ?>>
											<?= html_escape($student_item->get_name() . ' (' . (string) $student_item->get_email() . ')') ?>
										</option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
						</div>
					</div>
				</div>

				<!-- Panel: Course / Class Scoped -->
				<div class="mt-3 p-3 rounded-3 d-none"
				     id="target-panel-course-class"
				     style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
					<div class="row g-3">
						<div class="col-md-6 edu-form-field">
							<label class="edu-form-label" for="target-course-id">Curso</label>
							<select class="form-select edu-form-select" id="target-course-id" name="target_course_id">
								<option value="">Selecione um curso...</option>
								<?php if (!empty($courses)): ?>
									<?php foreach ($courses as $course_item): ?>
										<option value="<?= (int) $course_item->get_id() ?>" <?= (string) $selected_course_id === (string) $course_item->get_id() ? 'selected' : '' ?>>
											<?= html_escape($course_item->get_title()) ?>
										</option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
							<span class="edu-form-hint">Obrigatório caso nenhuma turma específica seja selecionada.</span>
						</div>

						<div class="col-md-6 edu-form-field">
							<label class="edu-form-label" for="target-class-id">Turma (Opcional)</label>
							<select class="form-select edu-form-select" id="target-class-id" name="target_class_id">
								<option value="">Todas as turmas do curso</option>
								<?php if (!empty($classes)): ?>
									<?php foreach ($classes as $class_item): ?>
										<option value="<?= (int) $class_item->get_id() ?>"
										        data-course-id="<?= (int) $class_item->get_course_id() ?>"
										        <?= (string) $selected_class_id === (string) $class_item->get_id() ? 'selected' : '' ?>>
											<?= html_escape($class_item->get_name() . ($class_item->get_course_title() ? ' — ' . $class_item->get_course_title() : '')) ?>
										</option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
							<span class="edu-form-hint">Restringe o envio apenas aos alunos com matrícula ativa nesta turma.</span>
						</div>
					</div>

					<!-- Panel: Selected Class Students Checkboxes -->
					<div class="mt-2 pt-3 border-top d-none" id="target-panel-selected-students" style="border-color: var(--edu-border) !important;">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
							<label class="edu-form-label mb-0 edu-label-required">Selecione os Alunos Matriculados</label>
							<div class="edu-search-box" style="max-width: 280px;">
								<i class="bi bi-search edu-search-icon" aria-hidden="true"></i>
								<input type="search"
								       class="edu-search-input"
								       id="selected-students-search"
								       placeholder="Filtrar alunos da turma..."
								       aria-label="Filtrar alunos matriculados">
							</div>
						</div>
						<div id="selected-students-container" class="row g-2">
							<div class="col-12 small text-edu-muted">Selecione um curso ou turma acima para carregar os alunos elegíveis.</div>
						</div>
					</div>
				</div>

				<!-- Panel: Admin Role -->
				<div class="mt-3 p-3 rounded-3 d-none"
				     id="target-panel-admin-role"
				     style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
					<div class="row g-3">
						<div class="col-md-6 edu-form-field mb-0">
							<label class="edu-form-label edu-label-required" for="target-role-id">Perfil Administrativo</label>
							<select class="form-select edu-form-select" id="target-role-id" name="target_role_id">
								<option value="">Selecione um perfil...</option>
								<?php if (!empty($admin_roles)): ?>
									<?php foreach ($admin_roles as $role_item): ?>
										<option value="<?= (int) $role_item->get_id() ?>" <?= (string) $selected_role_id === (string) $role_item->get_id() ? 'selected' : '' ?>>
											<?= html_escape($role_item->get_name()) ?>
										</option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
							<span class="edu-form-hint">Todos os usuários ativos vinculados a este perfil receberão notificação individual em "Avisos Recebidos".</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Form Actions -->
			<div class="edu-form-actions">
				<a href="<?= base_url('admin/avisos') ?>" class="edu-btn edu-btn-secondary">Cancelar</a>
				<button type="submit" class="edu-btn edu-btn-primary" id="btn-submit-announcement">
					<i class="bi bi-send me-1" aria-hidden="true"></i> Disparar Aviso
				</button>
			</div>
		</div>
	<?= form_close() ?>
</div>
