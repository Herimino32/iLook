<?php

namespace app\controllers;

use app\models\Product;
use flight\Engine;
use Flight;

class ProductController
{
    private Product $productModel;

    public function __construct()
    {
        $this->productModel = new Product(\Flight::db());
    }

    /**
     * Afficher la liste des produits.
     */
    public function index(): void
    {
        $produits = $this->productModel->getAll();

        \Flight::render('products/index', [
            'produits' => $produits
        ]);
    }

/**
 * Afficher le détail d'un produit.
 */
public function show(string $id): void
{
    $id = (int) $id;

    if ($id <= 0) {
        Flight::response()->status(404);
      Flight::render('errors/404', [
    'titre' => 'Produit introuvable',
    'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/products',
    'texteRetour' => 'Retour au catalogue'
]);
        return;
    }

    $produit = $this->productModel->getById($id);

    if ($produit === false) {
        Flight::response()->status(404);
       Flight::render('errors/404', [
    'titre' => 'Produit introuvable',
    'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/products',
    'texteRetour' => 'Retour au catalogue'
]);
        return;
    }

    Flight::render('products/show', [
        'produit' => $produit
    ]);
}

}
