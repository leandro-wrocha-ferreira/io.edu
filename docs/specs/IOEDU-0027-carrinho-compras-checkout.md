TICKET: IOEDU-0027
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Nenhuma

# Transformar Checkout em Carrinho de Compras

## 1. Resumo e Escopo

- **Objetivo:** Evoluir o fluxo atual de checkout unitário por curso (`student/Checkout.php`, `CheckoutCourseUseCase`, `Order`) para um **Carrinho de Compras** em DDD-Lite que permita ao aluno adicionar, selecionar turma, visualizar resumo financeiro e remover múltiplos cursos/produtos antes de finalizar o pagamento e gerar as matrículas correspondentes.
- **Referências:**
  - Ticket: [IOEDU-0027.md](file:///home/rocha/my-projects/io.edu/tickets/IOEDU-0027.md)
  - Biblioteca nativa analisada: [Cart.php](file:///home/rocha/my-projects/io.edu/system/libraries/Cart.php)
  - Fluxo atual de checkout: [Checkout.php](file:///home/rocha/my-projects/io.edu/application/controllers/student/Checkout.php), [CheckoutCourseUseCase.php](file:///home/rocha/my-projects/io.edu/application/usecases/sales/CheckoutCourseUseCase.php), [GetCheckoutContextUseCase.php](file:///home/rocha/my-projects/io.edu/application/usecases/sales/GetCheckoutContextUseCase.php), [Order.php](file:///home/rocha/my-projects/io.edu/application/domain/sales/Order.php)

### Análise: `CI_Cart` Nativo vs Carrinho DDD-Lite

A inspeção direta de `system/libraries/Cart.php` (`CI_Cart`) revelou incompatibilidades estruturais, de domínio e de precisão financeira que inviabilizam seu uso no `io.edu`:

| Critério | `CI_Cart` Nativo (`system/libraries/Cart.php`) | Carrinho DDD-Lite (`Cart` + `CartItem` em MySQL) |
| :--- | :--- | :--- |
| **Ciclo de Vida / Suporte** | Marcado explicitamente como `@deprecated 3.0.0 This class is too specific for CI.` (linha 49). | Código próprio aderente ao PHP 8.2+ e à arquitetura DDD-Lite do projeto. |
| **Precisão Monetária** | Converte preços para `(float)` nas linhas 237, 371 e 402-404 (`$val['price'] * $val['qty']`), sujeito a erros de ponto flutuante. | Usa `int` em centavos (`amount_in_cents`) e Value Object `Money`, alinhado a `Product` e `Order`. |
| **Validação de Nome e ID** | Regex restritiva `$product_id_rules = '\.a-z0-9_-'` (linha 59) e `$product_name_rules = '\w \-\.\:'` (linha 67); `insert()` retorna `FALSE` silenciosamente para títulos de cursos com caracteres como `&`, `(`, `)`, `/`, `,` ou `!` (linha 228). | Sem restrição arbitrária de regex para títulos de cursos; validação semântica via Domain/Value Objects e `ValidationException`. |
| **Acoplamento e Testabilidade** | Chama `$this->CI =& get_instance()` (linha 103) e acessa `$this->CI->session->userdata('cart_contents')` (linhas 112, 410, 418, 565), impedindo testes unitários isolados sem bootstrap do CI3. | Entidades puras sem `get_instance()`; Use Cases testáveis 1:1 com `MockCartRepository` no PHPUnit. |
| **Semântica de E-commerce vs LMS** | Baseado em quantidade (`qty`), somando unidades do mesmo `id` (linha 269: `$items['qty'] += $old_quantity`). | No LMS, cada curso só pode estar 1x no carrinho do aluno (`qty = 1`), com vínculo opcional a `class_id` (turma) e bloqueio de matrícula ativa/duplicada. |
| **Múltiplos Gateways / Modelos** | Não possui conceito de `billing_model` (`free`, `one_time`, `subscription`), `payment_configuration_id`, `payment_account_id` ou `cost_center_id`. | Suporta agrupamento por `(payment_configuration_id, billing_model)` e desmembramento seguro de pedidos no checkout. |
| **Persistência e Concorrência** | Apenas em sessão (`cart_contents`); perde dados ao expirar sessão e não permite trava transacional no banco. | Persistido em `carts` e `cart_items` no MySQL, sobrevivendo entre dispositivos e permitindo lock transacional em `TransactionInterface`. |

**Recomendação Técnica:** **Descartar `CI_Cart`** e implementar o Carrinho de Compras como agregado de domínio em DDD-Lite (`Cart` + `CartItem`), persistido em banco de dados (`carts` + `cart_items`) para alunos autenticados, com tabela `order_items` para suportar pedidos multi-curso sem quebrar a compatibilidade com `orders`, `subscriptions`, `charges` e webhooks existentes.

### Dentro do Escopo
- Criação das tabelas `carts`, `cart_items` e `order_items`, além de colunas de vínculo opcional em `orders` (`cart_id`, `checkout_batch_reference`) e nulabilidade de `orders.course_id` / `orders.product_id` para pedidos multi-item.
- Entidades de domínio `Cart`, `CartItem` e `OrderItem`, atualização de `Order`, novos repositórios e exceções semânticas.
- Use Cases de gestão do carrinho (`AddToCartUseCase`, `UpdateCartItemClassUseCase`, `RemoveFromCartUseCase`, `GetCartContextUseCase`, `ClearCartUseCase`) e novo `CheckoutCartUseCase` com agrupamento/split por configuração de pagamento e modelo de cobrança.
- Preservação de compatibilidade da rota legada `aluno/checkout/(:num)` como atalho "Comprar Agora" (adiciona/atualiza o item no carrinho e redireciona para `aluno/checkout`, ou mantém fluxo direto para pagamento imediato).
- Novas rotas, controller `student/Cart.php`, atualização de `student/Checkout.php`, views `.edu-*` (página do carrinho e checkout multi-item, badge no cabeçalho do aluno e botões "Adicionar ao Carrinho" no catálogo/detalhe do curso).
- Testes unitários 1:1 para todos os novos Use Cases e feature tests HTTP/RBAC.

### Fora do Escopo
- Carrinho anônimo para visitantes não autenticados (visitante continua sendo direcionado para `/entrar?redirect=...` antes de adicionar ao carrinho).
- Cupons de desconto, vouchers ou regras de precificação dinâmica por pacote/combo.
- Carrinho com múltiplos métodos de pagamento simultâneos (ex.: pagar metade no PIX e metade no cartão no mesmo checkout).
- Alteração nos contratos públicos dos webhooks de pagamento (`ProcessPaymentWebhookUseCase` e `SyncOrderPaymentStatusUseCase`), que continuam operando por `Order`, `Subscription` e `Charge`.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Unicidade de Curso no Carrinho):** Um carrinho ativo (`status = 'active'`) pertence a um único `user_id` e não pode conter o mesmo `course_id` mais de uma vez. Adicionar um curso já presente no carrinho atualiza o `class_id` selecionado (caso informado) sem duplicar o item.
- **RN-02 (Elegibilidade do Curso/Produto):** Somente cursos com `status = active`, `is_available_for_sale = true`, `Product` cadastrado e ao menos uma turma aberta (quando o curso possuir turmas cadastradas) podem ser adicionados ao carrinho ou finalizados no checkout.
- **RN-03 (Bloqueio de Matrícula Existente):** Não é permitido adicionar ao carrinho nem finalizar compra de um curso em que o aluno já possua matrícula ativa ou pendente de pagamento. Caso haja matrícula com `PENDING_PAYMENT` e `order_id` válido, o sistema informa o pedido pendente existente.
- **RN-04 (Revalidação de Preço e Disponibilidade no Checkout):** O preço unitário exibido no carrinho é consultado em tempo real a partir do `Product` vigente; o congelamento financeiro (`product_price_version_id`, `amount_in_cents`, `commercial_snapshot`) ocorre exclusivamente na Fase 1 do `CheckoutCartUseCase`.
- **RN-05 (Agrupamento de Pagamento por `PaymentConfiguration` e `BillingModel`):** Como um carrinho pode conter itens gratuitos (`free`), avulsos (`one_time`) e assinaturas (`subscription`), além de produtos vinculados a diferentes `payment_configuration_id` (contas/provedores distintos):
  - Itens `free` geram 1 `Order` gratuito (`status = paid`, `amount_in_cents = 0`) com `order_items` e ativam imediatamente as respectivas matrículas sem chamada ao gateway.
  - Itens `one_time` pagos são agrupados por `payment_configuration_id`: cada grupo gera 1 `Order` (com N `order_items`) e 1 chamada `create_one_off_order` ao provedor correspondente, usando o `payment_method` selecionado compatível com todos os itens do grupo.
  - Cada item `subscription` gera 1 `Order` individual + 1 `Subscription` (pois assinaturas têm ciclo e recorrência próprios no gateway).
  - Todos os pedidos gerados na mesma finalização compartilham o mesmo `checkout_batch_reference` e `cart_id`.
- **RN-06 (Compatibilidade de Métodos de Pagamento no Checkout):** Quando o carrinho possuir itens pagos, os métodos de pagamento disponíveis no checkout serão a interseção dos métodos permitidos pelos produtos pagos e suas respectivas configurações/provedores. Se dois produtos pagos no carrinho exigirem configurações sem interseção de método de pagamento, o `GetCartContextUseCase` / `CheckoutCartUseCase` deve sinalizar incompatibilidade explícita (`ValidationException("Cart items do not share a compatible payment method")`) antes da cobrança.
- **RN-07 (Parcelamento):** Para pedidos `one_time` no cartão de crédito, o número máximo de parcelas permitido para o grupo é o menor `max_installments` entre os produtos daquele grupo (ou `1` se houver assinatura).
- **RN-08 (Conclusão e Limpeza do Carrinho):** Após o processamento bem-sucedido de todos os grupos do checkout (Fase 3), o carrinho é marcado como `converted` (`converted_at = now()`) e seus itens não aparecem mais como carrinho ativo.
- **Caso de Borda 01 (Falha Parcial em Lote Multi-Provedor):** Se o carrinho gerar múltiplos pedidos pagos (ex.: dois provedores distintos ou avulso + assinatura) e o segundo grupo falhar no gateway na Fase 2, o primeiro pedido já confirmado permanece válido com sua matrícula/cobrança registradas, o pedido que falhou é marcado como `failed` (matrícula cancelada), o item correspondente permanece no carrinho ativo (ou é mantido para nova tentativa) e uma exceção de gateway é retornada com referência clara ao usuário.
- **Caso de Borda 02 (Turma Esgotada Entre Adição e Checkout):** Se a turma (`class_id`) selecionada no `CartItem` atingir lotação máxima ou fechar inscrições entre a adição ao carrinho e o submit do checkout, a Fase 1 transacional do `CheckoutCartUseCase` falha atomicamente com `ValidationException("Selected class has reached maximum student capacity")` ou `"Selected class is not accepting enrollments"` antes de qualquer chamada ao gateway.
- **Caso de Borda 03 (Idempotência no Checkout do Carrinho):** A submissão do checkout envia `idempotency_key` único por tentativa. Reenvios com a mesma `idempotency_key` retornam os pedidos já criados para aquele `checkout_batch_reference` sem duplicar cobranças no gateway.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261201000001_create_cart_and_order_items_tables.php` (`Migration_Create_cart_and_order_items_tables`)
  - `application/migrations/20261201000002_add_cart_and_order_items_foreign_keys.php` (`Migration_Add_cart_and_order_items_foreign_keys`)
- **Tabelas e Colunas:**
  - `carts`:
    - `id` (`INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `user_id` (`INT(10) UNSIGNED NOT NULL`)
    - `status` (`ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active'`)
    - `converted_at` (`DATETIME NULL`)
    - `created_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`)
    - `updated_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`)
    - `deleted_at` (`DATETIME NULL`)
  - `cart_items`:
    - `id` (`INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `cart_id` (`INT(10) UNSIGNED NOT NULL`)
    - `course_id` (`INT(10) UNSIGNED NOT NULL`)
    - `product_id` (`INT(10) UNSIGNED NOT NULL`)
    - `class_id` (`INT(10) UNSIGNED NULL`)
    - `created_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`)
    - `updated_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`)
  - `order_items`:
    - `id` (`INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
    - `order_id` (`INT(10) UNSIGNED NOT NULL`)
    - `course_id` (`INT(10) UNSIGNED NOT NULL`)
    - `class_id` (`INT(10) UNSIGNED NULL`)
    - `product_id` (`INT(10) UNSIGNED NOT NULL`)
    - `product_price_version_id` (`INT(10) UNSIGNED NULL`)
    - `cost_center_id` (`INT(10) UNSIGNED NULL`)
    - `amount_in_cents` (`INT(10) UNSIGNED NOT NULL DEFAULT 0`)
    - `currency` (`VARCHAR(3) NOT NULL DEFAULT 'BRL'`)
    - `commercial_snapshot` (`JSON NOT NULL`)
    - `created_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`)
    - `updated_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`)
  - Alterações na tabela `orders`:
    - Adicionar `cart_id` (`INT(10) UNSIGNED NULL AFTER user_id`)
    - Adicionar `checkout_batch_reference` (`VARCHAR(64) NULL AFTER reference_id`)
    - Alterar `course_id` e `product_id` para `NULL` (permitindo que pedidos multi-curso tenham `course_id = NULL` e `product_id = NULL` quando compostos por múltiplos `order_items`, mantendo compatibilidade retroativa para pedidos unitários).
