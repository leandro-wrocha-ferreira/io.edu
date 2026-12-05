<?php
/**
 * @var \app\domain\notification\Announcement $announcement
 * @var array<\app\domain\notification\AnnouncementRecipient> $recipients
 * @var int $total_recipients
 * @var int $read_count
 */
$priority_slug = (string) $announcement->get_priority();
$priority_badge = match ($priority_slug) {
	'urgent' => '<span class="edu-badge edu-badge-danger edu-badge-dot">Urgente</span>',
	'important' => '<span class="edu-badge edu-badge-warning edu-badge-dot">Importante</span>',
	default => '<span class="edu-badge edu-badge-neutral edu-badge-dot">Normal</span>',
};
$target_label = match ((string) $announcement->get_target_type()) {
	'all_students' => 'Todos os Alunos Ativos',
	'single_student' => 'Aluno Específico',
	'selected_class_students' => 'Alunos Selecionados de Curso/Turma',
	'all_class_students' => 'Todos os Alunos de Curso/Turma',
	'admin_role' => 'Perfil Administrativo' . ($announcement->get_target_role_name() ? ' (' . $announcement->get_target_role_name() . ')' : ''),
	default => (string) $announcement->get_target_type(),
};
$read_percentage = $total_recipients > 0 ? (int) round(($read_count / $total_recipients) * 100) : 0;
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
				<span class="active" aria-current="page">Detalhes #<?= (int) $announcement->get_id() ?></span>
			</nav>
			<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
				<h1 class="page-header-title mb-0"><?= html_escape($announcement->get_title()) ?></h1>
				<?= $priority_badge ?>
			</div>
			<p class="page-header-subtitle mb-0">
				Enviado por <strong><?= html_escape($announcement->get_sender_name() ?? 'Administrador') ?></strong>
				em <?= html_escape($announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—') ?>
			</p>
		</div>
		<div class="page-header-actions d-flex flex-wrap gap-2">
			<a href="<?= base_url('admin/avisos') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar
			</a>
			<?= form_open('admin/avisos/excluir/' . (int) $announcement->get_id(), [
				'class' => 'm-0 js-confirm-delete-form',
				'data-confirm' => 'Deseja realmente excluir este aviso? O aviso deixará de aparecer no mural dos destinatários.',
			]) ?>
				<button type="submit" class="edu-btn edu-btn-danger">
					<i class="bi bi-trash3 me-1" aria-hidden="true"></i> Excluir Aviso
				</button>
			<?= form_close() ?>
		</div>
	</div>

	<div class="row g-4 animate-fade-up animate-delay-1">
		<div class="col-lg-5">
			<div class="edu-card h-100">
				<div class="edu-card-header">
					<h2 class="edu-card-title h6 mb-0">Conteúdo &amp; Alcance</h2>
				</div>
				<div class="edu-card-body">
					<div class="p-3 rounded-3 mb-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
						<div class="small text-edu-muted mb-1">Público-Alvo</div>
						<div class="fw-semibold" style="color: var(--edu-text-heading);"><?= html_escape($target_label) ?></div>
						<?php if ($announcement->get_target_course_title()): ?>
							<div class="small text-edu-muted mt-1">Curso: <?= html_escape($announcement->get_target_course_title()) ?></div>
						<?php endif; ?>
						<?php if ($announcement->get_target_class_name()): ?>
							<div class="small text-edu-muted">Turma: <?= html_escape($announcement->get_target_class_name()) ?></div>
						<?php endif; ?>
					</div>

					<div class="p-3 rounded-3 mb-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
						<div class="d-flex justify-content-between align-items-center mb-1">
							<span class="small text-edu-muted">Taxa de Leitura Individual</span>
							<span class="fw-bold" style="color: var(--edu-text-heading);"><?= (int) $read_count ?> / <?= (int) $total_recipients ?> (<?= $read_percentage ?>%)</span>
						</div>
						<div class="progress" style="height: 8px;">
							<div class="progress-bar bg-success" role="progressbar" style="width: <?= $read_percentage ?>%;" aria-valuenow="<?= $read_percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
						</div>
					</div>

					<h3 class="h6 fw-bold mb-2" style="color: var(--edu-text-heading);">Mensagem Enviada</h3>
					<div class="p-3 rounded-3" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border); color: var(--edu-text-main); white-space: pre-line;">
						<?= html_escape($announcement->get_body()) ?>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-7">
			<div class="edu-card edu-table-card">
				<div class="edu-card-header">
					<h2 class="edu-card-title h6 mb-0">Auditoria de Leitura por Destinatário</h2>
					<span class="edu-badge edu-badge-neutral"><?= (int) $total_recipients ?> destinatário(s)</span>
				</div>
				<div class="edu-table-responsive">
					<table class="edu-data-table">
						<thead>
							<tr>
								<th>Destinatário</th>
								<th>E-mail</th>
								<th class="text-center">Status Individual</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($recipients)): ?>
								<tr>
									<td colspan="3" class="text-center py-4 text-edu-muted">Nenhum destinatário vinculado.</td>
								</tr>
							<?php else: ?>
								<?php foreach ($recipients as $recipient): ?>
									<tr>
										<td class="fw-semibold" style="color: var(--edu-text-heading);">
											<?= html_escape($recipient->get_recipient_name() ?? 'Usuário #' . $recipient->get_recipient_user_id()) ?>
										</td>
										<td class="text-edu-muted">
											<?= html_escape($recipient->get_recipient_email() ?? '—') ?>
										</td>
										<td class="text-center">
											<?php if ($recipient->is_read()): ?>
												<span class="edu-badge edu-badge-success">
													<i class="bi bi-check2-all" aria-hidden="true"></i>
													Lido em <?= html_escape($recipient->get_read_at()->format('d/m/Y H:i')) ?>
												</span>
											<?php else: ?>
												<span class="edu-badge edu-badge-warning">
													<i class="bi bi-envelope" aria-hidden="true"></i> Não lido
												</span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
