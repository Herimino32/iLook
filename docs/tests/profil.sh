#!/usr/bin/env bash
set -u

BASE_URL="${BASE_URL:-http://localhost:8000}"
TMP_DIR="$(mktemp -d)"
FAILURES=0
STAMP="$(date +%Y%m%d%H%M%S)"
EMAIL="profil-$STAMP@ilook.test"
EMAIL_FINAL="profil-final-$STAMP@ilook.test"
PASS_OLD='ProfilInitial2026!'
PASS_NEW='ProfilNouveau2026!'
trap 'rm -rf "$TMP_DIR"' EXIT

check_code() {
	local label="$1" actual="$2" expected="$3"
	if [[ "$actual" == "$expected" ]]; then
		printf 'PASS %-54s reçu=%s attendu=%s\n' "$label" "$actual" "$expected"
	else
		printf 'FAIL %-54s reçu=%s attendu=%s\n' "$label" "$actual" "$expected"
		FAILURES=$((FAILURES + 1))
	fi
}

check_bool() {
	local label="$1" ok="$2"
	if [[ "$ok" == true ]]; then printf 'PASS %s\n' "$label"; else printf 'FAIL %s\n' "$label"; FAILURES=$((FAILURES + 1)); fi
}

request() {
	local jar="$1" method="$2" path="$3" prefix="$4"
	shift 4
	local args=(-sS -D "$TMP_DIR/$prefix.headers" -o "$TMP_DIR/$prefix.html" -w '%{http_code}' -b "$jar" -c "$jar" -X "$method")
	for field in "$@"; do args+=(--data-urlencode "$field"); done
	curl "${args[@]}" "$BASE_URL$path"
}

csrf_from() { grep -oE 'name="csrf"[[:space:]]+value="[^"]+"' "$1" | head -n 1 | sed -E 's/.*value="([^"]+)"/\1/'; }

get_csrf() {
	local jar="$1" path="$2" prefix="$3" code
	code="$(request "$jar" GET "$path" "$prefix")"
	[[ "$code" == 200 ]] || return 1
	csrf_from "$TMP_DIR/$prefix.html"
}

login() {
	local jar="$1" email="$2" password="$3" prefix="$4" csrf
	csrf="$(get_csrf "$jar" /connexion "$prefix-form")" || { echo 0; return; }
	request "$jar" POST /connexion "$prefix-post" "csrf=$csrf" "email=$email" "mot_de_passe=$password"
}

# Accès visiteur.
: > "$TMP_DIR/visitor.jar"
code="$(request "$TMP_DIR/visitor.jar" GET /profil visitor)"
check_code 'Visiteur GET /profil' "$code" 302
check_bool 'Redirection vers /connexion' "$(grep -qiE '^Location: .*/connexion' "$TMP_DIR/visitor.headers" && echo true || echo false)"

# Compte temporaire : les comptes seed ne sont jamais écrits.
: > "$TMP_DIR/test.jar"
csrf="$(get_csrf "$TMP_DIR/test.jar" /inscription register-form)"
code="$(request "$TMP_DIR/test.jar" POST /inscription register-post "csrf=$csrf" 'prenom=Profil' 'nom_famille=Test' "email=$EMAIL" "mot_de_passe=$PASS_OLD" "confirmation=$PASS_OLD")"
check_code 'Inscription du compte de test' "$code" 302
code="$(login "$TMP_DIR/test.jar" "$EMAIL" "$PASS_OLD" test-login)"
check_code 'Connexion au compte de test' "$code" 302
code="$(request "$TMP_DIR/test.jar" GET /profil first-profile)"
check_code 'Compte connecté GET /profil' "$code" 200
check_bool 'Nom, e-mail, rôle texte, deux formulaires et CSRF sans champ role' "$(grep -q 'Profil Test' "$TMP_DIR/first-profile.html" && grep -q "$EMAIL" "$TMP_DIR/first-profile.html" && grep -q 'Rôle :' "$TMP_DIR/first-profile.html" && [[ "$(grep -o '<form ' "$TMP_DIR/first-profile.html" | wc -l)" -ge 2 ]] && [[ "$(grep -o 'name="csrf"' "$TMP_DIR/first-profile.html" | wc -l)" -ge 2 ]] && ! grep -q 'name="role"' "$TMP_DIR/first-profile.html" && echo true || echo false)"
check_bool 'Content-Security-Policy présente' "$(grep -qi '^Content-Security-Policy:' "$TMP_DIR/first-profile.headers" && echo true || echo false)"
check_bool 'Page sans style inline, script sans nonce ni URL externe' "$( ! grep -Eiq '[[:space:]]style[[:space:]]*=' "$TMP_DIR/first-profile.html" && ! grep -Piq '<script(?![^>]*\bnonce=)' "$TMP_DIR/first-profile.html" && ! grep -Eiq 'https?://' "$TMP_DIR/first-profile.html" && echo true || echo false)"

