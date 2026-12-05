TICKET: N/A
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: IOEDU-0019C, fluxo-matricula-snapshot-conteudo

# Fluxo Completo de Vendas do Aluno Logado para Cursos Ativos e Integração Financeira (`providers-sdk`)

## 1. Resumo e Escopo

- **Objetivo:** Substituir os dados estáticos do catálogo público (`cursos`, `cursos/detalhes/(:num)`), do painel do aluno (`aluno/painel`) e do processo de matrícula por um fluxo completo, dinâmico e transacional de vendas e matrículas para alunos autenticados, utilizando oficialmente o pacote **`providers-sdk/providers-sdk` (`^0.2`)** (já instalado em `vendor/providers-sdk/providers-sdk`) como motor único de processamento, captura e consulta de pagamentos para compras avulsas (PIX, Boleto, Cartão de Crédito à vista/parcelado) e assinaturas recorrentes, além de matrícula direta para cursos gratuitos.
- **Ferramenta Oficial de Pagamentos e Captura:** `providers-sdk/providers-sdk` (`^0.2`, via Composer VCS), operando com os contratos `ProvidersSdk\Contracts\PaymentGatewayInterface` e `ProvidersSdk\Contracts\SubscriptionGatewayInterface` e o adaptador ativo `ProvidersSdk\Providers\Asaas\AsaasProvider` (`AsaasConfig` com `Environment::SANDBOX` / `Environment::PRODUCTION`), extensível aos provedores `pagarme` e `mercadopago` já previstos em `payment_providers`.
- **Referências:**
  - Código-base do catálogo e aluno: `application/controllers/Courses.php`, `application/controllers/student/Dashboard.php`, `application/views/public/catalog.php`, `application/views/public/courses/detail.php`, `application/views/student/dashboard.php`.
  - Domínio comercial e financeiro existente: `application/migrations/20261018000001_add_is_available_for_sale_to_courses.php` até `20261018000006_seed_initial_financial_providers.php`, `application/domain/commercial/`, `application/domain/finance/`, `application/migrations/20261129000001_create_course_classes.php`.
  - SDK instalado: `vendor/providers-sdk/providers-sdk/README.md`, `vendor/providers-sdk/providers-sdk/src/Contracts/PaymentGatewayInterface.php`, `vendor/providers-sdk/providers-sdk/src/Contracts/SubscriptionGatewayInterface.php`, `vendor/providers-sdk/providers-sdk/src/Providers/Asaas/AsaasProvider.php`.

