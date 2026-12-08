<?php
namespace app\models;
use PDO;
class Client
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    
    public function getAll(): array
    {
        $sql = "
            SELECT
                id,
                prenom,
                nom_famille,
                telephone,
                email,
                adresse,
                date_naissance,
                date_creation
            FROM clients
            ORDER BY id DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer un client par son identifiant.
     */
    public function getById(int $id): array|false
    {
        $sql = "
            SELECT
                id,
                prenom,
                nom_famille,
                telephone,
                email,
                adresse,
                date_naissance,
                notes,
                utilisateur_id,
                date_creation
            FROM clients
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


/**
 * Vérifier qu'un utilisateur existe et qu'il n'est pas
 * déjà associé à un client.
 */
public function isUtilisateurDisponible(int $utilisateurId): bool
{
    $sql = "
        SELECT id
        FROM utilisateurs
        WHERE id = :id
        AND id NOT IN (
            SELECT utilisateur_id FROM clients
        )
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $utilisateurId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

/**
 * Enregistrer un nouveau client.
 */
public function create(array $donnees): int
{
    $sql = "
        INSERT INTO clients (
            prenom,
            nom_famille,
            telephone,
            email,
            adresse,
            date_naissance,
            notes,
            utilisateur_id
        ) VALUES (
            :prenom,
            :nom_famille,
            :telephone,
            :email,
            :adresse,
            :date_naissance,
            :notes,
            :utilisateur_id
        )
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($donnees);

    return (int) $this->db->lastInsertId();
}

}
