TICKET: IOEDU-0024
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Nenhuma

# Cadastro Público de Novo Usuário com Confirmação de Login por E-mail

## 1. Resumo e Escopo

- **Objetivo:** Permitir que novos alunos criem suas contas diretamente pela área pública da plataforma (`/cadastrar`), exigindo confirmação de posse do endereço de e-mail via token seguro com expiração antes de liberar o acesso ao login (`/entrar`), com suporte a reenvio de confirmação (`/reenviar-confirmacao`) e abstração de envio de e-mail (`MailerInterface`) preparada para futura fila assíncrona.
- **Referências:**
  - Ticket: [tickets/IOEDU-0024.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0024.md)
  - Controller de autenticação: `application/controllers/Auth.php`
  - View de login e layout: `application/views/auth/login_form.php`, `application/views/layout/auth.php`
  - Entidade de usuário: `application/domain/identity/User.php`
  - Autenticação: `application/usecases/identity/AuthenticateUserUseCase.php`
  - Rotas e Middleware: `application/config/routes.php`, `application/hooks/Middleware.php`

### Dentro do Escopo
- Adição da coluna `email_verified_at` na tabela `users` (com preenchimento retroativo para usuários já existentes na migration).
- Criação da tabela `user_email_verifications` para armazenamento seguro de tokens de confirmação (`token_hash` SHA-256, `expires_at`, `used_at`).
- Atualização da entidade `User`, `UserDatabase`, `UserMapper`, `User_model` e `CreateUserUseCase` (fluxo administrativo mantém usuário já verificado).
- Criação da entidade `EmailVerificationToken` e contrato `EmailVerificationRepositoryInterface` + `UserEmailVerification_model`.
- Criação da porta `MailerInterface` (`app\domain\identity\ports\MailerInterface`), DTO `EmailMessage` e adaptador inicial `Ci3MailerAdapter` (`app\infrastructure\mail\Ci3MailerAdapter`) com `application/config/email.php`.
- Criação dos Use Cases `RegisterStudentUseCase`, `ConfirmEmailUseCase` e `ResendEmailVerificationUseCase`, além de atualização de `AuthenticateUserUseCase` para exigir e-mail verificado.
- Novas rotas públicas (`cadastrar`, `confirmar-email/(:any)`, `reenviar-confirmacao`), atualização de `Middleware.php`, métodos em `Auth.php` e views em `application/views/auth/`.
- Templates HTML de e-mail de confirmação em `application/views/emails/confirm_email.php`.
- Testes unitários 1:1 para os use cases, mocks compartilhados e feature tests HTTP.

### Fora do Escopo
- Fluxo de recuperação/redefinição de senha ("Esqueceu a senha?").
- Worker/broker de fila assíncrona (Redis, RabbitMQ ou SQS) — nesta demanda o disparo é síncrono via `Ci3MailerAdapter`, mantendo `MailerInterface` pronta para substituição transparente por um adaptador de fila no futuro.
- Login social (OAuth2) ou autenticação em dois fatores (2FA).
- Alteração de e-mail pelo painel do aluno com nova verificação.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Auto-cadastro restrito ao perfil Aluno):** O formulário público em `/cadastrar` cria usuários exclusivamente com o papel `RoleSlug::STUDENT` (`student`). Nenhum parâmetro enviado na requisição pode atribuir outro perfil (como `admin`).
- **RN-02 (Unicidade e normalização de e-mail):** O e-mail informado passa pelo Value Object `Email` (trim e lowercase). Caso já exista registro não deletado em `users` com o mesmo e-mail, `RegisterStudentUseCase` lança `ValidationException("Email is already in use")`.
- **RN-03 (Validação de senha no cadastro):** A senha em `/cadastrar` deve possuir no mínimo 8 caracteres e coincidir com o campo de confirmação (`password_confirm`). O armazenamento utiliza o Value Object `Password` (`PASSWORD_BCRYPT`).
- **RN-04 (Estado inicial de verificação):**
  - Usuários criados via auto-cadastro (`RegisterStudentUseCase`) iniciam com `is_active = true` e `email_verified_at = null`.
  - Usuários criados pelo painel administrativo (`CreateUserUseCase`) iniciam com `email_verified_at` preenchido com a data/hora atual para não quebrar o fluxo administrativo existente.
  - Usuários pré-existentes no banco recebem `email_verified_at = COALESCE(created_at, NOW())` na migration de schema para preservar o acesso imediato.
