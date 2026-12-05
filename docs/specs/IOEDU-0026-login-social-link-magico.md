TICKET: IOEDU-0026
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0009

# IOEDU-0026 — Login Social (Google e Outlook/Microsoft), Link Mágico e Configuração Admin

## 1. Resumo e Escopo

- **Objetivo:** Permitir que usuários acessem a plataforma via **Google (OAuth 2.0 / OIDC)**, **Outlook / Microsoft (Microsoft Entra ID / OAuth 2.0 / OIDC)** e **Link Mágico (e-mail de uso único)**, além do login tradicional por senha, com controle centralizado no painel administrativo para habilitar/desabilitar métodos, gerenciar credenciais criptografadas e integrar todos os fluxos à seleção de perfil pós-autenticação (`IOEDU-0009`).
- **Referências:** [IOEDU-0026.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0026.md), [IOEDU-0009.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0009.md), [IOEDU-0019B-auth-selecao-perfil.md](file:///home/rocha/my-projects/io.edu/docs/specs/IOEDU-0019B-auth-selecao-perfil.md).

### Dentro do Escopo
- Tela e backend administrativo (`admin/configuracoes-autenticacao`) para habilitar/desabilitar os métodos `password`, `google`, `microsoft` e `magic_link`, configurar credenciais (`client_id`, `client_secret`, `tenant_id`), TTL do Link Mágico e política de autocadastro (`allow_auto_register`).
- Criptografia de `client_secret` em banco via AES-256-GCM reutilizando `Credential_encryption_library`.
- Fluxo OAuth 2.0 / OIDC (Authorization Code + `state` + PKCE S256) para Google e Outlook/Microsoft.
- Fluxo de Link Mágico com geração de token criptográfico, armazenamento apenas em hash SHA-256, expiração curta configurável (padrão 15 minutos), uso único e cooldown de reenvio (60 segundos).
- Vinculação segura por e-mail verificado em `user_social_identities`, autocadastro opcional com papel padrão `student` (`RoleSlug::STUDENT`) e convergência com `entrar/selecionar-perfil` (`IOEDU-0009`).
- Renderização condicional na tela de login (`application/views/auth/login_form.php`) exibindo apenas os métodos habilitados pelo Admin.

### Fora do Escopo
- Recuperação/redefinição de senha tradicional ("Esqueceu a senha?").
- Autenticação multifator (2FA/TOTP) ou SAML 2.0 corporativo.
- Desvinculação manual de contas sociais pelo perfil do aluno (self-service).
- Gerenciamento de provedores OAuth customizados além de Google e Microsoft.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Mínimo de 1 Método Ativo):** O sistema DEVE impedir que o administrador desative o último método de autenticação ativo. Ao tentar salvar uma configuração que deixaria todos os métodos (`password`, `google`, `microsoft`, `magic_link`) desabilitados, lançar `ValidationException("At least one authentication method must remain enabled")`.
- **RN-02 (Credenciais Obrigatórias para OAuth2):** Os métodos `google` e `microsoft` só podem ser habilitados (`is_enabled = true`) se possuírem `client_id` e `client_secret` preenchidos (seja enviado na requisição atual ou já persistido previamente). Caso contrário, lançar `ValidationException("OAuth provider client ID and secret are required to enable this method")`.
- **RN-03 (Segurança de Segredos no Painel):** O `client_secret` nunca deve ser retornado em texto plano para a view administrativa após salvo. A interface exibe apenas um indicador de segredo configurado (`has_secret = true`) e mantém o valor anterior se o campo for enviado em branco na edição.
- **RN-04 (Validação de Método Habilitado na Autenticação):** Qualquer tentativa de login via `password`, `google`, `microsoft` ou `magic_link` quando o respectivo método estiver desabilitado deve ser bloqueada imediatamente com `ForbiddenException("Authentication method is disabled")`.
- **RN-05 (Proteção CSRF e PKCE no OAuth2):** Todo início de fluxo OAuth2 deve gerar um `state` aleatório (mínimo 32 bytes hex) e `code_verifier` PKCE armazenados na sessão do usuário (`oauth_state`, `oauth_code_verifier`, `oauth_provider`), validando-os em comparação em tempo constante (`hash_equals`) no callback. Falha na validação lança `UnauthorizedException("Invalid or expired OAuth state")`.
- **RN-06 (E-mail Verificado e Vinculação Segura):** No retorno OAuth2 (Google e Microsoft), o sistema exige que o e-mail informado pelo provedor esteja marcado como verificado (`email_verified === true`). Se não estiver, lançar `UnauthorizedException("OAuth email must be verified by the provider")`.
- **RN-07 (Consistência de Identidade Social):** Se existir registro em `user_social_identities` para `(provider, provider_user_id)`, o login deve autenticar exclusivamente o `user_id` vinculado. Se um `user_id` já possuir vínculo com outro `provider_user_id` diferente para o mesmo provedor, lançar `ConflictException("OAuth account is already linked to another user")`.
- **RN-08 (Autocadastro Controlado):** Quando um e-mail autenticado via Google, Microsoft ou Link Mágico não existir na tabela `users`:
  - Se `allow_auto_register` estiver habilitado no método, cria-se o usuário com `password = null`, `is_active = true` e atribui-se o papel `student` (`RoleSlug::STUDENT`) em `user_roles`.
  - Se `allow_auto_register` estiver desabilitado: no OAuth2 lança `UnauthorizedException("Invalid credentials")`; no Link Mágico a tela de solicitação exibe mensagem neutra de confirmação sem criar conta nem enviar e-mail.
