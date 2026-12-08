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
}
