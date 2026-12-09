<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use PDOException;

class ProfilController
{
    private const MDP_MIN = 8;
    private const MDP_MAX = 72;

    private UtilisateurModel $utilisateurModel;

    public function __construct()
    {
        $this->utilisateurModel = new UtilisateurModel(Flight::db());
    }

    public function index(): void
    {
        $utilisateur = Acces::utilisateur();

        $this->afficher('profil/index', [
            'titre' => 'Mon profil',
            'ancien' => [
                'nom' => $utilisateur['nom'],
                'email' => $utilisateur['email'],
            ],
            'erreurs' => [],
            'csrf' => Csrf::token(),
        ]);
    }

    public function modifier(): void
    {
        $utilisateur = Acces::utilisateur();

        $ancien = [
            'nom' => trim($this->champ('nom')),
            'email' => mb_strtolower(trim($this->champ('email')), 'UTF-8'),
        ];

        $erreurs = [];

        if (!Csrf::verifier($this->champ('csrf'))) {
            $erreurs['csrf'] = 'Session expirée. Veuillez réessayer.';
        }

        if ($ancien['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($ancien['nom'], 'UTF-8') > 100) {
            $erreurs['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }

        if ($ancien['email'] === '') {
            $erreurs['email'] = "L'e-mail est obligatoire.";
        } elseif (
            mb_strlen($ancien['email'], 'UTF-8') > 150
            || filter_var($ancien['email'], FILTER_VALIDATE_EMAIL) === false
        ) {
            $erreurs['email'] = "L'adresse e-mail est invalide.";
        }

        $id = (int) $utilisateur['id'];

        if (
            !isset($erreurs['email'])
            && $this->utilisateurModel->emailExistePourAutreUtilisateur($ancien['email'], $id)
        ) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($erreurs !== []) {
            $this->afficher('profil/index', [
                'titre' => 'Mon profil',
                'ancien' => $ancien,
                'erreurs' => $erreurs,
                'csrf' => Csrf::token(),
            ]);
            return;
        }

        try {
            $this->utilisateurModel->modifierProfil(
                $id,
                $ancien['nom'],
                $ancien['email']
            );
        } catch (PDOException $erreur) {
            if ($erreur->getCode() !== '23000') {
                throw $erreur;
            }

            $this->afficher('profil/index', [
                'titre' => 'Mon profil',
                'ancien' => $ancien,
                'erreurs' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                'csrf' => Csrf::token(),
            ]);
            return;
        }

        $_SESSION['utilisateur']['nom'] = $ancien['nom'];
        $_SESSION['utilisateur']['email'] = $ancien['email'];

        $_SESSION['flash'] = 'Votre profil a été mis à jour.';
        Flight::redirect('/profil', 302);
    }

    public function motDePasse(): void
    {
        $this->afficher('profil/mot-de-passe', [
            'titre' => 'Modifier mon mot de passe',
            'erreurs' => [],
            'csrf' => Csrf::token(),
        ]);
    }

    public function modifierMotDePasse(): void
    {
        $utilisateur = Acces::utilisateur();
        $erreurs = [];

        $ancienMotDePasse = $this->champ('ancien_mot_de_passe');
        $nouveauMotDePasse = $this->champ('nouveau_mot_de_passe');
        $confirmation = $this->champ('confirmation');

        if (!Csrf::verifier($this->champ('csrf'))) {
            $erreurs['csrf'] = 'Session expirée. Veuillez réessayer.';
        }

        $id = (int) $utilisateur['id'];
        $hash = $this->utilisateurModel->trouverHashParId($id);

        if ($hash === false || !password_verify($ancienMotDePasse, $hash)) {
            $erreurs['ancien_mot_de_passe'] = 'Ancien mot de passe incorrect.';
        }

        $longueur = strlen($nouveauMotDePasse);

        if ($longueur < self::MDP_MIN || $longueur > self::MDP_MAX) {
            $erreurs['nouveau_mot_de_passe'] =
                'Le mot de passe doit contenir entre 8 et 72 octets.';
        } elseif ($nouveauMotDePasse !== $confirmation) {
            $erreurs['confirmation'] =
                'La confirmation du mot de passe ne correspond pas.';
        }

        if ($erreurs !== []) {
            $this->afficher('profil/mot-de-passe', [
                'titre' => 'Modifier mon mot de passe',
                'erreurs' => $erreurs,
                'csrf' => Csrf::token(),
            ]);
            return;
        }

        $nouveauHash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

        $this->utilisateurModel->modifierMotDePasse($id, $nouveauHash);

        $_SESSION['flash'] = 'Votre mot de passe a été modifié.';
        Flight::redirect('/profil', 302);
    }

    private function champ(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';
        return is_string($valeur) ? $valeur : '';
    }

    private function afficher(string $vue, array $donnees): void
    {
        $contenu = Flight::view()->fetch($vue, $donnees);
        Flight::render('layout', $donnees + ['contenu' => $contenu]);
    }
}
