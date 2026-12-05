TICKET: IOEDU-0025
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Nenhuma

# Recuperação de Senha ("Esqueceu Minha Senha")

## 1. Resumo e Escopo

- **Objetivo:** Permitir que usuários cadastrados e ativos (alunos, instrutores e administradores) recuperem o acesso à plataforma de forma segura e autônoma por meio de solicitação via e-mail, utilizando token criptograficamente seguro (armazenado apenas em hash), com expiração configurável, uso único, disparo de e-mail com link de redefinição e validação forte da nova senha.
- **Referências:** [tickets/IOEDU-0025.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0025.md), [Auth.php](file:///home/rocha/my-projects/io.edu/application/controllers/Auth.php), [login_form.php](file:///home/rocha/my-projects/io.edu/application/views/auth/login_form.php), [User.php](file:///home/rocha/my-projects/io.edu/application/domain/identity/User.php), [Middleware.php](file:///home/rocha/my-projects/io.edu/application/hooks/Middleware.php).

### Dentro do Escopo
- Migration de criação da tabela `password_reset_tokens` e migration separada para chave estrangeira `fk_password_reset_tokens_user_id`.
- Configuração de tempo de expiração do token (`PASSWORD_RESET_EXPIRATION_MINUTES`, padrão `60` minutos) e remetente de e-mail em `application/config/email.php`.
- Camada de Domínio: entidade `PasswordResetToken`, método de validação de força em `Password`, port `PasswordResetMailerInterface`, interface `PasswordResetTokenRepositoryInterface` e exceções semânticas traduzidas em `exceptions_lang.php`.
- Camada de Aplicação: `RequestPasswordResetUseCase`, `ValidatePasswordResetTokenUseCase` e `ResetPasswordUseCase`.
- Camada de Infraestrutura: `PasswordResetTokenDatabase`, `PasswordResetTokenMapper`, `Password_reset_token_model` e `CiPasswordResetMailer`.
- Camada de Apresentação: rotas públicas `esqueci-minha-senha` e `redefinir-senha/(:any)`, liberação em `Middleware.php`, métodos em `Auth.php`, views `auth/forgot_password_form.php`, `auth/reset_password_form.php`, template de e-mail `emails/password_reset.php` e atualização do link em `auth/login_form.php`.
- Testes unitários 1:1 para os três Use Cases, mocks compartilhados e feature tests HTTP em `tests/feature/auth/`.

### Fora do Escopo
- Rate limiting distribuído por IP/e-mail em cache externo (Redis/WAF).
- Alteração de senha pelo usuário já autenticado no painel ("Minha Conta").
- Processamento assíncrono em fila (workers) para envio de e-mails.
- Fluxo de criação/auto-registro de novas contas.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Resposta Neutra Anti-Enumeração):** Ao submeter o formulário em `esqueci-minha-senha` com um e-mail sintaticamente válido, a aplicação deve **sempre** exibir a mesma mensagem neutra de sucesso (`"Se o e-mail informado estiver cadastrado e ativo, você receberá as instruções para redefinir sua senha em instantes."`), independentemente de o e-mail existir, estar inativo ou ter sido excluído (`deleted_at !== null`).
- **RN-02 (Elegibilidade para Envio):** O token só é gerado e o e-mail só é disparado quando o usuário existe, não está soft-deleted (`is_deleted() === false`) e está ativo (`is_active() === true`).
- **RN-03 (Geração e Armazenamento Seguro do Token):** O token bruto deve ser gerado com `bin2hex(random_bytes(32))` (64 caracteres hexadecimais, 256 bits de entropia). O token bruto é enviado **apenas** no link do e-mail; no banco de dados é persistido exclusivamente o hash SHA-256 (`hash('sha256', $plain_token)`).
- **RN-04 (Expiração Configurável):** O prazo de validade do token é lido de configuração (`$config['password_reset_expiration_minutes']` alimentado por `PASSWORD_RESET_EXPIRATION_MINUTES` no `.env`, com fallback padrão de `60` minutos).
- **RN-05 (Uso Único e Invalidação Prévia):** Ao gerar um novo token para um usuário, todos os tokens pendentes (`used_at IS NULL`) anteriores desse usuário devem ser invalidados (`used_at = NOW()`). Ao concluir a redefinição de senha, o token utilizado é marcado com `used_at = NOW()` e quaisquer outros tokens pendentes do usuário também são invalidados.
- **RN-06 (Validação Forte de Senha):** A nova senha informada na redefinição deve ter no mínimo 8 caracteres e conter pelo menos: 1 letra maiúscula, 1 letra minúscula, 1 dígito numérico e 1 caractere especial (não alfanumérico), além de coincidir com o campo de confirmação.
- **Caso de Borda 01 (Token Inválido, Expirado ou Já Utilizado):** Tanto no acesso `GET` quanto na submissão `POST` de `redefinir-senha/{token}`, tokens inexistentes, com `used_at !== null`, expirados (`expires_at <= NOW()`) ou pertencentes a usuários inativos/excluídos devem resultar em erro claro e redirecionamento seguro ou exibição de estado inválido com link para solicitar novo token em `esqueci-minha-senha`.
- **Caso de Borda 02 (Falha no Envio de E-mail):** Se o provedor SMTP/CI3 Email falhar ao enviar a mensagem em `RequestPasswordResetUseCase`, a exceção não deve vazar dados sensíveis nem confirmar existência de conta na UI; deve-se registrar log de infraestrutura e lançar `ValidationException` ou falha genérica controlada conforme política de resposta neutra (em ambiente de produção, logar erro e manter resposta neutra ou erro genérico de serviço indisponível).
- **Caso de Borda 03 (Usuário Já Autenticado):** Se um usuário já autenticado acessar `esqueci-minha-senha` ou `redefinir-senha`, deve seguir a mesma convenção de `Auth::login()` (redirecionar para o painel do perfil ativo via `_redirect_by_role()`).

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261201000001_create_password_reset_tokens.php` (`Migration_Create_password_reset_tokens`)
  - `application/migrations/20261201000002_add_password_reset_tokens_foreign_keys.php` (`Migration_Add_password_reset_tokens_foreign_keys`)
- **Tabela `password_reset_tokens`:**
  - `id`: `INT(10) UNSIGNED AUTO_INCREMENT` (PK)
  - `user_id`: `INT(10) UNSIGNED NOT NULL`
  - `token_hash`: `VARCHAR(64) NOT NULL` (hash SHA-256 em hexadecimal)
  - `expires_at`: `DATETIME NOT NULL`
  - `used_at`: `DATETIME NULL`
  - `created_at`: `DATETIME NULL`
  - `updated_at`: `DATETIME NULL`
- **Índices e Constraints:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_password_reset_tokens_token_hash (token_hash)`
  - `KEY idx_password_reset_tokens_user_id (user_id)`
  - `KEY idx_password_reset_tokens_expires_at (expires_at)`
  - `CONSTRAINT fk_password_reset_tokens_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE`

