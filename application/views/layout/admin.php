<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= html_escape($title ?? get_institution_name() . ' — Administração') ?></title>
	<meta name="description" content="Painel Administrativo da Plataforma Educacional">

	<!-- Google Fonts: Inter -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

	<!-- Theme Logic in Head (Prevents FOUC) -->
	<script src="<?= base_url('public/assets/js/theme.js') ?>"></script>

	<!-- Foundation Styles -->
	<link rel="stylesheet" href="<?= base_url('public/assets/css/bootstrap.min.css') ?>">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
	<link rel="stylesheet" href="//cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/quill.snow.css?v=' . (file_exists(FCPATH . 'public/assets/css/quill.snow.css') ? filemtime(FCPATH . 'public/assets/css/quill.snow.css') : '1')) ?>">

	<!-- Unified Design System Tokens & Base -->
	<link rel="stylesheet" href="<?= base_url('public/assets/css/shared/tokens.css?v=' . filemtime(FCPATH . 'public/assets/css/shared/tokens.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/shared/base.css?v=' . filemtime(FCPATH . 'public/assets/css/shared/base.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/shared/components.css?v=' . filemtime(FCPATH . 'public/assets/css/shared/components.css')) ?>">

	<!-- Admin Shell & Components -->
	<link rel="stylesheet" href="<?= base_url('public/assets/css/admin.css?v=' . filemtime(FCPATH . 'public/assets/css/admin.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/admin/components/sidebar.css?v=' . filemtime(FCPATH . 'public/assets/css/admin/components/sidebar.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/admin/components/page-header.css?v=' . filemtime(FCPATH . 'public/assets/css/admin/components/page-header.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/admin/components/datatable.css?v=' . filemtime(FCPATH . 'public/assets/css/admin/components/datatable.css')) ?>">
	<link rel="stylesheet" href="<?= base_url('public/assets/css/admin/components/dashboard.css?v=' . filemtime(FCPATH . 'public/assets/css/admin/components/dashboard.css')) ?>">

	<!-- White-Label Tenant Overrides (if any) -->
	<?= render_branding_styles() ?>

	<!-- Page-Specific Styles -->
	<?php if (!empty($page_css)): ?>
		<?php foreach ((array) $page_css as $css_file): ?>
			<link rel="stylesheet" href="<?= base_url('public/assets/css/pages/' . $css_file) ?>">
		<?php endforeach; ?>
	<?php endif; ?>
