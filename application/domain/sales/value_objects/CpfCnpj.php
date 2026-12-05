<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing a validated Brazilian CPF or CNPJ document number.
 */
final class CpfCnpj
{
	private string $digits;

	/**
	 * Constructor.
	 *
	 * @param string $raw_document Raw CPF or CNPJ string
	 * @throws ValidationException When document is invalid
	 */
	public function __construct(string $raw_document)
	{
		$digits = preg_replace('/\D+/', '', $raw_document) ?? '';

		if (strlen($digits) === 11) {
			if (!self::is_valid_cpf($digits)) {
				throw new ValidationException("Invalid CPF or CNPJ document");
			}
		} elseif (strlen($digits) === 14) {
			if (!self::is_valid_cnpj($digits)) {
				throw new ValidationException("Invalid CPF or CNPJ document");
			}
		} else {
			throw new ValidationException("Invalid CPF or CNPJ document");
		}

		$this->digits = $digits;
	}

	/**
	 * Validate CPF check digits.
	 *
	 * @param string $cpf Eleven numeric digits
	 * @return bool
	 */
	private static function is_valid_cpf(string $cpf): bool
	{
		if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
			return false;
		}

		for ($target = 9; $target < 11; $target++) {
			$sum = 0;
			for ($index = 0; $index < $target; $index++) {
				$sum += (int) $cpf[$index] * (($target + 1) - $index);
			}
			$digit = ((10 * $sum) % 11) % 10;
			if ((int) $cpf[$target] !== $digit) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate CNPJ check digits.
	 *
	 * @param string $cnpj Fourteen numeric digits
	 * @return bool
	 */
	private static function is_valid_cnpj(string $cnpj): bool
	{
		if (preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
			return false;
		}

		$weights_first = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
		$sum_first = 0;
		for ($index = 0; $index < 12; $index++) {
			$sum_first += (int) $cnpj[$index] * $weights_first[$index];
		}
		$remainder_first = $sum_first % 11;
		$digit_first = $remainder_first < 2 ? 0 : 11 - $remainder_first;
		if ((int) $cnpj[12] !== $digit_first) {
			return false;
		}

		$weights_second = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
		$sum_second = 0;
		for ($index = 0; $index < 13; $index++) {
			$sum_second += (int) $cnpj[$index] * $weights_second[$index];
		}
		$remainder_second = $sum_second % 11;
		$digit_second = $remainder_second < 2 ? 0 : 11 - $remainder_second;

		return (int) $cnpj[13] === $digit_second;
	}

	/**
	 * Get digits-only document string.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->digits;
	}

	/**
	 * String representation.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->digits;
	}
}
