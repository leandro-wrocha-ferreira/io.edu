TICKET: IOEDU-0019
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0019A

# IOEDU-0019C — Gestão Administrativa de Turmas / Cohorts (IOEDU-0014)

## 1. Resumo e Escopo

- **Objetivo:** Substituir o protótipo mockado de Turmas (`admin/turmas`) por implementação completa em DDD-Lite (`CourseClass`), permitindo criar, editar, listar, detalhar e alterar o status de turmas vinculadas a cursos, com controle condicional de vagas e janelas temporais de matrícula e realização — seguindo o padrão recente do projeto **sem campo `slug`**.
- **Referências:** [IOEDU-0019.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0019.md), [IOEDU-0014.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0014.md).

### Dentro do Escopo
- Migration para tabela `course_classes` (sem `slug`) e migration separada para chaves estrangeiras.
- Camada de Domínio (`app\domain\course_class\`), Infraestrutura (`Course_class_model`, DTO, Mapper) e Aplicação (`app\usecases\course_class\`).
- Substituição completa das chamadas `get_mock_admin_classes()` / `get_mock_class_by_id()` em `application/controllers/admin/Classes.php`.
- Atualização estrutural das views `admin/classes/index.php`, `form.php` e `detail.php` conforme telas do Stitch usando tokens `--edu-*`.

### Fora do Escopo
- Herança/customização curricular por turma e Bloco Quiz (`IOEDU-0019D`).
- Matrículas de alunos (`enrollments`, reservado para `IOEDU-0017`).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Vínculo Obrigatório com Curso):** Toda turma pertence a um curso válido e não deletado (`course_id`).
- **RN-02 (Limite de Vagas Condicional):** `enrollment_limit_type` aceita `unlimited` ou `limited`. Quando `limited`, `max_students` é obrigatório e deve ser maior que zero (`> 0`). Quando `unlimited`, `max_students` deve ser persistido como `null`.
- **RN-03 (Coerência de Janelas Temporais):**
  - Se `enrollment_starts_at` e `enrollment_ends_at` forem informados, `enrollment_ends_at` deve ser posterior a `enrollment_starts_at`.
  - Se `starts_at` e `ends_at` forem informados, `ends_at` deve ser posterior a `starts_at`.
- **RN-04 (Estados da Turma):** `ClassStatus` aceita `draft`, `open_enrollment`, `in_progress`, `completed` e `cancelled`.
- **Caso de Borda 01:** Tentativa de criar ou atualizar turma vinculada a curso inexistente ou excluído deve lançar `NotFoundException("Course not found")`.
- **Caso de Borda 02:** Tentativa de definir `enrollment_limit_type = 'limited'` com `max_students <= 0` ou nulo deve lançar `ValidationException`.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/YYYYMMDDHHIISS_create_course_classes.php` (`Migration_Create_course_classes`)
  - `application/migrations/YYYYMMDDHHIISS_add_course_classes_foreign_keys.php` (`Migration_Add_course_classes_foreign_keys`)
- **Tabela `course_classes`:**
  - `id` (INT unsigned AI, PK)
  - `course_id` (INT unsigned, NOT NULL)
  - `name` (VARCHAR 255, NOT NULL)
  - `description` (TEXT, NULL)
  - `status` (ENUM `'draft'`, `'open_enrollment'`, `'in_progress'`, `'completed'`, `'cancelled'`, DEFAULT `'draft'`)
  - `enrollment_limit_type` (ENUM `'unlimited'`, `'limited'`, DEFAULT `'unlimited'`)
  - `max_students` (INT unsigned, NULL)
  - `enrollment_starts_at` (DATETIME, NULL)
  - `enrollment_ends_at` (DATETIME, NULL)
  - `starts_at` (DATETIME, NULL)
  - `ends_at` (DATETIME, NULL)
  - `created_at` (DATETIME, NULL)
  - `updated_at` (DATETIME, NULL)
  - `deleted_at` (DATETIME, NULL)
- **Índices e Constraints:**
  - Índice em `course_id`, `status` e `deleted_at`.
  - Foreign key `fk_course_classes_course_id` referenciando `courses(id)` (`ON DELETE RESTRICT ON UPDATE CASCADE`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\course_class` (`application/domain/course_class/`).

- **Entities:**
  - `application/domain/course_class/CourseClass.php` — `create()`, invariantes de vagas/datas, transições de status e `update_details()`.
- **Value Objects:**
  - `application/domain/course_class/value_objects/ClassStatus.php` — imutável, implementa `__toString()`.
  - `application/domain/course_class/value_objects/EnrollmentLimit.php` — encapsula `type` (`unlimited`/`limited`) e `max_students`, imutável, implementa `__toString()`.
- **Constants / Enums:**
  - `application/domain/course_class/constants/ClassStatusValue.php` (ou constantes dentro de `ClassStatus`).
- **Exceções Semânticas & Traduções:**
  - Mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `"Course class not found"` (`NotFoundException`)
    - `"Class name cannot be empty"` (`ValidationException`)
    - `"Invalid class status"` (`ValidationException`)
    - `"Max students must be greater than zero for limited classes"` (`ValidationException`)
    - `"Enrollment end date must be after enrollment start date"` (`ValidationException`)
    - `"Class end date must be after class start date"` (`ValidationException`)
- **Repository Interfaces:**
  - `application/domain/course_class/repositories/ClassRepositoryInterface.php` (`find_by_id`, `find_all_paginated`, `create`, `update`, `delete`).

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\course_class` (`application/usecases/course_class/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `CreateCourseClassUseCase` | `ClassRepositoryInterface`, `CourseRepositoryInterface` | Valida existência do curso, cria entidade `CourseClass` e persiste | `NotFoundException`, `ValidationException` |
| `UpdateCourseClassUseCase` | `ClassRepositoryInterface`, `CourseRepositoryInterface` | Carrega turma, valida curso/dados e atualiza entidade | `NotFoundException`, `ValidationException` |
| `ListCourseClassesUseCase` | `ClassRepositoryInterface` | Lista turmas com filtros (curso, status, busca) e paginação | — |
| `GetCourseClassUseCase` | `ClassRepositoryInterface` | Busca turma por ID | `NotFoundException` (`"Course class not found"`) |
| `ToggleClassStatusUseCase` | `ClassRepositoryInterface` | Altera status da turma validando transição | `NotFoundException`, `ValidationException` |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/Course_class_model.php` — implementa `ClassRepositoryInterface` usando Query Builder.
- **Database DTOs:**
  - `application/models/dtos/CourseClassDatabase.php`
- **Mappers:**
  - `application/models/mappers/CourseClassMapper.php`
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após criar os novos arquivos PSR-4 e DTO/Mapper.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `admin/turmas` → `admin/classes/index`
  - `admin/turmas/dados` → `admin/classes/ajax_data`
  - `admin/turmas/novo` → `admin/classes/create`
  - `admin/turmas/(:num)` → `admin/classes/detail/$1`
  - `admin/turmas/(:num)/editar` → `admin/classes/edit/$1`
  - `admin/turmas/(:num)/status` → `admin/classes/toggle_status/$1`
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - Mapear todas as novas rotas de `admin/turmas/*` em `application/hooks/Middleware.php` utilizando `PermissionSlug::COURSES_*` (ou permissões dedicadas de turmas caso sejam adicionadas).
- **Controllers (`application/controllers/admin/Classes.php`):**
  - Estende `MY_Controller`, sem `try...catch`, sem chamadas diretas a Model, `$this->form_validation->run() === TRUE` nas actions `create()` e `edit()`, renderização única ao final.
- **Views & UI (`application/views/admin/classes/`):**
  - `index.php`, `form.php`, `detail.php` — tokens `--edu-*`, componentes `.edu-*`, `animate-fade-up` / `animate-fade-up animate-delay-1`.
- **Mapa de Telas Stitch:**
  - *Diretriz obrigatória:* migrar apenas estrutura/layout/UX mantendo 100% os tokens `--edu-*` existentes.

| ID da Tela no Stitch | Nome da Tela | Rota / View no LMS |
| :--- | :--- | :--- |
| `96aedae9156a46e6ab3ae0c1756cade9` | Gestão de Turmas (MVP Simplificado) | `admin/turmas` (`admin/classes/index.php`) |
| `e58477991bc347c9ae52187616082827` | Cadastro e Edição de Turma (MVP Simplificado) | `admin/turmas/novo` e `editar` (`admin/classes/form.php`) |

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/course_class/CreateCourseClassUseCaseTest.php`
  - `tests/unit/usecases/course_class/UpdateCourseClassUseCaseTest.php`
  - `tests/unit/usecases/course_class/ListCourseClassesUseCaseTest.php`
  - `tests/unit/usecases/course_class/GetCourseClassUseCaseTest.php`
  - `tests/unit/usecases/course_class/ToggleClassStatusUseCaseTest.php`
  - Testes de Domínio e Mapper: `CourseClassTest.php`, `CourseClassMapperTest.php`.
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `MockClassRepository.php` (simulando rows + executando DTO/Mapper).
- **Testes de Feature (`tests/feature/`):**
  - Cobrir todas as rotas `admin/turmas*` (GET/POST, RBAC, 404).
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
1. Criar migrations de `course_classes` e FKs e rodar no banco.
2. Criar camada de Domínio (`CourseClass`, Value Objects, `ClassRepositoryInterface`, frases de exceção e traduções).
3. Criar `CourseClassDatabase`, `CourseClassMapper`, `Course_class_model` e rodar `composer dump-autoload`.
4. Criar Use Cases e testes unitários 1:1 + `MockClassRepository`.
5. Atualizar `routes.php`, `Middleware.php`, `Classes.php`, views `admin/classes/*.php` e feature tests.

### Critérios de Aceite
- [x] Migrations criam `course_classes` sem campo `slug` e com FK para `courses`.
- [x] CRUD completo de turmas funcionando com validação de vagas e janelas de datas.
- [x] Nenhum dado mockado restante em `Classes.php`.
- [x] Todos os scripts em `.agents/scripts/` e `vendor/bin/phpunit` passam sem violações.