- **RN-05 (Geração e ciclo de vida do token de confirmação):**
  - Gera-se token aleatório criptograficamente seguro com `bin2hex(random_bytes(32))` (64 caracteres hexadecimais).
  - Apenas o hash `hash('sha256', $plain_token)` é persistido em `user_email_verifications.token_hash`, com validade padrão de 24 horas (`expires_at`).
  - Antes de emitir um novo token para o mesmo usuário, todos os tokens anteriores pendentes (`used_at IS NULL`) desse usuário são invalidados (`used_at = NOW()`).
- **RN-06 (Bloqueio de login antes da confirmação):** Em `AuthenticateUserUseCase::execute()`, após validar senha, status ativo e existência de papéis, verificar `$user->is_email_verified()`. Se `false`, lançar `ForbiddenException("Email address not verified")`. A tela de login exibe link direto para `/reenviar-confirmacao`.
- **RN-07 (Confirmação de e-mail via token):** Ao acessar `GET /confirmar-email/{token}`:
  - Token vazio, malformado ou inexistente na busca por `token_hash` lança `ValidationException("Invalid email verification token")`.
  - Token já utilizado (`used_at !== null`) lança `ValidationException("Email verification token already used")`.
  - Token expirado (`expires_at < now`) lança `ValidationException("Email verification token expired")`.
  - Token válido executa em transação (`TransactionInterface::transactional()`): marca `email_verified_at = now` no `User` e `used_at = now` no token.
- **RN-08 (Reenvio de confirmação sem enumeração de contas e com cooldown):**
  - Em `ResendEmailVerificationUseCase::execute(string $email)`: se não houver usuário para o e-mail, se estiver deletado, inativo ou já verificado (`is_email_verified() === true`), o método retorna silenciosamente sem lançar erro, permitindo resposta neutra ao usuário.
  - Se houver usuário pendente de verificação e o último token válido tiver sido criado há menos de 60 segundos, lançar `ValidationException("Please wait before requesting another verification email")`.
