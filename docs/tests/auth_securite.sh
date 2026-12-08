#!/usr/bin/env bash
set -u

BASE_URL="${BASE_URL:-http://localhost:8000}"
TMP_DIR="$(mktemp -d)"
FAILURES=0
trap 'rm -rf "$TMP_DIR"' EXIT

pass_or_fail() {
    local name="$1" actual="$2" expected="$3"
    if [[ "$actual" == "$expected" ]]; then
        printf 'PASS %-52s code obtenu=%s attendu=%s\n' "$name" "$actual" "$expected"
    else
        printf 'FAIL %-52s code obtenu=%s attendu=%s\n' "$name" "$actual" "$expected"
        FAILURES=$((FAILURES + 1))
    fi
}

check_bool() {
    local name="$1" ok="$2"
    if [[ "$ok" == true ]]; then
        printf 'PASS %s\n' "$name"
    else
        printf 'FAIL %s\n' "$name"
        FAILURES=$((FAILURES + 1))
    fi
}

request() {
    local jar="$1" method="$2" path="$3" body="$4" headers="$5" output="$6"
    local args=(-sS -D "$headers" -o "$output" -w '%{http_code}' -b "$jar" -c "$jar" -X "$method")
    if [[ -n "$body" ]]; then
        args+=(--data "$body")
    fi
    curl "${args[@]}" "$BASE_URL$path"
}

csrf_from() {
    grep -oE 'name="csrf"[[:space:]]+value="[^"]+"' "$1" | head -n 1 | sed -E 's/.*value="([^"]+)"/\1/'
}

session_id() {
    awk '$6 == "PHPSESSID" { print $7 }' "$1" | tail -n 1
}

get_csrf() {
    local jar="$1" path="$2" page="$3" headers="$4"
    local code
    code="$(request "$jar" GET "$path" '' "$headers" "$page")" || return 1
    [[ "$code" == 200 ]] || return 1
    csrf_from "$page"
}

login() {
    local jar="$1" email="$2" password="$3" prefix="$4"
    local csrf code
    csrf="$(get_csrf "$jar" /connexion "$TMP_DIR/$prefix-login.html" "$TMP_DIR/$prefix-login.headers")" || return 1
    code="$(request "$jar" POST /connexion "csrf=$csrf&email=$email&mot_de_passe=$password" "$TMP_DIR/$prefix-post.headers" "$TMP_DIR/$prefix-post.html")" || return 1
    printf '%s' "$code"
}

new_jar() { : > "$1"; }

# 1. Une visiteur est renvoyé vers la connexion.
new_jar "$TMP_DIR/1.jar"
code="$(request "$TMP_DIR/1.jar" GET /clients '' "$TMP_DIR/1.headers" "$TMP_DIR/1.html")"
pass_or_fail '1. Visiteur GET /clients' "$code" 302
check_bool '1. Location pointe vers /connexion' "$(grep -qiE '^Location: .*/connexion' "$TMP_DIR/1.headers" && echo true || echo false)"

# 2. Connexion valide, attributs du cookie et renouvellement de session.
new_jar "$TMP_DIR/2.jar"
csrf="$(get_csrf "$TMP_DIR/2.jar" /connexion "$TMP_DIR/2-login.html" "$TMP_DIR/2-login.headers")"
before_id="$(session_id "$TMP_DIR/2.jar")"
code="$(request "$TMP_DIR/2.jar" POST /connexion "csrf=$csrf&email=sarah%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/2-post.headers" "$TMP_DIR/2-post.html")"
pass_or_fail '2. Connexion valide' "$code" 302
set_cookie="$(grep -i '^Set-Cookie: PHPSESSID=' "$TMP_DIR/2-post.headers" | tail -n 1)"
check_bool '2. Cookie PHPSESSID HttpOnly et SameSite' "$(grep -qi 'HttpOnly' <<<"$set_cookie" && grep -qi 'SameSite=' <<<"$set_cookie" && echo true || echo false)"
after_id="$(session_id "$TMP_DIR/2.jar")"
check_bool '2. Identifiant de session renouvelé' "$( [[ -n "$before_id" && -n "$after_id" && "$before_id" != "$after_id" ]] && echo true || echo false )"

