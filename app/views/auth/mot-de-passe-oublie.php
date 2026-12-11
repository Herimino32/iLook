<h1>Mot de passe oublié</h1>
<?php if (!empty($erreurs)): ?><div role="alert"><ul><?php foreach($erreurs as $e): ?><li><?= htmlspecialchars($e,ENT_QUOTES,'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<p>Indiquez l'adresse e-mail associée à votre compte. Si elle existe, un lien sera généré.</p>
<form method="post" action="/mot-de-passe/oublie"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf,ENT_QUOTES,'UTF-8') ?>"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" required maxlength="150"><button type="submit">Envoyer le lien</button></form>
<p><a href="/connexion">Retour à la connexion</a></p>