---

## 4. Camada de Domínio

> Namespace base: `app\domain\identity` (`application/domain/identity/`).

- **Entities:**
  - `application/domain/identity/PasswordResetToken.php` — entidade imutável/controlada com factory `create(...)`, getters (`get_id()`, `get_user_id()`, `get_token_hash()`, `get_expires_at()`, `get_used_at()`, `get_created_at()`, `get_updated_at()`), e invariantes de negócio: `is_expired(?DateTime $now = null): bool`, `is_used(): bool`, `is_valid(?DateTime $now = null): bool`, `mark_as_used(?DateTime $now = null): void`.
- **Value Objects:**
  - `application/domain/identity/value_objects/Password.php` — adicionar método estático `validate_strength(string $plain_text): void` e factory `from_strong_plain_text(string $plain_text): self` garantindo mínimo 8 caracteres, maiúscula, minúscula, número e caractere especial (lançando `ValidationException` em caso de falha).
- **Ports (Interfaces de Serviço):**
  - `application/domain/identity/ports/PasswordResetMailerInterface.php` — método `send_reset_link(Email $recipient_email, string $recipient_name, string $reset_url, int $expiration_minutes): bool`.
- **Exceções Semânticas & Traduções:**
  - `ValidationException` (`app\domain\exceptions\ValidationException`):
    - `"Password reset token is invalid or has expired"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php` (`"O link de redefinição de senha é inválido ou expirou."`).
    - `"Password must be at least 8 characters long and include uppercase, lowercase, number, and special character"` → mapear em ambos os idiomas (`"A senha deve ter pelo menos 8 caracteres e incluir letra maiúscula, minúscula, número e caractere especial."`).
    - `"Password confirmation does not match"` → mapear em ambos os idiomas (`"A confirmação de senha não confere."`).
