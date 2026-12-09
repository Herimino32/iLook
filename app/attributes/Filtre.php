<?php
namespace app\attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Filtre
{
    public function __construct(
        public string $nom,
        public string $libelle,
        public string $type = 'text',   // text, date, select...
        public array $options = [],     // pour select
        public string $colonne = '',    // colonne SQL
        public string $operateur = '=',  // =, <, >, LIKE...
    ) {}
}