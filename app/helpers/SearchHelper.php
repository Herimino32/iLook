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
            is_string($get['recherche'] ?? null) ? $get['recherche'] : ''
        );

        // Tri sécurisé (liste blanche = clés de la config)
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
        $filtres = [];

        foreach (($configuration['filtres'] ?? []) as $nom => $regle) {
            $valeur = $get[$nom] ?? null;

            if (!is_string($valeur) || $valeur === '') {
                continue;
            }

            $type = $regle['type'] ?? '';

            if ($type === 'select') {
                if (array_key_exists($valeur, $regle['options'] ?? [])) {
                    $filtres[$nom] = $valeur;
                }
            } elseif ($type === 'date') {
                $date = \DateTime::createFromFormat('!Y-m-d', $valeur);

                if ($date && $date->format('Y-m-d') === $valeur) {
                    $filtres[$nom] = $valeur;
                }
            }
        }

        return [
            'recherche' => $recherche,
            'tri'       => $tri,
            'ordre'     => $ordre,
            'filtres'   => $filtres,
        ];
    }

    /**
     * Génère une URL avec les paramètres non vides.
     */
    public static function buildUrl(string $url, array $params): string
    {
        $params = array_filter(
            $params,
            fn($valeur) => $valeur !== null && $valeur !== ''
        );

        return $url . (empty($params) ? '' : '?' . http_build_query($params));
    }

    /**
     * URL de la liste : état courant (recherche, tri, filtres) + modifications.
     * Ex. : urlListe($config, $params, ['page' => 3])
     */
    public static function urlListe(array $config, array $params, array $surcharge = []): string
    {
        return self::buildUrl($config['url'], array_merge([
            'recherche' => $params['recherche'],
            'tri'       => $params['tri'],
            'ordre'     => strtolower($params['ordre']),
        ], $params['filtres'], $surcharge));
    }

    /**
     * Lien de tri : inverse l'ordre si la colonne est déjà active,
     * et revient en page 1 (aucun paramètre "page" dans l'URL).
     */
    public static function urlTri(array $config, array $params, string $colonne): string
    {
        $inverse = ($params['tri'] === $colonne && $params['ordre'] === 'ASC')
            ? 'desc'
            : 'asc';

        return self::urlListe($config, $params, [
            'tri'   => $colonne,
            'ordre' => $inverse,
        ]);
    }

    /**
     * Construit la clause WHERE et ses paramètres liés.
     * @return array{0: string, 1: array<string, string>}
     */
    public static function construireWhere(
        array $config,
        array $params,
        string $conditionInitiale = ''
    ): array
    {
        $conditions = $conditionInitiale === '' ? [] : [$conditionInitiale];
        $liaisons   = [];

        // Recherche textuelle : OR sur toutes les colonnes déclarées
        if ($params['recherche'] !== '' && !empty($config['colonnes'])) {
            $morceaux = [];
            $terme = '%' . addcslashes($params['recherche'], '%_\\') . '%';

            foreach ($config['colonnes'] as $i => $colonne) {
                $morceaux[] = "$colonne LIKE :recherche_$i";
                $liaisons[":recherche_$i"] = $terme;
            }
            $conditions[] = '(' . implode(' OR ', $morceaux) . ')';
        }

        // Filtres
        $operateursOk = ['=', '>=', '<=', '>', '<'];

        foreach ($params['filtres'] as $nom => $valeur) {
            $f = $config['filtres'][$nom] ?? null;

            if ($f === null || empty($f['colonne'])) {
                continue;
            }

            $op  = in_array($f['operateur'] ?? '=', $operateursOk, true) ? $f['operateur'] : '=';
            $col = ($f['type'] === 'date') ? "DATE({$f['colonne']})" : $f['colonne'];

            $conditions[] = "$col $op :filtre_$nom";
            $liaisons[":filtre_$nom"] = $valeur;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $liaisons];
    }
}