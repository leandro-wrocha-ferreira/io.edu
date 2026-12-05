TITULO: Recuperação de Senha ("Esqueceu Minha Senha")
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0025-esqueci-minha-senha.md

DESCRIÇÃO:
Implementar o fluxo completo de recuperação de senha ("Esqueceu minha senha") na camada pública de autenticação:
- Tela pública de solicitação informando o e-mail, retornando sempre uma mensagem neutra de sucesso para evitar enumeração de contas.
- Geração de token criptograficamente seguro armazenado apenas via hash SHA-256 no banco de dados, com expiração configurável (via variável de ambiente / config) e uso único.
- Disparo de e-mail transacional contendo o link de redefinição de senha para o usuário elegível.
- Tela pública e processamento de redefinição de senha com validação de força da senha, confirmação e invalidação imediata do token utilizado (e demais tokens pendentes do usuário).

CRITÉRIOS DE ACEITE:
- [x] Tabela `password_reset_tokens` criada via migration com FK `fk_password_reset_tokens_user_id` para `users.id`.
- [x] Solicitação em `esqueci-minha-senha` retorna resposta neutra idêntica para e-mails existentes, inexistentes ou contas inativas/excluídas.
- [x] Token bruto enviado apenas por e-mail; banco persiste exclusivamente `token_hash` (SHA-256), `expires_at` configurável e `used_at` para uso único.
- [x] Disparo de e-mail encapsulado por port `PasswordResetMailerInterface` no domínio e implementado na infraestrutura via CI3 Email.
- [x] Redefinição em `redefinir-senha/{token}` valida token (não expirado, não usado, usuário ativo), exige senha forte e invalida o token após uso.
- [x] Rotas públicas liberadas no `Middleware.php`, link ativado em `auth/login_form.php`, testes unitários 1:1 e feature tests passando.
