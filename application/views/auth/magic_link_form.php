<div class="mb-4 animate-fade-up">
	<h2 class="h3 fw-bold text-edu-heading mb-2">Entrar com Link Mágico</h2>
	<p class="text-edu-muted fs-6 mb-0">
		Informe seu e-mail e enviaremos um link seguro de uso único para você acessar sem senha.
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

<!-- Magic Link Request Form -->
<?= form_open('entrar/link-magico', ['id' => 'form-magic-link-page', 'class' => 'needs-validation animate-fade-up animate-delay-1', 'novalidate' => 'novalidate']) ?>
	<div class="edu-form-group mb-4">
		<label for="email" class="edu-form-label">
			E-mail <span class="text-danger" aria-hidden="true">*</span>
		</label>
		<input type="email"
		       class="edu-form-control <?= form_error('email') ? 'is-invalid' : '' ?>"
		       id="email"
		       name="email"
		       value="<?= html_escape(set_value('email')) ?>"
		       autocomplete="email"
		       spellcheck="false"
		       placeholder="seu.email@dominio.com"
		       maxlength="255"
		       required
		       autofocus>
		<?php if (form_error('email')): ?>
			<div class="invalid-feedback"><?= form_error('email') ?></div>
		<?php endif; ?>
	</div>

	<button type="submit" class="edu-btn edu-btn-primary edu-btn-lg w-100" id="btn-submit-magic-link-page">
		<i class="bi bi-magic" aria-hidden="true"></i>
		Enviar Link Mágico
	</button>

	<div class="text-center mt-4 pt-3 border-top">
		<p class="fs-7 text-edu-muted mb-0">
			Prefere entrar com senha?
			<a href="<?= base_url('entrar') ?>" class="text-edu-primary fw-semibold text-decoration-none">
				Voltar ao login
			</a>
		</p>
	</div>
<?= form_close() ?>
