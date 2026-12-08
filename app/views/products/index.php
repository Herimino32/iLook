
<?php
$estGestionnaire = isset($_SESSION['utilisateur']['role'])
    && $_SESSION['utilisateur']['role'] === 'gestionnaire';
?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Catalogue des produits</h2>
            <p class="text-muted mb-0">
                Consultez les produits disponibles dans notre catalogue.
            </p>
        </div>
        <?php
$urlBase = '/clients';
$placeholder = 'Nom, prénom, téléphone ou email...';

require __DIR__ . '/../components/search.php';
?>
<?php

$configurationFiltres = [
    'date_debut' => [
        'libelle' => 'Date de début',
        'type' => 'date'
    ],
    'date_fin' => [
        'libelle' => 'Date de fin',
        'type' => 'date'
    ]
];

require __DIR__ . '/../components/filter.php';
?>

        <?php if ($estGestionnaire): ?>
            <a href="/products/create" class="btn btn-primary">
                Ajouter un produit
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($produits)): ?>

        <div class="alert alert-info">
            Aucun produit n'est disponible pour le moment.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Prix de vente</th>
                        <th>Stock</th>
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
                                <a
                                    href="/products/<?= (int) $produit['id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    Détails
                                </a>
                                <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'gestionnaire'): ?>
    <a href="/products/<?= (int) $produit['id'] ?>/edit"
       class="btn btn-warning">
        Modifier le produit
    </a>
<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php endif; ?>

</div>
