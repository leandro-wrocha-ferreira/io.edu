<!-- Hero Discovery Section -->
<section class="py-4 py-lg-5 bg-edu-surface border-bottom border-edu position-relative overflow-hidden" aria-labelledby="catalog-hero-title">
	<div class="container py-2 py-lg-4">
		<div class="row align-items-center g-4 g-lg-5">
			<div class="col-lg-7 animate-fade-up">
				<span class="edu-badge edu-badge-primary mb-3">
					<i class="bi bi-mortarboard-fill me-1" aria-hidden="true"></i> Formação Profissional de Elite
				</span>
				<h1 class="display-5 fw-bold text-edu-heading mb-3" id="catalog-hero-title" style="letter-spacing: -0.03em;">
					Aprenda com quem constrói o futuro da sua profissão.
				</h1>
				<p class="lead text-edu-muted mb-4 fs-6">
					Cursos estruturados com rigor pedagógico, foco prático e certificações aceitas no mercado corporativo e acadêmico.
				</p>
				<div class="d-grid d-sm-flex align-items-center gap-2 gap-sm-3">
					<a href="#catalogo" class="edu-btn edu-btn-primary edu-btn-lg justify-content-center">
						<i class="bi bi-compass" aria-hidden="true"></i> Explorar Catálogo
					</a>
					<a href="<?= base_url('aluno/jornadas') ?>" class="edu-btn edu-btn-secondary edu-btn-lg justify-content-center">
						Conhecer Trilhas &amp; Prazos
					</a>
				</div>
			</div>
			<div class="col-lg-5 d-none d-lg-block animate-fade-up animate-delay-1">
				<div class="edu-card p-4 shadow-lg border-edu-strong position-relative" style="background: var(--edu-primary-gradient); color: #ffffff;">
					<div class="d-flex align-items-center gap-3 mb-3">
						<div class="edu-brand-icon" style="background: rgba(255,255,255,0.2);">
							<i class="bi bi-lightning-charge-fill text-white"></i>
						</div>
						<div>
							<h2 class="h6 text-white mb-0 fw-bold">Certificação Oficial</h2>
							<span class="fs-8 text-white-50">Validada em todo território nacional</span>
						</div>
					</div>
					<p class="fs-7 text-white-50 mb-3">
						Estude online com o suporte de especialistas, materiais completos e sala de aula virtual com acesso 24h.
					</p>
					<div class="d-flex align-items-center justify-content-between pt-3 border-top border-white-50 fs-7">
						<span><i class="bi bi-collection-play-fill me-1"></i> <?= (int) ($total_courses ?? 0) ?> Cursos Ativos</span>
						<span><i class="bi bi-shield-check me-1"></i> Matrícula Imediata</span>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Filter & Courses Grid Section -->
