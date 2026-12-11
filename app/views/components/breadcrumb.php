<?php
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$segments = array_values(array_filter(explode('/', trim($chemin, '/')), 'strlen'));
$premier = $segments[0] ?? '';
$libelles = [
	'products' => 'Produits',
	'clients' => 'Clients',
	'commandes' => 'Commandes',
	'devis' => 'Devis',
	'profil' => 'Mon profil',
	'tableau-de-bord' => 'Tableau de bord',
	'inscription' => 'Inscription',
	'connexion' => 'Connexion',
	'supprimes' => 'Éléments supprimés',
	'create' => 'Nouvel élément',
	'edit' => 'Modification',
];
if ($premier !== '' && !in_array($premier, ['inscription', 'connexion'], true)) {
	$elements = [['label' => 'Accueil', 'url' => '/']];
	$url = '';
	foreach ($segments as $index => $segment) {
		$url .= '/' . rawurlencode($segment);
		$label = $libelles[$segment] ?? null;
		if ($label === null && ctype_digit($segment)) {
			$label = 'Détail #' . $segment;
		}
		if ($label === null) {
			continue;
		}
		$elements[] = ['label' => $label, 'url' => $url];
	}
	if (count($elements) > 1):
?>
<nav class="fil-ariane" aria-label="Fil d’Ariane">
	<ol>
		<?php foreach ($elements as $index => $element): ?>
			<li>
				<?php if ($index === count($elements) - 1): ?>
					<span aria-current="page"><?= htmlspecialchars($element['label'], ENT_QUOTES, 'UTF-8') ?></span>
				<?php else: ?>
					<a href="<?= htmlspecialchars($element['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($element['label'], ENT_QUOTES, 'UTF-8') ?></a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
<?php
	endif;
}