- **Repository Interfaces:**
  - `application/domain/identity/repositories/PasswordResetTokenRepositoryInterface.php` — contratos:
    - `create(PasswordResetToken $token): PasswordResetToken`
    - `find_by_token_hash(string $token_hash): ?PasswordResetToken`
    - `mark_as_used(PasswordResetToken $token): void`
    - `invalidate_pending_by_user_id(int $user_id): void`

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\identity` (`application/usecases/identity/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `RequestPasswordResetUseCase` | `UserRepositoryInterface`, `PasswordResetTokenRepositoryInterface`, `PasswordResetMailerInterface`, `int $expiration_minutes = 60`, `string $reset_base_url = ''` | Valida formato do e-mail via `Email` VO; busca usuário; se existir, ativo e não deletado, invalida tokens pendentes, gera token seguro (`random_bytes(32)`), persiste hash SHA-256 com `expires_at` e dispara e-mail com link `redefinir-senha/{token}`. Retorna `void` de forma neutra mesmo se usuário não existir ou estiver inativo. | `InvalidArgumentException` (se e-mail inválido no VO, validado antes na UI/form_validation) |
| `ValidatePasswordResetTokenUseCase` | `PasswordResetTokenRepositoryInterface`, `UserRepositoryInterface` | Recebe token bruto, calcula `hash('sha256', $plain_token)`, busca registro, valida `is_valid()` (não usado e não expirado) e verifica se usuário existe, está ativo e não deletado. Retorna `PasswordResetToken`. | `ValidationException` (`"Password reset token is invalid or has expired"`) |
| `ResetPasswordUseCase` | `PasswordResetTokenRepositoryInterface`, `UserRepositoryInterface` | Valida token bruto (existência, não usado, não expirado e usuário ativo/não deletado), valida confirmação igual à nova senha, valida força via `Password::from_strong_plain_text()`, altera senha do `User` (`change_password`), salva usuário via `UserRepositoryInterface::save()`, marca token como usado e invalida demais tokens pendentes do usuário. | `ValidationException` (`"Password reset token is invalid or has expired"`, `"Password confirmation does not match"`, `"Password must be at least 8 characters long and include uppercase, lowercase, number, and special character"`) |

---

## 6. Camada de Infraestrutura

> Pasta de Models: `application/models/` (sem namespace, extends `MY_Model`). Pasta de Mailer: `application/infrastructure/mail/`.

- **Models:**
  - `application/models/Password_reset_token_model.php` — extends `MY_Model`, implements `PasswordResetTokenRepositoryInterface`, tabela `password_reset_tokens`, uso exclusivo de Query Builder.
