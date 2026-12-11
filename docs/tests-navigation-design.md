# Vérifications de navigation et de présentation

Cette liste complète les tests fonctionnels. Elle doit être exécutée dans un navigateur après installation des dépendances.

## Navigation et retours utilisateur

- [ ] Ouvrir les listes Produits, Clients, Devis et Commandes : le fil d'Ariane doit être visible et chaque parent doit être cliquable.
- [ ] Ouvrir un détail puis un formulaire : le fil d'Ariane doit indiquer le module et l'écran courant.
- [ ] Depuis une liste filtrée ou triée, ouvrir un élément puis revenir à la liste avec le navigateur ; vérifier que les paramètres GET sont conservés dans l'historique.
- [ ] Rafraîchir une liste filtrée : recherche, filtres, tri et page doivent rester cohérents.
- [ ] Créer et modifier un client et un produit : vérifier le message de succès après redirection.
- [ ] Supprimer logiquement puis définitivement un client et un produit : vérifier le message correspondant.
- [ ] Envoyer un devis, accepter/refuser un devis et modifier une commande : vérifier le message après chaque action.
- [ ] Soumettre un formulaire POST : le bouton doit être désactivé et afficher « Traitement en cours… » jusqu'à la réponse. Utiliser le bouton retour puis revenir à la page pour vérifier que l'état est réinitialisé.
- [ ] Vérifier les listes sans résultat : une explication et une action utile doivent être proposées.
- [ ] Vérifier qu'aucune exception, trace SQL ou chemin local n'est affiché à l'utilisateur.

## Présentation et accessibilité

- [ ] Tester à 320 px, 375 px, 768 px et sur un écran large.
- [ ] Vérifier que les formulaires restent utilisables sans défilement horizontal.
- [ ] Vérifier que les tableaux peuvent défiler horizontalement sur téléphone.
- [ ] Naviguer au clavier et vérifier le contour de focus.
- [ ] Vérifier que les erreurs sont accompagnées d'un texte, pas uniquement d'une couleur.
- [ ] Mesurer le contraste du texte et des boutons avec un outil WCAG ; noter les ratios dans le fichier d'avancement.
- [ ] Faire tester le parcours « prendre une commande » par une personne extérieure au binôme et noter ses remarques.

## Scénario de démonstration

- [ ] Inscription et connexion.
- [ ] Création d'un client avec une erreur volontaire, puis correction.
- [ ] Création d'une commande comportant au moins deux lignes.
- [ ] Recherche, filtrage et tri des commandes.
- [ ] Tentative d'une action interdite avec un compte client.
- [ ] Suppression logique et contrôle des références historiques.
- [ ] Consultation du tableau de bord et comparaison des totaux.
- [ ] Modification du profil et changement de mot de passe avec l'ancien mot de passe.
