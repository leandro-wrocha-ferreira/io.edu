<?php
$methods = $enabled_auth_methods ?? [
	'password' => true,
	'magic_link' => true,
	'google' => false,
	'microsoft' => false,
];
$password_enabled = !empty($methods['password']);
$magic_link_enabled = !empty($methods['magic_link']);
$google_enabled = !empty($methods['google']);
$microsoft_enabled = !empty($methods['microsoft']);
$has_oauth = $google_enabled || $microsoft_enabled;
?>
<div class="mb-4 animate-fade-up">
	<h2 class="h3 fw-bold text-edu-heading mb-2">Entrar na plataforma</h2>
	<p class="text-edu-muted fs-6 mb-0">
		<?php if ($password_enabled): ?>
			Informe seu e-mail e senha cadastrados para acessar seus cursos e trilhas.
		<?php elseif ($magic_link_enabled): ?>
			Informe seu e-mail para receber um link de acesso único e entrar sem senha.
		<?php else: ?>
			Escolha um dos métodos disponíveis abaixo para acessar sua conta.
		<?php endif; ?>
	</p>
</div>

<!-- Feedback Alerts -->
<?php if ($this->session->flashdata('error')): ?>
	<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
		<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= html_escape($this->session->flashdata('error')) ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<?php if ($this->session->flashdata('success')): ?>
	<div class="edu-alert edu-alert-success alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
		<i class="bi bi-check-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= html_escape($this->session->flashdata('success')) ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<?php if (validation_errors()): ?>
	<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
		<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= validation_errors() ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<?php if ($has_oauth): ?>
	<div class="d-grid gap-2 mb-4 animate-fade-up animate-delay-1">
		<?php if ($google_enabled): ?>
			<a href="<?= base_url('entrar/oauth/google') ?>" class="edu-btn edu-btn-outline edu-btn-lg w-100 justify-content-center" id="btn-oauth-google">
				<i class="bi bi-google" aria-hidden="true"></i>
				<span>Continuar com Google</span>
			</a>
		<?php endif; ?>
		<?php if ($microsoft_enabled): ?>
			<a href="<?= base_url('entrar/oauth/microsoft') ?>" class="edu-btn edu-btn-outline edu-btn-lg w-100 justify-content-center" id="btn-oauth-microsoft">
				<i class="bi bi-microsoft" aria-hidden="true"></i>
				<span>Continuar com Outlook / Microsoft</span>
			</a>
		<?php endif; ?>
	</div>
	<?php if ($password_enabled || $magic_link_enabled): ?>
		<div class="d-flex align-items-center gap-3 mb-4 animate-fade-up animate-delay-1">
			<hr class="flex-grow-1 my-0">
			<span class="fs-7 text-edu-muted text-uppercase fw-medium">ou</span>
			<hr class="flex-grow-1 my-0">
		</div>
	<?php endif; ?>
<?php endif; ?>