- **RN-09 (Uso Único e Expiração do Link Mágico):** O token do Link Mágico possui 32 bytes aleatórios (64 chars hex), é persistido apenas como hash SHA-256 (`token_hash`), expira em `ttl_minutes` (padrão `15`, faixa permitida `5` a `60` minutos) e é invalidado no primeiro uso (`used_at`). Solicitar um novo link para o mesmo e-mail respeita cooldown mínimo de `60` segundos (`ValidationException("Too many magic link requests. Please wait before trying again")`) e invalida tokens anteriores ainda não utilizados daquele e-mail.
- **RN-10 (Integração com IOEDU-0009 e Status da Conta):** Em todos os métodos (`password`, `google`, `microsoft`, `magic_link`), usuários deletados ou inativos recebem `ForbiddenException("Invalid credentials")`, usuários sem nenhum papel em `user_roles` recebem `UnauthorizedException("Invalid credentials")`, usuários com 1 papel entram direto e usuários com 2+ papéis são encaminhados para `entrar/selecionar-perfil`.
- **Caso de Borda 01:** Usuário criado via login social/link mágico (`users.password IS NULL`) tentando entrar pelo formulário tradicional de e-mail e senha deve receber `UnauthorizedException("Invalid credentials")` sem erro de tipo ao verificar senha nula.
- **Caso de Borda 02:** Usuário clica duas vezes no mesmo Link Mágico ou usa um link expirado → recebe `UnauthorizedException("Invalid or expired magic link token")` ou `UnauthorizedException("Magic link token has already been used")` e é redirecionado para `entrar` com alerta amigável.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261201000001_alter_users_nullable_password.php` (`Migration_Alter_users_nullable_password`) — altera `users.password` para aceitar `NULL` (`VARCHAR(255) NULL`).
  - `application/migrations/20261201000002_create_auth_provider_settings.php` (`Migration_Create_auth_provider_settings`)
  - `application/migrations/20261201000003_create_user_social_identities.php` (`Migration_Create_user_social_identities`)
  - `application/migrations/20261201000004_create_magic_link_tokens.php` (`Migration_Create_magic_link_tokens`)
  - `application/migrations/20261201000005_add_auth_foreign_keys.php` (`Migration_Add_auth_foreign_keys`)
  - `application/migrations/20261201000006_seed_default_auth_provider_settings.php` (`Migration_Seed_default_auth_provider_settings`) — insere registros padrão para `password` (`is_enabled = 1`), `google` (`is_enabled = 0`), `microsoft` (`is_enabled = 0`, `tenant_id = 'common'`), `magic_link` (`is_enabled = 0`, `settings_json = '{"ttl_minutes":15,"allow_auto_register":false}'`) e permissão RBAC `auth_settings.manage` vinculada ao perfil `admin`.
- **Tabela(s) e Colunas:**
  - `users`: alteração de `password` para `VARCHAR(255) NULL`.
  - `auth_provider_settings`: `id` (INT unsigned AI), `provider` (VARCHAR 30), `is_enabled` (TINYINT 1, default 0), `client_id` (VARCHAR 255 NULL), `client_secret_encrypted` (TEXT NULL), `tenant_id` (VARCHAR 100 NULL), `allow_auto_register` (TINYINT 1, default 0), `settings_json` (TEXT NULL), `updated_by` (INT unsigned NULL), `created_at` (DATETIME NULL), `updated_at` (DATETIME NULL), `deleted_at` (DATETIME NULL).
  - `user_social_identities`: `id` (INT unsigned AI), `user_id` (INT unsigned), `provider` (VARCHAR 30), `provider_user_id` (VARCHAR 255), `provider_email` (VARCHAR 255), `last_login_at` (DATETIME NULL), `created_at` (DATETIME NULL), `updated_at` (DATETIME NULL), `deleted_at` (DATETIME NULL).
  - `magic_link_tokens`: `id` (INT unsigned AI), `email` (VARCHAR 255), `token_hash` (CHAR 64), `expires_at` (DATETIME), `used_at` (DATETIME NULL), `requested_ip` (VARCHAR 45 NULL), `user_agent` (VARCHAR 255 NULL), `created_at` (DATETIME NULL), `updated_at` (DATETIME NULL), `deleted_at` (DATETIME NULL).
- **Índices e Constraints:**
  - `auth_provider_settings`: `UNIQUE KEY uq_auth_provider_settings_provider (provider)`, `INDEX idx_auth_provider_settings_deleted_at (deleted_at)`.
  - `user_social_identities`: `UNIQUE KEY uq_social_provider_subject (provider, provider_user_id)`, `INDEX idx_social_user_provider (user_id, provider)`, `INDEX idx_social_deleted_at (deleted_at)`.
  - `magic_link_tokens`: `UNIQUE KEY uq_magic_link_token_hash (token_hash)`, `INDEX idx_magic_link_email_expires (email, expires_at)`, `INDEX idx_magic_link_deleted_at (deleted_at)`.
  - FKs em migration separada: `fk_auth_provider_settings_updated_by` (`auth_provider_settings.updated_by` → `users.id`, `ON DELETE SET NULL ON UPDATE CASCADE`) e `fk_user_social_identities_user_id` (`user_social_identities.user_id` → `users.id`, `ON DELETE CASCADE ON UPDATE CASCADE`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\identity` (`application/domain/identity/`) e `app\domain\authorization` (`application/domain/authorization/`).