# 3. Un mauvais mot de passe et un e-mail inconnu donnent la même réponse.
new_jar "$TMP_DIR/3a.jar"
csrf="$(get_csrf "$TMP_DIR/3a.jar" /connexion "$TMP_DIR/3a-login.html" "$TMP_DIR/3a-login.headers")"
code_a="$(request "$TMP_DIR/3a.jar" POST /connexion "csrf=$csrf&email=sarah%40ilook.test&mot_de_passe=Incorrect123" "$TMP_DIR/3a.headers" "$TMP_DIR/3a.html")"
new_jar "$TMP_DIR/3b.jar"
csrf="$(get_csrf "$TMP_DIR/3b.jar" /connexion "$TMP_DIR/3b-login.html" "$TMP_DIR/3b-login.headers")"
code_b="$(request "$TMP_DIR/3b.jar" POST /connexion "csrf=$csrf&email=inconnu%40ilook.test&mot_de_passe=Incorrect123" "$TMP_DIR/3b.headers" "$TMP_DIR/3b.html")"
pass_or_fail '3. Mauvais mot de passe' "$code_a" 200
pass_or_fail '3. E-mail inconnu' "$code_b" 200
check_bool '3. Même code et même message générique' "$( [[ "$code_a" == "$code_b" ]] && grep -Fq 'E-mail ou mot de passe incorrect.' "$TMP_DIR/3a.html" && grep -Fq 'E-mail ou mot de passe incorrect.' "$TMP_DIR/3b.html" && echo true || echo false )"

# 4. Une injection SQL dans l'e-mail ne connecte aucun compte.
new_jar "$TMP_DIR/4.jar"
csrf="$(get_csrf "$TMP_DIR/4.jar" /connexion "$TMP_DIR/4-login.html" "$TMP_DIR/4-login.headers")"
code="$(curl -sS -D "$TMP_DIR/4.headers" -o "$TMP_DIR/4.html" -w '%{http_code}' -b "$TMP_DIR/4.jar" -c "$TMP_DIR/4.jar" -X POST --data-urlencode "csrf=$csrf" --data-urlencode "email=' OR 1=1 --" --data-urlencode 'mot_de_passe=Demo123!' "$BASE_URL/connexion")"
pass_or_fail '4. Injection SQL dans l’e-mail refusée' "$code" 200
check_bool '4. Message d’identifiants incorrects' "$(grep -Fq 'E-mail ou mot de passe incorrect.' "$TMP_DIR/4.html" && echo true || echo false)"

# 5. Les accès du rôle client sont limités à sa fiche.
new_jar "$TMP_DIR/5.jar"
csrf="$(get_csrf "$TMP_DIR/5.jar" /connexion "$TMP_DIR/5-login.html" "$TMP_DIR/5-login.headers")"
code="$(request "$TMP_DIR/5.jar" POST /connexion "csrf=$csrf&email=sarah%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/5-post.headers" "$TMP_DIR/5-post.html")"
pass_or_fail '5. Connexion cliente' "$code" 302
code="$(request "$TMP_DIR/5.jar" GET /clients '' "$TMP_DIR/5-list.headers" "$TMP_DIR/5-list.html")"
pass_or_fail '5. Cliente GET /clients' "$code" 403
code="$(request "$TMP_DIR/5.jar" GET /clients/create '' "$TMP_DIR/5-create.headers" "$TMP_DIR/5-create.html")"
pass_or_fail '5. Cliente GET /clients/create' "$code" 403
csrf="$(csrf_from "$TMP_DIR/5-login.html")"
code="$(request "$TMP_DIR/5.jar" POST /clients "csrf=$csrf&prenom=Test&nom_famille=Refus&telephone=0340000000" "$TMP_DIR/5-store.headers" "$TMP_DIR/5-store.html")"
pass_or_fail '5. Cliente POST /clients' "$code" 403
code="$(request "$TMP_DIR/5.jar" GET /clients/1 '' "$TMP_DIR/5-own.headers" "$TMP_DIR/5-own.html")"
pass_or_fail '5. Cliente GET sa fiche' "$code" 200

