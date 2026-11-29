TICKET: IOEDU-0019
TIPO: full
STATUS: RASCUNHO
DEPENDÊNCIAS: IOEDU-0019C

# IOEDU-0019D — Composição Curricular Avançada por Turma & Bloco Quiz (IOEDU-0015)

## 1. Resumo e Escopo

- **Objetivo:** Permitir que uma turma herde 100% da matriz curricular do curso base sem duplicar registros, com suporte a ocultação pontual de aulas/módulos e adição de aulas exclusivas da turma (`class_lesson_overrides`), além de concluir a implementação e persistência relacional do Bloco Quiz (`quiz_blocks`, `quiz_questions`, `quiz_options`).
- **Referências:** [IOEDU-0019.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0019.md), [IOEDU-0015.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0015.md), `.agents/scripts/verify-block-types.php`.

### Dentro do Escopo
- Modelagem de overrides curriculares por turma (`class_lesson_overrides`) sem duplicação do conteúdo base do curso.
- Tela administrativa `admin/turmas/(:num)/grade` alinhada ao layout Stitch *Disciplinas e Estrutura Curricular da Turma*.
- Finalização do tipo de bloco `quiz` em `LessonBlockMapper`, `Lesson_block_model`, migrations (`quiz_blocks`, `quiz_questions`, `quiz_options`) e formulário no editor de aulas.
- Remoção da exceção `DEFERRED` de `quiz` em `.agents/scripts/verify-block-types.php` quando a persistência estiver ativa.

### Fora do Escopo
- Submissão/correção de respostas de quiz pelo aluno e cálculo de notas (escopo da área do aluno/matrículas).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Herança Dinâmica Sem Duplicação):** Toda turma sem registros em `class_lesson_overrides` herda integralmente os módulos e aulas do curso pai em tempo de leitura.
- **RN-02 (Ocultação Pontual):** Uma aula ou módulo do curso base pode ser marcada como oculta (`is_hidden = true`) exclusivamente para uma turma específica, sem afetar o curso base nem outras turmas.
- **RN-03 (Aulas Exclusivas da Turma):** Uma turma pode adicionar aulas exclusivas vinculadas a um módulo do curso base (ou ordenadas na grade da turma), visíveis apenas dentro daquela turma.
- **RN-04 (Invariantes do Bloco Quiz):**
  - Todo bloco `quiz` possui título, descrição opcional, pontuação mínima de aprovação (`passing_score`, 0 a 100) e ao menos 1 questão.
  - Cada questão possui enunciado não vazio e ao menos 2 alternativas, com exatamente 1 alternativa correta (ou ao menos 1, conforme tipo de escolha única).
