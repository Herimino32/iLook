<?php
$optionsPeriode = [
	'aujourdhui' => 'Aujourd’hui',
	'7j' => '7 derniers jours',
	'30j' => '30 derniers jours',
	'mois' => 'Mois en cours',
	'perso' => 'Période personnalisée',
];
$duAffiche = DateTimeImmutable::createFromFormat('!Y-m-d', $periode['du'])->format('d/m/Y');
$auAffiche = DateTimeImmutable::createFromFormat('!Y-m-d', $periode['au'])->format('d/m/Y');
?>
<nav aria-label="Fil d’Ariane">
	<ol>
		<li><a href="/">Accueil</a></li>
		<li aria-current="page">Tableau de bord</li>
	</ol>
</nav>
<?php if ($periode['erreur'] !== null): ?>
	<p role="alert"><?= htmlspecialchars($periode['erreur'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<form method="get" action="/tableau-de-bord">
	<label for="periode">Période</label>
	<select id="periode" name="periode">
		<?php foreach ($optionsPeriode as $code => $libelleOption): ?>
			<option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $periode['code'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($libelleOption, ENT_QUOTES, 'UTF-8') ?></option>
		<?php endforeach; ?>
	</select>
	<label for="du">Du (pour une période personnalisée)</label>
	<input id="du" type="date" name="du" value="<?= $periode['code'] === 'perso' ? htmlspecialchars($periode['du'], ENT_QUOTES, 'UTF-8') : '' ?>">
	<label for="au">Au (pour une période personnalisée)</label>
	<input id="au" type="date" name="au" value="<?= $periode['code'] === 'perso' ? htmlspecialchars($periode['au'], ENT_QUOTES, 'UTF-8') : '' ?>">
	<button type="submit">Afficher</button>
</form>
<p>Période affichée : <strong><?= htmlspecialchars($periode['libelle'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($duAffiche, ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($auAffiche, ENT_QUOTES, 'UTF-8') ?>).</p>
