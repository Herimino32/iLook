<?php
namespace app\helpers;

use DateTimeImmutable;
use DateTimeZone;

class Periode
{
	private const ERREUR_PERIODE = 'Période invalide : les 30 derniers jours sont affichés.';

	public static function resoudre(array $get, DateTimeImmutable $maintenant, string $fuseau): array
	{
		$zone = new DateTimeZone($fuseau);
		$aujourdhui = $maintenant->setTimezone($zone)->format('Y-m-d');
		$codePoste = $get['periode'] ?? '30j';
		$erreur = null;
		$code = is_string($codePoste) ? $codePoste : '';
		$codesPermis = ['aujourdhui', '7j', '30j', 'mois', 'perso'];

		if (!in_array($code, $codesPermis, true)) {
			$erreur = self::ERREUR_PERIODE;
			$code = '30j';
		}

		if ($code === 'perso') {
			$duPoste = $get['du'] ?? null;
			$auPoste = $get['au'] ?? null;
			$du = is_string($duPoste) ? self::dateValide($duPoste, $zone) : false;
			$au = is_string($auPoste) ? self::dateValide($auPoste, $zone) : false;
			if ($du === false || $au === false || $du > $au || $du->diff($au)->days >= 366) {
				$erreur = self::ERREUR_PERIODE;
				$code = '30j';
			} else {
				return self::construire($code, $du, $au, $zone, $erreur);
			}
		}

		$fin = self::dateValide($aujourdhui, $zone);
		$debut = match ($code) {
			'aujourdhui' => $fin,
			'7j' => $fin->modify('-6 days'),
			'mois' => $fin->modify('first day of this month'),
			default => $fin->modify('-29 days'),
		};

		return self::construire($code, $debut, $fin, $zone, $erreur);
	}

	private static function dateValide(string $valeur, DateTimeZone $zone): DateTimeImmutable|false
	{
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valeur)) {
			return false;
		}
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, $zone);
		$erreurs = DateTimeImmutable::getLastErrors();
		if ($date === false || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))) {
			return false;
		}
		return $date->format('Y-m-d') === $valeur ? $date : false;
	}

	private static function construire(
		string $code,
		DateTimeImmutable $debut,
		DateTimeImmutable $fin,
		DateTimeZone $zone,
		?string $erreur
	): array {
		$finExclusive = $fin->modify('+1 day')->setTime(0, 0)->setTimezone(new DateTimeZone('UTC'));
		$debutUtc = $debut->setTime(0, 0)->setTimezone(new DateTimeZone('UTC'));
		$libelles = [
			'aujourdhui' => "Aujourd’hui, le " . $debut->format('d/m/Y'),
			'7j' => 'Les 7 derniers jours',
			'30j' => 'Les 30 derniers jours',
			'mois' => 'Depuis le début du mois',
			'perso' => 'Du ' . $debut->format('d/m/Y') . ' au ' . $fin->format('d/m/Y'),
		];

		return [
			'code' => $code,
			'libelle' => $libelles[$code],
			'du' => $debut->format('Y-m-d'),
			'au' => $fin->format('Y-m-d'),
			'debut_utc' => $debutUtc->format('Y-m-d\\TH:i:s.v\\Z'),
			'fin_utc' => $finExclusive->format('Y-m-d\\TH:i:s.v\\Z'),
			'erreur' => $erreur,
		];
	}
}