- **Caso de Borda 01:** Excluir uma aula do curso base que possua override em `class_lesson_overrides` deve manter integridade referencial (`ON DELETE CASCADE` para o override daquela aula).
- **Caso de Borda 02:** Tentativa de salvar bloco `quiz` sem questões ou com questão sem alternativa correta deve lançar `ValidationException`.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/YYYYMMDDHHIISS_create_class_lesson_overrides.php` (`Migration_Create_class_lesson_overrides`)
  - `application/migrations/YYYYMMDDHHIISS_create_quiz_block_tables.php` (`Migration_Create_quiz_block_tables`)
  - `application/migrations/YYYYMMDDHHIISS_add_class_grade_and_quiz_foreign_keys.php` (`Migration_Add_class_grade_and_quiz_foreign_keys`)
- **Tabela `class_lesson_overrides`:**
  - `id` (INT unsigned AI, PK)
  - `course_class_id` (INT unsigned, NOT NULL)
  - `course_module_id` (INT unsigned, NULL)
  - `course_lesson_id` (INT unsigned, NULL)
  - `override_type` (ENUM `'hide_lesson'`, `'exclusive_lesson'`, NOT NULL)
  - `exclusive_title` (VARCHAR 255, NULL)
  - `sort_order` (INT unsigned, DEFAULT 0)
  - `created_at`, `updated_at`, `deleted_at` (DATETIME, NULL)
- **Tabelas do Bloco Quiz (Relacional):**
  - `quiz_blocks`: `id`, `lesson_block_id` (INT unsigned, UNIQUE), `title` (VARCHAR 255), `description` (TEXT, NULL), `passing_score` (INT unsigned, DEFAULT 70), `created_at`, `updated_at`, `deleted_at`.
  - `quiz_questions`: `id`, `quiz_block_id` (INT unsigned, NOT NULL), `prompt` (TEXT, NOT NULL), `sort_order` (INT unsigned, DEFAULT 0), `created_at`, `updated_at`, `deleted_at`.
  - `quiz_options`: `id`, `quiz_question_id` (INT unsigned, NOT NULL), `option_text` (VARCHAR 500, NOT NULL), `is_correct` (TINYINT 1, DEFAULT 0), `sort_order` (INT unsigned, DEFAULT 0), `created_at`, `updated_at`, `deleted_at`.
- **Foreign Keys (em migration separada):**
  - `fk_class_lesson_overrides_class_id` → `course_classes(id)` (`ON DELETE CASCADE`)
  - `fk_class_lesson_overrides_module_id` → `course_modules(id)` (`ON DELETE CASCADE`)
  - `fk_class_lesson_overrides_lesson_id` → `course_lessons(id)` (`ON DELETE CASCADE`)
  - `fk_quiz_blocks_lesson_block_id` → `lesson_blocks(id)` (`ON DELETE CASCADE`)
  - `fk_quiz_questions_quiz_block_id` → `quiz_blocks(id)` (`ON DELETE CASCADE`)
  - `fk_quiz_options_quiz_question_id` → `quiz_questions(id)` (`ON DELETE CASCADE`)

---

## 4. Camada de Domínio

> Namespaces: `app\domain\course_class` e `app\domain\course`.

- **Entities:**
  - `application/domain/course_class/ClassLessonOverride.php` — representa ocultação ou aula exclusiva na grade da turma.
  - `application/domain/course/blocks/QuizBlock.php` — completar invariantes de `passing_score`, `questions` e `options`.
- **Exceções Semânticas & Traduções:**
  - Mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `"Quiz must have at least one question"` (`ValidationException`)
    - `"Quiz question must have at least two options"` (`ValidationException`)
    - `"Quiz question must have a correct option"` (`ValidationException`)
    - `"Quiz passing score must be between 0 and 100"` (`ValidationException`)
    - `"Class lesson override not found"` (`NotFoundException`)
- **Repository Interfaces:**
  - `application/domain/course_class/repositories/ClassCurriculumRepositoryInterface.php`

---

## 5. Camada de Aplicação

> Namespaces: `app\usecases\course_class` e `app\usecases\course`.

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `GetClassCurriculumUseCase` | `ClassRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface`, `ClassCurriculumRepositoryInterface` | Combina matriz base do curso com overrides da turma | `NotFoundException` |
| `ToggleClassLessonVisibilityUseCase` | `ClassRepositoryInterface`, `CourseLessonRepositoryInterface`, `ClassCurriculumRepositoryInterface` | Oculta ou restaura aula do curso base para a turma | `NotFoundException` |
| `AddExclusiveClassLessonUseCase` | `ClassRepositoryInterface`, `CourseModuleRepositoryInterface`, `ClassCurriculumRepositoryInterface` | Adiciona aula exclusiva à grade da turma | `NotFoundException`, `ValidationException` |
| `CreateLessonBlockUseCase` / `UpdateLessonBlockUseCase` | `LessonBlockRepositoryInterface`, `CourseLessonRepositoryInterface` | Estender para validar e persistir payload de `BlockType::QUIZ` | `ValidationException`, `NotFoundException` |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/Class_curriculum_model.php` — implementa `ClassCurriculumRepositoryInterface`.
  - `application/models/Lesson_block_model.php` — persistência transacional de `quiz_blocks`, `quiz_questions` e `quiz_options`.
