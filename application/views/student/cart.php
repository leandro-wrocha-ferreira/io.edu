<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-cart3" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/painel') ?>" class="text-edu-muted text-decoration-none">Área do Aluno</a>
			<span class="sep">›</span>
			<span>Meu Carrinho</span>
		</p>
		<h1 class="page-header-title">Meu Carrinho</h1>
		<p class="page-header-subtitle">Revise os cursos selecionados e escolha a turma antes de finalizar sua matrícula.</p>
	</div>
	<div class="page-header-actions">
		<a href="<?= base_url('cursos') ?>" class="edu-btn edu-btn-secondary">
			<i class="bi bi-journal-bookmark me-1" aria-hidden="true"></i> Explorar Catálogo
		</a>
	</div>
</div>

<?php if ($this->session->flashdata('info')): ?>
	<div class="edu-alert edu-alert-warning alert-dismissible fade show animate-fade-up mb-3" role="alert" aria-live="polite">
		<i class="bi bi-info-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= html_escape($this->session->flashdata('info')) ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<?php
$cart_items = $cart_context['items'] ?? [];
$total_items = (int) ($cart_context['total_items'] ?? 0);
$subtotal_in_cents = (int) ($cart_context['subtotal_in_cents'] ?? 0);
$payment_compatible = (bool) ($cart_context['payment_compatible'] ?? true);
$incompatibility_message = $cart_context['payment_incompatibility_message'] ?? null;
$has_class_selection_pending = (bool) ($cart_context['has_class_selection_pending'] ?? false);
$has_unavailable_items = (bool) ($cart_context['has_unavailable_items'] ?? false);
$allowed_methods = $cart_context['allowed_methods'] ?? [];
$groups = $cart_context['groups'] ?? [];
$can_checkout = !empty($cart_items) && $payment_compatible && !$has_unavailable_items && !$has_class_selection_pending;
?>

<?php if (empty($cart_items)): ?>
	<div class="edu-card p-5 text-center animate-fade-up animate-delay-1" id="emptyCartCard">
		<i class="bi bi-cart3 fs-1 text-edu-muted d-block mb-3" aria-hidden="true"></i>
		<h2 class="h5 fw-bold text-edu-heading mb-2">Seu carrinho está vazio</h2>
		<p class="text-edu-muted mb-4">Explore o catálogo de cursos para adicionar formações e concluir sua matrícula em um só lugar.</p>
		<a href="<?= base_url('cursos') ?>" class="edu-btn edu-btn-primary">
			<i class="bi bi-search me-1" aria-hidden="true"></i> Explorar Catálogo de Cursos
		</a>
	</div>
