<?php
$safe_student_name = html_escape($student_name ?? '');
$safe_course_title = html_escape($course_title ?? '');
$safe_institution_name = html_escape($institution_name ?? 'io.edu');
$safe_validation_code = html_escape($validation_code ?? '');
$safe_verification_url = html_escape($verification_url ?? '');
$formatted_completed_date = isset($completed_at) && $completed_at instanceof DateTimeInterface
	? $completed_at->format('d/m/Y')
	: '';
$formatted_issued_date = isset($issued_at) && $issued_at instanceof DateTimeInterface
	? $issued_at->format('d/m/Y')
	: $formatted_completed_date;
$numeric_workload = isset($workload_hours) && $workload_hours !== null ? (int) $workload_hours : 0;
$workload_label = $numeric_workload === 1 ? '1 hora' : $numeric_workload . ' horas';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Certificado de Conclusão — <?= $safe_student_name ?></title>
	<style>
		@page {
			size: A4 landscape;
			margin: 0;
		}

		* {
			box-sizing: border-box;
			margin: 0;
			padding: 0;
		}

		html,
		body {
			width: 297mm;
			height: 210mm;
			font-family: 'Inter', 'DejaVu Sans', 'Liberation Sans', 'Segoe UI', Arial, sans-serif;
			background-color: #ffffff;
			color: #0f172a;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}

		.certificate-sheet {
			position: relative;
			width: 297mm;
			height: 210mm;
			display: flex;
			background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
			overflow: hidden;
		}

		.certificate-sidebar {
			width: 18mm;
			height: 210mm;
			background: linear-gradient(180deg, #312e81 0%, #4f46e5 55%, #06b6d4 100%);
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: space-between;
			padding: 14mm 0;
			flex-shrink: 0;
		}

		.sidebar-mark {
			width: 8mm;
			height: 8mm;
			border: 1.5px solid rgba(255, 255, 255, 0.45);
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
		}

		.sidebar-line {
			width: 1px;
			flex: 1;
			margin: 6mm 0;
			background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.08) 100%);
		}

		.certificate-main {
			flex: 1;
			padding: 12mm 16mm 12mm 14mm;
			display: flex;
			flex-direction: column;
		}

		.certificate-frame {
			flex: 1;
			border: 1.5px solid #e2e8f0;
			outline: 1px solid #cbd5e1;
			outline-offset: -4mm;
			border-radius: 4mm;
			padding: 12mm 16mm;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			background-color: #ffffff;
			position: relative;
		}

		.certificate-header {
			display: flex;
			align-items: center;
			justify-content: space-between;
			border-bottom: 1px solid #e2e8f0;
			padding-bottom: 6mm;
		}

		.institution-brand {
			display: flex;
			align-items: center;
			gap: 4mm;
		}

		.institution-emblem {
			width: 12mm;
			height: 12mm;
			border-radius: 3mm;
			background: linear-gradient(135deg, #4f46e5 0%, #312e81 100%);
			display: flex;
			align-items: center;
			justify-content: center;
		}

		.institution-name {
			font-size: 16pt;
			font-weight: 800;
			color: #0f172a;
			letter-spacing: -0.02em;
		}

		.institution-subtitle {
			font-size: 8.5pt;
			color: #64748b;
			text-transform: uppercase;
			letter-spacing: 0.12em;
			margin-top: 1mm;
		}

		.certificate-tag {
			display: inline-flex;
			align-items: center;
			gap: 2mm;
			padding: 2.2mm 5mm;
			border-radius: 999px;
			background-color: #eef2ff;
			border: 1px solid #c7d2fe;
			color: #4338ca;
			font-size: 8.5pt;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: 0.14em;
		}

		.certificate-body {
			display: flex;
			flex-direction: column;
			align-items: center;
			text-align: center;
			padding: 6mm 8mm;
		}

		.cert-kicker {
			font-size: 11pt;
			font-weight: 500;
			color: #475569;
			letter-spacing: 0.04em;
			margin-bottom: 4mm;
		}

		.student-name {
			font-size: 28pt;
			font-weight: 800;
			color: #1e1b4b;
			letter-spacing: -0.02em;
			line-height: 1.15;
			margin-bottom: 5mm;
			padding-bottom: 3mm;
			border-bottom: 2px solid #4f46e5;
			max-width: 215mm;
		}

		.cert-statement {
			font-size: 11.5pt;
			color: #334155;
			line-height: 1.55;
			max-width: 205mm;
			margin-bottom: 4mm;
		}

		.course-title {
			font-size: 19pt;
			font-weight: 700;
			color: #0f172a;
			line-height: 1.25;
			margin-bottom: 5mm;
			max-width: 215mm;
		}

		.course-meta-pills {
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 4mm;
			flex-wrap: wrap;
		}

		.meta-pill {
			padding: 2mm 4.5mm;
			border-radius: 2mm;
			background-color: #f8fafc;
			border: 1px solid #e2e8f0;
			font-size: 9.5pt;
			color: #334155;
		}

		.meta-pill strong {
			color: #0f172a;
			font-weight: 700;
		}

		.certificate-footer {
			display: grid;
			grid-template-columns: 1fr auto 1fr;
			align-items: end;
			gap: 8mm;
			padding-top: 6mm;
			border-top: 1px solid #e2e8f0;
		}

		.signature-block {
			display: flex;
			flex-direction: column;
			align-items: flex-start;
		}

		.signature-line {
			width: 68mm;
			height: 1px;
			background-color: #94a3b8;
			margin-bottom: 2.5mm;
		}

		.signature-title {
			font-size: 10pt;
			font-weight: 700;
			color: #0f172a;
		}

		.signature-role {
			font-size: 8.5pt;
			color: #64748b;
			margin-top: 0.8mm;
		}

		.seal-block {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
		}

		.verification-block {
			display: flex;
			flex-direction: column;
			align-items: flex-end;
			text-align: right;
		}

		.verification-label {
			font-size: 7.5pt;
			text-transform: uppercase;
			letter-spacing: 0.1em;
			color: #64748b;
			font-weight: 700;
			margin-bottom: 1.5mm;
		}

		.verification-code {
			font-family: 'DejaVu Sans Mono', 'Courier New', monospace;
			font-size: 10.5pt;
			font-weight: 700;
			color: #312e81;
			background-color: #eef2ff;
			border: 1px solid #c7d2fe;
			padding: 1.5mm 3.5mm;
			border-radius: 1.5mm;
			margin-bottom: 1.5mm;
		}

		.verification-url {
			font-size: 7.5pt;
			color: #64748b;
			word-break: break-all;
			max-width: 80mm;
		}
	</style>
</head>
<body>
	<div class="certificate-sheet">
		<aside class="certificate-sidebar" aria-hidden="true">
			<div class="sidebar-mark">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none">
					<path d="M12 3L2 8l10 5 10-5-10-5z" fill="#ffffff"/>
					<path d="M6 11.5V16c0 1.9 2.7 3.5 6 3.5s6-1.6 6-3.5v-4.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round"/>
				</svg>
			</div>
			<div class="sidebar-line"></div>
			<div class="sidebar-mark">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none">
					<path d="M9 12l2 2 4-4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</div>
		</aside>

		<main class="certificate-main">
			<section class="certificate-frame">
				<header class="certificate-header">
					<div class="institution-brand">
						<div class="institution-emblem" aria-hidden="true">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none">
								<path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="#ffffff"/>
								<path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="#c7d2fe"/>
							</svg>
						</div>
						<div>
							<div class="institution-name"><?= $safe_institution_name ?></div>
							<div class="institution-subtitle">Certificação Acadêmica Oficial</div>
						</div>
					</div>
					<div class="certificate-tag">Certificado de Conclusão</div>
				</header>

				<div class="certificate-body">
					<p class="cert-kicker">Certificamos, para os devidos fins, que</p>
					<h1 class="student-name"><?= $safe_student_name ?></h1>
					<p class="cert-statement">concluiu com êxito todas as atividades e requisitos obrigatórios do curso</p>
					<h2 class="course-title"><?= $safe_course_title ?></h2>

					<div class="course-meta-pills">
						<?php if ($numeric_workload > 0): ?>
							<div class="meta-pill">Carga horária: <strong><?= html_escape($workload_label) ?></strong></div>
						<?php endif; ?>
						<div class="meta-pill">Concluído em: <strong><?= html_escape($formatted_completed_date) ?></strong></div>
					</div>
				</div>

				<footer class="certificate-footer">
					<div class="signature-block">
						<div class="signature-line"></div>
						<div class="signature-title"><?= $safe_institution_name ?></div>
						<div class="signature-role">Diretoria Acadêmica · Emitido em <?= html_escape($formatted_issued_date) ?></div>
					</div>

					<div class="seal-block" aria-hidden="true">
						<svg width="58" height="58" viewBox="0 0 64 64" fill="none">
							<circle cx="32" cy="32" r="28" fill="#fef3c7" stroke="#d97706" stroke-width="2"/>
							<circle cx="32" cy="32" r="22" fill="#fffbeb" stroke="#f59e0b" stroke-width="1.2" stroke-dasharray="3 2"/>
							<path d="M23 32.5L29 38.5L41 26.5" stroke="#b45309" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>

					<div class="verification-block">
						<div class="verification-label">Código de Autenticidade</div>
						<div class="verification-code"><?= $safe_validation_code ?></div>
						<div class="verification-url">Verifique em: <?= $safe_verification_url ?></div>
					</div>
				</footer>
			</section>
		</main>
	</div>
</body>
</html>
