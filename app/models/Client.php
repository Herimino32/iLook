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
            WHERE id = :id AND deleted_at IS NULL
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
/**
 * Compter le nombre total de clients.
 */
public function countAll(): int
{
    $sql = "SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL";

    return (int) $this->db->query($sql)->fetchColumn();
}
/**
 * Modifier les informations d'un client.
 */
public function update(int $id, array $donnees): void
{
    $sql = "
        UPDATE clients SET
            prenom = :prenom,
            nom_famille = :nom_famille,
            telephone = :telephone,
            email = :email,
            adresse = :adresse,
            date_naissance = :date_naissance,
            notes = :notes
        WHERE id = :id
        AND deleted_at IS NULL
    ";

    $stmt = $this->db->prepare($sql);

    $donnees['id'] = $id;

    $stmt->execute($donnees);
}
/**
 * Récupérer les clients d'une page.
 */
public function getPaginated(int $limit, int $offset): array
{
    $sql = "
        SELECT
            id,
            prenom,
            nom_famille,
            telephone,
            email,
            date_creation
      FROM clients
      WHERE deleted_at IS NULL
      ORDER BY id DESC
      LIMIT :limite OFFSET :decalage
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Supprimer logiquement un client.
 */
public function delete(int $id): void
{
    $sql = "
        UPDATE clients
        SET deleted_at = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
        WHERE id = :id
        AND deleted_at IS NULL
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);
}

}