- **RN-09 (Desacoplamento de envio de e-mail):** Os use cases recebem `MailerInterface` via injeção de construtor. A renderização do conteúdo HTML do e-mail ocorre por meio de payload estruturado (`EmailMessage`), permitindo que um futuro adaptador enfileire a mensagem sem alterar os use cases.
- **Caso de Borda 01 (Usuário já autenticado):** Usuários com sessão ativa (`logged_in === true`) que acessarem `/cadastrar` ou `/reenviar-confirmacao` são redirecionados para seu painel (`_redirect_by_role()`).
- **Caso de Borda 02 (Falha de SMTP após persistência):** A criação do usuário, vinculação do papel `student` e emissão do token ocorrem dentro de `TransactionInterface::transactional()`. O disparo via `MailerInterface::send()` ocorre após o commit da transação; em caso de falha do provedor SMTP (`\RuntimeException` do adaptador), o erro é registrado via `LoggerInterface` e o usuário é orientado a utilizar `/reenviar-confirmacao`, sem perder a conta recém-criada.
- **Caso de Borda 03 (Papel `student` ausente na base):** Se o papel `RoleSlug::STUDENT` não existir na tabela `roles`, `RegisterStudentUseCase` lança `NotFoundException("Role not found")` antes de concluir a transação.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261201000001_add_email_verified_at_to_users.php` (`Migration_Add_email_verified_at_to_users`)
    - Adiciona coluna `email_verified_at DATETIME NULL AFTER is_active` e índice em `email_verified_at`.
    - Atualiza registros pré-existentes: `UPDATE users SET email_verified_at = COALESCE(created_at, NOW()) WHERE email_verified_at IS NULL`.
  - `application/migrations/20261201000002_create_user_email_verifications.php` (`Migration_Create_user_email_verifications`)
    - Cria a tabela `user_email_verifications`.
  - `application/migrations/20261201000003_add_user_email_verifications_foreign_keys.php` (`Migration_Add_user_email_verifications_foreign_keys`)
    - Adiciona FK `fk_user_email_verifications_user_id` (`user_id` → `users.id`, `ON DELETE CASCADE ON UPDATE CASCADE`).
- **Tabela(s) e Colunas:**
  - `users` (alteração):
    - `email_verified_at`: `DATETIME NULL` (data/hora da confirmação do e-mail; `NULL` indica pendente).
  - `user_email_verifications` (nova):
    - `id`: `INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY`
    - `user_id`: `INT(10) UNSIGNED NOT NULL`
    - `token_hash`: `CHAR(64) NOT NULL` (hash SHA-256 do token em texto plano)
    - `expires_at`: `DATETIME NOT NULL`
    - `used_at`: `DATETIME NULL`
    - `created_at`: `DATETIME NULL`
    - `updated_at`: `DATETIME NULL`
- **Índices e Constraints:**
  - `users`: índice `idx_users_email_verified_at` em `email_verified_at`.
  - `user_email_verifications`:
    - `PRIMARY KEY (id)`
    - `UNIQUE KEY uq_user_email_verifications_token_hash (token_hash)`
    - `KEY idx_user_email_verifications_user_id (user_id)`
    - `KEY idx_user_email_verifications_expires_at (expires_at)`
    - `CONSTRAINT fk_user_email_verifications_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE`

---

## 4. Camada de Domínio

> Namespace base: `app\domain\identity` (`application/domain/identity/`).

- **Entities:**
  - `application/domain/identity/User.php` — adicionar propriedade `?DateTime $email_verified_at = null`, parâmetro opcional no `User::create()`, métodos `get_email_verified_at(): ?DateTime`, `is_email_verified(): bool` e `mark_email_verified(?DateTime $verified_at = null): void`.
  - `application/domain/identity/EmailVerificationToken.php` — entidade representando o token de confirmação com `create()`, `get_id()`, `get_user_id()`, `get_token_hash()`, `get_expires_at()`, `get_used_at()`, `get_created_at()`, `is_used(): bool`, `is_expired(?DateTime $now = null): bool` e `mark_as_used(?DateTime $used_at = null): void`.
- **Value Objects:**
  - `application/domain/identity/value_objects/EmailMessage.php` — objeto imutável representando a mensagem a ser enviada por `MailerInterface` (`to_email: Email`, `to_name: string`, `subject: string`, `html_body: string`, `text_body: string`), com validação de assunto e corpo não vazios.
  - Reutilização dos Value Objects existentes: `app\domain\identity\value_objects\Email` e `app\domain\identity\value_objects\Password`.
- **Constants / Enums:**
  - Reutilização de `app\domain\identity\constants\RoleSlug` (`RoleSlug::STUDENT`).
- **Exceções Semânticas & Traduções:**
  - Mapear as seguintes frases canônicas em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `ForbiddenException`: `"Email address not verified"` → `"E-mail ainda não confirmado. Verifique sua caixa de entrada ou solicite o reenvio da confirmação."`
    - `ValidationException`: `"Invalid email verification token"` → `"Token de confirmação de e-mail inválido."`
    - `ValidationException`: `"Email verification token already used"` → `"Este link de confirmação já foi utilizado."`
    - `ValidationException`: `"Email verification token expired"` → `"Este link de confirmação expirou. Solicite um novo e-mail de confirmação."`
    - `ValidationException`: `"Please wait before requesting another verification email"` → `"Aguarde alguns instantes antes de solicitar um novo e-mail de confirmação."`
    - `ValidationException`: `"Email subject cannot be empty"` → `"O assunto do e-mail não pode estar vazio."`
    - `ValidationException`: `"Email body cannot be empty"` → `"O conteúdo do e-mail não pode estar vazio."`
- **Repository Interfaces:**
  - `application/domain/identity/repositories/UserRepositoryInterface.php` — mantém contrato atual (já possui `find_by_email()`, `find_by_id()`, `save()`, `sync_user_roles()`).
  - `application/domain/identity/repositories/EmailVerificationRepositoryInterface.php` — métodos:
    - `create(EmailVerificationToken $token): EmailVerificationToken`
    - `find_by_token_hash(string $token_hash): ?EmailVerificationToken`
    - `find_latest_pending_by_user_id(int $user_id): ?EmailVerificationToken`
    - `invalidate_pending_by_user_id(int $user_id, DateTime $used_at): void`
    - `mark_as_used(int $token_id, DateTime $used_at): void`
- **Portas de Saída (`ports/`):**
  - `application/domain/identity/ports/MailerInterface.php` — método `send(EmailMessage $message): void` (contrato desacoplado que permite envio síncrono via SMTP ou enfileiramento futuro em background worker).

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\identity` (`application/usecases/identity/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `RegisterStudentUseCase` | `UserRepositoryInterface`, `RoleRepositoryInterface`, `EmailVerificationRepositoryInterface`, `TransactionInterface`, `MailerInterface` | Normaliza e-mail, valida unicidade, resolve papel `RoleSlug::STUDENT`, persiste `User` (`email_verified_at = null`) + `user_roles` + `EmailVerificationToken` (24h) em transação e dispara e-mail de confirmação com link `{base_url}/confirmar-email/{plain_token}`. | `ValidationException` (`"Email is already in use"`), `NotFoundException` (`"Role not found"`) |
| `ConfirmEmailUseCase` | `UserRepositoryInterface`, `EmailVerificationRepositoryInterface`, `TransactionInterface` | Valida formato do token, calcula SHA-256, busca `EmailVerificationToken`, verifica se não foi usado nem expirado, marca `used_at` e atualiza `User::mark_email_verified()` em transação. | `ValidationException` (`"Invalid email verification token"`, `"Email verification token already used"`, `"Email verification token expired"`), `NotFoundException` (`"User not found"`) |
| `ResendEmailVerificationUseCase` | `UserRepositoryInterface`, `EmailVerificationRepositoryInterface`, `TransactionInterface`, `MailerInterface` | Busca usuário por e-mail; se inexistente, deletado, inativo ou já verificado, retorna silenciosamente. Verifica cooldown de 60s no último token pendente, invalida anteriores, gera novo token e envia e-mail de confirmação. | `ValidationException` (`"Please wait before requesting another verification email"`) |
| `AuthenticateUserUseCase` (atualização) | `UserRepositoryInterface` | Mantém validação de credenciais, status e papéis; adiciona verificação `$user->is_email_verified()` antes de retornar o usuário autenticado. | `UnauthorizedException` (`"Invalid credentials"`), `ForbiddenException` (`"Invalid credentials"`, `"Email address not verified"`) |
| `CreateUserUseCase` (ajuste em `app\usecases\admin`) | `UserRepositoryInterface`, `RoleRepositoryInterface` | Ao criar usuário pelo painel administrativo, chama `$user->mark_email_verified()` antes de persistir para manter criação administrativa já verificada. | `ValidationException` (`"Email is already in use"`) |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`) e `application/infrastructure/mail/` (namespace `app\infrastructure\mail`).

