<?php
declare(strict_types=1);

/**
 * Valide les donnees POST d'un formulaire produit côte serveur
 * et retourne ['erreurs' => string[], 'valeurs' => array, 'produit' => ?Produit].
 */
function validerFormulaireProduit(array $post, StockManager $stockManager, ?int $produitId = null): array
{
    $erreurs = [];

    if (!verifierCsrfToken($post['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de securite invalide. Veuillez recharger la page.';
    }

    $libelleRaw = trim((string) ($post['libelle'] ?? ''));
    $prixRaw = str_replace(',', '.', trim((string) ($post['prix'] ?? '')));
    $quantiteRaw = trim((string) ($post['quantite'] ?? ''));
    $seuilRaw = trim((string) ($post['seuil_alerte'] ?? '5'));
    $categorieRaw = trim((string) ($post['categorie_id'] ?? ''));

    if ($libelleRaw === '') {
        $erreurs[] = 'Le libelle est obligatoire.';
    } elseif (mb_strlen($libelleRaw) > 150) {
        $erreurs[] = 'Le libelle ne doit pas depasser 150 caracteres.';
    }

    if ($prixRaw === '' || !is_numeric($prixRaw) || (float) $prixRaw <= 0) {
        $erreurs[] = 'Le prix doit etre un nombre strictement superieur a 0.';
    }

    if ($quantiteRaw === '' || filter_var($quantiteRaw, FILTER_VALIDATE_INT) === false || (int) $quantiteRaw < 0) {
        $erreurs[] = 'La quantite doit etre un entier superieur ou egal a 0.';
    }

    if ($seuilRaw === '' || filter_var($seuilRaw, FILTER_VALIDATE_INT) === false || (int) $seuilRaw < 0) {
        $erreurs[] = "Le seuil d'alerte doit etre un entier superieur ou egal a 0.";
    }

    $categorieId = null;
    if ($categorieRaw !== '') {
        $catInt = filter_var($categorieRaw, FILTER_VALIDATE_INT);
        if ($catInt === false || $catInt <= 0 || !$stockManager->categorieExiste($catInt)) {
            $erreurs[] = 'La categorie selectionnee est invalide.';
        } else {
            $categorieId = $catInt;
        }
    }

    $valeurs = [
        'libelle'      => $libelleRaw,
        'prix'         => $prixRaw,
        'quantite'     => $quantiteRaw,
        'seuil_alerte' => $seuilRaw,
        'categorie_id' => $categorieRaw,
    ];

    $produit = null;
    if (empty($erreurs)) {
        try {
            $produit = new Produit(
                $libelleRaw,
                (float) $prixRaw,
                (int) $quantiteRaw,
                (int) $seuilRaw,
                null,
                $categorieId,
                $produitId
            );
        } catch (InvalidArgumentException $ex) {
            $erreurs[] = $ex->getMessage();
        }
    }

    return [
        'erreurs' => $erreurs,
        'valeurs' => $valeurs,
        'produit' => $produit,
    ];
}
