#!/usr/bin/env bash
set -u

BASE_URL="${BASE_URL:-http://localhost:8000}"
TMP_DIR="$(mktemp -d)"
FAILURES=0
trap 'rm -rf "$TMP_DIR"' EXIT

check_code() {
	local label="$1" actual="$2" expected="$3"
	if [[ "$actual" == "$expected" ]]; then
		printf 'PASS %-56s reçu=%s attendu=%s\n' "$label" "$actual" "$expected"
	else
		printf 'FAIL %-56s reçu=%s attendu=%s\n' "$label" "$actual" "$expected"
		FAILURES=$((FAILURES + 1))
	fi
}

check_bool() {
	local label="$1" ok="$2"
	if [[ "$ok" == true ]]; then
		printf 'PASS %s\n' "$label"
	else
		printf 'FAIL %s\n' "$label"
		FAILURES=$((FAILURES + 1))
	fi
}

request() {
	local jar="$1" method="$2" path="$3" body="$4" headers="$5" output="$6"
	local args=(-sS -D "$headers" -o "$output" -w '%{http_code}' -b "$jar" -c "$jar" -X "$method")
	if [[ -n "$body" ]]; then args+=(--data "$body"); fi
	curl "${args[@]}" "$BASE_URL$path"
}

csrf_from() {
	grep -oE 'name="csrf"[[:space:]]+value="[^"]+"' "$1" | head -n 1 | sed -E 's/.*value="([^"]+)"/\1/'
}

extraire_html_application() {
	local source="$1" destination="$2"
	if grep -Fq '<!-- Tracy Debug Bar -->' "$source"; then
		awk '{ position = index($0, "<!-- Tracy Debug Bar -->"); if (position > 0) { printf "%s", substr($0, 1, position - 1); exit } print }' "$source" > "$destination"
	else
		cp "$source" "$destination"
	fi
}

login() {
	local jar="$1" email="$2" password="$3" prefix="$4"
	local code csrf
	code="$(request "$jar" GET /connexion '' "$TMP_DIR/$prefix-login.headers" "$TMP_DIR/$prefix-login.html")"
	if [[ "$code" != 200 ]]; then echo "$code"; return; fi
	csrf="$(csrf_from "$TMP_DIR/$prefix-login.html")"
	curl -sS -D "$TMP_DIR/$prefix-post.headers" -o "$TMP_DIR/$prefix-post.html" -w '%{http_code}' \
		-b "$jar" -c "$jar" -X POST \
		--data-urlencode "csrf=$csrf" --data-urlencode "email=$email" --data-urlencode "mot_de_passe=$password" \
		"$BASE_URL/connexion"
}

# Visiteur : authentification exigée.
: > "$TMP_DIR/visitor.jar"
code="$(request "$TMP_DIR/visitor.jar" GET /tableau-de-bord '' "$TMP_DIR/visitor.headers" "$TMP_DIR/visitor.html")"
check_code 'Visiteur GET tableau de bord' "$code" 302
check_bool 'Visiteur redirigé vers /connexion' "$(grep -qiE '^Location: .*/connexion' "$TMP_DIR/visitor.headers" && echo true || echo false)"

# Client : accès refusé par le middleware.
: > "$TMP_DIR/client.jar"
code="$(login "$TMP_DIR/client.jar" sarah@ilook.test 'Demo123!' client)"
check_code 'Connexion Sarah' "$code" 302
code="$(request "$TMP_DIR/client.jar" GET /tableau-de-bord '' "$TMP_DIR/client.headers" "$TMP_DIR/client.html")"
check_code 'Client GET tableau de bord' "$code" 403

# Gestionnaire : indicateurs, périodes, CSP et résistance aux paramètres de rôle.
: > "$TMP_DIR/manager.jar"
code="$(login "$TMP_DIR/manager.jar" jean@ilook.test 'Demo123!' manager)"
check_code 'Connexion Jean' "$code" 302
code="$(request "$TMP_DIR/manager.jar" GET /tableau-de-bord '' "$TMP_DIR/manager.headers" "$TMP_DIR/manager.html")"
check_code 'Gestionnaire GET tableau de bord' "$code" 200
extraire_html_application "$TMP_DIR/manager.html" "$TMP_DIR/manager.app.html"
check_bool 'Les cinq indicateurs sont présents' "$( [[ "$(grep -o 'data-indicateur=' "$TMP_DIR/manager.app.html" | wc -l)" -eq 5 ]] && echo true || echo false )"
check_bool 'Courbe SVG accessible présente avec données' "$(grep -q '<svg ' "$TMP_DIR/manager.app.html" && grep -q 'role="img"' "$TMP_DIR/manager.app.html" && echo true || echo false)"
check_bool 'Date et source affichées' "$(grep -q 'Données calculées le' "$TMP_DIR/manager.app.html" && grep -q 'Source : table commandes' "$TMP_DIR/manager.app.html" && echo true || echo false)"
check_bool 'En-tête CSP présent' "$(grep -qi '^Content-Security-Policy:' "$TMP_DIR/manager.headers" && echo true || echo false)"
check_bool 'HTML conforme à la CSP (sans style inline, script sans nonce ni ressource externe)' "$( ! grep -Eiq '[[:space:]]style[[:space:]]*=|https?://' "$TMP_DIR/manager.app.html" && ! grep -Piq '<script\b(?![^>]*\bnonce=)[^>]*>' "$TMP_DIR/manager.app.html" && echo true || echo false)"

