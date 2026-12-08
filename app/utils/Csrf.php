<?php
namespace app\utils;

class Csrf
{
	public static function token(): string
	{
		if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
			$_SESSION['csrf'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf'];
	}

	public static function verifier(mixed $recu): bool
	{
		return is_string($recu)
			&& isset($_SESSION['csrf'])
			&& is_string($_SESSION['csrf'])
			&& hash_equals($_SESSION['csrf'], $recu);
	}
}
