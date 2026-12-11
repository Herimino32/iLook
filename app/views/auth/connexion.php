<h1>Connexion</h1>
<?php if ($erreurs !== []): ?>
	<div role="alert">
		<ul>
			<?php foreach ($erreurs as $erreur): ?>
				<li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>
<form method="post" action="/connexion">
	<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
	<div>
		<label for="email">E-mail</label>
		<input id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars($ancien['email'], ENT_QUOTES, 'UTF-8') ?>">
	</div>
	<div>
		<label for="mot_de_passe">Mot de passe</label>
		<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required>
	</div>
	<button type="submit">Se connecter</button>
</form>
<p><a href="/inscription">Créer un compte</a></p>

<p><a href="/mot-de-passe/oublie">Mot de passe oublié ?</a></p>
<p><a href="/verification/renvoyer">Renvoyer le lien de vérification</a></p>
