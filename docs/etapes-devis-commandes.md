# Étapes réalisées — devis et commandes

## Règles métier ajoutées

1. Un client connecté peut envoyer une demande de devis avec ses précisions. La demande est enregistrée avec le statut `en_attente`.
2. Le gestionnaire consulte la demande, choisit les produits (montures, verres ou accessoires), ajoute plusieurs lignes, puis enregistre un brouillon ou envoie le devis au client. La remise et la date de validité sont prises en compte.
3. Le client peut accepter ou refuser un devis envoyé. Une acceptation crée, dans une transaction, une commande liée au devis et recopie ses lignes, prix et remise. Un devis expiré ne peut pas être accepté.
4. Une commande directe sans devis reste possible pour le gestionnaire au comptoir. La création de commande directe n’est pas accessible au client.
5. Les lignes sont saisies dans un tableau extensible : ajout ou suppression de lignes avant l’enregistrement. La validation serveur reste obligatoire, indépendamment de l’interface.

## Changements réalisés

- Ajout du modèle `Devis` et du contrôleur `DevisController` pour les demandes, leur préparation, leur consultation et la décision du client.
- Ajout des écrans de liste, de demande et de détail des devis, ainsi que des routes protégées par rôle.
- Modification des droits de commande : seuls les gestionnaires créent et modifient les commandes ou leurs statuts ; le client consulte ses commandes.
- Ajout de tableaux de saisie multiple pour les lignes de devis et de commande, avec ajout/suppression côté navigateur.
- Conservation des tables existantes `devis`, `lignes_devis`, `commandes` et `lignes_commande` ; aucune modification de schéma n’est nécessaire.

## Vérifications effectuées

- Vérification de syntaxe PHP (`php -l`) sur les contrôleurs, modèles, routes et vues modifiés.
- Test du parcours avec une base SQLite en mémoire : demande de devis, préparation de deux lignes, envoi, acceptation et copie des lignes dans la commande.
- Test d’une commande directe sans devis et vérification de son total.
