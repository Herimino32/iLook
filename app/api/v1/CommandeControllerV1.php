<?php
namespace app\api\v1;

use app\models\Commande;
use app\api\Reponse;
use Flight;
class CommandeControllerV1

{
    public static function lister(): void
    {
        $modele = new Commande(Flight::db());

        Reponse::ok($modele->lister());
    }

    public static function lire(string $id): void
    {
        $modele = new Commande(Flight::db());
        $int=(int)$id;
        $commande = $modele->trouver($int);
       

        if (!$commande) {
            Reponse::erreur("Commande non trouvée", 404);
            return;
        }

        Reponse::ok($commande);
    }
}


