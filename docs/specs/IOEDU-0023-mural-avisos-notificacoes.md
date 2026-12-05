TICKET: IOEDU-0023
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0019B, IOEDU-0019C

# Mural de Avisos e Notificações Multi-Alvo com Leitura Individual

## 1. Resumo e Escopo

- **Objetivo:** Implementar um mural de avisos e notificações no LMS (`io.edu`) permitindo que administradores e gestores enviem comunicados segmentados para cinco tipos de público-alvo (todos os alunos, aluno específico, alunos selecionados de um curso/turma, todos os alunos de um curso/turma e membros de um perfil administrativo), garantindo controle individual de leitura (`read_at`) por destinatário na tabela pivô `announcement_recipients`.
- **Referências:** [IOEDU-0023.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0023.md), [routes.php](file:///home/rocha/my-projects/io.edu/application/config/routes.php), [Middleware.php](file:///home/rocha/my-projects/io.edu/application/hooks/Middleware.php), [PermissionSlug.php](file:///home/rocha/my-projects/io.edu/application/domain/authorization/constants/PermissionSlug.php).

### Dentro do Escopo
- Criação das tabelas `announcements` e `announcement_recipients` com chaves estrangeiras, índice único de unicidade por destinatário e índice de contagem de não lidas.
- Camada de Domínio `app\domain\notification` (`Announcement`, `AnnouncementRecipient`, Value Objects `TargetType` e `AnnouncementPriority`, `AnnouncementRepositoryInterface`) e novas permissões em `PermissionSlug`.
- Camada de Aplicação `app\usecases\notification` cobrindo criação/disparo multi-alvo, listagem administrativa de avisos enviados, detalhamento com rastreamento de leitura por destinatário, exclusão lógica, caixa de entrada (mural) do usuário autenticado, contagem de não lidas e marcação individual de leitura.
- Camada de Infraestrutura (`Announcement_model`, `AnnouncementDto`, `AnnouncementRecipientDto`, `AnnouncementMapper`, além de consultas auxiliares de destinatários em `User_model` e `Enrollment_model`).
- Camada de Apresentação nas áreas Administrativa (`admin/announcements`) e do Aluno (`student/announcements`), incluindo badge/contador de notificações não lidas nos layouts `admin.php` e `student.php`.
- Testes unitários 1:1 para todos os Use Cases, mocks compartilhados e testes de feature HTTP/RBAC.

### Fora do Escopo
- Envio de e-mails transacionais, push notifications (WebPush/FCM) ou mensagens via WhatsApp/SMS.
- Respostas, comentários ou chat bidirecional dentro dos avisos.
- Agendamento futuro de publicação (`scheduled_at`) ou edição de avisos já disparados (avisos enviados são imutáveis para preservar integridade do que foi lido; podem apenas ser excluídos logicamente).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Alvos de Envio Suportados):** Todo aviso deve possuir exatamente um `TargetType` válido:
  1. `all_students`: resolve todos os usuários ativos (`is_active = 1` e `deleted_at IS NULL`) vinculados ao perfil `student` (`RoleSlug::STUDENT`).
  2. `single_student`: resolve exatamente um usuário ativo selecionado (`recipient_user_id`), validando que o usuário existe, está ativo e possui o perfil `student`.
  3. `selected_class_students`: resolve uma lista não vazia de `recipient_user_ids` filtrados dentro de um curso (`target_course_id`) ou turma (`target_class_id`). Cada usuário selecionado deve possuir matrícula ativa (`status = 'active'`) no curso/turma informado.
  4. `all_class_students`: resolve todos os usuários com matrícula ativa (`status = 'active'`) no curso (`target_course_id`) ou turma (`target_class_id`) informado. Quando `target_class_id` é informado, restringe à turma; quando apenas `target_course_id` é informado, abrange todas as turmas/matrículas ativas daquele curso.
  5. `admin_role`: resolve todos os usuários ativos (`is_active = 1` e `deleted_at IS NULL`) vinculados ao perfil administrativo (`target_role_id`) informado, exigindo que o perfil exista e não seja o perfil `student`.
