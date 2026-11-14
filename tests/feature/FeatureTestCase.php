<?php

namespace tests\feature;

use Faker\Factory as FakerFactory;
use Faker\Generator as FakerGenerator;
use PHPUnit\Framework\TestCase;
use tests\feature\support\CI3Connector;
use tests\feature\support\CI3State;
use tests\feature\support\ResponseAssertion;

/**
 * Base Feature Test Case for HTTP route and controller testing.
 * Inspired by CodeIgniter 4 FeatureTestCase and Codeception CI3 Module.
 *
 * Automatically manages transaction rollbacks so that tests never permanently
 * mutate the database, and provides fluent HTTP simulation via CI3Connector.
 */
abstract class FeatureTestCase extends TestCase
{
	/** @var object CodeIgniter Database Query Builder instance */
	protected object $db;

	/** @var FakerGenerator Faker data generator configured for pt_BR */
	protected FakerGenerator $faker;

	/** @var CI3Connector HTTP in-process connector */
	protected CI3Connector $connector;

	/**
	 * Set up test environment before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		if (!function_exists('DB')) {
			require_once BASEPATH . 'database/DB.php';
		}

		$this->db = &DB();
		$this->db->trans_begin(TRUE);

		CI3State::$shared_db = $this->db;

		$this->faker = FakerFactory::create('pt_BR');
		$this->connector = new CI3Connector();
	}

	/**
	 * Tear down test environment and roll back all database changes.
	 *
	 * @return void
	 */
	protected function tearDown(): void
	{
		if (isset($this->db)) {
			$this->db->trans_rollback();
		}

		CI3State::$shared_db = null;
		CI3State::reset();
		CI3State::callResetHandlers();

		parent::tearDown();
	}

	/**
	 * Set simulated session data for upcoming requests.
	 *
	 * @param array $session
	 * @return self
	 */
	public function withSession(array $session): self
	{
		$this->connector->setSession(array_merge($this->connector->getSession(), $session));
		return $this;
	}

	/**
	 * Authenticate user into session.
	 *
	 * @param array $userData
	 * @return self
	 */
	public function actingAs(array $userData): self
	{
		return $this->withSession($userData);
	}

	/**
	 * Authenticate as seeded admin-master.
	 *
	 * @return self
	 */
	public function actingAsAdminMaster(): self
	{
		$admin = $this->db->where('email', 'adminmaster@inverta.com')->get('users')->row_array();
		if (!$admin) {
			$this->fail('Seeded admin-master user not found in database.');
		}

		return $this->actingAs([
			'user_id' => (int) $admin['id'],
			'user_name' => $admin['name'],
			'user_email' => $admin['email'],
			'user_role' => 'admin-master',
			'logged_in' => true,
		]);
	}

	/**
	 * Perform a GET request.
	 *
	 * @param string $uri
	 * @param array $parameters
	 * @param array $headers
	 * @return ResponseAssertion
	 */
	public function get(string $uri, array $parameters = [], array $headers = []): ResponseAssertion
	{
		return $this->connector->request('GET', $uri, $parameters, $headers);
	}

	/**
	 * Perform a POST request.
	 *
	 * @param string $uri
	 * @param array $parameters
	 * @param array $headers
	 * @return ResponseAssertion
	 */
	public function post(string $uri, array $parameters = [], array $headers = []): ResponseAssertion
	{
		return $this->connector->request('POST', $uri, $parameters, $headers);
	}

	/**
	 * Assert that a row exists in the database.
	 *
	 * @param string $table
	 * @param array $criteria
	 * @return void
	 */
	public function seeInDatabase(string $table, array $criteria): void
	{
		$count = $this->db->where($criteria)->count_all_results($table);
		$this->assertGreaterThan(0, $count, "Record not found in table '{$table}' with criteria: " . json_encode($criteria));
	}

	/**
	 * Assert that a row does NOT exist in the database.
	 *
	 * @param string $table
	 * @param array $criteria
	 * @return void
	 */
	public function dontSeeInDatabase(string $table, array $criteria): void
	{
		$count = $this->db->where($criteria)->count_all_results($table);
		$this->assertSame(0, $count, "Unexpected record found in table '{$table}' with criteria: " . json_encode($criteria));
	}

	/**
	 * Retrieve a column value from the database.
	 *
	 * @param string $table
	 * @param string $column
	 * @param array $criteria
	 * @return mixed
	 */
	public function grabFromDatabase(string $table, string $column, array $criteria)
	{
		$row = $this->db->select($column)->where($criteria)->get($table)->row_array();
		$this->assertNotNull($row, "Record not found in table '{$table}' with criteria: " . json_encode($criteria));
		return $row[$column] ?? null;
	}
}
