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
<!-- Page Header -->
<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-bell" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/painel') ?>">Área do Aluno</a>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/avisos') ?>">Mural de Avisos</a>
			<span class="sep">›</span>
			<span class="active" aria-current="page">Leitura</span>
		</p>
		<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
			<h1 class="page-header-title mb-0"><?= html_escape($announcement->get_title()) ?></h1>
			<?= $priority_badge ?>
		</div>
		<p class="page-header-subtitle mb-0">
			Enviado por <strong><?= html_escape($announcement->get_sender_name() ?? 'Coordenação') ?></strong>
			em <?= html_escape($announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—') ?>
		</p>
	</div>
	<div class="page-header-actions">
		<a href="<?= base_url('aluno/avisos') ?>" class="edu-btn edu-btn-secondary">
			<i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao Mural
		</a>
	</div>
</div>

<div class="edu-card animate-fade-up animate-delay-1">
	<div class="edu-card-header">
		<div class="d-flex flex-wrap align-items-center gap-2">
			<?php if ($announcement->get_target_course_title()): ?>
				<span class="edu-badge edu-badge-neutral"><?= html_escape($announcement->get_target_course_title()) ?></span>
			<?php endif; ?>
			<?php if ($announcement->get_target_class_name()): ?>
				<span class="edu-badge edu-badge-neutral"><?= html_escape($announcement->get_target_class_name()) ?></span>
			<?php endif; ?>
		</div>
		<?php if ($recipient->is_read()): ?>
			<span class="edu-badge edu-badge-success">
				<i class="bi bi-check2-all" aria-hidden="true"></i>
				Visto em <?= html_escape($recipient->get_read_at()->format('d/m/Y H:i')) ?>
			</span>
		<?php endif; ?>
	</div>
	<div class="edu-card-body">
		<div style="color: var(--edu-text-main); white-space: pre-line; line-height: 1.75;">
			<?= html_escape($announcement->get_body()) ?>
		</div>
	</div>
</div>
