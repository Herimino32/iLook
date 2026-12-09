<?php
namespace app\controllers;

use app\helpers\GraphiqueSvg;
use app\helpers\Periode;
use app\models\TableauDeBord;
use app\utils\Acces;
use DateTimeImmutable;
use DateTimeZone;
use Flight;
use Throwable;
use Tracy\Debugger;

class TableauDeBordController
{
	public function index(): void
	{
		$role = Acces::utilisateur()['role'] ?? null;
		if (!in_array($role, ['gestionnaire', 'administrateur'], true)) {
			Acces::refuser();
			return;
		}

		try {
			$fuseau = Flight::get('fuseau');
			if (!is_string($fuseau) || $fuseau === '') {
				throw new \RuntimeException('Fuseau de configuration absent.');
			}
			$maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
			$periode = Periode::resoudre($_GET, $maintenant, $fuseau);
			$model = new TableauDeBord(Flight::db());
			if ($role === 'administrateur') {
				$this->afficher('tableau-de-bord/comptes', [
					'titre' => 'Tableau de bord — comptes',
					'periode' => $periode,
					'comptes' => $model->comptes($periode, $maintenant),
					'maintenant' => $maintenant,
					'fuseau' => $fuseau,
				]);
				return;
			}

			$indicateurs = [
				'commandes_du_jour' => $model->commandesDuJour($maintenant, $fuseau),
				'chiffre_affaires' => $model->chiffreAffaires($periode, $maintenant),
				'commandes_en_attente' => $model->commandesEnAttente($maintenant),
				'devis_a_traiter' => $model->devisATraiter($maintenant),
				'taux_conversion' => $model->tauxConversion($periode, $maintenant),
			];
			$serie = $model->serieCA($periode, $maintenant, $fuseau);
			$marques = $model->ventesParMarque($periode, $maintenant);
			$alertes = $model->alertes($maintenant, $fuseau);
			$this->afficher('tableau-de-bord/index', [
				'titre' => 'Tableau de bord',
				'periode' => $periode,
				'indicateurs' => $indicateurs,
				'pointsCa' => $serie,
				'ventesMarques' => $marques,
				'graphiqueCa' => GraphiqueSvg::courbe(
					$serie,
					'Chiffre d’affaires par jour',
					'Courbe des chiffres d’affaires quotidiens, en Ariary, pour la période choisie.'
				),
				'graphiqueMarques' => GraphiqueSvg::barres(
					$marques,
					'Quantités vendues par marque',
					'Comparaison des quantités vendues pour les cinq premières marques au maximum.'
				),
				'alertes' => $alertes,
				'maintenant' => $maintenant,
				'fuseau' => $fuseau,
			]);
		} catch (Throwable $erreur) {
			Debugger::log($erreur);
			Flight::response()->status(500);
			$this->afficher('tableau-de-bord/erreur', [
				'titre' => 'Tableau de bord',
				'message' => 'Les indicateurs ne peuvent pas être affichés pour le moment.',
			]);
		}
	}

	private function afficher(string $vue, array $donnees): void
	{
		$contenu = Flight::view()->fetch($vue, $donnees);
		Flight::render('layout', $donnees + ['contenu' => $contenu]);
	}
}
