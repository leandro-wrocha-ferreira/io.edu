TICKET: IOEDU-0028
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Nenhuma

# Infraestrutura de Filas e Worker Assíncrono (MySQL 8.0 SKIP LOCKED)

## 1. Resumo e Escopo

- **Objetivo:** Prover uma infraestrutura de mensageria e processamento assíncrono em background para o `io.edu` usando o próprio MySQL 8.0 (`SELECT ... FOR UPDATE SKIP LOCKED`) e um worker PHP CLI dedicado em Docker, desacoplando operações lentas ou sujeitas a falhas externas (webhooks de pagamento, envio de e-mails transacionais e em lote, geração/envio de certificados PDF) do ciclo de requisição HTTP do Nginx/PHP-FPM.
- **Referências:**
  - Ticket: `tickets/IOEDU-0028.md`
  - Análise Técnica: `docs/investigations/analise-implementacao-filas.md`
  - Endpoints/Fluxos relacionados: `application/controllers/webhooks/Payments.php`, `application/usecases/sales/ProcessPaymentWebhookUseCase.php`, `application/hooks/Middleware.php`, `docker-compose.yml`

### Dentro do Escopo
- Criação das tabelas `jobs` e `failed_jobs` no MySQL 8.0 com índices compostos para consulta concorrente sem bloqueio (`SKIP LOCKED`).
- Contratos de domínio (`QueueInterface`, `JobHandlerInterface`) e Value Objects (`QueueName`, `JobPayload`, `JobStatus`) em `app\domain\queue\`.
- Implementação da infraestrutura `MysqlQueueAdapter` com suporte a filas por prioridade (`high`, `default`, `low`), agendamento futuro (`dispatch_delayed`), backoff exponencial entre tentativas e dead-letter (`failed_jobs`).
- Persistência via `Job_model` e `Failed_job_model` (ou repositórios DDD-Lite com DTOs/Mappers) + `JobRegistry` para resolução de handlers no worker.
- Controller CLI `application/controllers/cli/Queue.php` protegido por `is_cli()` com comandos `work`, `retry` e `failed`.
- Serviço `worker` dedicado no `docker-compose.yml` reutilizando a imagem do serviço `app`.
- Implementação do primeiro consumidor `ProcessPaymentWebhookJob` (P1) e desacoplamento do processamento assíncrono de webhooks, além de definição do padrão de registro de handlers para futuros consumidores (`SendTransactionalEmailJob`, `DispatchAnnouncementNotificationsJob` para `IOEDU-0023`..`IOEDU-0026` e `GenerateCertificatePdfJob` para `IOEDU-0022`).
- `MockQueue` e testes unitários 1:1 para Use Cases, Handlers e adaptador de fila.

### Fora do Escopo
- Provisionamento de Redis, RabbitMQ ou Amazon SQS neste estágio (a `QueueInterface` permite essa troca futura sem alterar Use Cases).
- Implementação dos casos de uso de negócio de e-mail (`IOEDU-0023`..`IOEDU-0026`) ou certificados (`IOEDU-0022`) — este ticket entrega apenas a infraestrutura de fila e o primeiro consumidor (`ProcessPaymentWebhookJob`).
- Interface web (painel Admin) para visualização de filas e reprocessamento de `failed_jobs` (operação inicialmente via CLI `php index.php cli/queue failed` e `retry`).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Filas por Prioridade):** O sistema suporta exclusivamente três filas nomeadas pelo Value Object `QueueName`: `high` (baixa latência: magic link, reset de senha, e-mails transacionais), `default` (webhooks de pagamento, geração de certificados) e `low` (disparos em lote, limpezas). Quando o worker consome múltiplas filas (`--queue=high,default,low`), deve respeitar estritamente a ordem de prioridade listada, buscando na próxima fila apenas quando a anterior não tiver jobs disponíveis.
- **RN-02 (Consistência Transacional Outbox):** O método `QueueInterface::dispatch()` e `dispatch_delayed()` deve executar dentro da conexão/transação ativa do MySQL (`TransactionInterface`), garantindo que o job só fique visível para o worker após o `COMMIT` da operação de negócio que o originou.
- **RN-03 (Reivindicação Atômica Sem Race Condition):** O worker deve reivindicar o próximo job elegível (`reserved_at IS NULL AND available_at <= NOW()`) dentro de uma transação usando `SELECT ... FROM jobs WHERE queue = ? AND reserved_at IS NULL AND available_at <= ? ORDER BY id ASC LIMIT 1 FOR UPDATE SKIP LOCKED`, atualizando imediatamente `reserved_at = NOW()` e incrementando `attempts = attempts + 1` antes de liberar a transação de reserva.
- **RN-04 (Execução, Sucesso e Backoff Exponencial):**
  - Se o `JobHandlerInterface::handle()` concluir sem exceções, o registro em `jobs` é removido definitivamente.
  - Se lançar `\Throwable` e `attempts < max_attempts`, o job é devolvido à fila (`reserved_at = NULL`) com `available_at` recalculado por backoff exponencial: `delay_seconds = base_delay * (2 ** (attempts - 1))` (padrão `base_delay = 30s`, gerando atrasos de 30s, 60s, 120s, 240s...), registrando o último erro em `last_error`.
  - Se lançar `\Throwable` e `attempts >= max_attempts`, o job é movido atomicamente para `failed_jobs` (com `exception`, `failed_at`) e removido de `jobs`.
- **RN-05 (Recuperação de Jobs Órfãos / Stale Locks):** Caso um processo de worker seja encerrado abruptamente (`SIGKILL`/OOM) enquanto processava um job, um job com `reserved_at` mais antigo que o timeout configurado (padrão `reserve_timeout = 300` segundos) volta a ser elegível para reivindicação ou é liberado antes da seleção, respeitando o limite de `max_attempts`.
- **RN-06 (Proteção CLI Estrita):** Todos os métodos de `application/controllers/cli/Queue.php` só podem ser executados via linha de comando (`is_cli() === true`). Requisições HTTP devem receber `403 Forbidden` via `show_error(..., 403)` no construtor (seguindo `application/controllers/Migrations.php`), além do bypass de sessão em `application/hooks/Middleware.php` já existente para `is_cli()`.
- **RN-07 (Resiliência do Loop do Worker):** O loop `cli/queue work` deve:
  - Dormir (`usleep`) quando não houver jobs disponíveis (padrão `sleep = 1` segundo) para evitar polling agressivo no MySQL.
  - Reconectar ao MySQL automaticamente caso a conexão caia por `wait_timeout` / `MySQL server has gone away`.
  - Encerrar graciosamente após atingir `--max-jobs` (padrão `500`) ou `--max-memory` (padrão `128` MB), permitindo que o Docker (`restart: unless-stopped`) reinicie um processo limpo sem vazamento de memória.
- **Caso de Borda 01 (Handler Não Registrado):** Se um job na tabela `jobs` referenciar um `job_class` ou `handler` não mapeado no `JobRegistry`, o worker não deve travar o loop; deve mover o job diretamente para `failed_jobs` com mensagem descritiva (`"Job handler not registered: ..."`) e continuar processando a fila.
- **Caso de Borda 02 (Payload JSON Inválido ou Corrompido):** Se o JSON em `payload` falhar ao decodificar ou não possuir a estrutura esperada (`job`, `data`), o job deve ser movido diretamente para `failed_jobs` sem consumir tentativas extras.
- **Caso de Borda 03 (Webhook Já Processado ou Ignorado no Worker):** No `ProcessPaymentWebhookJob`, se o `PaymentWebhookEvent` já estiver com `STATUS_PROCESSED` ou não for encontrado, o job deve encerrar com idempotência (sucesso silencioso, removendo o job da fila) sem reprocessar cobranças ou matrículas.
- **Caso de Borda 04 (Falha Definitiva de Webhook):** Se `ProcessPaymentWebhookJob` esgotar todas as tentativas (`max_attempts`) e for movido para `failed_jobs`, o `PaymentWebhookEvent` correspondente deve ser atualizado para `STATUS_FAILED` com a mensagem de erro para visibilidade operacional.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261130000008_create_jobs_and_failed_jobs.php` (`Migration_Create_jobs_and_failed_jobs`)
  - Não há chaves estrangeiras externas nas tabelas `jobs` e `failed_jobs` (desacoplamento intencional para suportar payloads heterogêneos e retenção de dead-letter), portanto não requer migration adicional de FK.