# CSRF requis pour les deux modifications.
code="$(request "$TMP_DIR/test.jar" POST /profil no-csrf-profile 'nom=SansJeton')"
check_code 'POST profil sans CSRF' "$code" 403
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe no-csrf-password 'nouveau=ProfilNouveau2026!' 'confirmation=ProfilNouveau2026!')"
check_code 'POST mot de passe sans CSRF' "$code" 403

# Changement du nom seul.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil name-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil name-update "csrf=$csrf" 'nom=Profil Test Renomme' "email=$EMAIL")"
check_code 'Changement du nom seul' "$code" 302
request "$TMP_DIR/test.jar" GET /profil name-view >/dev/null
check_bool 'Nouveau nom affiché' "$(grep -q 'Profil Test Renomme' "$TMP_DIR/name-view.html" && echo true || echo false)"

# Validation de l’e-mail.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil invalid-email-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil invalid-email "csrf=$csrf" 'nom=Profil Test Renomme' 'email=pas-une-adresse')"
check_code 'E-mail invalide' "$code" 200
check_bool 'Erreur e-mail affichée' "$(grep -qi 'adresse e-mail est invalide' "$TMP_DIR/invalid-email.html" && echo true || echo false)"

csrf="$(get_csrf "$TMP_DIR/test.jar" /profil duplicate-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil duplicate-email "csrf=$csrf" 'nom=Profil Test Renomme' 'email=jean@ilook.test')"
check_code 'E-mail de Jean déjà pris' "$code" 200
check_bool 'Erreur adresse déjà utilisée' "$(grep -q 'Cette adresse e-mail est déjà utilisée.' "$TMP_DIR/duplicate-email.html" && echo true || echo false)"
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil duplicate-upper-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil duplicate-upper "csrf=$csrf" 'nom=Profil Test Renomme' 'email=JEAN@ILOOK.TEST')"
check_code 'E-mail de Jean déjà pris en majuscules' "$code" 200
check_bool 'Collision insensible à la casse' "$(grep -q 'Cette adresse e-mail est déjà utilisée.' "$TMP_DIR/duplicate-upper.html" && echo true || echo false)"

# Changement d’e-mail exige l’ancien mot de passe.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil email-missing-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil email-missing "csrf=$csrf" 'nom=Profil Test Renomme' "email=$EMAIL_FINAL")"
check_code 'Changement e-mail sans mot de passe' "$code" 200
check_bool 'Ancien mot de passe requis' "$(grep -q 'mot de passe actuel est obligatoire' "$TMP_DIR/email-missing.html" && echo true || echo false)"
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil email-wrong-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil email-wrong "csrf=$csrf" 'nom=Profil Test Renomme' "email=$EMAIL_FINAL" 'mot_de_passe_actuel=Incorrect!')"
check_code 'Changement e-mail avec mauvais mot de passe' "$code" 200
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil email-good-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil email-good "csrf=$csrf" 'nom=Profil Test Renomme' "email=$EMAIL_FINAL" "mot_de_passe_actuel=$PASS_OLD")"
check_code 'Changement e-mail avec bon mot de passe' "$code" 302
code="$(request "$TMP_DIR/test.jar" GET /profil email-view)"
check_bool 'Nouvel e-mail affiché' "$(grep -q "$EMAIL_FINAL" "$TMP_DIR/email-view.html" && echo true || echo false)"
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil email-logout-form)"
code="$(request "$TMP_DIR/test.jar" POST /deconnexion email-logout "csrf=$csrf")"
check_code 'Déconnexion avant test du nouvel e-mail' "$code" 302
code="$(login "$TMP_DIR/test.jar" "$EMAIL_FINAL" "$PASS_OLD" email-login)"
check_code 'Connexion avec nouvel e-mail' "$code" 302

# Les champs role sont ignorés dans les deux formulaires.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil role-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil role-update "csrf=$csrf" 'nom=Profil Test Renomme' "email=$EMAIL_FINAL" 'role=administrateur' 'role=gestionnaire')"
check_code 'Rôle falsifié et répété dans le profil' "$code" 302
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil role-password-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe role-password "csrf=$csrf" 'role=administrateur' 'role=gestionnaire')"
check_code 'Rôle falsifié dans le changement mot de passe' "$code" 200
code="$(request "$TMP_DIR/test.jar" GET /tableau-de-bord role-dashboard)"
check_code 'Rôle client ne peut ouvrir le tableau de bord' "$code" 403
code="$(request "$TMP_DIR/test.jar" GET /clients role-clients)"
check_code 'Rôle client ne peut ouvrir la liste des clients' "$code" 403
code="$(request "$TMP_DIR/test.jar" GET /commandes/create role-order)"
check_code 'Rôle client ne peut créer une commande' "$code" 403
code="$(request "$TMP_DIR/test.jar" GET /profil role-view)"
check_bool 'Rôle affiché toujours client' "$(grep -q 'Rôle : <strong>client</strong>' "$TMP_DIR/role-view.html" && echo true || echo false)"

