<!-- Page Header -->
<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-award" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/painel') ?>">Área do Aluno</a>
			<span class="sep">›</span>
			<span class="active" aria-current="page">Meus Certificados</span>
		</p>
		<h1 class="page-header-title">Meus Certificados</h1>
		<p class="page-header-subtitle">Emita novos certificados de conclusão e faça o download dos seus documentos oficiais a qualquer momento.</p>
	</div>
	<div class="page-header-actions">
		<a href="<?= base_url('certificados/validar') ?>" class="edu-btn edu-btn-outline">
			<i class="bi bi-shield-check" aria-hidden="true"></i> Validar Código
		</a>
		<a href="<?= base_url('aluno/painel') ?>" class="edu-btn edu-btn-secondary">
			<i class="bi bi-arrow-left" aria-hidden="true"></i> Meu Painel
		</a>
	</div>
</div>

<!-- Eligible Courses Section -->
<?php if (!empty($eligible_courses)): ?>
	<section class="mb-5 animate-fade-up animate-delay-1" aria-labelledby="eligible-certificates-heading">
		<div class="d-flex align-items-center justify-content-between mb-3">
			<h2 class="h5 fw-bold text-edu-heading mb-0" id="eligible-certificates-heading">
				<i class="bi bi-stars text-edu-primary me-1" aria-hidden="true"></i> Disponíveis para Emissão
			</h2>
			<span class="edu-badge edu-badge-primary"><?= count($eligible_courses) ?> curso(s)</span>
		</div>

		<div class="row g-4">
			<?php foreach ($eligible_courses as $eligible_item): ?>
				<?php
					$eligible_course = $eligible_item['course'];
					$eligible_workload = $eligible_course->get_workload_in_hours();
				?>
				<div class="col-lg-6">
					<div class="edu-card p-4 h-100 d-flex flex-column justify-content-between gap-3">
						<div>
							<div class="d-flex align-items-center justify-content-between gap-2 mb-2">
								<span class="edu-badge edu-badge-success">100% Concluído</span>
								<?php if ($eligible_workload !== null && $eligible_workload > 0): ?>
									<span class="fs-8 text-edu-muted">
										<i class="bi bi-clock me-1" aria-hidden="true"></i><?= (int) $eligible_workload ?> horas
									</span>
								<?php endif; ?>
							</div>
							<h3 class="h6 fw-bold text-edu-heading mb-1"><?= html_escape($eligible_course->get_title()) ?></h3>
							<p class="fs-7 text-edu-muted mb-0">
								Você completou <?= (int) $eligible_item['completed_lessons'] ?> de <?= (int) $eligible_item['total_lessons'] ?> aula(s) publicada(s).
							</p>
						</div>

						<div class="pt-3 border-top border-edu d-flex align-items-center justify-content-between gap-2">
							<span class="fs-8 text-edu-muted">Pronto para emissão</span>
							<?= form_open('aluno/certificados/emitir/' . (int) $eligible_course->get_id(), ['class' => 'm-0']) ?>
								<button type="submit" class="edu-btn edu-btn-primary edu-btn-sm">
									<i class="bi bi-award" aria-hidden="true"></i> Emitir Certificado
								</button>
							<?= form_close() ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<!-- Issued Certificates Section -->
<section class="animate-fade-up animate-delay-1" aria-labelledby="issued-certificates-heading">
	<div class="d-flex align-items-center justify-content-between mb-3">
		<h2 class="h5 fw-bold text-edu-heading mb-0" id="issued-certificates-heading">
			<i class="bi bi-patch-check-fill text-edu-success me-1" aria-hidden="true"></i> Certificados Emitidos
		</h2>
		<span class="edu-badge edu-badge-neutral"><?= count($issued_certificates) ?> documento(s)</span>
	</div>

	<?php if (empty($issued_certificates)): ?>
		<div class="edu-card p-5 text-center">
			<i class="bi bi-award fs-1 text-edu-muted d-block mb-3" aria-hidden="true"></i>
			<h3 class="h6 fw-bold text-edu-heading mb-2">Você ainda não possui certificados emitidos</h3>
			<p class="text-edu-muted fs-7 mb-3">Conclua 100% das aulas de um curso com certificado habilitado para emitir seu documento oficial em PDF.</p>
			<a href="<?= base_url('aluno/painel') ?>" class="edu-btn edu-btn-primary">Ir para Meus Cursos</a>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<?php foreach ($issued_certificates as $certificate): ?>
				<?php
					$cert_workload = $certificate->get_workload_hours_snapshot();
					$cert_code = (string) $certificate->get_validation_code();
				?>
				<div class="col-lg-6">
					<div class="edu-card p-4 h-100 d-flex flex-column justify-content-between gap-3">
						<div>
							<div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
								<span class="edu-badge edu-badge-success">
									<i class="bi bi-patch-check-fill" aria-hidden="true"></i> Certificado Oficial
								</span>
								<span class="fs-8 text-edu-muted">
									Emitido em <?= html_escape($certificate->get_issued_at()->format('d/m/Y')) ?>
								</span>
							</div>

							<h3 class="h5 fw-bold text-edu-heading mb-2"><?= html_escape($certificate->get_course_title_snapshot()) ?></h3>

							<p class="fs-7 text-edu-main mb-2">
								<strong>Titular:</strong> <?= html_escape($certificate->get_student_name_snapshot()) ?>
							</p>

							<div class="d-flex flex-wrap gap-3 fs-8 text-edu-muted">
								<span>
									<i class="bi bi-building me-1" aria-hidden="true"></i><?= html_escape($certificate->get_institution_name_snapshot()) ?>
								</span>
								<?php if ($cert_workload !== null && $cert_workload > 0): ?>
									<span>
										<i class="bi bi-clock me-1" aria-hidden="true"></i><?= (int) $cert_workload ?>h
									</span>
								<?php endif; ?>
								<span>
									<i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Conclusão: <?= html_escape($certificate->get_completed_at()->format('d/m/Y')) ?>
								</span>
							</div>
						</div>

						<div class="pt-3 border-top border-edu d-flex align-items-center justify-content-between flex-wrap gap-2">
							<code class="fs-8 fw-bold text-edu-primary"><?= html_escape($cert_code) ?></code>
							<div class="d-flex align-items-center gap-2">
								<a href="<?= base_url('certificados/validar/' . rawurlencode($cert_code)) ?>" class="edu-btn edu-btn-outline edu-btn-sm" target="_blank" rel="noopener noreferrer">
									<i class="bi bi-shield-check" aria-hidden="true"></i> Validar
								</a>
								<a href="<?= base_url('aluno/certificados/' . (int) $certificate->get_id() . '/pdf') ?>" class="edu-btn edu-btn-primary edu-btn-sm">
									<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Baixar PDF
								</a>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