- **Database DTOs & Mappers:**
  - `application/models/dtos/ClassLessonOverrideDatabase.php` e `application/models/mappers/ClassLessonOverrideMapper.php`.
  - Atualizar `application/models/dtos/LessonBlockDatabase.php` e `application/models/mappers/LessonBlockMapper.php` (`to_entity()` e `to_child_database_data()` para `BlockType::QUIZ`).
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/modificar classes.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `admin/turmas/(:num)/grade` → `admin/classes/curriculum/$1`
  - `admin/turmas/(:num)/grade/alternar-visibilidade` → `admin/classes/toggle_lesson_visibility/$1`
  - `admin/turmas/(:num)/grade/aula-exclusiva` → `admin/classes/add_exclusive_lesson/$1`
- **Permissões RBAC (`Middleware.php`):**
  - Mapear rotas de `admin/turmas/(:num)/grade*` para `PermissionSlug::COURSES_EDIT`.
- **Controllers:**
  - `application/controllers/admin/Classes.php` — actions `curriculum()`, `toggle_lesson_visibility()`, `add_exclusive_lesson()`.
  - `application/controllers/admin/Blocks.php` — suporte ao payload de questões/opções no `save()` para `type === 'quiz'`.
- **Views & JS:**
  - `application/views/admin/classes/curriculum.php` (grade da turma).
  - Editor de blocos em `application/views/admin/lessons/` + JS modular de construção dinâmica de questões/alternativas do Quiz.
- **Mapa de Telas Stitch:**
  - *Diretriz obrigatória:* migrar apenas estrutura/layout/UX mantendo 100% os tokens `--edu-*` existentes.

| ID da Tela no Stitch | Nome da Tela | Rota / View no LMS |
| :--- | :--- | :--- |
| `b468daeede6344baa7ab3a988001d976` | Disciplinas e Estrutura Curricular da Turma | `admin/turmas/(:num)/grade` (`admin/classes/curriculum.php`) |

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/course_class/GetClassCurriculumUseCaseTest.php`
  - `tests/unit/usecases/course_class/ToggleClassLessonVisibilityUseCaseTest.php`
  - `tests/unit/usecases/course_class/AddExclusiveClassLessonUseCaseTest.php`
  - Atualizar `CreateLessonBlockUseCaseTest.php`, `UpdateLessonBlockUseCaseTest.php` e `LessonBlockMapperTest.php` para cobrir `BlockType::QUIZ`.
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `MockClassCurriculumRepository.php` e atualização de `MockLessonBlockRepository.php`.
- **Testes de Feature (`tests/feature/`):**
  - Cobrir `admin/turmas/(:num)/grade*` e salvamento de bloco `quiz`.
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
1. Criar migrations (`class_lesson_overrides`, `quiz_blocks`, `quiz_questions`, `quiz_options` e FKs).
2. Completar domínio (`ClassLessonOverride`, `QuizBlock`, `ClassCurriculumRepositoryInterface`, exceções/traduções).
3. Implementar `Class_curriculum_model`, atualizar `Lesson_block_model`, DTOs e Mappers (+ `composer dump-autoload`).
4. Implementar Use Cases e testes unitários 1:1.
5. Atualizar `Classes.php`, `Blocks.php`, `routes.php`, `Middleware.php`, views, JS do Quiz e remover o status `DEFERRED` de `quiz` em `verify-block-types.php`.
6. Executar todos os scripts de verificação e suíte PHPUnit completa.

### Critérios de Aceite
- [ ] Turma herda 100% do conteúdo do curso base sem duplicação de registros.
- [ ] Ocultação de aulas e adição de aulas exclusivas funcionando na grade da turma.
- [ ] Bloco `quiz` persistido relacionalmente em `quiz_blocks`, `quiz_questions` e `quiz_options` e validado por `verify-block-types.php`.
- [ ] Todos os scripts em `.agents/scripts/` e `vendor/bin/phpunit` passam sem violações.
