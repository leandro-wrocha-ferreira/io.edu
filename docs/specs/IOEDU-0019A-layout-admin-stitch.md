TICKET: IOEDU-0019
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0013, IOEDU-0018

# IOEDU-0019A — Atualização Estrutural do Layout Master Administrativo e Telas Stitch

## 1. Resumo e Escopo

- **Objetivo:** Modernizar a estrutura HTML/CSS da área administrativa (`application/views/layout/admin.php`, `application/views/admin/dashboard.php` e views administrativas existentes) seguindo o wireframe, a hierarquia visual e a experiência de usuário (UX) do projeto Stitch `io.edu — Modern LMS Administrative Hub` (`projects/13231994778025824568`).
- **Referências:** [IOEDU-0019.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0019.md), `.agents/skills/ci3-ui/SKILL.md`.

### Dentro do Escopo
- Reestruturação da Sidebar (agrupamentos lógicos e colapso responsivo), Topbar (breadcrumbs contextuais, ações rápidas, menu do usuário) e Page Header em `application/views/layout/admin.php`.
- Reorganização do grid e cards de métricas do Dashboard Principal (`application/views/admin/dashboard.php`) conforme o *Painel Operacional Executivo*.
- Adequação estrutural das views administrativas já implementadas (Cursos, Estrutura Curricular, Usuários, Perfis, Categorias, Centros de Custo, Configurações de Pagamento, Relatórios) aos padrões de layout do Stitch usando exclusivamente os tokens `--edu-*` e componentes `.edu-*`.

### Fora do Escopo
- Alteração ou criação de novas paletas de cores (as cores dos mockups do Stitch, inclusive discrepâncias Light/Dark, NÃO devem ser replicadas).
- Implementação de backend ou novas regras de negócio para `admin/cursos/(:num)/importar` e `admin/cursos/(:num)/analytics`.
- Fluxo de autenticação multi-perfil (`IOEDU-0019B`), backend/CRUD real de Turmas (`IOEDU-0019C`) e Grade/Quiz (`IOEDU-0019D`), que possuem specs dedicadas.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Fidelidade Exclusiva de Estrutura e UX):** Migrar apenas disposição espacial, hierarquia de informação, cards, tabelas e navegação. Todas as cores, bordas, sombras e tipografia devem consumir `public/assets/css/shared/tokens.css` (`--edu-*`).
- **RN-02 (Light Mode e Dark Mode Uniformes):** Todas as telas atualizadas devem funcionar de maneira idêntica nos dois temas via `public/assets/js/theme.js` sem overrides hardcoded de tema.
- **RN-03 (Animações Padrão):** Todas as views de página devem manter `animate-fade-up` no `.page-header` e `animate-fade-up animate-delay-1` nos contêineres principais de cards, formulários e tabelas.
- **RN-04 (Preservação de Segurança XSS):** Toda saída dinâmica nas views deve continuar escapada com `html_escape()`.
- **RN-05 (Preservação de Decisões Recentes do Projeto):**
  - Cursos sem campo `slug` (`course-slug`), `Courses::detail()` desabilitado e abas contextuais (`Visão Geral` + `Estrutura Curricular`) exibidas apenas em modo de edição (`!empty($course)`).
  - Categorias sem campo `slug`, mantendo rotas separadas de `admin/categorias` e `admin/centros-de-custo` com navegação por abas entre si.
  - Configurações de pagamento sem campo `description` (`config-description`).
  - RBAC consolidado sob `admin` (sem referências a `admin-master`).
- **Caso de Borda 01:** Sidebar colapsada em viewports mobile/tablet deve fechar ao clicar no `#sidebar-backdrop` ou pressionar `Escape`, mantendo atributos ARIA (`aria-expanded`, `aria-current="page"`).

---

## 3. Banco de Dados

Não aplicável. Esta frente atua exclusivamente na camada de apresentação (views, CSS e JS de interface).

---

## 4. Camada de Domínio

Não aplicável. Nenhuma entidade, value object ou contrato de repositório é alterado nesta frente.

---

## 5. Camada de Aplicação

Não aplicável para novas regras de negócio. As views continuam consumindo os dados já fornecidos pelos controllers e use cases existentes.

---

## 6. Camada de Infraestrutura

Não aplicável. Nenhum model, DTO ou mapper é criado ou modificado nesta frente.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - Mantidas as rotas existentes (`admin/painel`, `admin/cursos`, `admin/usuarios`, `admin/perfis`, `admin/categorias`, `admin/centros-de-custo`, `admin/configuracoes-pagamento`, `admin/relatorios/academicos`, `admin/relatorios/financeiros`).
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - Mantido o mapeamento atual em `application/hooks/Middleware.php`; links da sidebar respeitam visibilidade por perfil/permissão.
- **Controllers (`application/controllers/admin/`):**
  - `Dashboard.php`, `Courses.php`, `Users.php`, `Roles.php`, `Categories.php`, `Cost_centers.php`, `Payment_configurations.php`, `Reports.php` — sem alteração de fluxo ou assinatura; apenas revisão pontual de variáveis de breadcrumb se necessário.
