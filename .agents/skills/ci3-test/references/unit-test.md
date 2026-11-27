# Unit Testing Reference (tests/unit/)

## Purpose

Unit tests validate domain entities, value objects, domain exceptions, and use cases in total isolation without touching the database, HTTP layer, or CodeIgniter 3 runtime state.

---

## Architecture & Rules

1. **Isolation**: NO database, NO network, NO HTTP superglobals.
2. **1:1 Mapping**: Every single Use Case (`app\usecases\<context>\<VerbNoun>UseCase.php`) MUST have exactly one corresponding unit test file located in:
   ```
   tests/unit/usecases/<context>/<VerbNoun>UseCaseTest.php
   ```
3. **Repository Mocks**: All repositories injected into Use Cases must use centralized mocks from `tests/unit/mocks/repositories/Mock<Repository>.php`.
   - Mocks must implement the exact methods declared by the Domain Repository Interface.
   - Do NOT add ad-hoc or arbitrary helper methods to mocks.
4. **Exceptions**: When asserting exceptions, expect semantic Domain Exceptions (`NotFoundException`, `ValidationException`, `ConflictException`, etc.) with their canonical English messages.
5. **Classmap Autoloading**: Tests use Composer `classmap`. Whenever a new test, mock, or helper class is added, updated, or moved:
   ```bash
   docker compose exec app composer dump-autoload
   ```

---

## Directory Structure

```
tests/unit/
├── domain/
│   └── <context>/
│       ├── EntityTest.php
│       └── ValueObjectTest.php
├── mocks/
│   └── repositories/
│       ├── MockUserRepository.php
│       ├── MockCourseRepository.php
│       └── MockCostCenterRepository.php
└── usecases/
    ├── <context>/
    │   └── VerbNounUseCaseTest.php
    └── ...
```

---

## Canonical Example

```php
<?php

namespace tests\unit\usecases\course;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\usecases\course\ArchiveCourseUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseRepository;

class ArchiveCourseUseCaseTest extends TestCase
{
	private MockCourseRepository $course_repository;
	private ArchiveCourseUseCase $use_case;

	protected function setUp(): void
	{
		parent::setUp();
		$this->course_repository = new MockCourseRepository();
		$this->use_case = new ArchiveCourseUseCase($this->course_repository);
	}

	public function test_archive_course_successfully(): void
	{
		$course = $this->course_repository->create_sample_course();
		$archived_course = $this->use_case->execute($course->get_id());

		$this->assertTrue($archived_course->get_status()->is_archived());
	}

	public function test_archive_non_existent_course_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course not found');

		$this->use_case->execute(99999);
	}
}
```

---

## Running Unit Tests

```bash
docker compose exec app composer test:unit
# Or via PHPUnit binary directly:
docker compose exec app vendor/bin/phpunit tests/unit/
```
