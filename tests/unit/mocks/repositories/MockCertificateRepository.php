<?php

namespace tests\unit\mocks\repositories;

use app\domain\certificate\Certificate;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\models\dtos\CertificateDatabase;
use app\models\mappers\CertificateMapper;

/**
 * Shared mock repository for Certificate tests.
 */
class MockCertificateRepository implements CertificateRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Certificate
	{
		if (!isset($this->rows[$id]) || !empty($this->rows[$id]['deleted_at'])) {
			return null;
		}

		return CertificateMapper::to_entity(new CertificateDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?Certificate
	{
		foreach ($this->rows as $row) {
			if ((int) $row['enrollment_id'] === $enrollment_id && empty($row['deleted_at'])) {
				return CertificateMapper::to_entity(new CertificateDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_user_and_course(int $user_id, int $course_id): ?Certificate
	{
		foreach (array_reverse($this->rows) as $row) {
			if (
				(int) $row['user_id'] === $user_id
				&& (int) $row['course_id'] === $course_id
				&& empty($row['deleted_at'])
			) {
				return CertificateMapper::to_entity(new CertificateDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_validation_code(string $validation_code): ?Certificate
	{
		$normalized = strtoupper(trim($validation_code));
		foreach ($this->rows as $row) {
			if ($row['validation_code'] === $normalized && empty($row['deleted_at'])) {
				return CertificateMapper::to_entity(new CertificateDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ((int) $row['user_id'] === $user_id && empty($row['deleted_at'])) {
				$matched[] = $row;
			}
		}

		return CertificateMapper::to_entities(array_reverse($matched));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Certificate $certificate): Certificate
	{
		if ($certificate->get_id() === null) {
			$id = $this->auto_increment++;
			$data = CertificateMapper::to_database_create($certificate);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$data['deleted_at'] = null;
			$this->rows[$id] = $data;

			return $this->find_by_id($id);
		}

		$id = $certificate->get_id();
		$data = CertificateMapper::to_database_update($certificate);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);

		return $this->find_by_id($id);
	}
}
