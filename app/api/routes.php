<?php

use app\api\Reponse;
use app\api\v1\CommandeControllerV1;
use Flight;

// Gestion des routes inexistantes
Flight::map('notFound', function () {

    $url = Flight::request()->url;

    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        // Conserver ici ton ancienne gestion 404 HTML
    }
});
Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    
});