# Les paramètres d’identité envoyés par le client n’influencent pas le compte ciblé.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil forged-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil forged-update "csrf=$csrf" 'nom=Profil Cible Correcte' "email=$EMAIL_FINAL" 'id=1' 'utilisateur_id=1' 'user_id=1')"
check_code 'Identifiants de compte falsifiés' "$code" 302
request "$TMP_DIR/test.jar" GET /profil forged-view >/dev/null
check_bool 'Seul le compte de la session est modifié' "$(grep -q 'Profil Cible Correcte' "$TMP_DIR/forged-view.html" && echo true || echo false)"
: > "$TMP_DIR/sarah.jar"
code="$(login "$TMP_DIR/sarah.jar" sarah@ilook.test Demo123! sarah-login)"
check_code 'Connexion Sarah après falsification' "$code" 302
request "$TMP_DIR/sarah.jar" GET /profil sarah-view >/dev/null
check_bool 'Le profil Sarah est intact' "$(grep -q 'Sarah Rabe' "$TMP_DIR/sarah-view.html" && grep -q 'sarah@ilook.test' "$TMP_DIR/sarah-view.html" && echo true || echo false)"

# Contrôles du changement de mot de passe.
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil password-old-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe password-old-wrong "csrf=$csrf" 'mot_de_passe_actuel=FauxMotDePasse!' "nouveau=$PASS_NEW" "confirmation=$PASS_NEW")"
check_code 'Ancien mot de passe incorrect' "$code" 200
check_bool 'Erreur sur ancien mot de passe' "$(grep -q 'Mot de passe actuel incorrect.' "$TMP_DIR/password-old-wrong.html" && echo true || echo false)"
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil password-confirm-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe password-confirm-wrong "csrf=$csrf" "mot_de_passe_actuel=$PASS_OLD" "nouveau=$PASS_NEW" 'confirmation=AutreMotDePasse2026!')"
check_code 'Confirmation différente' "$code" 200
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil password-short-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe password-short "csrf=$csrf" "mot_de_passe_actuel=$PASS_OLD" 'nouveau=court' 'confirmation=court')"
check_code 'Nouveau mot de passe trop court' "$code" 200
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil password-same-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe password-same "csrf=$csrf" "mot_de_passe_actuel=$PASS_OLD" "nouveau=$PASS_OLD" "confirmation=$PASS_OLD")"
check_code 'Nouveau mot de passe identique à l’ancien' "$code" 200

csrf="$(get_csrf "$TMP_DIR/test.jar" /profil password-valid-form)"
code="$(request "$TMP_DIR/test.jar" POST /profil/mot-de-passe password-valid "csrf=$csrf" "mot_de_passe_actuel=$PASS_OLD" "nouveau=$PASS_NEW" "confirmation=$PASS_NEW")"
check_code 'Changement de mot de passe valide' "$code" 302
csrf="$(get_csrf "$TMP_DIR/test.jar" /profil logout-form)"
code="$(request "$TMP_DIR/test.jar" POST /deconnexion logout "csrf=$csrf")"
check_code 'Déconnexion avant test du nouveau mot de passe' "$code" 302
code="$(login "$TMP_DIR/test.jar" "$EMAIL_FINAL" "$PASS_OLD" old-password-login)"
check_code 'Ancien mot de passe refusé après changement' "$code" 200
check_bool 'Même message pour refus de connexion' "$(grep -q 'E-mail ou mot de passe incorrect.' "$TMP_DIR/old-password-login-post.html" && echo true || echo false)"
code="$(login "$TMP_DIR/test.jar" "$EMAIL_FINAL" "$PASS_NEW" new-password-login)"
check_code 'Nouveau mot de passe accepté' "$code" 302

# Le formulaire n’accepte aucune requête GET de changement de mot de passe.
code="$(request "$TMP_DIR/test.jar" GET /profil/mot-de-passe password-get)"
check_bool 'GET changement mot de passe refusé (404 ou 405)' "$( [[ "$code" == 404 || "$code" == 405 ]] && echo true || echo false)"
check_bool 'Aucune erreur technique dans les réponses testées' "$( ! grep -Eir 'Fatal error|PDOException|Stack trace|/home/[^ ]+\.php' "$TMP_DIR" --include='*.html' && echo true || echo false)"

if (( FAILURES > 0 )); then
	printf '\nÉchec : %s contrôle(s) en erreur.\n' "$FAILURES"
	exit 1
fi
printf '\nTous les contrôles HTTP du profil ont réussi.\n'
