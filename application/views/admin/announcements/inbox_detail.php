<?php
/**
 * @var \app\domain\notification\Announcement $announcement
 * @var \app\domain\notification\AnnouncementRecipient $recipient
 */
$priority_slug = (string) $announcement->get_priority();
$priority_badge = match ($priority_slug) {
	'urgent' => '<span class="edu-badge edu-badge-danger">Urgente</span>',
	'important' => '<span class="edu-badge edu-badge-warning">Importante</span>',
	default => '<span class="edu-badge edu-badge-neutral">Normal</span>',
};
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<a href="<?= base_url('admin/avisos/recebidos') ?>">Avisos Recebidos</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Leitura</span>
			</nav>
			<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
				<h1 class="page-header-title mb-0"><?= html_escape($announcement->get_title()) ?></h1>
				<?= $priority_badge ?>
			</div>
			<p class="page-header-subtitle mb-0">
				Enviado por <strong><?= html_escape($announcement->get_sender_name() ?? 'Administração') ?></strong>
				em <?= html_escape($announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—') ?>
			</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/avisos/recebidos') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar aos Recebidos
			</a>
		</div>
	</div>

	<div class="edu-card animate-fade-up animate-delay-1">
		<div class="edu-card-header">
			<span class="small text-edu-muted">Comunicado Oficial</span>
			<?php if ($recipient->is_read()): ?>
				<span class="edu-badge edu-badge-success">
					<i class="bi bi-check2-all" aria-hidden="true"></i>
					Visto em <?= html_escape($recipient->get_read_at()->format('d/m/Y H:i')) ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="edu-card-body">
			<div style="color: var(--edu-text-main); white-space: pre-line; line-height: 1.7;">
				<?= html_escape($announcement->get_body()) ?>
			</div>
		</div>
	</div>
</div>
