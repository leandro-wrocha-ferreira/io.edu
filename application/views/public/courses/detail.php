<!-- Course Detail Banner -->
<section class="py-5 bg-edu-surface border-bottom border-edu" aria-labelledby="course-detail-title">
	<div class="container">
		<nav aria-label="breadcrumb" class="mb-3">
			<ol class="breadcrumb fs-7 mb-0">
				<li class="breadcrumb-item"><a href="<?= base_url('cursos') ?>" class="text-edu-muted text-decoration-none">Catálogo</a></li>
				<?php if (!empty($category)): ?>
					<li class="breadcrumb-item"><a href="<?= base_url('cursos?categoria=' . (int) $category->get_id()) ?>" class="text-edu-muted text-decoration-none"><?= html_escape($category->get_name()) ?></a></li>
				<?php endif; ?>
				<li class="breadcrumb-item active text-edu-heading" aria-current="page"><?= html_escape($course->get_title()) ?></li>
			</ol>
		</nav>

		<div class="row g-5 align-items-start">
			<!-- Main Left Column -->
			<div class="col-lg-8 animate-fade-up">
				<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
					<span class="edu-badge edu-badge-primary"><?= html_escape($category ? $category->get_name() : 'Curso Online') ?></span>
					<?php if ($course->is_certificate_enabled()): ?>
						<span class="edu-badge edu-badge-success"><i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i> Certificado Reconhecido</span>
					<?php endif; ?>
				</div>

				<h1 class="display-6 fw-bold text-edu-heading mb-3" id="course-detail-title">
					<?= html_escape($course->get_title()) ?>
				</h1>

				<?php if ($course->get_short_description()): ?>
					<p class="lead text-edu-muted fs-6 mb-4">
						<?= html_escape($course->get_short_description()) ?>
					</p>
				<?php endif; ?>

				<!-- Quick Highlights Grid -->
				<div class="row g-3 mb-5 text-edu-heading">
					<div class="col-sm-4 col-6">
						<div class="p-3 border-edu rounded-3 bg-edu-surface">
							<span class="fs-8 text-edu-muted d-block"><i class="bi bi-clock me-1 text-edu-primary" aria-hidden="true"></i> Carga Horária</span>
							<strong class="fs-6"><?= (int) ($course->get_workload()?->get_hours() ?? 0) ?> Horas</strong>
						</div>
					</div>
					<div class="col-sm-4 col-6">
						<div class="p-3 border-edu rounded-3 bg-edu-surface">
							<span class="fs-8 text-edu-muted d-block"><i class="bi bi-collection-play me-1 text-edu-primary" aria-hidden="true"></i> Total de Aulas</span>
							<strong class="fs-6"><?= (int) $total_lessons ?> Aulas</strong>
						</div>
					</div>
					<div class="col-sm-4 col-6">
						<div class="p-3 border-edu rounded-3 bg-edu-surface">
							<span class="fs-8 text-edu-muted d-block"><i class="bi bi-infinity me-1 text-edu-primary" aria-hidden="true"></i> Período de Acesso</span>
							<strong class="fs-6">
								<?php if ($course->get_access_period()->get_type() === 'lifetime'): ?>
									Acesso Vitalício
								<?php else: ?>
									<?= (int) $course->get_access_period()->get_days() ?> Dias
								<?php endif; ?>
							</strong>
						</div>
					</div>
				</div>

				<?php if ($course->get_description()): ?>
					<section class="mb-5">
						<h3 class="h5 fw-bold text-edu-heading mb-3">Sobre o Curso</h3>
						<div class="text-edu-main fs-7">
							<?= nl2br(html_escape($course->get_description())) ?>
						</div>
					</section>
				<?php endif; ?>

				<!-- Syllabus Curriculum Section -->
				<section class="mb-5" aria-labelledby="syllabus-title">
					<div class="d-flex align-items-center justify-content-between mb-3">
						<h3 class="h5 fw-bold text-edu-heading mb-0" id="syllabus-title">Ementa Curricular</h3>
						<span class="fs-7 text-edu-muted"><?= (int) $total_modules ?> Módulo(s) · <?= (int) $total_lessons ?> Aula(s)</span>
					</div>

					<?php if (empty($curriculum)): ?>
						<p class="text-edu-muted fs-7">Conteúdo programático em atualização.</p>
					<?php else: ?>
						<div class="edu-curriculum" id="courseCurriculum">
							<?php foreach ($curriculum as $index => $module_entry): ?>
								<?php
									$module = $module_entry['module'];
									$lessons = $module_entry['lessons'];
									$collapse_id = 'modCollapse' . (int) $module->get_id();
								?>
								<div class="edu-curriculum-module">
									<button class="edu-curriculum-header <?= $index > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapse_id ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>">
										<span class="edu-curriculum-module-title"><?= html_escape($module->get_title()) ?></span>
										<span class="edu-curriculum-module-meta">
											<span><?= count($lessons) ?> aula(s)</span>
											<i class="bi bi-chevron-down" aria-hidden="true"></i>
										</span>
									</button>
									<div id="<?= $collapse_id ?>" class="collapse <?= $index === 0 ? 'show' : '' ?>" data-bs-parent="#courseCurriculum">
										<ul class="edu-curriculum-list">
											<?php foreach ($lessons as $lesson): ?>
												<li class="edu-curriculum-item">
													<div class="edu-lesson-info">
														<i class="bi bi-play-circle text-edu-primary" aria-hidden="true"></i>
														<span><?= html_escape($lesson->get_title()) ?></span>
													</div>
												</li>
											<?php endforeach; ?>
										</ul>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<!-- Floating Enrollment Sticky Card -->
			<div class="col-lg-4 animate-fade-up animate-delay-1">
				<div class="edu-card shadow-lg border-edu sticky-top" style="top: 90px;">
					<div class="edu-course-media">
						<?php if ($course->get_image_url()): ?>
							<img src="<?= html_escape($course->get_image_url()) ?>" alt="<?= html_escape($course->get_title()) ?>" class="w-100 h-100 object-fit-cover">
						<?php else: ?>
							<div class="w-100 h-100 d-flex align-items-center justify-content-center text-white" style="background: var(--edu-primary-gradient);">
								<i class="bi bi-play-circle-fill fs-1" aria-hidden="true"></i>
							</div>
						<?php endif; ?>
					</div>

					<div class="edu-card-body p-4">
						<div class="mb-4">
							<span class="fs-8 text-edu-muted text-uppercase fw-bold letter-spacing-1 d-block mb-1">Investimento Acadêmico</span>
							<?php if ($product->is_free()): ?>
								<div class="display-6 fw-bold text-edu-success lh-1 mb-1">Gratuito</div>
								<span class="fs-7 text-edu-muted">Matrícula imediata sem custo</span>
							<?php else: ?>
								<div class="display-6 fw-bold text-edu-heading lh-1 mb-1 tabular-nums">
									<?= html_escape($product->get_price()->format()) ?>
								</div>
								<?php if ($product->get_billing_model()->is_subscription()): ?>
									<span class="fs-7 text-edu-muted">Recorrência: <?= html_escape((string) $product->get_subscription_interval()) ?></span>
								<?php elseif ($product->get_max_installments()->get_value() > 1): ?>
									<span class="fs-7 text-edu-muted">em até <?= (int) $product->get_max_installments()->get_value() ?>x no cartão ou à vista</span>
								<?php endif; ?>
							<?php endif; ?>
						</div>

						<?php if (!empty($existing_enrollment)): ?>
							<?php if ($existing_enrollment->is_currently_active()): ?>
								<a href="<?= base_url('aluno/aula/' . (int) $course->get_id()) ?>" class="edu-btn edu-btn-primary edu-btn-lg w-100 mb-3">
									<i class="bi bi-play-fill me-1" aria-hidden="true"></i> Continuar Estudando
								</a>
							<?php else: ?>
								<a href="<?= base_url('aluno/pedidos/' . (int) $existing_enrollment->get_order_id()) ?>" class="edu-btn edu-btn-primary edu-btn-lg w-100 mb-3">
									<i class="bi bi-clock-history me-1" aria-hidden="true"></i> Concluir Pagamento Pendente
								</a>
							<?php endif; ?>
						<?php elseif ($this->session->userdata('logged_in')): ?>
							<a href="<?= base_url('aluno/checkout/' . (int) $course->get_id()) ?>" class="edu-btn edu-btn-primary edu-btn-lg w-100 mb-2">
								<i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> Matricular-se Agora
							</a>
							<form method="post" action="<?= base_url('aluno/carrinho/adicionar') ?>" class="js-add-to-cart-form mb-3">
								<input type="hidden" name="course_id" value="<?= (int) $course->get_id() ?>">
								<button type="submit" class="edu-btn edu-btn-outline edu-btn-lg w-100">
									<i class="bi bi-cart-plus me-1" aria-hidden="true"></i> Adicionar ao Carrinho
								</button>
							</form>
						<?php else: ?>
							<a href="<?= base_url('entrar?redirect=' . urlencode('aluno/checkout/' . (int) $course->get_id())) ?>" class="edu-btn edu-btn-primary edu-btn-lg w-100 mb-2">
								<i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> Entrar para Matricular-se
							</a>
							<a href="<?= base_url('entrar?redirect=' . urlencode('cursos/detalhes/' . (int) $course->get_id())) ?>" class="edu-btn edu-btn-outline edu-btn-lg w-100 mb-3">
								<i class="bi bi-cart-plus me-1" aria-hidden="true"></i> Adicionar ao Carrinho
							</a>
						<?php endif; ?>

						<?php if (!empty($open_classes)): ?>
							<div class="border-top border-edu pt-3 mt-3">
								<h4 class="fs-7 fw-bold text-edu-heading mb-2">Turmas com Inscrições Abertas:</h4>
								<ul class="list-unstyled d-flex flex-column gap-2 fs-7 text-edu-muted mb-0">
									<?php foreach ($open_classes as $class_item): ?>
										<li>
											<i class="bi bi-people text-edu-primary me-1"></i>
											<?= html_escape($class_item['class']->get_name()) ?>
											<?php if ($class_item['remaining_seats'] !== null): ?>
												<span class="badge bg-secondary ms-1"><?= (int) $class_item['remaining_seats'] ?> vagas</span>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
