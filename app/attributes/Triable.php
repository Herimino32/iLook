<?php
namespace app\attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Triable
{
    public function __construct(
        public string $cle,       // valeur dans l'URL
        public string $libelle,   // texte de l'en-tête
        public string $colonne,   // colonne SQL
        
    ) {}
}