<?php
$courses_list = $courses ?? ($course ? [$course] : []);
$courses_map = $courses_by_id ?? [];
$order_items_list = $order_items ?? [];
$enrollments_list = $enrollments ?? ($enrollment ? [$enrollment] : []);
$active_enrollments = array_values(array_filter(
	$enrollments_list,
	static function ($enrollment_item) {
		return $enrollment_item !== null && $enrollment_item->is_currently_active();
	}
));
$subtitle_titles = [];
foreach ($courses_list as $listed_course) {
	$subtitle_titles[] = $listed_course->get_title();
}
$order_subtitle = !empty($subtitle_titles)
	? implode(', ', $subtitle_titles)
	: ($course ? $course->get_title() : '');
?>

<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-receipt" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/pedidos') ?>" class="text-edu-muted text-decoration-none">Meus Pedidos</a>
			<span class="sep">›</span>
			<span><?= html_escape($order->get_reference_id()) ?></span>
		</p>
		<h1 class="page-header-title">Pedido <?= html_escape($order->get_reference_id()) ?></h1>
		<p class="page-header-subtitle"><?= html_escape($order_subtitle) ?></p>
	</div>
	<div class="page-header-actions">
		<a href="<?= base_url('aluno/painel') ?>" class="btn-theme-primary-outline">Voltar ao Painel</a>
	</div>
</div>