- **Índices e Constraints:**
  - `carts`: índice `idx_carts_user_status` (`user_id`, `status`), índice `deleted_at`.
  - `cart_items`: `UNIQUE KEY uq_cart_items_cart_course` (`cart_id`, `course_id`), FKs `fk_cart_items_cart_id` (`ON DELETE CASCADE`), `fk_cart_items_course_id` (`ON DELETE RESTRICT`), `fk_cart_items_product_id` (`ON DELETE RESTRICT`), `fk_cart_items_class_id` (`ON DELETE SET NULL`).
  - `order_items`: índice `idx_order_items_order_id` (`order_id`), FKs `fk_order_items_order_id` (`ON DELETE CASCADE`), `fk_order_items_course_id` (`ON DELETE RESTRICT`), `fk_order_items_class_id` (`ON DELETE SET NULL`), `fk_order_items_product_id` (`ON DELETE RESTRICT`), `fk_order_items_price_version_id` (`ON DELETE SET NULL`), `fk_order_items_cost_center_id` (`ON DELETE SET NULL`).
  - `orders`: índice `idx_orders_batch_ref` (`checkout_batch_reference`), FK `fk_orders_cart_id` (`cart_id` -> `carts.id` `ON DELETE SET NULL`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\sales` (`application/domain/sales/`).

- **Entities:**
  - `application/domain/sales/Cart.php` — agregado raiz do carrinho com `create()`, `add_item()`, `update_item_class()`, `remove_item()`, `clear()`, `mark_converted()`, `is_empty()`, `get_items()`.
  - `application/domain/sales/CartItem.php` — item imutável/controlado contendo `cart_id`, `course_id`, `product_id`, `class_id` e `update_class()`.
  - `application/domain/sales/OrderItem.php` — item congelado do pedido contendo `order_id`, `course_id`, `class_id`, `product_id`, `product_price_version_id`, `cost_center_id`, `amount_in_cents`, `currency`, `commercial_snapshot`.
  - `application/domain/sales/Order.php` — atualizar `Order::create()` para aceitar `?int $course_id` e `?int $product_id`, além de `?int $cart_id`, `?string $checkout_batch_reference` e lista opcional `OrderItem[] $items` (`get_items()`, `attach_items()`).
- **Value Objects:**
  - `application/domain/sales/value_objects/CartStatus.php` — imutável (`active`, `converted`, `abandoned`), implementa `__toString()`, `is_active()`, `is_converted()`.
- **Constants / Enums:**
  - Não aplicável. Os estados permitidos do carrinho ficam encapsulados no Value Object `CartStatus`.
- **Exceções Semânticas & Traduções:**
  - Mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `ValidationException("Cart is empty")` → `"O carrinho está vazio."`
    - `NotFoundException("Cart item not found")` → `"Item não encontrado no carrinho."`
    - `ValidationException("Cart items do not share a compatible payment method")` → `"Os cursos no carrinho não possuem um método de pagamento compatível em comum."`
    - `ValidationException("Selected class is required for this course")` → `"A seleção de turma é obrigatória para este curso."`
- **Repository Interfaces:**
  - `application/domain/sales/repositories/CartRepositoryInterface.php` — `find_active_by_user(int $user_id): ?Cart`, `find_by_id(int $cart_id): ?Cart`, `save(Cart $cart): Cart`, `delete_item(int $cart_id, int $course_id): void`, `clear_items(int $cart_id): void`.
  - `application/domain/sales/repositories/OrderItemRepositoryInterface.php` — `save_batch(int $order_id, array $items): array`, `find_by_order_id(int $order_id): array`.
  - Atualizar `application/domain/sales/repositories/OrderRepositoryInterface.php` para incluir `find_by_batch_reference(string $batch_reference): array`.

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\sales` (`application/usecases/sales/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `AddToCartUseCase` | `CartRepositoryInterface`, `CourseRepositoryInterface`, `ProductRepositoryInterface`, `ClassRepositoryInterface`, `EnrollmentRepositoryInterface`, `UserRepositoryInterface` | Valida usuário, elegibilidade do curso/produto, ausência de matrícula ativa/pendente, validade da turma (se informada ou obrigatória quando única/aberta), cria ou obtém carrinho ativo e adiciona/atualiza o `CartItem`. | `NotFoundException` (`"User not found"`, `"Course not found"`), `ValidationException` (`"Course is not available for sale"`, `"No open class available for enrollment"`, `"Selected class is not accepting enrollments"`), `ConflictException` (`"Student is already enrolled in this course"`) |
| `UpdateCartItemClassUseCase` | `CartRepositoryInterface`, `ClassRepositoryInterface`, `EnrollmentRepositoryInterface` | Atualiza a turma (`class_id`) de um item já existente no carrinho ativo do aluno após validar janela e vagas disponíveis. | `NotFoundException` (`"Cart item not found"`, `"Course class not found"`), `ValidationException` (`"Selected class is not accepting enrollments"`, `"Selected class has reached maximum student capacity"`) |
| `RemoveFromCartUseCase` | `CartRepositoryInterface` | Remove um `course_id` específico do carrinho ativo do aluno. | `NotFoundException` (`"Cart item not found"`) |
| `ClearCartUseCase` | `CartRepositoryInterface` | Remove todos os itens do carrinho ativo do aluno. | `NotFoundException` (`"User not found"`) |
| `GetCartContextUseCase` | `CartRepositoryInterface`, `CourseRepositoryInterface`, `ProductRepositoryInterface`, `PaymentConfigurationRepositoryInterface`, `PaymentProviderRepositoryInterface`, `ClassRepositoryInterface`, `PaymentCustomerRepositoryInterface`, `EnrollmentRepositoryInterface`, `UserRepositoryInterface` | Monta o resumo completo do carrinho ativo: itens enriquecidos com curso/produto/turmas abertas/vagas, subtotal em centavos, agrupamento por `payment_configuration_id` e `billing_model`, interseção de `allowed_methods`, `max_installments` efetivo, `has_paid_items`, `has_subscription_items` e `billing_profile` do aluno. | `NotFoundException` (`"User not found"`), `ValidationException` (`"Cart items do not share a compatible payment method"`) |
| `CheckoutCartUseCase` | `TransactionInterface`, `CartRepositoryInterface`, `OrderRepositoryInterface`, `OrderItemRepositoryInterface`, `CourseRepositoryInterface`, `ProductRepositoryInterface`, `ProductPriceVersionRepositoryInterface`, `PaymentConfigurationRepositoryInterface`, `PaymentAccountRepositoryInterface`, `PaymentCredentialRepositoryInterface`, `PaymentProviderRepositoryInterface`, `PaymentCustomerRepositoryInterface`, `SubscriptionRepositoryInterface`, `SubscriptionCycleRepositoryInterface`, `ChargeRepositoryInterface`, `EnrollmentRepositoryInterface`, `UserRepositoryInterface`, `PaymentGatewayPortInterface`, `CreateEnrollmentWithSnapshotUseCase`, `ActivateEnrollmentUseCase`, `UpdateEnrollmentStatusUseCase` | Executa o checkout do carrinho ativo em 3 fases por grupo (`free`, `one_time` agrupado por `payment_configuration_id`, e `subscription` individual): valida idempotência, trava turmas e cria `Order` + `OrderItem[]` + `Enrollment[]` (Fase 1), chama `PaymentGatewayPortInterface` fora de lock (Fase 2), persiste `Charge`/`Subscription`/`SubscriptionCycle`, ativa matrículas pagas e marca carrinho como `converted` (Fase 3). | `NotFoundException` (`"User not found"`), `ValidationException` (`"Cart is empty"`, `"Course is not available for sale"`, `"Payment method is not allowed for this product"`, `"Invalid installment count for this product"`, `"Invalid CPF or CNPJ document"`, `"Cardholder billing details are required for credit card payment"`), `ConflictException` (`"Student is already enrolled in this course"`) |
| `GetCheckoutContextUseCase` / `CheckoutCourseUseCase` | Mantidos temporariamente para compatibilidade ou delegando para `AddToCartUseCase` + `GetCartContextUseCase` | Na rota legada `aluno/checkout/(:num)`, o controller pode adicionar o curso ao carrinho via `AddToCartUseCase` e redirecionar para `aluno/checkout`, unificando a experiência de pagamento. | Mesmas exceções semânticas dos casos de uso de carrinho. |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`).

- **Models:**
  - `application/models/Cart_model.php` — implementa `CartRepositoryInterface`, gerencia `carts` e `cart_items` com Query Builder e `CartMapper`.
  - `application/models/Order_item_model.php` — implementa `OrderItemRepositoryInterface`, persiste e consulta lotes em `order_items`.
  - `application/models/Order_model.php` — atualizar para persistir/hidrar `cart_id`, `checkout_batch_reference`, `course_id` nullable, `product_id` nullable e `find_by_batch_reference()`.
- **Database DTOs:**
  - `application/models/dtos/CartDto.php`
  - `application/models/dtos/CartItemDto.php`
  - `application/models/dtos/OrderItemDto.php`
  - Atualizar `application/models/dtos/OrderDto.php` com `cart_id` e `checkout_batch_reference`.
- **Mappers:**
  - `application/models/mappers/CartMapper.php`
  - `application/models/mappers/OrderItemMapper.php`
  - Atualizar `application/models/mappers/OrderMapper.php`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `aluno/carrinho` → `student/cart/index` (GET: exibe página do carrinho)
  - `aluno/carrinho/adicionar` → `student/cart/add` (POST: adiciona curso/turma ao carrinho via form ou AJAX JSON)
  - `aluno/carrinho/atualizar-turma` → `student/cart/update_class` (POST: altera turma selecionada de um item no carrinho)
  - `aluno/carrinho/remover/(:num)` → `student/cart/remove/$1` (POST: remove `course_id` do carrinho)
  - `aluno/carrinho/limpar` → `student/cart/clear` (POST: esvazia o carrinho)
  - `aluno/checkout` → `student/checkout/cart` (GET/POST: exibe checkout consolidado do carrinho e processa pagamento)
  - `aluno/checkout/(:num)` → `student/checkout/index/$1` (GET: atalho "Comprar Agora" — adiciona o curso ao carrinho e redireciona para `aluno/checkout`)
  - `aluno/cep/(:any)` → `student/checkout/lookup_cep/$1` (mantida)
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - Todas as rotas sob o segmento primário `aluno` já são protegidas por `Middleware::validate()`, exigindo sessão autenticada e papel `RoleSlug::STUDENT` ou `RoleSlug::ADMIN`. Nenhuma alteração de `PermissionSlug` é necessária.
- **Controllers (`application/controllers/`):**
  - `application/controllers/student/Cart.php` (extends `MY_Controller`, sem `try...catch` manual, sem chamadas diretas a Model, suportando respostas HTML com `redirect()` e AJAX com `json_response()`).
  - `application/controllers/student/Checkout.php` (atualizado para método `cart()` processando `CheckoutCartUseCase` e `GetCartContextUseCase`, além de `index(int $course_id)` como atalho "Comprar Agora").
- **Views & UI (`application/views/`):**
  - `application/views/student/cart.php` — listagem dos cursos no carrinho, seletor de turma por item, subtotal e botão "Ir para o Checkout" usando componentes `.edu-card`, `.edu-btn`, `.edu-badge`, tokens `--edu-*` (Light/Dark) e classes `animate-fade-up` / `animate-fade-up animate-delay-1`.
  - `application/views/student/checkout.php` — evoluída para exibir o resumo multi-item do carrinho, seleção de método de pagamento único compatível, dados de faturamento/cartão e confirmação de múltiplos pedidos quando aplicável.
  - `application/views/public/catalog.php` e `application/views/public/courses/detail.php` — incluir botão "Adicionar ao Carrinho" (`POST aluno/carrinho/adicionar`) ao lado do atalho "Matricular / Comprar Agora", além de indicador de quantidade de itens no carrinho no cabeçalho da área do aluno (`application/views/layout/student.php`).
- **JavaScript (`public/assets/js/`):**
  - `public/assets/js/student/cart.js` — atualização assíncrona de turma (`aluno/carrinho/atualizar-turma`), remoção de item e atualização de badge do carrinho sem reload completo quando acionado via AJAX.
  - Atualizar `public/assets/js/student/checkout.js` — manter lookup de CEP, alternância de campos PIX/Boleto/Cartão e suporte ao resumo consolidado do carrinho.
- **Mapa de Telas Stitch:**
  - Não aplicável. As telas seguem os padrões `.edu-*` já consolidados em `application/views/student/checkout.php` e `application/views/student/orders/`.

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/sales/AddToCartUseCaseTest.php`
  - `tests/unit/usecases/sales/UpdateCartItemClassUseCaseTest.php`
  - `tests/unit/usecases/sales/RemoveFromCartUseCaseTest.php`
  - `tests/unit/usecases/sales/ClearCartUseCaseTest.php`
  - `tests/unit/usecases/sales/GetCartContextUseCaseTest.php`
  - `tests/unit/usecases/sales/CheckoutCartUseCaseTest.php`
- **Mocks Compartilhados (`tests/unit/mocks/repositories/`):**
  - `tests/unit/mocks/repositories/MockCartRepository.php`
  - `tests/unit/mocks/repositories/MockOrderItemRepository.php`
  - Atualizar `tests/unit/mocks/repositories/MockOrderRepository.php` para suportar `find_by_batch_reference()`.
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/StudentCartTest.php` — validar acesso autenticado de aluno, bloqueio 403/redirect para visitante, adição/remoção de múltiplos cursos, bloqueio de curso duplicado/já matriculado e finalização multi-item em `aluno/checkout`.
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
1. Migrations (`carts`, `cart_items`, `order_items`, ajustes em `orders`) e migration separada de FKs.
2. Camada de Domínio (`Cart`, `CartItem`, `OrderItem`, `CartStatus`, atualização de `Order`, exceções em `exceptions_lang.php`, interfaces de repositório).
3. Camada de Infraestrutura (DTOs, Mappers, `Cart_model`, `Order_item_model`, atualização de `Order_model` + `composer dump-autoload`).
4. Camada de Aplicação (`AddToCartUseCase`, `UpdateCartItemClassUseCase`, `RemoveFromCartUseCase`, `ClearCartUseCase`, `GetCartContextUseCase`, `CheckoutCartUseCase` + Mocks e Testes Unitários 1:1).
5. Camada de Apresentação (Rotas, `student/Cart.php`, `student/Checkout.php`, views `.edu-*`, JS `cart.js`/`checkout.js`, botões no catálogo/detalhe + Feature Tests).
6. Auditoria final com scripts de verificação e suíte PHPUnit completa.

### Critérios de Aceite
- [x] Análise `CI_Cart` vs Carrinho DDD-Lite validada pelo usuário antes da aprovação da spec.
- [x] Aluno autenticado consegue adicionar múltiplos cursos ao carrinho, selecionar/alterar turma por curso, remover itens e finalizar tudo em `aluno/checkout`.
- [x] Pedidos multi-curso gravam `order_items` corretamente, agrupam cobranças por `payment_configuration_id` e `billing_model`, e geram todas as matrículas vinculadas.
- [x] Carrinho bloqueia adição de cursos indisponíveis ou nos quais o aluno já possui matrícula ativa/pendente.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
