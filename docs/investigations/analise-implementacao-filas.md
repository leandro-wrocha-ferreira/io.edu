# Análise Técnica: Pontos de Implementação de Filas (Processamento Assíncrono)

**Data:** 2026-11-30  
**Escopo:** Mapeamento de operações síncronas pesadas, chamadas HTTP externas e disparos em lote no projeto `io.edu` (existentes e no roadmap imediato), classificação de risco/prioridade e recomendação de arquitetura de filas para o stack `PHP 8.2 + MySQL 8.0 + Docker`.

---

## 1. Resumo Executivo

A inspeção do codebase atual e dos próximos tickets do roadmap (`IOEDU-0022` a `IOEDU-0026`) mostra que **o projeto já possui pontos críticos rodando de forma síncrona** dentro do ciclo de requisição HTTP (Nginx + PHP-FPM) e receberá, no curtíssimo prazo, funcionalidades que **inviabilizam execução síncrona** (especialmente envio de e-mails em lote e renderização/envio de certificados PDF).

**Principais conclusões:**
1. **Curto Prazo / Crítico:**
   - **Disparo de e-mails em lote (`IOEDU-0023` - Mural de avisos)** e **e-mails transacionais (`IOEDU-0024`, `IOEDU-0025`, `IOEDU-0026`)** não podem bloquear requisições HTTP nem depender de disponibilidade instantânea de SMTP/API externa.
   - **Processamento de Webhooks de Pagamento (`Payments::handle` → `ProcessPaymentWebhookUseCase`)** atualmente realiza chamada HTTP de volta ao gateway (`fetch_charge()`) e transições de matrícula dentro da requisição do webhook, sem mecanismo automático de retry em caso de falha transitória ou pico de carga.
   - **Geração e envio de Certificados PDF via Gotenberg (`IOEDU-0022`)** quando acoplados a eventos automáticos (conclusão do curso + envio por e-mail / geração em lote).
2. **Arquitetura Recomendada:**
   - Adotar **Opção A (Tabela `jobs`/`failed_jobs` em MySQL 8.0 com `FOR UPDATE SKIP LOCKED` + Worker CLI PHP em container dedicado)** encapsulada atrás de uma `QueueInterface` (Port) na camada de domínio/aplicação.
   - Isso entrega isolamento imediato, retries com backoff exponencial, transações ACID conjuntas (evitando race conditions) e **zero infraestrutura nova** (sem Redis/RabbitMQ neste estágio), mantendo o caminho aberto para trocar apenas o Adapter para Redis/SQS no futuro se o volume exigir.

---

## 2. Mapeamento do Codebase e Roadmap

### 2.1. Webhooks de Pagamento e Conciliação
- **Arquivos analisados:**
  - `application/controllers/webhooks/Payments.php`
  - `application/usecases/sales/ProcessPaymentWebhookUseCase.php`
  - `application/usecases/sales/SyncOrderPaymentStatusUseCase.php`
  - `application/usecases/sales/CheckoutCourseUseCase.php`
  - `application/domain/sales/PaymentWebhookEvent.php`
- **Como funciona hoje:**
  - `Payments::handle($provider_slug)` executa `ProcessPaymentWebhookUseCase::execute()` de forma síncrona.
  - O use case valida a assinatura, deduplica por `event_id`, salva o `PaymentWebhookEvent` como `received`, faz uma **chamada HTTP síncrona externa** (`$this->gateway_port->fetch_charge(...)`) para buscar o estado autoritativo no gateway (Asaas) e, em seguida, abre uma transação no banco para atualizar `Charge`, `Subscription`, `SubscriptionCycle`, `Order` e ativar/suspender/reembolsar a `Enrollment`.
- **Risco síncrono:**
  - Se o gateway demorar ou falhar na chamada `fetch_charge()`, a requisição HTTP do webhook sofre timeout (ou retorna `5xx`), ocupando workers do PHP-FPM.
  - Em dias de vencimento em massa de assinaturas, rajadas de webhooks simultâneos podem esgotar os workers do PHP-FPM.
  - Embora `PaymentWebhookEvent` já registre `STATUS_RECEIVED` e `STATUS_FAILED`, **não existe fila de retry automático** caso a chamada ao gateway ou o lock do banco falhe temporariamente.
- **Observação sobre `CheckoutCourseUseCase` e `SyncOrderPaymentStatusUseCase`:**
  - `CheckoutCourseUseCase` já segue o padrão seguro em 3 fases (preparo em transação → chamada HTTP ao gateway fora da transação → finalização em transação). A criação da cobrança deve permanecer síncrona para retornar Pix/boleto/status imediato ao aluno, mas **efeitos colaterais pós-checkout** (e-mail de confirmação, notificações) devem ir para fila.
  - `SyncOrderPaymentStatusUseCase` hoje é reativo (acionado sob demanda). Com worker/scheduler, pode alimentar um job periódico de conciliação para pedidos presos em `pending`.