# 6. Un client ne peut consulter la fiche créée par un gestionnaire.
new_jar "$TMP_DIR/6-manager.jar"
csrf="$(get_csrf "$TMP_DIR/6-manager.jar" /connexion "$TMP_DIR/6m-login.html" "$TMP_DIR/6m-login.headers")"
code="$(request "$TMP_DIR/6-manager.jar" POST /connexion "csrf=$csrf&email=jean%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/6m-post.headers" "$TMP_DIR/6m-post.html")"
pass_or_fail '6. Connexion gestionnaire' "$code" 302
code="$(request "$TMP_DIR/6-manager.jar" GET /clients/create '' "$TMP_DIR/6-create.headers" "$TMP_DIR/6-create.html")"
csrf="$(csrf_from "$TMP_DIR/6-create.html")"
code="$(curl -sS -D "$TMP_DIR/6-store.headers" -o "$TMP_DIR/6-store.html" -w '%{http_code}' -b "$TMP_DIR/6-manager.jar" -c "$TMP_DIR/6-manager.jar" -X POST --data-urlencode "csrf=$csrf" --data-urlencode 'prenom=Fiche' --data-urlencode 'nom_famille=Privee' --data-urlencode 'telephone=0340000066' "$BASE_URL/clients")"
location="$(grep -i '^Location:' "$TMP_DIR/6-store.headers" | tail -n 1 | tr -d '\r' | sed -E 's#.*(/clients/[0-9]+).*#\1#')"
check_bool '6. Gestionnaire crée une fiche' "$( [[ "$code" == 302 && "$location" =~ ^/clients/[0-9]+$ ]] && echo true || echo false )"
new_jar "$TMP_DIR/6-client.jar"
csrf="$(get_csrf "$TMP_DIR/6-client.jar" /connexion "$TMP_DIR/6c-login.html" "$TMP_DIR/6c-login.headers")"
code="$(request "$TMP_DIR/6-client.jar" POST /connexion "csrf=$csrf&email=sarah%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/6c-post.headers" "$TMP_DIR/6c-post.html")"
code="$(request "$TMP_DIR/6-client.jar" GET "$location" '' "$TMP_DIR/6-owned.headers" "$TMP_DIR/6-owned.html")"
pass_or_fail '6. Cliente GET fiche d’un autre compte' "$code" 403

# 7. Le gestionnaire lit les clients, mais la création exige un jeton CSRF.
new_jar "$TMP_DIR/7.jar"
code="$(login "$TMP_DIR/7.jar" jean%40ilook.test 'Demo123%21' 7)"
pass_or_fail '7. Connexion gestionnaire' "$code" 302
code="$(request "$TMP_DIR/7.jar" GET /clients '' "$TMP_DIR/7-list.headers" "$TMP_DIR/7-list.html")"
pass_or_fail '7. Gestionnaire GET /clients' "$code" 200
code="$(request "$TMP_DIR/7.jar" POST /clients 'prenom=Sans&nom_famille=Jeton&telephone=0340000000' "$TMP_DIR/7-store.headers" "$TMP_DIR/7-store.html")"
pass_or_fail '7. Gestionnaire POST sans CSRF' "$code" 403

# 8. L'administrateur lit la liste et l'API, mais pas le formulaire gestionnaire.
new_jar "$TMP_DIR/8.jar"
code="$(login "$TMP_DIR/8.jar" admin%40ilook.test 'Demo123%21' 8)"
pass_or_fail '8. Connexion administrateur' "$code" 302
code="$(request "$TMP_DIR/8.jar" GET /clients '' "$TMP_DIR/8-list.headers" "$TMP_DIR/8-list.html")"
pass_or_fail '8. Administrateur GET /clients' "$code" 200
code="$(request "$TMP_DIR/8.jar" GET /clients/create '' "$TMP_DIR/8-create.headers" "$TMP_DIR/8-create.html")"
pass_or_fail '8. Administrateur GET /clients/create' "$code" 403
code="$(request "$TMP_DIR/8.jar" GET /api/users '' "$TMP_DIR/8-api.headers" "$TMP_DIR/8-api.html")"
pass_or_fail '8. Administrateur GET /api/users' "$code" 200