for period in 7j 30j mois aujourdhui; do
	code="$(request "$TMP_DIR/manager.jar" GET "/tableau-de-bord?periode=$period" '' "$TMP_DIR/p-$period.headers" "$TMP_DIR/p-$period.html")"
	check_code "Période $period" "$code" 200
	check_bool "Période $period rappelée dans la page" "$(grep -q 'Période affichée' "$TMP_DIR/p-$period.html" && echo true || echo false)"
done
code="$(request "$TMP_DIR/manager.jar" GET '/tableau-de-bord?periode=perso&du=2026-01-01&au=2026-01-31' '' "$TMP_DIR/p-perso.headers" "$TMP_DIR/p-perso.html")"
check_code 'Période personnalisée' "$code" 200
for invalid in '/tableau-de-bord?periode=n%27importe&du=x&au=y' '/tableau-de-bord?periode%5B%5D=a'; do
	code="$(request "$TMP_DIR/manager.jar" GET "$invalid" '' "$TMP_DIR/invalid.headers" "$TMP_DIR/invalid.html")"
	extraire_html_application "$TMP_DIR/invalid.html" "$TMP_DIR/invalid.app.html"
	check_code 'Période invalide' "$code" 200
	check_bool 'Message de repli sans erreur technique' "$(grep -q 'Période invalide : les 30 derniers jours sont affichés\.' "$TMP_DIR/invalid.app.html" && ! grep -Eiq 'Fatal|PDOException|Stack trace|/home/' "$TMP_DIR/invalid.app.html" && echo true || echo false)"
done
for query in 'role=administrateur' 'vue=comptes'; do
	code="$(request "$TMP_DIR/manager.jar" GET "/tableau-de-bord?$query" '' "$TMP_DIR/tamper.headers" "$TMP_DIR/tamper.html")"
	extraire_html_application "$TMP_DIR/tamper.html" "$TMP_DIR/tamper.app.html"
	check_code "Paramètre falsifié $query" "$code" 200
	check_bool "Vue gestionnaire conservée pour $query" "$( [[ "$(grep -o 'data-indicateur=' "$TMP_DIR/tamper.app.html" | wc -l)" -eq 5 ]] && ! grep -q 'Comptes par rôle' "$TMP_DIR/tamper.app.html" && echo true || echo false )"
done
code="$(request "$TMP_DIR/manager.jar" POST /tableau-de-bord '' "$TMP_DIR/post.headers" "$TMP_DIR/post.html")"
check_bool 'POST tableau de bord refusé (404 ou 405)' "$( [[ "$code" == 404 || "$code" == 405 ]] && echo true || echo false )"

# Administrateur : indicateurs de comptes uniquement.
: > "$TMP_DIR/admin.jar"
code="$(login "$TMP_DIR/admin.jar" admin@ilook.test 'Demo123!' admin)"
check_code 'Connexion administrateur' "$code" 302
code="$(request "$TMP_DIR/admin.jar" GET /tableau-de-bord '' "$TMP_DIR/admin.headers" "$TMP_DIR/admin.html")"
check_code 'Administrateur GET tableau de bord' "$code" 200
extraire_html_application "$TMP_DIR/admin.html" "$TMP_DIR/admin.app.html"
check_bool 'Vue comptes sans indicateur de montant ou chiffre d’affaires' "$(grep -qi 'comptes' "$TMP_DIR/admin.app.html" && ! grep -q 'data-indicateur="chiffre_affaires"' "$TMP_DIR/admin.app.html" && ! grep -Eiq "Chiffre d['’]affaires" "$TMP_DIR/admin.app.html" && echo true || echo false)"

printf '\nÉchecs : %s\n' "$FAILURES"
(( FAILURES == 0 ))
