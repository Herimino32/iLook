<h1>Inscription</h1>
<?php
$erreurPour = static function (string $champ) use ($erreurs): string {
	return isset($erreurs[$champ]) && is_string($erreurs[$champ])
		? $erreurs[$champ]
		: '';
};
?>
<?php if ($erreurs !== []): ?>
	<div role="alert">
		<ul>
			<?php foreach ($erreurs as $erreur): ?>
				<li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>
<form method="post" action="/inscription">
	<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
	<div>
		<label for="prenom">Prénom</label>
		<input id="prenom" name="prenom" type="text" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($ancien['prenom'], ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('prenom') !== '' ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
		<?php if ($erreurPour('prenom') !== ''): ?><p id="erreur-prenom" role="alert"><?= htmlspecialchars($erreurPour('prenom'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
	</div>
	<div>
		<label for="nom_famille">Nom</label>
		<input id="nom_famille" name="nom_famille" type="text" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($ancien['nom_famille'], ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('nom_famille') !== '' ? 'aria-invalid="true" aria-describedby="erreur-nom_famille"' : '' ?>>
		<?php if ($erreurPour('nom_famille') !== ''): ?><p id="erreur-nom_famille" role="alert"><?= htmlspecialchars($erreurPour('nom_famille'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
	</div>
	<div>
		<label for="email">E-mail</label>
		<input id="email" name="email" type="email" autocomplete="email" maxlength="150" required value="<?= htmlspecialchars($ancien['email'], ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('email') !== '' ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
		<?php if ($erreurPour('email') !== ''): ?><p id="erreur-email" role="alert"><?= htmlspecialchars($erreurPour('email'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
	</div>
	<div>
		<label for="mot_de_passe">Mot de passe</label>
		<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" required <?= $erreurPour('mot_de_passe') !== '' ? 'aria-invalid="true" aria-describedby="erreur-mot_de_passe"' : '' ?>>
		<?php if ($erreurPour('mot_de_passe') !== ''): ?><p id="erreur-mot_de_passe" role="alert"><?= htmlspecialchars($erreurPour('mot_de_passe'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
	</div>
	<div>
		<label for="confirmation">Confirmer le mot de passe</label>
		<input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required <?= $erreurPour('confirmation') !== '' ? 'aria-invalid="true" aria-describedby="erreur-confirmation"' : '' ?>>
		<?php if ($erreurPour('confirmation') !== ''): ?><p id="erreur-confirmation" role="alert"><?= htmlspecialchars($erreurPour('confirmation'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
	</div>
	<button type="submit">Créer mon compte</button>
</form>