- **Models:**
  - `application/models/User_model.php` — atualiza `find_by_id()`, `find_by_email()`, `create()`, `save()` para persistir e hidratar `email_verified_at` via `UserMapper`.
  - `application/models/UserEmailVerification_model.php` — implementa `EmailVerificationRepositoryInterface` usando Query Builder sobre `user_email_verifications`.
- **Database DTOs:**
  - `application/models/dtos/UserDatabase.php` — adicionar propriedade `public ?DateTime $email_verified_at;` hidratada a partir de `$data['email_verified_at']`.
  - `application/models/dtos/EmailVerificationDatabase.php` — DTO para registros de `user_email_verifications` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`, `updated_at`).
- **Mappers:**
  - `application/models/mappers/UserMapper.php` — atualizar `to_entity()`, `to_database_create()` e `to_database_update()` com o campo `email_verified_at`.
  - `application/models/mappers/EmailVerificationMapper.php` — converter `EmailVerificationDatabase` ↔ `EmailVerificationToken`.
- **Adaptadores e Configuração de E-mail:**
  - `application/config/email.php` — configuração padrão do `CI_Email` lida via variáveis de ambiente (`MAIL_PROTOCOL` default `smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USER`, `MAIL_PASS`, `MAIL_CRYPTO`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `mailtype = 'html'`, `charset = 'utf-8'`, `newline = "\r\n"`).
  - `application/infrastructure/mail/Ci3MailerAdapter.php` — implementa `MailerInterface` encapsulando a library nativa `email` do CI3 (`$CI->load->library('email')`), enviando `EmailMessage` e registrando falhas via `LoggerInterface` sem vazar credenciais.
  - `application/views/emails/confirm_email.php` — template HTML limpo e responsivo para o e-mail de confirmação contendo saudação, botão com URL absoluta (`/confirmar-email/{token}`), link em texto alternativo e aviso de validade de 24 horas.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas em `application/domain/`, `application/usecases/`, `application/models/dtos/`, `application/models/mappers/` e `application/infrastructure/`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `cadastrar` → `auth/register`
  - `confirmar-email/(:any)` → `auth/confirm_email/$1`
  - `reenviar-confirmacao` → `auth/resend_confirmation`
- **Permissões RBAC (`application/hooks/Middleware.php`):**
  - Adicionar `'cadastrar'`, `'confirmar-email'` e `'reenviar-confirmacao'` ao array `$public_routes` em `Middleware::validate()` (acesso público sem autenticação prévia).
- **Controllers (`application/controllers/Auth.php`):**
  - `register()`:
    - Se `$this->session->userdata('logged_in')`, chama `$this->_redirect_by_role()`.
    - Regras de `form_validation`: `name` (`required|trim|min_length[3]|max_length[100]`), `email` (`required|trim|valid_email|max_length[255]`), `password` (`required|min_length[8]|max_length[72]`), `password_confirm` (`required|matches[password]`).
    - Se `$this->form_validation->run() === TRUE`: instancia `RegisterStudentUseCase` via `ModelFactory::make()` / `Ci3TransactionManager` / `Ci3MailerAdapter`, executa passando `base_url('confirmar-email')` como URL base de confirmação, define `flashdata('success', ...)` orientando a verificar o e-mail e redireciona para `entrar`.
    - Renderiza `layout/auth` com `page_name = 'auth/register_form'` ao final em ponto único (sem `try...catch` manual, respeitando tratamento global do `MY_Controller::_remap()`).
  - `confirm_email(string $token = '')`:
    - Instancia `ConfirmEmailUseCase`, executa `$use_case->execute($token)`, define `flashdata('success', 'E-mail confirmado com sucesso! Agora você já pode acessar sua conta.')` e redireciona para `entrar`.
    - Exceções semânticas (`ValidationException` / `NotFoundException`) lançadas pelo use case são tratadas globalmente pelo `MY_Controller::_remap()`, definindo `flashdata('error', ...)` e redirecionando para `entrar` ou exibindo alerta.
  - `resend_confirmation()`:
    - Se `$this->session->userdata('logged_in')`, chama `$this->_redirect_by_role()`.
    - Regra de `form_validation`: `email` (`required|trim|valid_email|max_length[255]`).
    - Se `$this->form_validation->run() === TRUE`: executa `ResendEmailVerificationUseCase`, define `flashdata('success', 'Se o e-mail estiver cadastrado e pendente de confirmação, enviaremos um novo link em instantes.')` e redireciona para `entrar`.
    - Renderiza `layout/auth` com `page_name = 'auth/resend_confirmation_form'` ao final.
- **Views & UI (`application/views/auth/`):**
  - `application/views/auth/register_form.php` — formulário de cadastro com campos Nome Completo, E-mail, Senha, Confirmar Senha, feedback de erros/sucesso com `.edu-alert`, inputs `.edu-form-control`, botão `.edu-btn.edu-btn-primary.edu-btn-lg.w-100`, link para voltar ao login (`/entrar`) e classes `animate-fade-up`.
  - `application/views/auth/resend_confirmation_form.php` — formulário simples de E-mail para solicitar novo link de confirmação, seguindo o mesmo padrão `.edu-*` e `animate-fade-up`.
  - `application/views/auth/login_form.php` — adicionar link discreto abaixo do botão de submit para cadastro (`Ainda não tem conta? Criar conta gratuita` → `/cadastrar`) e link para reenvio de confirmação (`Não recebeu o e-mail de confirmação? Reenviar` → `/reenviar-confirmacao`).
- **JavaScript (`public/assets/js/`):**
  - Não aplicável (formulários HTML padrão com validação server-side via CI3 `form_validation` e atributos HTML5 nativos, seguindo `login_form.php`).
- **Mapa de Telas Stitch:**
  - Não aplicável (telas seguem diretamente o layout split-screen `application/views/layout/auth.php` e componentes `.edu-*` já existentes em `login_form.php`).

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/identity/RegisterStudentUseCaseTest.php` — criação bem-sucedida com papel `student`, `email_verified_at === null`, geração de token hash SHA-256, envio via mock de `MailerInterface`, rejeição de e-mail duplicado (`ValidationException`) e erro quando papel `student` não existe (`NotFoundException`).
  - `tests/unit/usecases/identity/ConfirmEmailUseCaseTest.php` — confirmação válida marcando `email_verified_at` e `used_at`, rejeição de token inválido, rejeição de token já utilizado e rejeição de token expirado.
  - `tests/unit/usecases/identity/ResendEmailVerificationUseCaseTest.php` — reenvio com invalidação de token anterior, retorno silencioso para e-mail inexistente/já verificado/inativo e bloqueio por cooldown de 60 segundos.
  - `tests/unit/usecases/identity/AuthenticateUserUseCaseTest.php` — adicionar caso de teste garantindo `ForbiddenException("Email address not verified")` quando `email_verified_at === null`, mantendo login válido quando verificado.
