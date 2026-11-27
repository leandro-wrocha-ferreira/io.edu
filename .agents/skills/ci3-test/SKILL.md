---
name: ci3-test
description: Use when creating or modifying automated tests (unit tests and HTTP feature tests) following the DDD-lite architecture.
---

# Testing Strategy for CodeIgniter 3 (DDD-Lite)

Automated testing in the project is strictly divided into two distinct testing tiers:

| Tier | Directory | Scope | Database / HTTP | Reference Guide |
|---|---|---|---|---|
| **Unit Tests** | `tests/unit/` | Domain Entities, Value Objects, Use Cases | NO Database, NO HTTP, Mocks only | [Unit Testing Guide](references/unit-test.md) |
| **Feature Tests** | `tests/feature/` | Full HTTP lifecycle: Routes, Controllers, RBAC, Form Validations, Sessions, Persistence | In-memory HTTP, Shared DB with Auto-Rollback | [Feature Testing Guide](references/feature-test.md) |

---

## When to Consult Each Reference

### Consult [Unit Testing Guide](references/unit-test.md) when:
- Creating or updating Use Cases (`app\usecases\`).
- Testing Domain Entities, Invariants, or Value Objects (`app\domain\`).
- Creating centralized repository mocks (`tests/unit/mocks/repositories/`).
- Validating business logic exceptions (`NotFoundException`, `ValidationException`, etc.).

### Consult [Feature Testing Guide](references/feature-test.md) when:
- Creating or testing HTTP routes declared in `application/config/routes.php`.
- Testing Controllers and Presentation layer flows.
- Validating middleware authentication and RBAC permissions (`admin` vs `student` vs `guest`).
- Testing form submissions, comprehensive input validation errors, and redirects.
- Testing AJAX DataTables endpoints, JSON responses, or file/multipart uploads.

---

## Testing Commands

All test commands MUST be run inside the Docker container:

```bash
# Run all tests (Unit + Feature)
docker compose exec app composer test

# Run unit tests only
docker compose exec app composer test:unit

# Run feature tests only
docker compose exec app composer test:feature

# Run with code coverage report
docker compose exec app composer test:coverage

# Regenerate classmap autoloader (required after adding/moving tests or mocks)
docker compose exec app composer dump-autoload
```

---

## General Rules

1. **Deterministic 1:1 Coverage Gates**:
   - Every Use Case MUST have 1 matching unit test file (`verify-usecase-tests.php`).
   - Every Route MUST have matching feature tests (`verify-feature-tests.php`).
2. **Exhaustive Testing**: Never test only happy paths. Test all validation rules, boundaries, and failure cases.
3. **No Single-Letter Variables**: Never use `$i`, `$k`, `$v`, `$u`. Use `$index`, `$user`, etc.
4. **Code Style**: LF endings, Tab indentation, PSR-12 brackets (`{` on newline for classes and methods), English docblocks on all test methods.
