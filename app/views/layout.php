<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($titre ?? 'iLook', ENT_QUOTES, 'UTF-8') ?></title>
	<link rel="stylesheet" href="/css/app.css">
</head>
<body>
	<header>
		<a href="/">Accueil</a>
		<?php if (isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])): ?>
			<a href="/profil">Mon profil</a>
            <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'administrateur'): ?><a href="/admin/journal">Journal d'audit</a><?php endif; ?>
			<?php if (in_array($_SESSION['utilisateur']['role'] ?? '', ['gestionnaire', 'administrateur'], true)): ?>
				<a href="/tableau-de-bord">Tableau de bord</a>
			<?php endif; ?>
			<a href="/commandes"><?= ($_SESSION['utilisateur']['role'] ?? '') === 'client' ? 'Mes commandes' : 'Commandes' ?></a>
			<a href="/devis">Devis</a>
			<span><?= htmlspecialchars((string) ($_SESSION['utilisateur']['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
			<span><?= htmlspecialchars((string) ($_SESSION['utilisateur']['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
			<form method="post" action="/deconnexion">
				<input type="hidden" name="csrf" value="<?= htmlspecialchars(\app\utils\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
				<button type="submit">Se déconnecter</button>
			</form>
		<?php else: ?>
			<a href="/connexion">Connexion</a>
			<a href="/inscription">Inscription</a>
		<?php endif; ?>
	</header>
	<?php if (isset($_SESSION['flash'])): ?>
		<p role="status"><?= htmlspecialchars((string) $_SESSION['flash'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php unset($_SESSION['flash']); ?>
	<?php endif; ?>
	<?php include __DIR__ . '/components/breadcrumb.php'; ?>
	<main class="contenu-principal">
		<?= $contenu ?>
	</main>
	<?php include __DIR__ . '/components/form_submit_guard.php'; ?>
</body>
</html>