### 2.2. E-mails Transacionais e em Lote (Roadmap Imediato)
- **Demandas mapeadas:**
  - `IOEDU-0023`: Mural de avisos em lote (envio para todos os alunos de uma turma/curso).
  - `IOEDU-0024`: E-mail de confirmação / boas-vindas no cadastro.
  - `IOEDU-0025`: E-mail de recuperação de senha ("Esqueceu a senha").
  - `IOEDU-0026`: E-mail de autenticação via Magic Link.
- **Estado atual:** Ainda não há serviço/adapter de envio de e-mail implementado no codebase; o documento `docs/architecture/model_observers_and_events_deep_dive.md` já prevê o desacoplamento via eventos/listeners enfileirados.
- **Risco síncrono:**
  - **Lote (`IOEDU-0023`):** Enviar e-mail para centenas/milhares de alunos dentro de um request HTTP causa **timeout garantido** no Nginx/PHP-FPM, travamento da UI do administrador/professor e **falha parcial silenciosa** (parte da turma recebe, outra parte não, sem registro de retry).
  - **Transacional (`IOEDU-0024`, `IOEDU-0025`, `IOEDU-0026`):** Conexões SMTP ou APIs de e-mail adicionam 300ms–3s+ de latência na resposta e falham em instabilidades momentâneas de rede. Com fila de alta prioridade, a resposta da UI é imediata e falhas temporárias sofrem retry automático.

### 2.3. Certificados em PDF via Gotenberg (`IOEDU-0022`)
- **Arquivos analisados:**
  - `tickets/IOEDU-0022.md`
  - `docs/specs/emissao-certificado-padrao-pdf.md`
- **Como está especificado:**
  - Novo serviço `gotenberg/gotenberg:8` no `docker-compose.yml`, encapsulado por `PdfGeneratorInterface` (`PdfGeneratorAdapter` via `ext-curl` `POST /forms/chromium/convert/html`).
  - A própria spec destaca (linha 38): *"Envio automático de certificado por e-mail (pode ser acoplado posteriormente via evento)"*.
- **Risco síncrono:**
  - O download sob demanda de um certificado já emitido pelo aluno pode ser síncrono (ou servido de cache S3 após a primeira geração).
  - Porém, **gerar PDF no Chromium do Gotenberg + persistir/upload S3 + enviar por e-mail** no momento em que o aluno conclui a última aula (`ToggleLessonCompletionUseCase` / `UpdateLessonPlaybackProgressUseCase`), ou **exportar certificados em lote** para uma turma inteira, é pesado demais para o request HTTP e deve ser executado assincronamente em fila.

### 2.4. Matrícula e Snapshots de Currículo
- **Arquivos analisados:**
  - `application/usecases/enrollment/CreateEnrollmentWithSnapshotUseCase.php`
- **Como funciona hoje:**
  - `build_mandatory_curriculum_tree()` percorre módulos publicados → aulas publicadas → blocos obrigatórios com queries sequenciais (padrão N+1) dentro da criação da matrícula.
- **Risco síncrono:**
  - Para matrículas individuais no checkout, o snapshot precisa estar pronto imediatamente antes do aluno acessar a sala de aula (`GetStudentClassroomDataUseCase`), portanto **não deve ir para fila** no fluxo individual (o ganho real aqui é otimizar as queries N+1 em batch).
  - Passa a ser candidato a fila apenas quando houver **matrícula em lote** (ex: importação CSV de turmas corporativas B2B com centenas de alunos).

### 2.5. Storage e Uploads S3
- **Arquivos analisados:**
  - `application/libraries/Storage_library.php`
  - `application/infrastructure/storage/S3StorageService.php`
  - `application/controllers/admin/Storage.php`
- **Como funciona hoje:**
  - O upload de arquivos grandes já utiliza **Direct-to-S3 Multipart Upload via presigned URLs** (`initiate_multipart`, `sign_part`, `list_parts`, `complete_multipart`). Os bytes do arquivo vão direto do navegador para o S3/LocalStack sem passar pelo PHP-FPM.
- **Risco síncrono:**
  - **Baixo hoje** — não há gargalo de transferência no servidor PHP.
  - Torna-se candidato a fila no **médio prazo** para **pós-processamento de mídia** (transcodificação de vídeo HLS/ABR para o Video.js, geração de thumbnails, extração de duração) e limpeza assíncrona de objetos órfãos no S3.