- **Entities:**
  - `application/domain/identity/User.php` — atualizar `create()` e propriedade `$password` para aceitar `Password|string|null $password` (contas OAuth2/Link Mágico podem ser criadas sem senha local), mantendo `get_password(): ?Password`.
  - `application/domain/identity/AuthProviderSetting.php` — encapsula configuração de um método de autenticação (`create()`, `enable()`, `disable()`, `update_oauth_credentials()`, `update_magic_link_ttl()`, `has_oauth_credentials()`).
  - `application/domain/identity/UserSocialIdentity.php` — representa vínculo entre `User` e provedor OAuth (`create()`, `record_login()`).
  - `application/domain/identity/MagicLinkToken.php` — representa token de Link Mágico (`create()`, `is_expired()`, `is_used()`, `mark_used()`).
- **Value Objects:**
  - `application/domain/identity/value_objects/AuthProviderType.php` — imutável, valida valores permitidos (`password`, `google`, `microsoft`, `magic_link`) e implementa `__toString()`.
  - `application/domain/identity/value_objects/OAuthUserProfile.php` — imutável, encapsula `provider`, `provider_user_id`, `email` (`Email`), `name`, `email_verified` (`bool`).
- **Constants / Enums:**
  - `application/domain/identity/constants/AuthProvider.php` — constantes `PASSWORD = 'password'`, `GOOGLE = 'google'`, `MICROSOFT = 'microsoft'`, `MAGIC_LINK = 'magic_link'`, `OAUTH_PROVIDERS` e `ALL`.
  - `application/domain/authorization/constants/PermissionSlug.php` — adicionar `AUTH_SETTINGS_VIEW = 'auth_settings.view'` e `AUTH_SETTINGS_EDIT = 'auth_settings.edit'` (e incluí-las em `PermissionSlug::ALL`).