- **Tabela(s) e Colunas:**
  - `jobs`:
    - `id` (`BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `queue` (`VARCHAR(32) NOT NULL DEFAULT 'default'`) — valores: `high`, `default`, `low`
    - `job_class` (`VARCHAR(255) NOT NULL`) — FQCN ou identificador canônico do handler
    - `payload` (`JSON NOT NULL`) — dados serializados para execução do job
    - `attempts` (`SMALLINT UNSIGNED NOT NULL DEFAULT 0`)
    - `max_attempts` (`SMALLINT UNSIGNED NOT NULL DEFAULT 3`)
    - `last_error` (`TEXT NULL`)
    - `available_at` (`DATETIME NOT NULL`) — data/hora a partir da qual o job pode ser executado
    - `reserved_at` (`DATETIME NULL`) — timestamp de reserva pelo worker ativo
    - `created_at` (`DATETIME NOT NULL`)
  - `failed_jobs`:
    - `id` (`BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `original_job_id` (`BIGINT UNSIGNED NULL`)
    - `queue` (`VARCHAR(32) NOT NULL`)
    - `job_class` (`VARCHAR(255) NOT NULL`)
    - `payload` (`JSON NOT NULL`)
    - `attempts` (`SMALLINT UNSIGNED NOT NULL DEFAULT 0`)
    - `exception` (`LONGTEXT NOT NULL`) — mensagem + stack trace resumido
    - `failed_at` (`DATETIME NOT NULL`)
    - `created_at` (`DATETIME NOT NULL`)

- **Índices e Constraints:**
  - `jobs`:
    - `PRIMARY KEY (id)`
    - `KEY idx_jobs_claim (queue, reserved_at, available_at, id)` — índice composto para garantir varredura rápida no `SELECT ... FOR UPDATE SKIP LOCKED` ordenado por `id ASC`
    - `KEY idx_jobs_reserved_at (reserved_at)` — índice auxiliar para detecção de stale locks
  - `failed_jobs`:
    - `PRIMARY KEY (id)`
    - `KEY idx_failed_jobs_queue_failed_at (queue, failed_at)`

---

## 4. Camada de Domínio

> Namespace base: `app\domain\queue` (`application/domain/queue/`).

- **Entities:**
  - `application/domain/queue/Job.php` — representa um job persistido na fila (`id`, `queue`, `job_class`, `payload`, `attempts`, `max_attempts`, `last_error`, `available_at`, `reserved_at`, `created_at`), com factory `create()`, métodos `can_retry()`, `calculate_next_available_at(int $base_delay_seconds)` e transições de reserva/falha.
  - `application/domain/queue/FailedJob.php` — representa um registro dead-letter em `failed_jobs`, com factory `from_job(Job $job, string $exception_trace)`.
- **Value Objects:**
  - `application/domain/queue/value_objects/QueueName.php` — imutável, valida valores permitidos (`high`, `default`, `low`), factories `QueueName::high()`, `QueueName::default()`, `QueueName::low()`, implementa `__toString()`.
  - `application/domain/queue/value_objects/JobPayload.php` — imutável, encapsula `array $data`, valida serialização JSON válida na construção, fornece `get(string $key, mixed $default = null)` e `to_array()`, implementa `__toString()` (retornando JSON).
- **Constants / Enums:**
  - `application/domain/queue/constants/QueuePriority.php` — constantes `HIGH = 'high'`, `DEFAULT = 'default'`, `LOW = 'low'` e `ALL = ['high', 'default', 'low']`.
- **Ports / Interfaces de Fila e Job:**
  - `application/domain/queue/QueueInterface.php`:
    - `dispatch(string $job_class, array $payload, ?QueueName $queue = null, int $max_attempts = 3): int`
    - `dispatch_delayed(string $job_class, array $payload, int $delay_seconds, ?QueueName $queue = null, int $max_attempts = 3): int`
  - `application/domain/queue/JobHandlerInterface.php`:
    - `handle(JobPayload $payload): void`
- **Exceções Semânticas & Traduções:**
  - `ValidationException` (`app\domain\exceptions\ValidationException`):
    - `"Invalid queue name"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
    - `"Invalid job payload"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
    - `"Delay seconds must be zero or positive"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
  - `NotFoundException` (`app\domain\exceptions\NotFoundException`):
    - `"Failed job not found"` → mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
- **Repository Interfaces:**
  - `application/domain/queue/repositories/JobRepositoryInterface.php` — `enqueue(Job $job): int`, `claim_next(array $queues, int $reserve_timeout_seconds): ?Job`, `delete_by_id(int $job_id): void`, `release_for_retry(int $job_id, \DateTime $available_at, string $error_message): void`.
  - `application/domain/queue/repositories/FailedJobRepositoryInterface.php` — `save(FailedJob $failed_job): int`, `find_by_id(int $id): ?FailedJob`, `find_all(int $limit = 50): array`, `delete_by_id(int $id): void`.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\queue` (`application/usecases/queue/`) e `app\usecases\sales` (`application/usecases/sales/`).

| Use Case / Handler | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `app\usecases\queue\ProcessNextJobUseCase` | `JobRepositoryInterface`, `FailedJobRepositoryInterface`, `JobRegistryInterface` | Reivindica o próximo job disponível respeitando a ordem das filas; resolve o `JobHandlerInterface`; executa `handle()`; remove o job em caso de sucesso, agenda retry com backoff exponencial ou move para `failed_jobs` se esgotar `max_attempts` ou houver erro estrutural. | Nenhuma não-capturada durante processamento de job (erros de execução são tratados no fluxo de retry/dead-letter). |
| `app\usecases\queue\RetryFailedJobUseCase` | `FailedJobRepositoryInterface`, `QueueInterface`, `TransactionInterface` | Busca um `FailedJob` por ID (ou todos quando solicitado em lote), re-enfileira em `jobs` via `QueueInterface::dispatch()` com tentativas zeradas e remove de `failed_jobs` atomicamente. | `NotFoundException` (`"Failed job not found"`) |
| `app\usecases\queue\ListFailedJobsUseCase` | `FailedJobRepositoryInterface` | Lista registros de `failed_jobs` ordenados por `failed_at DESC` para inspeção via CLI. | Nenhuma |
| `app\usecases\sales\ReceivePaymentWebhookUseCase` | `TransactionInterface`, `PaymentWebhookEventRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentProviderRepositoryInterface`, `ChargeRepositoryInterface`, `QueueInterface` | Valida assinatura do webhook no endpoint HTTP, deduplica por `event_id`, grava `PaymentWebhookEvent` (`received`) e enfileira `ProcessPaymentWebhookJob` na fila `default` dentro da mesma transação (Outbox), retornando resposta imediata `['status' => 'queued', 'event_id' => ...]`. | `UnauthorizedException` (`"Invalid webhook signature"`) |
| `app\usecases\sales\jobs\ProcessPaymentWebhookJob` | `TransactionInterface`, `PaymentWebhookEventRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentAccountRepositoryInterface`, `PaymentProviderRepositoryInterface`, `ChargeRepositoryInterface`, `OrderRepositoryInterface`, `SubscriptionRepositoryInterface`, `SubscriptionCycleRepositoryInterface`, `EnrollmentRepositoryInterface`, `PaymentGatewayPortInterface`, `ActivateEnrollmentUseCase`, `UpdateEnrollmentStatusUseCase` | Implementa `JobHandlerInterface`. Carrega o `PaymentWebhookEvent` pelo ID do payload, executa a chamada autoritativa `fetch_charge()` no gateway, aplica transições de estado em `Charge`, `Order`, `Subscription`, `SubscriptionCycle` e `Enrollment`, e marca o evento como `processed` (ou `ignored`/`failed` em erros definitivos). | `ValidationException` (`"Invalid job payload"`) e exceções transitórias de gateway para acionar retry automático. |

### Base Pronta para Próximos Consumidores (Extensibilidade)
- Todos os futuros jobs do roadmap devem implementar `app\domain\queue\JobHandlerInterface` e ser registrados no `JobRegistry`:
  - `SendTransactionalEmailJob` (`IOEDU-0024`, `IOEDU-0025`, `IOEDU-0026`) → fila `QueueName::high()`, `max_attempts = 5`.
  - `DispatchAnnouncementNotificationsJob` (`IOEDU-0023`) → fila `QueueName::low()`, `max_attempts = 3`.
  - `GenerateCertificatePdfJob` (`IOEDU-0022`) → fila `QueueName::default()`, `max_attempts = 3`.

---

## 6. Camada de Infraestrutura

> Pasta de Models: `application/models/` (sem namespace, extends `MY_Model`).  
> Pasta de Adaptadores de Fila: `application/infrastructure/queue/` (namespace `app\infrastructure\queue`).

- **Models:**
  - `application/models/Job_model.php` — extends `MY_Model`, implementa `JobRepositoryInterface`. Executa a query nativa parametrizada com `SELECT ... FROM jobs WHERE queue = ? AND (reserved_at IS NULL OR reserved_at < ?) AND available_at <= ? ORDER BY id ASC LIMIT 1 FOR UPDATE SKIP LOCKED` dentro de transação para reivindicação atômica.
  - `application/models/Failed_job_model.php` — extends `MY_Model`, implementa `FailedJobRepositoryInterface`.
- **Database DTOs:**
  - `application/models/dtos/JobDto.php`
  - `application/models/dtos/FailedJobDto.php`
- **Mappers:**
  - `application/models/mappers/JobMapper.php`
  - `application/models/mappers/FailedJobMapper.php`
- **Adaptadores e Registry de Fila (`application/infrastructure/queue/`):**
  - `application/infrastructure/queue/MysqlQueueAdapter.php` — implementa `QueueInterface`, converte parâmetros para entidade `Job` e persiste via `JobRepositoryInterface::enqueue()`.
  - `application/infrastructure/queue/JobRegistryInterface.php` e `application/infrastructure/queue/ContainerJobRegistry.php` — resolve `job_class` para uma instância de `JobHandlerInterface` usando `ModelFactory::make()` e `LibraryFactory::make()`.
- **Docker (`docker-compose.yml`):**
  - Adicionar serviço `worker`:
    ```yaml
    worker:
      build:
        context: .
        args:
          UID: ${UID}
          GID: ${GID}
      volumes:
        - .:/var/www/html
      depends_on:
        - db
        - app
      env_file:
        - .env
      restart: unless-stopped
      command: ["sh", "docker/worker/start.sh"]
    ```
  - Script `docker/worker/start.sh`: aguarda `vendor/autoload.php` e conexão MySQL, e executa em loop supervisionado `php index.php cli/queue work --queue=high,default,low --sleep=1 --max-jobs=500 --max-memory=128`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes namespaced em `domain/`, `usecases/` e `infrastructure/`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - Não requer rotas web em `routes.php` para o worker CLI; no CI3, o comando CLI resolve diretamente o diretório `cli` e controller `Queue`:
    - `php index.php cli/queue work`
    - `php index.php cli/queue failed`
    - `php index.php cli/queue retry <id|all>`
  - A rota pública de webhook existente (`$route['webhooks/pagamento/(:any)'] = 'webhooks/payments/handle/$1';`) permanece inalterada.
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - `application/hooks/Middleware.php` já realiza retorno antecipado quando `is_cli()` é verdadeiro (`if (is_cli()) { return; }`), e `'webhooks'` já consta em `$public_routes`. Nenhuma alteração de RBAC necessária.
- **Controllers (`application/controllers/`):**
  - `application/controllers/cli/Queue.php` — `class Queue extends CI_Controller` (sem `MY_Controller` web, seguindo `Migrations.php`), verifica `if (!is_cli()) { show_error('This controller can only be accessed from the command line.', 403); }` no `__construct()`.
    - `work()`: aceita parâmetros/flags CLI (`--queue=high,default,low`, `--sleep=1`, `--max-jobs=500`, `--max-memory=128`, `--once`), executa loop chamando `ProcessNextJobUseCase::execute()`, verifica reconexão MySQL (`$this->db->reconnect()` quando necessário) e respeita limites de memória/jobs.
    - `failed()`: lista jobs falhos via `ListFailedJobsUseCase` formatados em tabela ASCII no stdout.
    - `retry($target = null)`: re-enfileira um ID específico ou `all` via `RetryFailedJobUseCase`.
  - `application/controllers/webhooks/Payments.php` — atualizado para acionar `ReceivePaymentWebhookUseCase` (validação + gravação + enfileiramento de `ProcessPaymentWebhookJob`), mantendo `wants_json(): bool { return true; }` e `json_response($result, 200)`.
- **Views & UI (`application/views/`):**
  - Não aplicável. Este ticket não possui telas web ou componentes visuais.
- **JavaScript (`public/assets/js/`):**
  - Não aplicável. Nenhuma interação frontend é introduzida neste ticket.
- **Mapa de Telas Stitch:**
  - Não aplicável. Demanda puramente de infraestrutura/backend e CLI.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases / Handlers / Adaptadores em `tests/unit/`):**
  - `tests/unit/usecases/queue/ProcessNextJobUseCaseTest.php` — cobre: fila vazia, respeito à ordem de prioridade (`high` antes de `default` e `low`), execução com sucesso e remoção, retry com backoff exponencial, movimentação para `failed_jobs` ao atingir `max_attempts`, handler não registrado e payload inválido.
  - `tests/unit/usecases/queue/RetryFailedJobUseCaseTest.php` — cobre: re-enfileiramento de job único, re-enfileiramento em lote (`all`) e `NotFoundException` para ID inexistente.
  - `tests/unit/usecases/queue/ListFailedJobsUseCaseTest.php` — cobre listagem ordenada e lista vazia.
  - `tests/unit/usecases/sales/ReceivePaymentWebhookUseCaseTest.php` — cobre assinatura válida/inválida, deduplicação de `event_id` já processado e dispatch do `ProcessPaymentWebhookJob` na fila `default`.
  - `tests/unit/usecases/sales/jobs/ProcessPaymentWebhookJobTest.php` — cobre processamento completo de webhook pago, reembolsado, inadimplente, evento ignorado/já processado (idempotência) e propagação de falha transitória do gateway.
  - `tests/unit/infrastructure/queue/MysqlQueueAdapterTest.php` — cobre `dispatch()` e `dispatch_delayed()` com `QueueName` e `JobPayload`.
