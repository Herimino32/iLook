<?php
$valeurs = $valeurs ?? [];
$erreurs = $erreurs ?? [];
$categories = $categories ?? [];

$champ = function (string $nom) use ($valeurs): string {
    $valeur = $valeurs[$nom] ?? '';
    return htmlspecialchars(is_scalar($valeur) ? (string) $valeur : '', ENT_QUOTES, 'UTF-8');
};
$erreurPour = static function (string $nom) use ($erreurs): string {
    return isset($erreurs[$nom]) && is_string($erreurs[$nom]) ? $erreurs[$nom] : '';
};
$valeurCategorie = isset($valeurs['categorie_id']) && is_scalar($valeurs['categorie_id'])
    ? (string) $valeurs['categorie_id']
    : '';
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><?= htmlspecialchars($titre ?? 'Ajouter un produit', ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-muted mb-0">
                Renseignez les informations du nouveau produit.
            </p>
        </div>

        <a href="/products" class="btn btn-outline-secondary">
            Retour au catalogue
        </a>
    </div>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= htmlspecialchars($action ?? '/products', ENT_QUOTES, 'UTF-8') ?>" method="POST">

        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="card mb-4">
            <div class="card-header">
                Informations générales
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="reference" class="form-label">Référence *</label>
                        <input type="text" class="form-control" id="reference" name="reference"
                            value="<?= $champ('reference') ?>" required <?= $erreurPour('reference') !== '' ? 'aria-invalid="true" aria-describedby="erreur-reference"' : '' ?>>
                        <?php if ($erreurPour('reference') !== ''): ?><div id="erreur-reference" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('reference'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="nom" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="nom" name="nom" value="<?= $champ('nom') ?>"
                            required <?= $erreurPour('nom') !== '' ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                        <?php if ($erreurPour('nom') !== ''): ?><div id="erreur-nom" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('nom'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="categorie_id" class="form-label">Catégorie *</label>
                        <select class="form-select" id="categorie_id" name="categorie_id" required <?= $erreurPour('categorie_id') !== '' ? 'aria-invalid="true" aria-describedby="erreur-categorie_id"' : '' ?>>
                            <option value="">Choisir une catégorie</option>

                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?= (int) $categorie['id'] ?>" <?= $valeurCategorie === (string) $categorie['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($erreurPour('categorie_id') !== ''): ?><div id="erreur-categorie_id" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('categorie_id'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="marque" class="form-label">Marque</label>
                        <input type="text" class="form-control" id="marque" name="marque"
                            value="<?= $champ('marque') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="modele" class="form-label">Modèle</label>
                        <input type="text" class="form-control" id="modele" name="modele"
                            value="<?= $champ('modele') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="genre" class="form-label">Genre</label>
                        <select class="form-select" id="genre" name="genre" <?= $erreurPour('genre') !== '' ? 'aria-invalid="true" aria-describedby="erreur-genre"' : '' ?>>
                            <option value="">Non spécifié</option>
                            <?php foreach (['homme', 'femme', 'unisexe', 'enfant'] as $genre): ?>
                                <option value="<?= $genre ?>" <?= $champ('genre') === $genre ? 'selected' : '' ?>>
                                    <?= ucfirst($genre) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($erreurPour('genre') !== ''): ?><div id="erreur-genre" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('genre'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description"
                            rows="3"><?= $champ('description') ?></textarea>
                    </div>

                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                Caractéristiques
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-4">
                        <label for="matiere" class="form-label">Matière</label>
                        <input type="text" class="form-control" id="matiere" name="matiere"
                            value="<?= $champ('matiere') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="couleur" class="form-label">Couleur</label>
                        <input type="text" class="form-control" id="couleur" name="couleur"
                            value="<?= $champ('couleur') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="taille" class="form-label">Taille</label>
                        <input type="text" class="form-control" id="taille" name="taille"
                            value="<?= $champ('taille') ?>">
                    </div>

                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                Prix et stock
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-4">
                        <label for="prix_achat" class="form-label">Prix d'achat (Ar) *</label>
                        <input type="number" min="0" step="1" class="form-control" id="prix_achat" name="prix_achat"
                            value="<?= $champ('prix_achat') ?>" required <?= $erreurPour('prix_achat') !== '' ? 'aria-invalid="true" aria-describedby="erreur-prix_achat"' : '' ?>>
                        <?php if ($erreurPour('prix_achat') !== ''): ?><div id="erreur-prix_achat" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('prix_achat'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label for="prix_vente" class="form-label">Prix de vente (Ar) *</label>
                        <input type="number" min="0" step="1" class="form-control" id="prix_vente" name="prix_vente"
                            value="<?= $champ('prix_vente') ?>" required <?= $erreurPour('prix_vente') !== '' ? 'aria-invalid="true" aria-describedby="erreur-prix_vente"' : '' ?>>
                        <?php if ($erreurPour('prix_vente') !== ''): ?><div id="erreur-prix_vente" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('prix_vente'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label for="stock" class="form-label">Quantité en stock *</label>
                        <input type="number" min="0" step="1" class="form-control" id="stock" name="stock"
                            value="<?= $champ('stock') ?>" required <?= $erreurPour('stock') !== '' ? 'aria-invalid="true" aria-describedby="erreur-stock"' : '' ?>>
                        <?php if ($erreurPour('stock') !== ''): ?><div id="erreur-stock" role="alert" class="field-error"><?= htmlspecialchars($erreurPour('stock'), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="/products" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary">
                <?= isset($action) ? 'Enregistrer les modifications' : 'Créer le produit' ?>
            </button>
        </div>

    </form>
</div>
<?php include __DIR__ . '/../components/form_submit_guard.php'; ?>