- **Exceções Semânticas & Traduções:**
  - Mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `ValidationException("Invalid authentication provider")`
    - `ForbiddenException("Authentication method is disabled")`
    - `ValidationException("At least one authentication method must remain enabled")`
    - `ValidationException("OAuth provider client ID and secret are required to enable this method")`
    - `ValidationException("Magic link TTL must be between 5 and 60 minutes")`
    - `UnauthorizedException("OAuth email must be verified by the provider")`
    - `UnauthorizedException("Invalid or expired OAuth state")`
    - `ConflictException("OAuth account is already linked to another user")`
    - `UnauthorizedException("Invalid or expired magic link token")`
    - `UnauthorizedException("Magic link token has already been used")`
    - `ValidationException("Too many magic link requests. Please wait before trying again")`
    - `ValidationException("Failed to send magic link email")`
- **Repository Interfaces & Service Contracts:**
  - `application/domain/identity/repositories/AuthProviderSettingRepositoryInterface.php` — `find_all()`, `find_by_provider(string $provider)`, `find_enabled_providers()`, `save(AuthProviderSetting $setting)`.
  - `application/domain/identity/repositories/UserSocialIdentityRepositoryInterface.php` — `find_by_provider_and_subject(string $provider, string $provider_user_id)`, `find_by_user_and_provider(int $user_id, string $provider)`, `save(UserSocialIdentity $identity)`.
  - `application/domain/identity/repositories/MagicLinkTokenRepositoryInterface.php` — `find_by_token_hash(string $token_hash)`, `find_latest_by_email(string $email)`, `invalidate_active_by_email(string $email)`, `save(MagicLinkToken $token)`.
  - `application/domain/identity/services/SecretEncryptionInterface.php` — `encrypt(string $plaintext): string`, `decrypt(string $payload): string`.
  - `application/domain/identity/services/OAuthProviderClientInterface.php` — `build_authorization_url(AuthProviderSetting $setting, string $client_secret, string $redirect_uri, string $state, string $code_verifier): string` e `fetch_user_profile(AuthProviderSetting $setting, string $client_secret, string $redirect_uri, string $code, string $code_verifier): OAuthUserProfile`.
  - `application/domain/identity/services/AuthMailerInterface.php` — `send_magic_link(string $recipient_email, string $magic_link_url, int $ttl_minutes): void`.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\identity` (`application/usecases/identity/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `AuthenticateUserUseCase` | `UserRepositoryInterface`, `AuthProviderSettingRepositoryInterface` | Valida que `password` está habilitado, verifica e-mail, status ativo, senha não nula e papéis (`IOEDU-0009`) | `ForbiddenException` (`"Authentication method is disabled"`, `"Invalid credentials"`), `UnauthorizedException` (`"Invalid credentials"`) |
