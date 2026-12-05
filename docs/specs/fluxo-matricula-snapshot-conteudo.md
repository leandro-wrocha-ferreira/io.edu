TICKET: N/A
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0019C

# Fluxo de Matrícula do Aluno e Snapshot Imutável de Conteúdo Obrigatório

## 1. Resumo e Escopo

- **Objetivo:** Modelar e implementar o fluxo completo de matrícula (`Enrollment`) do aluno em cursos ativos — substituindo dados estáticos da área do aluno (`aluno/painel` e guarda de acesso em `aluno/aula/(:num)`) — garantindo que, no momento exato da compra/matrícula, seja gerado um **snapshot imutável do conteúdo obrigatório** do curso (módulos publicados, seções/aulas publicadas e blocos com `is_required = 1`), protegendo o aluno contra alterações curriculares posteriores.
- **Referências:**
  - Estrutura curricular base: `application/migrations/20261008000001_create_course_modules.php`, `20261008000002_create_course_lessons.php`, `20261008000003_create_lesson_blocks.php`, `20261009000002_add_is_required_to_lesson_blocks.php`.
  - Turmas: `application/migrations/20261129000001_create_course_classes.php` e `docs/specs/IOEDU-0019C-gestao-turmas.md`.
  - Área do aluno: `application/controllers/student/Dashboard.php`, `application/views/student/dashboard.php`.
  - Spec irmã de vendas/financeiro: `docs/specs/fluxo-vendas-aluno-cursos-ativos.md`.

