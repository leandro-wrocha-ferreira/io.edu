<?php
/**
 * @var array|null $detail
 * @var array<\app\domain\finance\PaymentProvider> $providers
 */
$config = !empty($detail) ? $detail['configuration'] : null;
$account = !empty($detail) ? $detail['account'] : null;
$credential = !empty($detail) ? $detail['credential'] : null;
$provider = !empty($detail) ? $detail['provider'] : null;
$masked_api_key = !empty($detail) ? $detail['masked_api_key'] : '';

$is_edit = !empty($config);
$current_methods = [];
if ($this->input->method() === 'post') {
	$current_methods = (array) ($this->input->post('allowed_methods') ?: []);
} elseif ($is_edit) {
	$current_methods = $config->get_allowed_methods();
}
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<a href="<?= base_url('admin/configuracoes-pagamento') ?>">Configurações de Pagamento</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page"><?= $is_edit ? 'Editar' : 'Nova' ?></span>
			</nav>
			<h1 class="page-header-title"><?= $is_edit ? 'Editar Configuração de Pagamento' : 'Nova Configuração de Pagamento' ?></h1>
			<p class="page-header-subtitle">Insira as credenciais e dados de conta do seu provedor para habilitar o faturamento de cursos.</p>
		</div>
		<div class="page-header-actions">
			<a href="<?= base_url('admin/configuracoes-pagamento') ?>" class="edu-btn edu-btn-outline">
				<i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar
			</a>
		</div>
	</div>

	<?php if ($this->session->flashdata('error')): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body"><?= html_escape($this->session->flashdata('error')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if (validation_errors()): ?>
		<div class="alert alert-flash alert-flash-danger alert-dismissible fade show animate-fade-up" role="alert">
			<i class="bi bi-exclamation-circle-fill alert-flash-icon" aria-hidden="true"></i>
			<div class="alert-flash-body small"><?= validation_errors() ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<form action="<?= current_url() ?>" method="POST" id="payment-config-form">
		<div class="row g-4 align-items-start">
			<!-- Left Column (8 cols): Perfil, Credenciais e Métodos -->
			<div class="col-xl-8">
				<div class="edu-form-card animate-fade-up animate-delay-1">
					<!-- Seção 1: Identificação do Perfil e Gateway -->
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Perfil e Provedor</h2>
								<p class="edu-form-section-desc">Identificação do perfil comercial e seleção do gateway adquirente parceiro.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-12 edu-form-field">
								<label class="edu-form-label edu-label-required" for="config-name">Nome do Perfil de Faturamento</label>
								<input type="text"
								       class="form-control edu-form-control"
								       id="config-name"
								       name="name"
								       value="<?= html_escape(set_value('name', $is_edit ? $config->get_name() : '')) ?>"
								       placeholder="Ex: Asaas Brasil — Vendas Diretas"
								       maxlength="150"
								       required>
								<span class="edu-form-hint">Nome de identificação exibido no seletor de faturamento dos cursos.</span>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label edu-label-required" for="config-provider">Provedor / Adquirente</label>
								<?php if ($is_edit): ?>
									<input type="text" class="form-control edu-form-control" value="<?= html_escape($provider ? $provider->get_name() : 'Provedor') ?>" disabled>
									<input type="hidden" name="provider_id" value="<?= $provider ? $provider->get_id() : '' ?>">
									<span class="edu-form-hint">O provedor não pode ser alterado após a criação da conta.</span>
								<?php else: ?>
									<select class="form-select edu-form-select" id="config-provider" name="provider_id" required>
										<option value="">Selecione um provedor...</option>
										<?php foreach ($providers as $item): ?>
											<option value="<?= $item->get_id() ?>" <?= set_select('provider_id', (string) $item->get_id()) ?>>
												<?= html_escape($item->get_name()) ?>
											</option>
										<?php endforeach; ?>
									</select>
									<span class="edu-form-hint">Selecione o provedor onde você possui conta ativa.</span>
								<?php endif; ?>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label edu-label-required" for="config-environment">Ambiente de Operação</label>
								<?php
									$current_env = 'production';
									if ($is_edit && $account) {
										$current_env = $account->get_environment();
									}
									$selected_env = set_value('environment', $current_env);
								?>
								<select class="form-select edu-form-select" id="config-environment" name="environment" required>
									<option value="production" <?= $selected_env === 'production' ? 'selected' : '' ?>>Produção (Transações Reais)</option>
									<option value="sandbox" <?= $selected_env === 'sandbox' ? 'selected' : '' ?>>Sandbox / Testes (Homologação)</option>
								</select>
								<span class="edu-form-hint">Certifique-se de usar a chave de API correspondente ao ambiente.</span>
							</div>
						</div>
					</div>

					<!-- Seção 2: Credenciais de API e Segurança -->
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-shield-lock" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Credenciais de Conexão</h2>
								<p class="edu-form-section-desc">Chaves seguras criptografadas em repouso com algoritmo AES-256-GCM.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label <?= $is_edit ? '' : 'edu-label-required' ?>" for="config-api-key">Chave de API Secreta (API Key / Token)</label>
								<div class="input-group">
									<input type="password"
									       class="form-control edu-form-control font-monospace"
									       id="config-api-key"
									       name="api_key"
									       autocomplete="new-password"
									       placeholder="<?= $is_edit ? '••••••••••••••••' : 'Cole sua chave de API secreta' ?>"
									       <?= $is_edit ? '' : 'required' ?>>
									<button class="btn btn-outline-secondary" type="button" id="toggle-api-key" aria-label="Mostrar ou ocultar chave">
										<i class="bi bi-eye" id="toggle-api-key-icon" aria-hidden="true"></i>
									</button>
								</div>
								<span class="edu-form-hint">
									<?php if ($is_edit && !empty($masked_api_key)): ?>
										Chave atual armazenada: <code><?= html_escape($masked_api_key) ?></code>. Deixe em branco para manter a mesma.
									<?php else: ?>
										Chave privada obtida na área de desenvolvedores/integrações do gateway.
									<?php endif; ?>
								</span>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="config-webhook-secret">Segredo do Webhook (Webhook Secret)</label>
								<input type="password"
								       class="form-control edu-form-control font-monospace"
								       id="config-webhook-secret"
								       name="webhook_secret"
								       autocomplete="new-password"
								       placeholder="<?= $is_edit ? 'Deixe em branco para manter o atual' : 'Ex: whsec_...' ?>"
								       maxlength="255">
								<span class="edu-form-hint">Utilizado para validação de assinaturas das notificações de pagamento recebidas.</span>
							</div>
						</div>
					</div>

					<!-- Seção 3: Formas de Pagamento Aceitas -->
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-sliders" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Formas de Pagamento Aceitas</h2>
								<p class="edu-form-section-desc">Selecione quais métodos de pagamento serão aceitos nos cursos faturados por este perfil.</p>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-md-4">
								<div class="edu-selectable-card">
									<div class="form-check mb-1">
										<input class="form-check-input"
										       type="checkbox"
										       name="allowed_methods[]"
										       value="credit_card"
										       id="method-credit-card"
										       <?= in_array('credit_card', $current_methods, true) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="method-credit-card">
											<i class="bi bi-credit-card-2-front me-1" aria-hidden="true"></i> Cartão de Crédito
										</label>
									</div>
									<span class="edu-form-hint d-block">Parcelamento e recorrência.</span>
								</div>
							</div>

							<div class="col-md-4">
								<div class="edu-selectable-card">
									<div class="form-check mb-1">
										<input class="form-check-input"
										       type="checkbox"
										       name="allowed_methods[]"
										       value="pix"
										       id="method-pix"
										       <?= in_array('pix', $current_methods, true) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="method-pix">
											<i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i> PIX
										</label>
									</div>
									<span class="edu-form-hint d-block">Compensação instantânea.</span>
								</div>
							</div>

							<div class="col-md-4">
								<div class="edu-selectable-card">
									<div class="form-check mb-1">
										<input class="form-check-input"
										       type="checkbox"
										       name="allowed_methods[]"
										       value="boleto"
										       id="method-boleto"
										       <?= in_array('boleto', $current_methods, true) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="method-boleto">
											<i class="bi bi-upc-scan me-1" aria-hidden="true"></i> Boleto Bancário
										</label>
									</div>
									<span class="edu-form-hint d-block">Liquidação via compensação.</span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Right Column (4 cols Sticky): Status do Provedor & Ações -->
			<div class="col-xl-4">
				<div class="edu-form-card edu-sticky-sidebar animate-fade-up animate-delay-2">
					<div class="edu-form-section">
						<div class="edu-form-section-header">
							<div class="edu-form-section-icon">
								<i class="bi bi-toggle-on" aria-hidden="true"></i>
							</div>
							<div>
								<h2 class="edu-form-section-title">Status do Provedor</h2>
								<p class="edu-form-section-desc">Disponibilidade para novas vendas.</p>
							</div>
						</div>

						<div class="edu-selectable-card mb-3">
							<div class="form-check form-switch mb-0">
								<?php
									$is_active_checked = true;
									if ($is_edit) {
										$is_active_checked = $config->is_active();
									}
									if ($this->input->method() === 'post') {
										$is_active_checked = ($this->input->post('is_active') === '1');
									}
								?>
								<input class="form-check-input" type="checkbox" role="switch" id="config-active" name="is_active" value="1" <?= $is_active_checked ? 'checked' : '' ?>>
								<label class="form-check-label fw-semibold" for="config-active">Configuração Ativa para Vendas</label>
							</div>
							<span class="edu-form-hint d-block mt-1">Desmarque para pausar cobranças por esta conta sem remover as configurações.</span>
						</div>

						<div class="p-3 rounded-3 small" style="background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border);">
							<div class="fw-semibold mb-1" style="color: var(--edu-text-heading);">
								<i class="bi bi-lock-fill text-success me-1" aria-hidden="true"></i> Criptografia AES-256-GCM
							</div>
							<p class="text-muted mb-0">As chaves privadas são cifradas antes da persistência no banco e nunca são expostas integralmente após o salvamento.</p>
						</div>
					</div>

					<div class="edu-form-actions">
						<a href="<?= base_url('admin/configuracoes-pagamento') ?>" class="edu-btn edu-btn-secondary">Cancelar</a>
						<button type="submit" class="edu-btn edu-btn-primary" id="btn-submit">
							<i class="bi bi-check-lg me-1" aria-hidden="true"></i> Salvar Configuração
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
