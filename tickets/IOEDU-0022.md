TITULO: Emissão e Exportação de Certificado Padrão de Conclusão de Curso (HTML → PDF)
STATUS: CONCLUÍDO
SPEC: docs/specs/emissao-certificado-padrao-pdf.md

DESCRIÇÃO:
Disponibilizar modelo padrão de certificado de conclusão de curso em A4 Paisagem (inspirado no padrão Hotmart), gerado a partir de HTML5/CSS3 e exportado em PDF via serviço Gotenberg (`gotenberg/gotenberg:8`) em container dedicado. A emissão exige 100% de conclusão do curso e pagamentos em dia/aprovados; após emitido, o certificado permanece imutável e acessível para exportação em PDF pelo aluno a qualquer momento, sem sofrer bloqueios futuros de pagamento ou matrícula.

CRITÉRIOS DE ACEITE:
- [x] Serviço `gotenberg` (`gotenberg/gotenberg:8`) configurado no `docker-compose.yml` e encapsulado por `PdfGeneratorInterface`.
- [x] Tabela `certificates` criada com snapshot imutável dos dados do aluno, curso, carga horária e código único de autenticidade.
- [x] Emissão bloqueada se curso não habilitar certificado, se progresso < 100% ou se houver pendência/inadimplência financeira.
- [x] Certificado emitido acessível e exportável em PDF pelo aluno a qualquer momento, independente de bloqueios posteriores.
- [x] Validação pública de autenticidade em `certificados/validar` e suíte de testes passando.
