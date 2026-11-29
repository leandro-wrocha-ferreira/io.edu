TICKET: IOEDU-0019
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0019A

# IOEDU-0019B — Autenticação Multi-Perfil e Seleção de Contexto (IOEDU-0009)

## 1. Resumo e Escopo

- **Objetivo:** Permitir que usuários possuam múltiplos papéis (`user_roles`), bloquear o login de usuários sem nenhum papel atribuído com mensagem padrão de credenciais inválidas, autenticar diretamente usuários com apenas 1 papel, exibir tela intermediária de seleção de perfil para usuários com 2 ou mais papéis e oferecer alternador de contexto na topbar sem necessidade de logout.
- **Referências:** [IOEDU-0019.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0019.md), [IOEDU-0009.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0009.md).

### Dentro do Escopo
- Suporte a múltiplos papéis na entidade `User` e carregamento completo de papéis em `User_model`.
- Bloqueio no `AuthenticateUserUseCase` quando o usuário não possuir nenhum papel atribuído (lançando `UnauthorizedException("Invalid credentials")`).
- Fluxo `auth/select_role` (`entrar/selecionar-perfil`) com tela intermediária para escolha de contexto.
- Fluxo de troca de contexto autenticado (`entrar/trocar-perfil`) e dropdown na topbar do painel.

### Fora do Escopo
- Criação de novos papéis de negócio além dos existentes/configurados em RBAC (apenas consumo dinâmico dos papéis vinculados em `user_roles`).
- Alterações em recuperação de senha ou cadastro público de alunos.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Bloqueio sem Perfil):** Usuário válido e ativo, porém sem registros em `user_roles`, NÃO pode autenticar e deve receber `UnauthorizedException("Invalid credentials")` para não expor estado interno da conta.
- **RN-02 (Perfil Único — Login Direto):** Se o usuário autenticado possuir exatamente 1 papel, a sessão é ativada imediatamente com esse papel e o usuário é redirecionado para a área correspondente (`admin/painel` para `admin` ou papéis administrativos; `aluno/painel` para `student`).
- **RN-03 (Múltiplos Perfis — Seleção de Contexto):** Se o usuário possuir 2 ou mais papéis, o login cria uma sessão pendente (`pending_role_selection = true`, `pending_user_id`, sem `logged_in = true`) e redireciona para `entrar/selecionar-perfil`.
- **RN-04 (Validação de Propriedade do Papel):** Ao selecionar ou alternar de perfil, o sistema deve validar no banco que o papel escolhido pertence ao usuário autenticado e está ativo; caso contrário, lançar `ForbiddenException("Access forbidden")`.
- **RN-05 (Alternância de Contexto Logado):** Usuário já autenticado com múltiplos papéis pode alternar o perfil ativo via `entrar/trocar-perfil` sem precisar informar senha novamente.
- **Caso de Borda 01:** Acesso direto a `entrar/selecionar-perfil` sem `pending_user_id` nem sessão ativa deve redirecionar para `entrar`.
- **Caso de Borda 02:** Usuário com sessão pendente tentando acessar rotas protegidas (`admin/*` ou `aluno/*`) deve ser barrado pelo `Middleware` por não possuir `logged_in = true`.

---

## 3. Banco de Dados

