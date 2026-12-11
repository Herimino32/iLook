<?php
namespace app\controllers;

use app\models\SecuriteCompte;
use app\models\UtilisateurModel;
use app\utils\Csrf;
use app\utils\JournalAudit;
use app\utils\MailSimule;
use Flight;

class SecuriteCompteController
{
    private SecuriteCompte $securite;
    private UtilisateurModel $utilisateurs;

    public function __construct()
    {
        $db=Flight::db(); $this->securite=new SecuriteCompte($db); $this->utilisateurs=new UtilisateurModel($db);
    }

    public function motDePasseOublie(): void
    {
        $this->afficher('auth/mot-de-passe-oublie',['titre'=>'Mot de passe oublié','csrf'=>Csrf::token(),'erreurs'=>[]]);
    }

    public function demanderReinitialisation(): void
    {
        $email=mb_strtolower(trim($this->champ('email')),'UTF-8');
        if (!Csrf::verifier($_POST['csrf']??null) || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $this->afficher('auth/mot-de-passe-oublie',['titre'=>'Mot de passe oublié','csrf'=>Csrf::token(),'erreurs'=>['Veuillez saisir une adresse e-mail valide et réessayer.']]); return;
        }
        $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
        $limiteEmail=$this->securite->autoriserDemande('reset_email',hash('sha256',$email),3,15);
        $limiteIp=$this->securite->autoriserDemande('reset_ip',hash('sha256',$ip),10,15);
        if ($limiteEmail && $limiteIp) {
            $user=$this->utilisateurs->trouverParEmail($email);
            if ($user!==false) {
                $token=bin2hex(random_bytes(32));
                $this->securite->creerJetonReinitialisation((int)$user['id'],hash('sha256',$token));
                $url=$this->baseUrl().'/mot-de-passe/reinitialiser?token='.rawurlencode($token);
                MailSimule::envoyerLien($email,'Réinitialisation du mot de passe',$url);
                JournalAudit::enregistrer('DEMANDE_REINITIALISATION','Utilisateur',(int)$user['id'],(int)$user['id']);
            }
        }
        $_SESSION['flash']='Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.';
        Flight::redirect('/connexion');
    }

    public function formulaireReinitialisation(): void
    {
        $token=$this->champGet('token');
        $user=$token!==''?$this->securite->utilisateurParJetonReset(hash('sha256',$token)):false;
        $this->afficher('auth/reinitialiser-mot-de-passe',['titre'=>'Nouveau mot de passe','csrf'=>Csrf::token(),'token'=>$token,'valide'=>$user!==false,'erreurs'=>[]]);
    }

    public function reinitialiserMotDePasse(): void
    {
        $token=$this->champ('token'); $hash=hash('sha256',$token);
        $user=$token!==''?$this->securite->utilisateurParJetonReset($hash):false;
        $mdp=$this->champ('mot_de_passe'); $confirmation=$this->champ('confirmation'); $erreurs=[];
        if (!Csrf::verifier($_POST['csrf']??null)) $erreurs[]='Session expirée. Rechargez la page.';
        if ($user===false) $erreurs[]='Ce lien est invalide, expiré ou déjà utilisé.';
        if (strlen($mdp)<AuthController::MDP_MIN || strlen($mdp)>AuthController::MDP_MAX) $erreurs[]='Le mot de passe doit contenir entre 8 et 72 octets.';
        elseif ($mdp!==$confirmation) $erreurs[]='La confirmation ne correspond pas.';
        if ($erreurs!==[]) { $this->afficher('auth/reinitialiser-mot-de-passe',['titre'=>'Nouveau mot de passe','csrf'=>Csrf::token(),'token'=>$token,'valide'=>$user!==false,'erreurs'=>$erreurs]); return; }
        $ok=$this->securite->appliquerNouveauMotDePasse((int)$user['id'],$hash,password_hash($mdp,PASSWORD_DEFAULT));
        if (!$ok) { $_SESSION['flash']='Ce lien est invalide, expiré ou déjà utilisé.'; Flight::redirect('/mot-de-passe/oublie'); return; }
        JournalAudit::enregistrer('MOT_DE_PASSE_REINITIALISE','Utilisateur',(int)$user['id'],(int)$user['id']);
        $_SESSION['flash']='Votre mot de passe a été modifié. Vous pouvez vous connecter.'; Flight::redirect('/connexion');
    }

    public function formulaireRenvoiVerification(): void
    {
        $this->afficher('auth/renvoyer-verification',['titre'=>'Renvoyer le lien de vérification','csrf'=>Csrf::token(),'erreurs'=>[]]);
    }

    public function renvoyerVerification(): void
    {
        $email=mb_strtolower(trim($this->champ('email')),'UTF-8');
        if (Csrf::verifier($_POST['csrf']??null) && filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $ok=$this->securite->autoriserDemande('verify_email',hash('sha256',$email),3,15);
            if ($ok) {
                $user=$this->utilisateurs->trouverParEmail($email);
                if ($user!==false && empty($user['email_verified_at'])) $this->envoyerVerification((int)$user['id'],$email);
            }
        }
        $_SESSION['flash']='Si cette adresse nécessite une vérification, un nouveau lien sera envoyé.';
        Flight::redirect('/connexion');
    }

    public function confirmerVerification(): void
    {
        $token=$this->champGet('token');
        $resultat=$token!==''?$this->securite->verifierEmail(hash('sha256',$token)):false;
        if ($resultat===false) { $_SESSION['flash']='Le lien de vérification est invalide, expiré ou déjà utilisé.'; Flight::redirect('/verification/renvoyer'); return; }
        JournalAudit::enregistrer('EMAIL_VERIFIE','Utilisateur',(int)$resultat['id'],(int)$resultat['id']);
        $_SESSION['flash']='Adresse e-mail vérifiée avec succès. Vous pouvez vous connecter.'; Flight::redirect('/connexion');
    }

    public function envoyerVerification(int $userId,string $email): void
    {
        $token=bin2hex(random_bytes(32));
        $this->securite->creerJetonVerification($userId,$email,hash('sha256',$token));
        MailSimule::envoyerLien($email,'Vérification de votre adresse e-mail',$this->baseUrl().'/verification/confirmer?token='.rawurlencode($token));
    }

    private function afficher(string $vue,array $data): void
    {
        $contenu=Flight::view()->fetch($vue,$data); Flight::render('layout',$data+['contenu'=>$contenu]);
    }
    private function champ(string $nom): string { $v=$_POST[$nom]??''; return is_string($v)?$v:''; }
    private function champGet(string $nom): string { $v=$_GET[$nom]??''; return is_string($v)?$v:''; }
    private function baseUrl(): string
    {
        $host=(string)($_SERVER['HTTP_HOST']??'localhost:8000');
        if (!preg_match('/^[a-zA-Z0-9.:-]+$/',$host)) $host='localhost:8000';
        $scheme=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'https':'http';
        return $scheme.'://'.$host;
    }
}
