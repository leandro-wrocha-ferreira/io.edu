TITULO: Infraestrutura de Filas e Worker Assíncrono (MySQL 8.0 SKIP LOCKED)
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0028-infraestrutura-fila-assincrona.md

DESCRIÇÃO:
Implementar a fundação de processamento assíncrono em background para o LMS `io.edu` utilizando MySQL 8.0 (`SELECT ... FOR UPDATE SKIP LOCKED`) com padrão Outbox transacional, encapsulada por `QueueInterface` e `JobHandlerInterface` na camada de domínio. A solução inclui tabelas `jobs` e `failed_jobs` (dead-letter), adaptador `MysqlQueueAdapter` com suporte a prioridades (`high`, `default`, `low`), atraso (`dispatch_delayed`), backoff exponencial e `max_attempts`, controller CLI `cli/Queue` protegido por `is_cli()`, serviço `worker` dedicado no `docker-compose.yml` e integração do primeiro consumidor (`ProcessPaymentWebhookJob`), deixando a base pronta para os fluxos de e-mails (`IOEDU-0023`..`IOEDU-0026`) e geração/envio de certificados PDF (`IOEDU-0022`).

CRITÉRIOS DE ACEITE:
- [x] Migrations das tabelas `jobs` e `failed_jobs` criadas com índices otimizados para `SELECT ... FOR UPDATE SKIP LOCKED` por `(queue, reserved_at, available_at)`.
- [x] Contratos `QueueInterface` (`dispatch`, `dispatch_delayed`) e `JobHandlerInterface` e Value Objects `QueueName` e `JobPayload` criados em `app\domain\queue\`.
- [x] `MysqlQueueAdapter` implementado com reivindicação atômica via `FOR UPDATE SKIP LOCKED`, backoff exponencial em falhas e movimentação para `failed_jobs` ao atingir `max_attempts`.
- [x] Controller CLI `application/controllers/cli/Queue.php` protegido por `is_cli()` com comandos `work`, `retry` e `failed`, e serviço `worker` configurado no `docker-compose.yml`.
- [x] Primeiro consumidor `ProcessPaymentWebhookJob` implementado e pronto/integrado ao fluxo de webhooks de pagamento, com base extensível para `SendTransactionalEmailJob`, `DispatchAnnouncementNotificationsJob` e `GenerateCertificatePdfJob`.
- [x] `MockQueue` e testes unitários 1:1 dos Use Cases/Handlers e adaptador passando com cobertura >= 80% na suíte `vendor/bin/phpunit`.
