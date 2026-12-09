<h1>Tableau de bord — comptes</h1>
<?php require __DIR__ . '/_periode.php'; ?>
<?php $dateCalcul = $maintenant->setTimezone(new DateTimeZone($fuseau)); ?>
<section aria-label="Indicateurs de comptes">
	<h2>Comptes par rôle</h2>
	<ul>
		<li data-indicateur="comptes_clients" data-valeur="<?= (int) $comptes['clients_utilisateurs'] ?>">Clients : <?= (int) $comptes['clients_utilisateurs'] ?></li>
		<li data-indicateur="comptes_gestionnaires" data-valeur="<?= (int) $comptes['gestionnaires'] ?>">Gestionnaires : <?= (int) $comptes['gestionnaires'] ?></li>
		<li data-indicateur="comptes_administrateurs" data-valeur="<?= (int) $comptes['administrateurs'] ?>">Administrateurs : <?= (int) $comptes['administrateurs'] ?></li>
	</ul>
	<p data-indicateur="comptes_crees" data-valeur="<?= (int) $comptes['comptes_crees'] ?>">Comptes créés sur la période : <?= (int) $comptes['comptes_crees'] ?></p>
	<p data-indicateur="nombre_clients" data-valeur="<?= (int) $comptes['nombre_clients'] ?>">Fiches clients : <?= (int) $comptes['nombre_clients'] ?></p>
</section>
<p>Indicateurs de comptes calculés le <?= htmlspecialchars($dateCalcul->format('d/m/Y à H:i'), ENT_QUOTES, 'UTF-8') ?> (heure de Madagascar). Source : tables utilisateurs et clients.</p>
