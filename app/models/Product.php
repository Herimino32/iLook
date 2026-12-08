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
/**
 * Récupérer toutes les catégories.
 */
public function getCategories(): array
{
    $sql = "
        SELECT id, nom, type
        FROM categories
        ORDER BY nom ASC
    ";

    return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Enregistrer un nouveau produit.
 */
public function create(array $donnees): int
{
    $sql = "
        INSERT INTO produits (
            categorie_id,
            reference,
            nom,
            marque,
            modele,
            description,
            matiere,
            couleur,
            taille,
            genre,
            prix_achat,
            prix_vente,
            stock,
            photo
        ) VALUES (
            :categorie_id,
            :reference,
            :nom,
            :marque,
            :modele,
            :description,
            :matiere,
            :couleur,
            :taille,
            :genre,
            :prix_achat,
            :prix_vente,
            :stock,
            :photo
        )
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($donnees);

    return (int) $this->db->lastInsertId();
}
public function referenceExiste(string $reference, ?int $id = null): bool
{
    $sql = "
        SELECT COUNT(*)
        FROM produits
        WHERE reference = :reference
    ";

    if ($id !== null) {
        $sql .= " AND id != :id";
    }

    $stmt = $this->db->prepare($sql);

    $parametres = ['reference' => $reference];

    if ($id !== null) {
        $parametres['id'] = $id;
    }

    $stmt->execute($parametres);

    return (int) $stmt->fetchColumn() > 0;
}
public function categorieExiste(int $categorieId): bool
{
    $stmt = $this->db->prepare(
        "SELECT COUNT(*) FROM categories WHERE id = :id"
    );

    $stmt->execute(['id' => $categorieId]);

    return (int) $stmt->fetchColumn() > 0;
}
public function update(int $id, array $donnees): bool
{
    $sql = "
        UPDATE produits SET
            categorie_id = :categorie_id,
            reference = :reference,
            nom = :nom,
            marque = :marque,
            modele = :modele,
            description = :description,
            matiere = :matiere,
            couleur = :couleur,
            taille = :taille,
            genre = :genre,
            prix_achat = :prix_achat,
            prix_vente = :prix_vente,
            stock = :stock
        WHERE id = :id
        AND date_suppression IS NULL
    ";

    $donnees['id'] = $id;

    $stmt = $this->db->prepare($sql);

    return $stmt->execute($donnees);
}
}
