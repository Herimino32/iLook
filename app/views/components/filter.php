<?php
$urlBase              = $configuration['url'];
$configurationFiltres = $configuration['filtres'];
$filtresActuels       = $params['filtres'] ?? [];
?>




<form method="GET" action="<?= htmlspecialchars($urlBase) ?>" class="row g-3 mb-3">

    <input type="hidden" name="recherche" value="<?= htmlspecialchars($params['recherche'] ?? '') ?>">

    <input type="hidden" name="tri" value="<?= htmlspecialchars($params['tri'] ?? '') ?>">

    <input type="hidden" name="ordre" value="<?= htmlspecialchars(strtolower($params['ordre'] ?? 'desc')) ?>">

  

    <?php foreach ($configurationFiltres as $nom => $filtre): ?>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars($filtre['libelle']) ?></label>

            <?php if ($filtre['type'] === 'select'): ?>
                <select name="<?= htmlspecialchars($nom) ?>" class="form-select">
                    <option value="">Tous</option>
                    <?php foreach ($filtre['options'] as $valeur => $libelle): ?>
                        <option value="<?= htmlspecialchars((string) $valeur) ?>" <?= ($filtresActuels[$nom] ?? '') === (string) $valeur ? 'selected' : '' ?>>
                            <?= htmlspecialchars($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="<?= htmlspecialchars($filtre['type']) ?>" name="<?= htmlspecialchars($nom) ?>" class="form-control"
                    value="<?= htmlspecialchars($filtresActuels[$nom] ?? '') ?>">
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="col-12">
        <button type="submit" class="btn btn-primary">
            Filtrer
        </button>
    </div>

</form>