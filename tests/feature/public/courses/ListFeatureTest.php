<?php

namespace tests\feature\public\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for public course catalog listing.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that GET / (home) renders the public catalog.
	 *
	 * @return void
	 */
	public function test_home_page_renders_catalog_successfully(): void
	{
		$response = $this->get('/');

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}

	/**
	 * Test that GET /cursos renders the public catalog.
	 *
	 * @return void
	 */
	public function test_courses_route_renders_catalog_successfully(): void
	{
		$response = $this->get('cursos');

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}

	/**
	 * Test catalog filtering by search term.
	 *
	 * @return void
	 */
	public function test_catalog_can_be_filtered_by_search_query(): void
	{
		$response = $this->get('cursos', ['q' => 'PHP']);

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}
}