- **Views & UI (`application/views/`):**
  - `application/views/layout/admin.php` (Sidebar colapsável com agrupamentos lógicos, Topbar com breadcrumbs e dropdown do usuário).
  - `application/views/admin/dashboard.php` (Painel Operacional Executivo).
  - `application/views/admin/courses/*.php`, `application/views/admin/users/*.php`, `application/views/admin/roles/*.php`, `application/views/admin/categories/*.php`, `application/views/admin/cost_centers/*.php`, `application/views/admin/payment_configurations/*.php`, `application/views/admin/reports/*.php`.
- **CSS & JavaScript (`public/assets/`):**
  - `public/assets/css/admin.css`, `public/assets/css/admin/components/sidebar.css`, `public/assets/css/admin/components/page-header.css`, `public/assets/css/admin/components/dashboard.css`, `public/assets/css/admin/components/datatable.css`.
  - `public/assets/js/admin.js` (estado de colapso da sidebar persistido em `localStorage`, acessível via teclado).
- **Mapa de Telas Stitch (Escopo desta Frente):**
  - *Diretriz obrigatória:* migrar apenas estrutura/layout/UX mantendo 100% os tokens `--edu-*` existentes.

| ID da Tela no Stitch | Nome da Tela | Rota / View no LMS |
| :--- | :--- | :--- |
| `acd2b1494b894a2481b49532f935e0e3` | Painel Operacional Executivo | `admin/painel` (`admin/dashboard.php`) |
| `f61635d23d9e4d1982dbfff592a89466` | Catálogo e Gestão de Cursos | `admin/cursos` (`admin/courses/index.php`) |
| `9ddc330c8c3043cc8d76bb23da6f3132` | Cadastro e Edição de Curso | `admin/cursos/novo` (`admin/courses/form.php`) |
| `48308a1baffe43a589c0b1480bcc3532` | Estrutura Curricular | `admin/cursos/(:num)/conteudo` (`admin/courses/content.php`) |
| `10b52e759b0b4ae69a216cf10bed511d` | Gestão de Usuários | `admin/usuarios` (`admin/users/index.php`) |
| `866d66b59b294c81930961600fa07cd7` | Perfis de Acesso & Permissões RBAC | `admin/perfis` (`admin/roles/index.php`) |
| `0e7cd3a7d02a4e199756e32ec9ece97e` | Gestão de Categorias e Centros de Custo | `admin/categorias` e `admin/centros-de-custo` |
| `a3f14df63eea4fc68a0ace826210bb55` | Configurações de Gateway Asaas | `admin/configuracoes-pagamento` |
| `49d3d19bf2174c789a354e82950076d4` | Relatórios e Indicadores Financeiros | `admin/relatorios/financeiros` |
| `be52a1b4f379486e8e4be14c9f033e6a` | Relatórios Acadêmicos e Prevenção de Evasão | `admin/relatorios/academicos` |

---

## 8. Plano de Testes e Verificação

- **Testes de Feature (`tests/feature/`):**
  - Executar a suíte de rotas administrativas existente para garantir que nenhuma alteração de view ou layout quebre renderização, status HTTP 200 ou elementos esperados no DOM.
- **Verificação Visual e Acessibilidade:**
  - Validar Light Mode e Dark Mode em todas as views listadas, além de responsividade (desktop, tablet, mobile) e navegação por teclado na sidebar/topbar.
- **Comandos de Verificação Obrigatórios (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app php .agents/scripts/verify-rbac-routes.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 9. Ordem de Implementação e Critérios de Aceite

### Ordem de Implementação
1. Atualizar `application/views/layout/admin.php` e componentes CSS/JS da shell (`sidebar.css`, `page-header.css`, `admin.css`, `admin.js`).
2. Atualizar `application/views/admin/dashboard.php` e `dashboard.css`.
3. Migrar estruturalmente as views de Cursos, Usuários, Perfis, Categorias, Centros de Custo, Pagamentos e Relatórios.
4. Validar Light/Dark mode, responsividade e rodar os testes e scripts em `.agents/scripts/`.

### Critérios de Aceite
- [x] Layout master (`admin.php`) atualizado com sidebar colapsável agrupada, breadcrumbs e menu de usuário na topbar.
- [x] Dashboard e telas administrativas listadas reproduzem a estrutura do Stitch usando 100% os tokens `--edu-*` (Light/Dark mode íntegros).
- [x] Classes `animate-fade-up` e `animate-fade-up animate-delay-1` aplicadas em todas as páginas modificadas.
- [x] Scripts em `.agents/scripts/` e suíte `vendor/bin/phpunit` passando sem regressões.
