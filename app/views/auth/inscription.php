<h1>Inscription</h1>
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
		<input id="prenom" name="prenom" type="text" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($ancien['prenom'], ENT_QUOTES, 'UTF-8') ?>">
	</div>
	<div>
		<label for="nom_famille">Nom</label>
		<input id="nom_famille" name="nom_famille" type="text" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($ancien['nom_famille'], ENT_QUOTES, 'UTF-8') ?>">
	</div>
	<div>
		<label for="email">E-mail</label>
		<input id="email" name="email" type="email" autocomplete="email" maxlength="150" required value="<?= htmlspecialchars($ancien['email'], ENT_QUOTES, 'UTF-8') ?>">
	</div>
	<div>
		<label for="mot_de_passe">Mot de passe</label>
		<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" required>
	</div>
	<div>
		<label for="confirmation">Confirmer le mot de passe</label>
		<input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required>
	</div>
	<button type="submit">Créer mon compte</button>
</form>