- **Mocks Compartilhados (`tests/unit/mocks/`):**
  - `tests/unit/mocks/repositories/MockUserRepository.php` — atualizar para suportar `email_verified_at` no DTO/Mapper.
  - `tests/unit/mocks/repositories/MockEmailVerificationRepository.php` — implementar `EmailVerificationRepositoryInterface` em memória.
  - `tests/unit/mocks/ports/MockMailer.php` — implementar `MailerInterface` armazenando mensagens enviadas em memória para asserções unitárias.
- **Testes de Feature (`tests/feature/auth/`):**
  - `tests/feature/auth/RegisterFeatureTest.php`:
    - `GET /cadastrar` retorna HTTP 200 e renderiza o formulário público.
    - `POST /cadastrar` com dados válidos cria usuário `student` não verificado, persiste token em `user_email_verifications` e redireciona para `/entrar`.
    - `POST /cadastrar` com e-mail duplicado ou senhas divergentes retorna erro de validação.
  - `tests/feature/auth/ConfirmEmailFeatureTest.php`:
    - `GET /confirmar-email/{token}` válido ativa `email_verified_at`, invalida token e redireciona para `/entrar`.
    - `GET /confirmar-email/{token}` inválido ou expirado redireciona/exibe erro sem confirmar o usuário.
  - `tests/feature/auth/ResendConfirmationFeatureTest.php`:
    - `GET /reenviar-confirmacao` retorna HTTP 200.
    - `POST /reenviar-confirmacao` emite novo token para conta pendente e retorna resposta neutra para e-mail inexistente.
  - `tests/feature/auth/LoginFeatureTest.php` — adicionar cenário verificando bloqueio de login para conta com `email_verified_at = null`.
