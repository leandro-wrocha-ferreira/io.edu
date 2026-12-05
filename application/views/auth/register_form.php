<div class="mb-4">
	<h2 class="h3 fw-bold text-edu-heading mb-2">Criar conta gratuita</h2>
	<p class="text-edu-muted fs-6 mb-0">
		Preencha seus dados para se cadastrar como aluno e começar a aprender.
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

<!-- Registration Form -->
<?= form_open('cadastrar', ['id' => 'form-register', 'class' => 'needs-validation animate-fade-up animate-delay-1', 'novalidate' => 'novalidate']) ?>
	<div class="edu-form-group">
		<label for="name" class="edu-form-label">
			Nome completo <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="text"
		       class="edu-form-control <?= form_error('name') ? 'is-invalid' : '' ?>"
		       id="name"
		       name="name"
		       value="<?= set_value('name') ?>"
		       autocomplete="name"
		       placeholder="Seu nome completo"
		       minlength="3"
		       maxlength="100"
		       required
		       autofocus>
		<?php if (form_error('name')): ?>
			<div class="invalid-feedback"><?= form_error('name') ?></div>
		<?php endif; ?>
	</div>

	<div class="edu-form-group">
		<label for="email" class="edu-form-label">
			E-mail <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="email"
		       class="edu-form-control <?= form_error('email') ? 'is-invalid' : '' ?>"
		       id="email"
		       name="email"
		       value="<?= set_value('email') ?>"
		       autocomplete="email"
		       spellcheck="false"
		       placeholder="seu.email@dominio.com"
		       maxlength="255"
		       required>
		<?php if (form_error('email')): ?>
			<div class="invalid-feedback"><?= form_error('email') ?></div>
		<?php endif; ?>
	</div>

	<div class="edu-form-group">
		<label for="password" class="edu-form-label">
			Senha <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="password"
		       class="edu-form-control <?= form_error('password') ? 'is-invalid' : '' ?>"
		       id="password"
		       name="password"
		       autocomplete="new-password"
		       placeholder="Mínimo de 8 caracteres"
		       minlength="8"
		       maxlength="72"
		       required>
		<?php if (form_error('password')): ?>
			<div class="invalid-feedback"><?= form_error('password') ?></div>
		<?php endif; ?>
	</div>

	<div class="edu-form-group mb-4">
		<label for="password_confirm" class="edu-form-label">
			Confirmar senha <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="password"
		       class="edu-form-control <?= form_error('password_confirm') ? 'is-invalid' : '' ?>"
		       id="password_confirm"
		       name="password_confirm"
		       autocomplete="new-password"
		       placeholder="Repita sua senha"
		       minlength="8"
		       maxlength="72"
		       required>
		<?php if (form_error('password_confirm')): ?>
			<div class="invalid-feedback"><?= form_error('password_confirm') ?></div>
		<?php endif; ?>
	</div>

	<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100" id="btn-submit-register">
		<i class="bi bi-person-plus" aria-hidden="true"></i>
		Criar Conta
	</button>

	<div class="text-center mt-4 pt-3 border-top">
		<p class="fs-7 text-edu-muted mb-0">
			Já possui uma conta?
			<a href="<?= base_url('entrar') ?>" class="text-edu-primary fw-semibold text-decoration-none">
				Entrar na plataforma
			</a>
		</p>
	</div>
<?= form_close() ?>
