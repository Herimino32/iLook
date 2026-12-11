<?php
namespace app\utils;

use Flight;

final class Vue
{
	public static function rendre(string $vue, array $donnees = []): void
	{
		$contenu = Flight::view()->fetch($vue, $donnees);
		Flight::render('layout', $donnees + ['contenu' => $contenu]);
	}
}
