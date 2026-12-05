TITULO: Cadastro Público de Novo Usuário com Confirmação de Login por E-mail
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0024-cadastro-publico-confirmacao-email.md

DESCRIÇÃO:
Permitir que novos alunos realizem auto-cadastro na área pública (`/cadastrar`) com atribuição automática do perfil `student`, recebendo um e-mail com link contendo token seguro e expirável para confirmação da conta (`/confirmar-email/{token}`). Enquanto o e-mail não for confirmado, o login permanece bloqueado em `AuthenticateUserUseCase`, oferecendo fluxo dedicado de reenvio (`/reenviar-confirmacao`). O disparo de e-mail deve ser abstraído via `MailerInterface` (porta de saída no domínio) com adaptador inicial `Ci3MailerAdapter` (`CI_Email`), preparando a arquitetura para futura integração com processamento em fila.

CRITÉRIOS DE ACEITE:
- [x] Formulário público de cadastro em `/cadastrar` utilizando `layout/auth`, componentes `.edu-*` e tokens `--edu-*` (Light/Dark mode).
- [x] Migrations adicionando `email_verified_at` em `users` (com retrocompatibilidade para usuários existentes) e criando a tabela `user_email_verifications` com chave estrangeira para `users`.
- [x] Login bloqueado para usuários com `email_verified_at === null` e rota `/confirmar-email/{token}` validando token seguro (hash SHA-256, expiração de 24h e uso único).
- [x] Fluxo de reenvio de confirmação em `/reenviar-confirmacao` com proteção contra enumeração de e-mails e cooldown de 60 segundos entre envios.
- [x] Envio de e-mail desacoplado via `MailerInterface` e implementado por `Ci3MailerAdapter` utilizando `application/config/email.php` via variáveis de ambiente.
- [x] Cobertura de testes unitários (1:1 por Use Case) e feature tests HTTP, com scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando.