### Dentro do Escopo
- Integração completa do pacote **`providers-sdk/providers-sdk` (`^0.2`, já instalado via `composer.json`)** através de adaptador desacoplado na camada de infraestrutura (`ProvidersSdkGatewayAdapter`) + logger PSR-3 (`Ci3PsrLogger`) integrado ao `ActionLogger` do SDK.
- Modelagem completa e migrations das tabelas transacionais: `payment_customers`, `orders`, `subscriptions`, `subscription_cycles`, `charges` e `payment_webhook_events`, além das FKs de `enrollments.order_id` e `enrollments.subscription_id` referenciando a tabela `enrollments` (definida em `docs/specs/fluxo-matricula-snapshot-conteudo.md`).
- Camada de Domínio (`app\domain\sales\`): Entidades, Value Objects, Exceções semânticas (mapeadas em `exceptions_lang.php`) e Repository Interfaces.
- Camada de Infraestrutura: DTOs, Mappers, Models CI3 (`MY_Model`), adaptador do `providers-sdk` e mapeamento de intervalos (`semiannual` ↔ `semiannually`).
- Camada de Aplicação (`app\usecases\catalog\`, `app\usecases\sales\`): listagem dinâmica do catálogo ativo, detalhe público dinâmico, checkout idempotente (gratuito, avulso e assinatura) integrado ao `CreateEnrollmentWithSnapshotUseCase` (captura do snapshot obrigatório no momento da compra), consulta/sincronização de status de pagamento e processamento idempotente de webhooks com ativação/suspensão/revogação de matrícula.
- Camada de Apresentação: atualização de `Courses`, criação de `student/Checkout`, `student/Orders`, `webhooks/Payments`, atualização das views de catálogo/detalhes/checkout/pedidos com tokens `--edu-*` e scripts JS dedicados.
- Testes unitários 1:1 para todos os Use Cases e Feature Tests para catálogo público, checkout e webhooks.

### Fora do Escopo
- Motor de progresso de aulas/blocos, player completo de vídeos e emissão de certificados (`IOEDU-0017` / `student/classroom` permanecerá apenas respeitando a guarda de matrícula ativa).
- Cupons de desconto, carrinhos multi-curso (checkout é 1 curso/produto por pedido) e split de pagamento entre múltiplos recebedores no checkout (embora a estrutura suporte evolução futura).
- Estorno/cancelamento administrativo manual via painel (`admin/relatorios/financeiros`) — nesta etapa o foco é o fluxo de venda do aluno, ativação, sincronização de cobrança e tratamento de eventos de webhook (incluindo estorno/chargeback recebidos do gateway).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Elegibilidade de Curso para Exibição e Venda):**
  - Um curso só aparece no catálogo público (`/cursos`) e pode ser comprado se: `courses.status = 'active'`, `courses.is_available_for_sale = 1`, `courses.deleted_at IS NULL` e possuir um registro válido em `products` (`deleted_at IS NULL`).
  - Se o produto for pago (`is_free = 0`), exige adicionalmente `payment_configuration_id` ativo (`payment_configurations.is_active = 1`, `deleted_at IS NULL`), `payment_accounts.status = 'active'`, `payment_credentials.is_active = 1`, `payment_providers.is_active = 1` e `cost_center_id` ativo (`cost_centers.is_active = 1`).
- **RN-02 (Obrigatoriedade de Aluno Logado no Checkout):**
  - O catálogo (`/cursos`) e a página de detalhes (`/cursos/detalhes/(:num)`) são públicos.
  - O acesso ao checkout (`/aluno/checkout/(:num)`) exige usuário autenticado (`logged_in = true`) com perfil `student` (ou `admin`). Caso um visitante não autenticado clique em "Matricular-se Agora", deve ser redirecionado para `/entrar` preservando a URL de retorno (`intended_url`) para voltar automaticamente ao checkout após o login.
- **RN-03 (Seleção e Capacidade de Turma — `CourseClass`):**
  - Se o curso possuir turmas com status `open_enrollment` dentro da janela (`enrollment_starts_at <= NOW()` ou nulo, e `enrollment_ends_at >= NOW()` ou nulo), o aluno deve selecionar uma turma elegível no checkout (pré-selecionada automaticamente caso exista apenas uma).
  - Para turmas com `enrollment_limit_type = 'limited'`, a verificação de vagas (`COUNT(enrollments ativos ou pending_payment)` < `max_students`) deve ocorrer dentro de transação com lock pessimista (`FOR UPDATE`) na linha de `course_classes` antes de criar o pedido/matrícula.
  - Se o curso não possuir turmas em `open_enrollment`, `class_id` será `null` caso não existam turmas cadastradas para o curso; se existirem turmas cadastradas mas nenhuma aberta/disponível, a venda é bloqueada (`ValidationException("No open class available for enrollment")`).
- **RN-04 (Integridade Financeira — Fonte Única de Verdade no Servidor):**
  - Preço (`amount_in_cents`), moeda (`currency`), modelo de cobrança (`one_time` / `subscription` / `free`), parcelas máximas (`max_installments`), intervalo de assinatura (`subscription_interval`), `max_billing_cycles`, `payment_configuration_id` e `cost_center_id` são **sempre** carregados do banco (`products` + `product_price_versions`), **nunca** aceitos do request HTTP.
  - O método de pagamento enviado pelo aluno deve pertencer à interseção entre `products.payment_methods`, `payment_configurations.allowed_methods` e `payment_providers.supported_methods`.
  - Todo pedido pago grava um snapshot imutável (`product_price_version_id` atual + `commercial_snapshot` JSON) no momento do checkout, garantindo que alterações futuras de preço não afetem pedidos ou assinaturas em andamento.
- **RN-05 (Prevenção de Duplicidade e Idempotência):**
  - Um aluno não pode iniciar novo pedido se já possuir `enrollment` com status `active` ou `pending_payment` para o mesmo `course_id` (salvo se o pedido anterior estiver `failed`, `canceled` ou `expired`). Neste caso, se houver `pending_payment`, o sistema deve redirecioná-lo para a tela de pagamento do pedido pendente em vez de criar uma nova cobrança.
  - Todo POST de checkout deve enviar uma `idempotency_key` (UUID v4 gerada na renderização da tela de checkout). A coluna `orders.idempotency_key` possui índice `UNIQUE`; submissões repetidas retornam o pedido já criado sem chamar o gateway novamente.
- **RN-06 (Separação entre Lock de Banco e Chamada HTTP ao Gateway):**
  - **Nunca** manter transação/lock de banco aberto durante chamada HTTP ao `providers-sdk`. O fluxo de checkout pago segue estritamente 3 fases:
    1. **Fase 1 (Transação DB Local):** Validar elegibilidade, travar turma (se limitada), verificar duplicidade, salvar/atualizar `payment_customers` local, inserir `Order` (`status = 'pending'`) e invocar `CreateEnrollmentWithSnapshotUseCase` para criar `Enrollment` (`status = 'pending_payment'`) já com o **snapshot imutável do conteúdo obrigatório do curso no instante da compra**. Commit imediato.
    2. **Fase 2 (Chamada Externa `providers-sdk`):** Descriptografar `api_key_encrypted` via `CredentialEncryptionInterface`, instanciar o gateway via `ProvidersSdkGatewayAdapter`, resolver/criar cliente no provedor se necessário, e executar `createOrder()` (para `one_time`) ou `createSubscription()` (para `subscription`).
    3. **Fase 3 (Transação DB Local Pós-Gateway):**
       - Em caso de falha de validação ou comunicação do SDK (`ValidationException`, `AuthenticationException`, `ProviderException`, `HttpTransportException`), abrir nova transação para marcar `Order.status = 'failed'` e `Enrollment.status = 'canceled'` (via `UpdateEnrollmentStatusUseCase`) e lançar exceção semântica mapeada.
       - Em caso de sucesso, persistir `provider_order_id`, `Subscription` + `Cycle`s (se assinatura), `Charge`s (dados de PIX, Boleto ou apenas `brand`/`last_four`/`card_token` para Cartão — **nunca** persistir número completo do cartão ou CVV), atualizar `Order.status` e, caso a cobrança já retorne `paid` (ex.: cartão aprovado na hora), ativar imediatamente a `Enrollment` via `ActivateEnrollmentUseCase`.
- **RN-07 (Fluxo Gratuito):**
  - Para produtos com `is_free = 1`, não há chamada ao `providers-sdk`. Uma única transação cria `Order` (`billing_model = 'free'`, `payment_method = 'free'`, `amount_in_cents = 0`, `status = 'paid'`, `paid_at = NOW()`) e invoca `CreateEnrollmentWithSnapshotUseCase` (`origin = 'free'`, `status = 'active'`, com captura do snapshot obrigatório).
- **RN-08 (Cálculo de Expiração de Matrícula):**
  - Para compras avulsas ou gratuitas: se `courses.access_period_type = 'lifetime'`, `enrollments.expires_at = NULL`; se `'limited_time'`, `expires_at = activated_at + courses.access_days dias`.
  - Para assinaturas: `enrollments.expires_at` acompanha o `ends_at` do ciclo pago vigente (com tolerância configurável ou renovado a cada ciclo pago via webhook).
- **RN-09 (Segurança e Idempotência de Webhooks + Sincronização Ativa):**
  - O endpoint de webhook (`POST /webhooks/pagamento/(:any)`) recebe o `provider_slug` (ex.: `asaas`) e o identificador da conta ou busca a `PaymentCredential` correspondente para validar o token de webhook (`webhook_secret_encrypted` descriptografado comparado com `asaas-access-token` via `hash_equals()`).
  - Todo evento recebido é gravado em `payment_webhook_events` com chave única `(provider_slug, event_id)`. Eventos já processados retornam `200 OK` imediatamente (idempotência).
  - Ao processar um evento, o Use Case **consulta o estado autoritativo no gateway** (`$gateway->getCharge($providerChargeId)` ou `$gateway->getSubscription($providerSubId)`) antes de aplicar transições no banco local, evitando spoofing ou eventos fora de ordem.
  - **Transições de Estado por Evento/Sincronização:**
    - `ChargeStatus::PAID` → atualiza `charges.status = 'paid'`, `paid_amount_in_cents`, `paid_at`; recalcula `orders.status` (`paid` se todas as cobranças/primeira parcela aprovada conforme regra, ou `partially_paid`); se assinatura, atualiza `subscription_cycles.status = 'paid'` e renova `enrollments.expires_at`; ativa `enrollments.status = 'active'`.
    - `ChargeStatus::OVERDUE` / `ChargeStatus::FAILED` em assinatura → atualiza `charges.status` e `subscription_cycles.status`, e suspende `enrollments.status = 'suspended'` caso não haja outro ciclo pago vigente.
    - `ChargeStatus::REFUNDED` / `ChargeStatus::CHARGEBACK` → atualiza `charges.status`, `refunded_amount_in_cents`, `refunded_at` (preservando `paid_at`), atualiza `orders.status = 'refunded'` (ou `'partially_refunded'`) e altera `enrollments.status = 'refunded'` (revogando acesso imediato à sala de aula).
- **Caso de Borda 01 (Mapeamento de Intervalo Semestral):**
  - No `io.edu`, `SubscriptionInterval::SEMIANNUAL` usa o valor `'semiannual'`, enquanto no `providers-sdk` `BillingInterval::SEMIANNUALLY` usa `'semiannually'`. O adaptador de infraestrutura deve traduzir explicitamente `'semiannual'` → `BillingInterval::SEMIANNUALLY`.
- **Caso de Borda 02 (Parcelamento no Cartão no Asaas):**
  - Conforme contrato do `providers-sdk`, em compras avulsas parceladas no Asaas (`installments > 1`), `Order->id` retorna o `installmentId` (`inst_...`) e `Order->charges` contém `N` objetos `Charge` (`installmentNumber` 1..N). Se a 1ª parcela for `PAID` na criação, o `Order` vem como `PARTIALLY_PAID` no SDK; a matrícula do aluno deve ser **ativada imediatamente** na aprovação da 1ª parcela (não esperar todas as parcelas vencerem).
- **Caso de Borda 03 (Dados Incompletos do Aluno para Gateway):**
  - `users` no `io.edu` armazena apenas `name`, `email`, `password`. O `providers-sdk` (`CustomerInput` e `CardHolderInput`) exige `document` (CPF/CNPJ válido) e, para cartão de crédito, endereço completo (`postalCode`, `addressNumber`, `phone`). Esses dados são coletados no checkout e persistidos em `payment_customers` para reutilização em compras futuras.
- **Caso de Borda 04 (Acesso à Sala de Aula sem Matrícula Ativa):**
  - `student/Dashboard::classroom($course_id)` deve validar que o aluno logado possui `Enrollment` com status `active` (e não expirada) para o curso antes de carregar a sala de aula, lançando `ForbiddenException` / redirecionando caso contrário.

---

## 3. Banco de Dados

> Todas as tabelas seguem o padrão do projeto (`INT(10) UNSIGNED AUTO_INCREMENT`, `created_at`, `updated_at`, `deleted_at` quando aplicável, FKs em migration separada com nomenclatura `fk_<tabela>_<coluna>`).

- **Migrations:**
  - `application/migrations/20261130000003_create_sales_financial_tables.php` (`Migration_Create_sales_financial_tables`)
  - `application/migrations/20261130000004_add_sales_financial_foreign_keys.php` (`Migration_Add_sales_financial_foreign_keys`)
  - *Nota:* As tabelas `enrollments` e `enrollment_curriculum_snapshots` são criadas em `20261130000001` e `20261130000002` (`fluxo-matricula-snapshot-conteudo.md`); esta migration adiciona também as FKs `fk_enrollments_order_id` e `fk_enrollments_subscription_id` em `enrollments`.

- **Tabela `payment_customers`:**
  - `id` (INT unsigned AI, PK)
  - `user_id` (INT unsigned, NOT NULL)
  - `payment_account_id` (INT unsigned, NOT NULL)
  - `provider_customer_id` (VARCHAR 150, NULL — ex.: `cus_...` no Asaas)
  - `document_number` (VARCHAR 20, NOT NULL — CPF/CNPJ apenas dígitos)
  - `mobile_phone` (VARCHAR 20, NULL)
  - `postal_code` (VARCHAR 12, NULL)
  - `street` (VARCHAR 255, NULL)
  - `address_number` (VARCHAR 30, NULL)
  - `address_complement` (VARCHAR 100, NULL)
  - `neighborhood` (VARCHAR 100, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)

- **Tabela `orders`:**
  - `id` (INT unsigned AI, PK)
  - `reference_id` (VARCHAR 64, NOT NULL, UNIQUE)
  - `idempotency_key` (VARCHAR 64, NOT NULL, UNIQUE)
  - `user_id` (INT unsigned, NOT NULL)
  - `course_id` (INT unsigned, NOT NULL)
  - `class_id` (INT unsigned, NULL)
  - `product_id` (INT unsigned, NOT NULL)
  - `product_price_version_id` (INT unsigned, NULL)
  - `payment_configuration_id` (INT unsigned, NULL)
  - `payment_account_id` (INT unsigned, NULL)
  - `cost_center_id` (INT unsigned, NULL)
  - `payment_customer_id` (INT unsigned, NULL)
  - `billing_model` (ENUM `'one_time'`, `'subscription'`, `'free'`, NOT NULL)
  - `payment_method` (ENUM `'pix'`, `'boleto'`, `'credit_card'`, `'free'`, NOT NULL)
  - `installments` (TINYINT unsigned, NOT NULL, DEFAULT 1)
  - `amount_in_cents` (INT unsigned, NOT NULL)
  - `currency` (VARCHAR 3, NOT NULL, DEFAULT `'BRL'`)
  - `status` (ENUM `'pending'`, `'paid'`, `'partially_paid'`, `'failed'`, `'canceled'`, `'refunded'`, `'partially_refunded'`, NOT NULL, DEFAULT `'pending'`)
  - `provider_order_id` (VARCHAR 150, NULL)
  - `provider_slug` (VARCHAR 50, NULL)
  - `commercial_snapshot` (JSON, NOT NULL)
  - `failure_reason` (VARCHAR 500, NULL)
  - `paid_at` (DATETIME, NULL)
  - `canceled_at` (DATETIME, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)
  - `deleted_at` (DATETIME, NULL)

- **Tabela `subscriptions`:**
  - `id` (INT unsigned AI, PK)
  - `order_id` (INT unsigned, NOT NULL)
  - `reference_id` (VARCHAR 64, NOT NULL, UNIQUE)
  - `user_id` (INT unsigned, NOT NULL)
  - `course_id` (INT unsigned, NOT NULL)
  - `class_id` (INT unsigned, NULL)
  - `product_id` (INT unsigned, NOT NULL)
  - `payment_configuration_id` (INT unsigned, NOT NULL)
  - `payment_account_id` (INT unsigned, NOT NULL)
  - `cost_center_id` (INT unsigned, NULL)
  - `payment_customer_id` (INT unsigned, NOT NULL)
  - `provider_subscription_id` (VARCHAR 150, NULL)
  - `status` (ENUM `'pending'`, `'active'`, `'paused'`, `'canceled'`, `'expired'`, NOT NULL, DEFAULT `'pending'`)
  - `interval` (ENUM `'weekly'`, `'biweekly'`, `'monthly'`, `'bimonthly'`, `'quarterly'`, `'semiannual'`, `'yearly'`, NOT NULL)
  - `payment_method` (ENUM `'pix'`, `'boleto'`, `'credit_card'`, NOT NULL)
  - `amount_in_cents` (INT unsigned, NOT NULL)
  - `currency` (VARCHAR 3, NOT NULL, DEFAULT `'BRL'`)
  - `max_cycles` (SMALLINT unsigned, NULL)
  - `next_due_date` (DATETIME, NULL)
  - `end_date` (DATETIME, NULL)
  - `canceled_at` (DATETIME, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)
  - `deleted_at` (DATETIME, NULL)

- **Tabela `subscription_cycles`:**
  - `id` (INT unsigned AI, PK)
  - `subscription_id` (INT unsigned, NOT NULL)
  - `provider_cycle_id` (VARCHAR 150, NOT NULL)
  - `sequence` (INT unsigned, NOT NULL)
  - `starts_at` (DATETIME, NOT NULL)
  - `ends_at` (DATETIME, NOT NULL)
  - `status` (ENUM `'pending'`, `'paid'`, `'partially_paid'`, `'overdue'`, `'failed'`, `'canceled'`, `'refunded'`, NOT NULL, DEFAULT `'pending'`)
  - `amount_in_cents` (INT unsigned, NOT NULL)
  - `currency` (VARCHAR 3, NOT NULL, DEFAULT `'BRL'`)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)

- **Tabela `charges`:**
  - `id` (INT unsigned AI, PK)
  - `order_id` (INT unsigned, NULL)
  - `subscription_id` (INT unsigned, NULL)
  - `subscription_cycle_id` (INT unsigned, NULL)
  - `payment_account_id` (INT unsigned, NOT NULL)
  - `provider_charge_id` (VARCHAR 150, NOT NULL)
  - `provider_order_id` (VARCHAR 150, NULL)
  - `provider_subscription_id` (VARCHAR 150, NULL)
  - `provider_cycle_id` (VARCHAR 150, NULL)
  - `reference_id` (VARCHAR 64, NULL)
  - `payment_method` (ENUM `'pix'`, `'boleto'`, `'credit_card'`, NOT NULL)
  - `status` (ENUM `'pending'`, `'authorized'`, `'paid'`, `'overdue'`, `'failed'`, `'canceled'`, `'refunded'`, `'partially_refunded'`, `'chargeback'`, NOT NULL, DEFAULT `'pending'`)
  - `amount_in_cents` (INT unsigned, NOT NULL)
  - `paid_amount_in_cents` (INT unsigned, NULL)
  - `refunded_amount_in_cents` (INT unsigned, NULL)
  - `currency` (VARCHAR 3, NOT NULL, DEFAULT `'BRL'`)
  - `installment_number` (TINYINT unsigned, NULL)
  - `due_date` (DATETIME, NULL)
  - `paid_at` (DATETIME, NULL)
  - `refunded_at` (DATETIME, NULL)
  - `pix_copy_paste` (TEXT, NULL)
  - `pix_qr_code_base64` (LONGTEXT, NULL)
  - `pix_expires_at` (DATETIME, NULL)
  - `boleto_digitable_line` (VARCHAR 100, NULL)
  - `boleto_barcode` (VARCHAR 100, NULL)
  - `boleto_pdf_url` (VARCHAR 500, NULL)
  - `boleto_our_number` (VARCHAR 100, NULL)
  - `card_brand` (VARCHAR 50, NULL)
  - `card_last_four` (VARCHAR 4, NULL)
  - `card_token` (VARCHAR 255, NULL)
  - `payment_url` (VARCHAR 500, NULL)
  - `receipt_url` (VARCHAR 500, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)
  - `updated_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)

