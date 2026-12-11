<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';
require_once __DIR__ . '/includes/produit_validator.php';

exigerAdmin();

$stockManager = new StockManager();
$categories = $stockManager->getAllCategories();

$erreurs = [];
$valeurs = [
    'libelle'      => '',
    'prix'         => '',
    'quantite'     => '0',
    'seuil_alerte' => '5',
    'categorie_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultat = validerFormulaireProduit($_POST, $stockManager);
    $erreurs = $resultat['erreurs'];
    $valeurs = $resultat['valeurs'];

    if (empty($erreurs) && $resultat['produit'] !== null) {
        try {
            $stockManager->ajouterProduit($resultat['produit']);
            setFlash('success', 'Produit ajoute avec succès.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $erreurs[] = "Impossible d'enregistrer le produit en base de donnees.";
        }
    }
}

$pageTitle = 'Ajouter un produit';
$formAction = 'ajouter.php';
$submitLabel = 'Enregistrer le produit';
$csrfToken = getCsrfToken();

require_once __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Ajouter un produit</h1>
        <p class="page-subtitle">Creer une nouvelle reference dans l'inventaire</p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Retour a la liste</a>
</div>

<?php require_once __DIR__ . '/templates/produit_form.php'; ?>
<?php require_once __DIR__ . '/templates/footer.php'; ?>
