# Feature Testing Reference (tests/feature/)

## Purpose

Feature tests validate complete HTTP request-response cycles in-memory without starting an external web server. They test routes, middleware, controllers, form validations, session states, and database persistence in realistic scenarios with automatic transactional rollbacks.

---

## Section-Based Organization & Granularity

Feature tests are organized **by section and individual action**, never lumped into generic controller-wide monoliths.

### Directory Structure Pattern

```
tests/feature/
├── <area>/
│   └── <feature>/
│       ├── CreateFeatureTest.php
│       ├── ListFeatureTest.php
│       ├── UpdateFeatureTest.php
│       ├── DeleteFeatureTest.php
│       └── ...
```

### Examples:

- **Categories**:
  - `tests/feature/admin/category/CreateFeatureTest.php`
  - `tests/feature/admin/category/ListFeatureTest.php`
  - `tests/feature/admin/category/UpdateFeatureTest.php`
  - `tests/feature/admin/category/DeleteFeatureTest.php`
- **Users**:
  - `tests/feature/admin/user/CreateFeatureTest.php`
  - `tests/feature/admin/user/ListFeatureTest.php`
  - `tests/feature/admin/user/UpdateFeatureTest.php`
  - `tests/feature/admin/user/ActivateFeatureTest.php`
  - `tests/feature/admin/user/DisableFeatureTest.php`
  - `tests/feature/admin/user/DeleteFeatureTest.php`
- **Authentication**:
  - `tests/feature/auth/LoginFeatureTest.php`
  - `tests/feature/auth/LogoutFeatureTest.php`
- **Student Dashboard**:
  - `tests/feature/student/dashboard/HomeFeatureTest.php`
  - `tests/feature/student/dashboard/JourneysFeatureTest.php`
  - `tests/feature/student/dashboard/ClassroomFeatureTest.php`

---

## Exhaustive Validation & Edge-Case Testing Principle

> [!IMPORTANT]
> **TEST ALL FORM FIELDS AND VALIDATION RULES EXHAUSTIVELY**:
> Never test only a happy path or a subset of form fields. Every feature test suite for an action MUST test:
> 1. **Unauthenticated Access**: Guest requests to protected routes redirect to `entrar`.
> 2. **Unauthorized Access (RBAC)**: Non-privileged users (e.g., student accessing admin route) receive `403 Forbidden`.
> 3. **Validation Failures (Negative Scenarios)**:
>    - Missing required fields (each required field).
>    - String length boundaries (`min_length`, `max_length`).
>    - Invalid data formats or enum options (`in_list`, `numeric`, invalid emails).
>    - Unique constraints (attempting to duplicate an existing slug/email/name).
> 4. **Success Scenario (Positive Path)**:
>    - Proper redirect (302) or JSON payload (200).
>    - Success flash messages in session (`success`).
>    - Explicit database state assertions (`seeInDatabase(...)`).

---

## Base Class: `FeatureTestCase`

All feature tests must extend `tests\feature\FeatureTestCase`.

Key capabilities provided:
- **Automatic Database Transactions**: Every test begins a transaction (`$this->db->trans_begin(TRUE)`) and rolls it back in `tearDown()`, leaving zero dirty state.
- **Fluent HTTP Methods**:
  - `$this->get($uri, $parameters = [], $headers = [])`
  - `$this->post($uri, $parameters = [], $headers = [])`
- **Header Helpers**:
  - `$this->withHeader('X-Requested-With', 'XMLHttpRequest')`
  - `$this->withHeaders(['Accept' => 'application/json'])`
- **Authentication Helpers**:
  - `$this->actingAsAdmin()`
  - `$this->actingAsStudent()`
  - `$this->actingAs($userData)`
  - `$this->withSession($sessionData)`
- **Database Helpers & Assertions**:
  - `$this->haveInDatabase('table_name', ['col' => 'val'])` (inserts and returns `int` ID)
  - `$this->seeInDatabase('table_name', ['col' => 'val'])`
  - `$this->dontSeeInDatabase('table_name', ['col' => 'val'])`
  - `$this->seeSoftDeletedInDatabase('table_name', ['id' => $id])` (asserts `deleted_at IS NOT NULL`)
  - `$this->grabFromDatabase('table_name', 'column', ['criteria' => 'val'])`

