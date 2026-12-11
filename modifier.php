<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';
require_once __DIR__ . '/includes/produit_validator.php';

exigerAdmin();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Identifiant de produit invalide.');
    header('Location: index.php');
    exit;
}

$stockManager = new StockManager();
$produitExistant = $stockManager->getProduitById($id);

if ($produitExistant === null) {
    setFlash('error', 'Produit introuvable.');
    header('Location: index.php');
    exit;
}

$categories = $stockManager->getAllCategories();
$erreurs = [];
$valeurs = [
    'libelle'      => $produitExistant->getLibelle(),
    'prix'         => number_format($produitExistant->getPrix(), 2, '.', ''),
    'quantite'     => (string) $produitExistant->getQuantite(),
    'seuil_alerte' => (string) $produitExistant->getSeuilAlerte(),
    'categorie_id' => $produitExistant->getCategorieId() !== null ? (string) $produitExistant->getCategorieId() : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultat = validerFormulaireProduit($_POST, $stockManager, $id);
    $erreurs = $resultat['erreurs'];
    $valeurs = $resultat['valeurs'];

    if (empty($erreurs) && $resultat['produit'] !== null) {
        try {
            $stockManager->modifierProduit($resultat['produit']);
            setFlash('success', 'Produit modifie avec succes.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $erreurs[] = 'Impossible de mettre a jour le produit.';
        }
    }
}

$pageTitle = 'Modifier un produit';
$formAction = 'modifier.php?id=' . $id;
$submitLabel = 'Mettre a jour';
$csrfToken = getCsrfToken();

require_once __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Modifier le produit #<?= e((string) $id) ?></h1>
        <p class="page-subtitle"><?= e($produitExistant->getLibelle()) ?></p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Retour a la liste</a>
</div>

<?php require_once __DIR__ . '/templates/produit_form.php'; ?>
<?php require_once __DIR__ . '/templates/footer.php'; ?>
