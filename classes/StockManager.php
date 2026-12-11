<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Produit.php';
require_once __DIR__ . '/Utilisateur.php';

/**
 * Gestionnaire de stock et des operations base de donnees via PDO prepare.
 */
class StockManager
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBDD::getInstance()->getPdo();
    }

    /**
     * Recherche un utilisateur par son adresse e-mail pour la connexion.
     */
    public function getUtilisateurByEmail(string $email): ?Utilisateur
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, nom, prenom, email, mot_de_passe, role
                 FROM utilisateurs
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => trim($email)]);
            $row = $stmt->fetch();

            if (!$row) {
                return null;
            }

            return new Utilisateur(
                $row['nom'],
                $row['prenom'],
                $row['email'],
                $row['mot_de_passe'],
                $row['role'],
                (int) $row['id']
            );
        } catch (PDOException $e) {
            error_log('Erreur getUtilisateurByEmail : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la recuperation de l’utilisateur.');
        }
    }

    /**
     * Retourne toutes les categories triees par libelle.
     */
    public function getAllCategories(): array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT id, libelle FROM categories ORDER BY libelle ASC');
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Erreur getAllCategories : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors du chargement des categories.');
        }
    }

    /**
     * Verifie si une categorie existe par son identifiant.
     */
    public function categorieExiste(int $categorieId): bool
    {
        try {
            $stmt = $this->pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $categorieId]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erreur categorieExiste : ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Recupere les produits avec filtre optionnel par categorie et recherche par libelle.
     *
     * @return Produit[]
     */
    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        try {
            $sql = 'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, p.categorie_id, p.date_ajout,
                           c.libelle AS categorie_nom
                    FROM produits p
                    LEFT JOIN categories c ON p.categorie_id = c.id
                    WHERE 1 = 1';
            $params = [];

            if ($categorieId !== null && $categorieId > 0) {
                $sql .= ' AND p.categorie_id = :categorie_id';
                $params[':categorie_id'] = $categorieId;
            }

            if ($recherche !== null && trim($recherche) !== '') {
                $sql .= ' AND p.libelle LIKE :recherche';
                $params[':recherche'] = '%' . trim($recherche) . '%';
            }

            $sql .= ' ORDER BY p.id DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $produits = [];
            foreach ($rows as $row) {
                $produits[] = $this->hydraterProduit($row);
            }

            return $produits;
        } catch (PDOException $e) {
            error_log('Erreur getAllProduits : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la recuperation des produits.');
        }
    }

    /**
     * Recupere un produit par son identifiant.
     */
    public function getProduitById(int $id): ?Produit
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, p.categorie_id, p.date_ajout,
                        c.libelle AS categorie_nom
                 FROM produits p
                 LEFT JOIN categories c ON p.categorie_id = c.id
                 WHERE p.id = :id
                 LIMIT 1'
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();

            return $row ? $this->hydraterProduit($row) : null;
        } catch (PDOException $e) {
            error_log('Erreur getProduitById : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la recuperation du produit.');
        }
    }

    /**
     * Retourne les statistiques KPI globales du stock.
     */
    public function getStatistiques(): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT
                    COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                    COUNT(*) AS nb_references,
                    COALESCE(SUM(CASE WHEN quantite <= seuil_alerte THEN 1 ELSE 0 END), 0) AS nb_alertes
                 FROM produits'
            );
            $stmt->execute();
            $stats = $stmt->fetch();

            return [
                'valeur_totale' => (float) ($stats['valeur_totale'] ?? 0),
                'nb_references' => (int) ($stats['nb_references'] ?? 0),
                'nb_alertes'    => (int) ($stats['nb_alertes'] ?? 0),
            ];
        } catch (PDOException $e) {
            error_log('Erreur getStatistiques : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors du calcul des statistiques.');
        }
    }

    /**
     * Ajoute un nouveau produit en base de donnees.
     */
    public function ajouterProduit(Produit $produit): int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
                 VALUES (:libelle, :prix, :quantite, :seuil_alerte, :categorie_id)'
            );
            $stmt->execute([
                ':libelle'      => $produit->getLibelle(),
                ':prix'         => $produit->getPrix(),
                ':quantite'     => $produit->getQuantite(),
                ':seuil_alerte' => $produit->getSeuilAlerte(),
                ':categorie_id' => $produit->getCategorieId(),
            ]);

            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('Erreur ajouterProduit : ' . $e->getMessage());
            throw new RuntimeException("Erreur lors de l'ajout du produit.");
        }
    }

    /**
     * Modifie un produit existant en base de donnees.
     */
    public function modifierProduit(Produit $produit): bool
    {
        if ($produit->getId() === null) {
            throw new InvalidArgumentException('ID du produit requis pour la modification.');
        }

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE produits
                 SET libelle = :libelle,
                     prix = :prix,
                     quantite = :quantite,
                     seuil_alerte = :seuil_alerte,
                     categorie_id = :categorie_id
                 WHERE id = :id'
            );

            return $stmt->execute([
                ':libelle'      => $produit->getLibelle(),
                ':prix'         => $produit->getPrix(),
                ':quantite'     => $produit->getQuantite(),
                ':seuil_alerte' => $produit->getSeuilAlerte(),
                ':categorie_id' => $produit->getCategorieId(),
                ':id'           => $produit->getId(),
            ]);
        } catch (PDOException $e) {
            error_log('Erreur modifierProduit : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la modification du produit.');
        }
    }

    /**
     * Ajuste la quantite d'un produit de maniere atomique sans passer sous 0.
     */
    public function modifierQuantite(int $id, int $delta): bool
    {
        try {
            $this->pdo->beginTransaction();

            $stmtSelect = $this->pdo->prepare(
                'SELECT quantite FROM produits WHERE id = :id FOR UPDATE'
            );
            $stmtSelect->execute([':id' => $id]);
            $quantiteActuelle = $stmtSelect->fetchColumn();

            if ($quantiteActuelle === false) {
                $this->pdo->rollBack();
                return false;
            }

            $nouvelleQuantite = (int) $quantiteActuelle + $delta;
            if ($nouvelleQuantite < 0) {
                $this->pdo->rollBack();
                return false;
            }

            $stmtUpdate = $this->pdo->prepare(
                'UPDATE produits SET quantite = :quantite WHERE id = :id'
            );
            $stmtUpdate->execute([
                ':quantite' => $nouvelleQuantite,
                ':id'       => $id,
            ]);

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erreur modifierQuantite : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la mise à jour de la quantite.');
        }
    }

    /**
     * Supprime un produit par son identifiant.
     */
    public function supprimerProduit(int $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Erreur supprimerProduit : ' . $e->getMessage());
            throw new RuntimeException('Erreur lors de la suppression du produit.');
        }
    }

    /**
     * Exporte l'ensemble du stock au format CSV telechargeable (separateur ';').
     */
    public function exporterStockCSV(): void
    {
        $produits = $this->getAllProduits();
        $nomFichier = 'inventaire_' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException("Impossible d'ouvrir le flux de sortie CSV.");
        }

        // BOM UTF-8 pour compatibilite Excel
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';');

        foreach ($produits as $produit) {
            $statut = $produit->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK';
            fputcsv(
                $output,
                [
                    $produit->getId(),
                    $produit->getLibelle(),
                    number_format($produit->getPrix(), 2, '.', ''),
                    $produit->getQuantite(),
                    $statut,
                    $produit->getCategorie() ?? 'Non categorise',
                ],
                ';'
            );
        }

        fclose($output);
    }

    /**
     * Hydrate un objet Produit depuis une ligne SQL.
     */
    private function hydraterProduit(array $row): Produit
    {
        return new Produit(
            $row['libelle'],
            (float) $row['prix'],
            (int) $row['quantite'],
            (int) $row['seuil_alerte'],
            $row['categorie_nom'] ?? null,
            $row['categorie_id'] !== null ? (int) $row['categorie_id'] : null,
            (int) $row['id'],
            $row['date_ajout'] ?? null
        );
    }
}