- **Database DTOs:**
  - `application/models/dtos/PasswordResetTokenDatabase.php` — DTO com tipagem estrita (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`, `updated_at`).
- **Mappers:**
  - `application/models/mappers/PasswordResetTokenMapper.php` — `to_entity(PasswordResetTokenDatabase $row): PasswordResetToken` e `to_database_create(PasswordResetToken $token): array`.
- **Mailer & Configuração:**
  - `application/config/email.php` — configuração SMTP/mail do CI3 lendo variáveis de ambiente (`MAIL_PROTOCOL`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USER`, `MAIL_PASS`, `MAIL_CRYPTO`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`) com defaults seguros para desenvolvimento.
  - `application/config/config.php` — adicionar `$config['password_reset_expiration_minutes'] = (int) (getenv('PASSWORD_RESET_EXPIRATION_MINUTES') ?: 60);`.
  - `application/infrastructure/mail/CiPasswordResetMailer.php` — implementa `PasswordResetMailerInterface` utilizando a library `email` do CI3 e renderizando a view `emails/password_reset`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após criar DTO, Mapper, Entidade, Port, Use Cases e Mailer.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `esqueci-minha-senha` → `auth/forgot_password`
  - `redefinir-senha` → `auth/reset_password`
  - `redefinir-senha/(:any)` → `auth/reset_password/$1`
- **Permissões RBAC (`application/hooks/Middleware.php`):**
  - Adicionar `'esqueci-minha-senha'` e `'redefinir-senha'` ao array `$public_routes` em `Middleware::validate()` para permitir acesso público sem sessão autenticada.
- **Controllers (`application/controllers/Auth.php`):**
  - `forgot_password()`: se `logged_in`, redireciona via `_redirect_by_role()`. Valida campo `email` (`required|trim|valid_email`). No POST válido, instancia `RequestPasswordResetUseCase` via `ModelFactory` e `CiPasswordResetMailer`, executa e define `flashdata('success', 'Se o e-mail informado estiver cadastrado e ativo, você receberá as instruções para redefinir sua senha em instantes.')`, redirecionando para `esqueci-minha-senha`. Renderiza `layout/auth` com `page_name => 'auth/forgot_password_form'`.
  - `reset_password(string $token = '')`: se `logged_in`, redireciona via `_redirect_by_role()`. No POST, valida `password` (`required`) e `password_confirmation` (`required|matches[password]`) e executa `ResetPasswordUseCase`; em caso de sucesso, define `flashdata('success', 'Sua senha foi redefinida com sucesso. Faça login com sua nova senha.')` e redireciona para `entrar`. No GET, executa `ValidatePasswordResetTokenUseCase` para validar o token previamente e sinalizar à view se o token está válido ou expirado/inválido (sem `try...catch` manual para fluxo normal ou tratando exibição de estado de token inválido conforme padrão do `MY_Controller`). Renderiza `layout/auth` com `page_name => 'auth/reset_password_form'`.
- **Views & UI (`application/views/`):**
  - `application/views/auth/login_form.php` — atualizar `<a href="#">Esqueceu a senha?</a>` para `<a href="<?= base_url('esqueci-minha-senha') ?>">Esqueceu a senha?</a>`.
  - `application/views/auth/forgot_password_form.php` — formulário usando `.edu-form-group`, `.edu-form-label`, `.edu-form-control`, `.edu-btn .edu-btn-primary`, `.edu-alert`, classes `animate-fade-up` e link de retorno para `entrar`.
  - `application/views/auth/reset_password_form.php` — formulário com campos `password` e `password_confirmation`, indicadores de requisitos de senha forte, suporte a Light/Dark mode via tokens `--edu-*` e estado amigável caso o token seja inválido/expirado com link para `esqueci-minha-senha`.
  - `application/views/emails/password_reset.php` — template HTML limpo e responsivo de e-mail com nome da instituição (`get_institution_name()`), link de redefinição e aviso do prazo de expiração em minutos.
- **JavaScript (`public/assets/js/`):**
  - Não requer arquivo JS dedicado; opcionalmente feedback visual leve de correspondência/força de senha inline ou reutilização da validação Bootstrap/server-side existente em `layout/auth`.
- **Mapa de Telas Stitch:**
  - Não aplicável — as telas seguem diretamente o layout split-screen `application/views/layout/auth.php` e os componentes `.edu-*` existentes em `auth/login_form.php`.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/identity/`):**
  - `tests/unit/usecases/identity/RequestPasswordResetUseCaseTest.php` — testa usuário ativo (gera token hash, invalida pendentes, envia e-mail), usuário inexistente (não envia e-mail, sem exceção), usuário inativo/deletado (não envia e-mail, sem exceção) e expiração configurável.
  - `tests/unit/usecases/identity/ValidatePasswordResetTokenUseCaseTest.php` — testa token válido, token inexistente, token expirado, token já utilizado e usuário inativo/deletado.
  - `tests/unit/usecases/identity/ResetPasswordUseCaseTest.php` — testa redefinição com sucesso (atualiza senha do usuário, marca token como usado, invalida demais tokens), senha fraca, confirmação divergente, token expirado/usado e usuário inativo.