### Dentro do Escopo
- Modelagem e migrations das tabelas `enrollments` e `enrollment_curriculum_snapshots` (e respectivas chaves estrangeiras em migration separada).
- Camada de Domínio (`app\domain\enrollment\`): Entidades `Enrollment` e `EnrollmentCurriculumSnapshot`, Value Object `EnrollmentStatus`, `EnrollmentOrigin`, Exceções semânticas e Repository Interfaces.
- Camada de Infraestrutura: DTOs, Mappers e Models (`Enrollment_model`, `Enrollment_curriculum_snapshot_model`).
- Camada de Aplicação (`app\usecases\enrollment\`): criação de matrícula com captura atômica do snapshot de conteúdo obrigatório, ativação/expiração, atualização de ciclo de vida (suspensão, cancelamento, estorno), consulta do currículo obrigatório congelado, painel dinâmico do aluno e guarda de acesso à sala de aula.
- Camada de Apresentação: atualização de `student/Dashboard.php` e `application/views/student/dashboard.php` para consumo 100% dinâmico do banco.
- Testes unitários 1:1 para todos os Use Cases e Feature Tests para painel e guarda de acesso da sala de aula.

### Fora do Escopo
- Gateway de pagamento, checkout financeiro, pedidos, cobranças e webhooks (especificados em `docs/specs/fluxo-vendas-aluno-cursos-ativos.md`).
- Rastreamento granular de conclusão de blocos pelo aluno (tabela de progresso por bloco) e emissão de certificado em PDF (que consumirão `enrollment_curriculum_snapshots` como fonte autoritativa de obrigatoriedade em demanda futura).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Momento Exato da Captura do Snapshot):**
  - O snapshot do conteúdo obrigatório **deve ser capturado no momento da criação da matrícula (compra/inscrição)**, independentemente de a matrícula nascer como `pending_payment` (PIX/Boleto) ou `active` (gratuito ou cartão aprovado na hora).
  - Isso garante que, mesmo se o administrador editar módulos, seções/aulas ou marcar novos blocos como obrigatórios entre a geração do boleto/PIX e sua compensação, o contrato pedagógico do aluno permanece fiel ao instante da compra.
- **RN-02 (Imutabilidade e Idempotência do Snapshot):**
  - Cada registro em `enrollments` possui no máximo **um** registro em `enrollment_curriculum_snapshots` (`UNIQUE KEY` em `enrollment_id`).
  - Uma vez persistido, o snapshot **nunca** é sobrescrito ou recalculado, mesmo em renovações de assinatura ou alterações no curso base.
- **RN-03 (Critério de Filtragem do Conteúdo Obrigatório):**
  - O snapshot armazena a árvore hierárquica **Módulos → Seções (Aulas) → Blocos** considerando exclusivamente:
    1. Módulos com `status = 'published'` e `deleted_at IS NULL`, ordenados por `sort_order ASC, id ASC`.
    2. Seções/Aulas (`course_lessons`) vinculadas ao módulo com `status = 'published'` e `deleted_at IS NULL`, ordenadas por `sort_order ASC, id ASC`.
    3. Blocos (`lesson_blocks`) vinculados à aula com `is_required = 1` e `deleted_at IS NULL`, ordenados por `sort_order ASC, id ASC`.
  - Se uma seção/aula não possuir nenhum bloco obrigatório (`is_required = 1`), ela **não** entra no snapshot obrigatório.
  - Se um módulo não possuir nenhuma seção/aula com blocos obrigatórios, ele **não** entra no snapshot obrigatório.
  - Para cada bloco obrigatório capturado, o JSON do snapshot preserva `block_id`, `type`, `is_required` (`true`), `sort_order` e metadados essenciais daquele tipo no momento da compra (ex.: `title`, `video_min_completion_percentage` do curso quando `type = 'video'`).
- **RN-04 (Unicidade de Matrícula Ativa ou Pendente):**
  - Um aluno (`user_id`) não pode possuir duas matrículas simultâneas com status `active` ou `pending_payment` para o mesmo `course_id`. Caso já exista uma ativa, lançar `ConflictException("Student is already enrolled in this course")`.
- **RN-05 (Capacidade de Turma — `CourseClass`):**
  - Quando `class_id` é informado na criação da matrícula, o Use Case deve validar que a turma pertence ao `course_id`, está com status `open_enrollment` dentro da janela (`enrollment_starts_at` / `enrollment_ends_at`) e, caso `enrollment_limit_type = 'limited'`, verificar `count_occupied_seats_by_class($class_id) < max_students` sob lock pessimista (`FOR UPDATE` em `course_classes`).
- **RN-06 (Ciclo de Vida e Cálculo de Expiração):**
  - Transições válidas de `EnrollmentStatus`:
    - `pending_payment` → `active` (pagamento confirmado) ou `canceled` (falha/expiração do pagamento).
    - `active` → `suspended` (atraso em assinatura), `expired` (fim do prazo de acesso), `canceled`, `refunded` (estorno/chargeback).
    - `suspended` → `active` (regularização de ciclo da assinatura), `canceled`, `refunded`.
  - Ao ativar (`activate()`):
    - Para origem `free` ou `one_time`: se `courses.access_period_type = 'lifetime'`, `expires_at = NULL`; se `'limited_time'`, `expires_at = activated_at + courses.access_days` dias.
    - Para origem `subscription`: `expires_at` recebe a data de término do ciclo pago vigente (`cycle_ends_at`).
- **RN-07 (Guarda de Acesso à Sala de Aula):**
  - O acesso à rota `/aluno/aula/(:num)` exige matrícula com `status = 'active'` e `expires_at IS NULL OR expires_at > NOW()`. Matrículas `pending_payment`, `suspended`, `expired`, `canceled` ou `refunded` devem ter acesso bloqueado (`ForbiddenException("You do not have an active enrollment for this course")`).
- **Caso de Borda 01 (Curso Ativo Sem Conteúdo Obrigatório):**
  - Se um curso ativo disponível para venda possuir apenas blocos opcionais (`is_required = 0`) ou ainda não possuir módulos publicados com blocos obrigatórios, o snapshot ainda assim é criado com `total_required_modules = 0`, `total_required_lessons = 0`, `total_required_blocks = 0` e `modules = []`, garantindo o registro formal de que zero itens eram obrigatórios na data da compra.
- **Caso de Borda 02 (Turma com Overrides Curriculares):**
  - Caso a tabela `class_lesson_overrides` (prevista em `IOEDU-0019D`) exista no banco e `class_id` seja informado, aulas marcadas como `hide_lesson` para aquela turma não devem compor o snapshot. Enquanto `IOEDU-0019D` não estiver implementada, o leitor curricular usa diretamente a grade publicada do curso base.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261130000001_create_enrollments_and_snapshots.php` (`Migration_Create_enrollments_and_snapshots`)
  - `application/migrations/20261130000002_add_enrollments_and_snapshots_foreign_keys.php` (`Migration_Add_enrollments_and_snapshots_foreign_keys`)
  - *Nota de coordenação:* A criação das tabelas financeiras (`payment_customers`, `orders`, `subscriptions`, `subscription_cycles`, `charges`, `payment_webhook_events`) ocorre na spec `fluxo-vendas-aluno-cursos-ativos.md` (`20261130000003` e `20261130000004`, com a FK de `enrollments.order_id` e `enrollments.subscription_id` adicionada na migration de FKs do fluxo financeiro para evitar dependência circular).

- **Tabela `enrollments`:**
  - `id` (INT unsigned AI, PK)
  - `user_id` (INT unsigned, NOT NULL)
  - `course_id` (INT unsigned, NOT NULL)
  - `class_id` (INT unsigned, NULL)
  - `order_id` (INT unsigned, NULL)
  - `subscription_id` (INT unsigned, NULL)
  - `origin` (ENUM `'free'`, `'one_time'`, `'subscription'`, `'manual'`, NOT NULL)
  - `status` (ENUM `'pending_payment'`, `'active'`, `'suspended'`, `'expired'`, `'canceled'`, `'refunded'`, NOT NULL, DEFAULT `'pending_payment'`)
  - `starts_at` (DATETIME, NULL)
  - `expires_at` (DATETIME, NULL)
  - `activated_at` (DATETIME, NULL)
  - `suspended_at` (DATETIME, NULL)
  - `canceled_at` (DATETIME, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)
  - `deleted_at` (DATETIME, NULL)

- **Tabela `enrollment_curriculum_snapshots`:**
  - `id` (INT unsigned AI, PK)
  - `enrollment_id` (INT unsigned, NOT NULL, UNIQUE)
  - `course_id` (INT unsigned, NOT NULL)
  - `class_id` (INT unsigned, NULL)
  - `snapshot_version` (INT unsigned, NOT NULL, DEFAULT 1)
  - `total_required_modules` (INT unsigned, NOT NULL, DEFAULT 0)
  - `total_required_lessons` (INT unsigned, NOT NULL, DEFAULT 0)
  - `total_required_blocks` (INT unsigned, NOT NULL, DEFAULT 0)
  - `curriculum_snapshot` (JSON, NOT NULL — estrutura imutável contendo `course_id`, `class_id`, `captured_at`, `video_min_completion_percentage` e array hierárquico `modules` → `lessons` → `blocks`)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)