### 2.6. Outras Chamadas HTTP Externas
- **`ViaCepLookupAdapter` (`application/infrastructure/address/ViaCepLookupAdapter.php`):** Consulta interativa de CEP no preenchimento de endereço com timeout de 5s. Deve permanecer síncrona (usuário aguarda preenchimento do formulário).

---

## 3. Matriz de Priorização

| Prioridade | Ponto / Fluxo | Trigger / Origem | Risco se mantido Síncrono | Ação Recomendada com Fila |
| :--- | :--- | :--- | :--- | :--- |
| **P0 — Crítico (Imediato)** | **Disparo de e-mails em lote** (`IOEDU-0023`) | Admin/Professor publica aviso no mural | Timeout HTTP garantido, bloqueio de PHP-FPM, falha parcial sem retry | Job `SendBatchNotificationJob` dividindo destinatários em chunks (ex: 50/job) ou 1 job por destinatário |
| **P0 — Crítico (Imediato)** | **E-mails transacionais de Auth e Vendas** (`IOEDU-0024/25/26`) | Cadastro, Esqueci Senha, Magic Link, Pedido Pago | Latência na UI (SMTP/API), falha definitiva se SMTP oscilar | Job `SendEmailJob` na fila `high` (baixa latência) com 3–5 retries |
| **P1 — Curto Prazo** | **Processamento de Webhooks de Pagamento** | `Payments::handle()` → `ProcessPaymentWebhookUseCase` | Timeout do gateway em `fetch_charge()`, perda de eventos em picos, falta de retry | Controller valida assinatura, grava `PaymentWebhookEvent` (`received`), enfileira `ProcessPaymentWebhookJob` e responde `200 OK` imediato |
| **P1 — Curto Prazo** | **Envio/Geração automática de Certificados** (`IOEDU-0022`) | Conclusão do curso ou emissão em lote | Latência alta do Gotenberg (Chromium) + S3 + SMTP bloqueando o request | Job `IssueAndSendCertificateJob` na fila `default` |
| **P2 — Médio Prazo** | **Conciliação periódica de pedidos pendentes** | `SyncOrderPaymentStatusUseCase` (agendado) | Pedidos sem entrega de webhook ficam pendentes até ação manual do usuário | Job recorrente/cron enfileirando `SyncOrderStatusJob` para pedidos pendentes > X minutos |
| **P2 — Médio Prazo** | **Matrículas em lote (CSV / B2B)** | Importação futura de alunos em turma | Lock prolongado + queries N+1 de `CreateEnrollmentWithSnapshotUseCase` causam timeout | Job `BulkEnrollStudentsJob` processando aluno a aluno com relatório final |
| **P3 — Médio/Longo Prazo** | **Pós-processamento de Mídia / Limpeza S3** | Upload concluído em `Storage::complete_multipart` | Impossível transcodificar vídeo ou limpar buckets grandes em request HTTP | Job `ProcessUploadedMediaJob` / `CleanupOrphanS3ObjectsJob` em fila `low` |

---

## 4. Comparação de Arquitetura de Fila (`PHP 8.2 + MySQL 8.0 + Docker`)

O ambiente atual (`docker-compose.yml`) conta com `app` (`php:8.2-fpm` + Nginx), `db` (`mysql:8.0`) e `localstack` (`s3`). Além disso, `application/hooks/Middleware.php` já ignora requisições CLI (`if (is_cli()) { return; }`) e `application/controllers/Migrations.php` estabelece o padrão de controllers CLI no CI3.

### Opção A: Fila em MySQL 8.0 (`jobs` / `failed_jobs`) + Worker CLI PHP

- **Como funciona:**
  - Duas tabelas no MySQL: `jobs` (com `queue`, `payload`, `attempts`, `available_at`, `reserved_at`, `created_at`) e `failed_jobs` (dead-letter para inspeção e reprocessamento).
  - O worker roda em um container dedicado no `docker-compose.yml` executando `php index.php cli/queue work` (usando a mesma imagem do `app`, apenas sobrescrevendo `command`).
  - O worker consome jobs usando **`SELECT ... FOR UPDATE SKIP LOCKED`** (suportado nativamente pelo MySQL 8.0), permitindo rodar múltiplos workers em paralelo sem race condition ou locks bloqueantes.

