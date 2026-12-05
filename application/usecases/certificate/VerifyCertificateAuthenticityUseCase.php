<?php

namespace app\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ValidationException;

/**
 * Use case for verifying public certificate authenticity by validation code.
 */
class VerifyCertificateAuthenticityUseCase
{
	private CertificateRepositoryInterface $certificate_repository;

	/**
	 * Constructor.
	 *
	 * @param CertificateRepositoryInterface $certificate_repository Certificate repository
	 */
	public function __construct(CertificateRepositoryInterface $certificate_repository)
	{
		$this->certificate_repository = $certificate_repository;
	}

	/**
	 * Look up an issued certificate by its validation code.
	 *
	 * @param string $raw_code Raw validation code input
	 * @return array{found: bool, code: string, certificate: Certificate|null}
	 * @throws ValidationException When validation code format is invalid
	 */
	public function execute(string $raw_code): array
	{
		$validation_code = new ValidationCode($raw_code);
		$normalized_code = (string) $validation_code;
		$certificate = $this->certificate_repository->find_by_validation_code($normalized_code);

		return [
			'found' => $certificate !== null,
			'code' => $normalized_code,
			'certificate' => $certificate,
		];
	}
}
