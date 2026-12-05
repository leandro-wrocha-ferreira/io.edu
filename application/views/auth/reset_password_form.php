<div class="mb-4">
	<h2 class="h3 fw-bold text-edu-heading mb-2">Redefinir senha</h2>
	<p class="text-edu-muted fs-6 mb-0">
		Crie uma nova senha forte para acessar sua conta com segurança.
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

<!-- Reset Password Form -->
<?= form_open('redefinir-senha/' . html_escape($token ?? ''), ['id' => 'form-reset-password', 'class' => 'needs-validation animate-fade-up animate-delay-1', 'novalidate' => 'novalidate']) ?>
	<div class="edu-form-group mb-3">
		<label for="password" class="edu-form-label">
			Nova senha <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="password"
		       class="edu-form-control <?= form_error('password') ? 'is-invalid' : '' ?>"
		       id="password"
		       name="password"
		       autocomplete="new-password"
		       placeholder="••••••••"
		       minlength="8"
		       required
		       autofocus>
		<?php if (form_error('password')): ?>
			<div class="invalid-feedback"><?= form_error('password') ?></div>
		<?php endif; ?>
	</div>

	<div class="edu-form-group mb-3">
		<label for="password_confirmation" class="edu-form-label">
			Confirmar nova senha <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="password"
		       class="edu-form-control <?= form_error('password_confirmation') ? 'is-invalid' : '' ?>"
		       id="password_confirmation"
		       name="password_confirmation"
		       autocomplete="new-password"
		       placeholder="••••••••"
		       minlength="8"
		       required>
		<?php if (form_error('password_confirmation')): ?>
			<div class="invalid-feedback"><?= form_error('password_confirmation') ?></div>
		<?php endif; ?>
	</div>

	<div class="edu-alert edu-alert-info mb-4" role="note">
		<i class="bi bi-shield-lock edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body fs-7">
			A senha deve ter pelo menos <strong>8 caracteres</strong>, incluindo letra maiúscula, letra minúscula, número e caractere especial.
		</div>
	</div>

	<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100" id="btn-submit-reset-password">
		<i class="bi bi-check2-circle" aria-hidden="true"></i>
		Salvar Nova Senha
	</button>

	<div class="text-center mt-4 pt-3 border-top">
		<p class="fs-7 text-edu-muted mb-0">
			Precisa de um novo link?
			<a href="<?= base_url('esqueci-minha-senha') ?>" class="text-edu-primary fw-semibold text-decoration-none">
				Solicitar novamente
			</a>
		</p>
	</div>
<?= form_close() ?>
