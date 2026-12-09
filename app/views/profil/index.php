
<h1>Mon profil</h1>

<?php if (!empty($erreurs['csrf'])): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreurs['csrf']) ?>
    </div>
<?php endif; ?>

<form method="POST" action="/profil">
    <input type="hidden" name="csrf"
           value="<?= htmlspecialchars($csrf) ?>">

    <div class="mb-3">
        <label for="nom" class="form-label">Nom complet</label>
        <input
            type="text"
            id="nom"
            name="nom"
            class="form-control <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
            value="<?= htmlspecialchars($ancien['nom'] ?? '') ?>"
            maxlength="100"
            required
        >
        <?php if (isset($erreurs['nom'])): ?>
            <div class="invalid-feedback">
                <?= htmlspecialchars($erreurs['nom']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input
            type="email"
            id="email"
            name="email"
            class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
            value="<?= htmlspecialchars($ancien['email'] ?? '') ?>"
            maxlength="150"
            required
        >
        <?php if (isset($erreurs['email'])): ?>
            <div class="invalid-feedback">
                <?= htmlspecialchars($erreurs['email']) ?>
            </div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary">
        Enregistrer les modifications
    </button>
</form>

<hr>

<a href="/profil/mot-de-passe" class="btn btn-outline-secondary">
    Modifier mon mot de passe
</a>
