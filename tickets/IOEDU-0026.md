TITULO: Login Social (Google e Outlook/Microsoft), Link Mágico e Configuração de Métodos no Admin
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0026-login-social-link-magico.md

DESCRIÇÃO:
Expandir o fluxo de autenticação do LMS (`Auth`) para suportar múltiplos métodos configuráveis pelo Administrador: login tradicional com e-mail e senha, OAuth 2.0 / OIDC com Google, OAuth 2.0 / OIDC com Outlook (Microsoft Entra ID) e Link Mágico (Magic Link enviado por e-mail com token de uso único e expiração curta). O painel administrativo permitirá ativar/desativar cada método (garantindo ao menos 1 método ativo), configurar credenciais OAuth2 com criptografia AES-256-GCM e gerenciar o autocadastro seguro de contas, mantendo integração integral com a seleção de perfil pós-autenticação (`IOEDU-0009`).

CRITÉRIOS DE ACEITE:
- [x] Painel administrativo em `admin/configuracoes-autenticacao` para habilitar/desabilitar métodos (`password`, `google`, `microsoft`, `magic_link`) e configurar credenciais OAuth2 criptografadas (com `google` e `microsoft` desativados e marcados como "Recurso em Desenvolvimento" por diretriz do usuário).
- [x] Bloqueio determinístico impedindo desativar o último método de autenticação ativo.
- [x] Autenticação OAuth 2.0 / OIDC funcional com Google e Outlook (Microsoft Entra ID) usando `state` (CSRF) e PKCE.
- [x] Autenticação via Link Mágico por e-mail com token SHA-256 de uso único, expiração configurável (padrão 15 min) e cooldown anti-abuso.
- [x] Vinculação/autocadastro seguro por e-mail verificado integrado ao fluxo de seleção de perfil (`IOEDU-0009`).
- [x] Scripts de verificação (`.agents/scripts/`) e suíte PHPUnit passando sem violações.
