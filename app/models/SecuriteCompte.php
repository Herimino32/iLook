<?php
namespace app\models;

use PDO;
use Throwable;

class SecuriteCompte
{
    public function __construct(private PDO $db) {}

    public function autoriserDemande(string $scope, string $subjectHash, int $limite, int $minutes): bool
    {
        $q = $this->db->prepare("SELECT COUNT(*) FROM security_rate_limits WHERE scope=:scope AND subject_hash=:hash AND julianday(created_at) >= julianday('now', :fenetre)");
        $q->execute(['scope'=>$scope, 'hash'=>$subjectHash, 'fenetre'=>'-' . $minutes . ' minutes']);
        if ((int)$q->fetchColumn() >= $limite) return false;
        $q = $this->db->prepare('INSERT INTO security_rate_limits(scope, subject_hash) VALUES(:scope,:hash)');
        $q->execute(['scope'=>$scope, 'hash'=>$subjectHash]);
        $this->db->exec("DELETE FROM security_rate_limits WHERE created_at < datetime('now', '-2 days')");
        return true;
    }

    public function creerJetonReinitialisation(int $userId, string $tokenHash, int $minutes = 60): void
    {
        $this->db->prepare('UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP WHERE utilisateur_id=:id AND used_at IS NULL')->execute(['id'=>$userId]);
        $q=$this->db->prepare("INSERT INTO password_reset_tokens(utilisateur_id,token_hash,expires_at) VALUES(:id,:hash,datetime('now', :duree))");
        $q->execute(['id'=>$userId,'hash'=>$tokenHash,'duree'=>'+' . $minutes . ' minutes']);
    }

    public function utilisateurParJetonReset(string $tokenHash): array|false
    {
        $q=$this->db->prepare("SELECT u.id,u.email FROM password_reset_tokens t JOIN utilisateurs u ON u.id=t.utilisateur_id WHERE t.token_hash=:hash AND t.used_at IS NULL AND t.expires_at > datetime('now') LIMIT 1");
        $q->execute(['hash'=>$tokenHash]); return $q->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    public function appliquerNouveauMotDePasse(int $userId, string $tokenHash, string $hash): bool
    {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT id FROM password_reset_tokens WHERE utilisateur_id=:id AND token_hash=:hash AND used_at IS NULL AND expires_at > datetime('now')");
            $q->execute(['id'=>$userId,'hash'=>$tokenHash]);
            if (!$q->fetchColumn()) { $this->db->rollBack(); return false; }
            $this->db->prepare('UPDATE utilisateurs SET mot_de_passe_hash=:hash WHERE id=:id')->execute(['hash'=>$hash,'id'=>$userId]);
            $this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE utilisateur_id=:id AND token_hash=:token')->execute(['id'=>$userId,'token'=>$tokenHash]);
            $this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE utilisateur_id=:id AND used_at IS NULL')->execute(['id'=>$userId]);
            $this->db->commit(); return true;
        } catch (Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function creerJetonVerification(int $userId, string $email, string $tokenHash, int $minutes=1440): void
    {
        $this->db->prepare('UPDATE email_verification_tokens SET used_at=CURRENT_TIMESTAMP WHERE utilisateur_id=:id AND used_at IS NULL')->execute(['id'=>$userId]);
        $q=$this->db->prepare("INSERT INTO email_verification_tokens(utilisateur_id,email_cible,token_hash,expires_at) VALUES(:id,:email,:hash,datetime('now', :duree))");
        $q->execute(['id'=>$userId,'email'=>$email,'hash'=>$tokenHash,'duree'=>'+' . $minutes . ' minutes']);
    }

    public function verifierEmail(string $tokenHash): array|false
    {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT t.id,t.utilisateur_id,t.email_cible,u.email,u.pending_email FROM email_verification_tokens t JOIN utilisateurs u ON u.id=t.utilisateur_id WHERE t.token_hash=:hash AND t.used_at IS NULL AND t.expires_at > datetime('now') LIMIT 1");
            $q->execute(['hash'=>$tokenHash]); $token=$q->fetch(PDO::FETCH_ASSOC);
            if (!$token) { $this->db->rollBack(); return false; }
            $isPending = $token['pending_email'] !== null && strcasecmp($token['pending_email'], $token['email_cible'])===0;
            if ($isPending) {
                $this->db->prepare('UPDATE utilisateurs SET email=:email,pending_email=NULL,email_verified_at=CURRENT_TIMESTAMP WHERE id=:id')->execute(['email'=>$token['email_cible'],'id'=>$token['utilisateur_id']]);
                $this->db->prepare('UPDATE clients SET email=:email WHERE utilisateur_id=:id')->execute(['email'=>$token['email_cible'],'id'=>$token['utilisateur_id']]);
            } else {
                $this->db->prepare('UPDATE utilisateurs SET email_verified_at=CURRENT_TIMESTAMP WHERE id=:id')->execute(['id'=>$token['utilisateur_id']]);
            }
            $this->db->prepare('UPDATE email_verification_tokens SET used_at=CURRENT_TIMESTAMP WHERE id=:id')->execute(['id'=>$token['id']]);
            $this->db->commit(); return ['id'=>(int)$token['utilisateur_id'],'email'=>$token['email_cible']];
        } catch (Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function emailVerifie(int $id): bool
    {
        $q=$this->db->prepare('SELECT email_verified_at FROM utilisateurs WHERE id=:id'); $q->execute(['id'=>$id]);
        $value=$q->fetchColumn(); return $value !== false && $value !== null;
    }

    public function utilisateurNonVerifie(string $email): array|false
    {
        $q=$this->db->prepare('SELECT id,email,pending_email FROM utilisateurs WHERE email=:email AND email_verified_at IS NULL');
        $q->execute(['email'=>$email]); return $q->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    public function marquerEmailEnAttente(int $id, string $email, string $tokenHash): void
    {
        $this->db->prepare('UPDATE utilisateurs SET pending_email=:email WHERE id=:id')->execute(['email'=>$email,'id'=>$id]);
        $this->creerJetonVerification($id,$email,$tokenHash);
    }
}