---

## Database Helpers vs. Direct `$this->db` Usage

`FeatureTestCase` provides declarative helpers (`haveInDatabase`, `seeInDatabase`, `dontSeeInDatabase`, `seeSoftDeletedInDatabase`, `grabFromDatabase`) for standard fixture insertion, equality assertions, and soft-delete checks. **Do NOT build or extend generic wrappers to replicate SQL features.** Use `$this->db` directly whenever a test has specific query needs that do not justify a reusable abstraction.

### Decision Guide

| Scenario | Recommended Approach | Why |
|---|---|---|
| Insert test fixture row and get ID | `$this->haveInDatabase()` | Eliminates `insert()` + `insert_id()` boilerplate |
| Assert a row exists / does not exist (`col = val`) | `$this->seeInDatabase()` / `$this->dontSeeInDatabase()` | Keeps assertions concise and readable |
| Assert a row was soft-deleted (`deleted_at IS NOT NULL`) | `$this->seeSoftDeletedInDatabase()` | Standard project convention across all `DeleteFeatureTest` suites |
| Read a single column value by exact match | `$this->grabFromDatabase()` | Fails with a clear message if missing |
| Queries with `JOIN`, `LIMIT`, `ORDER BY`, `OR`, `LIKE`, or aggregations | `$this->db->...` | CI3 Query Builder handles ad-hoc queries without over-engineering |
| Multi-table fixture setup or conditional "find-or-create" | Private helper method in the test using `$this->db` | Keeps `test_*` methods focused on Arrange/Act/Assert |

### Rules for Using `$this->db` Directly

1. **Encapsulate complex setup in private test helpers**: Do not inline long `$this->db->insert()` chains inside `test_*` methods. Extract a descriptive private method (e.g. `createCourse()`).
2. **Never manage transactions manually**: `FeatureTestCase` starts and rolls back the transaction in `setUp()` / `tearDown()`. Never call `trans_begin()`, `trans_commit()`, or `trans_rollback()` inside a test.
3. **Avoid reinventing existing helpers**: Do not write `$this->assertNotNull($this->db->where(...)->get(...)->row_array())` for simple existence or soft-delete checks — use `seeInDatabase()` or `seeSoftDeletedInDatabase()`.

### Examples

```php
// GOOD: Declarative helper for fixture creation and assertions
$category_id = $this->haveInDatabase('categories', [
	'name' => 'Categoria Excluir',
	'slug' => $slug,
	'status' => 'active',
]);
$this->seeSoftDeletedInDatabase('categories', ['id' => $category_id]);

// GOOD: Direct $this->db for specific/limited lookup in fixture setup
$permission = $this->db->select('id')->limit(1)->get('permissions')->row_array();
```

---

## Response Assertions: `ResponseAssertion`

The connector returns a fluent `ResponseAssertion` instance:
- `assertStatus(int $code)`
- `assertOk()` (200)
- `assertRedirect(?string $uri = null)` (301, 302, etc.)
- `assertSee(string $needle)`
- `assertDontSee(string $needle)`
- `assertJson(?array $subset = null)`
- `decodeJson(): array`
- `assertSessionHas(string $key, $expectedValue = null)`
- `assertSessionMissing(string $key)`

---

## Controller Name Collision & Process Isolation

Because CodeIgniter 3 controllers do not use namespaces, multiple controllers with the same filename (e.g. `application/controllers/Courses.php` and `application/controllers/admin/Courses.php`, or `admin/Dashboard.php` and `student/Dashboard.php`) cannot be declared in the same PHP process.

For any test suite executing a controller whose name is duplicated across subdirectories, annotate the test class with:
```php
/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ListFeatureTest extends FeatureTestCase
```

---

## Running Feature Tests

```bash
docker compose exec app composer test:feature
# Or specific feature section:
docker compose exec app vendor/bin/phpunit tests/feature/admin/category/
```
