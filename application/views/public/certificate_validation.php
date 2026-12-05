<section class="py-5">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-8">
				<!-- Search Header -->
				<div class="edu-card p-4 p-md-5 mb-4 animate-fade-up">
					<div class="text-center mb-4">
						<span class="edu-badge edu-badge-primary mb-2">
							<i class="bi bi-shield-check" aria-hidden="true"></i> Autenticação Pública
						</span>
						<h1 class="h3 fw-bold text-edu-heading mb-2">Validação de Certificado</h1>
						<p class="text-edu-muted fs-7 mb-0">
							Informe o código de autenticidade impresso no certificado (formato <code>CERT-XXXX-XXXX-XXXX</code>) para confirmar a emissão oficial.
						</p>
					</div>

					<?php if ($this->session->flashdata('error')): ?>
						<div class="edu-alert edu-alert-danger mb-4" role="alert" aria-live="polite">
							<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
							<div class="edu-alert-body"><?= html_escape($this->session->flashdata('error')) ?></div>
						</div>
					<?php endif; ?>

					<form action="<?= base_url('certificados/validar') ?>" method="GET" class="row g-2 align-items-end">
						<div class="col-md-8">
							<label for="certificate-validation-code" class="edu-label">Código de Autenticidade</label>
							<input
								type="text"
								id="certificate-validation-code"
								name="codigo"
								class="edu-input text-uppercase"
								placeholder="Ex.: CERT-8F3A-92C1-4B7E"
								value="<?= html_escape($raw_code ?? '') ?>"
								required
							>
						</div>
						<div class="col-md-4 d-grid">
							<button type="submit" class="edu-btn edu-btn-primary">
								<i class="bi bi-search" aria-hidden="true"></i> Validar Certificado
							</button>
						</div>
					</form>
				</div>

				<!-- Verification Result -->
				<?php if (!empty($searched)): ?>
					<?php if (!empty($found) && !empty($certificate)): ?>
						<?php $workload_hours = $certificate->get_workload_hours_snapshot(); ?>
						<div class="edu-card p-4 p-md-5 animate-fade-up animate-delay-1">
							<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 pb-3 border-bottom border-edu">
								<span class="edu-badge edu-badge-success">
									<i class="bi bi-patch-check-fill" aria-hidden="true"></i> Certificado Autêntico e Válido
								</span>
								<code class="fs-7 fw-bold text-edu-primary"><?= html_escape((string) $certificate->get_validation_code()) ?></code>
							</div>

							<div class="row g-4">
								<div class="col-md-6">
									<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Titular do Certificado</span>
									<p class="h6 fw-bold text-edu-heading mb-0"><?= html_escape($certificate->get_student_name_snapshot()) ?></p>
								</div>
								<div class="col-md-6">
									<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Instituição Emissora</span>
									<p class="h6 fw-bold text-edu-heading mb-0"><?= html_escape($certificate->get_institution_name_snapshot()) ?></p>
								</div>
								<div class="col-12">
									<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Curso Concluído</span>
									<p class="h5 fw-bold text-edu-heading mb-0"><?= html_escape($certificate->get_course_title_snapshot()) ?></p>
								</div>
								<?php if ($workload_hours !== null && $workload_hours > 0): ?>
									<div class="col-md-4">
										<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Carga Horária</span>
										<p class="fs-6 fw-semibold text-edu-heading mb-0"><?= (int) $workload_hours ?> horas</p>
									</div>
								<?php endif; ?>
								<div class="col-md-4">
									<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Data de Conclusão</span>
									<p class="fs-6 fw-semibold text-edu-heading mb-0"><?= html_escape($certificate->get_completed_at()->format('d/m/Y')) ?></p>
								</div>
								<div class="col-md-4">
									<span class="fs-8 text-edu-muted text-uppercase fw-semibold d-block mb-1">Data de Emissão</span>
									<p class="fs-6 fw-semibold text-edu-heading mb-0"><?= html_escape($certificate->get_issued_at()->format('d/m/Y')) ?></p>
								</div>
							</div>
						</div>
					<?php else: ?>
						<div class="edu-card p-4 p-md-5 text-center animate-fade-up animate-delay-1">
							<i class="bi bi-exclamation-triangle fs-1 text-warning d-block mb-3" aria-hidden="true"></i>
							<h2 class="h5 fw-bold text-edu-heading mb-2">Certificado não encontrado</h2>
							<p class="text-edu-muted fs-7 mb-0">
								Não localizamos nenhum certificado emitido com o código <strong><?= html_escape($normalized_code ?? '') ?></strong>. Verifique se todos os caracteres foram digitados corretamente.
							</p>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