<div class="row g-4 animate-fade-up animate-delay-1"
	id="orderDetailContainer"
	data-order-id="<?= (int) $order->get_id() ?>"
	data-order-status="<?= html_escape((string) $order->get_status()) ?>"
	data-status-url="<?= base_url('aluno/pedidos/' . (int) $order->get_id() . '/status') ?>">

	<div class="col-lg-8">
		<div class="edu-card p-4 mb-4">
			<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
				<h2 class="h6 fw-bold text-edu-heading mb-0">Status do Pagamento</h2>
				<span class="edu-badge edu-badge-primary" id="orderStatusBadge"><?= html_escape((string) $order->get_status()) ?></span>
			</div>

			<?php if (count($active_enrollments) === 1): ?>
				<div class="alert alert-success d-flex align-items-center justify-content-between mb-0">
					<span><i class="bi bi-check-circle-fill me-2"></i> Pagamento confirmado! Sua matrícula está ativa.</span>
					<a href="<?= base_url('aluno/aula/' . (int) $active_enrollments[0]->get_course_id()) ?>" class="edu-btn edu-btn-primary btn-sm">Acessar Sala de Aula</a>
				</div>
			<?php elseif (count($active_enrollments) > 1): ?>
				<div class="edu-alert edu-alert-success mb-0" role="status">
					<i class="bi bi-check-circle-fill edu-alert-icon" aria-hidden="true"></i>
					<div class="edu-alert-body">
						<p class="fw-semibold mb-2">Pagamento confirmado! Suas matrículas estão ativas:</p>
						<div class="d-flex flex-wrap gap-2">
							<?php foreach ($active_enrollments as $active_enrollment): ?>
								<?php
								$active_course = $courses_map[$active_enrollment->get_course_id()] ?? null;
								$active_title = $active_course ? $active_course->get_title() : 'Curso #' . $active_enrollment->get_course_id();
								?>
								<a href="<?= base_url('aluno/aula/' . (int) $active_enrollment->get_course_id()) ?>" class="edu-btn edu-btn-primary btn-sm">
									Acessar Sala: <?= html_escape($active_title) ?>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php elseif ($order->get_status()->is_pending()): ?>
				<p class="text-edu-muted fs-7 mb-0">
					Aguardando confirmação do pagamento. Esta página verifica automaticamente a compensação junto ao provedor.
				</p>
			<?php endif; ?>
		</div>

		<?php if (!empty($order_items_list)): ?>
			<div class="edu-card p-4 mb-4">
				<h2 class="h6 fw-bold text-edu-heading mb-3">Cursos Incluídos</h2>
				<div class="d-flex flex-column gap-2">
					<?php foreach ($order_items_list as $order_item): ?>
						<?php
						$item_course = $courses_map[$order_item->get_course_id()] ?? null;
						$item_title = $item_course ? $item_course->get_title() : 'Curso #' . $order_item->get_course_id();
						$item_amount = $order_item->get_amount_in_cents();
						?>
						<div class="d-flex align-items-center justify-content-between py-2 border-bottom border-edu">
							<span class="fw-semibold text-edu-heading"><?= html_escape($item_title) ?></span>
							<span class="text-edu-muted tabular-nums">
								<?= $item_amount === 0 ? 'Gratuito' : 'R$ ' . number_format($item_amount / 100, 2, ',', '.') ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php foreach ($charges as $charge): ?>
			<div class="edu-card p-4 mb-3">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h3 class="fs-6 fw-bold text-edu-heading mb-0">
						Cobrança <?= $charge->get_installment_number() ? 'Parcela #' . (int) $charge->get_installment_number() : '' ?>
					</h3>
					<span class="edu-badge edu-badge-neutral"><?= html_escape((string) $charge->get_status()) ?></span>
				</div>

				<?php if ($charge->get_pix_copy_paste()): ?>
					<div class="row g-3 align-items-center">
						<?php if ($charge->get_pix_qr_code_base64()): ?>
							<div class="col-md-4 text-center">
								<img src="data:image/png;base64,<?= html_escape($charge->get_pix_qr_code_base64()) ?>" alt="QR Code PIX" class="img-fluid rounded border p-2 bg-white" style="max-width: 180px;">
							</div>
						<?php endif; ?>
						<div class="col-md-8">
							<label class="edu-form-label" for="pixCopyPaste">PIX Copia e Cola</label>
							<div class="input-group">
								<input type="text" id="pixCopyPaste" class="edu-form-control" value="<?= html_escape($charge->get_pix_copy_paste()) ?>" readonly>
								<button type="button" class="edu-btn edu-btn-primary js-copy-text" data-target="pixCopyPaste">Copiar</button>
							</div>
						</div>
					</div>
				<?php elseif ($charge->get_boleto_digitable_line() || $charge->get_boleto_pdf_url()): ?>
					<?php if ($charge->get_boleto_digitable_line()): ?>
						<div class="mb-3">
							<label class="edu-form-label" for="boletoLine">Linha Digitável</label>
							<div class="input-group">
								<input type="text" id="boletoLine" class="edu-form-control" value="<?= html_escape($charge->get_boleto_digitable_line()) ?>" readonly>
								<button type="button" class="edu-btn edu-btn-primary js-copy-text" data-target="boletoLine">Copiar</button>
							</div>
						</div>
					<?php endif; ?>
					<?php if ($charge->get_boleto_pdf_url()): ?>
						<a href="<?= html_escape($charge->get_boleto_pdf_url()) ?>" target="_blank" rel="noopener" class="edu-btn edu-btn-secondary">
							<i class="bi bi-file-earmark-pdf me-1"></i> Baixar Boleto PDF
						</a>
					<?php endif; ?>
				<?php elseif ($charge->get_card_last_four()): ?>
					<p class="text-edu-muted fs-7 mb-0">
						Cartão <?= html_escape($charge->get_card_brand() ?? '') ?> final <?= html_escape($charge->get_card_last_four()) ?>
					</p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="col-lg-4">
		<div class="edu-card p-4">
			<h2 class="h6 fw-bold text-edu-heading mb-3">Detalhes Financeiros</h2>
			<dl class="row fs-7 mb-0">
				<dt class="col-5 text-edu-muted">Valor</dt>
				<dd class="col-7 text-end fw-semibold tabular-nums">
					<?= $order->get_amount_in_cents() === 0 ? 'Gratuito' : 'R$ ' . number_format($order->get_amount_in_cents() / 100, 2, ',', '.') ?>
				</dd>
				<dt class="col-5 text-edu-muted">Método</dt>
				<dd class="col-7 text-end"><?= html_escape(strtoupper($order->get_payment_method())) ?></dd>
				<dt class="col-5 text-edu-muted">Matrícula</dt>
				<dd class="col-7 text-end"><?= html_escape($enrollment ? (string) $enrollment->get_status() : '—') ?></dd>
				<?php if ($order->get_checkout_batch_reference()): ?>
					<dt class="col-5 text-edu-muted">Lote</dt>
					<dd class="col-7 text-end"><?= html_escape($order->get_checkout_batch_reference()) ?></dd>
				<?php endif; ?>
			</dl>
		</div>
	</div>
</div>
