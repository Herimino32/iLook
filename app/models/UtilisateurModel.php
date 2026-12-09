<?php
namespace app\models;

use PDO;
use Throwable;

class UtilisateurModel
{
	public function __construct(private PDO $db)
	{
	}

	public function emailExiste(string $email): bool
	{
		$requete = $this->db->prepare('SELECT 1 FROM utilisateurs WHERE email = :email LIMIT 1');
		$requete->execute(['email' => $email]);

		return $requete->fetchColumn() !== false;
	}

	public function trouverParEmail(string $email): array|false
	{
		$requete = $this->db->prepare(
			'SELECT id, nom, email, mot_de_passe_hash, role FROM utilisateurs WHERE email = :email LIMIT 1'
		);
		$requete->execute(['email' => $email]);

		$utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
		return $utilisateur === false ? false : $utilisateur;
	}

	public function trouverParId(int $id): array|false
	{
		$requete = $this->db->prepare(
			'SELECT id, nom, email, role FROM utilisateurs WHERE id = :id LIMIT 1'
		);
		$requete->execute(['id' => $id]);

		$utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
		return $utilisateur === false ? false : $utilisateur;
	}

	public function mettreAJourHash(int $id, string $hash): void
	{
		$requete = $this->db->prepare('UPDATE utilisateurs SET mot_de_passe_hash = :hash WHERE id = :id');
		$requete->execute(['hash' => $hash, 'id' => $id]);
	}

	public function inscrireClient(string $prenom, string $nomFamille, string $email, string $hash): int
	{
		$this->db->beginTransaction();

		try {
			$requete = $this->db->prepare(
				'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) VALUES (:nom, :email, :hash, :role)'
			);
			$requete->execute([
				'nom' => $prenom . ' ' . $nomFamille,
				'email' => $email,
				'hash' => $hash,
				'role' => 'client',
			]);
			$utilisateurId = (int) $this->db->lastInsertId();

			$requete = $this->db->prepare(
				'INSERT INTO clients (prenom, nom_famille, email, utilisateur_id) VALUES (:prenom, :nom_famille, :email, :utilisateur_id)'
			);
			$requete->execute([
				'prenom' => $prenom,
				'nom_famille' => $nomFamille,
				'email' => $email,
				'utilisateur_id' => $utilisateurId,
			]);

			$this->db->commit();
			return $utilisateurId;
		} catch (Throwable $erreur) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $erreur;
		}
	}
	public function modifierProfil(int $id, string $nom, string $email): void
{
    $this->db->beginTransaction();

    try {
        $requete = $this->db->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, email = :email
             WHERE id = :id'
        );

        $requete->execute([
            'nom' => $nom,
            'email' => $email,
            'id' => $id,
        ]);

        $requete = $this->db->prepare(
            'UPDATE clients
             SET email = :email
             WHERE utilisateur_id = :id'
        );

        $requete->execute([
            'email' => $email,
            'id' => $id,
        ]);

        $this->db->commit();
    } catch (Throwable $erreur) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        throw $erreur;
    }
}
public function trouverHashParId(int $id): string|false
{
    $requete = $this->db->prepare(
        'SELECT mot_de_passe_hash
         FROM utilisateurs
         WHERE id = :id
         LIMIT 1'
    );

    $requete->execute(['id' => $id]);

    $hash = $requete->fetchColumn();

    return $hash === false ? false : $hash;
}
public function modifierMotDePasse(int $id, string $hash): void
{
    $requete = $this->db->prepare(
        'UPDATE utilisateurs
         SET mot_de_passe_hash = :hash
         WHERE id = :id'
    );

    $requete->execute([
        'hash' => $hash,
        'id' => $id,
    ]);
}
public function emailExistePourAutreUtilisateur(string $email, int $id): bool
{
    $requete = $this->db->prepare(
        'SELECT 1
         FROM utilisateurs
         WHERE email = :email AND id != :id
         LIMIT 1'
    );

    $requete->execute([
        'email' => $email,
        'id' => $id,
    ]);

    return $requete->fetchColumn() !== false;
}
}