- **RN-02 (Leitura Individual Estrita na Tabela Pivô):** Cada destinatário resolvido no momento do envio recebe um registro próprio em `announcement_recipients` com `read_at = NULL`. Ao abrir o detalhe de um aviso ou acionar "Marcar como visto", apenas o registro `(announcement_id, recipient_user_id)` correspondente ao usuário autenticado tem `read_at` preenchido com a data/hora atual. A leitura de um usuário jamais altera o estado `read_at` de outro usuário.
- **RN-03 (Idempotência da Leitura):** Se o destinatário abrir ou marcar novamente como lido um aviso que já possui `read_at !== NULL`, a operação é idempotente: retorna sucesso preservando o timestamp `read_at` original.
- **RN-04 (Deduplicação de Destinatários no Disparo):** Caso um usuário apareça mais de uma vez na resolução de alvos (ex.: múltiplas matrículas no mesmo curso ou seleção repetida no formulário), o `SendAnnouncementUseCase` deve deduplicar os IDs antes de persistir em `announcement_recipients`, garantindo apenas um registro por `(announcement_id, recipient_user_id)`.
- **RN-05 (Isolamento de Acesso ao Mural):** Um usuário só pode visualizar ou marcar como lido um aviso no seu mural se existir um registro em `announcement_recipients` cujo `recipient_user_id` seja igual ao seu próprio ID de sessão (`user_id`), e o aviso pai não esteja excluído (`deleted_at IS NULL`). Tentativa de acesso a aviso de terceiros lança `ForbiddenException` (`"You do not have permission to access this announcement"`).
- **RN-06 (Visibilidade do Remetente e Auditoria):** Administradores/gestores com permissão `notifications.view` podem visualizar a listagem de avisos enviados, o total de destinatários e quantos já leram (`read_count / total_recipients`), além da lista detalhada de destinatários com status (Lido em `read_at` / Não lido).
- **RN-07 (Notificações Recebidas por Perfil Administrativo):** Usuários autenticados com perfil administrativo ou gestor (que possuem `admin` ou perfil customizado em `admin/*`) também possuem acesso à sua caixa de avisos recebidos (`/admin/avisos/recebidos`) e contador de não lidas no topo do painel administrativo, atendendo ao alvo 5 (`admin_role`).
- **Caso de Borda 01 (Alvo Sem Destinatários Elegíveis):** Se a resolução do alvo não encontrar nenhum usuário ativo/matriculado elegível (ex.: turma sem alunos ativos ou perfil administrativo sem usuários ativos), o envio deve ser bloqueado e lançar `ValidationException` (`"No eligible recipients found for the selected target"`), sem criar registro órfão em `announcements`.
- **Caso de Borda 02 (Exclusão Lógica de Aviso):** Ao excluir um aviso (`DeleteAnnouncementUseCase`), aplica-se soft delete (`deleted_at`) em `announcements`. O aviso deixa imediatamente de aparecer nas caixas de entrada e contadores de não lidas dos destinatários, preservando histórico para auditoria no banco.
- **Caso de Borda 03 (Usuário Remetente Inativo ou Não Autenticado):** O `sender_id` é sempre extraído do usuário autenticado na sessão; nunca deve ser aceito via payload POST do formulário.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261130000008_create_announcements_tables.php` (`Migration_Create_announcements_tables`)
  - `application/migrations/20261130000009_add_announcements_foreign_keys.php` (`Migration_Add_announcements_foreign_keys`)
  - `application/migrations/20261130000010_seed_notification_permissions.php` (`Migration_Seed_notification_permissions`)
- **Tabela(s) e Colunas:**
  - `announcements`:
    - `id` (`INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `sender_id` (`INT(11) UNSIGNED NOT NULL`)
    - `title` (`VARCHAR(200) NOT NULL`)
    - `body` (`TEXT NOT NULL`)
    - `priority` (`VARCHAR(20) NOT NULL DEFAULT 'normal'`) — valores: `normal`, `important`, `urgent`
    - `target_type` (`VARCHAR(40) NOT NULL`) — valores: `all_students`, `single_student`, `selected_class_students`, `all_class_students`, `admin_role`
    - `target_course_id` (`INT(11) UNSIGNED NULL`)
    - `target_class_id` (`INT(11) UNSIGNED NULL`)
    - `target_role_id` (`INT(11) UNSIGNED NULL`)
    - `created_at` (`DATETIME NOT NULL`)
    - `updated_at` (`DATETIME NULL`)
    - `deleted_at` (`DATETIME NULL`)
  - `announcement_recipients`:
    - `id` (`INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `announcement_id` (`INT(11) UNSIGNED NOT NULL`)
    - `recipient_user_id` (`INT(11) UNSIGNED NOT NULL`)
    - `read_at` (`DATETIME NULL`)
    - `created_at` (`DATETIME NOT NULL`)
- **Índices e Constraints:**
  - `uq_announcement_recipient`: índice único em `announcement_recipients(announcement_id, recipient_user_id)` para impedir entregas duplicadas e acelerar lookup individual.
  - `idx_announcement_recipients_unread`: índice composto em `announcement_recipients(recipient_user_id, read_at)` para contagem rápida de notificações não lidas.
  - `idx_announcements_deleted_created`: índice em `announcements(deleted_at, created_at)`.
  - Chaves estrangeiras (em migration separada):
    - `fk_announcements_sender_id`: `announcements.sender_id` → `users.id` (`ON DELETE RESTRICT ON UPDATE CASCADE`)
    - `fk_announcements_target_course_id`: `announcements.target_course_id` → `courses.id` (`ON DELETE SET NULL ON UPDATE CASCADE`)
    - `fk_announcements_target_class_id`: `announcements.target_class_id` → `course_classes.id` (`ON DELETE SET NULL ON UPDATE CASCADE`)
    - `fk_announcements_target_role_id`: `announcements.target_role_id` → `roles.id` (`ON DELETE SET NULL ON UPDATE CASCADE`)
    - `fk_announcement_recipients_announcement_id`: `announcement_recipients.announcement_id` → `announcements.id` (`ON DELETE CASCADE ON UPDATE CASCADE`)
    - `fk_announcement_recipients_recipient_user_id`: `announcement_recipients.recipient_user_id` → `users.id` (`ON DELETE CASCADE ON UPDATE CASCADE`)

---

## 4. Camada de Domínio

> Namespace base: `app\domain\notification` (`application/domain/notification/`).

- **Entities:**
  - `application/domain/notification/Announcement.php` — métodos `create(int $sender_id, string $title, string $body, AnnouncementPriority $priority, TargetType $target_type, ?int $target_course_id = null, ?int $target_class_id = null, ?int $target_role_id = null): self`, `reconstitute(...)`, `soft_delete(): void`. Valida invariantes: título não vazio (máx. 200 caracteres), corpo não vazio, obrigatoriedade de `target_course_id` ou `target_class_id` quando `target_type` for `all_class_students` ou `selected_class_students`, e obrigatoriedade de `target_role_id` quando `target_type` for `admin_role`.
  - `application/domain/notification/AnnouncementRecipient.php` — representa a entrega individual na tabela pivô (`id`, `announcement_id`, `recipient_user_id`, `read_at`, `created_at`). Métodos `create(int $announcement_id, int $recipient_user_id): self`, `reconstitute(...)`, `mark_as_read(): void` (define `read_at = new DateTime()` somente se ainda for `null`), `is_read(): bool`.
- **Value Objects:**
  - `application/domain/notification/value_objects/TargetType.php` — imutável, implementa `__toString()`. Constantes: `ALL_STUDENTS = 'all_students'`, `SINGLE_STUDENT = 'single_student'`, `SELECTED_CLASS_STUDENTS = 'selected_class_students'`, `ALL_CLASS_STUDENTS = 'all_class_students'`, `ADMIN_ROLE = 'admin_role'`, e `TargetType::ALL`. Lança `ValidationException` (`"Invalid announcement target type"`) se valor inválido.
  - `application/domain/notification/value_objects/AnnouncementPriority.php` — imutável, implementa `__toString()`. Constantes: `NORMAL = 'normal'`, `IMPORTANT = 'important'`, `URGENT = 'urgent'`, e `AnnouncementPriority::ALL`. Lança `ValidationException` (`"Invalid announcement priority"`) se valor inválido.
- **Constants / Enums:**
  - Atualizar `application/domain/authorization/constants/PermissionSlug.php` adicionando:
    - `NOTIFICATIONS_VIEW = 'notifications.view'`
    - `NOTIFICATIONS_CREATE = 'notifications.create'`
    - `NOTIFICATIONS_DELETE = 'notifications.delete'`
    - Incluir os três slugs em `PermissionSlug::ALL`.
- **Exceções Semânticas & Traduções:**
  - Mapear as frases canônicas em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `ValidationException`: `"Announcement title cannot be empty"` → `"O título do aviso não pode estar vazio."`
    - `ValidationException`: `"Announcement title cannot exceed 200 characters"` → `"O título do aviso não pode exceder 200 caracteres."`
    - `ValidationException`: `"Announcement body cannot be empty"` → `"A mensagem do aviso não pode estar vazia."`
    - `ValidationException`: `"Invalid announcement target type"` → `"Tipo de destinatário do aviso inválido."`
    - `ValidationException`: `"Invalid announcement priority"` → `"Prioridade do aviso inválida."`
    - `ValidationException`: `"Course or class is required for this target type"` → `"Curso ou turma é obrigatório para este tipo de destinatário."`
    - `ValidationException`: `"Administrative role is required for this target type"` → `"O perfil administrativo é obrigatório para este tipo de destinatário."`
    - `ValidationException`: `"At least one student must be selected"` → `"Ao menos um aluno deve ser selecionado."`
    - `ValidationException`: `"Selected role is not an administrative role"` → `"O perfil selecionado não é um perfil administrativo."`
    - `ValidationException`: `"No eligible recipients found for the selected target"` → `"Nenhum destinatário elegível encontrado para o público selecionado."`
    - `NotFoundException`: `"Announcement not found"` → `"Aviso não encontrado."`
    - `ForbiddenException`: `"You do not have permission to access this announcement"` → `"Você não tem permissão para acessar este aviso."`
- **Repository Interfaces:**
  - `application/domain/notification/repositories/AnnouncementRepositoryInterface.php`:
    - `find_by_id(int $id): ?Announcement`
    - `create(Announcement $announcement): Announcement`
    - `delete(Announcement $announcement): Announcement`
    - `create_recipients_batch(int $announcement_id, array $recipient_user_ids): void`
    - `find_paginated(int $start, int $length, string $search, string $order_col, string $order_dir, ?string $target_type = null): array`
    - `find_recipients_status_by_announcement(int $announcement_id): array`
    - `find_recipient_record(int $announcement_id, int $recipient_user_id): ?AnnouncementRecipient`
    - `save_recipient(AnnouncementRecipient $recipient): AnnouncementRecipient`
    - `find_inbox_by_user(int $recipient_user_id, int $start, int $length, ?bool $only_unread = null): array`
    - `count_unread_by_user(int $recipient_user_id): int`
  - Extensões pontuais em interfaces existentes (sem quebrar contratos atuais):
    - `application/domain/identity/repositories/UserRepositoryInterface.php`: adicionar `find_active_ids_by_role_slug(string $role_slug): array`, `find_active_ids_by_role_id(int $role_id): array` e `search_active_students(string $search = '', int $limit = 50): array`.
    - `application/domain/enrollment/repositories/EnrollmentRepositoryInterface.php`: adicionar `find_active_student_ids_by_course_or_class(?int $course_id, ?int $class_id): array` e `find_active_students_by_course_or_class(?int $course_id, ?int $class_id): array`.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\notification` (`application/usecases/notification/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `SendAnnouncementUseCase` | `AnnouncementRepositoryInterface`, `UserRepositoryInterface`, `RoleRepositoryInterface`, `EnrollmentRepositoryInterface`, `CourseRepositoryInterface`, `ClassRepositoryInterface` | Valida o `TargetType` e `AnnouncementPriority`, resolve e deduplica os `recipient_user_ids` elegíveis conforme a regra do alvo (1 a 5), persiste `Announcement` e insere registros individuais em `announcement_recipients` com `read_at = NULL`. | `ValidationException`, `NotFoundException` (`"Course not found"`, `"User not found"`, `"Role not found"`, `"No eligible recipients found for the selected target"`) |
| `ListSentAnnouncementsUseCase` | `AnnouncementRepositoryInterface` | Lista avisos enviados paginados para o DataTables administrativo, retornando contagem total de destinatários e total já lido por aviso. | Nenhuma |
| `GetAnnouncementDetailUseCase` | `AnnouncementRepositoryInterface` | Busca o aviso pelo ID e a lista de destinatários com status individual de leitura (`read_at`) para auditoria no painel administrativo. | `NotFoundException` (`"Announcement not found"`) |
| `DeleteAnnouncementUseCase` | `AnnouncementRepositoryInterface` | Realiza soft delete (`deleted_at`) no aviso, removendo-o dos murais dos destinatários. | `NotFoundException` (`"Announcement not found"`) |
| `ListUserInboxAnnouncementsUseCase` | `AnnouncementRepositoryInterface` | Lista os avisos destinados ao usuário autenticado (`recipient_user_id`), ordenados do mais recente ao mais antigo, com flag `is_read` e filtro opcional apenas não lidos. | Nenhuma |
| `ReadUserAnnouncementUseCase` | `AnnouncementRepositoryInterface` | Busca o aviso ativo e o registro pivô do usuário em `announcement_recipients`; valida pertencimento, invoca `$recipient->mark_as_read()` (idempotente) e persiste `read_at` individual. | `NotFoundException` (`"Announcement not found"`), `ForbiddenException` (`"You do not have permission to access this announcement"`) |
| `CountUnreadAnnouncementsUseCase` | `AnnouncementRepositoryInterface` | Retorna o total de avisos não lidos (`read_at IS NULL` e `announcements.deleted_at IS NULL`) do usuário autenticado para exibição do badge no layout. | Nenhuma |
| `ListAnnouncementTargetOptionsUseCase` | `CourseRepositoryInterface`, `ClassRepositoryInterface`, `RoleRepositoryInterface`, `UserRepositoryInterface`, `EnrollmentRepositoryInterface` | Fornece os dados auxiliares para o formulário de envio (cursos ativos, turmas, perfis administrativos elegíveis e busca AJAX de alunos por nome/e-mail ou por curso/turma). | Nenhuma |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/Announcement_model.php` — implementa `AnnouncementRepositoryInterface`, estende `MY_Model`, utiliza Query Builder explícito para `announcements` e `announcement_recipients` (sem queries diretas em controllers), realizando batch insert de destinatários dentro de transação na criação do aviso.
  - `application/models/User_model.php` — implementar `find_active_ids_by_role_slug()`, `find_active_ids_by_role_id()` e `search_active_students()`.
  - `application/models/Enrollment_model.php` — implementar `find_active_student_ids_by_course_or_class()` e `find_active_students_by_course_or_class()` juntando `enrollments` (`status = 'active'`, `deleted_at IS NULL`) com `users` (`is_active = 1`, `deleted_at IS NULL`).
- **Database DTOs:**
  - `application/models/dtos/AnnouncementDto.php`
  - `application/models/dtos/AnnouncementRecipientDto.php`
- **Mappers:**
  - `application/models/mappers/AnnouncementMapper.php` — conversão bidirecional entre `Announcement` / `AnnouncementRecipient` e os respectivos DTOs/rows do banco.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `admin/avisos` → `admin/announcements/index` (Mural / Histórico de avisos enviados)
  - `admin/avisos/dados` → `admin/announcements/ajax_data` (DataTables server-side)
  - `admin/avisos/novo` → `admin/announcements/create` (Formulário multi-alvo GET/POST)
  - `admin/avisos/alunos-opcoes` → `admin/announcements/ajax_students` (Busca AJAX de alunos por termo, curso ou turma)
  - `admin/avisos/(:num)` → `admin/announcements/detail/$1` (Detalhes e rastreamento de leitura por destinatário)
  - `admin/avisos/excluir/(:num)` → `admin/announcements/delete/$1` (Exclusão lógica)
  - `admin/avisos/recebidos` → `admin/announcements/inbox` (Mural de notificações recebidas pelo membro administrativo/gestor)
  - `admin/avisos/recebidos/(:num)` → `admin/announcements/read_inbox/$1` (Abre aviso e marca `read_at` individual)
  - `admin/avisos/recebidos/marcar-lido/(:num)` → `admin/announcements/mark_as_read/$1` (AJAX POST marcação individual)
  - `aluno/avisos` → `student/announcements/index` (Mural de avisos do aluno)
  - `aluno/avisos/(:num)` → `student/announcements/detail/$1` (Abre aviso e marca `read_at` individual)
  - `aluno/avisos/marcar-lido/(:num)` → `student/announcements/mark_as_read/$1` (AJAX POST marcação individual)
  - `aluno/avisos/nao-lidas` → `student/announcements/unread_count` (AJAX GET contador de não lidas)
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - `admin/avisos` e `admin/avisos/dados` e `admin/avisos/(:num)` → `PermissionSlug::NOTIFICATIONS_VIEW`
  - `admin/avisos/novo` e `admin/avisos/alunos-opcoes` → `PermissionSlug::NOTIFICATIONS_CREATE`
  - `admin/avisos/excluir` → `PermissionSlug::NOTIFICATIONS_DELETE`
  - `admin/avisos/recebidos` (e sub-rotas `read_inbox`, `mark_as_read`) → acessível a qualquer usuário autenticado na área `admin` (não exige `NOTIFICATIONS_CREATE`, apenas sessão ativa no painel administrativo para que gestores recebam e leiam seus avisos individuais).
  - `aluno/avisos` (e sub-rotas) → protegido pela regra padrão de `Middleware.php` para `$primary_segment === 'aluno'` (`RoleSlug::STUDENT` ou `RoleSlug::ADMIN`).
- **Controllers (`application/controllers/`):**
  - `application/controllers/admin/Announcements.php` (`extends MY_Controller`, sem `try...catch` manual, sem chamadas diretas a Model, `$this->form_validation->run() === TRUE` na action `create()`, renderização única ao final).
  - `application/controllers/student/Announcements.php` (`extends MY_Controller`, listagem do mural, abertura com marcação individual e endpoint JSON via `json_response()`).
- **Views & UI (`application/views/`):**
  - `application/views/admin/announcements/index.php` — listagem com `.edu-card`, DataTables, filtros por tipo de alvo e indicador de taxa de leitura (`X / Y lidos`).
  - `application/views/admin/announcements/create.php` — formulário com seleção dinâmica dos 5 tipos de alvo (todos os alunos, aluno específico, alunos selecionados de curso/turma, todos os alunos de curso/turma, perfil administrativo), utilizando componentes `.edu-form-control`, `.edu-select`, tokens `--edu-*` e classes `animate-fade-up` / `animate-fade-up animate-delay-1`.
  - `application/views/admin/announcements/detail.php` — conteúdo do aviso enviado + tabela individual de destinatários com badge `Lido em dd/mm/aaaa HH:ii` ou `Não lido`.
  - `application/views/admin/announcements/inbox.php` — mural de avisos recebidos pelo gestor/admin com destaque visual para não lidos e botão "Marcar como visto".
  - `application/views/student/announcements/index.php` — mural de avisos do aluno com cards ordenados por data, badge de prioridade (`Normal`, `Importante`, `Urgente`), indicador visual de não lido, filtro (Todos / Não lidos) e botão "Marcar como visto".
  - `application/views/student/announcements/detail.php` — visualização completa do comunicado (marcação automática de `read_at` na abertura).
  - Atualização em `application/views/layout/admin.php` (item "Mural de Avisos" no menu lateral + ícone de sino na topbar com badge de não lidas apontando para `admin/avisos/recebidos`) e `application/views/layout/student.php` (link "Avisos" na navbar com badge de não lidas apontando para `aluno/avisos`). Para respeitar limites de camada sem consulta direta a models na view, o contador de não lidas pode ser injetado via `MY_Controller` usando `CountUnreadAnnouncementsUseCase` ou consultado via endpoint AJAX leve ao carregar o layout.
- **JavaScript (`public/assets/js/`):**
  - `public/assets/js/admin-announcements-create.js` — alterna os campos dinâmicos de público-alvo no formulário (curso, turma, busca/seleção múltipla de alunos ou perfil administrativo) e carrega alunos elegíveis via AJAX.
  - `public/assets/js/announcements-inbox.js` — gerencia ação AJAX de "Marcar como visto" atualizando o card e decrementando o badge do contador sem recarregar a página.
- **Mapa de Telas Stitch (se aplicável):**
  - Não aplicável (telas construídas diretamente com os componentes canônicos `.edu-*` e tokens `--edu-*` existentes do projeto).

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/notification/SendAnnouncementUseCaseTest.php` — valida todos os 5 tipos de alvo, deduplicação de destinatários, validação de perfil não-estudante no alvo `admin_role`, erro quando não há destinatários elegíveis e criação com `read_at = null`.
  - `tests/unit/usecases/notification/ListSentAnnouncementsUseCaseTest.php` — paginação, filtro por `target_type` e retorno de totais de leitura.
  - `tests/unit/usecases/notification/GetAnnouncementDetailUseCaseTest.php` — detalhamento existente e `NotFoundException` para ID inexistente.
  - `tests/unit/usecases/notification/DeleteAnnouncementUseCaseTest.php` — soft delete bem-sucedido e `NotFoundException`.
  - `tests/unit/usecases/notification/ListUserInboxAnnouncementsUseCaseTest.php` — listagem isolada por usuário e filtro `only_unread`.
  - `tests/unit/usecases/notification/ReadUserAnnouncementUseCaseTest.php` — valida que ao usuário A ler o aviso, apenas o registro de A recebe `read_at`, mantendo o de B como `null`; valida idempotência na releitura e `ForbiddenException` quando usuário C não é destinatário.
  - `tests/unit/usecases/notification/CountUnreadAnnouncementsUseCaseTest.php` — contagem correta de não lidos.
  - `tests/unit/usecases/notification/ListAnnouncementTargetOptionsUseCaseTest.php` — retorno de cursos, turmas, perfis administrativos e alunos elegíveis.
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `MockAnnouncementRepository.php` — simulando rows em memória de `announcements` e `announcement_recipients` com mapeamento via `AnnouncementMapper` e `AnnouncementDto` / `AnnouncementRecipientDto`.
  - Atualizar `MockUserRepository.php` e `MockEnrollmentRepository.php` com os novos métodos de consulta de destinatários.
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/AdminAnnouncementsTest.php` — valida RBAC (`notifications.view`, `notifications.create`, `notifications.delete`), criação via POST para múltiplos alvos, exibição de status de leitura por destinatário e recebimento em `/admin/avisos/recebidos`.
  - `tests/feature/StudentAnnouncementsTest.php` — valida isolamento de acesso (aluno não vê nem marca aviso de outro aluno), abertura marcando `read_at` individual e endpoint AJAX `marcar-lido`.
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
1. Migrations e schema do banco de dados (`announcements`, `announcement_recipients`, FKs, índices e seed de permissões `notifications.*`).
2. Camada de Domínio (`Announcement`, `AnnouncementRecipient`, `TargetType`, `AnnouncementPriority`, `PermissionSlug`, `exceptions_lang.php` e `AnnouncementRepositoryInterface` + extensões em `UserRepositoryInterface` / `EnrollmentRepositoryInterface`).
3. Camada de Infraestrutura (`AnnouncementDto`, `AnnouncementRecipientDto`, `AnnouncementMapper`, `Announcement_model`, atualizações em `User_model` e `Enrollment_model` + `composer dump-autoload`).
4. Camada de Aplicação (8 Use Cases em `application/usecases/notification/` + `MockAnnouncementRepository` + Testes Unitários 1:1).
5. Camada de Apresentação (Rotas em `routes.php`, mapa RBAC em `Middleware.php`, Controllers `admin/Announcements` e `student/Announcements`, Views `.edu-*`, badges nos layouts `admin.php`/`student.php`, scripts JS + Feature Tests).
6. Auditoria final com scripts de verificação em `.agents/scripts/` e suíte PHPUnit completa.

### Critérios de Aceite
- [x] Envio de avisos funcionando para os 5 tipos de alvo: todos os alunos, aluno específico, alunos selecionados de curso/turma, todos os alunos de curso/turma e membros de perfil administrativo.
- [x] Regra de leitura individual garantida: cada destinatário possui registro próprio em `announcement_recipients` e `read_at` é preenchido exclusivamente para o usuário que abriu ou marcou o aviso como visto.
- [x] Permissões RBAC (`notifications.view`, `notifications.create`, `notifications.delete`) aplicadas no `Middleware.php` e validadas para rotas administrativas.
- [x] Views do painel administrativo e do aluno aderentes ao Design System `.edu-*`, tokens `--edu-*` (Light/Dark) e classes `animate-fade-up`.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
