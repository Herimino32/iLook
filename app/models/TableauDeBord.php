<?php
namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use app\helpers\Periode;

class TableauDeBord
{
	public const ALERTE_DEVIS_JOURS = 3;
	public const ALERTE_COMMANDE_JOURS = 7;
	private const FUSEAU_PAR_DEFAUT = 'Indian/Antananarivo';

	public const SQL_SERIE_CA = <<<'SQL'
WITH commandes_periode AS (
	SELECT date(date_creation, '+3 hours') AS jour_local, total
	FROM commandes
	WHERE statut IN ('confirmee', 'terminee')
	  AND date_creation >= :debut_utc
	  AND date_creation < :fin_utc
)
SELECT CASE WHEN :par_mois = 1 THEN substr(jour_local, 1, 7) ELSE jour_local END AS periode,
	SUM(total) AS chiffre_affaires
FROM commandes_periode
GROUP BY periode
ORDER BY periode
SQL;

	public function __construct(private PDO $db)
	{
	}

	public function commandesDuJour(DateTimeImmutable $maintenant, string $fuseau = self::FUSEAU_PAR_DEFAUT): int
	{
		$periode = Periode::resoudre(['periode' => 'aujourdhui'], $maintenant, $fuseau);
		$requete = $this->db->prepare(
			"SELECT COUNT(*) FROM commandes
			 WHERE statut <> 'annulee' AND date_creation >= :debut AND date_creation < :fin"
		);
		$requete->execute(['debut' => $periode['debut_utc'], 'fin' => $periode['fin_utc']]);
		return (int) $requete->fetchColumn();
	}

	public function chiffreAffaires(array $periode, DateTimeImmutable $maintenant): int
	{
		$requete = $this->db->prepare(
			"SELECT COALESCE(SUM(total), 0) FROM commandes
			 WHERE statut IN ('confirmee', 'terminee')
			   AND date_creation >= :debut AND date_creation < :fin"
		);
		$requete->execute(['debut' => $periode['debut_utc'], 'fin' => $periode['fin_utc']]);
		return (int) $requete->fetchColumn();
	}

	public function commandesEnAttente(DateTimeImmutable $maintenant): int
	{
		return (int) $this->db->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'")->fetchColumn();
	}

	public function devisATraiter(DateTimeImmutable $maintenant): int
	{
		return (int) $this->db->query("SELECT COUNT(*) FROM devis WHERE statut = 'en_attente'")->fetchColumn();
	}

	public function tauxConversion(array $periode, DateTimeImmutable $maintenant): ?float
	{
		$requete = $this->db->prepare(
			"SELECT
				SUM(CASE WHEN statut = 'accepte' THEN 1 ELSE 0 END) AS acceptes,
				SUM(CASE WHEN statut IN ('envoye', 'accepte', 'refuse', 'expire') THEN 1 ELSE 0 END) AS proposes
			 FROM devis
			 WHERE date_creation >= :debut AND date_creation < :fin"
		);
		$requete->execute(['debut' => $periode['debut_utc'], 'fin' => $periode['fin_utc']]);
		$totaux = $requete->fetch(PDO::FETCH_ASSOC);
		$proposes = (int) ($totaux['proposes'] ?? 0);
		return $proposes === 0 ? null : ((int) $totaux['acceptes'] / $proposes) * 100;
	}

	public function serieCA(
		array $periode,
		DateTimeImmutable $maintenant,
		string $fuseau = self::FUSEAU_PAR_DEFAUT
	): array {
		$zone = new DateTimeZone($fuseau);
		$debut = new DateTimeImmutable($periode['du'], $zone);
		$fin = new DateTimeImmutable($periode['au'], $zone);
		$parMois = ($debut->diff($fin)->days + 1) > 62;
		$requete = $this->db->prepare(self::SQL_SERIE_CA);
		$requete->execute([
			'debut_utc' => $periode['debut_utc'],
			'fin_utc' => $periode['fin_utc'],
			'par_mois' => $parMois ? 1 : 0,
		]);
		$valeurs = [];
		foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
			$valeurs[$ligne['periode']] = (int) $ligne['chiffre_affaires'];
		}

