
<h1>Modifier mon mot de passe</h1>

<?php if (!empty($erreurs['csrf'])): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreurs['csrf']) ?>
    </div>
<?php endif; ?>

<form method="POST" action="/profil/mot-de-passe">
    <input
        type="hidden"
        name="csrf"
        value="<?= htmlspecialchars($csrf) ?>"
    >

    <div class="mb-3">
        <label for="ancien_mot_de_passe" class="form-label">
            Ancien mot de passe
        </label>
        <input
            type="password"
            id="ancien_mot_de_passe"
            name="ancien_mot_de_passe"
            class="form-control <?= isset($erreurs['ancien_mot_de_passe']) ? 'is-invalid' : '' ?>"
            autocomplete="current-password"
            required
        >
        <?php if (isset($erreurs['ancien_mot_de_passe'])): ?>
            <div class="invalid-feedback">
                <?= htmlspecialchars($erreurs['ancien_mot_de_passe']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="nouveau_mot_de_passe" class="form-label">
            Nouveau mot de passe
        </label>
        <input
            type="password"
            id="nouveau_mot_de_passe"
            name="nouveau_mot_de_passe"
            class="form-control <?= isset($erreurs['nouveau_mot_de_passe']) ? 'is-invalid' : '' ?>"
            minlength="8"
            maxlength="72"
            autocomplete="new-password"
            required
        >
        <?php if (isset($erreurs['nouveau_mot_de_passe'])): ?>
            <div class="invalid-feedback">
                <?= htmlspecialchars($erreurs['nouveau_mot_de_passe']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="confirmation" class="form-label">
            Confirmer le nouveau mot de passe
        </label>
        <input
            type="password"
            id="confirmation"
            name="confirmation"
            class="form-control <?= isset($erreurs['confirmation']) ? 'is-invalid' : '' ?>"
            minlength="8"
            maxlength="72"
            autocomplete="new-password"
            required
        >
        <?php if (isset($erreurs['confirmation'])): ?>
            <div class="invalid-feedback">
                <?= htmlspecialchars($erreurs['confirmation']) ?>
            </div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary">
        Modifier le mot de passe
    </button>

    <a href="/profil" class="btn btn-outline-secondary">
        Annuler
    </a>
</form>
