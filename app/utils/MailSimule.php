<?php
namespace app\utils;

/** En développement, les liens sont écrits dans app/log/mail.log. */
class MailSimule
{
    public static function envoyerLien(string $destinataire, string $sujet, string $url): void
    {
        $fichier = dirname(__DIR__) . '/log/mail.log';
        $ligne = sprintf("[%s] À: %s | Sujet: %s\n%s\n\n", date('c'), $destinataire, $sujet, $url);
        file_put_contents($fichier, $ligne, FILE_APPEND | LOCK_EX);
    }
}