| `GetEnabledAuthMethodsUseCase` | `AuthProviderSettingRepositoryInterface` | Retorna mapa booleano dos métodos habilitados (`password`, `google`, `microsoft`, `magic_link`) para a tela de login | Nenhuma |
| `ListAuthProviderSettingsUseCase` | `AuthProviderSettingRepositoryInterface` | Lista configurações de todos os provedores mascarando `client_secret_encrypted` com flag `has_secret` | Nenhuma |
| `UpdateAuthProviderSettingUseCase` | `AuthProviderSettingRepositoryInterface`, `SecretEncryptionInterface` | Atualiza status, `client_id`, `client_secret` criptografado, `tenant_id`, `ttl_minutes` e `allow_auto_register`, garantindo mínimo de 1 método ativo | `ValidationException` (`"Invalid authentication provider"`, `"At least one authentication method must remain enabled"`, `"OAuth provider client ID and secret are required to enable this method"`, `"Magic link TTL must be between 5 and 60 minutes"`) |
| `InitiateOAuthLoginUseCase` | `AuthProviderSettingRepositoryInterface`, `OAuthProviderClientInterface` | Valida provedor OAuth habilitado, descriptografa `client_secret` via `SecretEncryptionInterface` (ou delega), gera `state` e `code_verifier` e retorna URL de autorização | `ValidationException` (`"Invalid authentication provider"`), `ForbiddenException` (`"Authentication method is disabled"`) |
| `CompleteOAuthLoginUseCase` | `AuthProviderSettingRepositoryInterface`, `OAuthProviderClientInterface`, `SecretEncryptionInterface`, `UserRepositoryInterface`, `RoleRepositoryInterface`, `UserSocialIdentityRepositoryInterface` | Valida `state`, obtém `OAuthUserProfile`, exige `email_verified`, localiza ou autocadastra usuário (`student`), vincula `UserSocialIdentity` e valida status/papéis (`IOEDU-0009`) | `UnauthorizedException` (`"Invalid or expired OAuth state"`, `"OAuth email must be verified by the provider"`, `"Invalid credentials"`), `ForbiddenException` (`"Authentication method is disabled"`, `"Invalid credentials"`), `ConflictException` (`"OAuth account is already linked to another user"`) |
| `RequestMagicLinkUseCase` | `AuthProviderSettingRepositoryInterface`, `MagicLinkTokenRepositoryInterface`, `UserRepositoryInterface`, `AuthMailerInterface` | Valida `magic_link` habilitado, aplica cooldown de 60s, invalida tokens pendentes, cria hash SHA-256 com TTL configurado e envia e-mail se usuário existir ou `allow_auto_register` for verdadeiro | `ForbiddenException` (`"Authentication method is disabled"`), `ValidationException` (`"Too many magic link requests. Please wait before trying again"`, `"Failed to send magic link email"`) |
| `AuthenticateWithMagicLinkUseCase` | `AuthProviderSettingRepositoryInterface`, `MagicLinkTokenRepositoryInterface`, `UserRepositoryInterface`, `RoleRepositoryInterface` | Valida `magic_link` habilitado, busca por `sha256($token)`, valida expiração e `used_at`, marca como usado, localiza ou autocadastra usuário (`student`) e valida status/papéis (`IOEDU-0009`) | `ForbiddenException` (`"Authentication method is disabled"`, `"Invalid credentials"`), `UnauthorizedException` (`"Invalid or expired magic link token"`, `"Magic link token has already been used"`, `"Invalid credentials"`) |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`) e `application/libraries/`.

- **Pacotes Composer (`composer.json`):**
  - `league/oauth2-client` (`^2.7`) — base OAuth 2.0 / PKCE.
  - `league/oauth2-google` (`^4.0`) — provedor oficial Google OIDC/OAuth2.
  - `thenetworg/oauth2-azure` (`^2.2`) — provedor Microsoft Entra ID / Outlook v2.0.
  - `phpmailer/phpmailer` (`^6.9`) — envio SMTP confiável para o Link Mágico.
- **Models:**
  - `application/models/User_model.php` — suportar `password = null` em `create()`/`save()`.
  - `application/models/Auth_provider_setting_model.php` — implementa `AuthProviderSettingRepositoryInterface` via Query Builder.
  - `application/models/User_social_identity_model.php` — implementa `UserSocialIdentityRepositoryInterface` via Query Builder.
  - `application/models/Magic_link_token_model.php` — implementa `MagicLinkTokenRepositoryInterface` via Query Builder.
- **Database DTOs:**
  - `application/models/dtos/UserDatabase.php` — ajustar `?string $password`.
  - `application/models/dtos/AuthProviderSettingDatabase.php`
  - `application/models/dtos/UserSocialIdentityDatabase.php`
  - `application/models/dtos/MagicLinkTokenDatabase.php`
- **Mappers:**
  - `application/models/mappers/UserMapper.php` — mapear `password` nullable.
  - `application/models/mappers/AuthProviderSettingMapper.php`
  - `application/models/mappers/UserSocialIdentityMapper.php`
  - `application/models/mappers/MagicLinkTokenMapper.php`
- **Libraries:**
  - `application/libraries/Credential_encryption_library.php` — implementar também `app\domain\identity\services\SecretEncryptionInterface` reutilizando AES-256-GCM.
  - `application/libraries/Oauth_client_library.php` — implementa `OAuthProviderClientInterface` encapsulando `Google` (`league/oauth2-google`) e `Azure` (`thenetworg/oauth2-azure`).
  - `application/libraries/Auth_mailer_library.php` — implementa `AuthMailerInterface` usando `PHPMailer` configurado via env vars (`SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_CRYPTO`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`) e renderizando `application/views/emails/magic_link.php`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes em `dtos/`, `mappers/`, `domain/`, `usecases/` e `libraries/`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `entrar/oauth/(:any)` → `auth/oauth_redirect/$1`
  - `entrar/oauth/(:any)/callback` → `auth/oauth_callback/$1`
  - `entrar/link-magico` → `auth/request_magic_link`
  - `entrar/link-magico/validar` → `auth/verify_magic_link`
  - `admin/configuracoes-autenticacao` → `admin/auth_settings/index`
  - `admin/configuracoes-autenticacao/salvar` → `admin/auth_settings/update`
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - Rotas públicas: `entrar` já consta em `$public_routes` no `Middleware`, liberando `entrar/oauth/*` e `entrar/link-magico/*`.
  - Rotas administrativas mapeadas em `$route_permission_map`:
    - `'admin/configuracoes-autenticacao' => PermissionSlug::AUTH_SETTINGS_VIEW`
    - `'admin/configuracoes-autenticacao/salvar' => PermissionSlug::AUTH_SETTINGS_EDIT`