- **Índices e Constraints:**
  - `enrollments`:
    - `INDEX idx_enrollments_user_course_status (user_id, course_id, status)`
    - `INDEX idx_enrollments_class_status (class_id, status)`
    - `INDEX idx_enrollments_order (order_id)`
    - `INDEX idx_enrollments_subscription (subscription_id)`
    - `INDEX idx_enrollments_deleted_at (deleted_at)`
  - `enrollment_curriculum_snapshots`:
    - `UNIQUE KEY uq_enroll_snap_enrollment (enrollment_id)`
    - `INDEX idx_enroll_snap_course (course_id)`
  - Foreign Keys (migration `20261130000002_add_enrollments_and_snapshots_foreign_keys.php`):
    - `fk_enrollments_user_id` → `users(id)` (`ON DELETE RESTRICT ON UPDATE CASCADE`)
    - `fk_enrollments_course_id` → `courses(id)` (`ON DELETE RESTRICT ON UPDATE CASCADE`)
    - `fk_enrollments_class_id` → `course_classes(id)` (`ON DELETE SET NULL ON UPDATE CASCADE`)
    - `fk_enroll_snap_enrollment_id` → `enrollments(id)` (`ON DELETE CASCADE ON UPDATE CASCADE`)
    - `fk_enroll_snap_course_id` → `courses(id)` (`ON DELETE RESTRICT ON UPDATE CASCADE`)

