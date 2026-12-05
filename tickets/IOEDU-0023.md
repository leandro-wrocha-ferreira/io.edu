TITULO: Mural de Avisos e Notificações Multi-Alvo com Leitura Individual
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0023-mural-avisos-notificacoes.md

DESCRIÇÃO:
Implementar um mural de avisos e notificações no sistema, permitindo que administradores e gestores enviem comunicados direcionados para múltiplos perfis de destinatários e que cada destinatário visualize seu próprio mural com controle individual de leitura (`read_at`).

ALVOS DE ENVIO SUPORTADOS:
1. Todos os alunos ativos da plataforma.
2. Apenas um aluno específico.
3. Apenas alguns alunos selecionados de um curso ou turma.
4. Todos os alunos matriculados em um curso ou turma.
5. Membros de um perfil administrativo (ex.: perfil de gestor recebe notificação individual para cada usuário vinculado ao perfil).

REGRA DE LEITURA INDIVIDUAL:
- Cada envio gera registros individuais na tabela pivô `announcement_recipients` (um registro por usuário destinatário, inicialmente com `read_at = NULL`).
- A notificação só é marcada como lida (`read_at`) quando o respectivo destinatário abre o aviso ou o marca explicitamente como visto, sem afetar o status de leitura dos demais destinatários.

CRITÉRIOS DE ACEITE:
- [x] Tabelas `announcements` e `announcement_recipients` criadas via migrations com FKs e índices adequados.
- [x] Envio funcionando para todos os 5 tipos de alvo definidos (todos os alunos, aluno específico, alunos selecionados de curso/turma, todos os alunos de curso/turma e perfil administrativo).
- [x] Marcação de leitura individual (`read_at`) por destinatário ao abrir ou marcar como visto, mantendo estado independente entre usuários.
- [x] Mural acessível na Área do Aluno (`/aluno/avisos`) e na Área Administrativa (`/admin/avisos` e `/admin/avisos/recebidos`) com contador de não lidas e badge visual.
- [x] Scripts de verificação (`.agents/scripts/`) e suíte PHPUnit (unitários 1:1 e feature tests) passando sem violações.
