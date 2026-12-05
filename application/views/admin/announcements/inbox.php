<?php
/**
 * @var array<int, array{announcement: \app\domain\notification\Announcement, recipient: \app\domain\notification\AnnouncementRecipient, is_read: bool}> $items
 * @var int $total_items
 * @var int $unread_count
 * @var string $current_filter
 * @var int $current_page
 * @var int $per_page
 */
$current_page = max(1, (int) ($current_page ?? 1));
$per_page = max(1, (int) ($per_page ?? 12));
$total_items = max(0, (int) ($total_items ?? 0));
$total_pages = (int) ceil($total_items / $per_page);
$build_page_url = static function (int $target_page) use ($current_filter): string {
	$query = ['pagina' => $target_page];
	if ($current_filter !== '') {
		$query['filtro'] = $current_filter;
	}
	return base_url('admin/avisos/recebidos?' . http_build_query($query));
};
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Avisos Recebidos</span>
			</nav>
			<div class="d-flex align-items-center gap-2">
				<h1 class="page-header-title mb-0">Avisos Recebidos</h1>
				<span class="edu-badge edu-badge-primary" data-unread-badge="summary"><?= (int) $unread_count ?> não lido(s)</span>
			</div>
			<p class="page-header-subtitle">Comunicados internos endereçados ao seu perfil administrativo.</p>
		</div>
		<div class="page-header-actions d-flex gap-2">
			<a href="<?= base_url('admin/avisos/recebidos') ?>" class="edu-btn <?= $current_filter === '' ? 'edu-btn-primary' : 'edu-btn-outline' ?>">
				Todos
			</a>
			<a href="<?= base_url('admin/avisos/recebidos?filtro=nao-lidas') ?>" class="edu-btn <?= $current_filter === 'nao-lidas' ? 'edu-btn-primary' : 'edu-btn-outline' ?>">
				Não Lidos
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

	<div class="animate-fade-up animate-delay-1">
		<?php if (empty($items)): ?>
			<div class="edu-card p-5 text-center">
				<i class="bi bi-bell-slash fs-1 text-edu-muted d-block mb-3" aria-hidden="true"></i>
				<h2 class="h6 fw-bold mb-2" style="color: var(--edu-text-heading);">Nenhum aviso encontrado</h2>
				<p class="text-edu-muted small mb-0">Você está em dia com todas as notificações recebidas.</p>
			</div>
		<?php else: ?>
			<div class="d-flex flex-column gap-3">
				<?php foreach ($items as $item): ?>
					<?php
						$announcement = $item['announcement'];
						$recipient = $item['recipient'];
						$is_read = (bool) $item['is_read'];
						$announcement_id = (int) $announcement->get_id();
						$priority_slug = (string) $announcement->get_priority();
						$priority_badge = match ($priority_slug) {
							'urgent' => '<span class="edu-badge edu-badge-danger">Urgente</span>',
							'important' => '<span class="edu-badge edu-badge-warning">Importante</span>',
							default => '<span class="edu-badge edu-badge-neutral">Normal</span>',
						};
					?>
					<div class="edu-card p-4 announcement-inbox-card <?= $is_read ? '' : 'border-primary' ?>"
					     data-announcement-id="<?= $announcement_id ?>">
						<div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
							<div class="flex-grow-1">
								<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
									<?= $priority_badge ?>
									<?php if (!$is_read): ?>
										<span class="edu-badge edu-badge-primary js-unread-pill">Não lido</span>
									<?php else: ?>
										<span class="edu-badge edu-badge-success js-read-pill">
											<i class="bi bi-check2-all" aria-hidden="true"></i>
											Visto em <?= html_escape($recipient->get_read_at()->format('d/m/Y H:i')) ?>
										</span>
									<?php endif; ?>
									<span class="small text-edu-muted">
										<?= html_escape($announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—') ?>
									</span>
								</div>

								<h2 class="h5 fw-bold mb-2">
									<a href="<?= base_url('admin/avisos/recebidos/' . $announcement_id) ?>"
									   class="text-decoration-none"
									   style="color: var(--edu-text-heading);">
										<?= html_escape($announcement->get_title()) ?>
									</a>
								</h2>

								<p class="mb-0 text-edu-muted small">
									<?= html_escape(mb_strimwidth($announcement->get_body(), 0, 200, '...')) ?>
								</p>
							</div>

							<div class="d-flex flex-wrap align-items-center gap-2">
								<a href="<?= base_url('admin/avisos/recebidos/' . $announcement_id) ?>" class="edu-btn edu-btn-outline btn-sm">
									<i class="bi bi-eye me-1" aria-hidden="true"></i> Abrir
								</a>
								<?php if (!$is_read): ?>
									<?= form_open('admin/avisos/recebidos/marcar-lido/' . $announcement_id, ['class' => 'm-0 js-mark-read-form']) ?>
										<button type="submit"
										        class="edu-btn edu-btn-primary btn-sm js-mark-read-btn"
										        data-url="<?= base_url('admin/avisos/recebidos/marcar-lido/' . $announcement_id) ?>">
											<i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Marcar como visto
										</button>
									<?= form_close() ?>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ($total_items > $per_page && $total_pages > 1): ?>
				<nav class="mt-4" aria-label="Paginação de avisos recebidos">
					<ul class="pagination justify-content-center mb-0">
						<li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
							<a class="page-link"
							   href="<?= $current_page > 1 ? $build_page_url($current_page - 1) : '#' ?>"
							   <?= $current_page <= 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
								Anterior
							</a>
						</li>
						<?php for ($page_num = 1; $page_num <= $total_pages; $page_num++): ?>
							<li class="page-item <?= $page_num === $current_page ? 'active' : '' ?>">
								<a class="page-link"
								   href="<?= $build_page_url($page_num) ?>"
								   <?= $page_num === $current_page ? 'aria-current="page"' : '' ?>>
									<?= $page_num ?>
								</a>
							</li>
						<?php endfor; ?>
						<li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
							<a class="page-link"
							   href="<?= $current_page < $total_pages ? $build_page_url($current_page + 1) : '#' ?>"
							   <?= $current_page >= $total_pages ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
								Próxima
							</a>
						</li>
					</ul>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
