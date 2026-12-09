<h1>Tableau de bord</h1>
<?php require __DIR__ . '/_periode.php'; ?>
<?php
$taux = $indicateurs['taux_conversion'];
$tauxBrut = $taux === null ? '' : (string) (int) round($taux);
$tauxAffiche = $taux === null ? '—' : number_format($taux, 1, ',', ' ') . ' %';
$dateCalcul = $maintenant->setTimezone(new DateTimeZone($fuseau));
$datePoint = static function (string $date): string {
	$format = strlen($date) === 7 ? '!Y-m' : '!Y-m-d';
	$objet = DateTimeImmutable::createFromFormat($format, $date);
	return $objet === false ? $date : $objet->format(strlen($date) === 7 ? 'm/Y' : 'd/m/Y');
};
?>
<section aria-label="Indicateurs clés">
	<article>
		<h2>Commandes du jour</h2>
		<p data-indicateur="commandes_du_jour" data-valeur="<?= (int) $indicateurs['commandes_du_jour'] ?>"><?= (int) $indicateurs['commandes_du_jour'] ?></p>
		<p>Commandes créées aujourd’hui, tous statuts sauf annulées. Jour local : <?= htmlspecialchars($dateCalcul->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?>.</p>
		<p><a href="/commandes">Voir les commandes</a></p>
	</article>
	<article>
		<h2>Chiffre d’affaires</h2>
		<p data-indicateur="chiffre_affaires" data-valeur="<?= (int) $indicateurs['chiffre_affaires'] ?>"><?= number_format((int) $indicateurs['chiffre_affaires'], 0, ',', ' ') ?> Ar</p>
		<p>Somme des totaux des commandes confirmées ou terminées, déjà nets des remises. Période : <?= htmlspecialchars($periode['libelle'], ENT_QUOTES, 'UTF-8') ?>. Source : commandes.</p>
		<p><a href="/commandes">Voir les commandes</a></p>
	</article>
	<article>
		<h2>Commandes en attente</h2>
		<p data-indicateur="commandes_en_attente" data-valeur="<?= (int) $indicateurs['commandes_en_attente'] ?>"><?= (int) $indicateurs['commandes_en_attente'] ?></p>
		<p>Commandes au statut « en_attente », toutes dates. Source : commandes.</p>
		<p><a href="/commandes">Voir les commandes</a></p>
	</article>
	<article>
		<h2>Devis à traiter</h2>
		<p data-indicateur="devis_a_traiter" data-valeur="<?= (int) $indicateurs['devis_a_traiter'] ?>"><?= (int) $indicateurs['devis_a_traiter'] ?></p>
		<p>Demandes de devis au statut « en_attente », toutes dates. Source : devis.</p>
		<p><a href="/devis">Traiter les demandes de devis</a></p>
	</article>
	<article>
		<h2>Taux de conversion</h2>
		<p data-indicateur="taux_conversion" data-valeur="<?= htmlspecialchars($tauxBrut, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tauxAffiche, ENT_QUOTES, 'UTF-8') ?></p>
		<p>Devis acceptés ÷ devis proposés (envoyés, acceptés, refusés ou expirés). Période : <?= htmlspecialchars($periode['libelle'], ENT_QUOTES, 'UTF-8') ?>. Sans devis proposé : « — ». Source : devis.</p>
		<p><a href="/devis">Voir les devis</a></p>
	</article>
</section>
<p>Données calculées le <?= htmlspecialchars($dateCalcul->format('d/m/Y à H:i'), ENT_QUOTES, 'UTF-8') ?> (heure de Madagascar). Source : table commandes.</p>

<section>
	<h2>Évolution du chiffre d’affaires</h2>
	<p>Chiffre d’affaires par jour local, en Ariary, pour <?= htmlspecialchars($periode['libelle'], ENT_QUOTES, 'UTF-8') ?>.</p>
	<?php if ($graphiqueCa === ''): ?>
		<p>Aucune vente sur cette période. Changez la période pour consulter d’autres ventes.</p>
	<?php else: ?>
		<?= $graphiqueCa ?>
		<details>
			<summary>Voir les données</summary>
			<table>
				<thead><tr><th>Date</th><th>Chiffre d’affaires</th></tr></thead>
				<tbody><?php foreach ($pointsCa as $point): ?>
					<tr><td><?= htmlspecialchars($datePoint($point['date']), ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((int) $point['valeur'], 0, ',', ' ') ?> Ar</td></tr>
				<?php endforeach; ?></tbody>
			</table>
		</details>
	<?php endif; ?>
</section>

<section>
	<h2>Quantités vendues par marque</h2>
	<p>Quantités des lignes de commandes confirmées ou terminées pour <?= htmlspecialchars($periode['libelle'], ENT_QUOTES, 'UTF-8') ?> ; cinq marques au maximum.</p>
	<?php if ($graphiqueMarques === ''): ?>
		<p>Aucune vente sur cette période. Changez la période pour consulter d’autres ventes.</p>
	<?php else: ?>
		<?= $graphiqueMarques ?>
		<details>
			<summary>Voir les données</summary>
			<table>
				<thead><tr><th>Marque</th><th>Quantité vendue</th></tr></thead>
				<tbody><?php foreach ($ventesMarques as $ligne): ?>
					<tr><td><?= htmlspecialchars($ligne['marque'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $ligne['quantite'] ?></td></tr>
				<?php endforeach; ?></tbody>
			</table>
		</details>
	<?php endif; ?>
</section>

<section aria-labelledby="titre-alertes">
	<h2 id="titre-alertes">À surveiller</h2>
	<?php if ($alertes['devis_a_expirer'] === 0 && $alertes['commandes_anciennes'] === 0): ?>
		<p>Rien à signaler.</p>
	<?php else: ?>
		<ul>
			<?php if ($alertes['devis_a_expirer'] > 0): ?>
				<li><?= (int) $alertes['devis_a_expirer'] ?> devis envoyés arrivent à échéance dans les <?= (int) \app\models\TableauDeBord::ALERTE_DEVIS_JOURS ?> prochains jours. <a href="/devis">Consulter les devis</a></li>
			<?php endif; ?>
			<?php if ($alertes['commandes_anciennes'] > 0): ?>
				<li><?= (int) $alertes['commandes_anciennes'] ?> commandes en attente datent de plus de <?= (int) \app\models\TableauDeBord::ALERTE_COMMANDE_JOURS ?> jours. <a href="/commandes">Consulter les commandes</a></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>
</section>

<nav aria-label="Raccourcis du gestionnaire">
	<h2>Raccourcis</h2>
	<ul>
		<li><a href="/devis">Traiter les demandes de devis</a></li>
		<li><a href="/commandes">Voir les commandes</a></li>
		<li><a href="/commandes/create">Nouvelle commande</a></li>
	</ul>
</nav>
