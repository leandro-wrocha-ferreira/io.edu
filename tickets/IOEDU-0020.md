TITULO: Auditoria e Adequação dos Feature Tests (Remoção de Asserções de Elementos de View)

STATUS: PLANEJADO
DEPENDÊNCIA: IOEDU-0018

---

### DESCRIÇÃO:
Auditar todos os feature tests existentes em `tests/feature/` para verificar se algum deles está validando elementos de view/HTML (tags, classes CSS, atributos DOM, inputs de formulário, botões, componentes de layout ou estrutura visual).

Os **feature tests** devem validar exclusivamente o contrato da requisição HTTP para a rota testada (status codes, redirecionamentos, barreiras de autenticação e RBAC, validações de formulário, payloads JSON, estado de sessão/flashdata e persistência em banco de dados).

- **Permitido em feature tests**: validar mensagens retornadas (ex.: mensagens de erro, validação ou flashdata) e validar o título carregado na página apenas para confirmar que a rota correta foi renderizada.
- **Proibido em feature tests**: testar elementos da página, marcação HTML, classes CSS, presença ou comportamento de componentes visuais e detalhes de layout. A validação de componentes em tela pertence estritamente aos **testes End-to-End (E2E)**.

---

### 1. ESCOPO DA AUDITORIA E ADEQUAÇÃO:

1. **Mapeamento e Inspeção de `tests/feature/`**:
   - Inspecionar todos os arquivos de teste em `tests/feature/` (`admin/`, `auth/`, `public/`, `student/`).
   - Dar atenção especial a chamadas como `assertSee()`, `assertDontSee()`, `assertStringContainsString()`, expressões regulares sobre o corpo da resposta ou quaisquer asserções sobre HTML/DOM/CSS.

2. **Classificação e Tratamento das Asserções**:
   - **Manter**: verificações de status HTTP, redirecionamentos, payloads JSON, sessão/flashdata, persistência em banco, mensagens de retorno (erro/sucesso/validação) e título da página para confirmar a rota renderizada.
   - **Remover / Refatorar**: asserções que validam tags HTML (`<form`, `<input`, `<button`, `<table`, etc.), classes CSS (`.edu-*`, Bootstrap), atributos DOM (`id=`, `name=`, `data-*`, `href=`), rótulos/componentes visuais ou estrutura de layout da view.

3. **Documentação da Diretriz**:
   - Atualizar `.agents/skills/ci3-test/references/feature-test.md` para documentar explicitamente essa fronteira (o que `assertSee()` e `assertDontSee()` podem ou não validar em feature tests).

---

### 2. CRITÉRIOS DE ACEITE:

- [ ] Todos os arquivos em `tests/feature/` auditados quanto a asserções de elementos de view/HTML.
- [ ] Nenhuma asserção de marcação HTML, classes CSS, atributos DOM ou componentes visuais remanescente nos feature tests.
- [ ] Asserções de resposta HTML nos feature tests restritas à confirmação de mensagens retornadas e/ou título da página para validar que a rota correta foi carregada.
- [ ] Suíte completa de feature tests executando com sucesso (`docker compose exec app composer test:feature`).
- [ ] Diretriz documentada em `.agents/skills/ci3-test/references/feature-test.md` para prevenir regressões em novos testes.
