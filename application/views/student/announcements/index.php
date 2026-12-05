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
	return base_url('aluno/avisos?' . http_build_query($query));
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
			<span class="active" aria-current="page">Mural de Avisos</span>
		</p>
		<div class="d-flex flex-wrap align-items-center gap-2">
			<h1 class="page-header-title mb-0">Mural de Avisos</h1>
			<span class="edu-badge edu-badge-primary" data-unread-badge="summary"><?= (int) $unread_count ?> não lido(s)</span>
		</div>
		<p class="page-header-subtitle">Acompanhe comunicados importantes da coordenação e das suas turmas.</p>
	</div>
	<div class="page-header-actions d-flex flex-wrap gap-2">
		<a href="<?= base_url('aluno/avisos') ?>" class="edu-btn <?= $current_filter === '' ? 'edu-btn-primary' : 'edu-btn-outline' ?>">
			Todos
		</a>
		<a href="<?= base_url('aluno/avisos?filtro=nao-lidas') ?>" class="edu-btn <?= $current_filter === 'nao-lidas' ? 'edu-btn-primary' : 'edu-btn-outline' ?>">
			Não Lidos
		</a>
		<a href="<?= base_url('aluno/painel') ?>" class="edu-btn edu-btn-secondary">
			<i class="bi bi-arrow-left" aria-hidden="true"></i> Meu Painel
		</a>
	</div>
</div>

<section class="animate-fade-up animate-delay-1" aria-label="Lista de avisos">
	<?php if (empty($items)): ?>
		<div class="edu-card p-5 text-center">
			<i class="bi bi-bell-slash fs-1 text-edu-muted d-block mb-3" aria-hidden="true"></i>
			<h2 class="h6 fw-bold text-edu-heading mb-2">Nenhum aviso disponível</h2>
			<p class="text-edu-muted fs-7 mb-0">Não há comunicados correspondentes ao filtro selecionado no momento.</p>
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
				<article class="edu-card p-4 announcement-inbox-card <?= $is_read ? '' : 'border-primary' ?>"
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
								<?php if ($announcement->get_target_course_title()): ?>
									<span class="edu-badge edu-badge-neutral"><?= html_escape($announcement->get_target_course_title()) ?></span>
								<?php endif; ?>
								<span class="fs-8 text-edu-muted">
									<?= html_escape($announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—') ?>
								</span>
							</div>

							<h2 class="h5 fw-bold mb-2">
								<a href="<?= base_url('aluno/avisos/' . $announcement_id) ?>"
								   class="text-decoration-none text-edu-heading">
									<?= html_escape($announcement->get_title()) ?>
								</a>
							</h2>

							<p class="fs-7 text-edu-muted mb-0">
								<?= html_escape(mb_strimwidth($announcement->get_body(), 0, 220, '...')) ?>
							</p>
						</div>

						<div class="d-flex flex-wrap align-items-center gap-2">
							<a href="<?= base_url('aluno/avisos/' . $announcement_id) ?>" class="edu-btn edu-btn-outline edu-btn-sm">
								<i class="bi bi-eye" aria-hidden="true"></i> Ler Aviso
							</a>
							<?php if (!$is_read): ?>
								<?= form_open('aluno/avisos/marcar-lido/' . $announcement_id, ['class' => 'm-0 js-mark-read-form']) ?>
									<button type="submit"
									        class="edu-btn edu-btn-primary edu-btn-sm js-mark-read-btn"
									        data-url="<?= base_url('aluno/avisos/marcar-lido/' . $announcement_id) ?>">
										<i class="bi bi-check2-circle" aria-hidden="true"></i> Marcar como visto
									</button>
								<?= form_close() ?>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ($total_items > $per_page && $total_pages > 1): ?>
			<nav class="mt-4" aria-label="Paginação do mural de avisos">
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
</section>
