TICKET: IOEDU-XXXX
TIPO: full
STATUS: RASCUNHO
DEPENDÊNCIAS: Nenhuma

# [Título da Demanda]

## 1. Resumo e Escopo

- **Objetivo:** [Descrever de forma clara o problema resolvido e o valor entregue.]
- **Referências:** [Link para `tickets/IOEDU-XXXX.md`, docs ou projeto Stitch, se aplicável.]

### Dentro do Escopo
- [Item 1]
- [Item 2]

### Fora do Escopo
- [O que explicitamente não será feito nesta demanda]

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01:** [Regra de negócio objetiva]
- **RN-02:** [Validação condicional / transição de estado permitida]
- **Caso de Borda 01:** [Comportamento esperado em cenário limite ou erro]

---

## 3. Banco de Dados

> Se não houver alterações de schema, declarar explicitamente: `Não aplicável.`

- **Migrations:**
  - `application/migrations/YYYYMMDDHHIISS_create_<tabela>.php` (`Migration_Create_<tabela>`)
  - `application/migrations/YYYYMMDDHHIISS_add_fk_<tabela>.php` (FKs em migration separada, padrão `fk_<tabela>_<coluna>`)
- **Tabela(s) e Colunas:**
  - `<tabela>`: `id` (INT unsigned AI), ..., `created_at`, `updated_at`, `deleted_at`
- **Índices e Constraints:**
  - [Índices únicos, chaves estrangeiras e políticas ON DELETE/ON UPDATE]

---

## 4. Camada de Domínio

> Namespace base: `app\domain\<contexto>` (`application/domain/<contexto>/`).

- **Entities:**
  - `application/domain/<contexto>/<Entity>.php` — factory `create()`, invariantes e transições de estado.
- **Value Objects:**
  - `application/domain/<contexto>/value_objects/<ValueObject>.php` — imutável, implementa `__toString()`.
- **Constants / Enums:**
  - `application/domain/<contexto>/constants/<Constant>.php`
- **Exceções Semânticas & Traduções:**
  - Classe de exceção (`NotFoundException`, `ValidationException`, `ConflictException`, `ForbiddenException`, `UnauthorizedException`) e frase canônica em inglês:
    - `"<Canonical english message>"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
- **Repository Interfaces:**
  - `application/domain/<contexto>/repositories/<Entity>RepositoryInterface.php` — contratos de persistência/consulta.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\<contexto>` (`application/usecases/<contexto>/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `<VerbNounUseCase>` | `<Entity>RepositoryInterface` | [Resumo da orquestração] | `NotFoundException` (`"..."`) |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/<Entity>_model.php` — implementa `<Entity>RepositoryInterface`, uso de Query Builder.
- **Database DTOs:**
  - `application/models/dtos/<Entity>Dto.php`
- **Mappers:**
  - `application/models/mappers/<Entity>Mapper.php`
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `<rota-kebab-case-em-portugues>` → `<area>/<controller>/<metodo>`
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - [Papéis/permissões exigidos para cada rota]
- **Controllers (`application/controllers/`):**
  - `application/controllers/<area>/<Controller>.php` (extends `MY_Controller`, sem `try...catch` manual, sem chamadas diretas a Model, `$this->form_validation->run() === TRUE` na action, renderização única ao final).
- **Views & UI (`application/views/`):**
  - `application/views/<area>/<view>.php` — usar componentes `.edu-*`, tokens `--edu-*` (Light/Dark) e classes `animate-fade-up` / `animate-fade-up animate-delay-1`.
- **JavaScript (`public/assets/js/`):**
  - [Scripts específicos da página, se houver]
- **Mapa de Telas Stitch (se aplicável):**
  - *Diretriz obrigatória:* migrar apenas estrutura/layout/UX mantendo 100% os tokens `--edu-*` existentes.

| ID da Tela no Stitch | Nome da Tela | Rota / View no LMS |
| :--- | :--- | :--- |
| `<screen_id>` | `<Nome>` | `<rota / view>` |

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/<contexto>/<VerbNounUseCase>Test.php`
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `Mock<Entity>Repository.php` (simulando rows + executando DTO/Mapper).
- **Testes de Feature (`tests/feature/`):**
  - [Cenários HTTP, validação de RBAC e códigos de resposta]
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
1. Migrations e schema do banco de dados.
2. Camada de Domínio (Entities, Value Objects, Exceptions/Lang, Repository Interfaces).
3. Camada de Infraestrutura (DTOs, Mappers, Models + `composer dump-autoload`).
4. Camada de Aplicação (Use Cases + Testes Unitários 1:1).
5. Camada de Apresentação (Rotas, RBAC, Controllers, Views/JS + Feature Tests).
6. Auditoria final com scripts de verificação e suíte PHPUnit completa.

### Critérios de Aceite
- [ ] [Critério funcional 1]
- [ ] [Critério arquitetural / RBAC / UI]
- [ ] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
