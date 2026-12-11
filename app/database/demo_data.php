<?php
// Ajoute des données de démonstration réalistes sans effacer les données existantes.

$options = ['jours' => 90, 'nb' => 60, 'base' => __DIR__ . '/ilook.sqlite'];
foreach (array_slice($argv, 1) as $argument) {
	if ($argument === '--help') {
		echo "Usage : php app/database/demo_data.php [--jours=90] [--nb=60] [--base=chemin]\n";
		exit(0);
	}
	if (!preg_match('/^--(jours|nb|base)=(.+)$/D', $argument, $correspondance)) {
		fwrite(STDERR, "Option inconnue ou invalide : {$argument}\n");
		exit(2);
	}
	$options[$correspondance[1]] = $correspondance[2];
}

$jours = filter_var($options['jours'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3660]]);
$nombre = filter_var($options['nb'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 4, 'max_range' => 10000]]);
if ($jours === false || $nombre === false || !is_string($options['base'])) {
	fwrite(STDERR, "Valeurs invalides : --jours doit être entre 1 et 3660 et --nb entre 4 et 10000.\n");
	exit(2);
}

try {
	if (!is_file($options['base'])) {
		throw new RuntimeException('Base absente. Créez-la avec php app/database/migrate.php --fresh --seed.');
	}
	mt_srand(42);
	$db = new PDO('sqlite:' . $options['base']);
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->exec('PRAGMA foreign_keys = ON');
	$produits = $db->query(
		"SELECT id, nom, prix_vente FROM produits WHERE date_suppression IS NULL ORDER BY id"
	)->fetchAll(PDO::FETCH_ASSOC);
	if ($produits === []) {
		throw new RuntimeException('Aucun produit actif pour générer les lignes de démonstration.');
	}
	$clients = $db->query('SELECT id FROM clients ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
	if ($clients === []) {
		$insererClient = $db->prepare(
			'INSERT INTO clients (prenom, nom_famille, telephone, email) VALUES (:prenom, :nom, :telephone, :email)'
		);
		for ($i = 1; $i <= 3; $i++) {
			$insererClient->execute([
				'prenom' => 'Client',
				'nom' => 'Démo ' . $i,
				'telephone' => sprintf('03990000%02d', $i),
				'email' => "demo-client-{$i}@ilook.test",
			]);
		}
		$clients = $db->query('SELECT id FROM clients ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
	}
	$gestionnaire = $db->query("SELECT id FROM utilisateurs WHERE role = 'gestionnaire' ORDER BY id LIMIT 1")->fetchColumn();
	$gestionnaire = $gestionnaire === false ? null : (int) $gestionnaire;
	$zoneLocale = new DateTimeZone('Indian/Antananarivo');
	$maintenantUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
	$maintenantLocal = $maintenantUtc->setTimezone($zoneLocale);
	$dateNumero = $maintenantLocal->format('Ymd');
	$numerosCommandes = array_fill_keys($db->query("SELECT numero FROM commandes WHERE numero LIKE 'DEMO-%'")->fetchAll(PDO::FETCH_COLUMN), true);
	$numerosDevis = array_fill_keys($db->query("SELECT numero FROM devis WHERE numero LIKE 'DEMO-DEV-%'")->fetchAll(PDO::FETCH_COLUMN), true);
	$prochainNumeroCommande = 1;
	$prochainNumeroDevis = 1;
	$statutsCommandes = ['en_attente', 'confirmee', 'terminee', 'annulee'];
	$insererCommande = $db->prepare(
		"INSERT INTO commandes (numero, client_id, utilisateur_id, statut, date_creation)
		 VALUES (:numero, :client_id, :utilisateur_id, 'en_attente', :date_creation)"
	);
	$insererLigneCommande = $db->prepare(
		'INSERT INTO lignes_commande (commande_id, produit_id, libelle, quantite, prix_unitaire)
		 VALUES (:commande_id, :produit_id, :libelle, :quantite, :prix_unitaire)'
	);
	$changerStatutCommande = $db->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
    $historiserStatutCommande = $db->prepare('INSERT INTO commande_statuts(commande_id,ancien_statut,nouveau_statut,utilisateur_id,date_changement) VALUES(:id,:ancien,:nouveau,:uid,:date)');
	for ($i = 0; $i < $nombre; $i++) {
		do {
			$numero = sprintf('DEMO-CMD-%s-%05d', $dateNumero, $prochainNumeroCommande++);
		} while (isset($numerosCommandes[$numero]));
		$numerosCommandes[$numero] = true;
		$instant = $maintenantUtc->modify('-' . mt_rand(0, max(0, ($jours - 1) * 86400)) . ' seconds');
		$statutFinal = $statutsCommandes[$i % count($statutsCommandes)];
		$db->beginTransaction();
		try {
			$insererCommande->execute([
				'numero' => $numero,
				'client_id' => (int) $clients[mt_rand(0, count($clients) - 1)],
				'utilisateur_id' => $gestionnaire,
				'date_creation' => $instant->format('Y-m-d\\TH:i:s.v\\Z'),
			]);
			$commandeId = (int) $db->lastInsertId();
            $historiserStatutCommande->execute(['id'=>$commandeId,'ancien'=>null,'nouveau'=>'en_attente','uid'=>$gestionnaire,'date'=>$instant->format('Y-m-d\TH:i:s.v\Z')]);
			$nombreLignes = mt_rand(1, min(4, count($produits)));
			$indicesProduits = array_rand($produits, $nombreLignes);
			$indicesProduits = is_array($indicesProduits) ? $indicesProduits : [$indicesProduits];
			foreach ($indicesProduits as $indiceProduit) {
				$produit = $produits[$indiceProduit];
				$insererLigneCommande->execute([
					'commande_id' => $commandeId,
					'produit_id' => (int) $produit['id'],
					'libelle' => $produit['nom'],
					'quantite' => mt_rand(1, 3),
					'prix_unitaire' => (int) $produit['prix_vente'],
				]);
			}
            $statutCourant='en_attente';
            $transitionsAExecuter = $statutFinal === 'terminee' ? ['confirmee','terminee'] : ($statutFinal === 'en_attente' ? [] : [$statutFinal]);
            foreach ($transitionsAExecuter as $nouveauStatut) {
                $changerStatutCommande->execute(['statut'=>$nouveauStatut,'id'=>$commandeId]);
                $historiserStatutCommande->execute(['id'=>$commandeId,'ancien'=>$statutCourant,'nouveau'=>$nouveauStatut,'uid'=>$gestionnaire,'date'=>$instant->format('Y-m-d\TH:i:s.v\Z')]);
                $statutCourant=$nouveauStatut;
            }
			$db->commit();
		} catch (Throwable $erreur) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $erreur;
		}
	}

	$statutsDevis = ['en_attente', 'brouillon', 'envoye', 'accepte', 'refuse', 'expire'];
	$nombreDevis = min(24, max(6, (int) ceil($nombre / 5)));
	$insererDevis = $db->prepare(
		'INSERT INTO devis (numero, client_id, utilisateur_id, statut, note_demande, date_validite, date_creation)
		 VALUES (:numero, :client_id, :utilisateur_id, :statut, :note, :validite, :date_creation)'
	);
	$insererLigneDevis = $db->prepare(
		'INSERT INTO lignes_devis (devis_id, produit_id, libelle, quantite, prix_unitaire)
		 VALUES (:devis_id, :produit_id, :libelle, :quantite, :prix_unitaire)'
	);
	$changerStatutDevis = $db->prepare('UPDATE devis SET statut = :statut WHERE id = :id');
	for ($i = 0; $i < $nombreDevis; $i++) {
		do {
			$numero = sprintf('DEMO-DEV-%s-%05d', $dateNumero, $prochainNumeroDevis++);
		} while (isset($numerosDevis[$numero]));
		$numerosDevis[$numero] = true;
		$statutFinal = $statutsDevis[$i % count($statutsDevis)];
		$instant = $maintenantUtc->modify('-' . mt_rand(0, max(0, ($jours - 1) * 86400)) . ' seconds');
		$validite = match ($statutFinal) {
			'envoye' => $maintenantLocal->modify('+2 days')->format('Y-m-d'),
			'expire' => $maintenantLocal->modify('-2 days')->format('Y-m-d'),
			default => $maintenantLocal->modify('+14 days')->format('Y-m-d'),
		};
		$statutInitial = in_array($statutFinal, ['en_attente', 'brouillon'], true) ? $statutFinal : 'brouillon';
		$insererDevis->execute([
			'numero' => $numero,
			'client_id' => (int) $clients[mt_rand(0, count($clients) - 1)],
			'utilisateur_id' => $gestionnaire,
			'statut' => $statutInitial,
			'note' => 'Donnée de démonstration générée automatiquement.',
			'validite' => $validite,
			'date_creation' => $instant->format('Y-m-d\\TH:i:s.v\\Z'),
		]);
		$devisId = (int) $db->lastInsertId();
		if (!in_array($statutFinal, ['en_attente', 'brouillon'], true)) {
			$produit = $produits[mt_rand(0, count($produits) - 1)];
			$insererLigneDevis->execute([
				'devis_id' => $devisId,
				'produit_id' => (int) $produit['id'],
				'libelle' => $produit['nom'],
				'quantite' => mt_rand(1, 2),
				'prix_unitaire' => (int) $produit['prix_vente'],
			]);
			$changerStatutDevis->execute(['statut' => 'envoye', 'id' => $devisId]);
			if ($statutFinal !== 'envoye') {
				$changerStatutDevis->execute(['statut' => $statutFinal, 'id' => $devisId]);
			}
		}
	}
	$comptesStatuts = $db->query('SELECT statut, COUNT(*) AS total FROM commandes GROUP BY statut ORDER BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
	echo "{$nombre} commandes de démonstration ajoutées.\n";
	echo "{$nombreDevis} devis de démonstration ajoutés.\n";
	echo 'Statuts des commandes présents : ' . implode(', ', array_keys($comptesStatuts)) . "\n";
} catch (Throwable $erreur) {
	fwrite(STDERR, $erreur->getMessage() . "\n");
	exit(1);
}
