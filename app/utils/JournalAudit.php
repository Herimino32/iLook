<?php
namespace app\utils;

use Flight;
use PDO;
use Throwable;

/** Enregistre uniquement des métadonnées : jamais de mot de passe ni de jeton. */
class JournalAudit
{
    public static function enregistrer(string $action, string $entite, ?int $entiteId = null, ?int $utilisateurId = null, array $details = []): void
    {
        try {
            $db = Flight::db();
            $requete = $db->prepare('INSERT INTO audit_logs
                (utilisateur_id, action, entite, entite_id, details, ip_address, user_agent)
                VALUES (:uid, :action, :entite, :eid, :details, :ip, :ua)');
            $requete->execute([
                'uid' => $utilisateurId,
                'action' => $action,
                'entite' => $entite,
                'eid' => $entiteId,
                'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'ua' => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 250) : null,
            ]);
        } catch (Throwable $e) {
            // L'audit ne doit pas révéler de données internes à l'utilisateur.
            error_log('[iLook audit] ' . $e->getMessage());
        }
    }
}