---

## 4. Camada de Domínio

> Namespace base: `app\domain\enrollment` (`application/domain/enrollment/`).

- **Entities:**
  - `application/domain/enrollment/Enrollment.php` — `create_pending()`, `create_free()`, `create_manual()`, `activate(?DateTime $expires_at)`, `suspend()`, `cancel()`, `expire()`, `mark_refunded()`, `is_currently_active(?DateTime $reference = null)`.
  - `application/domain/enrollment/EnrollmentCurriculumSnapshot.php` — `create(int $enrollment_id, int $course_id, ?int $class_id, array $modules_tree)` (calcula automaticamente `total_required_modules`, `total_required_lessons`, `total_required_blocks`, garante que apenas itens obrigatórios componham a árvore e mantém imutabilidade após criação).
- **Value Objects:**
  - `application/domain/enrollment/value_objects/EnrollmentStatus.php` — `pending_payment`, `active`, `suspended`, `expired`, `canceled`, `refunded`; imutável, implementa `__toString()`.
  - `application/domain/enrollment/value_objects/EnrollmentOrigin.php` — `free`, `one_time`, `subscription`, `manual`; imutável, implementa `__toString()`.
- **Exceções Semânticas & Traduções (`application/language/english/exceptions_lang.php` e `portuguese-brazilian/exceptions_lang.php`):**
  - `"Enrollment not found"` (`NotFoundException`)
  - `"Enrollment curriculum snapshot not found"` (`NotFoundException`)
  - `"Enrollment curriculum snapshot already exists"` (`ConflictException`)
  - `"Student is already enrolled in this course"` (`ConflictException`)
  - `"Invalid enrollment status"` (`ValidationException`)
  - `"Invalid enrollment origin"` (`ValidationException`)
  - `"Invalid enrollment status transition"` (`ConflictException`)
  - `"Selected class is not accepting enrollments"` (`ValidationException`)
  - `"Selected class has reached maximum student capacity"` (`ConflictException`)
  - `"You do not have an active enrollment for this course"` (`ForbiddenException`)
- **Repository Interfaces:**
  - `application/domain/enrollment/repositories/EnrollmentRepositoryInterface.php` — `find_by_id()`, `find_by_order_id()`, `find_by_subscription_id()`, `find_active_or_pending_by_user_and_course()`, `find_all_by_user()`, `count_occupied_seats_by_class()`, `save()`.
  - `application/domain/enrollment/repositories/EnrollmentCurriculumSnapshotRepositoryInterface.php` — `find_by_enrollment_id()`, `save()`.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\enrollment` (`application/usecases/enrollment/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `CreateEnrollmentWithSnapshotUseCase` | `EnrollmentRepositoryInterface`, `EnrollmentCurriculumSnapshotRepositoryInterface`, `CourseRepositoryInterface`, `ClassRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface`, `LessonBlockRepositoryInterface` | Valida unicidade de matrícula, valida/trava vaga da turma (`find_by_id_for_update`), cria `Enrollment` (`pending_payment` ou `active` se gratuito/manual), constrói a árvore publicada e obrigatória (`published` modules → `published` lessons → `is_required = 1` blocks) e persiste `EnrollmentCurriculumSnapshot` imutável. Projetado para compor dentro da transação do `CheckoutCourseUseCase` ou ser chamado diretamente em matrícula manual. | `NotFoundException`, `ValidationException`, `ConflictException` |