- **Mocks Compartilhados (`tests/unit/mocks/`):**
  - `tests/unit/mocks/ports/MockQueue.php` — implementa `QueueInterface`, armazena jobs despachados em memória com helpers `get_dispatched()`, `assert_dispatched(string $job_class)` e `clear()`.
  - `tests/unit/mocks/repositories/MockJobRepository.php` — implementa `JobRepositoryInterface` em memória simulando filas, `available_at`, `reserved_at` e `max_attempts`.
  - `tests/unit/mocks/repositories/MockFailedJobRepository.php` — implementa `FailedJobRepositoryInterface` em memória.
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/webhooks/payments/PaymentsWebhookTest.php` — atualizar/validar cenário HTTP `POST /webhooks/pagamento/asaas` retornando `200 OK` com evento salvo e job enfileirado.
  - `tests/feature/cli/QueueCliTest.php` — validar que acesso HTTP a `cli/queue/work` retorna `403`.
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
1. Migration `20261130000008_create_jobs_and_failed_jobs.php` e execução de `php index.php Migrations migrate` no container.
2. Camada de Domínio (`QueueName`, `JobPayload`, `QueuePriority`, `Job`, `FailedJob`, `QueueInterface`, `JobHandlerInterface`, `JobRepositoryInterface`, `FailedJobRepositoryInterface`, traduções em `exceptions_lang.php`).
3. Camada de Infraestrutura (`JobDto`, `FailedJobDto`, `JobMapper`, `FailedJobMapper`, `Job_model`, `Failed_job_model`, `MysqlQueueAdapter`, `ContainerJobRegistry` + `composer dump-autoload`).
4. Camada de Aplicação (`ProcessNextJobUseCase`, `RetryFailedJobUseCase`, `ListFailedJobsUseCase`, `ReceivePaymentWebhookUseCase`, `ProcessPaymentWebhookJob`) + `MockQueue`, `MockJobRepository`, `MockFailedJobRepository` e Testes Unitários 1:1.
5. Camada de Apresentação e Docker (`application/controllers/cli/Queue.php`, atualização de `application/controllers/webhooks/Payments.php`, `docker/worker/start.sh`, serviço `worker` no `docker-compose.yml` + Feature Tests).
6. Auditoria final com scripts de verificação em `.agents/scripts/` e suíte PHPUnit completa (`>= 80%` cobertura).

### Critérios de Aceite
- [x] Tabelas `jobs` e `failed_jobs` criadas via migration com índice composto `(queue, reserved_at, available_at, id)` para `SKIP LOCKED`.
- [x] `QueueInterface`, `JobHandlerInterface`, `QueueName` e `JobPayload` implementados em `app\domain\queue\` sem dependências de framework (`get_instance()`).
- [x] `MysqlQueueAdapter` e `Job_model` realizam enfileiramento transacional e reivindicação atômica via `SELECT ... FOR UPDATE SKIP LOCKED` com backoff exponencial e dead-letter em `failed_jobs`.
- [x] Controller CLI `application/controllers/cli/Queue.php` protegido com `is_cli()` (retorna `403` via HTTP) e suporta `work`, `failed` e `retry`.
- [x] Serviço `worker` adicionado ao `docker-compose.yml` consumindo as filas `high`, `default` e `low` em ordem de prioridade.
- [x] `ProcessPaymentWebhookJob` implementado e integrado ao endpoint de webhooks de pagamento mantendo idempotência.
- [x] `MockQueue` e todos os testes unitários 1:1 e feature tests passando via `docker compose exec app vendor/bin/phpunit` e scripts em `.agents/scripts/` sem violações.
