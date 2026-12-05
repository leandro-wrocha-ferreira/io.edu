TITULO: Transformar Checkout em Carrinho de Compras (Análise CI_Cart vs DDD-Lite)
STATUS: CONCLUÍDO
SPEC: docs/specs/IOEDU-0027-carrinho-compras-checkout.md

DESCRIÇÃO:
Evoluir o fluxo atual de checkout unitário por curso (`student/Checkout.php`, `CheckoutCourseUseCase`, `Order`) para um fluxo de Carrinho de Compras que permita ao aluno adicionar, visualizar e remover múltiplos cursos/produtos antes de finalizar a matrícula e o pagamento. Inclui análise técnica detalhada da biblioteca nativa `CI_Cart` (`system/libraries/Cart.php`) versus implementação de domínio em DDD-Lite (`Cart`, `CartItem`, `order_items`) com persistência em banco de dados.

CRITÉRIOS DE ACEITE:
- [x] Análise documentada de `CI_Cart` (`system/libraries/Cart.php`) vs Carrinho DDD-Lite validada pelo usuário.
- [x] Tabelas `carts`, `cart_items` e `order_items` criadas via migrations com FKs em migration separada.
- [x] Entidades de domínio (`Cart`, `CartItem`, `OrderItem`), `Order` atualizado, exceções semânticas e contratos de repositório implementados.
- [x] Use cases de carrinho (`AddToCartUseCase`, `RemoveFromCartUseCase`, `GetCartContextUseCase`, `ClearCartUseCase`) e `CheckoutCartUseCase` com suporte a múltiplos itens, gratuitos, avulsos e assinaturas.
- [x] Rotas em kebab-case (`aluno/carrinho`, `aluno/carrinho/adicionar`, `aluno/carrinho/remover`, `aluno/checkout`), `Cart` / `Checkout` controllers, views `.edu-*` e testes unitários 1:1 + feature tests passando.