<section class="py-4 py-lg-5" id="catalogo" aria-labelledby="catalog-courses-title">
	<div class="container">
		<div class="d-flex align-items-end justify-content-between mb-3 mb-lg-4 flex-wrap gap-2">
			<div>
				<span class="edu-badge edu-badge-neutral mb-2">Vitrine de Cursos</span>
				<h2 class="h3 fw-bold text-edu-heading mb-1" id="catalog-courses-title">Explore Nossas Especializações</h2>
				<p class="text-edu-muted fs-7 mb-0">Selecione uma área de conhecimento para filtrar os cursos disponíveis.</p>
			</div>
			<div class="fs-7 text-edu-muted">
				Mostrando <strong><?= (int) ($total_courses ?? 0) ?></strong> curso(s) disponível(is)
			</div>
		</div>

		<!-- Faceted Filter Bar -->
		<form method="get" action="<?= base_url('cursos') ?>" class="edu-filter-bar animate-fade-up animate-delay-1">
			<?php if (!empty($filters['category_id'])): ?>
				<input type="hidden" name="categoria" value="<?= (int) $filters['category_id'] ?>">
			<?php endif; ?>
			<div class="edu-filter-row-top">
				<div class="edu-search-wrap">
					<i class="bi bi-search edu-search-icon" aria-hidden="true"></i>
					<input type="text"
						name="busca"
						class="edu-form-control edu-search-input"
						placeholder="Buscar por nome do curso ou tema..."
						value="<?= html_escape($filters['search'] ?? '') ?>"
						aria-label="Buscar cursos">
				</div>

				<div class="edu-filter-selects">
					<select name="ordenar" class="edu-form-select edu-filter-select" aria-label="Ordenar por" onchange="this.form.submit()">
						<option value="recentes" <?= ($filters['sort'] ?? '') === 'recentes' ? 'selected' : '' ?>>Lançamentos</option>
						<option value="menor-preco" <?= ($filters['sort'] ?? '') === 'menor-preco' ? 'selected' : '' ?>>Menor Preço</option>
					</select>
					<button type="submit" class="edu-btn edu-btn-primary">Filtrar</button>
				</div>
			</div>

			<?php if (!empty($categories)): ?>
				<div class="edu-filter-pills" role="tablist" aria-label="Categorias de cursos">
					<a href="<?= base_url('cursos') ?>" class="edu-filter-pill <?= empty($filters['category_id']) ? 'active' : '' ?>" role="tab">
						<i class="bi bi-grid-fill" aria-hidden="true"></i> Todos os Cursos
					</a>
					<?php foreach ($categories as $category): ?>
						<a href="<?= base_url('cursos?categoria=' . (int) $category->get_id()) ?>"
							class="edu-filter-pill <?= (int) ($filters['category_id'] ?? 0) === (int) $category->get_id() ? 'active' : '' ?>"
							role="tab">
							<?= html_escape($category->get_name()) ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</form>

		<!-- Courses Cards Grid -->
		<?php if (empty($courses)): ?>
			<div class="edu-card p-5 text-center animate-fade-up animate-delay-1">
				<i class="bi bi-journal-x fs-1 text-edu-muted d-block mb-3"></i>
				<h3 class="h5 fw-bold text-edu-heading mb-2">Nenhum curso disponível no momento</h3>
				<p class="text-edu-muted fs-7 mb-3">Tente ajustar os filtros ou volte mais tarde para conferir novos lançamentos.</p>
				<a href="<?= base_url('cursos') ?>" class="edu-btn edu-btn-secondary">Limpar Filtros</a>
			</div>
		<?php else: ?>
			<div class="row g-3 g-md-4 mb-5">
				<?php foreach ($courses as $item): ?>
					<?php
						$course = $item['course'];
						$product = $item['product'];
						$is_logged_in = (bool) $this->session->userdata('logged_in');
						$checkout_url = $is_logged_in
							? base_url('aluno/checkout/' . (int) $course->get_id())
							: base_url('entrar?redirect=' . urlencode('aluno/checkout/' . (int) $course->get_id()));
						$detail_url = base_url('cursos/detalhes/' . (int) $course->get_id());
					?>
					<div class="col-12 col-md-6 col-lg-4 animate-fade-up animate-delay-1">
						<div class="edu-course-card">
							<div class="edu-course-media">
								<?php if ($course->get_image_url()): ?>
									<img src="<?= html_escape($course->get_image_url()) ?>" alt="<?= html_escape($course->get_title()) ?>" class="edu-course-img">
								<?php else: ?>
									<div class="w-100 h-100 d-flex align-items-center justify-content-center text-white" style="background: var(--edu-primary-gradient);">
										<i class="bi bi-mortarboard-fill fs-1" aria-hidden="true"></i>
									</div>
								<?php endif; ?>
							</div>
							<div class="edu-course-body">
								<div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
									<span class="edu-badge edu-badge-primary">
										<?= html_escape($course->get_category_name() ?? 'Formação') ?>
									</span>
									<?php if ($product->is_free()): ?>
										<span class="edu-badge edu-badge-success">Gratuito</span>
									<?php elseif ($product->get_billing_model()->is_subscription()): ?>
										<span class="edu-badge edu-badge-accent">Assinatura</span>
									<?php endif; ?>
								</div>

								<h3 class="edu-course-title mb-2">
									<a href="<?= $detail_url ?>">
										<?= html_escape($course->get_title()) ?>
									</a>
								</h3>

								<p class="text-edu-muted fs-7 mb-3 edu-course-desc">
									<?= html_escape($course->get_short_description() ?? 'Curso completo com acesso estruturado e certificação.') ?>
								</p>

								<div class="edu-course-footer">
									<div class="edu-course-price-box">
										<?php if ($product->is_free()): ?>
											<strong class="edu-course-installments text-edu-success">Gratuito</strong>
										<?php else: ?>
											<strong class="edu-course-installments">
												<?= html_escape($product->get_price()->format()) ?>
											</strong>
											<?php if ($product->get_billing_model()->is_subscription()): ?>
												<span class="edu-course-cash-price">/ <?= html_escape((string) $product->get_subscription_interval()) ?></span>
											<?php elseif ($product->get_max_installments()->get_value() > 1): ?>
												<span class="edu-course-cash-price">em até <?= (int) $product->get_max_installments()->get_value() ?>x</span>
											<?php endif; ?>
										<?php endif; ?>
									</div>
									<div class="edu-course-actions">
										<a href="<?= $detail_url ?>" class="edu-btn edu-btn-secondary btn-sm">
											Detalhes
										</a>
										<?php if ($is_logged_in): ?>
											<form method="post" action="<?= base_url('aluno/carrinho/adicionar') ?>" class="js-add-to-cart-form d-inline m-0">
												<input type="hidden" name="course_id" value="<?= (int) $course->get_id() ?>">
												<button type="submit"
												        class="edu-btn edu-btn-outline btn-sm"
												        aria-label="Adicionar <?= html_escape($course->get_title()) ?> ao carrinho"
												        title="Adicionar ao Carrinho">
													<i class="bi bi-cart-plus" aria-hidden="true"></i>
												</button>
											</form>
										<?php else: ?>
											<a href="<?= base_url('entrar?redirect=' . urlencode('cursos')) ?>"
											   class="edu-btn edu-btn-outline btn-sm"
											   aria-label="Entrar para adicionar <?= html_escape($course->get_title()) ?> ao carrinho"
											   title="Adicionar ao Carrinho">
												<i class="bi bi-cart-plus" aria-hidden="true"></i>
											</a>
										<?php endif; ?>
										<a href="<?= $checkout_url ?>" class="edu-btn edu-btn-primary btn-sm">
											<?= $product->is_free() ? 'Matricular' : 'Comprar' ?>
										</a>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
