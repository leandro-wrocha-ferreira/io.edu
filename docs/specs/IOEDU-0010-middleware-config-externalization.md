TICKET: IOEDU-0010
TIPO: lean
STATUS: APROVADO

# Externalização das Configurações de Rotas e Permissões do Middleware para o Framework CI3

## 1. Problema e Objetivo

- **Contexto / Causa Raiz:** Atualmente, a classe de hook `Middleware` (`application/hooks/Middleware.php`) concentra de forma hardcoded tanto o mapa de permissões RBAC por rota (`$route_permission_map`) quanto a lista de rotas públicas (`$public_routes`). Essa mistura acopla dados de configuração declarativa ao código de execução do hook, dificultando a manutenção, a leitura centralizada das regras de acesso e a extensão por ambiente via mecanismo nativo do CodeIgniter 3.
- **Referências:** [IOEDU-0010.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0010.md), [Middleware.php](file:///home/rocha/my-projects/io.edu/application/hooks/Middleware.php), [hooks.php](file:///home/rocha/my-projects/io.edu/application/config/hooks.php).

### Dentro do Escopo
- Criar o arquivo de configuração nativo do CodeIgniter 3 `application/config/middleware.php` utilizando o padrão `$config[...]`, mantendo `public_routes` e externalizando de forma declarativa as rotas privadas e regras de permissão:
  - `$config['public_routes']`: lista de segmentos primários públicos (`['', 'entrar', 'sair', 'cursos', 'webhooks']`).
  - `$config['full_access_role_ids']`: lista de IDs de perfil com acesso irrestrito a toda a plataforma (área administrativa e área do aluno) — ex.: `[1]` (`role_id === 1` / `RoleSlug::ADMIN`).
  - `$config['authenticated_only_prefixes']`: prefixos de rotas privadas que exigem apenas autenticação (sem validação granular de permissão) — ex.: `['aluno']` (basta estar logado como aluno ou administrador `role_id === 1`).
  - `$config['route_permission_map']`: mapa associativo das rotas privadas administrativas e de como cada `PermissionSlug` (`app\domain\authorization\constants\PermissionSlug`) se atrela a cada rota.
- Refatorar `application/hooks/Middleware.php` mantendo o mesmo nome de classe e arquivo, como classe pura de hook do CI3 (sem namespace, registrada em `application/config/hooks.php` no ponto `post_controller_constructor`), carregando a configuração via `$CI->config->load('middleware', TRUE)` e lendo os itens via `$CI->config->item(..., 'middleware')`.
- Atualizar o script determinístico `.agents/scripts/verify-rbac-routes.php` para ler o mapa de permissões a partir de `application/config/middleware.php` (em vez de extrair a propriedade privada `Middleware::$route_permission_map` via regex).

### Fora do Escopo
- Renomear a classe `Middleware` ou o arquivo `application/config/middleware.php`.
- Alteração na assinatura ou no registro do hook em `application/config/hooks.php`.
- Mudanças na renderização da página `error_403.php`.
- Criação de tabelas de banco de dados ou painel administrativo para edição dinâmica de permissões de rota.
- Alteração nos slugs definidos em `app\domain\authorization\constants\PermissionSlug` ou `app\domain\identity\constants\RoleSlug`.

---

## 2. Análise Técnica e Arquivos Impactados

| Camada | Arquivo | Mudança Prevista |
| :--- | :--- | :--- |
| Config (CI3) | `application/config/middleware.php` | Novo arquivo de configuração CI3 contendo `$config['public_routes']` e `$config['route_permission_map']` com `use app\domain\authorization\constants\PermissionSlug;`. |
| Hooks (CI3) | `application/hooks/Middleware.php` | Remover a propriedade hardcoded `$route_permission_map` e o array inline `$public_routes`; carregar `middleware` via `$CI->config->load('middleware', TRUE)` e ler `$CI->config->item('public_routes', 'middleware')` e `$CI->config->item('route_permission_map', 'middleware')` com fallback seguro para `[]`. |
| Tooling / CI | `.agents/scripts/verify-rbac-routes.php` | Atualizar o parser para extrair `$config['route_permission_map']` de `application/config/middleware.php` (suportando `include`/avaliação segura ou regex sobre o array `$config['route_permission_map']`) e atualizar as mensagens de diagnóstico exibidas ao desenvolvedor. |
| Presentation | `application/controllers/...` | Não aplicável — nenhum controller é alterado; o hook `Middleware` continua operando de forma transparente no `post_controller_constructor`. |
| Domain / UseCase | `application/domain/...`, `application/usecases/...` | Não aplicável — regras de domínio e casos de uso não sofrem alterações; `PermissionSlug` e `RoleSlug` permanecem intactos. |
| Infrastructure | `application/models/...` | Não aplicável — `User_model::has_permission()` continua sendo consultado da mesma forma pelo `Middleware`. |
| Tests | `tests/feature/...` | Nenhuma alteração obrigatória nos feature tests existentes, pois o replacer `tests/feature/support/replacers/core/Hooks.php` e a classe `CI_Config` nativa carregam `application/config/middleware.php` automaticamente durante o ciclo de requisição dos testes. |

### Desenho da Solução (CI3 Config + Classe Pura)

1. **Estrutura de `application/config/middleware.php`:**
   ```php
   <?php
   defined('BASEPATH') OR exit('No direct script access allowed');

   use app\domain\authorization\constants\PermissionSlug;

   $config['public_routes'] = [
   	'',
   	'entrar',
   	'sair',
   	'cursos',
   	'webhooks',
   ];

   $config['full_access_role_ids'] = [
   	1,
   ];

   $config['authenticated_only_prefixes'] = [
   	'aluno',
   ];

   $config['route_permission_map'] = [
   	'admin/painel' => PermissionSlug::DASHBOARD_VIEW,
   	// ... demais rotas privadas administrativas e suas permissões atreladas
   ];
   ```
   - O uso de `$CI->config->load('middleware', TRUE)` (segundo parâmetro `$use_sections = TRUE`) isola todas as chaves dentro da seção `'middleware'` em `CI_Config`, evitando colisões no namespace global `$config` e preservando o suporte nativo do CI3 a overrides por ambiente (`application/config/{ENVIRONMENT}/middleware.php`).

2. **Leitura em `application/hooks/Middleware.php`:**
   - A classe `Middleware` permanece uma classe PHP pura sem namespace em `application/hooks/Middleware.php`, mantendo compatibilidade total com `application/config/hooks.php` e `tests/feature/support/replacers/core/Common.php` (que intercepta `Middleware::_render_403()`).
   - No método `validate()`, após `is_cli()` e `$CI =& get_instance();`:
     - Carregar a configuração com `$CI->config->load('middleware', TRUE);`.
     - Obter `$public_routes = $CI->config->item('public_routes', 'middleware');` garantindo array (`is_array($public_routes) ? $public_routes : []`).
     - Obter `$route_permission_map = $CI->config->item('route_permission_map', 'middleware');` garantindo array (`is_array($route_permission_map) ? $route_permission_map : []`).
   - Alternativamente, `$CI->config->load('middleware', TRUE)` pode ser encapsulado em método privado auxiliar (ex.: `_load_config(CI_Controller $ci_instance): array`) ou lido diretamente em `validate()`, mantendo a simplicidade e legibilidade da classe pura.

---

## 3. Regras de Negócio e Restrições

- **RN-01 (Preservação Integral da Matriz RBAC e Regras de Acesso):** Todas as rotas em `public_routes` e todas as rotas privadas em `route_permission_map` com `PermissionSlug::*` devem ser migradas integralmente para `application/config/middleware.php`. Além disso:
  - Rotas sob prefixos em `authenticated_only_prefixes` (ex.: `aluno/*`): basta o usuário estar autenticado como aluno (`RoleSlug::STUDENT`) para ter acesso, sem validação granular de permissão.
  - Usuário autenticado com perfil em `full_access_role_ids` (`role_id === 1` / `RoleSlug::ADMIN`): possui acesso irrestrito a toda a plataforma (tanto área administrativa quanto área do aluno), sem validação granular de permissão.
- **RN-02 (Classe Pura de Hook CI3):** `Middleware` não deve usar namespace, não deve herdar de controllers/models e não deve ser carregada via `ModelFactory` ou `LibraryFactory`; continua sendo instanciada pelo sistema de hooks do CI3 no evento `post_controller_constructor`.
- **RN-03 (Isolamento por Seção no `CI_Config`):** O carregamento deve usar `$CI->config->load('middleware', TRUE)` para evitar colisão de chaves globais e permitir sobrescrita por ambiente (`testing`, `development`, `production`) caso necessário.
- **RN-04 (Compatibilidade com Ferramental Determinístico):** O script `.agents/scripts/verify-rbac-routes.php` (executado como Check E em `.agents/scripts/check-conventions.sh`) deve continuar validando 100% dos controllers em `application/controllers/admin/` e rotas `admin/*` em `application/config/routes.php` contra o novo arquivo `application/config/middleware.php`.
- **Exceções / Traduções:** Não aplicável — o bloqueio de acesso continua utilizando `_render_403()` com `set_status_header(403)` e `application/views/errors/html/error_403.php`, sem alterações em `exceptions_lang.php`.
- **Restrições Arquiteturais:** Seguir estritamente `GEMINI.md` e `.agents/scripts/check-conventions.sh` tanto em `application/hooks/Middleware.php` quanto em `application/config/middleware.php`: indentação com tabs, chaves `{` na próxima linha para classes/métodos, docblocks obrigatórios em classe e métodos, ausência de alinhamento vertical (`\s{2,}=>`) e ausência de variáveis de uma única letra.

---

## 4. Plano de Testes e Verificação

- **Testes Unitários / Feature Afetados ou Novos:**
  - `tests/feature/admin/` e `tests/feature/student/` — Todos os testes de feature existentes que validam redirecionamento de não autenticados (`302` para `entrar`), acesso liberado para `admin`, acesso granular para perfis customizados e bloqueio `403 Forbidden` para `student` ou perfis sem permissão continuam exercitando `Middleware::validate()` de ponta a ponta.
- **Comandos de Verificação (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-rbac-routes.php
  docker compose exec app php .agents/scripts/verify-usecase-tests.php
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 5. Critérios de Aceite

- [ ] Arquivo `application/config/middleware.php` criado no padrão CI3 (`$config['public_routes']`, `$config['full_access_role_ids']`, `$config['authenticated_only_prefixes']` e `$config['route_permission_map']`), contendo todas as rotas públicas, regras de acesso por área/perfil e permissões RBAC anteriormente em `Middleware.php`.
- [ ] `application/hooks/Middleware.php` refatorado para classe pura de hook sem mapas hardcoded, carregando a configuração via `$CI->config->load('middleware', TRUE)` e `$CI->config->item(..., 'middleware')`.
- [ ] `.agents/scripts/verify-rbac-routes.php` atualizado para ler `application/config/middleware.php` e passando com exit code `0`.
- [ ] `bash .agents/scripts/check-conventions.sh` executado com 0 violações.
- [ ] Suíte completa do PHPUnit (`tests/unit` e `tests/feature`) passando sem regressões.
