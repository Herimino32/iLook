<?php
namespace app\models;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

class Devis
{
	public function __construct(private PDO $db)
	{
	}

	public function lister(?int $utilisateurId = null): array
	{
		$sql = 'SELECT d.id, d.numero, d.statut, d.total, d.date_creation, d.date_validite,
			c.prenom, c.nom_famille
			FROM devis d
			JOIN clients c ON c.id = d.client_id';
		if ($utilisateurId !== null) {
			$sql .= ' WHERE c.utilisateur_id = :utilisateur_id';
		}
		$sql .= ' ORDER BY d.id DESC';
		$requete = $this->db->prepare($sql);
		$requete->execute($utilisateurId === null ? [] : ['utilisateur_id' => $utilisateurId]);
		return $requete->fetchAll(PDO::FETCH_ASSOC);
	}

	public function trouver(int $id, ?int $utilisateurId = null): array|false
	{
		$sql = 'SELECT d.*, c.prenom, c.nom_famille
			FROM devis d
			JOIN clients c ON c.id = d.client_id
			WHERE d.id = :id';
		$params = ['id' => $id];
		if ($utilisateurId !== null) {
			$sql .= ' AND c.utilisateur_id = :utilisateur_id';
			$params['utilisateur_id'] = $utilisateurId;
		}
		$requete = $this->db->prepare($sql);
		$requete->execute($params);
		$devis = $requete->fetch(PDO::FETCH_ASSOC);
		if ($devis === false) {
			return false;
		}
		$requete = $this->db->prepare(
			'SELECT ld.*, p.reference FROM lignes_devis ld
			JOIN produits p ON p.id = ld.produit_id
			WHERE ld.devis_id = :id ORDER BY ld.id'
		);
		$requete->execute(['id' => $id]);
		$devis['lignes'] = $requete->fetchAll(PDO::FETCH_ASSOC);
		return $devis;
	}

