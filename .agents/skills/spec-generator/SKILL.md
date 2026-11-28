---
name: spec-generator
description: >-
  Use this skill whenever asked to create, refine, or structure a technical
  implementation specification (spec) from a demand description or a ticket in
  tickets/IOEDU-XXXX.md, aligned with the project's DDD-Lite architecture.
---

# Gerador de Spec de Implementação (`io.edu`)

Esta skill orienta a criação de especificações técnicas prontas para execução pelo workflow `code-implementer`, garantindo aderência estrita à arquitetura DDD-Lite, às convenções do `GEMINI.md` e às skills `ci3-*`.

---

## Modos de Spec

Escolha o template adequado conforme a complexidade da demanda:

- **Modo Completo (`full`)** — [spec-template-full.md](./resources/spec-template-full.md)
  - Usar para: novas features, novos módulos, épicos ou demandas multi-camada (DB, Domínio, Use Cases, Models, Controllers, Views/JS).
- **Modo Enxuto (`lean`)** — [spec-template-lean.md](./resources/spec-template-lean.md)
  - Usar para: correções de bugs, ajustes pontuais, validações adicionais ou refatorações pequenas em poucas camadas.

---

## Fluxo Passo a Passo

### 1. Entrada e Descoberta
- Se houver ticket referenciado (ex.: `tickets/IOEDU-0019.md`), leia-o integralmente primeiro.
- Inspecione o codebase real antes de especificar qualquer arquivo, rota ou símbolo:
  - Rotas existentes em `application/config/routes.php`.
  - Migrations em `application/migrations/`.
  - Entidades, Value Objects, Constants, Exceptions e Repository Interfaces em `application/domain/`.
  - Use Cases em `application/usecases/` e Models/DTOs/Mappers em `application/models/`.
  - Mensagens de exceção em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`.
  - Permissões RBAC e middlewares em `application/hooks/Middleware.php`.
- **Nunca invente** nomes de classes, tabelas, rotas ou tokens sem verificar o padrão real do repositório.

### 2. Alinhamento com Skills e Regras
- Consulte `GEMINI.md` e as skills `ci3-*` pertinentes às camadas tocadas:
  - `ci3-domain`, `ci3-usecase`, `ci3-model`, `ci3-controller`, `ci3-ui`, `ci3-js`, `ci3-test`.
- Respeite rigorosamente os limites de camada:
  - Controllers (`MY_Controller`) nunca chamam Models diretamente e não usam `try...catch` manual nem `_handle_*()`.
  - Exceções semânticas em inglês no Domínio/Use Cases, mapeadas em `exceptions_lang.php`.
  - Proibição de bypass arquitetural entre fluxos.

### 3. Integração Condicional com Stitch (UI)
- Se a demanda envolver telas desenhadas no Stitch:
  - Consulte o projeto e as telas correspondentes via MCP do Stitch (`list_screens`, `get_screen`).
  - Preencha a tabela de **Mapa de Telas do Stitch** na seção de Apresentação.
  - Registre explicitamente a diretriz obrigatória: **migrar apenas estrutura, layout, disposição espacial e UX**, mantendo 100% os tokens `--edu-*` e componentes `.edu-*` existentes (suporte uniforme a Light Mode e Dark Mode).

### 4. Gate de Esclarecimento
- Faça perguntas objetivas ao usuário **somente** quando detectar ambiguidade real de:
  - Regra de negócio ou casos de borda.
  - Permissões RBAC / perfis autorizados.
  - Modelagem de dados (campos, nulabilidade, relacionamentos).
  - Comportamento de UX / fluxo de telas.
- Para demandas grandes ou com muitas decisões de design em aberto, sugira o comando `/grill-me` antes de consolidar a spec.

### 5. Geração do Arquivo da Spec
- Salve a spec em:
  - `docs/specs/IOEDU-XXXX-<kebab-slug>.md` (quando vinculada a ticket), ou
  - `docs/specs/<kebab-slug>.md` (quando não houver ticket).
- Preencha todas as seções obrigatórias do template escolhido com:
  - Caminhos exatos de arquivos e namespaces PSR-4 (`app\domain\...`, `app\usecases\...`).
  - Rotas em kebab-case em português.
  - Frases de exceção em inglês e respectivas chaves em `exceptions_lang.php`.
  - Mapeamento 1:1 de testes unitários (`tests/unit/usecases/...Test.php`) e feature tests.
- **Zero placeholders**: não deixe `TODO`, `TBD`, `FIXME`, `???` ou `[PREENCHER...]` no arquivo final. Se uma camada não se aplicar (ex.: `## 3. Banco de Dados`), escreva explicitamente `Não aplicável.` com breve justificativa.

### 6. Validação Determinística
Execute o validador dentro do container Docker antes de entregar:

```bash
docker compose exec app php .agents/scripts/verify-spec.php docs/specs/<arquivo>.md
```

Corrija qualquer violação reportada até obter saída `[OK]` com exit code `0`.

### 7. Entrega e Handoff
- Apresente um link clicável para a spec gerada e um resumo curto das decisões principais.
- Informe que, após sua aprovação (`STATUS: APROVADO`), a spec pode ser executada diretamente pelo fluxo `code-implementer`.
