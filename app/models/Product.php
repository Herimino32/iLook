<?php

namespace app\models;

use PDO;

class Product
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Récupérer tous les produits avec leur catégorie.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                p.id,
                p.reference,
                p.nom,
                p.marque,
                p.modele,
                p.prix_vente,
                p.stock,
                p.photo,
                c.nom AS categorie
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            WHERE p.date_suppression IS NULL
            ORDER BY p.id DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
