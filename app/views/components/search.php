
<?php
$recherche = $params['recherche'] ?? '';
?>

<form method="GET" action="<?= htmlspecialchars($urlBase) ?>"
      class="mb-3">

    <div class="input-group">

        <input
            type="search"
            name="recherche"
            class="form-control"
            placeholder="<?= htmlspecialchars($placeholder ?? 'Rechercher...') ?>"
            value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i>
            Rechercher
        </button>

        <a href="<?= htmlspecialchars($urlBase) ?>"
           class="btn btn-outline-secondary">
            Réinitialiser
        </a>

    </div>

    <?php foreach ($params as $nom => $valeur): ?>
        <?php if ($nom === 'recherche' || $nom === 'filtres') continue; ?>
        <input type="hidden"
               name="<?= htmlspecialchars($nom) ?>"
               value="<?= htmlspecialchars((string) $valeur) ?>">
    <?php endforeach; ?>

    <?php foreach (($params['filtres'] ?? []) as $nom => $valeur): ?>
        <input type="hidden"
               name="<?= htmlspecialchars($nom) ?>"
               value="<?= htmlspecialchars((string) $valeur) ?>">
    <?php endforeach; ?>

</form>