<?php if ($password_enabled): ?>
	<!-- Traditional Password Login Form -->
	<div id="auth-password-section" class="animate-fade-up animate-delay-1">
		<?= form_open('entrar', ['id' => 'form-login', 'class' => 'needs-validation', 'novalidate' => 'novalidate']) ?>
			<div class="edu-form-group">
				<label for="email" class="edu-form-label">
					E-mail <span class="text-danger" aria-hidden="true">*</span>
				</label>
				<div class="position-relative">
					<input type="email"
					       class="edu-form-control <?= form_error('email') ? 'is-invalid' : '' ?>"
					       id="email"
					       name="email"
					       value="<?= html_escape(set_value('email')) ?>"
					       autocomplete="email"
					       spellcheck="false"
					       placeholder="seu.email@dominio.com"
					       required
					       autofocus>
				</div>
				<?php if (form_error('email')): ?>
					<div class="invalid-feedback"><?= form_error('email') ?></div>
				<?php endif; ?>
			</div>

			<div class="edu-form-group">
				<div class="d-flex align-items-center justify-content-between mb-1">
					<label for="password" class="edu-form-label mb-0">
						Senha <span class="text-danger" aria-hidden="true">*</span>
					</label>
					<a href="<?= base_url('esqueci-minha-senha') ?>" class="fs-7 text-edu-primary fw-medium text-decoration-none">
						Esqueceu a senha?
					</a>
				</div>
				<input type="password"
				       class="edu-form-control <?= form_error('password') ? 'is-invalid' : '' ?>"
				       id="password"
				       name="password"
				       autocomplete="current-password"
				       placeholder="••••••••"
				       required>
				<?php if (form_error('password')): ?>
					<div class="invalid-feedback"><?= form_error('password') ?></div>
				<?php endif; ?>
			</div>

			<div class="d-flex align-items-center justify-content-between mb-4">
				<div class="edu-form-check">
					<input class="edu-form-check-input" type="checkbox" id="remember" name="remember" value="1">
					<label class="form-check-label fs-7" for="remember">
						Lembrar meu acesso
					</label>
				</div>
			</div>

			<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100" id="btn-submit-login">
				<i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
				Acessar Minha Conta
			</button>
		<?= form_close() ?>

		<?php if ($magic_link_enabled): ?>
			<div class="mt-3">
				<a href="<?= base_url('entrar/link-magico') ?>"
				   class="edu-btn edu-btn-secondary w-100 justify-content-center"
				   id="btn-show-magic-link"
				   data-auth-toggle="magic-link"
				   aria-controls="auth-magic-link-section"
				   aria-expanded="false">
					<i class="bi bi-magic" aria-hidden="true"></i>
					<span>Entrar com Link Mágico</span>
				</a>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ($magic_link_enabled): ?>
	<!-- Magic Link Login Section -->
	<div id="auth-magic-link-section" class="animate-fade-up animate-delay-1 <?= $password_enabled ? 'd-none' : '' ?>">
		<?= form_open('entrar/link-magico', ['id' => 'form-magic-link', 'class' => 'needs-validation', 'novalidate' => 'novalidate']) ?>
			<div class="edu-form-group mb-4">
				<label for="magic-link-email" class="edu-form-label">
					E-mail para Link Mágico <span class="text-danger" aria-hidden="true">*</span>
				</label>
				<input type="email"
				       class="edu-form-control"
				       id="magic-link-email"
				       name="email"
				       value="<?= html_escape(set_value('email')) ?>"
				       autocomplete="email"
				       spellcheck="false"
				       placeholder="seu.email@dominio.com"
				       maxlength="255"
				       required>
				<span class="edu-form-hint d-block mt-1">
					Enviaremos um link de acesso único para entrar rapidamente sem digitar sua senha.
				</span>
			</div>

			<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100" id="btn-submit-magic-link">
				<i class="bi bi-envelope-check" aria-hidden="true"></i>
				Enviar Link Mágico
			</button>
		<?= form_close() ?>

		<?php if ($password_enabled): ?>
			<div class="mt-3">
				<button type="button"
				        class="edu-btn edu-btn-secondary w-100 justify-content-center"
				        id="btn-show-password"
				        data-auth-toggle="password"
				        aria-controls="auth-password-section"
				        aria-expanded="true">
					<i class="bi bi-key" aria-hidden="true"></i>
					<span>Voltar para E-mail e Senha</span>
				</button>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="text-center mt-4 pt-3 border-top animate-fade-up animate-delay-1">
	<p class="fs-7 text-edu-muted mb-2">
		Ainda não tem conta?
		<a href="<?= base_url('cadastrar') ?>" class="text-edu-primary fw-semibold text-decoration-none">
			Criar conta gratuita
		</a>
	</p>
	<p class="fs-7 text-edu-muted mb-0">
		Não recebeu o e-mail de confirmação?
		<a href="<?= base_url('reenviar-confirmacao') ?>" class="text-edu-primary fw-medium text-decoration-none">
			Reenviar
		</a>
	</p>
</div>
