# Especificações Técnicas (`docs/specs/`)

Este diretório armazena as especificações técnicas geradas antes da implementação de demandas no `io.edu`, conectando os tickets (`tickets/`) à execução pelo fluxo `code-implementer`.

---

## Convenção de Nomenclatura

- Com ticket vinculado: `IOEDU-XXXX-<kebab-slug>.md` (ex.: `IOEDU-0019-novo-layout-admin-stitch.md`)
- Sem ticket vinculado: `<kebab-slug>.md`

---

## Ciclo de Status

- `RASCUNHO` — Spec recém-gerada, aguardando revisão/aprovação.
- `APROVADO` — Spec revisada e pronta para implementação pelo `code-implementer`.
- `IMPLEMENTADO` — Demanda concluída, verificada e com testes passando.

---

## Modos Disponíveis

- **`full`** (`.agents/skills/spec-generator/resources/spec-template-full.md`): features novas, módulos completos ou alterações multi-camada.
- **`lean`** (`.agents/skills/spec-generator/resources/spec-template-lean.md`): correções de bugs, ajustes pontuais ou pequenas refatorações.

---

## Como Gerar e Validar

1. **Gerar uma spec:** peça ao agente para gerar a spec da demanda/ticket (a skill `spec-generator` será ativada). Para demandas complexas com decisões de design em aberto, recomenda-se rodar `/grill-me` antes.
2. **Validar determinísticamente (via Docker):**

```bash
# Validar uma spec específica
docker compose exec app php .agents/scripts/verify-spec.php docs/specs/IOEDU-XXXX-slug.md

# Validar todas as specs do diretório
docker compose exec app php .agents/scripts/verify-spec.php --all
```
