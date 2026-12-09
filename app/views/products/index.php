
<?php
$role = $_SESSION['utilisateur']['role'] ?? '';
$estGestionnaire = $role === 'gestionnaire';
$estAdministrateur = $role === 'administrateur';
$afficherSupprimes = $afficherSupprimes ?? false;
?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><?= $afficherSupprimes ? 'Produits supprimés' : 'Catalogue des produits' ?></h2>
            <p class="text-muted mb-0">
                Consultez les produits disponibles dans notre catalogue.
            </p>
        </div>
        <?php if ($estGestionnaire && !$afficherSupprimes): ?>
            <a href="/products/create" class="btn btn-primary">
                Ajouter un produit
            </a>
        <?php endif; ?>
    </div>
    <?php if ($estAdministrateur): ?>
        <p><a href="<?= $afficherSupprimes ? '/products' : '/products/supprimes' ?>"><?= $afficherSupprimes ? 'Retour au catalogue actif' : 'Voir les produits supprimés' ?></a></p>
    <?php endif; ?>

    <?php
    $urlBase = $configuration['url'];
    $placeholder = $configuration['placeholder'];
    require __DIR__ . '/../components/search.php';
    ?>

    <?php require __DIR__ . '/../components/filter.php'; ?>

    <?php if (empty($produits)): ?>

        <div class="alert alert-info">
            <?= $params['recherche'] !== '' || !empty($params['filtres'])
                ? 'Aucun produit ne correspond aux critères sélectionnés.'
                : ($afficherSupprimes ? 'Aucun produit supprimé.' : 'Aucun produit n\'est disponible pour le moment.') ?>
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th>
                            <?php
                            $libelle = 'Référence';
                            $cleTri = 'reference';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>
                            <?php
                            $libelle = 'Produit';
                            $cleTri = 'nom';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>
                            <?php
                            $libelle = 'Catégorie';
                            $cleTri = 'categorie';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>
                            <?php
                            $libelle = 'Prix de vente';
                            $cleTri = 'prix';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>
                            <?php
                            $libelle = 'Stock';
                            $cleTri = 'stock';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($produit['reference']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($produit['nom']) ?>
                                </strong>

                                <?php if (!empty($produit['marque'])): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($produit['marque']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($produit['categorie']) ?>
                            </td>

                            <td>
                                <?= number_format((int) $produit['prix_vente'], 0, ',', ' ') ?>
                                Ar
                            </td>

                            <td>
                                <?php if ((int) $produit['stock'] > 0): ?>
                                    <span class="badge bg-success">
                                        <?= (int) $produit['stock'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger">
                                        Rupture de stock
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!$afficherSupprimes): ?>
                                    <a href="/products/<?= (int) $produit['id'] ?>" class="btn btn-sm btn-outline-primary">Détails</a>
                                    <?php if ($estGestionnaire): ?>
                                        <a href="/products/<?= (int) $produit['id'] ?>/edit" class="btn btn-warning">Modifier le produit</a>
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
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>
        <?php include __DIR__ . '/../components/form_submit_guard.php'; ?>

        <?php require __DIR__ . '/../components/pagination.php'; ?>

        <p class="text-center">
            Page <?= (int) $page ?> sur <?= (int) $totalPages ?>
            — <?= (int) $totalProduits ?> produit(s)
        </p>

    <?php endif; ?>

</div>