- **Controllers (`application/controllers/`):**
  - `application/controllers/Auth.php`:
    - `login()`: consulta `GetEnabledAuthMethodsUseCase` para passar os métodos ativos à view; só processa POST de senha quando `password` estiver habilitado via `AuthenticateUserUseCase`; converge resultado para helper privado `_complete_authentication(User $user)` que implementa o fluxo `IOEDU-0009` (sessão pendente para múltiplos perfis ou `_establish_session` + `_redirect_by_role`).
    - `oauth_redirect(string $provider)`: executa `InitiateOAuthLoginUseCase`, grava `oauth_state`, `oauth_code_verifier` e `oauth_provider` na sessão e redireciona para a URL do provedor.
    - `oauth_callback(string $provider)`: lê `code` e `state` da query string, valida contra a sessão, executa `CompleteOAuthLoginUseCase`, limpa chaves temporárias OAuth da sessão e chama `_complete_authentication($user)`.
    - `request_magic_link()`: POST validado com `$this->form_validation->run() === TRUE`, executa `RequestMagicLinkUseCase`, define flashdata `success` neutro e redireciona para `entrar`.
    - `verify_magic_link()`: GET com query param `token`, executa `AuthenticateWithMagicLinkUseCase` e chama `_complete_authentication($user)`.
  - `application/controllers/admin/Auth_settings.php`:
    - `index()`: carrega todas as configurações via `ListAuthProviderSettingsUseCase`, monta `$data` com Redirect URIs (`base_url('entrar/oauth/google/callback')` e `base_url('entrar/oauth/microsoft/callback')`) e renderiza `admin/auth_settings/index` no layout `layout/admin`.
    - `update()`: processa POST com `$this->form_validation->run() === TRUE`, delega a `UpdateAuthProviderSettingUseCase`, define flashdata `success` e redireciona para `admin/configuracoes-autenticacao` (sem `try...catch` manual — `MY_Controller::_remap()` trata `ValidationException`).
- **Views & UI (`application/views/`):**
  - `application/views/auth/login_form.php` — exibe botões sociais (Google e Outlook/Microsoft) com `.edu-btn`, seção/aba para Link Mágico e formulário tradicional de e-mail/senha condicionados às flags de métodos habilitados, mantendo tokens `--edu-*`, componentes `.edu-*` e classes `animate-fade-up`.
  - `application/views/admin/auth_settings/index.php` — cards de configuração por provedor (Senha, Google, Outlook/Microsoft, Link Mágico) com switches de ativação, campos de credenciais, URL de callback copiável, TTL do Link Mágico e toggle de autocadastro, usando `.edu-card`, `.edu-form-*`, `animate-fade-up` e `animate-fade-up animate-delay-1`.
  - `application/views/layout/admin.php` — adicionar link "Autenticação & SSO" em "Governança & Externo" apontando para `admin/configuracoes-autenticacao`.
  - `application/views/emails/magic_link.php` — template HTML responsivo do e-mail com botão de acesso único e aviso de expiração.
- **JavaScript (`public/assets/js/`):**
  - `public/assets/js/auth/login.js` — alternância acessível entre modo senha e modo link mágico sem perder estado de validação.
  - `public/assets/js/admin/auth-settings.js` — cópia da Redirect URI para clipboard com feedback visual e toggle de visibilidade do campo `client_secret`.
