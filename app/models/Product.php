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


/**
 * Récupérer un produit par son identifiant avec sa catégorie.
 */
public function getById(int $id): array|false
{
    $sql = "
        SELECT
            p.id,
            p.reference,
            p.nom,
            p.marque,
            p.modele,
            p.description,
            p.matiere,
            p.couleur,
            p.taille,
            p.genre,
            p.prix_achat,
            p.prix_vente,
            p.stock,
            p.photo,
            p.date_creation,
            c.nom AS categorie,
            c.type AS categorie_type
        FROM produits p
        INNER JOIN categories c ON c.id = p.categorie_id
        WHERE p.id = :id
        AND p.date_suppression IS NULL
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

}
