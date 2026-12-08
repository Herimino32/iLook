<?php

namespace app\controllers;

use app\models\Product;
use flight\Engine;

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
}