# 9. Le rôle fourni par le formulaire d’inscription est ignoré.
new_jar "$TMP_DIR/9.jar"
csrf="$(get_csrf "$TMP_DIR/9.jar" /inscription "$TMP_DIR/9-register.html" "$TMP_DIR/9-register.headers")"
email="securite$(date +%s)@ilook.test"
code="$(curl -sS -D "$TMP_DIR/9-register-post.headers" -o "$TMP_DIR/9-register-post.html" -w '%{http_code}' -b "$TMP_DIR/9.jar" -c "$TMP_DIR/9.jar" -X POST --data-urlencode "csrf=$csrf" --data-urlencode 'prenom=Test' --data-urlencode 'nom_famille=Role' --data-urlencode "email=$email" --data-urlencode 'mot_de_passe=Motdepasse123' --data-urlencode 'confirmation=Motdepasse123' --data-urlencode 'role=administrateur' "$BASE_URL/inscription")"
pass_or_fail '9. Inscription avec rôle falsifié' "$code" 302
code="$(login "$TMP_DIR/9.jar" "$email" 'Motdepasse123' 9)"
pass_or_fail '9. Connexion compte inscrit' "$code" 302
code="$(request "$TMP_DIR/9.jar" GET /clients '' "$TMP_DIR/9-list.headers" "$TMP_DIR/9-list.html")"
pass_or_fail '9. Compte inscrit reste client' "$code" 403

# 10. La déconnexion est POST avec CSRF et détruit la session.
new_jar "$TMP_DIR/10.jar"
csrf="$(get_csrf "$TMP_DIR/10.jar" /connexion "$TMP_DIR/10-login.html" "$TMP_DIR/10-login.headers")"
code="$(request "$TMP_DIR/10.jar" POST /connexion "csrf=$csrf&email=jean%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/10-post.headers" "$TMP_DIR/10-post.html")"
pass_or_fail '10. Connexion avant déconnexion' "$code" 302
csrf="$(csrf_from "$TMP_DIR/10-login.html")"
code="$(request "$TMP_DIR/10.jar" POST /deconnexion "csrf=$csrf" "$TMP_DIR/10-logout.headers" "$TMP_DIR/10-logout.html")"
pass_or_fail '10. Déconnexion avec CSRF' "$code" 302
check_bool '10. Redirection après déconnexion vers /connexion' "$(grep -qiE '^Location: .*/connexion' "$TMP_DIR/10-logout.headers" && echo true || echo false)"
code="$(request "$TMP_DIR/10.jar" GET /clients '' "$TMP_DIR/10-clients.headers" "$TMP_DIR/10-clients.html")"
pass_or_fail '10. Session déconnectée GET /clients' "$code" 302
code="$(request "$TMP_DIR/10.jar" GET /deconnexion '' "$TMP_DIR/10-get-logout.headers" "$TMP_DIR/10-get-logout.html")"
check_bool '10. GET /deconnexion refusé' "$( [[ "$code" == 404 || "$code" == 405 ]] && echo true || echo false )"
new_jar "$TMP_DIR/10-no-csrf.jar"
csrf="$(get_csrf "$TMP_DIR/10-no-csrf.jar" /connexion "$TMP_DIR/10nc-login.html" "$TMP_DIR/10nc-login.headers")"
code="$(request "$TMP_DIR/10-no-csrf.jar" POST /connexion "csrf=$csrf&email=jean%40ilook.test&mot_de_passe=Demo123%21" "$TMP_DIR/10nc-post.headers" "$TMP_DIR/10nc-post.html")"
code="$(request "$TMP_DIR/10-no-csrf.jar" POST /deconnexion '' "$TMP_DIR/10-no-csrf.headers" "$TMP_DIR/10-no-csrf.html")"
pass_or_fail '10. POST /deconnexion sans CSRF refusé' "$code" 302
code="$(request "$TMP_DIR/10-no-csrf.jar" GET / '' "$TMP_DIR/10-no-csrf-follow.headers" "$TMP_DIR/10-no-csrf-follow.html")"
check_bool '10. Message Action refusée.' "$(grep -Fq 'Action refusée.' "$TMP_DIR/10-no-csrf-follow.html" && echo true || echo false)"

printf '\nÉchecs : %s\n' "$FAILURES"
(( FAILURES == 0 ))
