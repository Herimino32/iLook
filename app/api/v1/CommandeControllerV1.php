<?php

use app\models\Commande;

class CommandeControllerV1
{
	public static function lister(): void
	{
		$modele = new Commande(Flight::db());
		Flight::json($modele->lister());
	}

	public static function lire(int $id): void
	{
	
	}
}
