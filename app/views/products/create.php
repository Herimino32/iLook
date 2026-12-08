<?php
$valeurs = $valeurs ?? [];
$erreurs = $erreurs ?? [];
$categories = $categories ?? [];

$champ = function (string $nom) use ($valeurs): string {
    return htmlspecialchars((string) ($valeurs[$nom] ?? ''), ENT_QUOTES, 'UTF-8');
};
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
                            value="<?= $champ('reference') ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="nom" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="nom" name="nom" value="<?= $champ('nom') ?>"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label for="categorie_id" class="form-label">Catégorie *</label>
                        <select class="form-select" id="categorie_id" name="categorie_id" required>
                            <option value="">Choisir une catégorie</option>

                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?= (int) $categorie['id'] ?>" <?= (string) ($valeurs['categorie_id'] ?? '') === (string) $categorie['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                        <select class="form-select" id="genre" name="genre">
                            <option value="">Non spécifié</option>
                            <?php foreach (['homme', 'femme', 'unisexe', 'enfant'] as $genre): ?>
                                <option value="<?= $genre ?>" <?= ($valeurs['genre'] ?? '') === $genre ? 'selected' : '' ?>>
                                    <?= ucfirst($genre) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                            value="<?= $champ('prix_achat') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="prix_vente" class="form-label">Prix de vente (Ar) *</label>
                        <input type="number" min="0" step="1" class="form-control" id="prix_vente" name="prix_vente"
                            value="<?= $champ('prix_vente') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="stock" class="form-label">Quantité en stock *</label>
                        <input type="number" min="0" step="1" class="form-control" id="stock" name="stock"
                            value="<?= $champ('stock') ?>" required>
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