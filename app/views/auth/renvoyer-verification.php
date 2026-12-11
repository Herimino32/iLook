<h1>Renvoyer le lien de vérification</h1>
<p>Un nouveau lien sera généré si l'adresse correspond à un compte qui n'est pas encore vérifié.</p>
<form method="post" action="/verification/renvoyer"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf,ENT_QUOTES,'UTF-8') ?>"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" required maxlength="150"><button type="submit">Renvoyer le lien</button></form>
