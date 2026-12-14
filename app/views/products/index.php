<?php
$role = $_SESSION['utilisateur']['role'] ?? '';
$estGestionnaire = $role === 'gestionnaire';
$estAdministrateur = $role === 'administrateur';
$afficherSupprimes = $afficherSupprimes ?? false;
$echapper = static fn($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
?>

<section class="catalogue">
    <div class="catalogue-entete">
        <div>
            <h1><?= $afficherSupprimes ? 'Produits supprimés' : 'Catalogue des produits' ?></h1>
            <p>Découvrez notre sélection de lunettes et d’accessoires optiques.</p>
        </div>
        <?php if ($estGestionnaire && !$afficherSupprimes): ?>
            <a href="/products/create" class="button">Ajouter un produit</a>
        <?php endif; ?>
    </div>

    <?php if ($estAdministrateur): ?>
        <p><a href="<?= $afficherSupprimes ? '/products' : '/products/supprimes' ?>"><?= $afficherSupprimes ? 'Retour au catalogue actif' : 'Voir les produits supprimés' ?></a></p>
    <?php endif; ?>

    <?php
    $urlBase = $configuration['url'];
    $placeholder = $configuration['placeholder'];
    require __DIR__ . '/../components/search.php';
    require __DIR__ . '/../components/filter.php';
    ?>

    <?php if (empty($produits)): ?>
        <p class="catalogue-vide" role="status">
            <?= $params['recherche'] !== '' || !empty($params['filtres'])
                ? 'Aucun produit ne correspond aux critères sélectionnés.'
                : ($afficherSupprimes ? 'Aucun produit supprimé.' : 'Aucun produit n’est disponible pour le moment.') ?>
        </p>
    <?php else: ?>
        <nav class="catalogue-tri" aria-label="Trier les produits">
            <span>Trier par :</span>
            <?php foreach (['reference' => 'Référence', 'nom' => 'Nom', 'categorie' => 'Catégorie', 'prix' => 'Prix', 'stock' => 'Stock'] as $cleTri => $libelle): ?>
                <?php require __DIR__ . '/../components/sortable-column.php'; ?>
            <?php endforeach; ?>
        </nav>

        <div class="grille-produits">
            <?php foreach ($produits as $produit): ?>
                <?php
                $photo = trim((string) ($produit['photo'] ?? ''));
                if ($photo === '') {
                    $photo = '/assets/images/produits/monture.svg';
                } elseif (!str_starts_with($photo, '/')) {
                    $photo = '/' . $photo;
                }
                ?>
                <article class="carte-produit">
                    <a class="carte-produit-image" href="/products/<?= (int) $produit['id'] ?>" aria-label="Voir <?= $echapper($produit['nom']) ?>">
                        <img src="<?= $echapper($photo) ?>" alt="<?= $echapper($produit['nom']) ?>" loading="lazy">
                    </a>
                    <div class="carte-produit-corps">
                        <p class="carte-produit-categorie"><?= $echapper($produit['categorie']) ?></p>
                        <h2><a href="/products/<?= (int) $produit['id'] ?>"><?= $echapper($produit['nom']) ?></a></h2>
                        <p class="carte-produit-marque"><?= $echapper($produit['marque'] ?: 'iLook') ?> · Réf. <?= $echapper($produit['reference']) ?></p>
                        <p class="carte-produit-prix"><?= number_format((int) $produit['prix_vente'], 0, ',', ' ') ?> Ar</p>
                        <p class="carte-produit-stock">
                            <?php if ((int) $produit['stock'] > 0): ?>
                                <span class="stock-disponible"><?= (int) $produit['stock'] ?> en stock</span>
                            <?php else: ?>
                                <span class="stock-rupture">Rupture de stock</span>
                            <?php endif; ?>
                        </p>
                        <div class="carte-produit-actions">
                            <?php if (!$afficherSupprimes): ?>
                                <a class="button" href="/products/<?= (int) $produit['id'] ?>">Voir le produit</a>
								<?php if ($role === 'client' && (int) $produit['stock'] > 0): ?>
									<form method="post" action="/commandes/panier/ajouter">
										<input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
										<input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
										<label class="visuellement-cache" for="ajout-<?= (int) $produit['id'] ?>">Quantité de <?= $echapper($produit['nom']) ?></label>
										<input id="ajout-<?= (int) $produit['id'] ?>" type="number" name="quantite" min="1" max="<?= (int) $produit['stock'] ?>" value="1">
										<button type="submit">Ajouter au panier</button>
									</form>
								<?php endif; ?>
                                <?php if ($estGestionnaire): ?>
                                    <a class="button button-secondaire" href="/products/<?= (int) $produit['id'] ?>/edit">Modifier</a>
                                    <?php
                                    $action = '/products/' . (int) $produit['id'] . '/delete';
                                    $message = 'Supprimer ce produit du catalogue ? Il restera conservé dans les devis et commandes existants.';
                                    $libelle = 'Supprimer';
                                    require __DIR__ . '/../components/delete_form.php';
                                    ?>
                                <?php endif; ?>
                            <?php elseif ($estAdministrateur): ?>
                                <?php
                                $action = '/products/' . (int) $produit['id'] . '/force-delete';
                                $message = 'Supprimer définitivement ce produit ? Cette action est irréversible.';
                                $libelle = 'Supprimer définitivement';
                                require __DIR__ . '/../components/delete_form.php';
                                ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php include __DIR__ . '/../components/form_submit_guard.php'; ?>
        <?php require __DIR__ . '/../components/pagination.php'; ?>
        <p class="catalogue-compte">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> — <?= (int) $totalProduits ?> produit(s)</p>
    <?php endif; ?>
</section>
