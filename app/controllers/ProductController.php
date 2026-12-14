<?php

namespace app\controllers;

use app\models\Product;
use flight\Engine;
use Flight;
use app\utils\Csrf;
use app\utils\JournalAudit;
use app\utils\Vue;
use app\utils\Acces;
use app\helpers\ConfigRecherche;
use app\helpers\SearchHelper;
use PDOException;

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
        $this->afficherCatalogue(false);
    }

    public function supprimes(): void
    {
        if (!Acces::aRole('administrateur')) {
            Acces::refuser();
            return;
        }
        $this->afficherCatalogue(true);
    }

    private function afficherCatalogue(bool $supprimes): void
    {
        $configuration = $this->configurationRecherche;
        $configuration['url'] = $supprimes ? '/products/supprimes' : '/products';
        $optionsCategories = [];
        foreach ($this->productModel->getCategories() as $categorie) {
            $optionsCategories[(string) $categorie['id']] = $categorie['nom'];
        }
        $configuration['filtres']['categorie_id']['options'] = $optionsCategories;

        $params = SearchHelper::getParams($_GET, $configuration);

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = ($page !== false && $page > 0) ? $page : 1;

        $limite = 10;
        $total = $this->productModel->countFiltered($params, $supprimes);
        $nombrePages = (int) ceil($total / $limite);
        $page = $nombrePages > 0 ? min($page, $nombrePages) : 1;

        $produits = $this->productModel->getFiltered(
            $params,
            $limite,
            ($page - 1) * $limite,
            $supprimes
        );

        Vue::rendre('products/index', [
            'produits' => $produits,
            'page' => $page,
            'totalPages' => $nombrePages,
            'totalProduits' => $total,
            'params' => $params,
            'configuration' => $configuration,
            'csrf' => Csrf::token(),
            'afficherSupprimes' => $supprimes,
        ]);
    }

    public function delete(string $id): void
    {
        if (!Csrf::verifier($_POST['csrf'] ?? null)) {
            Flight::halt(403, 'Jeton CSRF invalide.');
            return;
        }
        if (!Acces::aRole('gestionnaire')) {
            Acces::refuser();
            return;
        }
        if ((int) $id <= 0 || !$this->productModel->softDelete((int) $id)) {
            $this->produitIntrouvable();
            return;
        }
        JournalAudit::enregistrer('SUPPRESSION_LOGIQUE','Produit',(int)$id,(int)(Acces::utilisateur()['id']??0));
        $_SESSION['flash'] = 'Le produit a été déplacé dans les éléments supprimés.';
        Flight::redirect('/products');
    }

    public function forceDelete(string $id): void
    {
        if (!Csrf::verifier($_POST['csrf'] ?? null)) {
            Flight::halt(403, 'Jeton CSRF invalide.');
            return;
        }
        if (!Acces::aRole('administrateur')) {
            Acces::refuser();
            return;
        }

        try {
            if (!$this->productModel->forceDelete((int) $id)) {
                $this->produitIntrouvable();
                return;
            }
        } catch (PDOException) {
            Flight::halt(409, 'Suppression impossible : ce produit est utilisé dans un devis ou une commande.');
            return;
        }
        JournalAudit::enregistrer('SUPPRESSION_DEFINITIVE','Produit',(int)$id,(int)(Acces::utilisateur()['id']??0));
        $_SESSION['flash'] = 'Le produit a été supprimé définitivement.';
        Flight::redirect('/products/supprimes');
    }

    private function produitIntrouvable(): void
    {
        Flight::response()->status(404);
        Vue::rendre('errors/404', [
            'titre' => 'Produit introuvable',
            'message' => 'Le produit recherché n’existe pas ou a déjà été supprimé.',
            'urlRetour' => '/products',
            'texteRetour' => 'Retour au catalogue',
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
      Vue::rendre('errors/404', [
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
       Vue::rendre('errors/404', [
    'titre' => 'Produit introuvable',
    'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/products',
    'texteRetour' => 'Retour au catalogue'
]);
        return;
    }

    Vue::rendre('products/show', [
        'produit' => $produit,
        'csrf' => Csrf::token(),
    ]);
}
public function create(): void
{
    $categories = $this->productModel->getCategories();

    Vue::rendre('products/create', [
        'categories' => $categories,
        'csrf' => Csrf::token(),
        'valeurs' => [],
        'erreurs' => []
    ]);
}
private function validerDonnees(array $post, ?int $id = null): array
{
    $texte = static function (string $champ) use ($post): string {
        $valeur = $post[$champ] ?? '';
        return is_scalar($valeur) ? trim((string) $valeur) : '';
    };
    $donnees = [
        'reference' => $texte('reference'),
        'nom' => $texte('nom'),
        'categorie_id' => $texte('categorie_id'),
        'marque' => $texte('marque'),
        'modele' => $texte('modele'),
        'description' => $texte('description'),
        'matiere' => $texte('matiere'),
        'couleur' => $texte('couleur'),
        'taille' => $texte('taille'),
        'genre' => $texte('genre'),
        'prix_achat' => $texte('prix_achat'),
        'prix_vente' => $texte('prix_vente'),
        'stock' => $texte('stock'),
    ];

    $erreurs = [];

    if ($donnees['reference'] === '') {
        $erreurs['reference'] = 'La référence est obligatoire.';
    } elseif ($this->productModel->referenceExiste($donnees['reference'], $id)) {
        $erreurs['reference'] = 'Cette référence existe déjà.';
    }

    if ($donnees['nom'] === '') {
        $erreurs['nom'] = 'Le nom du produit est obligatoire.';
    }

    $categorieId = filter_var(
        $donnees['categorie_id'],
        FILTER_VALIDATE_INT
    );

    if ($categorieId === false || $categorieId <= 0 ||
        !$this->productModel->categorieExiste($categorieId)) {
        $erreurs['categorie_id'] = 'Veuillez sélectionner une catégorie valide.';
    }

    foreach (['prix_achat', 'prix_vente', 'stock'] as $champ) {
        $valeur = filter_var($donnees[$champ], FILTER_VALIDATE_INT);

        if ($valeur === false || $valeur < 0) {
            $erreurs[$champ] = 'Ce champ doit être un entier positif ou nul.';
        } else {
            $donnees[$champ] = $valeur;
        }
    }

    $genresAutorises = ['homme', 'femme', 'unisexe', 'enfant'];

    if ($donnees['genre'] !== '' &&
        !in_array($donnees['genre'], $genresAutorises, true)) {
        $erreurs['genre'] = 'Le genre sélectionné est invalide.';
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
        Vue::rendre('products/create', [
            'categories' => $this->productModel->getCategories(),
            'csrf' => Csrf::token(),
            'valeurs' => $donnees,
            'erreurs' => $erreurs
        ]);
        return;
    }

    $this->productModel->create($donnees);

    $_SESSION['flash'] = 'Le produit a été créé.';
    Flight::redirect('/products');
}
public function edit(string $id): void
{
    $id = (int) $id;

    $produit = $this->productModel->getById($id);

    if (!$produit) {
        Flight::response()->status(404);

        Vue::rendre('errors/404', [
            'titre' => 'Produit introuvable',
            'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
            'urlRetour' => '/products',
            'texteRetour' => 'Retour au catalogue'
        ]);

        return;
    }

    Vue::rendre('products/create', [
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

        Vue::rendre('errors/404', [
            'titre' => 'Produit introuvable',
            'message' => 'Le produit recherché n’existe pas ou a été supprimé.',
            'urlRetour' => '/products',
            'texteRetour' => 'Retour au catalogue'
        ]);

        return;
    }

    [$donnees, $erreurs] = $this->validerDonnees($_POST, $id);

    if (!empty($erreurs)) {
        Vue::rendre('products/create', [
            'categories' => $this->productModel->getCategories(),
            'csrf' => Csrf::token(),
            'valeurs' => $donnees,
            'erreurs' => $erreurs,
            'action' => "/products/$id/update",
            'titre' => 'Modifier un produit'
        ]);
        return;
    }

    $this->productModel->update($id, $donnees);

    $_SESSION['flash'] = 'Le produit a été modifié.';
    Flight::redirect("/products/$id");
}
}
