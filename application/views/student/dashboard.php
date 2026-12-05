<!-- Page Welcome Banner -->
<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-mortarboard" aria-hidden="true"></i>
			<span class="sep">›</span>
			<span>Área do Aluno</span>
			<span class="sep">›</span>
			<span>Painel Principal</span>
		</p>
		<h1 class="page-header-title">Bem-vindo(a) de volta, <?= html_escape($user_name ?? 'Estudante') ?>!</h1>
		<p class="page-header-subtitle">Pronto para dar o próximo passo na sua formação?</p>
	</div>
	<div class="page-header-actions d-flex gap-2">
		<a href="<?= base_url('aluno/certificados') ?>" class="btn-theme-primary-outline">
			<i class="bi bi-award" aria-hidden="true"></i> Meus Certificados
		</a>
		<a href="<?= base_url('aluno/pedidos') ?>" class="btn-theme-primary-outline">
			<i class="bi bi-receipt" aria-hidden="true"></i> Meus Pedidos
		</a>
		<a href="<?= base_url('cursos') ?>" class="btn-theme-primary-outline">
			<i class="bi bi-search" aria-hidden="true"></i> Explorar Catálogo
		</a>
	</div>
</div>

<!-- Pending Payment Alert -->
<?php if (!empty($pending_enrollments)): ?>
	<section class="mb-4 animate-fade-up animate-delay-1">
		<div class="edu-card p-3 border-warning">
			<div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
				<div>
					<span class="edu-badge edu-badge-warning mb-1">Pagamento Pendente</span>
					<p class="mb-0 fs-7 text-edu-heading">
						Você possui <?= count($pending_enrollments) ?> matrícula(s) aguardando confirmação de pagamento.
					</p>
				</div>
				<div class="d-flex gap-2 flex-wrap">
					<?php foreach ($pending_enrollments as $pending): ?>
						<?php if ($pending['enrollment']->get_order_id() !== null): ?>
							<a href="<?= base_url('aluno/pedidos/' . (int) $pending['enrollment']->get_order_id()) ?>" class="edu-btn edu-btn-primary btn-sm">
								Concluir: <?= html_escape($pending['course']->get_title()) ?>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<!-- Metrics -->
<section class="mb-5 animate-fade-up animate-delay-1" aria-labelledby="section-stats-title">
	<h2 class="visually-hidden" id="section-stats-title">Estatísticas de Aprendizado</h2>
	<div class="row g-4">
		<div class="col-md-4">
			<div class="edu-card p-3 d-flex align-items-center gap-3">
				<div class="stat-icon-wrap stat-icon-primary">
					<i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
				</div>
				<div>
					<span class="stat-label">Cursos Ativos</span>
					<div class="stat-value"><?= (int) ($metrics['active_count'] ?? 0) ?></div>
					<div class="stat-meta">Matrículas liberadas</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="edu-card p-3 d-flex align-items-center gap-3">
				<div class="stat-icon-wrap stat-icon-primary">
					<i class="bi bi-clock-history" aria-hidden="true"></i>
				</div>
				<div>
					<span class="stat-label">Carga Horária Total</span>
					<div class="stat-value"><?= (int) ($metrics['total_hours'] ?? 0) ?><span class="fs-6 text-edu-muted fw-normal">h</span></div>
					<div class="stat-meta">Dos cursos matriculados</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="edu-card p-3 d-flex align-items-center gap-3">
				<div class="stat-icon-wrap stat-icon-primary">
					<i class="bi bi-hourglass-split" aria-hidden="true"></i>
				</div>
				<div>
					<span class="stat-label">Aguardando Pagamento</span>
					<div class="stat-value"><?= (int) ($metrics['pending_count'] ?? 0) ?></div>
					<div class="stat-meta">Pedidos em aberto</div>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Active Enrollments -->
<section class="mb-5 animate-fade-up animate-delay-1" aria-labelledby="section-courses-title">
	<div class="d-flex align-items-center justify-content-between mb-3">
		<h2 class="h5 fw-bold mb-0 text-edu-heading" id="section-courses-title">Meus Cursos Matriculados</h2>
	</div>

	<?php if (empty($active_enrollments)): ?>
		<div class="edu-card p-5 text-center">
			<i class="bi bi-mortarboard fs-1 text-edu-muted d-block mb-3"></i>
			<h3 class="h6 fw-bold text-edu-heading mb-2">Você ainda não possui cursos ativos</h3>
			<p class="text-edu-muted fs-7 mb-3">Explore nosso catálogo de formações e faça sua primeira matrícula.</p>
			<a href="<?= base_url('cursos') ?>" class="edu-btn edu-btn-primary">Explorar Catálogo</a>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<?php foreach ($active_enrollments as $item): ?>
				<?php
					$enrollment = $item['enrollment'];
					$course = $item['course'];
					$snapshot = $item['snapshot'];
				?>
				<div class="col-lg-4 col-md-6">
					<div class="edu-course-card h-100 d-flex flex-column">
						<div class="edu-course-media">
							<div class="w-100 h-100 d-flex align-items-center justify-content-center text-white" style="background: var(--edu-primary-gradient);">
								<i class="bi bi-play-circle-fill fs-1" aria-hidden="true"></i>
							</div>
						</div>
						<div class="edu-course-body d-flex flex-column flex-grow-1">
							<span class="edu-badge edu-badge-success mb-2 align-self-start">Matrícula Ativa</span>
							<h3 class="edu-course-title mb-2"><?= html_escape($course->get_title()) ?></h3>
							<?php if ($snapshot !== null): ?>
								<p class="text-edu-muted fs-8 mb-3">
									Conteúdo obrigatório contratado: <?= (int) $snapshot->get_total_required_modules() ?> módulo(s), <?= (int) $snapshot->get_total_required_lessons() ?> aula(s), <?= (int) $snapshot->get_total_required_blocks() ?> bloco(s).
								</p>
							<?php endif; ?>
							<div class="mt-auto pt-3 border-top border-edu d-flex justify-content-between align-items-center flex-wrap gap-2">
								<span class="fs-8 text-edu-muted">
									<?= $enrollment->get_expires_at() ? 'Válido até ' . html_escape($enrollment->get_expires_at()->format('d/m/Y')) : 'Acesso Vitalício' ?>
								</span>
								<div class="d-flex align-items-center gap-2">
									<?php $course_certificate = $certificates_by_course[(int) $course->get_id()] ?? null; ?>
									<?php if ($course_certificate !== null): ?>
										<a href="<?= base_url('aluno/certificados/' . (int) $course_certificate->get_id() . '/pdf') ?>" class="edu-btn edu-btn-outline btn-sm">
											<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Certificado PDF
										</a>
									<?php elseif (!empty($eligible_course_ids[(int) $course->get_id()])): ?>
										<a href="<?= base_url('aluno/certificados') ?>" class="edu-btn edu-btn-outline btn-sm">
											<i class="bi bi-award" aria-hidden="true"></i> Emitir Certificado
										</a>
									<?php endif; ?>
									<a href="<?= base_url('aluno/aula/' . (int) $course->get_id()) ?>" class="edu-btn edu-btn-primary btn-sm">
										<i class="bi bi-play-fill"></i> Acessar
									</a>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
