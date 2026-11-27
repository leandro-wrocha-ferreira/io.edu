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

	/** @var array Default request headers */
	protected array $defaultHeaders = [];

	/** @var \CI_DB_query_builder|null */
	private static $shared_db_connection = null;

	/**
	 * Set a request header for the next request.
	 *
	 * @param string $name
	 * @param string $value
	 * @return self
	 */
	public function withHeader(string $name, string $value): self
	{
		$this->defaultHeaders[$name] = $value;
		return $this;
	}

	/**
	 * Set multiple request headers for the next request.
	 *
	 * @param array $headers
	 * @return self
	 */
	public function withHeaders(array $headers): self
	{
		$this->defaultHeaders = array_merge($this->defaultHeaders, $headers);
		return $this;
	}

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

		if (self::$shared_db_connection === null || !is_object(self::$shared_db_connection->conn_id)) {
			self::$shared_db_connection = &DB();
		}

		$this->db = self::$shared_db_connection;
		$this->db->reset_query();
		$this->db->trans_begin(TRUE);

		CI3State::$shared_db = $this->db;

		$this->faker = FakerFactory::create('pt_BR');
		$_SESSION = [];
		$this->connector = new CI3Connector();
	}

	/**
	 * Tear down test environment and roll back all database changes.
	 *
	 * @return void
	 */
	protected function tearDown(): void
	{
		if (isset($this->db) && is_object($this->db->conn_id)) {
			$this->db->trans_rollback();
			$this->db->reset_query();
		}

		$_SESSION = [];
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
	 * Authenticate as seeded admin.
	 *
	 * @return self
	 */
	public function actingAsAdmin(): self
	{
		$admin = $this->db->where('email', 'admin@ioedu.com.br')->get('users')->row_array();
		if (!$admin) {
			$this->fail('Seeded admin user not found in database.');
		}

		return $this->actingAs([
			'user_id' => (int) $admin['id'],
			'user_name' => $admin['name'],
			'user_email' => $admin['email'],
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		]);
	}

	/**
	 * Authenticate as student.
	 *
	 * @param array $custom_data
	 * @return self
	 */
	public function actingAsStudent(array $custom_data = []): self
	{
		return $this->actingAs(array_merge([
			'user_id' => 8888,
			'user_name' => 'Aluno Teste',
			'user_email' => 'aluno@ioedu.com.br',
			'user_role' => 'student',
			'logged_in' => true,
		], $custom_data));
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
		$merged_headers = array_merge($this->defaultHeaders, $headers);
		$this->defaultHeaders = [];
		return $this->connector->request('GET', $uri, $parameters, $merged_headers);
	}

	/**
	 * Perform a GET request expecting JSON / AJAX.
	 *
	 * @param string $uri
	 * @param array $parameters
	 * @param array $headers
	 * @return ResponseAssertion
	 */
	public function getJson(string $uri, array $parameters = [], array $headers = []): ResponseAssertion
	{
		$headers['HTTP_ACCEPT'] = 'application/json';
		$headers['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
		return $this->get($uri, $parameters, $headers);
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
		$merged_headers = array_merge($this->defaultHeaders, $headers);
		$this->defaultHeaders = [];
		return $this->connector->request('POST', $uri, $parameters, $merged_headers);
	}

	/**
	 * Perform a POST request expecting JSON / AJAX.
	 *
	 * @param string $uri
	 * @param array $parameters
	 * @param array $headers
	 * @return ResponseAssertion
	 */
	public function postJson(string $uri, array $parameters = [], array $headers = []): ResponseAssertion
	{
		$headers['HTTP_ACCEPT'] = 'application/json';
		$headers['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
		return $this->post($uri, $parameters, $headers);
	}

	/**
	 * Insert a record into the database and return its generated ID.
	 *
	 * @param string $table
	 * @param array $data
	 * @return int
	 */
	public function haveInDatabase(string $table, array $data): int
	{
		$this->db->insert($table, $data);
		return (int) $this->db->insert_id();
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
	 * Assert that a matching record exists and has been soft-deleted (deleted_at IS NOT NULL).
	 *
	 * @param string $table
	 * @param array $criteria
	 * @return void
	 */
	public function seeSoftDeletedInDatabase(string $table, array $criteria): void
	{
		$count = $this->db
			->where($criteria)
			->where('deleted_at IS NOT NULL', null, false)
			->count_all_results($table);
		$this->assertGreaterThan(0, $count, "Soft-deleted record not found in table '{$table}' with criteria: " . json_encode($criteria));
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
