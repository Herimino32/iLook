
<?php
$valeur = static function ($champ) use ($produit): string {
    return htmlspecialchars(
        (string) ($produit[$champ] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};
?>

<div class="container mt-4">

    <div class="mb-4">
        <a href="/products" class="btn btn-outline-secondary">
            &larr; Retour au catalogue
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <h2 class="card-title mb-3">
                <?= $valeur('nom') ?>
            </h2>

            <p class="text-muted">
                Référence : <?= $valeur('reference') ?>
            </p>

            <hr>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <strong>Catégorie :</strong>
                    <p><?= $valeur('categorie') ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Type de catégorie :</strong>
                    <p><?= $valeur('categorie_type') ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Marque :</strong>
                    <p><?= $valeur('marque') ?: 'Non renseignée' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Modèle :</strong>
                    <p><?= $valeur('modele') ?: 'Non renseigné' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Matière :</strong>
                    <p><?= $valeur('matiere') ?: 'Non renseignée' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Couleur :</strong>
                    <p><?= $valeur('couleur') ?: 'Non renseignée' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Taille :</strong>
                    <p><?= $valeur('taille') ?: 'Non renseignée' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Genre :</strong>
                    <p><?= $valeur('genre') ?: 'Non renseigné' ?></p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Prix de vente :</strong>
                    <p class="text-primary fw-bold">
                        <?= number_format((int) $produit['prix_vente'], 0, ',', ' ') ?> Ar
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Stock disponible :</strong>
                    <p>
                        <?php if ((int) $produit['stock'] > 0): ?>
                            <span class="badge bg-success">
                                <?= (int) $produit['stock'] ?> unité(s)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger">
                                Rupture de stock
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <hr>

            <strong>Description :</strong>
            <p>
                <?= nl2br($valeur('description')) ?: 'Aucune description.' ?>
            </p>

        </div>
    </div>

</div>
