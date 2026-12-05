<?php
$is_cart_mode = !empty($is_cart_checkout);
$form_action = $is_cart_mode
	? base_url('aluno/checkout')
	: base_url('aluno/checkout/' . (int) $course->get_id());
$is_free_checkout = $is_cart_mode
	? empty($has_paid_items)
	: $product->is_free();
$effective_max_installments = $is_cart_mode
	? (int) ($max_installments ?? 1)
	: (int) $product->get_max_installments()->get_value();
$can_show_installments = $is_cart_mode
	? (empty($has_subscription_items) && $effective_max_installments > 1 && (int) ($one_time_paid_total_in_cents ?? 0) > 0)
	: (!$product->get_billing_model()->is_subscription() && $effective_max_installments > 1);
$installment_total_cents = $is_cart_mode
	? (int) ($one_time_paid_total_in_cents ?? $subtotal_in_cents ?? 0)
	: ($product->get_price() ? $product->get_price()->get_cents() : 0);
$cart_items = $is_cart_mode ? ($cart_context['items'] ?? []) : [];
$cart_item_count = count($cart_items);
?>

<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-bag-check" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('cursos') ?>" class="text-edu-muted text-decoration-none">Catálogo</a>
			<?php if ($is_cart_mode): ?>
				<span class="sep">›</span>
				<a href="<?= base_url('aluno/carrinho') ?>" class="text-edu-muted text-decoration-none">Meu Carrinho</a>
			<?php endif; ?>
			<span class="sep">›</span>
			<span>Checkout</span>
		</p>
		<h1 class="page-header-title">Finalizar Matrícula</h1>
		<p class="page-header-subtitle">
			<?php if ($is_cart_mode): ?>
				Checkout consolidado — <?= $cart_item_count ?> <?= $cart_item_count === 1 ? 'curso selecionado' : 'cursos selecionados' ?>
			<?php else: ?>
				<?= html_escape($course->get_title()) ?>
			<?php endif; ?>
		</p>
	</div>
</div>