<?php else: ?>
	<?php if (!$payment_compatible): ?>
		<div class="edu-alert edu-alert-warning animate-fade-up mb-3" role="alert">
			<i class="bi bi-exclamation-triangle-fill edu-alert-icon" aria-hidden="true"></i>
			<div class="edu-alert-body">
				<strong>Métodos de pagamento incompatíveis:</strong>
				<?= html_escape($incompatibility_message ?: 'Os itens no carrinho não compartilham uma forma de pagamento em comum.') ?>
				Remova um dos itens incompatíveis para liberar a finalização.
			</div>
		</div>
	<?php endif; ?>

	<div class="row g-4 animate-fade-up animate-delay-1" id="studentCartContainer">
		<div class="col-lg-8">
			<div class="d-flex align-items-center justify-content-between mb-3">
				<span class="text-edu-muted fs-7 fw-semibold" id="cartItemsCountLabel">
					<?= $total_items ?> <?= $total_items === 1 ? 'curso selecionado' : 'cursos selecionados' ?>
				</span>
				<form method="post" action="<?= base_url('aluno/carrinho/limpar') ?>" class="js-clear-cart-form m-0">
					<button type="submit" class="edu-btn edu-btn-ghost btn-sm text-danger">
						<i class="bi bi-trash me-1" aria-hidden="true"></i> Esvaziar Carrinho
					</button>
				</form>
			</div>

			<?php foreach ($cart_items as $item_entry): ?>
				<?php
				$cart_item = $item_entry['cart_item'];
				$course = $item_entry['course'];
				$product = $item_entry['product'];
				$open_classes = $item_entry['open_classes'] ?? [];
				$selected_class = $item_entry['selected_class'] ?? null;
				$course_id = (int) $cart_item->get_course_id();
				$selected_class_id = $cart_item->get_class_id();
				$amount_in_cents = (int) ($item_entry['amount_in_cents'] ?? 0);
				$item_error = $item_entry['error'] ?? null;
				$pending_order_id = $item_entry['pending_order_id'] ?? null;
				?>
				<div class="edu-card p-4 mb-3 js-cart-item" data-course-id="<?= $course_id ?>">
					<div class="d-flex flex-column flex-md-row gap-3 justify-content-between">
						<div class="d-flex gap-3 flex-grow-1">
							<div class="flex-shrink-0 rounded-3 overflow-hidden border-edu" style="width: 84px; height: 64px;">
								<?php if ($course && $course->get_image_url()): ?>
									<img src="<?= html_escape($course->get_image_url()) ?>"
									     alt="<?= html_escape($course->get_title()) ?>"
									     class="w-100 h-100 object-fit-cover">
								<?php else: ?>
									<div class="w-100 h-100 d-flex align-items-center justify-content-center text-white"
									     style="background: var(--edu-primary-gradient);">
										<i class="bi bi-mortarboard-fill fs-4" aria-hidden="true"></i>
									</div>
								<?php endif; ?>
							</div>

							<div class="flex-grow-1">
								<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
									<?php if ($product !== null && $product->is_free()): ?>
										<span class="edu-badge edu-badge-success">Gratuito</span>
									<?php elseif ($product !== null && $product->get_billing_model()->is_subscription()): ?>
										<span class="edu-badge edu-badge-accent">
											Assinatura (<?= html_escape((string) $product->get_subscription_interval()) ?>)
										</span>
									<?php else: ?>
										<span class="edu-badge edu-badge-primary">Compra Avulsa</span>
									<?php endif; ?>
									<?php if ($selected_class !== null): ?>
										<span class="edu-badge edu-badge-neutral">
											Turma: <?= html_escape($selected_class->get_name()) ?>
										</span>
									<?php endif; ?>
								</div>

								<h2 class="h6 fw-bold text-edu-heading mb-1">
									<?php if ($course !== null): ?>
										<a href="<?= base_url('cursos/detalhes/' . $course_id) ?>" class="text-decoration-none text-edu-heading">
											<?= html_escape($course->get_title()) ?>
										</a>
									<?php else: ?>
										Curso #<?= $course_id ?>
									<?php endif; ?>
								</h2>

								<?php if (!empty($item_error)): ?>
									<div class="edu-alert edu-alert-danger py-2 px-3 mt-2 mb-2 fs-8" role="alert">
										<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
										<div class="edu-alert-body">
											<?= html_escape((string) $item_error) ?>
											<?php if (!empty($pending_order_id)): ?>
												<a href="<?= base_url('aluno/pedidos/' . (int) $pending_order_id) ?>" class="fw-semibold ms-1">
													Ver Pedido Pendente
												</a>
											<?php endif; ?>
										</div>
									</div>
								<?php endif; ?>

								<?php if (!empty($open_classes)): ?>
									<form method="post"
									      action="<?= base_url('aluno/carrinho/atualizar-turma') ?>"
									      class="js-update-class-form mt-2 d-flex flex-wrap align-items-center gap-2">
										<input type="hidden" name="course_id" value="<?= $course_id ?>">
										<label class="visually-hidden" for="cart-class-<?= $course_id ?>">Selecionar turma</label>
										<select id="cart-class-<?= $course_id ?>"
										        name="class_id"
										        class="edu-form-select edu-form-select-sm js-cart-class-select"
										        style="max-width: 280px;"
										        required>
											<?php if ($selected_class_id === null): ?>
												<option value="">Selecione uma turma...</option>
											<?php endif; ?>
											<?php foreach ($open_classes as $class_entry): ?>
												<?php $course_class = $class_entry['class']; ?>
												<option value="<?= (int) $course_class->get_id() ?>"
												        <?= ((int) $selected_class_id === (int) $course_class->get_id()) ? 'selected' : '' ?>>
													<?= html_escape($course_class->get_name()) ?>
													<?php if ($class_entry['remaining_seats'] !== null): ?>
														(<?= (int) $class_entry['remaining_seats'] ?> vagas)
													<?php endif; ?>
												</option>
											<?php endforeach; ?>
										</select>
										<button type="submit" class="edu-btn edu-btn-secondary btn-sm">
											Atualizar Turma
										</button>
									</form>
								<?php endif; ?>
							</div>
						</div>

						<div class="d-flex flex-md-column align-items-center align-items-md-end justify-content-between gap-2 flex-shrink-0">
							<div class="text-md-end">
								<strong class="fs-5 text-edu-heading tabular-nums d-block">
									<?php if ($product !== null && $product->is_free()): ?>
										Gratuito
									<?php else: ?>
										R$ <?= number_format($amount_in_cents / 100, 2, ',', '.') ?>
									<?php endif; ?>
								</strong>
							</div>
							<form method="post" action="<?= base_url('aluno/carrinho/remover/' . $course_id) ?>" class="js-remove-cart-form m-0">
								<button type="submit" class="edu-btn edu-btn-ghost btn-sm text-danger">
									<i class="bi bi-x-circle me-1" aria-hidden="true"></i> Remover
								</button>
							</form>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="col-lg-4">
			<div class="edu-card p-4 sticky-top" style="top: 90px;">
				<h2 class="h6 fw-bold text-edu-heading mb-3">Resumo do Carrinho</h2>

				<div class="d-flex justify-content-between align-items-center fs-7 mb-2">
					<span class="text-edu-muted">Cursos</span>
					<span class="fw-semibold text-edu-heading"><?= $total_items ?></span>
				</div>

				<?php if (!empty($allowed_methods)): ?>
					<div class="d-flex justify-content-between align-items-start fs-7 mb-2">
						<span class="text-edu-muted">Métodos compatíveis</span>
						<span class="text-end fw-semibold text-edu-heading">
							<?= html_escape(implode(', ', array_map('strtoupper', $allowed_methods))) ?>
						</span>
					</div>
				<?php endif; ?>

				<?php if (count($groups) > 1): ?>
					<div class="edu-alert edu-alert-info py-2 px-3 mt-2 mb-3 fs-8" role="note">
						<i class="bi bi-layers edu-alert-icon" aria-hidden="true"></i>
						<div class="edu-alert-body">
							Este carrinho combina modalidades ou recebedores distintos; os pedidos serão gerados automaticamente no checkout em lote único.
						</div>
					</div>
				<?php endif; ?>

				<div class="border-top border-edu pt-3 mt-3 d-flex justify-content-between align-items-center">
					<span class="text-edu-muted fs-7">Subtotal</span>
					<strong class="fs-4 text-edu-heading tabular-nums">
						<?= $subtotal_in_cents === 0 ? 'Gratuito' : 'R$ ' . number_format($subtotal_in_cents / 100, 2, ',', '.') ?>
					</strong>
				</div>

				<?php if ($can_checkout): ?>
					<a href="<?= base_url('aluno/checkout') ?>"
					   id="proceedToCheckoutBtn"
					   class="edu-btn edu-btn-primary edu-btn-lg w-100 mt-4">
						<i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Finalizar Compra
					</a>
				<?php else: ?>
					<button type="button" class="edu-btn edu-btn-secondary edu-btn-lg w-100 mt-4" disabled>
						<i class="bi bi-lock me-1" aria-hidden="true"></i> Resolva os avisos para prosseguir
					</button>
					<?php if ($has_class_selection_pending): ?>
						<p class="text-edu-danger fs-8 mt-2 mb-0">Selecione uma turma para todos os cursos que exigem escolha de turma.</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
<?php endif; ?>
