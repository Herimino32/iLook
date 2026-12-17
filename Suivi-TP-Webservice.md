# Suivi — TP Webservices REST avec versions

**Binôme** : gojosatoru2809 Herimon32!
**Classe / promotion** : P18 A
**Dépôt Git** : https://github.com/Herimino32/iLook.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | En cours | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | À faire | | |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
herimino@Terraque:~/S5/MrRojo/iLook$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:27:38 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=8f43b7ada1; expires=Wed, 15 Dec 2027 14:27:38 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=b4ttbvjlam3quu7sm1u7ap7c6l; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

[{"id":2,"numero":"CMD-20261214-071100-7b67d5","statut":"en_attente","total":27000,"date_creation":"2026-12-14T07:11:00.744Z","prenom":"Hasimanjaka","nom_famille":"Andrianirina","proprietaire_id":4},{"id":1,"numero":"CMD-2026-001","statut":"confirmee","total":15000,"date_creation":"2026-12-14T06:48:51.289Z","prenom":"Sarah","nom_famille":"Rabe","proprietaire_id":2}]herimino@Terraque:~/S5/MrRojo/iLook$
```

### Partie 3 — 404 JSON

```
itu@itu:~/tp-flight/iLook$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Thu, 17 Dec 2026 05:46:56 GMT
Connection: close
X-Powered-By: PHP/8.1.2-1ubuntu2.26
Set-Cookie: tracy-session=6b0f6924aa; expires=Fri, 17-Dec-2027 11:46:56 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=esjnsn98ig62l203gf747qae0o; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Route introuvable"}

HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Thu, 17 Dec 2026 05:47:50 GMT
Connection: close
X-Powered-By: PHP/8.1.2-1ubuntu2.26
Set-Cookie: tracy-session=d69dba9f18; expires=Fri, 17-Dec-2027 11:47:50 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=ksibnqft4r17dsje4snd865mba; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Commande non trouv\u00e9e"}

```

### Partie 4 — POST / PUT / DELETE

```
```

BASE=http://localhost:8000/api/v1

# POST : créer une commande
curl -i -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"lignes":[{"produit_id":1,"quantite":1}]}'

POST `/api/v1/commandes`
- Données envoyées : `{"client_id":1,"lignes":[{"produit_id":1,"quantite":1}]}`
- Résultat obtenu : `405 Method Not Allowed`
- En-tête reçu : `Allow: GET, HEAD, OPTIONS`
- Conclusion : la route POST n’est pas implémentée ; aucune commande n’a été créée.

# PUT : modifier la commande créée
# Remplace ID par l’identifiant renvoyé par le POST.
ID=ID
curl -i -X PUT "$BASE/commandes/$ID" \
  -H "Content-Type: application/json" \
  -d '{"statut":"confirmee"}'

  PUT `/api/v1/commandes/1`
- Résultat : non vérifié.

# DELETE : supprimer cette même commande de test
curl -i -X DELETE "$BASE/commandes/$ID"
```
DELETE `/api/v1/commandes/1`
- Résultat : non vérifié.


### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


