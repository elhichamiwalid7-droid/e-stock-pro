<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'E-Stock Pro';
$bodyClass = $bodyClass ?? '';
$utilisateurConnecte = $_SESSION['user'] ?? null;
$flashes = function_exists('getFlashes') ? getFlashes() : [];
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — E-Stock Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($utilisateurConnecte !== null): ?>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-icon">ES</span>
                <span class="brand-text">E-Stock <strong>Pro</strong></span>
            </a>

            <nav class="nav-links">
                <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                    Inventaire
                </a>
                <?php if (estAdmin()): ?>
                    <a href="ajouter.php" class="nav-link <?= $currentPage === 'ajouter.php' ? 'active' : '' ?>">
                        + Ajouter un produit
                    </a>
                <?php endif; ?>
                <a href="export.php" class="nav-link">
                    Exporter CSV
                </a>
            </nav>

            <div class="user-panel">
                <div class="user-info">
                    <span class="user-name">
                        <?= e($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']) ?>
                    </span>
                    <span class="role-badge <?= estAdmin() ? 'role-admin' : 'role-gestionnaire' ?>">
                        <?= e($utilisateurConnecte['role']) ?>
                    </span>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Deconnexion</a>
            </div>
        </div>
    </header>
<?php endif; ?>

<main class="<?= $utilisateurConnecte !== null ? 'container main-content' : 'login-wrapper' ?>">
    <?php if (!empty($flashes)): ?>
        <div class="flash-stack">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
