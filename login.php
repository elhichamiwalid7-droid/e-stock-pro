<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';

if (estConnecte()) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de securite invalide. Veuillez reessayer.';
    }

    $email = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
    }
    if ($motDePasse === '') {
        $erreurs[] = 'Veuillez saisir votre mot de passe.';
    }

    if (empty($erreurs)) {
        try {
            $stockManager = new StockManager();
            $utilisateur = $stockManager->getUtilisateurByEmail($email);

            if ($utilisateur !== null && password_verify($motDePasse, $utilisateur->getMotDePasse())) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'     => $utilisateur->getId(),
                    'nom'    => $utilisateur->getNom(),
                    'prenom' => $utilisateur->getPrenom(),
                    'email'  => $utilisateur->getEmail(),
                    'role'   => $utilisateur->getRole(),
                ];
                unset($_SESSION['csrf_token']);

                setFlash('success', 'Bienvenue ' . $utilisateur->getNomComplet() . ' !');
                header('Location: index.php');
                exit;
            }

            $erreurs[] = 'Identifiants incorrects.';
        } catch (Throwable $e) {
            error_log('Erreur login : ' . $e->getMessage());
            $erreurs[] = 'Une erreur technique est survenue lors de la connexion.';
        }
    }
}

$pageTitle = 'Connexion';
$bodyClass = 'login-page';
$csrfToken = getCsrfToken();

require_once __DIR__ . '/templates/header.php';
?>

<div class="login-card">
    <div class="login-header">
        <div class="login-logo">ES</div>
        <h1>E-Stock Pro</h1>
        <p>Connectez-vous pour gerer l'inventaire</p>
    </div>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger" style="margin-bottom: 1rem;">
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="email">Adresse e-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?= e($email) ?>"
                placeholder="ex: elhichami@10.com"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="mot_de_passe">Mot de passe</label>
            <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                class="form-control"
                placeholder="--------"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>

    <div class="demo-box">
        <strong>Comptes de test :</strong>
        <div>Admin : <code>elhichami@10.com</code> / <code>kill.100</code></div>
        <div>Gestionnaire : <code>itatchi@10.com</code> / <code>kill.200</code></div>
    </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
