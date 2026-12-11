<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';

exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Methode non autorisee : POST uniquement.');
}

if (!verifierCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Jeton de securite invalide.');
    header('Location: index.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Identifiant de produit invalide.');
    header('Location: index.php');
    exit;
}

try {
    $stockManager = new StockManager();
    $supprime = $stockManager->supprimerProduit($id);
    if ($supprime) {
        setFlash('success', 'Produit supprime avec succes.');
    } else {
        setFlash('error', 'Produit introuvable ou deja supprime.');
    }
} catch (Throwable $e) {
    setFlash('error', 'Erreur lors de la suppression du produit.');
}

header('Location: index.php');
exit;
