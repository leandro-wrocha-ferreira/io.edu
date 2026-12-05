TICKET: IOEDU-0022
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Fluxo de Matrícula e Snapshot de Conteúdo, Fluxo de Vendas e Cursos Ativos

# Emissão e Exportação de Certificado Padrão de Conclusão de Curso (HTML → PDF)

## 1. Resumo e Escopo

- **Objetivo:** Disponibilizar um modelo padrão de certificado de conclusão de curso em formato paisagem (A4 Landscape), inspirado no padrão de mercado (ex.: Hotmart), renderizado a partir de HTML e exportado em PDF, garantindo validação rigorosa de elegibilidade no momento da emissão (100% de conclusão + adimplência financeira) e acesso irrestrito/imutável ao documento após emitido.
- **Referências:**
  - [composer.json](file:///home/rocha/my-projects/io.edu/composer.json)
  - [Dockerfile](file:///home/rocha/my-projects/io.edu/Dockerfile)
  - [Course.php](file:///home/rocha/my-projects/io.edu/application/domain/course/Course.php)
  - [Enrollment.php](file:///home/rocha/my-projects/io.edu/application/domain/enrollment/Enrollment.php)
  - [Order.php](file:///home/rocha/my-projects/io.edu/application/domain/sales/Order.php), [Charge.php](file:///home/rocha/my-projects/io.edu/application/domain/sales/Charge.php), [Subscription.php](file:///home/rocha/my-projects/io.edu/application/domain/sales/Subscription.php)
  - [response_helper.php](file:///home/rocha/my-projects/io.edu/application/helpers/response_helper.php)
  - [Middleware.php](file:///home/rocha/my-projects/io.edu/application/hooks/Middleware.php)

### Decisão Técnica Aprovada: Serviço Gotenberg (`gotenberg/gotenberg:8`)

- **Motor de PDF Escolhido:** **Gotenberg (`gotenberg/gotenberg:8`)** rodando como serviço dedicado no `docker-compose.yml` (Chromium headless via API HTTP REST), mantendo a imagem `app` (`php:8.2-fpm`) enxuta sem precisar instalar Node.js, Puppeteer ou Chromium no container da aplicação.
- **Integração:** `PdfGeneratorAdapter` envia `POST` `multipart/form-data` para `${GOTENBERG_URL}/forms/chromium/convert/html` (padrão interno `http://gotenberg:3000`) com `index.html`, `landscape=true`, `printBackground=true` e `preferCssPageSize=true` via `ext-curl` nativo do PHP 8.2.
- **Vantagens para o Modelo Padrão:** Suporte integral a HTML5/CSS3 moderno (Flexbox, CSS Grid, `@page { size: A4 landscape; margin: 0; }`, web fonts e SVG), gerando fidelidade visual idêntica ao navegador.
- **Isolamento Arquitetural:** A comunicação com o Gotenberg fica encapsulada atrás de `PdfGeneratorInterface` na infraestrutura; testes unitários e feature tests utilizam `MockPdfGenerator` sem depender do container Gotenberg ativo.

### Dentro do Escopo
- Nova tabela `certificates` para persistência imutável do certificado emitido e seus dados congelados (snapshot).
- Verificação de elegibilidade na emissão: curso com `certificate_enabled === true`, conclusão de **100%** das aulas publicadas do curso e ausência de pendências/inadimplência/estorno/chargeback financeiros.
- Modelo visual padrão em HTML/CSS (A4 Paisagem), contendo os elementos padrão de mercado (estilo Hotmart): nome completo do aluno, nome do curso, carga horária (`Workload`), data de conclusão, nome da instituição (`branding_helper.php`), assinatura/responsável institucional e código único de autenticidade.
- Exportação em PDF via novo helper `response_pdf()` em `application/helpers/response_helper.php`.
- Área do aluno (`aluno/certificados`) para listar, emitir (quando elegível) e baixar certificados já emitidos a qualquer momento, **sem bloqueios posteriores** por status da matrícula ou pagamento futuro.
- Rota pública de verificação de autenticidade (`certificados/validar`) para consulta por código de validação.

### Fora do Escopo
- Editor visual drag-and-drop de templates customizados por curso (será utilizado um template padrão institucional único).
- Assinatura digital criptográfica ICP-Brasil (e-CPF/e-CNPJ) em PDF.
- Envio automático de certificado por e-mail (pode ser acoplado posteriormente via evento).

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Padrão Visual e Campos Obrigatórios — Modelo Hotmart):** Todo certificado emitido utiliza layout A4 Paisagem (`297mm × 210mm`) limpo e institucional, exibindo obrigatoriamente:
  1. Nome completo do aluno (congelado no momento da emissão);
  2. Nome oficial do curso (congelado no momento da emissão);
  3. Carga horária total em horas (ex.: `40 horas`, oriunda de `Course::get_workload_in_hours()`; se nula/zero, omitir texto de carga horária de forma elegante sem quebrar o layout);
  4. Data de conclusão do curso (data em que atingiu 100% ou data da emissão, formatada em `dd/mm/YYYY` ou por extenso);
  5. Identificação da instituição emissora (`get_institution_name()`, logo via `branding_helper.php` e assinatura institucional padrão);
  6. Código alfanumérico único de validação/autenticidade (ex.: `CERT-XXXX-XXXX-XXXX`) e URL de verificação pública.
- **RN-02 (Elegibilidade — Curso Habilitado):** Só é possível emitir certificado para cursos onde `Course::is_certificate_enabled() === true`. Caso contrário, lançar `ForbiddenException("Certificates are not enabled for this course")`.
- **RN-03 (Elegibilidade — 100% de Conclusão):** O aluno deve ter matrícula ativa (`Enrollment::is_currently_active() === true`) e ter concluído **100% das aulas publicadas** do curso (mesmo critério de cálculo de `GetStudentClassroomDataUseCase` / `ToggleLessonCompletionUseCase`: todas as aulas publicadas dos módulos publicados do curso marcadas como `is_completed = true` em `enrollment_lesson_progress`, com `total_lessons > 0`). Caso contrário, lançar `ConflictException("Course must be 100% completed to issue a certificate")`.
- **RN-04 (Elegibilidade — Adimplência Financeira na Emissão):** Antes de emitir um **novo** certificado, o sistema deve validar que não há bloqueio financeiro na matrícula/compra:
  - Se `Enrollment::get_origin()` for `manual` ou `free` (sem `order_id` e sem `subscription_id`), está financeiramente liberado.
  - Se houver `order_id`: o `Order` não pode estar com status `pending`, `failed`, `canceled`, `refunded` ou `partially_refunded` (deve estar `paid` — ou `partially_paid` apenas se não houver `Charge` em `overdue`, `failed`, `refunded`, `partially_refunded` ou `chargeback`).
  - Se houver `Charge` vinculada ao `order_id` ou `subscription_id` com `ChargeStatus::is_refunded_or_chargeback()` (`refunded`, `partially_refunded`, `chargeback`) ou `ChargeStatus::is_overdue_or_failed()` (`overdue`, `failed`, `canceled`) sem quitação posterior daquele ciclo/cobrança, ou se houver `Charge` pendente vencida (`due_date < hoje` e `status = pending`), bloquear a emissão.
  - Em caso de pendência/inadimplência/estorno, lançar `ForbiddenException("Payment pending or irregular: certificate cannot be issued")`.
- **RN-05 (Idempotência na Emissão):** Cada par `(user_id, course_id)` ou `enrollment_id` possui no máximo **um** certificado ativo emitido. Se o aluno clicar em emitir novamente após já emitido, retornar o certificado existente sem duplicar registro e sem revalidar pagamentos futuros.
- **RN-06 (Imutabilidade e Acesso Irrestrito Pós-Emissão):** **Regra Crítica:** Uma vez que o certificado foi emitido e persistido na tabela `certificates`, ele é **imutável e irrevogável pelo fluxo financeiro/matrícula**:
  - Mesmo que posteriormente a matrícula (`Enrollment`) seja suspensa (`suspended`), cancelada (`canceled`), expirada (`expired`), reembolsada (`refunded`), ou que ocorra inadimplência em ciclos futuros de assinatura (`Subscription`), ou que o curso seja arquivado/inativado, o certificado já emitido **NÃO sofre nenhum bloqueio**.
  - O aluno autenticado deve conseguir acessar `aluno/certificados` e baixar o PDF (`aluno/certificados/{id}/pdf`) em qualquer dia e horário, bastando ser o proprietário do certificado (`certificate.user_id === session.user_id`, ou admin).
  - O download de certificado **NÃO** passa por `VerifyStudentCourseAccessUseCase` nem reconsulta `Order`/`Charge`/`Subscription`.
- **RN-07 (Snapshot de Dados na Emissão):** Nome do aluno, título do curso, carga horária e nome da instituição são gravados na tabela `certificates` no ato da emissão, garantindo que alterações futuras no cadastro do curso ou do usuário não alterem retroativamente o documento emitido.
- **Caso de Borda 01 (Curso sem aulas publicadas):** Se um curso tiver `total_lessons === 0`, o progresso não pode ser considerado 100% concluído (impede emissão indevida de certificado em curso vazio).
- **Caso de Borda 02 (Tentativa de baixar certificado de outro aluno):** Se `certificate.user_id !== logged_user_id` e o usuário não for admin, lançar `ForbiddenException("You do not have permission to access this certificate")`.
- **Caso de Borda 03 (Código de validação inexistente):** Na rota pública de validação, retornar página informando que o código não foi encontrado, sem vazar dados de outros usuários.

---

## 3. Banco de Dados

- **Migrations:**
  - `application/migrations/20261201000001_create_certificates.php` (`Migration_Create_certificates`)
  - `application/migrations/20261201000002_add_certificates_foreign_keys.php` (`Migration_Add_certificates_foreign_keys`)
- **Tabela `certificates`:**
  - `id` (`INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
  - `user_id` (`INT UNSIGNED NOT NULL`)
  - `course_id` (`INT UNSIGNED NOT NULL`)
  - `enrollment_id` (`INT UNSIGNED NOT NULL`)
  - `validation_code` (`VARCHAR(32) NOT NULL`) — código único de autenticidade (ex.: `CERT-8F3A-92C1-4B7E`)
  - `student_name_snapshot` (`VARCHAR(255) NOT NULL`)
  - `course_title_snapshot` (`VARCHAR(255) NOT NULL`)
  - `workload_hours_snapshot` (`INT UNSIGNED NULL`)
  - `institution_name_snapshot` (`VARCHAR(255) NOT NULL`)
  - `completed_at` (`DATETIME NOT NULL`) — data/hora em que o curso foi concluído
  - `issued_at` (`DATETIME NOT NULL`) — data/hora da emissão do certificado
  - `created_at` (`DATETIME NOT NULL`)
  - `updated_at` (`DATETIME NULL`)
  - `deleted_at` (`DATETIME NULL`)
- **Índices e Constraints:**
  - `UNIQUE KEY uq_certificates_validation_code (validation_code)`
  - `UNIQUE KEY uq_certificates_enrollment_id (enrollment_id)`
  - `INDEX idx_certificates_user_id (user_id)`
  - `INDEX idx_certificates_course_id (course_id)`
  - Foreign keys em migration separada (`fk_certificates_user_id` → `users(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`, `fk_certificates_course_id` → `courses(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`, `fk_certificates_enrollment_id` → `enrollments(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`).

---

## 4. Camada de Domínio

> Namespace base: `app\domain\certificate` (`application/domain/certificate/`).

- **Entities:**
  - `application/domain/certificate/Certificate.php` — `final class Certificate` com factory estática `create(...)`, validações de invariantes (IDs positivos, snapshots não vazios, `validation_code` válido) e getters imutáveis.
- **Value Objects:**
  - `application/domain/certificate/value_objects/ValidationCode.php` — `final class ValidationCode` imutável, formato `CERT-XXXX-XXXX-XXXX` (hexadecimal/alfanumérico maiúsculo), método `generate()` usando `random_bytes()`, valida formato no construtor e implementa `__toString()`.
- **Constants / Enums:**
  - Não aplicável (o certificado emitido não possui máquina de estados mutável; uma vez emitido, permanece válido e disponível).
- **Ports (Interfaces de Serviço de Infraestrutura):**
  - `application/domain/certificate/ports/PdfGeneratorInterface.php` — contrato `generate_landscape_a4(string $html): string` que recebe HTML renderizado e retorna o binário PDF.
- **Exceções Semânticas & Traduções:**
  - Mapear em `application/language/english/exceptions_lang.php` e `application/language/portuguese-brazilian/exceptions_lang.php`:
    - `NotFoundException`: `"Certificate not found"`
    - `ForbiddenException`: `"Certificates are not enabled for this course"`
    - `ConflictException`: `"Course must be 100% completed to issue a certificate"`
    - `ForbiddenException`: `"Payment pending or irregular: certificate cannot be issued"`
    - `ForbiddenException`: `"You do not have permission to access this certificate"`
- **Repository Interfaces:**
  - `application/domain/certificate/repositories/CertificateRepositoryInterface.php`
    - `find_by_id(int $id): ?Certificate`
    - `find_by_enrollment_id(int $enrollment_id): ?Certificate`
    - `find_by_user_and_course(int $user_id, int $course_id): ?Certificate`
    - `find_by_validation_code(string $validation_code): ?Certificate`
    - `find_all_by_user(int $user_id): array`
    - `save(Certificate $certificate): Certificate`

---

## 5. Camada de Aplicação

> Namespace base: `app\usecases\certificate` (`application/usecases/certificate/`).

| Use Case | Dependências Injetadas | Responsabilidade / Fluxo | Exceções Lançadas |
| :--- | :--- | :--- | :--- |
| `IssueCourseCertificateUseCase` | `CertificateRepositoryInterface`, `EnrollmentRepositoryInterface`, `CourseRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface`, `EnrollmentLessonProgressRepositoryInterface`, `UserRepositoryInterface`, `OrderRepositoryInterface`, `ChargeRepositoryInterface`, `SubscriptionRepositoryInterface` | Verifica se já existe certificado emitido (idempotência). Valida curso existente e `is_certificate_enabled()`. Valida matrícula ativa e 100% das aulas publicadas concluídas (`total_lessons > 0`). Valida adimplência em `Order`/`Charge`/`Subscription`. Gera `ValidationCode`, congela snapshots (`student_name`, `course_title`, `workload_hours`, `institution_name`) e persiste `Certificate`. | `NotFoundException` (`"Course not found"`, `"Enrollment not found"`), `ForbiddenException` (`"Certificates are not enabled for this course"`, `"You do not have an active enrollment for this course"`, `"Payment pending or irregular: certificate cannot be issued"`), `ConflictException` (`"Course must be 100% completed to issue a certificate"`) |
| `ListStudentCertificatesUseCase` | `CertificateRepositoryInterface`, `EnrollmentRepositoryInterface`, `CourseRepositoryInterface`, `CourseModuleRepositoryInterface`, `CourseLessonRepositoryInterface`, `EnrollmentLessonProgressRepositoryInterface` | Lista todos os certificados **já emitidos** do aluno (independentemente do status atual da matrícula/pagamento) e também identifica cursos com matrícula ativa que já estão elegíveis para emissão. | Nenhuma |
| `ExportCertificatePdfUseCase` | `CertificateRepositoryInterface`, `PdfGeneratorInterface` | Busca certificado por ID, valida propriedade (`user_id` ou `is_admin`) **sem consultar matrícula ou pagamento**, monta dados para renderização HTML do modelo padrão e retorna binário PDF + nome do arquivo (`certificado-{codigo}.pdf`). | `NotFoundException` (`"Certificate not found"`), `ForbiddenException` (`"You do not have permission to access this certificate"`) |
| `VerifyCertificateAuthenticityUseCase` | `CertificateRepositoryInterface` | Consulta certificado público por `ValidationCode` (normalizado) para validação externa de autenticidade, retornando dados públicos do certificado ou indicando não encontrado. | `ValidationException` (`"Validation failed"`) |

---

## 6. Camada de Infraestrutura

> Pasta: `application/models/` (sem namespace, extends `MY_Model`) e `application/infrastructure/` (PSR-4 `app\infrastructure\`).

- **Models:**
  - `application/models/Certificate_model.php` — extends `MY_Model`, implementa `CertificateRepositoryInterface`, usa Query Builder com filtro `deleted_at IS NULL`.
- **Database DTOs:**
  - `application/models/dtos/CertificateDatabase.php` (namespace `app\models\dtos`) — representa a row da tabela `certificates`.
- **Mappers:**
  - `application/models/mappers/CertificateMapper.php` (namespace `app\models\mappers`) — traduz `CertificateDatabase` ↔ `Certificate`.
- **Adaptador PDF (Gotenberg):**
  - `application/infrastructure/pdf/PdfGeneratorAdapter.php` (namespace `app\infrastructure\pdf`) — implementa `PdfGeneratorInterface` comunicando-se via `ext-curl` HTTP `POST` (`multipart/form-data`) com o serviço Gotenberg (`GOTENBERG_URL`, fallback `http://gotenberg:3000/forms/chromium/convert/html`), configurado com `landscape=true`, `printBackground=true`, `preferCssPageSize=true` e timeout adequado.
- **Infraestrutura Docker / Ambiente:**
  - Adicionar o serviço `gotenberg` (`image: gotenberg/gotenberg:8`, porta interna `3000`) ao `docker-compose.yml` e `GOTENBERG_URL=http://gotenberg:3000` ao `.env` / `.env.example`.
- **Helper de Resposta PDF:**
  - Adicionar `response_pdf(string $pdf_binary, string $filename, bool $inline = false): void` em `application/helpers/response_helper.php`, configurando `Content-Type: application/pdf`, `Content-Disposition: attachment|inline; filename="..."` e `Content-Length` via `$CI->output`.
- **Autoloading:**
  - Executar `docker compose exec app composer dump-autoload` após adicionar/alterar classes mapeadas.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - `aluno/certificados` → `student/certificates/index`
  - `aluno/certificados/emitir/(:num)` → `student/certificates/issue/$1` (POST)
  - `aluno/certificados/(:num)/pdf` → `student/certificates/download_pdf/$1` (GET)
  - `certificados/validar` → `certificates/verify` (GET — consulta pública por `?codigo=...`)
  - `certificados/validar/(:any)` → `certificates/verify/$1` (GET — consulta pública direta por código na URL)
- **Permissões RBAC (`application/hooks/Middleware.php`):**
  - Adicionar `'certificados'` ao array `$public_routes` em `Middleware::validate()` para permitir verificação pública de autenticidade sem login.
  - Rotas `aluno/certificados*` já ficam protegidas pelo bloco `$primary_segment === 'aluno'` (exige `RoleSlug::STUDENT` ou `RoleSlug::ADMIN`), **sem qualquer bloqueio adicional por inadimplência ou status de matrícula**, garantindo acesso irrestrito aos certificados já emitidos.
- **Controllers (`application/controllers/`):**
  - `application/controllers/student/Certificates.php` (`class Certificates extends MY_Controller`):
    - `index()` — lista certificados emitidos e cursos elegíveis para emissão.
    - `issue(int $course_id)` — processa POST, executa `IssueCourseCertificateUseCase`, redireciona com flashdata de sucesso (ou retorna JSON se AJAX).
    - `download_pdf(int $certificate_id)` — executa `ExportCertificatePdfUseCase`, renderiza a view HTML `certificates/template_default` para string (`$this->load->view(..., true)`), gera o PDF via `PdfGeneratorAdapter` e envia com `response_pdf()`.
  - `application/controllers/Certificates.php` (`class Certificates extends MY_Controller`):
    - `verify(?string $code = null)` — página pública de validação de autenticidade por código.
- **Views & UI (`application/views/`):**
  - `application/views/student/certificates/index.php` — listagem de certificados emitidos (com botão direto "Baixar PDF" e código de validação) + seção de cursos elegíveis ("Emitir Certificado"), usando componentes `.edu-*`, tokens `--edu-*` (Light/Dark) e classes `animate-fade-up` / `animate-fade-up animate-delay-1`.
  - `application/views/student/dashboard.php` e `application/views/layout/student.php` — adicionar link "Meus Certificados" na navegação do aluno e botão de acesso rápido ao certificado nos cards de cursos concluídos.
  - `application/views/certificates/template_default.php` — template HTML5/CSS3 dedicado para PDF em A4 Paisagem (`@page { size: A4 landscape; margin: 0; }`, `297mm × 210mm`) renderizado pelo Chromium do Gotenberg (suporte pleno a Flexbox, Grid, SVG e tipografia), exibindo marca institucional, nome do aluno, nome do curso, carga horária, data de conclusão, assinatura e código de autenticidade.
  - `application/views/public/certificate_validation.php` — página pública limpa de consulta e confirmação de autenticidade do certificado.
- **JavaScript (`public/assets/js/`):**
  - Não aplicável (fluxo síncrono de listagem, emissão via POST form e download direto via `GET` PDF; se houver cópia do código de validação, pode usar atributo/botão inline simples ou script dedicado se necessário).
- **Mapa de Telas Stitch:**
  - Não aplicável (telas seguem diretamente os componentes `.edu-*` e tokens `--edu-*` existentes no layout do aluno).

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/certificate/`):**
  - `tests/unit/usecases/certificate/IssueCourseCertificateUseCaseTest.php` — cobre: sucesso (curso pago e gratuito), idempotência, erro quando `certificate_enabled = false`, erro quando conclusão < 100%, erro quando curso tem 0 aulas, erro quando matrícula suspensa/cancelada/expirada, erro quando `Order` pendente/cancelado/reembolsado ou `Charge` em `overdue`/`failed`/`chargeback`.
  - `tests/unit/usecases/certificate/ExportCertificatePdfUseCaseTest.php` — cobre: sucesso na exportação, **sucesso mesmo após matrícula ser cancelada/suspensa/reembolsada** (garantia de imutabilidade pós-emissão), erro `NotFoundException`, erro `ForbiddenException` para outro usuário, permissão para admin.
  - `tests/unit/usecases/certificate/ListStudentCertificatesUseCaseTest.php` — cobre: listagem de certificados emitidos mesmo com matrícula encerrada + cursos elegíveis ativos.
  - `tests/unit/usecases/certificate/VerifyCertificateAuthenticityUseCaseTest.php` — cobre: código válido encontrado, código inexistente, formato inválido.
- **Mocks Compartilhados (`tests/unit/mocks/`):**
  - `tests/unit/mocks/repositories/MockCertificateRepository.php`
  - `tests/unit/mocks/services/MockPdfGenerator.php`
- **Testes de Feature (`tests/feature/`):**
  - `tests/feature/StudentCertificatesTest.php` — valida rotas `aluno/certificados`, emissão POST, download `GET /pdf` (`Content-Type: application/pdf`), bloqueio RBAC para não autenticados e validação pública em `certificados/validar`.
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
1. **Infraestrutura Gotenberg:** Adicionar serviço `gotenberg` (`gotenberg/gotenberg:8`) ao `docker-compose.yml`, configurar `GOTENBERG_URL` no `.env` e subir o container.
2. **Banco de Dados:** Criar migrations `certificates` e `add_certificates_foreign_keys` e executar migração.
3. **Camada de Domínio:** Criar `Certificate`, `ValidationCode`, `PdfGeneratorInterface`, `CertificateRepositoryInterface` e mapear exceções em `exceptions_lang.php`.
4. **Camada de Infraestrutura:** Criar `CertificateDatabase`, `CertificateMapper`, `Certificate_model`, `PdfGeneratorAdapter` (cliente HTTP Gotenberg), `response_pdf()` e rodar `composer dump-autoload`.
5. **Camada de Aplicação:** Implementar os 4 Use Cases e seus respectivos Testes Unitários 1:1 + Mocks.
6. **Camada de Apresentação:** Configurar rotas, atualizar `Middleware.php` (`certificados` público), implementar controllers (`student/Certificates`, `Certificates`), views (`.edu-*` + `template_default.php`), navegação no painel do aluno e Feature Tests.
7. **Auditoria Final:** Executar todos os scripts em `.agents/scripts/` e a suíte completa do PHPUnit no container Docker.

### Critérios de Aceite
- [x] Serviço `gotenberg` configurado no `docker-compose.yml` e encapsulado por `PdfGeneratorInterface` via `PdfGeneratorAdapter`.
- [x] Certificado modelo padrão em A4 Paisagem (HTML → PDF) contém nome do aluno, nome do curso, carga horária, data de conclusão, instituição/assinatura e código único de autenticidade.
- [x] Emissão bloqueada se `certificate_enabled = false`, se progresso < 100% ou se houver pendência/inadimplência/estorno/chargeback em `Order`/`Charge`/`Subscription`.
- [x] Certificado já emitido permanece imutável e acessível para download em PDF pelo aluno a qualquer momento, mesmo se a matrícula for posteriormente suspensa, cancelada, expirada ou reembolsada.
- [x] Rota pública `certificados/validar` permite validar autenticidade pelo código único sem exigir login.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