		$points = [];
		if ($parMois) {
			$curseur = $debut->modify('first day of this month');
			$limite = $fin->modify('first day of this month');
			while ($curseur <= $limite) {
				$cle = $curseur->format('Y-m');
				$points[] = ['date' => $cle, 'valeur' => $valeurs[$cle] ?? 0];
				$curseur = $curseur->modify('+1 month');
			}
			return $points;
		}

		$curseur = $debut;
		while ($curseur <= $fin) {
			$cle = $curseur->format('Y-m-d');
			$points[] = ['date' => $cle, 'valeur' => $valeurs[$cle] ?? 0];
			$curseur = $curseur->modify('+1 day');
		}
		return $points;
	}

	public function ventesParMarque(array $periode, DateTimeImmutable $maintenant): array
	{
		$requete = $this->db->prepare(
			"SELECT COALESCE(NULLIF(TRIM(p.marque), ''), 'Sans marque') AS marque,
				SUM(lc.quantite) AS quantite
			 FROM commandes c
			 JOIN lignes_commande lc ON lc.commande_id = c.id
			 JOIN produits p ON p.id = lc.produit_id
			 WHERE c.statut IN ('confirmee', 'terminee')
			   AND c.date_creation >= :debut AND c.date_creation < :fin
			 GROUP BY COALESCE(NULLIF(TRIM(p.marque), ''), 'Sans marque')
			 ORDER BY quantite DESC, marque ASC
			 LIMIT 5"
		);
		$requete->execute(['debut' => $periode['debut_utc'], 'fin' => $periode['fin_utc']]);
		return array_map(static fn(array $ligne): array => [
			'marque' => (string) $ligne['marque'],
			'quantite' => (int) $ligne['quantite'],
		], $requete->fetchAll(PDO::FETCH_ASSOC));
	}

	public function alertes(
		DateTimeImmutable $maintenant,
		string $fuseau = self::FUSEAU_PAR_DEFAUT
	): array {
		$zone = new DateTimeZone($fuseau);
		$local = $maintenant->setTimezone($zone);
		$aujourdhui = $local->format('Y-m-d');
		$dateLimiteDevis = $local->modify('+' . self::ALERTE_DEVIS_JOURS . ' days')->format('Y-m-d');
		$seuilCommande = $local->modify('-' . self::ALERTE_COMMANDE_JOURS . ' days')
			->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.v\\Z');
		$requete = $this->db->prepare(
			"SELECT
				(SELECT COUNT(*) FROM devis WHERE statut = 'envoye'
				 AND date_validite >= :aujourdhui AND date_validite <= :date_limite) AS devis_a_expirer,
				(SELECT COUNT(*) FROM commandes
				 WHERE statut = 'en_attente' AND date_creation < :seuil) AS commandes_anciennes"
		);
		$requete->execute([
			'aujourdhui' => $aujourdhui,
			'date_limite' => $dateLimiteDevis,
			'seuil' => $seuilCommande,
		]);
		$resultat = $requete->fetch(PDO::FETCH_ASSOC);
		return [
			'devis_a_expirer' => (int) $resultat['devis_a_expirer'],
			'commandes_anciennes' => (int) $resultat['commandes_anciennes'],
		];
	}

	public function comptes(array $periode, DateTimeImmutable $maintenant): array
	{
		$requete = $this->db->prepare(
			"SELECT
				COALESCE(SUM(CASE WHEN role = 'client' THEN 1 ELSE 0 END), 0) AS clients_utilisateurs,
				COALESCE(SUM(CASE WHEN role = 'gestionnaire' THEN 1 ELSE 0 END), 0) AS gestionnaires,
				COALESCE(SUM(CASE WHEN role = 'administrateur' THEN 1 ELSE 0 END), 0) AS administrateurs,
				(SELECT COUNT(*) FROM utilisateurs WHERE date_creation >= :debut AND date_creation < :fin) AS comptes_crees,
				(SELECT COUNT(*) FROM clients) AS nombre_clients
			 FROM utilisateurs"
		);
		$requete->execute(['debut' => $periode['debut_utc'], 'fin' => $periode['fin_utc']]);
		return $requete->fetch(PDO::FETCH_ASSOC) ?: [
			'clients_utilisateurs' => 0,
			'gestionnaires' => 0,
			'administrateurs' => 0,
			'comptes_crees' => 0,
			'nombre_clients' => 0,
		];
	}
}
