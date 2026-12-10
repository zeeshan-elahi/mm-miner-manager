<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PoolUrl implements ValidationRule
{
	// \A and \z, not ^ and $, so a trailing newline cannot slip through.
	private const PATTERN = '#\Astratum\+(?:tcp|ssl)://(?<host>\[[0-9a-f:.]+\]|[a-z0-9.-]+):(?<port>[0-9]{1,5})\z#i';

	public function validate(string $attribute, mixed $value, Closure $fail): void
	{
		if (! $this->isPoolUrl($value))
		{
			$fail('The pool URL must look like stratum+tcp://host:port or stratum+ssl://host:port.');
		}
	}

	private function isPoolUrl(mixed $value): bool
	{
		if (! is_string($value) || preg_match(self::PATTERN, $value, $parts) !== 1)
		{
			return false;
		}

		$port = (int) $parts['port'];

		if ($port < 1 || $port > 65535)
		{
			return false;
		}

		$host = $parts['host'];

		return $this->isHost($host);
	}

	private function isHost(string $host): bool
	{
		if (str_starts_with($host, '['))
		{
			$address = trim($host, '[]');

			return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
		}

		// Digits and dots only must be a real IPv4 address, not an odd-looking host name.
		if (preg_match('/\A[0-9.]+\z/', $host) === 1)
		{
			return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
		}

		return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
	}
}
