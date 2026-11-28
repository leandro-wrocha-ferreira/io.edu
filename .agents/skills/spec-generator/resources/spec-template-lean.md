TICKET: IOEDU-XXXX
TIPO: lean
STATUS: RASCUNHO

# [Título da Demanda / Correção]

## 1. Problema e Objetivo

- **Contexto / Causa Raiz:** [Descrição objetiva do bug, ajuste ou melhoria pontual.]
- **Referências:** [Link para `tickets/IOEDU-XXXX.md`, se aplicável.]

### Dentro do Escopo
- [Alteração 1]

### Fora do Escopo
- [O que não será alterado nesta demanda]

---

## 2. Análise Técnica e Arquivos Impactados

| Camada | Arquivo | Mudança Prevista |
| :--- | :--- | :--- |
| Domain / UseCase | `application/...` | [Descrição objetiva] |
| Infrastructure | `application/models/...` | [Descrição objetiva] |
| Presentation | `application/controllers/...` | [Descrição objetiva] |
| Tests | `tests/...` | [Descrição objetiva] |

---

## 3. Regras de Negócio e Restrições

- **RN-01:** [Invariante ou regra preservada/ajustada]
- **Exceções / Traduções:** [Frases em inglês + chaves em `exceptions_lang.php`, se aplicável]
- **Restrições Arquiteturais:** [Sem bypass entre camadas; seguir `GEMINI.md` e skills `ci3-*`.]

---

## 4. Plano de Testes e Verificação

- **Testes Unitários / Feature Afetados ou Novos:**
  - `tests/...` — [Cenários cobertos]
- **Comandos de Verificação (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-usecase-tests.php
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 5. Critérios de Aceite

- [ ] [Comportamento esperado validado]
- [ ] Sem regressões nos testes existentes e `check-conventions.sh` com 0 violações.
