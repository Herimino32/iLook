<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($titre ?? 'iLook', ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
	<header>
		<a href="/">Accueil</a>
		<a href="/connexion">Connexion</a>
		<a href="/inscription">Inscription</a>
	</header>
	<?php if (isset($_SESSION['flash'])): ?>
		<p role="status"><?= htmlspecialchars((string) $_SESSION['flash'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php unset($_SESSION['flash']); ?>
	<?php endif; ?>
	<main>
		<?= $contenu ?>
	</main>
</body>
</html>