<?php if (validation_errors() !== ''): ?>
	<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up mb-3" role="alert" aria-live="polite">
		<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= validation_errors() ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<form method="post"
	action="<?= $form_action ?>"
	id="studentCheckoutForm"
	data-cep-url="<?= base_url('aluno/cep/') ?>"
	class="row g-4 animate-fade-up animate-delay-1">
	<input type="hidden" name="idempotency_key" value="<?= html_escape($idempotency_key) ?>">
	<input type="hidden" name="is_free" value="<?= $is_free_checkout ? '1' : '0' ?>">
	<?php if ($is_cart_mode): ?>
		<input type="hidden" name="has_paid_items" value="<?= !$is_free_checkout ? '1' : '0' ?>">
	<?php endif; ?>

	<div class="col-lg-8">
		<?php if ($is_cart_mode): ?>
			<div class="edu-card p-4 mb-4">
				<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
					<h2 class="h6 fw-bold text-edu-heading mb-0">Cursos no Carrinho</h2>
					<a href="<?= base_url('aluno/carrinho') ?>" class="edu-btn edu-btn-ghost btn-sm">
						<i class="bi bi-pencil me-1" aria-hidden="true"></i> Editar Carrinho
					</a>
				</div>
				<div class="d-flex flex-column gap-2">
					<?php foreach ($cart_items as $cart_entry): ?>
						<?php
						$entry_course = $cart_entry['course'];
						$entry_product = $cart_entry['product'];
						$entry_class = $cart_entry['selected_class'] ?? null;
						$entry_amount = (int) ($cart_entry['amount_in_cents'] ?? 0);
						?>
						<div class="p-3 border-edu rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
							<div>
								<div class="fw-semibold text-edu-heading">
									<?= html_escape($entry_course ? $entry_course->get_title() : 'Curso') ?>
								</div>
								<div class="text-edu-muted fs-8">
									<?php if ($entry_class !== null): ?>
										Turma: <?= html_escape($entry_class->get_name()) ?> ·
									<?php endif; ?>
									<?php if ($entry_product !== null && $entry_product->is_free()): ?>
										Gratuito
									<?php elseif ($entry_product !== null && $entry_product->get_billing_model()->is_subscription()): ?>
										Assinatura (<?= html_escape((string) $entry_product->get_subscription_interval()) ?>)
									<?php else: ?>
										Compra Avulsa
									<?php endif; ?>
								</div>
							</div>
							<strong class="text-edu-heading tabular-nums">
								<?= ($entry_product !== null && $entry_product->is_free()) ? 'Gratuito' : 'R$ ' . number_format($entry_amount / 100, 2, ',', '.') ?>
							</strong>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php elseif (!empty($open_classes)): ?>
			<div class="edu-card p-4 mb-4">
				<h2 class="h6 fw-bold text-edu-heading mb-3">1. Selecione a Turma</h2>
				<div class="d-flex flex-column gap-2">
					<?php foreach ($open_classes as $index => $class_item): ?>
						<?php $course_class = $class_item['class']; ?>
						<label class="p-3 border-edu rounded-3 d-flex align-items-center justify-content-between cursor-pointer">
							<div class="d-flex align-items-center gap-2">
								<input type="radio" name="class_id" value="<?= (int) $course_class->get_id() ?>" <?= $index === 0 ? 'checked' : '' ?> required>
								<span class="fw-semibold text-edu-heading"><?= html_escape($course_class->get_name()) ?></span>
							</div>
							<?php if ($class_item['remaining_seats'] !== null): ?>
								<span class="edu-badge edu-badge-neutral"><?= (int) $class_item['remaining_seats'] ?> vaga(s)</span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ($is_free_checkout): ?>
			<div class="edu-card p-4">
				<h2 class="h6 fw-bold text-edu-heading mb-2">Matrícula Gratuita</h2>
				<p class="text-edu-muted fs-7 mb-4">
					<?= $is_cart_mode
						? 'Todos os cursos selecionados são gratuitos. Ao confirmar, suas matrículas serão liberadas imediatamente.'
						: 'Este curso é gratuito. Ao confirmar, sua matrícula será liberada imediatamente com o conteúdo obrigatório vigente.' ?>
				</p>
				<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100">
					<i class="bi bi-check-circle me-1"></i> Confirmar Matrícula Gratuita
				</button>
			</div>
		<?php else: ?>
			<div class="edu-card p-4 mb-4">
				<h2 class="h6 fw-bold text-edu-heading mb-3">Dados do Titular / Cobrança</h2>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="edu-form-label edu-label-required" for="checkout-document">CPF ou CNPJ</label>
						<input type="text"
							id="checkout-document"
							name="document"
							class="edu-form-control"
							maxlength="18"
							value="<?= html_escape(set_value('document', $billing_profile ? (string) $billing_profile->get_document_number() : '')) ?>"
							placeholder="000.000.000-00"
							required>
						<div id="documentFeedback" class="invalid-feedback d-block fs-8"></div>
					</div>
					<div class="col-md-6">
						<label class="edu-form-label" for="checkout-phone">Celular / Telefone</label>
						<input type="text"
							id="checkout-phone"
							name="mobile_phone"
							class="edu-form-control"
							maxlength="15"
							value="<?= html_escape(set_value('mobile_phone', $billing_profile ? ($billing_profile->get_mobile_phone() ?? '') : '')) ?>"
							placeholder="(11) 99999-9999">
					</div>
					<div class="col-md-4">
						<label class="edu-form-label" for="checkout-cep">CEP</label>
						<input type="text"
							id="checkout-cep"
							name="postal_code"
							class="edu-form-control"
							maxlength="9"
							value="<?= html_escape(set_value('postal_code', $billing_profile ? ($billing_profile->get_postal_code() ?? '') : '')) ?>"
							placeholder="00000-000">
						<div id="cepFeedback" class="fs-8 mt-1 text-edu-muted"></div>
					</div>
					<div class="col-md-6">
						<label class="edu-form-label" for="checkout-street">Logradouro</label>
						<input type="text"
							id="checkout-street"
							name="street"
							class="edu-form-control"
							value="<?= html_escape(set_value('street', $billing_profile ? ($billing_profile->get_street() ?? '') : '')) ?>">
					</div>
					<div class="col-md-2">
						<label class="edu-form-label" for="checkout-number">Número</label>
						<input type="text"
							id="checkout-number"
							name="address_number"
							class="edu-form-control"
							value="<?= html_escape(set_value('address_number', $billing_profile ? ($billing_profile->get_address_number() ?? '') : '')) ?>">
					</div>
					<div class="col-md-4">
						<label class="edu-form-label" for="checkout-neighborhood">Bairro</label>
						<input type="text"
							id="checkout-neighborhood"
							name="neighborhood"
							class="edu-form-control"
							value="<?= html_escape(set_value('neighborhood', $billing_profile ? ($billing_profile->get_neighborhood() ?? '') : '')) ?>">
					</div>
					<div class="col-md-4">
						<label class="edu-form-label" for="checkout-city">Cidade</label>
						<input type="text"
							id="checkout-city"
							name="city"
							class="edu-form-control"
							value="<?= html_escape(set_value('city', '')) ?>">
					</div>
					<div class="col-md-2">
						<label class="edu-form-label" for="checkout-state">UF</label>
						<input type="text"
							id="checkout-state"
							name="state"
							maxlength="2"
							class="edu-form-control text-uppercase"
							value="<?= html_escape(set_value('state', '')) ?>">
					</div>
					<div class="col-md-2">
						<label class="edu-form-label" for="checkout-complement">Complemento</label>
						<input type="text"
							id="checkout-complement"
							name="address_complement"
							class="edu-form-control"
							value="<?= html_escape(set_value('address_complement', $billing_profile ? ($billing_profile->get_address_complement() ?? '') : '')) ?>">
					</div>
				</div>
			</div>

			<div class="edu-card p-4">
				<h2 class="h6 fw-bold text-edu-heading mb-3">Forma de Pagamento</h2>
				<div class="d-flex flex-wrap gap-3 mb-4">
					<?php foreach ($allowed_methods as $index => $method): ?>
						<label class="p-3 border-edu rounded-3 d-flex align-items-center gap-2 cursor-pointer">
							<input type="radio" name="payment_method" value="<?= html_escape($method) ?>" class="js-payment-method-radio" <?= $index === 0 ? 'checked' : '' ?>>
							<span class="fw-semibold text-edu-heading">
								<?= match ($method) {
									'pix' => 'PIX (Aprovação Imediata)',
									'boleto' => 'Boleto Bancário',
									'credit_card' => 'Cartão de Crédito (somente crédito)',
									default => strtoupper($method),
								} ?>
							</span>
						</label>
					<?php endforeach; ?>
				</div>

				<div id="creditCardFields" class="d-none border-top border-edu pt-4 mb-4">
					<div class="alert alert-info fs-7 mb-3" role="note">
						<i class="bi bi-credit-card-2-front me-1" aria-hidden="true"></i>
						<strong>Atenção:</strong> aceitamos apenas <strong>cartão de crédito</strong>. Cartões de débito não são aceitos.
					</div>
					<h3 class="fs-7 fw-bold text-edu-heading mb-3">Dados do Cartão de Crédito</h3>
					<div class="row g-3">
						<?php if ($can_show_installments): ?>
							<div class="col-12">
								<label class="edu-form-label" for="checkout-installments">Parcelamento</label>
								<select name="installments" id="checkout-installments" class="edu-form-select">
									<?php for ($installment = 1; $installment <= $effective_max_installments; $installment++): ?>
										<option value="<?= $installment ?>">
											<?= $installment ?>x de R$ <?= number_format(($installment_total_cents / $installment) / 100, 2, ',', '.') ?> sem juros
										</option>
									<?php endfor; ?>
								</select>
							</div>
						<?php endif; ?>
						<div class="col-md-6">
							<label class="edu-form-label edu-label-required" for="card-holder-name">Nome Impresso no Cartão</label>
							<input type="text" id="card-holder-name" name="card_holder_name" class="edu-form-control js-card-required" autocomplete="cc-name">
						</div>
						<div class="col-md-6">
							<label class="edu-form-label edu-label-required" for="card-number">Número do Cartão de Crédito</label>
							<input type="text" id="card-number" name="card_number" class="edu-form-control js-card-required" maxlength="19" autocomplete="cc-number" placeholder="0000 0000 0000 0000">
						</div>
						<div class="col-md-4">
							<label class="edu-form-label edu-label-required" for="card-exp-month">Mês Validade (MM)</label>
							<input type="text" id="card-exp-month" name="card_expiry_month" class="edu-form-control js-card-required" maxlength="2" placeholder="12">
						</div>
						<div class="col-md-4">
							<label class="edu-form-label edu-label-required" for="card-exp-year">Ano Validade (AAAA)</label>
							<input type="text" id="card-exp-year" name="card_expiry_year" class="edu-form-control js-card-required" maxlength="4" placeholder="2030">
						</div>
						<div class="col-md-4">
							<label class="edu-form-label edu-label-required" for="card-cvv">CVV</label>
							<input type="text" id="card-cvv" name="card_cvv" class="edu-form-control js-card-required" maxlength="4" placeholder="123">
						</div>
					</div>
				</div>

				<button type="submit" id="checkoutSubmitBtn" class="edu-btn edu-btn-primary edu-btn-lg w-100">
					<i class="bi bi-lock-fill me-1"></i> Finalizar Pagamento
				</button>
			</div>
		<?php endif; ?>
	</div>

	<!-- Order Summary -->
	<div class="col-lg-4">
		<div class="edu-card p-4 sticky-top" style="top: 90px;">
			<h2 class="h6 fw-bold text-edu-heading mb-3">Resumo do Pedido</h2>
			<?php if ($is_cart_mode): ?>
				<div class="d-flex flex-column gap-2 mb-3">
					<?php foreach ($cart_items as $summary_item): ?>
						<?php
						$summary_course = $summary_item['course'];
						$summary_product = $summary_item['product'];
						$summary_amount = (int) ($summary_item['amount_in_cents'] ?? 0);
						?>
						<div class="d-flex justify-content-between align-items-start gap-2 fs-7">
							<span class="text-edu-heading fw-semibold">
								<?= html_escape($summary_course ? $summary_course->get_title() : 'Curso') ?>
							</span>
							<span class="text-edu-muted tabular-nums flex-shrink-0">
								<?= ($summary_product !== null && $summary_product->is_free()) ? 'Gratuito' : 'R$ ' . number_format($summary_amount / 100, 2, ',', '.') ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="border-top border-edu pt-3 d-flex justify-content-between align-items-center">
					<span class="text-edu-muted fs-7">Total</span>
					<strong class="fs-4 text-edu-heading tabular-nums">
						<?= ((int) ($subtotal_in_cents ?? 0) === 0) ? 'Gratuito' : 'R$ ' . number_format(((int) ($subtotal_in_cents ?? 0)) / 100, 2, ',', '.') ?>
					</strong>
				</div>
			<?php else: ?>
				<p class="fw-semibold text-edu-heading mb-1"><?= html_escape($course->get_title()) ?></p>
				<p class="text-edu-muted fs-8 mb-3">
					<?= $product->get_billing_model()->is_subscription() ? 'Assinatura (' . html_escape((string) $product->get_subscription_interval()) . ')' : 'Compra Avulsa' ?>
				</p>
				<div class="border-top border-edu pt-3 d-flex justify-content-between align-items-center">
					<span class="text-edu-muted fs-7">Total</span>
					<strong class="fs-4 text-edu-heading tabular-nums">
						<?= $product->is_free() ? 'Gratuito' : html_escape($product->get_price()->format()) ?>
					</strong>
				</div>
			<?php endif; ?>
		</div>
	</div>
</form>
