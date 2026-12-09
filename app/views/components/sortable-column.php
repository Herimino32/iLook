
<?php

use app\helpers\SearchHelper;

// Déterminer le nouvel ordre de tri
if (($params['tri'] ?? '') === $cleTri) {
    $nouvelOrdre = ($params['ordre'] ?? 'DESC') === 'ASC'
        ? 'DESC'
        : 'ASC';
} else {
    $nouvelOrdre = 'ASC';
}

// Conserver la recherche et les filtres
$parametresUrl = [
    'recherche' => $params['recherche'] ?? '',
    'tri' => $cleTri,
    'ordre' => strtolower($nouvelOrdre),
    ...($params['filtres'] ?? [])
];

// Revenir à la première page après un changement de tri
$urlTri = SearchHelper::buildUrl($urlBase, $parametresUrl);

// Déterminer l'icône
$estActif = ($params['tri'] ?? '') === $cleTri;

$icone = !$estActif
    ? 'bi-arrow-down-up'
    : ($nouvelOrdre === 'ASC'
        ? 'bi-sort-up'
        : 'bi-sort-down');
?>

<a href="<?= htmlspecialchars($urlTri, ENT_QUOTES, 'UTF-8') ?>"
   class="text-decoration-none text-dark d-inline-flex align-items-center gap-1">

    <?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?>

    <i class="bi <?= $icone ?>"></i>
</a>
