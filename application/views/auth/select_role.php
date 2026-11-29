<?php
/**
 * @var array<\app\domain\identity\Role> $roles
 */
?>
<div class="mb-4 animate-fade-up">
	<h2 class="h3 fw-bold text-edu-heading mb-1">Selecionar Perfil</h2>
	<p class="text-edu-muted small mb-0">
		Escolha como deseja acessar agora.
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

<?php if (validation_errors()): ?>
	<div class="edu-alert edu-alert-danger alert-dismissible fade show animate-fade-up" role="alert" aria-live="polite">
		<i class="bi bi-exclamation-circle-fill edu-alert-icon" aria-hidden="true"></i>
		<div class="edu-alert-body"><?= validation_errors() ?></div>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
	</div>
<?php endif; ?>

<div class="d-flex flex-column gap-2 animate-fade-up animate-delay-1">
	<?php foreach ($roles as $role): ?>
		<?php
			$is_student = $role->get_slug() === 'student';
			$icon_class = $is_student ? 'bi-mortarboard-fill' : 'bi-shield-check';
		?>
		<?= form_open('entrar/selecionar-perfil', ['class' => 'm-0']) ?>
			<input type="hidden" name="role_slug" value="<?= html_escape($role->get_slug()) ?>">
			<button type="submit"
			        class="w-100 text-start px-3 py-3 rounded-3 d-flex align-items-center justify-content-between gap-3"
			        style="min-height: 56px; background-color: var(--edu-bg-subtle); border: 1px solid var(--edu-border); color: var(--edu-text-heading); transition: border-color var(--edu-transition-fast), background-color var(--edu-transition-fast);">
				<span class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 0;">
					<span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
					      style="width: 36px; height: 36px; background-color: var(--edu-primary-ghost); color: var(--edu-primary); font-size: 1.1rem;">
						<i class="bi <?= html_escape($icon_class) ?>" aria-hidden="true"></i>
					</span>
					<span class="fw-semibold fs-6 text-truncate"><?= html_escape($role->get_name()) ?></span>
				</span>
				<i class="bi bi-chevron-right flex-shrink-0" style="color: var(--edu-text-muted);" aria-hidden="true"></i>
			</button>
		<?= form_close() ?>
	<?php endforeach; ?>
</div>

<div class="mt-4 pt-3 text-center" style="border-top: 1px solid var(--edu-border);">
	<a href="<?= base_url('sair') ?>" class="text-edu-muted small text-decoration-none d-inline-flex align-items-center gap-1">
		<i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar para o login
	</a>
</div>
