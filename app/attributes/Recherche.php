<?php
namespace app\attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final class Recherche
{
    public function __construct(
        public string $url,
        public string $placeholder = 'Rechercher...',
        public string $triDefaut = '',
        public array $colonnes = []   // ← ajouté
    ) {}
}