- **Tabela `payment_webhook_events`:**
  - `id` (BIGINT unsigned AI, PK)
  - `provider_slug` (VARCHAR 50, NOT NULL)
  - `payment_account_id` (INT unsigned, NULL)
  - `event_id` (VARCHAR 150, NULL)
  - `event_type` (VARCHAR 100, NOT NULL)
  - `provider_charge_id` (VARCHAR 150, NULL)
  - `provider_subscription_id` (VARCHAR 150, NULL)
  - `payload` (JSON, NOT NULL)
  - `processing_status` (ENUM `'received'`, `'processed'`, `'ignored'`, `'failed'`, NOT NULL, DEFAULT `'received'`)
  - `error_message` (TEXT, NULL)
  - `processed_at` (DATETIME, NULL)
  - `created_at` (DATETIME, NOT NULL DEFAULT CURRENT_TIMESTAMP)

- **Índices e Constraints:**
  - `payment_customers`: `UNIQUE KEY uq_pay_cust_user_account (user_id, payment_account_id)`, `INDEX idx_pay_cust_provider_id (provider_customer_id)`.
  - `orders`: `UNIQUE KEY uq_orders_reference_id (reference_id)`, `UNIQUE KEY uq_orders_idempotency_key (idempotency_key)`, `INDEX idx_orders_user_status (user_id, status)`, `INDEX idx_orders_provider_order (provider_order_id)`.
  - `subscriptions`: `UNIQUE KEY uq_subs_reference_id (reference_id)`, `INDEX idx_subs_provider_sub (provider_subscription_id)`, `INDEX idx_subs_user_status (user_id, status)`.
  - `subscription_cycles`: `UNIQUE KEY uq_sub_cycles_provider (subscription_id, provider_cycle_id)`.
  - `charges`: `UNIQUE KEY uq_charges_account_provider (payment_account_id, provider_charge_id)`, `INDEX idx_charges_order (order_id)`, `INDEX idx_charges_subscription (subscription_id)`, `INDEX idx_charges_status (status)`.
  - `payment_webhook_events`: `UNIQUE KEY uq_webhook_provider_event (provider_slug, event_id)`, `INDEX idx_webhook_charge (provider_charge_id)`, `INDEX idx_webhook_status (processing_status)`.
  - Foreign keys em `20261130000004_add_sales_financial_foreign_keys.php` com `ON DELETE RESTRICT ON UPDATE CASCADE` para referências financeiras/acadêmicas críticas (`users`, `courses`, `products`, `orders`, `subscriptions`, `subscription_cycles`, `payment_accounts`, `payment_configurations`, `payment_customers`) e `ON DELETE SET NULL ON UPDATE CASCADE` para opcionais (`class_id`, `product_price_version_id`, `cost_center_id`, `enrollments.order_id`, `enrollments.subscription_id`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\sales` (`application/domain/sales/`). (Entidades e repositórios de matrícula pertencem a `app\domain\enrollment` em `docs/specs/fluxo-matricula-snapshot-conteudo.md`.)

- **Entities (`sales`):**
  - `application/domain/sales/PaymentCustomer.php` — vincula `user_id` + `payment_account_id` + `provider_customer_id` + dados fiscais/endereço (`CpfCnpj`).
  - `application/domain/sales/Order.php` — `create_free()`, `create_paid()`, `attach_provider_order()`, `mark_paid()`, `mark_partially_paid()`, `mark_failed()`, `mark_refunded()`, `mark_canceled()`.
  - `application/domain/sales/Subscription.php` — `create()`, `attach_provider_subscription()`, `activate()`, `suspend()`, `cancel()`, `expire()`.
  - `application/domain/sales/SubscriptionCycle.php` — `create()`, `update_status()`.
  - `application/domain/sales/Charge.php` — `create()`, `sync_from_gateway()`, `apply_pix_data()`, `apply_boleto_data()`, `apply_card_data()`.
  - `application/domain/sales/PaymentWebhookEvent.php` — `receive()`, `mark_processed()`, `mark_ignored()`, `mark_failed()`.
- **Value Objects:**
  - `application/domain/sales/value_objects/CpfCnpj.php` — valida dígitos verificadores de CPF (11) / CNPJ (14), normaliza sem pontuação, imutável, implementa `__toString()`.
  - `application/domain/sales/value_objects/OrderStatus.php` — espelha os 7 estados de `ProvidersSdk\Domain\Enum\OrderStatus`.
  - `application/domain/sales/value_objects/ChargeStatus.php` — espelha os 9 estados de `ProvidersSdk\Domain\Enum\ChargeStatus`.
  - `application/domain/sales/value_objects/SubscriptionStatus.php` — espelha os 5 estados de `ProvidersSdk\Domain\Enum\SubscriptionStatus`.
  - `application/domain/sales/value_objects/CycleStatus.php` — espelha os 7 estados de `ProvidersSdk\Domain\Enum\CycleStatus`.
- **Gateway Abstraction Port (`sales`):**
  - `application/domain/sales/ports/PaymentGatewayPortInterface.php` — contrato de domínio que recebe `PaymentConfiguration` / `PaymentAccount` / `PaymentCredential` e expõe `create_one_off_order(...)`, `create_subscription(...)`, `fetch_charge(...)`, `fetch_subscription(...)` retornando estruturas normalizadas (sem vazar classes de HTTP ou SDK para o domínio/usecases).
- **Exceções Semânticas & Traduções (`application/language/english/exceptions_lang.php` e `portuguese-brazilian/exceptions_lang.php`):**
  - `"Course is not available for sale"` (`ValidationException`)
  - `"No open class available for enrollment"` (`ValidationException`)
  - `"Selected class is not accepting enrollments"` (`ValidationException`)
  - `"Selected class has reached maximum student capacity"` (`ConflictException`)
  - `"Student is already enrolled in this course"` (`ConflictException`)
  - `"Payment method is not allowed for this product"` (`ValidationException`)
  - `"Invalid installment count for this product"` (`ValidationException`)
  - `"Invalid CPF or CNPJ document"` (`ValidationException`)
  - `"Cardholder billing details are required for credit card payment"` (`ValidationException`)
  - `"Order not found"` (`NotFoundException`)
  - `"Enrollment not found"` (`NotFoundException`)
  - `"Payment gateway rejected the transaction"` (`ValidationException`)
  - `"Payment gateway communication failed"` (`ConflictException`)
  - `"Invalid webhook signature"` (`UnauthorizedException`)
  - `"You do not have an active enrollment for this course"` (`ForbiddenException`)
- **Repository Interfaces:**
  - `application/domain/sales/repositories/PaymentCustomerRepositoryInterface.php`
  - `application/domain/sales/repositories/OrderRepositoryInterface.php`
  - `application/domain/sales/repositories/SubscriptionRepositoryInterface.php`
  - `application/domain/sales/repositories/SubscriptionCycleRepositoryInterface.php`
  - `application/domain/sales/repositories/ChargeRepositoryInterface.php`
  - `application/domain/sales/repositories/PaymentWebhookEventRepositoryInterface.php`
  - `application/domain/enrollment/repositories/EnrollmentRepositoryInterface.php` (inclui `count_occupied_seats_by_class(int $class_id): int` e `find_active_or_pending_by_user_and_course(...)`).

---

## 5. Camada de Aplicação

> Namespaces base: `app\usecases\catalog`, `app\usecases\sales`, `app\usecases\enrollment`.

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `catalog\ListActiveCatalogCoursesUseCase` | `CourseRepositoryInterface`, `ProductRepositoryInterface`, `CategoryRepositoryInterface` | Lista cursos com `status = 'active'` e `is_available_for_sale = 1`, filtráveis por busca, categoria e ordenação (preço, recentes), enriquecidos com dados do `Product`. | Nenhuma |
| `catalog\GetPublicCourseDetailUseCase` | `CourseRepositoryInterface`, `ProductRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface`, `ClassRepositoryInterface`, `EnrollmentRepositoryInterface` | Carrega curso ativo, ementa (módulos + aulas), condição comercial (`Product`), turmas com `open_enrollment` e vagas restantes, e indica se o aluno logado já possui matrícula ativa/pendente. | `NotFoundException` (`"Course not found"`) |
| `sales\GetCheckoutContextUseCase` | `CourseRepositoryInterface`, `ProductRepositoryInterface`, `PaymentConfigurationRepositoryInterface`, `PaymentProviderRepositoryInterface`, `ClassRepositoryInterface`, `PaymentCustomerRepositoryInterface`, `EnrollmentRepositoryInterface`, `UserRepositoryInterface` | Valida elegibilidade de venda, resolve métodos de pagamento permitidos (interseção produto ∩ config ∩ provedor), parcelas disponíveis, turmas abertas, dados prévios do cliente e detecta matrícula pendente existente para redirecionamento. | `NotFoundException`, `ValidationException` (`"Course is not available for sale"`), `ConflictException` (`"Student is already enrolled in this course"`) |
| `sales\CheckoutCourseUseCase` | `TransactionInterface`, `CourseRepositoryInterface`, `ProductRepositoryInterface`, `ProductPriceVersionRepositoryInterface`, `PaymentConfigurationRepositoryInterface`, `PaymentAccountRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentProviderRepositoryInterface`, `PaymentCustomerRepositoryInterface`, `OrderRepositoryInterface`, `SubscriptionRepositoryInterface`, `SubscriptionCycleRepositoryInterface`, `ChargeRepositoryInterface`, `UserRepositoryInterface`, `PaymentGatewayPortInterface`, `CreateEnrollmentWithSnapshotUseCase`, `ActivateEnrollmentUseCase`, `UpdateEnrollmentStatusUseCase` | Orquestra o checkout completo em 3 fases: (1) validação + idempotência + criação de `Order` e invocação de `CreateEnrollmentWithSnapshotUseCase` (que trava turma e grava o snapshot obrigatório no momento da compra); (2) fluxo gratuito imediato OU chamada ao `providers-sdk` via `PaymentGatewayPortInterface`; (3) persistência de `Charge`/`Subscription`/`Cycle` e ativação via `ActivateEnrollmentUseCase` (ou cancelamento via `UpdateEnrollmentStatusUseCase` em caso de falha). | `NotFoundException`, `ValidationException`, `ConflictException` |
| `sales\GetStudentOrderDetailUseCase` | `OrderRepositoryInterface`, `ChargeRepositoryInterface`, `SubscriptionRepositoryInterface`, `CourseRepositoryInterface`, `EnrollmentRepositoryInterface` | Retorna detalhes do pedido, cobrança ativa (PIX QR Code/Copia e Cola, linha digitável/PDF do Boleto, resumo do cartão) e status da matrícula para o aluno dono do pedido. | `NotFoundException` (`"Order not found"`), `ForbiddenException` (`"Access forbidden"`) |
| `sales\SyncOrderPaymentStatusUseCase` | `TransactionInterface`, `OrderRepositoryInterface`, `ChargeRepositoryInterface`, `SubscriptionRepositoryInterface`, `SubscriptionCycleRepositoryInterface`, `EnrollmentRepositoryInterface`, `CourseRepositoryInterface`, `PaymentConfigurationRepositoryInterface`, `PaymentAccountRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentProviderRepositoryInterface`, `PaymentGatewayPortInterface` | Consulta o gateway (`fetch_charge` / `fetch_subscription`) para pedidos/cobranças ainda `pending`, sincroniza status no banco e ativa/atualiza `Enrollment` se pago. Usado pelo polling da tela de pagamento e por re-sincronização manual. | `NotFoundException`, `ForbiddenException`, `ConflictException` |
| `sales\ProcessPaymentWebhookUseCase` | `TransactionInterface`, `PaymentWebhookEventRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentAccountRepositoryInterface`, `PaymentProviderRepositoryInterface`, `ChargeRepositoryInterface`, `OrderRepositoryInterface`, `SubscriptionRepositoryInterface`, `SubscriptionCycleRepositoryInterface`, `EnrollmentRepositoryInterface`, `CourseRepositoryInterface`, `CredentialEncryptionInterface`, `PaymentGatewayPortInterface` | Valida assinatura/token do webhook, garante idempotência em `payment_webhook_events`, consulta estado autoritativo no gateway e aplica transições de estado em `Charge`, `Order`, `Subscription`, `Cycle` e `Enrollment` (ativação, suspensão ou revogação por estorno/chargeback). | `UnauthorizedException` (`"Invalid webhook signature"`) |
| `sales\ListStudentOrdersUseCase` | `OrderRepositoryInterface`, `CourseRepositoryInterface`, `ChargeRepositoryInterface` | Lista histórico de pedidos e cobranças do aluno logado. | Nenhuma |

---

## 6. Camada de Infraestrutura

> Pasta `application/models/` (sem namespace, extends `MY_Model`) e `application/infrastructure/payment/` (namespace PSR-4 `app\infrastructure\payment`).

- **Composer (`composer.json`):**
  - Pacote `"providers-sdk/providers-sdk": "^0.2"` já instalado em `vendor/providers-sdk/providers-sdk` via repositório VCS `https://github.com/leandro-wrocha-ferreira/providers-sdk.git`.
- **Adaptador `providers-sdk` (`application/infrastructure/payment/` e `application/infrastructure/logging/`):**
  - `application/infrastructure/logging/Ci3PsrLogger.php` — implementa `Psr\Log\LoggerInterface` encapsulando `log_message()` do CI3, injetado no `AsaasProvider` para que o `ProvidersSdk\Logging\ActionLogger` registre início, sucesso, duração (`duration_ms`) e falhas de cada chamada ao gateway sem vazar PII.
  - `application/infrastructure/payment/ProvidersSdkGatewayAdapter.php` — implementa `PaymentGatewayPortInterface`. Responsabilidades exatas:
    - **Resolução de Credenciais e Provedor:** Recebe `PaymentProvider`, `PaymentAccount` e `PaymentCredential`; descriptografa `api_key_encrypted` via `CredentialEncryptionInterface`; converte `PaymentAccount::get_environment()` para `ProvidersSdk\Domain\Enum\Environment::from($env)`; para `provider_slug === 'asaas'`, instancia `new AsaasProvider(new AsaasConfig(apiKey: $api_key, environment: $sdk_env, timeoutSeconds: 30), logger: $this->logger)`. Provedores ainda não suportados no SDK lançam `ValidationException`.
    - **Compra Avulsa (`create_one_off_order`):** Monta `CreateOrderInput` com `CustomerInput` (enviando `providerCustomerId` se já existir em `payment_customers`, caso contrário o `AsaasCustomerResolver` resolve/cria e devolve `Customer->id` para persistência local), `Money::brl($amount_in_cents)`, `PaymentMethodInput` (`PaymentMethod::from(...)`, `dueDate` de `+3 days` para PIX/Boleto ou hoje para Cartão, `installments`, e `CardInput` + `CardHolderInput` + `remoteIp` para Cartão), `referenceId` (`orders.reference_id`), `description` e `OrderItem`, chamando `$gateway->createOrder($input)`.
    - **Assinatura (`create_subscription`):** Monta `CreateSubscriptionInput` traduzindo explicitamente `SubscriptionInterval::SEMIANNUAL` (`'semiannual'`) → `BillingInterval::SEMIANNUALLY` (`'semiannually'`), informando `maxCycles` quando configurado no `Product`, e chamando `$gateway->createSubscription($input)`.
    - **Captura / Consulta Autoritativa (`fetch_charge`, `fetch_subscription`, `fetch_order`):** Executa `$gateway->getCharge($provider_charge_id)`, `$gateway->getSubscription($provider_subscription_id)` e `$gateway->getOrder($provider_order_id)` para sincronização de polling e validação de webhooks.
    - **Tradução de Exceções do SDK:**
      - `ProvidersSdk\Domain\Exception\ValidationException` → `app\domain\exceptions\ValidationException("Payment gateway rejected the transaction")`
      - `ProvidersSdk\Domain\Exception\ResourceNotFoundException` → `app\domain\exceptions\NotFoundException("Order not found")`
      - `ProvidersSdk\Domain\Exception\AuthenticationException` / `HttpTransportException` / `ProviderException` → `app\domain\exceptions\ConflictException("Payment gateway communication failed")`
- **Models (`application/models/`):**
  - `application/models/Payment_customer_model.php` (implements `PaymentCustomerRepositoryInterface`)
  - `application/models/Order_model.php` (implements `OrderRepositoryInterface`)
  - `application/models/Subscription_model.php` (implements `SubscriptionRepositoryInterface`)
  - `application/models/Subscription_cycle_model.php` (implements `SubscriptionCycleRepositoryInterface`)
  - `application/models/Charge_model.php` (implements `ChargeRepositoryInterface`)
  - `application/models/Payment_webhook_event_model.php` (implements `PaymentWebhookEventRepositoryInterface`)
  - Estender `Course_model.php` com `find_active_catalog(array $filters)` e `Course_class_model.php` com `find_open_by_course_id(int $course_id)`.
- **Database DTOs & Mappers (`application/models/dtos/` e `application/models/mappers/`):**
  - `PaymentCustomerDto` / `PaymentCustomerMapper`
  - `OrderDto` / `OrderMapper`
  - `SubscriptionDto` / `SubscriptionMapper`
  - `SubscriptionCycleDto` / `SubscriptionCycleMapper`
  - `ChargeDto` / `ChargeMapper`
  - `PaymentWebhookEventDto` / `PaymentWebhookEventMapper`
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas em `application/domain/`, `application/usecases/`, `application/infrastructure/`, `application/models/dtos/` e `application/models/mappers/`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `cursos` → `courses/index` (já existe, passará a ser dinâmica)
  - `cursos/detalhes/(:num)` → `courses/detail/$1` (já existe, passará a ser dinâmica)
  - `aluno/painel` → `student/dashboard/index` (já existe, passará a ser dinâmica)
  - `aluno/checkout/(:num)` → `student/checkout/index/$1` (GET exibe checkout, POST processa compra)
  - `aluno/pedidos` → `student/orders/index` (GET lista pedidos do aluno)
  - `aluno/pedidos/(:num)` → `student/orders/detail/$1` (GET exibe página do pedido com QR Code PIX / Boleto / status)
  - `aluno/pedidos/(:num)/status` → `student/orders/status/$1` (GET JSON polling/sincronização)
  - `webhooks/pagamento/(:any)` → `webhooks/payments/handle/$1` (POST público para callbacks do gateway)
- **Permissões RBAC (`application/hooks/Middleware.php`):**
  - Adicionar `'webhooks'` ao array `$public_routes` em `Middleware::validate()` para permitir recebimento de callbacks externos sem sessão.
  - Rotas `aluno/*` continuam protegidas para usuários autenticados com `RoleSlug::STUDENT` ou `RoleSlug::ADMIN`.
  - Em `Auth.php`, suportar parâmetro `redirect` (validado contra URL interna `base_url()`) ou `session->userdata('intended_url')` para retornar ao checkout após login.
- **Controllers (`application/controllers/`):**
  - `application/controllers/Courses.php` — injetar `ListActiveCatalogCoursesUseCase` e `GetPublicCourseDetailUseCase` para renderizar catálogo e detalhes reais.
  - `application/controllers/student/Dashboard.php` — usar `ListStudentDashboardDataUseCase` no `index()` e `VerifyStudentCourseAccessUseCase` no `classroom($course_id)`.
  - `application/controllers/student/Checkout.php` — extends `MY_Controller`, processa GET/POST de checkout sem `try...catch` manual, valida formulário com `$this->form_validation->run() === TRUE` e delega ao `CheckoutCourseUseCase`.
  - `application/controllers/student/Orders.php` — extends `MY_Controller`, exibe lista e detalhes de pedidos (`detail`), e endpoint JSON `status` usando `json_response()`.
  - `application/controllers/webhooks/Payments.php` — extends `MY_Controller`, lê raw body JSON e headers (`asaas-access-token`), delega ao `ProcessPaymentWebhookUseCase` e responde via `json_response(['status' => 'ok'], 200)`.
- **Views & UI (`application/views/`):**
  - `application/views/public/catalog.php` — substituir cards estáticos por loop dinâmico de cursos ativos, filtros reais por categoria/busca/ordenação e badge de preço/gratuito.
  - `application/views/public/courses/detail.php` — substituir conteúdo estático por dados reais do curso, módulos/aulas, turmas abertas, preço/parcelamento e botão dinâmico ("Matricular-se Agora" / "Ir para Checkout" / "Continuar Estudando" / "Concluir Pagamento Pendente").
  - `application/views/student/dashboard.php` — substituir cards estáticos por matrículas reais do aluno (ativas e pendentes de pagamento).
  - `application/views/student/checkout.php` — nova view com tokens `--edu-*` e classes `.edu-*` (Light/Dark), `animate-fade-up`, resumo do curso/turma, seleção de método de pagamento (`pix`, `boleto`, `credit_card`), formulário de dados fiscais/endereço e campos de cartão exibidos condicionalmente.
  - `application/views/student/orders/index.php` e `application/views/student/orders/detail.php` — nova tela de acompanhamento de pedido com exibição de QR Code PIX + botão copiar código, linha digitável + link PDF do Boleto, resumo da assinatura/parcelas e indicador de confirmação automática via polling.
- **JavaScript (`public/assets/js/`):**
  - `public/assets/js/pages/student/checkout.js` — alternância dinâmica entre PIX/Boleto/Cartão, cálculo visual de parcelas, máscaras de CPF/CNPJ, CEP, telefone e cartão, prevenção de duplo clique no submit.
  - `public/assets/js/pages/student/order-detail.js` — botão "Copiar PIX Copia e Cola" / linha digitável e polling periódico em `GET /aluno/pedidos/(:num)/status` enquanto status for `pending`.
- **Mapa de Telas Stitch:**
  - *Não aplicável nesta spec* — as views `public/catalog.php`, `public/courses/detail.php` e `student/dashboard.php` já seguem o Design System `.edu-*` / tokens `--edu-*`, e as novas views (`student/checkout.php`, `student/orders/*`) seguirão estritamente os mesmos componentes `.edu-*` e tokens `--edu-*`.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/catalog/ListActiveCatalogCoursesUseCaseTest.php`
  - `tests/unit/usecases/catalog/GetPublicCourseDetailUseCaseTest.php`
  - `tests/unit/usecases/sales/GetCheckoutContextUseCaseTest.php`
  - `tests/unit/usecases/sales/CheckoutCourseUseCaseTest.php` (cobrindo: curso gratuito, PIX, Boleto, Cartão à vista aprovado na hora, Cartão parcelado 3x, Assinatura mensal/semestral, turma lotada, idempotência, falha de gateway fazendo rollback de pedido/matrícula e criação do snapshot obrigatório)
  - `tests/unit/usecases/sales/GetStudentOrderDetailUseCaseTest.php`
  - `tests/unit/usecases/sales/SyncOrderPaymentStatusUseCaseTest.php`
  - `tests/unit/usecases/sales/ProcessPaymentWebhookUseCaseTest.php` (cobrindo: assinatura inválida, evento duplicado idempotente, confirmação de pagamento ativando matrícula, estorno/chargeback revogando matrícula, atraso de assinatura suspendendo matrícula)
  - `tests/unit/usecases/sales/ListStudentOrdersUseCaseTest.php`
- **Mocks Compartilhados (`tests/unit/mocks/`):**
  - `tests/unit/mocks/repositories/MockPaymentCustomerRepository.php`
  - `tests/unit/mocks/repositories/MockOrderRepository.php`
  - `tests/unit/mocks/repositories/MockSubscriptionRepository.php`
  - `tests/unit/mocks/repositories/MockSubscriptionCycleRepository.php`
  - `tests/unit/mocks/repositories/MockChargeRepository.php`
  - `tests/unit/mocks/repositories/MockPaymentWebhookEventRepository.php`
  - `tests/unit/mocks/repositories/MockEnrollmentRepository.php`
  - `tests/unit/mocks/ports/MockPaymentGatewayPort.php`
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/PublicCatalogTest.php` — catálogo e detalhes exibem apenas cursos ativos e disponíveis para venda; curso inativo/rascunho retorna 404.
  - `tests/feature/StudentCheckoutFlowTest.php` — redirecionamento para login quando deslogado; acesso ao checkout logado como aluno; bloqueio de acesso à sala de aula sem matrícula ativa (403).
  - `tests/feature/PaymentWebhookTest.php` — rejeição com 401 para token inválido e resposta 200 idempotente para payload válido.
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
1. Validar carregamento do pacote `providers-sdk/providers-sdk` (`^0.2`, já instalado em `vendor/providers-sdk/providers-sdk`) via autoloader no container.
2. Garantir execução prévia da spec `fluxo-matricula-snapshot-conteudo.md` (`enrollments` e `enrollment_curriculum_snapshots`).
3. Criar migrations das 6 tabelas financeiras (`payment_customers`, `orders`, `subscriptions`, `subscription_cycles`, `charges`, `payment_webhook_events`) e migration separada de FKs (incluindo `enrollments.order_id` e `enrollments.subscription_id`).
4. Implementar Camada de Domínio (`app\domain\sales\*`), exceções e traduções em `exceptions_lang.php`.
5. Implementar Camada de Infraestrutura (`Ci3PsrLogger`, `ProvidersSdkGatewayAdapter`, DTOs, Mappers, Models + `composer dump-autoload`).
6. Implementar Camada de Aplicação (Use Cases `catalog` e `sales`) + Mocks compartilhados + Testes Unitários 1:1.
7. Implementar Camada de Apresentação (Rotas, ajuste de `Middleware.php`, Controllers, Views dinâmicas, JS) + Testes de Feature.
8. Executar auditoria completa com scripts em `.agents/scripts/` e suíte `vendor/bin/phpunit` (mínimo 80% de cobertura).

### Critérios de Aceite
- [ ] Catálogo público (`/cursos`), detalhes do curso (`/cursos/detalhes/(:num)`) e painel do aluno (`/aluno/painel`) operam 100% com dados dinâmicos do banco, exibindo apenas cursos ativos e elegíveis para venda.
- [ ] Fluxo de venda do aluno logado suporta matrícula gratuita, compra avulsa (PIX, Boleto e Cartão de Crédito à vista/parcelado) e assinatura recorrente via `providers-sdk`, sem confiança em preços ou configurações vindos do frontend.
- [ ] Nenhuma transação de banco permanece aberta durante chamadas HTTP ao gateway; falhas de gateway revertem o estado do pedido/matrícula e vagas em turmas limitadas são protegidas por lock pessimista (`FOR UPDATE`).
- [ ] Webhooks (`/webhooks/pagamento/(:any)`) validam assinatura, garantem idempotência em `payment_webhook_events`, consultam o estado autoritativo no gateway e atualizam `charges`, `orders`, `subscriptions`, `subscription_cycles` e `enrollments`.
- [ ] Sala de aula (`/aluno/aula/(:num)`) bloqueia acesso de alunos sem matrícula ativa.
- [ ] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passam integralmente sem violações.
