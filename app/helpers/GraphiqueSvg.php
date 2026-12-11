<?php
namespace app\helpers;

class GraphiqueSvg
{
	public static function courbe(array $points, string $titre, string $desc): string
	{
		$points = array_values(array_filter($points, static fn($point): bool =>
			is_array($point) && isset($point['date'], $point['valeur']) && is_numeric($point['valeur'])
		));
		$valeurs = array_map(static fn(array $point): int => max(0, (int) $point['valeur']), $points);
		$maximum = $valeurs === [] ? 0 : max($valeurs);
		if ($points === [] || $maximum === 0) {
			return '';
		}

		$identifiant = self::identifiant($titre);
		$largeur = 800;
		$hauteur = 380;
		$gauche = 96;
		$droite = 30;
		$haut = 24;
		$bas = 72;
		$zoneLargeur = $largeur - $gauche - $droite;
		$zoneHauteur = $hauteur - $haut - $bas;
		$pas = $maximum / 4;
		$svg = self::entete($identifiant, $titre, $desc, $largeur, $hauteur);
		for ($i = 0; $i <= 4; $i++) {
			$valeur = (int) round($pas * $i);
			$y = $haut + $zoneHauteur - ($i / 4 * $zoneHauteur);
			$svg .= '<line x1="' . $gauche . '" y1="' . $y . '" x2="' . ($largeur - $droite) . '" y2="' . $y . '" stroke="#cbd5e1" stroke-width="1" />';
			$svg .= '<text x="' . ($gauche - 8) . '" y="' . ($y + 5) . '" text-anchor="end" fill="#1f2937">' . self::echapper(number_format($valeur, 0, ',', ' ') . ' Ar') . '</text>';
		}

		$coordonnees = [];
		$nombre = count($points);
		foreach ($points as $i => $point) {
			$x = $nombre === 1 ? $gauche + $zoneLargeur / 2 : $gauche + ($i / ($nombre - 1) * $zoneLargeur);
			$y = $haut + $zoneHauteur - ($valeurs[$i] / $maximum * $zoneHauteur);
			$coordonnees[] = [$x, $y];
		}
		$path = [];
		foreach ($coordonnees as $i => [$x, $y]) {
			$path[] = ($i === 0 ? 'M ' : 'L ') . round($x, 2) . ' ' . round($y, 2);
		}
		$svg .= '<path d="' . implode(' ', $path) . '" fill="none" stroke="#174ea6" stroke-width="3" />';
		foreach ($coordonnees as [$x, $y]) {
			$svg .= '<circle cx="' . round($x, 2) . '" cy="' . round($y, 2) . '" r="4" fill="#174ea6" />';
		}

		$intervalleEtiquettes = max(1, (int) ceil(($nombre - 1) / 5));
		foreach ($points as $i => $point) {
			if ($i % $intervalleEtiquettes !== 0 && $i !== $nombre - 1) {
				continue;
			}
			[$x] = $coordonnees[$i];
			$svg .= '<text x="' . round($x, 2) . '" y="' . ($hauteur - 36) . '" text-anchor="middle" fill="#1f2937">'
				. self::echapper(self::libelleDate((string) $point['date'])) . '</text>';
		}
		return $svg . '</svg>';
	}

	public static function barres(array $valeurs, string $titre, string $desc): string
	{
		$valeurs = array_values(array_filter($valeurs, static fn($ligne): bool =>
			is_array($ligne) && isset($ligne['marque'], $ligne['quantite']) && is_numeric($ligne['quantite'])
		));
		$valeurs = array_slice($valeurs, 0, 5);
		$maximum = 0;
		foreach ($valeurs as $ligne) {
			$maximum = max($maximum, (int) $ligne['quantite']);
		}
		if ($valeurs === [] || $maximum === 0) {
			return '';
		}

		$identifiant = self::identifiant($titre);
		$largeur = 800;
		$hauteur = max(200, 70 + count($valeurs) * 58);
		$debutBarre = 270;
		$finBarre = 680;
		$zoneBarre = $finBarre - $debutBarre;
		$svg = self::entete($identifiant, $titre, $desc, $largeur, $hauteur);
		foreach ($valeurs as $i => $ligne) {
			$y = 30 + $i * 58;
			$quantite = max(0, (int) $ligne['quantite']);
			$longueur = $quantite / $maximum * $zoneBarre;
			$marque = self::texteCourt((string) $ligne['marque'], 30);
			$svg .= '<text x="20" y="' . ($y + 23) . '" fill="#1f2937">' . self::echapper($marque) . '</text>';
			$svg .= '<rect x="' . $debutBarre . '" y="' . $y . '" width="' . round($longueur, 2) . '" height="32" fill="#174ea6" />';
			$svg .= '<text x="' . min($finBarre + 12, $debutBarre + $longueur + 10) . '" y="' . ($y + 22) . '" fill="#1f2937">'
				. self::echapper(number_format($quantite, 0, ',', ' ') . ' unités') . '</text>';
		}
		return $svg . '</svg>';
	}

	private static function entete(string $identifiant, string $titre, string $desc, int $largeur, int $hauteur): string
	{
		return '<svg viewBox="0 0 ' . $largeur . ' ' . $hauteur . '" width="100%" role="img" aria-labelledby="' . $identifiant . '-titre ' . $identifiant . '-desc">'
			. '<title id="' . $identifiant . '-titre">' . self::echapper($titre) . '</title>'
			. '<desc id="' . $identifiant . '-desc">' . self::echapper($desc) . '</desc>';
	}

	private static function identifiant(string $titre): string
	{
		return 'graphique-' . substr(hash('sha256', $titre), 0, 12);
	}

	private static function echapper(string $texte): string
	{
		return htmlspecialchars($texte, ENT_QUOTES | ENT_XML1, 'UTF-8');
	}

	private static function libelleDate(string $date): string
	{
		$format = strlen($date) === 7 ? 'm/Y' : 'd/m';
		$objet = \DateTimeImmutable::createFromFormat($format === 'm/Y' ? '!Y-m' : '!Y-m-d', $format === 'm/Y' ? substr($date, 0, 4) . '-' . substr($date, 5, 2) : $date);
		return $objet === false ? $date : $objet->format($format);
	}

	private static function texteCourt(string $texte, int $limite): string
	{
		$longueur = function_exists('mb_strlen') ? mb_strlen($texte, 'UTF-8') : strlen($texte);
		if ($longueur <= $limite) {
			return $texte;
		}
		$prefixe = function_exists('mb_substr')
			? mb_substr($texte, 0, $limite - 1, 'UTF-8')
			: substr($texte, 0, $limite - 1);
		return $prefixe . '…';
	}
}
