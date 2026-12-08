<?php
namespace app\utils;

use Flight;

class Acces
{
	public static function utilisateur(): ?array
	{
		$utilisateur = $_SESSION['utilisateur'] ?? null;
		return is_array($utilisateur) ? $utilisateur : null;
	}

	public static function aRole(string ...$roles): bool
	{
		$utilisateur = self::utilisateur();
		return $utilisateur !== null
			&& isset($utilisateur['role'])
			&& is_string($utilisateur['role'])
			&& in_array($utilisateur['role'], $roles, true);
	}

	public static function refuser(): void
	{
		Flight::response()->status(403);
		$contenu = Flight::view()->fetch('erreurs/403');
		Flight::render('layout', [
			'titre' => 'Accès refusé',
			'contenu' => $contenu,
		]);
		Flight::halt(403, '', true);
	}
}