	public function produits(): array
	{
		return $this->db->query(
			'SELECT id, reference, nom, prix_vente FROM produits
			WHERE date_suppression IS NULL ORDER BY nom'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function clientAssocie(int $utilisateurId): int|false
	{
		$requete = $this->db->prepare('SELECT id FROM clients WHERE utilisateur_id = :id');
		$requete->execute(['id' => $utilisateurId]);
		$resultat = $requete->fetchColumn();
		return $resultat === false ? false : (int) $resultat;
	}

	public function demander(int $clientId, string $note): int
	{
		$requete = $this->db->prepare(
			'INSERT INTO devis (numero, client_id, note_demande)
			VALUES (:numero, :client_id, :note_demande)'
		);
		$requete->execute([
			'numero' => 'DEV-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)),
			'client_id' => $clientId,
			'note_demande' => $note === '' ? null : $note,
		]);
		return (int) $this->db->lastInsertId();
	}

	public function preparer(int $id, int $gestionnaireId, array $lignes, int $remise, ?string $validite, string $statut): void
	{
		if (!\in_array($statut, ['brouillon', 'envoye'], true) || $remise < 0) {
			throw new RuntimeException('Les informations du devis sont invalides.');
		}
		if ($validite !== null) {
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $validite);
			$erreursDate = DateTimeImmutable::getLastErrors();
			if ($date === false || $date->format('Y-m-d') !== $validite
				|| ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
				|| $validite < date('Y-m-d')) {
				throw new RuntimeException('La date de validité doit être aujourd’hui ou une date future.');
			}
		}
		if ($statut === 'envoye' && $lignes === []) {
			throw new RuntimeException('Ajoutez au moins une ligne avant d’envoyer le devis.');
		}

		$this->db->beginTransaction();
		try {
			$requete = $this->db->prepare(
				"SELECT statut FROM devis WHERE id = :id AND statut IN ('en_attente', 'brouillon')"
			);
			$requete->execute(['id' => $id]);
			if ($requete->fetchColumn() === false) {
				throw new RuntimeException('Ce devis n’est plus modifiable.');
			}
			$this->db->prepare('DELETE FROM lignes_devis WHERE devis_id = :id')->execute(['id' => $id]);
			$this->ajouterLignes($id, $lignes);
			$requete = $this->db->prepare(
				'UPDATE devis SET utilisateur_id = :gestionnaire_id, statut = :statut,
					montant_remise = :remise, date_validite = :validite,
					date_mise_a_jour = strftime(\'%Y-%m-%dT%H:%M:%fZ\', \'now\')
				WHERE id = :id'
			);
			$requete->execute([
				'gestionnaire_id' => $gestionnaireId,
				'statut' => $statut,
				'remise' => $remise,
				'validite' => $validite,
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

	public function decider(int $id, int $clientId, int $utilisateurId, string $decision): ?int
	{
		if (!\in_array($decision, ['accepte', 'refuse'], true)) {
			throw new RuntimeException('Décision invalide.');
		}
		$this->db->beginTransaction();
		$devisExpire = false;
		try {
			$requete = $this->db->prepare(
				"SELECT d.* FROM devis d
				JOIN clients c ON c.id = d.client_id
				WHERE d.id = :id AND c.id = :client_id AND d.statut = 'envoye'"
			);
			$requete->execute(['id' => $id, 'client_id' => $clientId]);
			$devis = $requete->fetch(PDO::FETCH_ASSOC);
			if ($devis === false) {
				throw new RuntimeException('Ce devis est introuvable ou ne peut plus être traité.');
			}
			if ($devis['date_validite'] !== null && $devis['date_validite'] < date('Y-m-d')) {
				$this->db->prepare("UPDATE devis SET statut = 'expire' WHERE id = :id")->execute(['id' => $id]);
				$devisExpire = true;
			} else {
				$this->db->prepare('UPDATE devis SET statut = :statut WHERE id = :id')
					->execute(['statut' => $decision, 'id' => $id]);
			}
			if ($decision === 'accepte' && !$devisExpire) {
				$commande = $this->db->prepare(
					'INSERT INTO commandes (numero, client_id, devis_id, utilisateur_id, montant_remise)
					VALUES (:numero, :client_id, :devis_id, :utilisateur_id, :montant_remise)'
				);
				$commande->execute([
					'numero' => 'CMD-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)),
					'client_id' => (int) $devis['client_id'],
					'devis_id' => $id,
					'utilisateur_id' => $devis['utilisateur_id'] === null
						? $utilisateurId
						: (int) $devis['utilisateur_id'],
					'montant_remise' => (int) $devis['montant_remise'],
				]);
				$commandeId = (int) $this->db->lastInsertId();
                $this->db->prepare("INSERT INTO commande_statuts(commande_id,ancien_statut,nouveau_statut,utilisateur_id) VALUES(:id,NULL,'en_attente',:uid)")->execute(['id'=>$commandeId,'uid'=>$utilisateurId]);
				$copie = $this->db->prepare(
					'INSERT INTO lignes_commande (commande_id, produit_id, libelle, quantite, prix_unitaire)
					SELECT :commande_id, produit_id, libelle, quantite, prix_unitaire
					FROM lignes_devis WHERE devis_id = :devis_id'
				);
				$copie->execute(['commande_id' => $commandeId, 'devis_id' => $id]);
				if ($copie->rowCount() === 0) {
					throw new RuntimeException('Le devis accepté ne contient aucune ligne.');
				}
			} else {
				$commandeId = null;
			}
			$this->db->commit();
		} catch (Throwable $erreur) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $erreur;
		}
		if ($devisExpire) {
			throw new RuntimeException('Ce devis a expiré et ne peut plus être accepté.');
		}
		return $commandeId;
	}

	private function ajouterLignes(int $devisId, array $lignes): void
	{
		$produit = $this->db->prepare(
			'INSERT INTO lignes_devis (devis_id, produit_id, libelle, quantite, prix_unitaire)
			SELECT :devis_id, id, nom, :quantite, prix_vente FROM produits
			WHERE id = :produit_id AND date_suppression IS NULL'
		);
		foreach ($lignes as $ligne) {
			$produitId = filter_var($ligne['produit_id'] ?? null, FILTER_VALIDATE_INT);
			$quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);
			if ($produitId === false || $produitId <= 0 || $quantite === false || $quantite <= 0) {
				throw new RuntimeException('Produit ou quantité invalide.');
			}
			$produit->execute([
				'devis_id' => $devisId,
				'produit_id' => $produitId,
				'quantite' => $quantite,
			]);
			if ($produit->rowCount() !== 1) {
				throw new RuntimeException('Un produit sélectionné est introuvable.');
			}
		}
	}
}
