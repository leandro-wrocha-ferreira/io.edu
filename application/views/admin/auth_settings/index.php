<?php
/**
 * @var array<string, array<string, mixed>> $providers
 * @var array<string, string> $redirect_uris
 */
$password_cfg = $providers['password'] ?? ['is_enabled' => true];
$magic_cfg = $providers['magic_link'] ?? ['is_enabled' => true, 'ttl_minutes' => 15, 'allow_auto_register' => false];
$google_cfg = $providers['google'] ?? ['is_enabled' => false, 'client_id' => '', 'has_secret' => false, 'allow_auto_register' => false, 'is_in_development' => true];
$microsoft_cfg = $providers['microsoft'] ?? ['is_enabled' => false, 'client_id' => '', 'has_secret' => false, 'tenant_id' => 'common', 'allow_auto_register' => false, 'is_in_development' => true];
?>
<div class="container-fluid px-0">
	<!-- Page Header -->
	<div class="page-header animate-fade-up">
		<div class="page-header-info">
			<nav class="page-header-breadcrumb" aria-label="Breadcrumb">
				<a href="<?= base_url('admin/painel') ?>">Painel</a>
				<span class="sep" aria-hidden="true">/</span>
				<span class="active" aria-current="page">Configurações de Autenticação</span>
			</nav>
			<h1 class="page-header-title">Configurações de Autenticação</h1>
			<p class="page-header-subtitle">Gerencie os métodos de acesso da plataforma, tempo de validade de links mágicos e credenciais OAuth2.</p>
		</div>
	</div>

	<?php if ($this->session->flashdata('success')): ?>
		<div class="edu-alert edu-alert-success alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-check-circle-fill edu-alert-icon" aria-hidden="true"></i>
			<div class="edu-alert-body"><?= html_escape($this->session->flashdata('success')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if ($this->session->flashdata('error')): ?>
		<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
			<div class="edu-alert-body"><?= html_escape($this->session->flashdata('error')) ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<?php if (validation_errors()): ?>
		<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
			<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
			<div class="edu-alert-body small"><?= validation_errors() ?></div>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
		</div>
	<?php endif; ?>

	<div class="row g-4 animate-fade-up animate-delay-1">
		<!-- 1. Login Tradicional por E-mail e Senha -->
		<div class="col-lg-6">
			<div class="edu-form-card h-100">
				<?= form_open('admin/configuracoes-autenticacao/salvar', ['id' => 'form-auth-password']) ?>
					<input type="hidden" name="provider" value="password">
					<div class="edu-form-section">
						<div class="edu-form-section-header justify-content-between flex-wrap gap-2">
							<div class="d-flex align-items-center gap-3">
								<div class="edu-form-section-icon">
									<i class="bi bi-key" aria-hidden="true"></i>
								</div>
								<div>
									<h2 class="edu-form-section-title">E-mail e Senha</h2>
									<p class="edu-form-section-desc">Autenticação tradicional com verificação de e-mail e senha.</p>
								</div>
							</div>
							<?php if (!empty($password_cfg['is_enabled'])): ?>
								<span class="edu-badge edu-badge-success edu-badge-dot">Ativo</span>
							<?php else: ?>
								<span class="edu-badge edu-badge-neutral edu-badge-dot">Inativo</span>
							<?php endif; ?>
						</div>

						<div class="edu-selectable-card mb-3">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input"
								       type="checkbox"
								       role="switch"
								       id="password-is-enabled"
								       name="is_enabled"
								       value="1"
								       <?= !empty($password_cfg['is_enabled']) ? 'checked' : '' ?>>
								<label class="form-check-label fw-semibold" for="password-is-enabled">Habilitar login por e-mail e senha</label>
							</div>
							<span class="edu-form-hint d-block mt-1">Pelo menos um método de autenticação deve permanecer sempre ativo na plataforma.</span>
						</div>
					</div>

					<div class="edu-form-actions">
						<button type="submit" class="edu-btn edu-btn-primary" id="btn-save-password">
							<i class="bi bi-check-lg me-1" aria-hidden="true"></i> Salvar E-mail e Senha
						</button>
					</div>
				<?= form_close() ?>
			</div>
		</div>

		<!-- 2. Link Mágico por E-mail -->
		<div class="col-lg-6">
			<div class="edu-form-card h-100">
				<?= form_open('admin/configuracoes-autenticacao/salvar', ['id' => 'form-auth-magic-link']) ?>
					<input type="hidden" name="provider" value="magic_link">
					<div class="edu-form-section">
						<div class="edu-form-section-header justify-content-between flex-wrap gap-2">
							<div class="d-flex align-items-center gap-3">
								<div class="edu-form-section-icon">
									<i class="bi bi-magic" aria-hidden="true"></i>
								</div>
								<div>
									<h2 class="edu-form-section-title">Link Mágico</h2>
									<p class="edu-form-section-desc">Acesso rápido via link temporário de uso único enviado por e-mail.</p>
								</div>
							</div>
							<?php if (!empty($magic_cfg['is_enabled'])): ?>
								<span class="edu-badge edu-badge-success edu-badge-dot">Ativo</span>
							<?php else: ?>
								<span class="edu-badge edu-badge-neutral edu-badge-dot">Inativo</span>
							<?php endif; ?>
						</div>

						<div class="edu-selectable-card mb-3">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input"
								       type="checkbox"
								       role="switch"
								       id="magic-link-is-enabled"
								       name="is_enabled"
								       value="1"
								       <?= !empty($magic_cfg['is_enabled']) ? 'checked' : '' ?>>
								<label class="form-check-label fw-semibold" for="magic-link-is-enabled">Habilitar acesso via Link Mágico</label>
							</div>
							<span class="edu-form-hint d-block mt-1">Os tokens são armazenados apenas como hash SHA-256 com cooldown de 60 segundos entre envios.</span>
						</div>

						<div class="row g-3">
							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label edu-label-required" for="magic-link-ttl">Validade do Link (minutos)</label>
								<input type="number"
								       class="form-control edu-form-control"
								       id="magic-link-ttl"
								       name="ttl_minutes"
								       min="5"
								       max="60"
								       value="<?= (int) ($magic_cfg['ttl_minutes'] ?? 15) ?>"
								       required>
								<span class="edu-form-hint">Permitido entre 5 e 60 minutos (padrão: 15 min).</span>
							</div>

							<div class="col-md-6 edu-form-field d-flex align-items-center">
								<div class="edu-selectable-card w-100">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input"
										       type="checkbox"
										       role="switch"
										       id="magic-link-auto-register"
										       name="allow_auto_register"
										       value="1"
										       <?= !empty($magic_cfg['allow_auto_register']) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="magic-link-auto-register">Autocadastro de alunos</label>
									</div>
									<span class="edu-form-hint d-block mt-1">Cria conta de aluno automaticamente se o e-mail ainda não existir.</span>
								</div>
							</div>
						</div>
					</div>

					<div class="edu-form-actions">
						<button type="submit" class="edu-btn edu-btn-primary" id="btn-save-magic-link">
							<i class="bi bi-check-lg me-1" aria-hidden="true"></i> Salvar Link Mágico
						</button>
					</div>
				<?= form_close() ?>
			</div>
		</div>

		<!-- 3. Google OAuth2 / OIDC (Recurso em Desenvolvimento) -->
		<div class="col-lg-6">
			<div class="edu-form-card h-100">
				<?= form_open('admin/configuracoes-autenticacao/salvar', ['id' => 'form-auth-google']) ?>
					<input type="hidden" name="provider" value="google">
					<div class="edu-form-section">
						<div class="edu-form-section-header justify-content-between flex-wrap gap-2">
							<div class="d-flex align-items-center gap-3">
								<div class="edu-form-section-icon">
									<i class="bi bi-google" aria-hidden="true"></i>
								</div>
								<div>
									<h2 class="edu-form-section-title">Google (OAuth 2.0 / OIDC)</h2>
									<p class="edu-form-section-desc">Login social federado com contas Google Workspace e Gmail.</p>
								</div>
							</div>
							<span class="edu-badge edu-badge-warning edu-badge-pill">Recurso em Desenvolvimento</span>
						</div>

						<div class="edu-alert edu-alert-warning mb-3" role="note">
							<i class="bi bi-cone-striped edu-alert-icon" aria-hidden="true"></i>
							<div class="edu-alert-body small">
								Este provedor já está implementado no backend, porém permanece desativado aguardando liberação para uso em produção.
							</div>
						</div>

						<div class="edu-selectable-card mb-3">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input"
								       type="checkbox"
								       role="switch"
								       id="google-is-enabled"
								       name="is_enabled"
								       value="1"
								       disabled>
								<label class="form-check-label fw-semibold" for="google-is-enabled">Habilitar login com Google</label>
							</div>
							<span class="edu-form-hint d-block mt-1">Ativação bloqueada enquanto o recurso estiver em desenvolvimento.</span>
						</div>

						<div class="row g-3">
							<div class="col-12 edu-form-field">
								<label class="edu-form-label" for="google-redirect-uri">Redirect URI (Callback OAuth2)</label>
								<div class="input-group">
									<input type="text"
									       class="form-control edu-form-control font-monospace"
									       id="google-redirect-uri"
									       value="<?= html_escape($redirect_uris['google'] ?? base_url('entrar/oauth/callback/google')) ?>"
									       readonly>
									<button type="button"
									        class="btn btn-outline-secondary js-copy-redirect-uri"
									        data-copy-target="google-redirect-uri"
									        aria-label="Copiar Redirect URI do Google">
										<i class="bi bi-clipboard" aria-hidden="true"></i> Copiar
									</button>
								</div>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="google-client-id">Client ID</label>
								<input type="text"
								       class="form-control edu-form-control font-monospace"
								       id="google-client-id"
								       name="client_id"
								       value="<?= html_escape((string) ($google_cfg['client_id'] ?? '')) ?>"
								       placeholder="xxxx.apps.googleusercontent.com"
								       maxlength="255">
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="google-client-secret">Client Secret</label>
								<div class="input-group">
									<input type="password"
									       class="form-control edu-form-control font-monospace"
									       id="google-client-secret"
									       name="client_secret"
									       autocomplete="new-password"
									       placeholder="<?= !empty($google_cfg['has_secret']) ? '•••••••••••••••• (configurado)' : 'Informe o Client Secret' ?>">
									<button type="button"
									        class="btn btn-outline-secondary js-toggle-secret"
									        data-secret-target="google-client-secret"
									        aria-label="Mostrar ou ocultar Client Secret do Google">
										<i class="bi bi-eye" aria-hidden="true"></i>
									</button>
								</div>
								<?php if (!empty($google_cfg['has_secret'])): ?>
									<span class="edu-form-hint">Segredo criptografado salvo. Deixe em branco para manter o atual.</span>
								<?php endif; ?>
							</div>

							<div class="col-12 edu-form-field">
								<div class="edu-selectable-card">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input"
										       type="checkbox"
										       role="switch"
										       id="google-auto-register"
										       name="allow_auto_register"
										       value="1"
										       <?= !empty($google_cfg['allow_auto_register']) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="google-auto-register">Autocadastro de alunos via Google</label>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="edu-form-actions">
						<button type="submit" class="edu-btn edu-btn-secondary" id="btn-save-google">
							<i class="bi bi-save me-1" aria-hidden="true"></i> Salvar Credenciais Google
						</button>
					</div>
				<?= form_close() ?>
			</div>
		</div>

		<!-- 4. Outlook / Microsoft Entra ID (Recurso em Desenvolvimento) -->
		<div class="col-lg-6">
			<div class="edu-form-card h-100">
				<?= form_open('admin/configuracoes-autenticacao/salvar', ['id' => 'form-auth-microsoft']) ?>
					<input type="hidden" name="provider" value="microsoft">
					<div class="edu-form-section">
						<div class="edu-form-section-header justify-content-between flex-wrap gap-2">
							<div class="d-flex align-items-center gap-3">
								<div class="edu-form-section-icon">
									<i class="bi bi-microsoft" aria-hidden="true"></i>
								</div>
								<div>
									<h2 class="edu-form-section-title">Outlook / Microsoft (Entra ID)</h2>
									<p class="edu-form-section-desc">Login federado com Microsoft 365, Azure AD e contas Outlook.</p>
								</div>
							</div>
							<span class="edu-badge edu-badge-warning edu-badge-pill">Recurso em Desenvolvimento</span>
						</div>

						<div class="edu-alert edu-alert-warning mb-3" role="note">
							<i class="bi bi-cone-striped edu-alert-icon" aria-hidden="true"></i>
							<div class="edu-alert-body small">
								Este provedor já está implementado no backend, porém permanece desativado aguardando liberação para uso em produção.
							</div>
						</div>

						<div class="edu-selectable-card mb-3">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input"
								       type="checkbox"
								       role="switch"
								       id="microsoft-is-enabled"
								       name="is_enabled"
								       value="1"
								       disabled>
								<label class="form-check-label fw-semibold" for="microsoft-is-enabled">Habilitar login com Outlook / Microsoft</label>
							</div>
							<span class="edu-form-hint d-block mt-1">Ativação bloqueada enquanto o recurso estiver em desenvolvimento.</span>
						</div>

						<div class="row g-3">
							<div class="col-12 edu-form-field">
								<label class="edu-form-label" for="microsoft-redirect-uri">Redirect URI (Callback OAuth2)</label>
								<div class="input-group">
									<input type="text"
									       class="form-control edu-form-control font-monospace"
									       id="microsoft-redirect-uri"
									       value="<?= html_escape($redirect_uris['microsoft'] ?? base_url('entrar/oauth/callback/microsoft')) ?>"
									       readonly>
									<button type="button"
									        class="btn btn-outline-secondary js-copy-redirect-uri"
									        data-copy-target="microsoft-redirect-uri"
									        aria-label="Copiar Redirect URI da Microsoft">
										<i class="bi bi-clipboard" aria-hidden="true"></i> Copiar
									</button>
								</div>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="microsoft-client-id">Application (Client) ID</label>
								<input type="text"
								       class="form-control edu-form-control font-monospace"
								       id="microsoft-client-id"
								       name="client_id"
								       value="<?= html_escape((string) ($microsoft_cfg['client_id'] ?? '')) ?>"
								       placeholder="00000000-0000-0000-0000-000000000000"
								       maxlength="255">
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="microsoft-client-secret">Client Secret</label>
								<div class="input-group">
									<input type="password"
									       class="form-control edu-form-control font-monospace"
									       id="microsoft-client-secret"
									       name="client_secret"
									       autocomplete="new-password"
									       placeholder="<?= !empty($microsoft_cfg['has_secret']) ? '•••••••••••••••• (configurado)' : 'Informe o Client Secret' ?>">
									<button type="button"
									        class="btn btn-outline-secondary js-toggle-secret"
									        data-secret-target="microsoft-client-secret"
									        aria-label="Mostrar ou ocultar Client Secret da Microsoft">
										<i class="bi bi-eye" aria-hidden="true"></i>
									</button>
								</div>
								<?php if (!empty($microsoft_cfg['has_secret'])): ?>
									<span class="edu-form-hint">Segredo criptografado salvo. Deixe em branco para manter o atual.</span>
								<?php endif; ?>
							</div>

							<div class="col-md-6 edu-form-field">
								<label class="edu-form-label" for="microsoft-tenant-id">Tenant ID</label>
								<input type="text"
								       class="form-control edu-form-control font-monospace"
								       id="microsoft-tenant-id"
								       name="tenant_id"
								       value="<?= html_escape((string) ($microsoft_cfg['tenant_id'] ?? 'common')) ?>"
								       placeholder="common"
								       maxlength="100">
								<span class="edu-form-hint">Use <code>common</code> para contas pessoais e corporativas ou informe o Tenant ID da organização.</span>
							</div>

							<div class="col-md-6 edu-form-field d-flex align-items-center">
								<div class="edu-selectable-card w-100">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input"
										       type="checkbox"
										       role="switch"
										       id="microsoft-auto-register"
										       name="allow_auto_register"
										       value="1"
										       <?= !empty($microsoft_cfg['allow_auto_register']) ? 'checked' : '' ?>>
										<label class="form-check-label fw-semibold" for="microsoft-auto-register">Autocadastro via Microsoft</label>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="edu-form-actions">
						<button type="submit" class="edu-btn edu-btn-secondary" id="btn-save-microsoft">
							<i class="bi bi-save me-1" aria-hidden="true"></i> Salvar Credenciais Microsoft
						</button>
					</div>
				<?= form_close() ?>
			</div>
		</div>
	</div>
</div>
