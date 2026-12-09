<?php
namespace app\helpers;

use app\attributes\{Recherche, Triable, Filtre};

class ConfigRecherche
{
    private static array $cache = [];

    public static function depuis(string $classe): array
    {
        if (isset(self::$cache[$classe])) {
            return self::$cache[$classe];
        }

        $ref = new \ReflectionClass($classe);

        $attrRecherche = $ref->getAttributes(Recherche::class)[0]
            ?? throw new \LogicException("$classe n'a pas d'attribut #[Recherche].");

        $r = $attrRecherche->newInstance();

        $config = [
            'url' => $r->url,
            'placeholder' => $r->placeholder,
            'tri_defaut' => $r->triDefaut,
            'colonnes' => $r->colonnes,
            'tri' => [],
            'filtres' => [],
        ];

        foreach ($ref->getAttributes(Triable::class) as $a) {
            $t = $a->newInstance();
            $config['tri'][$t->cle] = ['libelle' => $t->libelle, 'colonne' => $t->colonne];
        }

        foreach ($ref->getAttributes(Filtre::class) as $a) {
            $f = $a->newInstance();
            $config['filtres'][$f->nom] = [
                'libelle' => $f->libelle,
                'type' => $f->type,
                'options' => $f->options,
                'colonne' => $f->colonne,       // ← ajouté
                'operateur' => $f->operateur,
            ];
        }

        return self::$cache[$classe] = $config;
    }
}