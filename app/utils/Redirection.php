<?php
namespace app\utils;

class Redirection
{
	public static function estInterne(string $url): bool
	{
		if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
			return false;
		}

		$chemin = explode('?', $url, 2)[0];
		return !str_contains($chemin, '\\') && !str_contains($chemin, ':');
	}
}
