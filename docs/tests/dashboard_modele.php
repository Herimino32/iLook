#!/usr/bin/env php
<?php
require dirname(__DIR__, 2) . '/app/helpers/Periode.php';
require dirname(__DIR__, 2) . '/app/helpers/GraphiqueSvg.php';
require dirname(__DIR__, 2) . '/app/models/TableauDeBord.php';

$root = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/ilook-dashboard-' . bin2hex(random_bytes(5));
$copy = $temp . '/ilook.sqlite';
$failures = 0;
$db = null;

function check(string $name, bool $ok, string $detail = ''): void
{
	global $failures;
	echo ($ok ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail === '' ? '' : ' — ' . $detail) . PHP_EOL;
	if (!$ok) $failures++;
}

function independentTotal(PDO $db, array $period): int
{
	$zone = new DateTimeZone('Indian/Antananarivo');
	$sum = 0;
	foreach ($db->query('SELECT id, statut, total, date_creation FROM commandes')->fetchAll(PDO::FETCH_ASSOC) as $row) {
		if (!in_array($row['statut'], ['confirmee', 'terminee'], true)) continue;
		$localDay = (new DateTimeImmutable($row['date_creation'], new DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d');
		if ($localDay >= $period['du'] && $localDay <= $period['au']) $sum += (int) $row['total'];
	}
	return $sum;
}

try {
	if (!mkdir($temp, 0700, true)) {
		throw new RuntimeException('Impossible de créer le dossier temporaire.');
	}
	foreach (['migrate.php', 'schema.sql', 'seed.sql'] as $fichier) {
		if (!copy($root . '/app/database/' . $fichier, $temp . '/' . $fichier)) {
			throw new RuntimeException('Copie des fichiers de migration impossible.');
		}
	}
	$migration = proc_open(
		[PHP_BINARY, $temp . '/migrate.php', '--fresh', '--seed'],
		[1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
		$migrationPipes,
		$root
	);
	if (!is_resource($migration)) {
		throw new RuntimeException('Impossible de lancer la migration temporaire.');
	}
	$migrationOutput = stream_get_contents($migrationPipes[1]) . stream_get_contents($migrationPipes[2]);
	fclose($migrationPipes[1]);
	fclose($migrationPipes[2]);
	$migrationExit = proc_close($migration);
	check('migration fraîche avec seed sur une base temporaire',
		$migrationExit === 0
		&& str_contains($migrationOutput, 'Schéma et migrations appliqués.')
		&& str_contains($migrationOutput, 'Données de démonstration ajoutées.'),
		trim($migrationOutput)
	);
	if ($migrationExit !== 0) {
		throw new RuntimeException('La migration temporaire a échoué.');
	}
	$command = [PHP_BINARY, $root . '/app/database/demo_data.php', '--jours=90', '--nb=5000', '--base=' . $copy];
$pipes = [];
	$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
	if (!is_resource($process)) throw new RuntimeException('Impossible de démarrer demo_data.php.');
	$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
	fclose($pipes[1]); fclose($pipes[2]);
	$exitCode = proc_close($process);
	check('génération de 5 000 commandes sur la copie', $exitCode === 0, trim($output));
	if ($exitCode !== 0) throw new RuntimeException('Échec du générateur; arrêt des tests.');

	$db = new PDO('sqlite:' . $copy);
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->exec('PRAGMA foreign_keys = ON');
	$model = new app\models\TableauDeBord($db);
	$zone = 'Indian/Antananarivo';
	$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
	$statuses = $db->query("SELECT DISTINCT statut FROM commandes WHERE numero LIKE 'DEMO-CMD-%'")->fetchAll(PDO::FETCH_COLUMN);
	check('commandes démo dans les quatre statuts', count(array_intersect($statuses, ['en_attente','confirmee','terminee','annulee'])) === 4);
	$quoteStatuses = $db->query("SELECT DISTINCT statut FROM devis WHERE numero LIKE 'DEMO-DEV-%'")->fetchAll(PDO::FETCH_COLUMN);
	check('devis démo couvrent plusieurs états métier', count(array_intersect($quoteStatuses, ['en_attente','brouillon','envoye','accepte','refuse','expire'])) >= 6);

	$insert = $db->prepare("INSERT INTO commandes (numero,client_id,utilisateur_id,statut,date_creation) VALUES (:numero,1,2,'en_attente',:date)");
	$line = $db->prepare('INSERT INTO lignes_commande (commande_id,produit_id,libelle,quantite,prix_unitaire) SELECT :id,id,nom,1,prix_vente FROM produits WHERE id=1');
	$confirm = $db->prepare("UPDATE commandes SET statut='confirmee' WHERE id=:id");
	$fixedNow = new DateTimeImmutable('2026-12-09T12:00:00Z');
	$day = app\helpers\Periode::resoudre(['periode'=>'aujourdhui'], $fixedNow, $zone);
	$twoDayPeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>'2026-12-08','au'=>'2026-12-09'], $fixedNow, $zone);
	$caAvantFrontieres = $model->chiffreAffaires($day, $fixedNow);
	$serieAvantFrontieres = array_column($model->serieCA($twoDayPeriod, $fixedNow, $zone), 'valeur', 'date');
	$prixProduitConnu = (int) $db->query('SELECT prix_vente FROM produits WHERE id=1')->fetchColumn();
	foreach ([['TEST-DATE-09','2026-12-08T21:30:00.000Z'], ['TEST-DATE-08','2026-12-08T20:59:59.999Z']] as [$number,$date]) {
		$insert->execute(['numero'=>$number,'date'=>$date]);
		$id = (int) $db->lastInsertId();
		$line->execute(['id'=>$id]);
		$confirm->execute(['id'=>$id]);
	}
	$local09 = (new DateTimeImmutable('2026-12-08T21:30:00.000Z'))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
	$local08 = (new DateTimeImmutable('2026-12-08T20:59:59.999Z'))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
	$caApresFrontieres = $model->chiffreAffaires($day, $fixedNow);
	$serieApresFrontieres = array_column($model->serieCA($twoDayPeriod, $fixedNow, $zone), 'valeur', 'date');
	check('CA frontière calculé à la main : 21:30Z inclus, 20:59:59.999Z exclu',
		$prixProduitConnu === 160000
		&& $day['du'] === '2026-12-09'
		&& $local09 === '2026-12-09'
		&& $local08 === '2026-12-08'
		&& $caApresFrontieres === $caAvantFrontieres + 160000
	);
	check('série aux frontières : ventes affectées aux jours locaux 08 et 09/12',
		($serieApresFrontieres['2026-12-09'] ?? null) === ($serieAvantFrontieres['2026-12-09'] ?? 0) + 160000
		&& ($serieApresFrontieres['2026-12-08'] ?? null) === ($serieAvantFrontieres['2026-12-08'] ?? 0) + 160000
	);

	$periods = [
		'aujourdhui'=>app\helpers\Periode::resoudre(['periode'=>'aujourdhui'],$now,$zone),
		'7j'=>app\helpers\Periode::resoudre(['periode'=>'7j'],$now,$zone),
		'30j'=>app\helpers\Periode::resoudre(['periode'=>'30j'],$now,$zone),
		'mois'=>app\helpers\Periode::resoudre(['periode'=>'mois'],$now,$zone),
		'perso'=>app\helpers\Periode::resoudre(['periode'=>'perso','du'=>$now->setTimezone(new DateTimeZone($zone))->modify('-10 days')->format('Y-m-d'),'au'=>$now->setTimezone(new DateTimeZone($zone))->format('Y-m-d')],$now,$zone),
	];
	$allTotalsMatch = true;
	foreach ($periods as $name=>$period) {
		$actual = $model->chiffreAffaires($period,$now);
		$expected = independentTotal($db,$period);
		$matches = $actual === $expected;
		$allTotalsMatch = $allTotalsMatch && $matches;
		check('CA égal à la requête indépendante — ' . $name, $matches, "modèle=$actual, indépendant=$expected");
	}
	check('totaux identiques sur toutes les périodes', $allTotalsMatch);
	$period = $periods['30j'];
	$today = app\helpers\Periode::resoudre(['periode'=>'aujourdhui'],$now,$zone);
	$todayExpected = 0;
	foreach ($db->query('SELECT statut,date_creation FROM commandes')->fetchAll(PDO::FETCH_ASSOC) as $row) {
		$localDay = (new DateTimeImmutable($row['date_creation'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
		if ($localDay===$today['du'] && $row['statut']!=='annulee') $todayExpected++;
	}
	check('commandes du jour : journée locale et hors annulations', $model->commandesDuJour($now,$zone)===$todayExpected);
	$pendingExpected = (int)$db->query("SELECT COUNT(*) FROM commandes WHERE statut='en_attente'")->fetchColumn();
	$quotesPendingExpected = (int)$db->query("SELECT COUNT(*) FROM devis WHERE statut='en_attente'")->fetchColumn();
	check('commandes en attente : toutes dates', $model->commandesEnAttente($now)===$pendingExpected);
	check('devis à traiter : demandes en attente', $model->devisATraiter($now)===$quotesPendingExpected);
	$accountPeriod = $periods['30j'];
	$accounts = $model->comptes($accountPeriod,$now);
	$usersByRole = $db->query('SELECT role,COUNT(*) FROM utilisateurs GROUP BY role')->fetchAll(PDO::FETCH_KEY_PAIR);
	$createdUsers = $db->prepare('SELECT COUNT(*) FROM utilisateurs WHERE date_creation>=:d AND date_creation<:f');
	$createdUsers->execute(['d'=>$accountPeriod['debut_utc'],'f'=>$accountPeriod['fin_utc']]);
	$resultatComptes = (int)$createdUsers->fetchColumn();
	$clientCount = (int)$db->query('SELECT COUNT(*) FROM clients')->fetchColumn();
	check('comptes administrateur : rôles, créations de période, clients',
		(int)$accounts['clients_utilisateurs']===(int)($usersByRole['client']??0)
		&& (int)$accounts['gestionnaires']===(int)($usersByRole['gestionnaire']??0)
		&& (int)$accounts['administrateurs']===(int)($usersByRole['administrateur']??0)
		&& (int)$accounts['comptes_crees']===$resultatComptes && (int)$accounts['nombre_clients']===$clientCount
	);
	$sumStatuses = $db->prepare("SELECT SUM(CASE WHEN statut IN ('confirmee','terminee') THEN total ELSE 0 END), SUM(CASE WHEN statut IN ('annulee','en_attente') THEN total ELSE 0 END) FROM commandes WHERE date_creation>=:d AND date_creation<:f");
	$sumStatuses->execute(['d'=>$period['debut_utc'],'f'=>$period['fin_utc']]);
	[$eligible,$excluded] = $sumStatuses->fetch(PDO::FETCH_NUM);
	check('annulées et en attente exclues du CA', $model->chiffreAffaires($period,$now)===(int)$eligible && (int)$excluded>0);

	$series = $model->serieCA($period,$now,$zone);
	check('somme de série égale au CA', array_sum(array_column($series,'valeur'))===$model->chiffreAffaires($period,$now));
	$longPeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>$now->setTimezone(new DateTimeZone($zone))->modify('-89 days')->format('Y-m-d'),'au'=>$now->setTimezone(new DateTimeZone($zone))->format('Y-m-d')],$now,$zone);
	$monthlySeries = $model->serieCA($longPeriod,$now,$zone);
	check('période de plus de 62 jours regroupée par mois', count($monthlySeries)<=4 && $monthlySeries!==[] && preg_match('/^\d{4}-\d{2}$/',$monthlySeries[0]['date'])===1);
	$emptyPeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>'2003-01-01','au'=>'2003-01-04'],$now,$zone);
	$emptySeries = $model->serieCA($emptyPeriod,$now,$zone);
	check('jours sans vente complétés à zéro', count($emptySeries)===4 && array_sum(array_column($emptySeries,'valeur'))===0);

	$produitDemo = $db->prepare('INSERT INTO produits (categorie_id,reference,nom,marque,prix_achat,prix_vente) VALUES (1,:reference,:nom,:marque,1,1)');
	$produitsMarques = [];
	foreach ([['Alpha','Marque Alpha',50000],['Beta','Marque Beta',45000],['Gamma','Marque Gamma',40000],['Vide','',5000000]] as [$code,$marque,$quantite]) {
		$produitDemo->execute(['reference'=>'TEST-MARQUE-'.$code,'nom'=>'Produit test '.$code,'marque'=>$marque]);
		$produitsMarques[] = [(int)$db->lastInsertId(),$quantite];
	}
	$insererCommandeMarque = $db->prepare("INSERT INTO commandes (numero,client_id,utilisateur_id,statut,date_creation) VALUES (:numero,1,2,'en_attente',:date)");
	$insererLigneMarque = $db->prepare('INSERT INTO lignes_commande (commande_id,produit_id,libelle,quantite,prix_unitaire) SELECT :commande_id,id,nom,:quantite,prix_vente FROM produits WHERE id=:produit_id');
	$confirmerCommandeMarque = $db->prepare("UPDATE commandes SET statut='confirmee' WHERE id=:id");
	foreach ($produitsMarques as $i => [$produitId,$quantite]) {
		$insererCommandeMarque->execute(['numero'=>'TEST-COMMANDE-MARQUE-'.$i,'date'=>$now->format('Y-m-d\\TH:i:s.v\\Z')]);
		$commandeId = (int)$db->lastInsertId();
		$insererLigneMarque->execute(['commande_id'=>$commandeId,'produit_id'=>$produitId,'quantite'=>$quantite]);
		$confirmerCommandeMarque->execute(['id'=>$commandeId]);
	}
	$brands = $model->ventesParMarque($period,$now);
	$marquesDistinctes = (int)$db->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(TRIM(marque),''),'Sans marque')) FROM produits")->fetchColumn();
	$quantitesParMarque = [];
	$lignesEligibles = $db->prepare("SELECT p.marque,lc.quantite FROM commandes c JOIN lignes_commande lc ON lc.commande_id=c.id JOIN produits p ON p.id=lc.produit_id WHERE c.statut IN ('confirmee','terminee') AND c.date_creation>=:d AND c.date_creation<:f");
	$lignesEligibles->execute(['d'=>$period['debut_utc'],'f'=>$period['fin_utc']]);
	foreach ($lignesEligibles->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
		$nomMarque = trim((string)$ligne['marque']) === '' ? 'Sans marque' : trim((string)$ligne['marque']);
		$quantitesParMarque[$nomMarque] = ($quantitesParMarque[$nomMarque] ?? 0) + (int)$ligne['quantite'];
	}
	$quantitesConformes = true;
	$triDecroissant = true;
	foreach ($brands as $i => $marque) {
		$quantitesConformes = $quantitesConformes && $marque['quantite'] === ($quantitesParMarque[$marque['marque']] ?? null);
		if ($i > 0) $triDecroissant = $triDecroissant && $brands[$i - 1]['quantite'] >= $marque['quantite'];
	}
	check('six marques ou plus disponibles et maximum cinq retournées', $marquesDistinctes >= 6 && count($brands) <= 5);
	check('marques triées par quantité décroissante', $triDecroissant);
	check('chaque quantité du top 5 correspond au regroupement PHP indépendant', $quantitesConformes);
	check('marque vide rendue comme « Sans marque »', in_array('Sans marque', array_column($brands,'marque'), true));
	$localNow = $now->setTimezone(new DateTimeZone($zone));
	$insertDevisAujourdhui = $db->prepare("INSERT INTO devis (numero,client_id,utilisateur_id,statut,date_validite,date_creation) VALUES ('TEST-ALERTE-AUJOURDHUI',1,2,'brouillon',:validite,:creation)");
	$insertDevisAujourdhui->execute(['validite'=>$localNow->format('Y-m-d'),'creation'=>$now->format('Y-m-d\\TH:i:s.v\\Z')]);
	$devisAujourdhui = (int)$db->lastInsertId();
	$db->prepare('INSERT INTO lignes_devis (devis_id,produit_id,libelle,quantite,prix_unitaire) SELECT :id,id,nom,1,prix_vente FROM produits WHERE id=1')->execute(['id'=>$devisAujourdhui]);
	$db->prepare("UPDATE devis SET statut='envoye' WHERE id=:id")->execute(['id'=>$devisAujourdhui]);
	$alertValues = $model->alertes($now,$zone);
	$alertQuery = $db->prepare("SELECT
		(SELECT COUNT(*) FROM devis WHERE statut='envoye' AND date_validite>=:today AND date_validite<=:limit) AS quotes,
		(SELECT COUNT(*) FROM commandes WHERE statut='en_attente' AND date_creation<:threshold) AS old_orders");
	$alertQuery->execute([
		'today'=>$localNow->format('Y-m-d'),
		'limit'=>$localNow->modify('+3 days')->format('Y-m-d'),
		'threshold'=>$localNow->modify('-7 days')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.v\\Z'),
	]);
	$expectedAlerts = $alertQuery->fetch(PDO::FETCH_ASSOC);
	check('alertes calculées selon les seuils 3 jours / 7 jours',
		$alertValues['devis_a_expirer']===(int)$expectedAlerts['quotes']
		&& $alertValues['commandes_anciennes']===(int)$expectedAlerts['old_orders']
		&& $alertValues['devis_a_expirer'] > 0
	);
	check('devis expirant aujourd’hui inclus dans l’alerte',
		(int)$db->query("SELECT COUNT(*) FROM devis WHERE numero='TEST-ALERTE-AUJOURDHUI' AND statut='envoye' AND date_validite='{$localNow->format('Y-m-d')}'")->fetchColumn() === 1
		&& $alertValues['devis_a_expirer'] >= 1
	);

	$insertQuote = $db->prepare('INSERT INTO devis (numero,client_id,utilisateur_id,statut,date_creation) VALUES (:numero,1,2,:statut,:date)');
	foreach (['accepte','envoye','refuse','en_attente','brouillon'] as $i=>$status) $insertQuote->execute(['numero'=>'TEST-TAUX-'.$i,'statut'=>$status,'date'=>'2001-05-10T12:00:00.000Z']);
	$knownRatePeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>'2001-05-10','au'=>'2001-05-10'],$now,$zone);
	$rate = $model->tauxConversion($knownRatePeriod,$now);
	$zeroRatePeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>'2000-01-01','au'=>'2000-01-01'],$now,$zone);
	check('conversion connue : 1 accepté / 3 proposés', $rate!==null && abs($rate-100/3)<0.001);
	check('dénominateur nul renvoie null (affiché « — »)', $model->tauxConversion($zeroRatePeriod,$now)===null);
	$insertZeroRate = $db->prepare("INSERT INTO devis (numero,client_id,utilisateur_id,statut,date_creation) VALUES ('TEST-TAUX-ZERO',1,2,'brouillon','2001-05-11T12:00:00.000Z')");
	$insertZeroRate->execute();
	$devisTauxZero = (int)$db->lastInsertId();
	$db->prepare('INSERT INTO lignes_devis (devis_id,produit_id,libelle,quantite,prix_unitaire) SELECT :id,id,nom,1,prix_vente FROM produits WHERE id=1')->execute(['id'=>$devisTauxZero]);
	$db->prepare("UPDATE devis SET statut='envoye' WHERE id=:id")->execute(['id'=>$devisTauxZero]);
	$zeroPourcentPeriod = app\helpers\Periode::resoudre(['periode'=>'perso','du'=>'2001-05-11','au'=>'2001-05-11'],$now,$zone);
	$zeroPourcent = $model->tauxConversion($zeroPourcentPeriod,$now);
	$maintenant = $now;
	$fuseau = $zone;
	$periode = $zeroRatePeriod;
	$indicateurs = ['commandes_du_jour'=>0,'chiffre_affaires'=>0,'commandes_en_attente'=>0,'devis_a_traiter'=>0,'taux_conversion'=>null];
	$pointsCa = [];
	$ventesMarques = [];
	$graphiqueCa = '';
	$graphiqueMarques = '';
	$alertes = ['devis_a_expirer'=>0,'commandes_anciennes'=>0];
	ob_start();
	require dirname(__DIR__, 2) . '/app/views/tableau-de-bord/index.php';
	$htmlTauxAbsent = ob_get_clean();
	$indicateurs['taux_conversion'] = $zeroPourcent;
	ob_start();
	require dirname(__DIR__, 2) . '/app/views/tableau-de-bord/index.php';
	$htmlTauxZero = ob_get_clean();
	check('vue taux absent utilise data-valeur vide et 0 % utilise data-valeur=0',
		preg_match('/data-indicateur="taux_conversion" data-valeur=""/', $htmlTauxAbsent) === 1
		&& preg_match('/data-indicateur="taux_conversion" data-valeur="0"/', $htmlTauxZero) === 1
		&& $zeroPourcent === 0.0
	);

	$invalid = [
		['periode'=>'injection;DROP TABLE commandes'],['periode'=>'inconnue'],['periode'=>['30j']],
		['periode'=>'perso','du'=>'2026-12-10','au'=>'2026-12-09'],
		['periode'=>'perso','du'=>'2026-02-30','au'=>'2026-03-01'],
		['periode'=>'perso','du'=>'2020-01-01','au'=>'2025-01-01'],
		['periode'=>'perso','du'=>['2026-01-01'],'au'=>'2026-01-02'],
	];
	$invalidOk = true;
	foreach ($invalid as $input) {
		$value = app\helpers\Periode::resoudre($input,$now,$zone);
		$invalidOk = $invalidOk && $value['code']==='30j' && $value['erreur']==='Période invalide : les 30 derniers jours sont affichés.';
	}
	check('périodes invalides/hostiles repliées sans exception', $invalidOk);

	$explain = $db->prepare('EXPLAIN QUERY PLAN ' . app\models\TableauDeBord::SQL_SERIE_CA);
	$explain->execute(['debut_utc'=>$period['debut_utc'],'fin_utc'=>$period['fin_utc'],'par_mois'=>0]);
	$plan = implode(' | ',$explain->fetchAll(PDO::FETCH_COLUMN,3));
	$explain->closeCursor();
	unset($explain);
	$indexDateUtilise = str_contains($plan,'idx_commandes_date_creation');
	$indexStatutUtilise = str_contains($plan,'idx_commandes_statut');
	check('EXPLAIN QUERY PLAN et choix automatique documenté', $indexDateUtilise || $indexStatutUtilise,
		$indexDateUtilise ? $plan : $plan . ' — SQLite choisit l’index statut, estimé plus sélectif sur cette distribution.');
	$copySansIndex = $temp . '/sans-index.sqlite';
	copy($copy, $copySansIndex);
	$dbSansIndex = new PDO('sqlite:' . $copySansIndex);
	$dbSansIndex->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$dbSansIndex->exec('DROP INDEX idx_commandes_date_creation');
	$modelSansIndex = new app\models\TableauDeBord($dbSansIndex);
	check('requête de série fonctionne même sans index de date', count($modelSansIndex->serieCA($period,$now,$zone)) > 0);
	$dbSansIndex = null;
	$start = hrtime(true);
	$model->commandesDuJour($now,$zone); $model->chiffreAffaires($period,$now);
	$model->commandesEnAttente($now); $model->devisATraiter($now); $model->tauxConversion($period,$now);
	$model->serieCA($period,$now,$zone); $model->ventesParMarque($period,$now); $model->alertes($now,$zone);
	$elapsed = (hrtime(true)-$start)/1_000_000;
	echo 'MESURE — 8 agrégats après 5 000 commandes : ' . number_format($elapsed,3,'.','') . " ms (mesure locale, sans seuil imposé).\n";
} catch (Throwable $error) {
	fwrite(STDERR,'ERREUR — '.$error->getMessage().PHP_EOL);
	$failures++;
} finally {
	$db=null;
	if (is_dir($temp)) { foreach (glob($temp.'/*') ?: [] as $file) @unlink($file); @rmdir($temp); }
}
echo 'Échecs : ' . $failures . PHP_EOL;
exit($failures===0?0:1);