| Critério | Avaliação (Opção A — MySQL 8.0) |
| :--- | :--- |
| **Infraestrutura nova** | **Zero.** Usa o container `db` (MySQL 8.0) já existente; apenas adiciona um serviço `worker` no `docker-compose.yml` reutilizando o mesmo `Dockerfile`. |
| **Consistência ACID (Outbox)** | **Excelente.** Permite gravar a entidade de negócio e inserir o job na **mesma transação MySQL**, eliminando o risco de o worker tentar processar um registro antes do `COMMIT`. |
| **Latência** | **~0.5s a 1s** (baseada em polling com `sleep(1)` ou `usleep(500000)` quando a fila está vazia). Aceitável para e-mails, webhooks e PDFs. |
| **Throughput** | **Bom** para o estágio atual (centenas a poucos milhares de jobs/minuto com índices adequados e `SKIP LOCKED`). |
| **Observabilidade & Backup** | **Simples.** Inspecionável via SQL direto, incluído automaticamente no backup do banco de dados. |
| **Pontos de atenção** | Requer tratamento de reconexão MySQL no loop longo do worker (`wait_timeout`), limite de memória/jobs por ciclo (`--max-jobs=500` com restart automático pelo Docker `restart: unless-stopped`) e `pcntl_signal` (opcional) para graceful shutdown. |

### Opção B: Redis + Worker PHP (`symfony/messenger` ou fila dedicada)

- **Como funciona:**
  - Novo container `redis:7-alpine` no `docker-compose.yml` + container `worker`.
  - Instalação de `ext-redis` no `Dockerfile` (ou `predis/predis` via Composer) e pacote de mensageria (ex: `symfony/messenger`).

| Critério | Avaliação (Opção B — Redis) |
| :--- | :--- |
| **Infraestrutura nova** | **Média.** Adiciona container `redis`, volume persistente (`AOF`), configuração de memória/eviction (`noeviction`) e extensão PHP no `Dockerfile`. |
| **Consistência ACID** | **Fraca (Dual-Write).** Sem Outbox em MySQL, há risco de enfileirar no Redis antes do `COMMIT` do banco ou falhar o push para o Redis após o `COMMIT`. |
| **Latência** | **Sub-milissegundo** (`BLPOP` / Redis Streams bloqueante, sem polling). |
| **Throughput** | **Altíssimo** (dezenas de milhares de jobs/segundo). |
| **Observabilidade & Backup** | Requer ferramenta adicional (Redis CLI / Horizon-like UI) para inspecionar dead-letter queues e configurar persistência separada. |

---

## 5. Recomendação Técnica

**Recomendação: Adotar a Opção A (MySQL 8.0 `SKIP LOCKED` + Worker CLI PHP) abstraída por uma `QueueInterface` na camada de Domínio/Aplicação.**

### Por que esta é a melhor escolha para o `io.edu` agora:
1. **Alinhamento ao DDD-Lite do projeto:**
   - Cria-se `app\domain\queue\QueueInterface` (ou `JobDispatcherInterface`) e `app\domain\queue\JobInterface`.
   - Os Use Cases dependem apenas da interface (fácil de mockar nos testes unitários com `MockQueue`, mantendo cobertura >= 80% sem precisar de banco ou Redis).
   - A implementação concreta `MysqlQueueAdapter` fica em `application/infrastructure/queue/`.
2. **Zero atrito de infraestrutura e deploy:** Não exige provisionar nem monitorar Redis em produção ou desenvolvimento neste momento.
3. **Segurança transacional nativa:** No processamento de webhooks, checkout e mural de avisos, o `dispatch()` participa da mesma `TransactionInterface` do MySQL.
4. **Caminho de evolução limpo:** Se no futuro o volume de jobs exigir latência sub-segundo ou throughput massivo, basta implementar um `RedisQueueAdapter` (ou `SqsQueueAdapter`) implementando a mesma `QueueInterface`, sem alterar nenhum Use Case.

### Próximo Passo Sugerido: Ticket `IOEDU-0028`
Estruturar a fundação de filas antes da implementação de `IOEDU-0023` (mural em lote), `IOEDU-0024/25/26` (e-mails de auth) e do acoplamento assíncrono de `IOEDU-0022` (certificados) e webhooks:
- **Escopo sugerido para `IOEDU-0028`:**
  1. Migrations das tabelas `jobs` e `failed_jobs` (com índices por `(queue, available_at, reserved_at)`).
  2. Port `QueueInterface` + `JobHandlerInterface` no domínio/aplicação e `MysqlQueueAdapter` na infraestrutura (com `FOR UPDATE SKIP LOCKED`, backoff exponencial e `max_attempts`).
  3. Controller CLI `application/controllers/Cli_queue.php` (restrito a `is_cli()`, comandos `work`, `retry`, `failed`) + serviço `worker` no `docker-compose.yml`.
  4. Suporte a filas nomeadas por prioridade (`high`, `default`, `low`) — ex: `high` para magic link/reset de senha, `default` para webhooks/certificados, `low` para avisos em lote.
  5. Testes unitários e de integração garantindo cobertura >= 80%.
