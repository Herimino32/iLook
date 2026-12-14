<?php
namespace app\models;

use PDO;
use RuntimeException;
use Throwable;

class Commande
{
	public function __construct(private PDO $db)
	{
	}

	public function lister(?int $utilisateurId = null): array
	{
		$sql = 'SELECT c.id, c.numero, c.statut, c.total, c.date_creation,
			cl.prenom, cl.nom_famille, u.id AS proprietaire_id
			FROM commandes c
			JOIN clients cl ON cl.id = c.client_id
			LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id';
		if ($utilisateurId !== null) {
			$sql .= ' WHERE cl.utilisateur_id = :utilisateur_id';
		}
		$sql .= ' ORDER BY c.id DESC';
		$requete = $this->db->prepare($sql);
		$requete->execute($utilisateurId === null ? [] : ['utilisateur_id' => $utilisateurId]);
		return $requete->fetchAll(PDO::FETCH_ASSOC);
	}

	public function trouver(int $id, ?int $utilisateurId = null): array|false
	{
		$sql = 'SELECT c.*, cl.prenom, cl.nom_famille, cl.email AS client_email,
			cl.telephone AS client_telephone, u.nom AS createur
			FROM commandes c
			JOIN clients cl ON cl.id = c.client_id
			LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id
			WHERE c.id = :id';
		$params = ['id' => $id];
		if ($utilisateurId !== null) {
			$sql .= ' AND cl.utilisateur_id = :utilisateur_id';
			$params['utilisateur_id'] = $utilisateurId;
		}
		$requete = $this->db->prepare($sql);
		$requete->execute($params);
		$commande = $requete->fetch(PDO::FETCH_ASSOC);
		if ($commande === false) {
			return false;
		}
		$requete = $this->db->prepare(
			'SELECT lc.*, p.reference FROM lignes_commande lc
			JOIN produits p ON p.id = lc.produit_id
			WHERE lc.commande_id = :id ORDER BY lc.id'
		);
		$requete->execute(['id' => $id]);
		$commande['lignes'] = $requete->fetchAll(PDO::FETCH_ASSOC);
        $historique = $this->db->prepare('SELECT h.*, u.nom AS utilisateur_nom FROM commande_statuts h LEFT JOIN utilisateurs u ON u.id=h.utilisateur_id WHERE h.commande_id=:id ORDER BY h.date_changement ASC, h.id ASC');
        $historique->execute(['id'=>$id]);
        $commande['historique_statuts'] = $historique->fetchAll(PDO::FETCH_ASSOC);
		return $commande;
	}

	public function clients(): array
	{
		return $this->db->query(
			"SELECT id, prenom, nom_famille, email FROM clients ORDER BY nom_famille, prenom"
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function produits(): array
	{
		return $this->db->query(
			' SELECT id, reference, nom, prix_vente, stock, photo FROM produits WHERE date_suppression IS NULL ORDER BY nom'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function clientAssocie(int $utilisateurId): int|false
	{
		$requete = $this->db->prepare('SELECT id FROM clients WHERE utilisateur_id = :id');
		$requete->execute(['id' => $utilisateurId]);
		$resultat = $requete->fetchColumn();
		return $resultat === false ? false : (int) $resultat;
	}

	public function creer(int $clientId, int $utilisateurId, array $lignes): int
	{
		if ($lignes === []) {
			throw new RuntimeException('Ajoutez au moins un produit à la commande.');
		}
		$this->db->beginTransaction();
		try {
			$requete = $this->db->prepare(
				"INSERT INTO commandes (numero, client_id, utilisateur_id) VALUES (:numero, :client_id, :utilisateur_id)"
			);
			$requete->execute([
				'numero' => 'CMD-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)),
				'client_id' => $clientId,
				'utilisateur_id' => $utilisateurId,
			]);
			$id = (int) $this->db->lastInsertId();
			$this->ajouterLignes($id, $lignes);
            $this->db->prepare("INSERT INTO commande_statuts(commande_id, ancien_statut, nouveau_statut, utilisateur_id) VALUES(:id,NULL,'en_attente',:uid)")->execute(['id'=>$id,'uid'=>$utilisateurId]);
			$this->db->commit();
			return $id;
		} catch (Throwable $erreur) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $erreur;
		}
	}

	public function remplacerLignes(int $id, array $lignes): void
	{
		if ($lignes === []) {
			throw new RuntimeException('Une commande doit garder au moins une ligne.');
		}
		$this->db->beginTransaction();
		try {
			$requete = $this->db->prepare(
				"SELECT 1 FROM commandes WHERE id = :id AND statut = 'en_attente'"
			);
			$requete->execute(['id' => $id]);
			if ($requete->fetchColumn() === false) {
				throw new RuntimeException('Commande introuvable ou non modifiable.');
			}
			$this->db->prepare('DELETE FROM lignes_commande WHERE commande_id = :id')->execute(['id' => $id]);
			$this->ajouterLignes($id, $lignes);
			$this->db->commit();
		} catch (Throwable $erreur) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $erreur;
		}
	}

	public function changerStatut(int $id, string $statut, int $utilisateurId): void
	{
		if (!in_array($statut, ['confirmee', 'terminee', 'annulee'], true)) {
			throw new RuntimeException('Statut invalide.');
		}
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT statut FROM commandes WHERE id=:id'); $q->execute(['id'=>$id]); $ancien=$q->fetchColumn();
            if ($ancien===false) throw new RuntimeException('Commande introuvable.');
            if ($ancien===$statut) throw new RuntimeException('La commande possède déjà ce statut.');
            $transitions=['en_attente'=>['confirmee','annulee'],'confirmee'=>['terminee','annulee']];
            if (!in_array($statut,$transitions[$ancien]??[],true)) throw new RuntimeException('Cette transition de statut n’est pas autorisée.');
            $requete = $this->db->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
            $requete->execute(['statut' => $statut, 'id' => $id]);
            $this->db->prepare('INSERT INTO commande_statuts(commande_id,ancien_statut,nouveau_statut,utilisateur_id) VALUES(:id,:ancien,:nouveau,:uid)')->execute(['id'=>$id,'ancien'=>$ancien,'nouveau'=>$statut,'uid'=>$utilisateurId]);
            $this->db->commit();
        } catch (Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
	}

	private function ajouterLignes(int $commandeId, array $lignes): void
	{
		$produit = $this->db->prepare(
			'INSERT INTO lignes_commande (commande_id, produit_id, libelle, quantite, prix_unitaire)
			 SELECT :commande_id, id, nom, :quantite, prix_vente FROM produits
			 WHERE id = :produit_id AND date_suppression IS NULL'
		);
		foreach ($lignes as $ligne) {
			$produitId = filter_var($ligne['produit_id'] ?? null, FILTER_VALIDATE_INT);
			$quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);
			if ($produitId === false || $produitId <= 0 || $quantite === false || $quantite <= 0) {
				throw new RuntimeException('Produit ou quantité invalide.');
			}
			$produit->execute([
				'commande_id' => $commandeId,
				'produit_id' => $produitId,
				'quantite' => $quantite,
			]);
			if ($produit->rowCount() !== 1) {
				throw new RuntimeException('Un produit sélectionné est introuvable.');
			}
		}
	}
}
