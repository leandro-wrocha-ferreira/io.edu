<?php

namespace tests\unit\mocks\repositories;

use app\domain\address\PostalCode;
use app\domain\address\repositories\PostalCodeRepositoryInterface;
use app\models\dtos\PostalCodeDatabase;
use app\models\mappers\PostalCodeMapper;

/**
 * Shared mock repository for PostalCode tests.
 */
class MockPostalCodeRepository implements PostalCodeRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_code(string $postal_code): ?PostalCode
	{
		$digits = preg_replace('/\D+/', '', $postal_code) ?? '';
		foreach ($this->rows as $row) {
			if ($row['postal_code'] === $digits) {
				return PostalCodeMapper::to_entity(new PostalCodeDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PostalCode $postal_code): PostalCode
	{
		if ($postal_code->get_id() === null) {
			$id = $this->auto_increment++;
			$data = PostalCodeMapper::to_database_create($postal_code);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$this->rows[$id] = $data;
			return PostalCodeMapper::to_entity(new PostalCodeDatabase($data));
		}

		$id = $postal_code->get_id();
		$data = PostalCodeMapper::to_database_update($postal_code);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return PostalCodeMapper::to_entity(new PostalCodeDatabase($this->rows[$id]));
	}
}