- **Comandos de Verificação Obrigatórios (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-usecase-tests.php
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app php .agents/scripts/verify-rbac-routes.php
  docker compose exec app php .agents/scripts/verify-block-types.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 9. Ordem de Implementação e Critérios de Aceite

### Ordem de Implementação
1. Migrations (`add_email_verified_at_to_users`, `create_user_email_verifications`, `add_user_email_verifications_foreign_keys`).
2. Camada de Domínio (`User`, `EmailVerificationToken`, `EmailMessage`, `EmailVerificationRepositoryInterface`, `MailerInterface`, `exceptions_lang.php`).
3. Camada de Infraestrutura (`UserDatabase`, `UserMapper`, `User_model`, `EmailVerificationDatabase`, `EmailVerificationMapper`, `UserEmailVerification_model`, `application/config/email.php`, `Ci3MailerAdapter`, view `emails/confirm_email.php` + `composer dump-autoload`).
4. Camada de Aplicação (`RegisterStudentUseCase`, `ConfirmEmailUseCase`, `ResendEmailVerificationUseCase`, `AuthenticateUserUseCase`, `CreateUserUseCase` + Mocks + Testes Unitários 1:1).
5. Camada de Apresentação (`routes.php`, `Middleware.php`, `Auth.php`, `register_form.php`, `resend_confirmation_form.php`, `login_form.php` + Feature Tests).
6. Auditoria final com scripts de verificação em `.agents/scripts/` e suíte PHPUnit completa.

### Critérios de Aceite
- [x] Visitante consegue acessar `/cadastrar`, criar conta de aluno (`RoleSlug::STUDENT`) e receber e-mail com token de confirmação de 24 horas.
- [x] Login em `/entrar` é bloqueado com mensagem clara enquanto `email_verified_at` for `NULL`, sem quebrar o acesso de usuários pré-existentes nem de usuários criados via painel admin.
- [x] Acesso a `/confirmar-email/{token}` valida hash SHA-256, expiração e uso único, liberando o login imediatamente após confirmação.
- [x] Fluxo `/reenviar-confirmacao` permite novo envio com cooldown de 60 segundos e resposta neutra contra enumeração de e-mails.
- [x] Envio de e-mail abstraído por `MailerInterface` e implementado por `Ci3MailerAdapter` sem acoplamento dos use cases ao `CI_Email`.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
