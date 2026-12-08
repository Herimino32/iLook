<?php

namespace app\helpers;

class SearchHelper
{
    /**
     * Récupère les paramètres de recherche, tri et filtrage.
     */
 
public static function getParams(array $get, array $configuration): array
{
    // Recherche textuelle
    $recherche = trim(
        is_string($get['recherche'] ?? null)
            ? $get['recherche']
            : ''
    );

    // Tri sécurisé
    $colonnesAutorisees = $configuration['tri'] ?? [];

    $tri = $get['tri'] ?? $configuration['tri_defaut'] ?? '';

    if (!is_string($tri) || !array_key_exists($tri, $colonnesAutorisees)) {
        $tri = $configuration['tri_defaut'] ?? '';
    }

    // Ordre du tri
    $ordre = strtolower(
        is_string($get['ordre'] ?? null) ? $get['ordre'] : 'desc'
    );

    $ordre = $ordre === 'asc' ? 'ASC' : 'DESC';

    // Filtres
    $filtresAutorises = $configuration['filtres'] ?? [];
    $filtres = [];

    foreach ($filtresAutorises as $nom => $regle) {
        $valeur = $get[$nom] ?? null;

        if (!is_string($valeur) || $valeur === '') {
            continue;
        }

        // Filtre avec valeurs prédéfinies
        if (is_array($regle)) {
            if (in_array($valeur, $regle, true)) {
                $filtres[$nom] = $valeur;
            }

            continue;
        }

        // Filtre de type date
        if ($regle === 'date') {
            $date = \DateTime::createFromFormat('!Y-m-d', $valeur);

            if ($date && $date->format('Y-m-d') === $valeur) {
                $filtres[$nom] = $valeur;
            }
        }
    }

    return [
        'recherche' => $recherche,
        'tri' => $tri,
        'ordre' => $ordre,
        'filtres' => $filtres
    ];
}

    /**
 * Génère une URL avec les paramètres de recherche et de filtrage.
 */
public static function buildUrl(string $url, array $params): string
{
    $params = array_filter(
        $params,
        fn($valeur) => $valeur !== null && $valeur !== ''
    );

    return $url . (empty($params) ? '' : '?' . http_build_query($params));
}
}
