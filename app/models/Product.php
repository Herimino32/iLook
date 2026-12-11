<?php

namespace app\models;

use PDO;
use app\helpers\{ConfigRecherche, SearchHelper};
use app\attributes\{Filtre, Recherche, Triable};

#[Recherche(
    url: '/products',
    placeholder: 'Nom, référence, marque ou catégorie...',
    triDefaut: 'date',
    colonnes: ['p.reference', 'p.nom', 'p.marque', 'c.nom']
)]
#[Triable('reference', 'Référence', 'p.reference')]
#[Triable('nom', 'Produit', 'p.nom')]
#[Triable('categorie', 'Catégorie', 'c.nom')]
#[Triable('prix', 'Prix de vente', 'p.prix_vente')]
#[Triable('stock', 'Stock', 'p.stock')]
#[Triable('date', 'Date', 'p.date_creation')]
#[Filtre('categorie_id', 'Catégorie', 'select', [], 'p.categorie_id')]
#[Filtre('date_debut', 'Date de début', 'date', [], 'p.date_creation', '>=')]
#[Filtre('date_fin', 'Date de fin', 'date', [], 'p.date_creation', '<=')]
class Product
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Récupérer tous les produits avec leur catégorie.
     */
    public function getAll(string $recherche = ''): array
    {
        $sql = "
            SELECT
                p.id,
                p.reference,
                p.nom,
                p.marque,
                p.modele,
                p.prix_vente,
                p.stock,
                p.photo,
                c.nom AS categorie
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            WHERE p.date_suppression IS NULL
        ";

        $parametres = [];
        if ($recherche !== '') {
            $terme = '%' . strtr($recherche, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= "
                AND (
                    p.reference LIKE :reference ESCAPE '!'
                    OR p.nom LIKE :nom ESCAPE '!'
                    OR p.marque LIKE :marque ESCAPE '!'
                    OR c.nom LIKE :categorie ESCAPE '!'
                )
            ";
            $parametres = [
                'reference' => $terme,
                'nom' => $terme,
                'marque' => $terme,
                'categorie' => $terme,
            ];
        }

        $sql .= ' ORDER BY p.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametres);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countFiltered(array $params, bool $supprimes = false): int
    {
        $config = ConfigRecherche::depuis(self::class);
        [$where, $liaisons] = SearchHelper::construireWhere(
            $config,
            $params,
            $supprimes ? 'p.date_suppression IS NOT NULL' : 'p.date_suppression IS NULL'
        );

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id
             $where"
        );
        $stmt->execute($liaisons);

        return (int) $stmt->fetchColumn();
    }

    public function getFiltered(array $params, int $limite, int $offset, bool $supprimes = false): array
    {
        $config = ConfigRecherche::depuis(self::class);
        [$where, $liaisons] = SearchHelper::construireWhere(
            $config,
            $params,
            $supprimes ? 'p.date_suppression IS NOT NULL' : 'p.date_suppression IS NULL'
        );

        $colonne = $config['tri'][$params['tri']]['colonne'];
        $ordre = $params['ordre'];

        $stmt = $this->db->prepare(
            "SELECT
                p.id,
                p.reference,
                p.nom,
                p.marque,
                p.modele,
                p.prix_vente,
                p.stock,
                p.photo,
                c.nom AS categorie
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id
             $where
             ORDER BY $colonne $ordre, p.id DESC
             LIMIT :limite OFFSET :offset"
        );

        foreach ($liaisons as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


/**
 * Récupérer un produit par son identifiant avec sa catégorie.
 */
public function getById(int $id): array|false
{
    $sql = "
        SELECT
            p.id,
            p.reference,
            p.nom,
            p.marque,
            p.modele,
            p.description,
            p.matiere,
            p.couleur,
            p.taille,
            p.genre,
            p.prix_achat,
            p.prix_vente,
            p.stock,
            p.photo,
            p.date_creation,
            c.nom AS categorie,
            c.type AS categorie_type
        FROM produits p
        INNER JOIN categories c ON c.id = p.categorie_id
        WHERE p.id = :id
        AND p.date_suppression IS NULL
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}
/**
 * Récupérer toutes les catégories.
 */
public function getCategories(): array
{
    $sql = "
        SELECT id, nom, type
        FROM categories
        ORDER BY nom ASC
    ";

    return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Enregistrer un nouveau produit.
 */
public function create(array $donnees): int
{
    $sql = "
        INSERT INTO produits (
            categorie_id,
            reference,
            nom,
            marque,
            modele,
            description,
            matiere,
            couleur,
            taille,
            genre,
            prix_achat,
            prix_vente,
            stock,
            photo
        ) VALUES (
            :categorie_id,
            :reference,
            :nom,
            :marque,
            :modele,
            :description,
            :matiere,
            :couleur,
            :taille,
            :genre,
            :prix_achat,
            :prix_vente,
            :stock,
            :photo
        )
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($donnees);

    return (int) $this->db->lastInsertId();
}
public function referenceExiste(string $reference, ?int $id = null): bool
{
    $sql = "
        SELECT COUNT(*)
        FROM produits
        WHERE reference = :reference
    ";

    if ($id !== null) {
        $sql .= " AND id != :id";
    }

    $stmt = $this->db->prepare($sql);

    $parametres = ['reference' => $reference];

    if ($id !== null) {
        $parametres['id'] = $id;
    }

    $stmt->execute($parametres);

    return (int) $stmt->fetchColumn() > 0;
}
public function categorieExiste(int $categorieId): bool
{
    $stmt = $this->db->prepare(
        "SELECT COUNT(*) FROM categories WHERE id = :id"
    );

    $stmt->execute(['id' => $categorieId]);

    return (int) $stmt->fetchColumn() > 0;
}
public function update(int $id, array $donnees): bool
{
    $sql = "
        UPDATE produits SET
            categorie_id = :categorie_id,
            reference = :reference,
            nom = :nom,
            marque = :marque,
            modele = :modele,
            description = :description,
            matiere = :matiere,
            couleur = :couleur,
            taille = :taille,
            genre = :genre,
            prix_achat = :prix_achat,
            prix_vente = :prix_vente,
            stock = :stock
        WHERE id = :id
        AND date_suppression IS NULL
    ";

    $donnees['id'] = $id;

    $stmt = $this->db->prepare($sql);

    return $stmt->execute($donnees);
}

public function softDelete(int $id): bool
{
    $requete = $this->db->prepare(
        "UPDATE produits
         SET date_suppression = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
         WHERE id = :id AND date_suppression IS NULL"
    );
    $requete->execute(['id' => $id]);
    return $requete->rowCount() === 1;
}

public function forceDelete(int $id): bool
{
    $requete = $this->db->prepare(
        'DELETE FROM produits WHERE id = :id AND date_suppression IS NOT NULL'
    );
    $requete->execute(['id' => $id]);
    return $requete->rowCount() === 1;
}
}