| `ActivateEnrollmentUseCase` | `EnrollmentRepositoryInterface`, `CourseRepositoryInterface` | Localiza a matrícula, calcula `expires_at` conforme `CourseAccessPeriod` (ou `cycle_ends_at` para assinatura) e executa `$enrollment->activate($expires_at)`. | `NotFoundException`, `ConflictException` |
| `UpdateEnrollmentStatusUseCase` | `EnrollmentRepositoryInterface` | Aplica transições de ciclo de vida (`suspend`, `cancel`, `expire`, `mark_refunded`) disparadas por webhooks ou expiração. | `NotFoundException`, `ConflictException` |
| `GetEnrollmentMandatoryCurriculumUseCase` | `EnrollmentRepositoryInterface`, `EnrollmentCurriculumSnapshotRepositoryInterface` | Retorna o snapshot imutável do conteúdo obrigatório da matrícula para o aluno dono da matrícula (ou admin). | `NotFoundException`, `ForbiddenException` |
| `ListStudentDashboardDataUseCase` | `EnrollmentRepositoryInterface`, `EnrollmentCurriculumSnapshotRepositoryInterface`, `CourseRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface` | Carrega as matrículas reais do aluno (ativas e pendentes de pagamento), métricas reais (cursos ativos, horas estimadas, total obrigatório do snapshot) para renderização dinâmica de `aluno/painel`. | Nenhuma |
| `VerifyStudentCourseAccessUseCase` | `EnrollmentRepositoryInterface`, `CourseRepositoryInterface` | Verifica se o aluno logado possui `Enrollment` ativa e dentro do prazo de validade para o `course_id` acessado em `aluno/aula/(:num)`. | `NotFoundException`, `ForbiddenException` |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/Enrollment_model.php` — implementa `EnrollmentRepositoryInterface` com Query Builder e filtragem explícita de `deleted_at IS NULL`.
  - `application/models/Enrollment_curriculum_snapshot_model.php` — implementa `EnrollmentCurriculumSnapshotRepositoryInterface` persistindo e hidratando `curriculum_snapshot` JSON.
  - Extensão em `Course_class_model.php`: adicionar `find_by_id_for_update(int $id): ?CourseClass` usando `SELECT ... FOR UPDATE`.
- **Database DTOs (`application/models/dtos/`):**
  - `application/models/dtos/EnrollmentDto.php`
  - `application/models/dtos/EnrollmentCurriculumSnapshotDto.php`
- **Mappers (`application/models/mappers/`):**
  - `application/models/mappers/EnrollmentMapper.php`
  - `application/models/mappers/EnrollmentCurriculumSnapshotMapper.php`
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes em `application/domain/enrollment/`, `application/usecases/enrollment/`, `application/models/dtos/` e `application/models/mappers/`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `aluno/painel` → `student/dashboard/index` (já existente; passa a exibir matrículas dinâmicas)
  - `aluno/aula/(:any)` → `student/dashboard/classroom/$1` (já existente; passa a validar matrícula ativa)
  - `aluno/matriculas/(:num)/conteudo-obrigatorio` → `student/dashboard/mandatory_curriculum/$1` (GET JSON retornando o snapshot obrigatório da matrícula via `json_response()`)
- **Permissões RBAC (`Middleware.php`):**
  - Todas as rotas `aluno/*` já são protegidas por `Middleware::validate()` exigindo usuário logado com `RoleSlug::STUDENT` ou `RoleSlug::ADMIN`.
- **Controllers (`application/controllers/student/`):**
  - `application/controllers/student/Dashboard.php` — atualiza `index()` para usar `ListStudentDashboardDataUseCase`, atualiza `classroom($course_id)` para usar `VerifyStudentCourseAccessUseCase` e adiciona `mandatory_curriculum(int $enrollment_id)` usando `GetEnrollmentMandatoryCurriculumUseCase` + `json_response()`.
- **Views & UI (`application/views/student/`):**
  - `application/views/student/dashboard.php` — substituir os cards estáticos por listagem dinâmica das matrículas ativas (com botão "Acessar Curso" / "Retomar Aula" e contagem de itens obrigatórios do snapshot) e aviso de matrículas com pagamento pendente (linkando para `/aluno/pedidos/(:num)`), mantendo 100% os componentes `.edu-*`, tokens `--edu-*` (Light/Dark) e classes `animate-fade-up` / `animate-fade-up animate-delay-1`.
- **JavaScript (`public/assets/js/`):**
  - Não aplicável nesta spec (a renderização do painel do aluno é server-side com Bootstrap/Design System `.edu-*`).
- **Mapa de Telas Stitch:**
  - Não aplicável — `application/views/student/dashboard.php` já implementa o layout canônico `.edu-*`.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/enrollment/`):**
  - `tests/unit/usecases/enrollment/CreateEnrollmentWithSnapshotUseCaseTest.php` (cobrindo: captura de módulos/aulas publicados + blocos `is_required = 1`, exclusão de rascunhos e blocos opcionais `is_required = 0`, exclusão de módulos/aulas vazios após filtragem, curso sem blocos obrigatórios gerando snapshot vazio válido, bloqueio por duplicidade de matrícula e bloqueio por turma lotada)
  - `tests/unit/usecases/enrollment/ActivateEnrollmentUseCaseTest.php` (vitalício, prazo limitado em dias e assinatura com data de fim do ciclo)
  - `tests/unit/usecases/enrollment/UpdateEnrollmentStatusUseCaseTest.php`
  - `tests/unit/usecases/enrollment/GetEnrollmentMandatoryCurriculumUseCaseTest.php` (sucesso para dono da matrícula e `ForbiddenException` para outro aluno)
  - `tests/unit/usecases/enrollment/ListStudentDashboardDataUseCaseTest.php`
  - `tests/unit/usecases/enrollment/VerifyStudentCourseAccessUseCaseTest.php` (matrícula ativa válida, expirada, suspensa e inexistente)
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `tests/unit/mocks/repositories/MockEnrollmentRepository.php`
  - `tests/unit/mocks/repositories/MockEnrollmentCurriculumSnapshotRepository.php`
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/StudentEnrollmentAccessTest.php` — painel do aluno lista matrículas reais do banco; aluno sem matrícula ativa recebe 403 ao acessar `aluno/aula/(:num)`; alteração posterior no curso base não altera o snapshot da matrícula existente.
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
1. Criar migrations de `enrollments` e `enrollment_curriculum_snapshots` + FKs base (`users`, `courses`, `course_classes`, `enrollments`).
2. Implementar Camada de Domínio (`app\domain\enrollment\*`), exceções e traduções em `exceptions_lang.php`.
3. Implementar Camada de Infraestrutura (`Enrollment_model`, `Enrollment_curriculum_snapshot_model`, DTOs, Mappers, `Course_class_model::find_by_id_for_update` + `composer dump-autoload`).
4. Implementar Camada de Aplicação (`app\usecases\enrollment\*`) + Mocks compartilhados + Testes Unitários 1:1.
5. Atualizar Camada de Apresentação (`student/Dashboard.php`, `views/student/dashboard.php`, rotas) + Testes de Feature.
6. Executar auditoria completa com scripts em `.agents/scripts/` e suíte `vendor/bin/phpunit` (mínimo 80% de cobertura).

### Critérios de Aceite
- [ ] Toda matrícula criada gera atomicamente um registro único e imutável em `enrollment_curriculum_snapshots` contendo módulos publicados, seções/aulas publicadas e blocos com `is_required = 1` no instante da compra.
- [ ] Alterações posteriores no curso base (adição/remoção/alteração de obrigatoriedade de módulos, aulas ou blocos) não modificam o snapshot das matrículas já criadas.
- [ ] Painel do aluno (`aluno/painel`) exibe exclusivamente dados dinâmicos do banco para as matrículas do aluno autenticado.
- [ ] Acesso à sala de aula (`aluno/aula/(:num)`) é bloqueado quando o aluno não possui matrícula `active` e dentro do prazo de validade.
- [ ] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passam integralmente sem violações.
