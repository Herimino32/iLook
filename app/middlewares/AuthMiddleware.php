<?php
namespace app\middlewares;

use app\models\UtilisateurModel;
use app\utils\Acces;
use app\utils\Redirection;
use Flight;

class AuthMiddleware
{
	public function __construct(private array $rolesAutorises = [])
	{
	}

	public function before(array $params): void
	{
		if (Acces::utilisateur() === null) {
			if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
				$urlRetour = $_SERVER['REQUEST_URI'] ?? '/';
				if (Redirection::estInterne($urlRetour)) {
					$_SESSION['url_retour'] = $urlRetour;
				}
			}
			$_SESSION['flash'] = 'Veuillez vous connecter.';
			Flight::redirect('/connexion');
			Flight::halt(302, '', true);
		}

		$utilisateur = Acces::utilisateur();
		$model = new UtilisateurModel(Flight::db());
		$utilisateurBase = $model->trouverParId((int) ($utilisateur['id'] ?? 0));
		if ($utilisateurBase === false) {
			$_SESSION = [];
			Flight::redirect('/connexion');
			Flight::halt(302, '', true);
		}

		$_SESSION['utilisateur'] = $utilisateurBase;
		if ($this->rolesAutorises !== [] && !in_array($utilisateurBase['role'], $this->rolesAutorises, true)) {
			Acces::refuser();
		}
	}
}