- **Mapa de Telas Stitch (se aplicável):**
  - Não aplicável. As interfaces utilizam diretamente o Design System `.edu-*` e tokens `--edu-*` existentes em `application/views/auth/login_form.php` e `application/views/layout/admin.php`.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/identity/AuthenticateUserUseCaseTest.php` (atualizar para validar bloqueio quando `password` está desabilitado e quando `user.password` é `null`)
  - `tests/unit/usecases/identity/GetEnabledAuthMethodsUseCaseTest.php`
  - `tests/unit/usecases/identity/ListAuthProviderSettingsUseCaseTest.php`
  - `tests/unit/usecases/identity/UpdateAuthProviderSettingUseCaseTest.php`
  - `tests/unit/usecases/identity/InitiateOAuthLoginUseCaseTest.php`
  - `tests/unit/usecases/identity/CompleteOAuthLoginUseCaseTest.php`
  - `tests/unit/usecases/identity/RequestMagicLinkUseCaseTest.php`
  - `tests/unit/usecases/identity/AuthenticateWithMagicLinkUseCaseTest.php`
- **Mocks Compartilhados (`tests/unit/mocks/repositories/` e `tests/unit/mocks/services/`):**
  - `MockAuthProviderSettingRepository.php`
  - `MockUserSocialIdentityRepository.php`
  - `MockMagicLinkTokenRepository.php`
  - `MockOAuthProviderClient.php`
  - `MockAuthMailer.php`
  - `MockSecretEncryption.php`
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/AuthSocialAndMagicLinkFeatureTest.php` — cenários HTTP de `entrar`, `entrar/oauth/google`, `entrar/oauth/google/callback`, `entrar/oauth/microsoft/callback`, `entrar/link-magico`, `entrar/link-magico/validar`, redirecionamento para `entrar/selecionar-perfil` quando usuário tem múltiplos papéis (`IOEDU-0009`).
  - `tests/feature/AdminAuthSettingsFeatureTest.php` — validação RBAC (bloqueio 403 para não-admin sem permissão, acesso 200 para admin), salvamento de credenciais criptografadas e erro 422/flashdata ao tentar desativar último método ativo.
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
1. Instalação de dependências Composer (`league/oauth2-client`, `league/oauth2-google`, `thenetworg/oauth2-azure`, `phpmailer/phpmailer`) e criação das migrations (`20261201000001` a `20261201000006`).
2. Camada de Domínio (`User`, `AuthProviderSetting`, `UserSocialIdentity`, `MagicLinkToken`, Value Objects, Constants, `PermissionSlug`, Exceptions/Lang, Repository & Service Interfaces).
3. Camada de Infraestrutura (DTOs, Mappers, Models, `Credential_encryption_library`, `Oauth_client_library`, `Auth_mailer_library` + `composer dump-autoload`).
4. Camada de Aplicação (Use Cases de autenticação social, link mágico e configuração admin + Testes Unitários 1:1 com Mocks).
5. Camada de Apresentação (Rotas, `Middleware.php`, `Auth.php`, `admin/Auth_settings.php`, Views `.edu-*`, JS modular e Feature Tests).
6. Auditoria final com `.agents/scripts/verify-spec.php`, `check-conventions.sh`, `verify-*.php` e suíte `vendor/bin/phpunit`.

### Critérios de Aceite
- [x] Admin consegue habilitar/desabilitar `password` e `magic_link` em `admin/configuracoes-autenticacao` (com `google` e `microsoft` implementados porém bloqueados/marcados como "Recurso em Desenvolvimento" por diretriz do usuário) e validação impedindo desativar o último método ativo.
- [x] Credenciais OAuth2 (`client_secret`) são armazenadas exclusivamente criptografadas via AES-256-GCM e nunca retornadas em texto plano para a UI.
- [x] Login via Google e Outlook (Microsoft Entra ID) valida `state` + PKCE + e-mail verificado, cria/vincula conta com segurança e respeita `IOEDU-0009` (seleção de perfil para múltiplos papéis ou login direto para papel único).
- [x] Link Mágico envia e-mail com token de uso único (hash SHA-256 no banco), expiração configurável (padrão 15 min) e cooldown de 60s.
- [x] Tela de login exibe dinamicamente apenas os métodos habilitados pelo Admin, seguindo 100% os tokens `--edu-*` e suporte Light/Dark Mode.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