- **Mocks Compartilhados (`tests/unit/mocks/`):**
  - `tests/unit/mocks/repositories/MockPasswordResetTokenRepository.php` — simula armazenamento de rows, hash lookup, marcação de `used_at` e invalidação em massa por `user_id` usando `PasswordResetTokenDatabase` e `PasswordResetTokenMapper`.
  - `tests/unit/mocks/services/MockPasswordResetMailer.php` — registra envios em memória para asserções nos testes unitários.
- **Testes de Feature (`tests/feature/auth/`):**
  - `tests/feature/auth/ForgotPasswordFeatureTest.php` — testa `GET esqueci-minha-senha` (200), `POST esqueci-minha-senha` com e-mail válido cadastrado e não cadastrado (ambos retornam resposta neutra), usuário já autenticado (redirect).
  - `tests/feature/auth/ResetPasswordFeatureTest.php` — testa `GET redefinir-senha/{token}` válido e inválido/expirado, `POST redefinir-senha/{token}` com senha forte (atualiza senha e redireciona para `entrar`), senha fraca, confirmação divergente e reutilização do mesmo token (bloqueada).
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
1. Migrations (`20261201000001_create_password_reset_tokens.php` e `20261201000002_add_password_reset_tokens_foreign_keys.php`) e execução em desenvolvimento/teste.
2. Configurações (`application/config/email.php` e `$config['password_reset_expiration_minutes']` em `config.php`).
3. Camada de Domínio (`PasswordResetToken`, `Password::validate_strength()`, `PasswordResetMailerInterface`, `PasswordResetTokenRepositoryInterface`, traduções em `exceptions_lang.php`).
4. Camada de Infraestrutura (`PasswordResetTokenDatabase`, `PasswordResetTokenMapper`, `Password_reset_token_model`, `CiPasswordResetMailer` + `composer dump-autoload`).
5. Camada de Aplicação (`RequestPasswordResetUseCase`, `ValidatePasswordResetTokenUseCase`, `ResetPasswordUseCase` + Testes Unitários 1:1 e Mocks).
6. Camada de Apresentação (Rotas, `Middleware.php`, `Auth.php`, views `forgot_password_form.php`, `reset_password_form.php`, `emails/password_reset.php`, link em `login_form.php` + Feature Tests).
7. Auditoria final com todos os scripts de verificação e suíte PHPUnit completa.

### Critérios de Aceite
- [x] Fluxo completo funcional de "Esqueceu minha senha" acessível a partir da tela de login (`entrar` → `esqueci-minha-senha` → e-mail → `redefinir-senha/{token}` → `entrar`).
- [x] Resposta neutra garantida na solicitação de recuperação, sem enumeração de usuários ativos, inativos ou inexistentes.
- [x] Token criptograficamente seguro (`random_bytes(32)`), armazenado apenas como hash SHA-256, com expiração configurável e uso único garantido.
- [x] Validação forte de senha aplicada no domínio e na apresentação, invalidando o token imediatamente após o uso.
- [x] Aderência total à arquitetura DDD-Lite, convenções PSR-12/tabs/docblocks e scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