</head>
<body>
	<!-- Accessibility: Skip Link -->
	<a href="#main-content" class="skip-link">Pular para o conteúdo principal</a>

	<div class="admin-wrapper" id="admin-wrapper">
		<!-- Sidebar Backdrop (Mobile) -->
		<div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

		<!-- Sidebar -->
		<aside class="admin-sidebar" id="admin-sidebar" role="navigation" aria-label="Menu principal administrativo">
			<div class="sidebar-header">
				<a href="<?= base_url('admin/painel') ?>" class="brand-logo" aria-label="<?= html_escape(get_institution_name()) ?> — Início">
					<?= get_institution_logo() ?>
				</a>
			</div>

			<div class="sidebar-menu">
				<?php
					$seg1 = $this->uri->segment(1);
					$seg2 = $this->uri->segment(2);
					$seg3 = $this->uri->segment(3);
					$user_name = $this->session->userdata('user_name') ?? 'Administrador';
					$user_role = ucfirst(str_replace('-', ' ', $this->session->userdata('user_role') ?? 'Administrador'));
					$user_initial = strtoupper(substr($user_name, 0, 1));
				?>
				<ul class="nav flex-column" role="menubar">
					<li class="nav-item" role="none">
						<a class="nav-link <?= ($seg1 === 'admin' && $seg2 === 'painel') ? 'active' : '' ?>"
						   href="<?= base_url('admin/painel') ?>"
						   role="menuitem"
						   title="Dashboard"
						   <?= ($seg1 === 'admin' && $seg2 === 'painel') ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-grid-1x2" aria-hidden="true"></i>
							<span class="nav-link-label">Dashboard</span>
						</a>
					</li>

					<li class="nav-item nav-section" role="none">
						<span class="nav-section-title">Gestão Acadêmica</span>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'usuarios' ? 'active' : '' ?>"
						   href="<?= base_url('admin/usuarios') ?>"
						   role="menuitem"
						   title="Usuários"
						   <?= $seg2 === 'usuarios' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-people" aria-hidden="true"></i>
							<span class="nav-link-label">Usuários</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'cursos' ? 'active' : '' ?>"
						   href="<?= base_url('admin/cursos') ?>"
						   role="menuitem"
						   title="Cursos"
						   <?= $seg2 === 'cursos' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-journal-bookmark" aria-hidden="true"></i>
							<span class="nav-link-label">Cursos</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'categorias' ? 'active' : '' ?>"
						   href="<?= base_url('admin/categorias') ?>"
						   role="menuitem"
						   title="Categorias"
						   <?= $seg2 === 'categorias' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-tags" aria-hidden="true"></i>
							<span class="nav-link-label">Categorias</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'turmas' ? 'active' : '' ?>"
						   href="<?= base_url('admin/turmas') ?>"
						   role="menuitem"
						   title="Turmas"
						   <?= $seg2 === 'turmas' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-collection" aria-hidden="true"></i>
							<span class="nav-link-label">Turmas</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'avaliacoes' ? 'active' : '' ?>"
						   href="<?= base_url('admin/avaliacoes') ?>"
						   role="menuitem"
						   title="Avaliações"
						   <?= $seg2 === 'avaliacoes' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-patch-check" aria-hidden="true"></i>
							<span class="nav-link-label">Avaliações</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= ($seg2 === 'avisos' && $this->uri->segment(3) !== 'recebidos') ? 'active' : '' ?>"
						   href="<?= base_url('admin/avisos') ?>"
						   role="menuitem"
						   title="Mural de Avisos"
						   <?= ($seg2 === 'avisos' && $this->uri->segment(3) !== 'recebidos') ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-megaphone" aria-hidden="true"></i>
							<span class="nav-link-label">Mural de Avisos</span>
						</a>
					</li>

					<li class="nav-item nav-section" role="none">
						<span class="nav-section-title">Controladoria & Financeiro</span>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= ($seg2 === 'relatorios' && $seg3 === 'academicos') ? 'active' : '' ?>"
						   href="<?= base_url('admin/relatorios/academicos') ?>"
						   role="menuitem"
						   title="Relatórios Acadêmicos"
						   <?= ($seg2 === 'relatorios' && $seg3 === 'academicos') ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-graph-up" aria-hidden="true"></i>
							<span class="nav-link-label">Relatórios Acadêmicos</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= ($seg2 === 'relatorios' && $seg3 === 'financeiros') ? 'active' : '' ?>"
						   href="<?= base_url('admin/relatorios/financeiros') ?>"
						   role="menuitem"
						   title="Relatórios Financeiros"
						   <?= ($seg2 === 'relatorios' && $seg3 === 'financeiros') ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-currency-dollar" aria-hidden="true"></i>
							<span class="nav-link-label">Relatórios Financeiros</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'centros-de-custo' ? 'active' : '' ?>"
						   href="<?= base_url('admin/centros-de-custo') ?>"
						   role="menuitem"
						   title="Centros de Custo"
						   <?= $seg2 === 'centros-de-custo' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-diagram-3" aria-hidden="true"></i>
							<span class="nav-link-label">Centros de Custo</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'configuracoes-pagamento' ? 'active' : '' ?>"
						   href="<?= base_url('admin/configuracoes-pagamento') ?>"
						   role="menuitem"
						   title="Provedores de Pagamento"
						   <?= $seg2 === 'configuracoes-pagamento' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
							<span class="nav-link-label">Provedores de Pagamento</span>
						</a>
					</li>

					<li class="nav-item nav-section" role="none">
						<span class="nav-section-title">Governança & Externo</span>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'perfis' ? 'active' : '' ?>"
						   href="<?= base_url('admin/perfis') ?>"
						   role="menuitem"
						   title="Perfis e Permissões"
						   <?= $seg2 === 'perfis' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-shield-check" aria-hidden="true"></i>
							<span class="nav-link-label">Perfis e Permissões</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg2 === 'configuracoes-autenticacao' ? 'active' : '' ?>"
						   href="<?= base_url('admin/configuracoes-autenticacao') ?>"
						   role="menuitem"
						   title="Autenticação & SSO"
						   <?= $seg2 === 'configuracoes-autenticacao' ? 'aria-current="page"' : '' ?>>
							<i class="bi bi-shield-lock" aria-hidden="true"></i>
							<span class="nav-link-label">Autenticação & SSO</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= $seg1 === 'cursos' ? 'active' : '' ?>"
						   href="<?= base_url('cursos') ?>"
						   role="menuitem"
						   title="Catálogo Público">
							<i class="bi bi-shop" aria-hidden="true"></i>
							<span class="nav-link-label">Catálogo Público</span>
						</a>
					</li>
					<li class="nav-item" role="none">
						<a class="nav-link <?= ($seg2 === 'painel' && $seg1 === 'aluno') ? 'active' : '' ?>"
						   href="<?= base_url('aluno/painel') ?>"
						   role="menuitem"
						   title="Visão do Aluno">
							<i class="bi bi-mortarboard" aria-hidden="true"></i>
							<span class="nav-link-label">Visão do Aluno</span>
						</a>
					</li>
				</ul>
			</div>

			<div class="sidebar-footer">
				<div class="user-info">
					<div class="avatar" aria-hidden="true">
						<?= html_escape($user_initial) ?>
					</div>
					<div class="details">
						<span class="name"><?= html_escape($user_name) ?></span>
						<span class="role"><?= html_escape($user_role) ?></span>
					</div>
				</div>
				<a href="<?= base_url('sair') ?>" class="logout-btn" title="Sair da conta" aria-label="Sair da conta">
					<i class="bi bi-box-arrow-right" aria-hidden="true"></i>
				</a>
			</div>
		</aside>

		<!-- Main Content -->
		<main class="admin-main" id="main-content">
			<!-- Topbar -->
			<header class="admin-header" role="banner">
				<div class="d-flex align-items-center gap-3 flex-1 min-w-0">
					<button class="btn btn-link btn-toggle-sidebar d-md-none p-0"
					        id="btn-toggle-sidebar"
					        aria-label="Abrir menu de navegação"
					        aria-expanded="false"
					        aria-controls="admin-sidebar"
					        style="color: var(--edu-text-muted);">
						<i class="bi bi-list fs-4" aria-hidden="true"></i>
					</button>
					<button class="btn-collapse-sidebar d-none d-md-inline-flex"
					        type="button"
					        id="btn-collapse-sidebar"
					        aria-label="Recolher ou expandir menu lateral"
					        aria-expanded="true"
					        aria-controls="admin-sidebar"
					        title="Recolher menu">
						<i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
					</button>
					<nav class="header-breadcrumb d-none d-sm-flex align-items-center gap-2" aria-label="Localização atual">
						<a href="<?= base_url('admin/painel') ?>" class="text-decoration-none d-inline-flex align-items-center gap-1" style="color: var(--edu-text-muted);">
							<i class="bi bi-house-door" aria-hidden="true"></i>
							<span>Administração</span>
						</a>
						<i class="bi bi-chevron-right" style="font-size: 0.7rem; color: var(--edu-text-muted);" aria-hidden="true"></i>
						<span class="fw-medium text-truncate" style="color: var(--edu-text-heading);"><?= html_escape($title ?? 'Painel') ?></span>
					</nav>
				</div>

				<?php
				$unread_announcements_count = isset($unread_announcements_count)
					? (int) $unread_announcements_count
					: 0;
				?>
				<div class="header-actions">
					<a href="<?= base_url('admin/avisos/recebidos') ?>"
					   class="admin-topbar-icon-btn position-relative"
					   title="Notificações Recebidas"
					   aria-label="Notificações Recebidas">
						<i class="bi bi-bell" aria-hidden="true"></i>
						<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill <?= $unread_announcements_count > 0 ? '' : 'd-none' ?>"
						      data-unread-badge="nav"
						      style="background-color: var(--edu-danger); color: var(--edu-text-inverted); font-size: 0.65rem;">
							<?= $unread_announcements_count > 99 ? '99+' : $unread_announcements_count ?>
						</span>
					</a>
					<a href="<?= base_url('cursos') ?>"
					   class="admin-topbar-icon-btn"
					   target="_blank"
					   rel="noopener"
					   title="Abrir Catálogo Público"
					   aria-label="Abrir Catálogo Público">
						<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
					</a>

					<!-- Theme Toggler -->
					<button class="btn btn-link p-0" id="theme-toggle" aria-label="Alternar entre tema claro e escuro" title="Alternar Tema">
						<i class="bi bi-moon-stars fs-5" aria-hidden="true"></i>
					</button>

					<span class="admin-topbar-divider d-none d-sm-inline-block" aria-hidden="true"></span>

					<!-- User Context Dropdown -->
					<div class="dropdown">
						<button class="btn admin-topbar-user-btn dropdown-toggle"
						        type="button"
						        id="topbar-user-menu"
						        data-bs-toggle="dropdown"
						        aria-expanded="false"
						        aria-label="Menu do usuário">
							<span class="admin-topbar-avatar" aria-hidden="true"><?= html_escape($user_initial) ?></span>
							<span class="admin-topbar-user-meta d-none d-md-flex">
								<span class="admin-topbar-user-name"><?= html_escape($user_name) ?></span>
								<span class="admin-topbar-user-role"><?= html_escape($user_role) ?></span>
							</span>
						</button>
						<ul class="dropdown-menu dropdown-menu-end admin-topbar-dropdown" aria-labelledby="topbar-user-menu">
							<li class="px-2 py-1">
								<div class="fw-semibold small" style="color: var(--edu-text-heading);"><?= html_escape($user_name) ?></div>
								<div class="small" style="color: var(--edu-text-muted);"><?= html_escape($user_role) ?></div>
							</li>
							<?php
								$session_roles = (array) ($this->session->userdata('user_roles') ?? []);
								$active_role_slug = (string) ($this->session->userdata('user_role') ?? '');
							?>
							<?php if (count($session_roles) > 1): ?>
								<li><hr class="dropdown-divider"></li>
								<li class="px-2 py-1">
									<span class="small fw-semibold text-uppercase" style="color: var(--edu-text-muted); font-size: 0.6875rem;">Alternar Perfil</span>
								</li>
								<?php foreach ($session_roles as $role_option): ?>
									<?php if (($role_option['slug'] ?? '') !== $active_role_slug): ?>
										<li>
											<?= form_open('entrar/trocar-perfil', ['class' => 'm-0']) ?>
												<input type="hidden" name="role_slug" value="<?= html_escape($role_option['slug'] ?? '') ?>">
												<button type="submit" class="dropdown-item w-100 text-start border-0 bg-transparent">
													<i class="bi bi-arrow-left-right" aria-hidden="true"></i>
													<span><?= html_escape($role_option['name'] ?? $role_option['slug'] ?? '') ?></span>
												</button>
											<?= form_close() ?>
										</li>
									<?php endif; ?>
								<?php endforeach; ?>
							<?php endif; ?>
							<li><hr class="dropdown-divider"></li>
							<li>
								<a class="dropdown-item" href="<?= base_url('aluno/painel') ?>">
									<i class="bi bi-mortarboard" aria-hidden="true"></i> Visão do Aluno
								</a>
							</li>
							<li>
								<a class="dropdown-item text-danger" href="<?= base_url('sair') ?>">
									<i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sair da conta
								</a>
							</li>
						</ul>
					</div>
				</div>
			</header>

			<!-- Dynamic Content -->
			<div class="admin-content">
				<?php if (isset($page_name)) { $this->load->view($page_name); } ?>
			</div>
		</main>
	</div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="<?= base_url('public/assets/js/bootstrap.bundle.min.js') ?>"></script>
	<script src="//cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
	<script src="//cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
	<script src="<?= base_url('public/assets/js/http.js?v=' . (file_exists(FCPATH . 'public/assets/js/http.js') ? filemtime(FCPATH . 'public/assets/js/http.js') : '1')) ?>"></script>
	<script src="<?= base_url('public/assets/js/admin/layout.js?v=' . (file_exists(FCPATH . 'public/assets/js/admin/layout.js') ? filemtime(FCPATH . 'public/assets/js/admin/layout.js') : '1')) ?>"></script>
	<script src="<?= base_url('public/assets/js/quill.js?v=' . (file_exists(FCPATH . 'public/assets/js/quill.js') ? filemtime(FCPATH . 'public/assets/js/quill.js') : '1')) ?>"></script>
	<script src="<?= base_url('public/assets/js/components/rich-editor.js?v=' . (file_exists(FCPATH . 'public/assets/js/components/rich-editor.js') ? filemtime(FCPATH . 'public/assets/js/components/rich-editor.js') : '1')) ?>"></script>
	<script src="<?= base_url('public/assets/js/components/tag-input.js?v=' . (file_exists(FCPATH . 'public/assets/js/components/tag-input.js') ? filemtime(FCPATH . 'public/assets/js/components/tag-input.js') : '1')) ?>"></script>

	<!-- Page-Specific Scripts -->
	<?php if (!empty($page_js)): ?>
		<?php foreach ((array) $page_js as $js_file): ?>
			<script src="<?= base_url('public/assets/js/pages/' . $js_file . '?v=' . (file_exists(FCPATH . 'public/assets/js/pages/' . $js_file) ? filemtime(FCPATH . 'public/assets/js/pages/' . $js_file) : '1')) ?>"></script>
		<?php endforeach; ?>
	<?php endif; ?>
</body>
</html>
