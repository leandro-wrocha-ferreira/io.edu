<div class="page-header animate-fade-up">
	<div class="page-header-info">
		<p class="page-header-breadcrumb">
			<i class="bi bi-receipt" aria-hidden="true"></i>
			<span class="sep">›</span>
			<a href="<?= base_url('aluno/painel') ?>" class="text-edu-muted text-decoration-none">Área do Aluno</a>
			<span class="sep">›</span>
			<span>Meus Pedidos</span>
		</p>
		<h1 class="page-header-title">Meus Pedidos &amp; Pagamentos</h1>
		<p class="page-header-subtitle">Acompanhe suas compras, cobranças PIX/Boleto e assinaturas.</p>
	</div>
</div>

<div class="edu-card p-4 animate-fade-up animate-delay-1">
	<?php if (empty($orders)): ?>
		<div class="text-center py-5">
			<i class="bi bi-receipt fs-1 text-edu-muted d-block mb-3"></i>
			<h2 class="h6 fw-bold text-edu-heading mb-2">Nenhum pedido encontrado</h2>
			<a href="<?= base_url('cursos') ?>" class="edu-btn edu-btn-primary mt-2">Explorar Catálogo</a>
		</div>
	<?php else: ?>
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>Referência</th>
						<th>Curso</th>
						<th>Método</th>
						<th>Valor</th>
						<th>Status</th>
						<th class="text-end">Ações</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($orders as $item): ?>
						<?php
							$order = $item['order'];
							$course = $item['course'];
							$order_courses = $item['courses'] ?? [];
							$course_labels = [];
							foreach ($order_courses as $order_course) {
								$course_labels[] = $order_course->get_title();
							}
							if (empty($course_labels)) {
								$course_display = $course ? $course->get_title() : 'Curso #' . $order->get_course_id();
							} elseif (count($course_labels) === 1) {
								$course_display = $course_labels[0];
							} else {
								$extra_count = count($course_labels) - 1;
								$course_display = $course_labels[0] . ' (+ ' . $extra_count . ' ' . ($extra_count === 1 ? 'curso' : 'cursos') . ')';
							}
						?>
						<tr>
							<td class="fw-semibold"><?= html_escape($order->get_reference_id()) ?></td>
							<td><?= html_escape($course_display) ?></td>
							<td><?= html_escape(strtoupper($order->get_payment_method())) ?></td>
							<td class="tabular-nums">
								<?= $order->get_amount_in_cents() === 0 ? 'Gratuito' : 'R$ ' . number_format($order->get_amount_in_cents() / 100, 2, ',', '.') ?>
							</td>
							<td>
								<span class="edu-badge edu-badge-neutral"><?= html_escape((string) $order->get_status()) ?></span>
							</td>
							<td class="text-end">
								<a href="<?= base_url('aluno/pedidos/' . (int) $order->get_id()) ?>" class="edu-btn edu-btn-secondary btn-sm">
									Detalhes
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