Não aplicável. A tabela pivô `user_roles` (`user_id`, `role_id`) já existe na base (`20260725000001_create_user_roles.php`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\identity` (`application/domain/identity/`).

- **Entities:**
  - `application/domain/identity/User.php` — adicionar suporte a lista de papéis (`array $roles = []`, `get_roles(): array`, `has_multiple_roles(): bool`, `has_role(string $role_slug): bool`), mantendo compatibilidade com `get_role()` para o papel primário/ativo.
- **Value Objects:**
  - Sem novos Value Objects obrigatórios; reutilizar `Email` e `Password`.
- **Constants / Enums:**
  - `application/domain/identity/constants/RoleSlug.php` — manter `ADMIN` e `STUDENT`.
- **Exceções Semânticas & Traduções:**
  - Reutilizar frases já existentes em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `UnauthorizedException("Invalid credentials")`
    - `ForbiddenException("Access forbidden")`
    - `NotFoundException("User not found")`
- **Repository Interfaces:**
  - `application/domain/identity/repositories/UserRepositoryInterface.php` — garantir método/contrato para retornar `User` hidratado com todos os seus papéis (`roles`).

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\identity` (`application/usecases/identity/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `AuthenticateUserUseCase` | `UserRepositoryInterface` | Valida e-mail, status não deletado/ativo, senha e garante que `count($user->get_roles()) >= 1` | `UnauthorizedException` (`"Invalid credentials"`), `ForbiddenException` (`"Invalid credentials"`) |
| `SelectUserRoleUseCase` | `UserRepositoryInterface` | Valida que o usuário existe, está ativo e possui o `$role_slug` informado, retornando o `User` e o contexto selecionado | `NotFoundException` (`"User not found"`), `ForbiddenException` (`"Access forbidden"`) |
| `ListUserRolesUseCase` | `UserRepositoryInterface` | Retorna os papéis disponíveis do usuário para exibição na tela de seleção ou dropdown da topbar | `NotFoundException` (`"User not found"`) |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/User_model.php` — atualizar `find_by_id()` e `find_by_email()` para carregar todos os papéis vinculados em `user_roles` (em vez de um único `row_array()` limitado a 1 papel) e hidratar `User` com todos os slugs/nomes de papéis.
- **Database DTOs:**
  - `application/models/dtos/UserDatabase.php` — suportar array de papéis (`roles`).
- **Mappers:**
  - `application/models/mappers/UserMapper.php` — mapear `roles` do DTO para a entidade `User`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após alterações em classes mapeadas.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `entrar/selecionar-perfil` → `auth/select_role`
  - `entrar/trocar-perfil` → `auth/switch_role`
- **Permissões RBAC (`Middleware.php`):**
  - Adicionar `entrar/selecionar-perfil` nas rotas públicas do `Middleware` (acesso controlado por `pending_user_id` na sessão).
  - `entrar/trocar-perfil` exige usuário autenticado (`logged_in === true`).
- **Controllers (`application/controllers/Auth.php`):**
  - `Auth::login()`: delega a `AuthenticateUserUseCase` (removendo o `throw new AppException('User has no role')` do controller). Se 1 papel → ativa sessão e redireciona; se >1 papel → grava sessão pendente e redireciona para `entrar/selecionar-perfil`.
  - `Auth::select_role()`: GET exibe cards de perfis via `ListUserRolesUseCase`; POST valida `$this->form_validation->run() === TRUE`, executa `SelectUserRoleUseCase`, consolida a sessão e redireciona para o painel do papel selecionado.
  - `Auth::switch_role()`: POST valida papel via `SelectUserRoleUseCase` para o `user_id` da sessão atual, atualiza `user_role` e `is_admin` na sessão e redireciona para o novo painel.
- **Views & UI (`application/views/`):**
  - `application/views/auth/select_role.php` — cards de seleção de perfil usando `.edu-*`, tokens `--edu-*` e `animate-fade-up` / `animate-fade-up animate-delay-1`.
  - `application/views/layout/admin.php` (e `student.php`) — adicionar alternador de contexto no dropdown do usuário quando o usuário possuir múltiplos papéis.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - Atualizar `tests/unit/usecases/identity/AuthenticateUserUseCaseTest.php` (cobrir usuário sem papel lançando `UnauthorizedException`).
  - Criar `tests/unit/usecases/identity/SelectUserRoleUseCaseTest.php`.
  - Criar `tests/unit/usecases/identity/ListUserRolesUseCaseTest.php`.
  - Atualizar `tests/unit/domain/identity/UserTest.php` e `tests/unit/models/mappers/UserMapperTest.php`.
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - Atualizar `MockUserRepository.php` para suportar múltiplos papéis por usuário.
- **Testes de Feature (`tests/feature/`):**
  - Cobrir `entrar` (sem papel, 1 papel, múltiplos papéis), `entrar/selecionar-perfil` e `entrar/trocar-perfil`.
- **Comandos de Verificação Obrigatórios (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-usecase-tests.php
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app php .agents/scripts/verify-rbac-routes.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 9. Ordem de Implementação e Critérios de Aceite

### Ordem de Implementação
1. Atualizar entidade `User`, `UserDatabase`, `UserMapper` e `User_model` para múltiplos papéis (+ `composer dump-autoload`).
2. Atualizar `AuthenticateUserUseCase` e criar `SelectUserRoleUseCase` e `ListUserRolesUseCase` + testes unitários 1:1.
3. Atualizar `Auth.php`, `Middleware.php`, `routes.php` e criar `application/views/auth/select_role.php`.
4. Adicionar alternador de contexto no dropdown do usuário na topbar e criar feature tests.
5. Executar scripts de verificação e suíte PHPUnit completa.

### Critérios de Aceite
- [x] Usuário sem papel é bloqueado no login com mensagem padrão `"Invalid credentials"`.
- [x] Usuário com 1 papel autentica diretamente para o painel correspondente.
- [x] Usuário com múltiplos papéis é direcionado para `entrar/selecionar-perfil` e consegue alternar de contexto na topbar.
- [x] Todos os scripts em `.agents/scripts/` e `vendor/bin/phpunit` passam sem violações.
