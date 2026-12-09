<?php

namespace app\controllers;

use app\models\Product;
use flight\Engine;
use Flight;
use app\utils\Csrf;
use app\helpers\ConfigRecherche;
use app\helpers\SearchHelper;

class ProductController
{
    private Product $productModel;
    private array $configurationRecherche;

    public function __construct()
    {
        $this->productModel = new Product(\Flight::db());
        $this->configurationRecherche = ConfigRecherche::depuis(Product::class);
    }

    /**
     * Afficher la liste des produits.
     */
    public function index(): void
    {
        $optionsCategories = [];
        foreach ($this->productModel->getCategories() as $categorie) {
            $optionsCategories[(string) $categorie['id']] = $categorie['nom'];
        }
        $this->configurationRecherche['filtres']['categorie_id']['options'] = $optionsCategories;

        $params = SearchHelper::getParams($_GET, $this->configurationRecherche);

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = ($page !== false && $page > 0) ? $page : 1;

        $limite = 10;
        $total = $this->productModel->countFiltered($params);
        $nombrePages = (int) ceil($total / $limite);
        $page = $nombrePages > 0 ? min($page, $nombrePages) : 1;

        $produits = $this->productModel->getFiltered(
            $params,
            $limite,
            ($page - 1) * $limite
        );

        \Flight::render('products/index', [
            'produits' => $produits,
            'page' => $page,
            'totalPages' => $nombrePages,
            'totalProduits' => $total,
            'params' => $params,
            'configuration' => $this->configurationRecherche,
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
public function create(): void
{
    $categories = $this->productModel->getCategories();

    Flight::render('products/create', [
        'categories' => $categories,
        'csrf' => Csrf::token(),
        'valeurs' => [],
        'erreurs' => []
    ]);
}
private function validerDonnees(array $post, ?int $id = null): array
{
    $donnees = [
        'reference' => trim($post['reference'] ?? ''),
        'nom' => trim($post['nom'] ?? ''),
        'categorie_id' => $post['categorie_id'] ?? '',
        'marque' => trim($post['marque'] ?? ''),
        'modele' => trim($post['modele'] ?? ''),
        'description' => trim($post['description'] ?? ''),
        'matiere' => trim($post['matiere'] ?? ''),
        'couleur' => trim($post['couleur'] ?? ''),
        'taille' => trim($post['taille'] ?? ''),
        'genre' => $post['genre'] ?? '',
        'prix_achat' => $post['prix_achat'] ?? '',
        'prix_vente' => $post['prix_vente'] ?? '',
        'stock' => $post['stock'] ?? '',
    ];

    $erreurs = [];

    if ($donnees['reference'] === '') {
        $erreurs[] = 'La référence est obligatoire.';
    } elseif ($this->productModel->referenceExiste($donnees['reference'], $id)) {
        $erreurs[] = 'Cette référence existe déjà.';
    }

    if ($donnees['nom'] === '') {
        $erreurs[] = 'Le nom du produit est obligatoire.';
    }

    $categorieId = filter_var(
        $donnees['categorie_id'],
        FILTER_VALIDATE_INT
    );

    if ($categorieId === false || $categorieId <= 0 ||
        !$this->productModel->categorieExiste($categorieId)) {
        $erreurs[] = 'Veuillez sélectionner une catégorie valide.';
    }

    foreach (['prix_achat', 'prix_vente', 'stock'] as $champ) {
        $valeur = filter_var($donnees[$champ], FILTER_VALIDATE_INT);

        if ($valeur === false || $valeur < 0) {
            $erreurs[] = "Le champ $champ doit être un entier positif ou nul.";
        } else {
            $donnees[$champ] = $valeur;
        }
    }

    $genresAutorises = ['homme', 'femme', 'unisexe', 'enfant'];

    if ($donnees['genre'] !== '' &&
        !in_array($donnees['genre'], $genresAutorises, true)) {
        $erreurs[] = 'Le genre sélectionné est invalide.';
    }

    // Conversion des champs facultatifs vides en NULL.
    foreach (['marque', 'modele', 'description', 'matiere', 'couleur', 'taille', 'genre'] as $champ) {
        if ($donnees[$champ] === '') {
            $donnees[$champ] = null;
        }
    }

    if ($categorieId !== false && $categorieId > 0) {
        $donnees['categorie_id'] = $categorieId;
    }

    return [$donnees, $erreurs];
}
public function store(): void
{
    if (!Csrf::verifier($_POST['csrf'] ?? '')) {
        Flight::halt(403, 'Jeton CSRF invalide.');
        return;
    }

    [$donnees, $erreurs] = $this->validerDonnees($_POST);

    if (!empty($erreurs)) {
        Flight::render('products/create', [
            'categories' => $this->productModel->getCategories(),
            'csrf' => Csrf::token(),
            'valeurs' => $_POST,
            'erreurs' => $erreurs
        ]);
        return;
    }

    $this->productModel->create($donnees);

    Flight::redirect('/products');
}
public function edit(string $id): void
{
    $id = (int) $id;

    $produit = $this->productModel->getById($id);

    if (!$produit) {
        Flight::response()->status(404);

        Flight::render('errors/404', [
            'titre' => 'Produit introuvable',
            'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
            'urlRetour' => '/products',
            'texteRetour' => 'Retour au catalogue'
        ]);

        return;
    }

    Flight::render('products/create', [
        'categories' => $this->productModel->getCategories(),
        'csrf' => Csrf::token(),
        'valeurs' => $produit,
        'erreurs' => [],
        'action' => "/products/$id/update",
        'titre' => 'Modifier un produit'
    ]);
}
public function update(string $id): void
{
    $id = (int) $id;

    if (!Csrf::verifier($_POST['csrf'] ?? '')) {
        Flight::halt(403, 'Jeton CSRF invalide.');
        return;
    }

    $produit = $this->productModel->getById($id);

    if (!$produit) {
        Flight::response()->status(404);

        Flight::render('errors/404', [
            'titre' => 'Produit introuvable',
            'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
            'urlRetour' => '/products',
            'texteRetour' => 'Retour au catalogue'
        ]);

        return;
    }

    [$donnees, $erreurs] = $this->validerDonnees($_POST, $id);

    if (!empty($erreurs)) {
        Flight::render('products/create', [
            'categories' => $this->productModel->getCategories(),
            'csrf' => Csrf::token(),
            'valeurs' => $_POST,
            'erreurs' => $erreurs,
            'action' => "/products/$id/update",
            'titre' => 'Modifier un produit'
        ]);
        return;
    }

    $this->productModel->update($id, $donnees);

    Flight::redirect("/products/$id");
}
}
