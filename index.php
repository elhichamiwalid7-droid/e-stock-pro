<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';

exigerConnexion();

$stockManager = new StockManager();

// Filtres courants (GET)
$recherche = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$categorieId = isset($_GET['categorie']) && $_GET['categorie'] !== ''
    ? filter_var($_GET['categorie'], FILTER_VALIDATE_INT)
    : null;
if ($categorieId === false || ($categorieId !== null && $categorieId <= 0)) {
    $categorieId = null;
}

// Traitement POST pour ajustement rapide de quantite (+ / -)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Jeton de securite invalide.');
    } else {
        $produitId = filter_var($_POST['produit_id'] ?? null, FILTER_VALIDATE_INT);
        $deltaInput = filter_var($_POST['delta'] ?? null, FILTER_VALIDATE_INT);

        if ($produitId && $produitId > 0 && in_array($deltaInput, [-1, 1], true)) {
            try {
                $ok = $stockManager->modifierQuantite($produitId, $deltaInput);
                if ($ok) {
                    setFlash('success', 'Quantite mise a jour avec succes.');
                } else {
                    setFlash('error', 'Impossible de diminuer la quantite en dessous de 0 (ou produit introuvable).');
                }
            } catch (Throwable $e) {
                setFlash('error', 'Erreur lors de la mise a jour de la quantite.');
            }
        } else {
            setFlash('error', 'Parametres de modification invalides.');
        }
    }

    // Pattern PRG en conservant les filtres actifs
    $queryParams = [];
    if ($recherche !== '') {
        $queryParams['q'] = $recherche;
    }
    if ($categorieId !== null) {
        $queryParams['categorie'] = $categorieId;
    }
    $redirectUrl = 'index.php' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');
    header('Location: ' . $redirectUrl);
    exit;
}

$stats = $stockManager->getStatistiques();
$categories = $stockManager->getAllCategories();
$produits = $stockManager->getAllProduits($categorieId, $recherche !== '' ? $recherche : null);

$pageTitle = 'Tableau de bord';
$csrfToken = getCsrfToken();
$isAdmin = estAdmin();

// Suffixe de requête pour conserver les filtres lors du POST +/-
$currentQuery = [];
if ($recherche !== '') {
    $currentQuery['q'] = $recherche;
}
if ($categorieId !== null) {
    $currentQuery['categorie'] = $categorieId;
}
$formAction = 'index.php' . (!empty($currentQuery) ? '?' . http_build_query($currentQuery) : '');

require_once __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Tableau de bord des stocks</h1>
        <p class="page-subtitle">Suivi en temps reel de l'inventaire et des seuils d'alerte</p>
    </div>

    <div class="header-actions">
        <a href="export.php" class="btn btn-secondary">Exporter CSV</a>
        <?php if ($isAdmin): ?>
            <a href="ajouter.php" class="btn btn-primary">+ Ajouter un produit</a>
        <?php endif; ?>
    </div>
</div>

<!-- 3 Cartes KPI -->
<section class="kpi-grid">
    <div class="kpi-card kpi-valeur">
        <span class="kpi-label">Valeur totale du stock</span>
        <span class="kpi-value"><?= e(number_format($stats['valeur_totale'], 2, ',', ' ')) ?> DH</span>
        <span class="kpi-meta">Somme (prix &times; quantite)</span>
    </div>

    <div class="kpi-card kpi-refs">
        <span class="kpi-label">Nombre de references</span>
        <span class="kpi-value"><?= e((string) $stats['nb_references']) ?></span>
        <span class="kpi-meta">Produits enregistres en catalogue</span>
    </div>

    <div class="kpi-card kpi-alertes">
        <span class="kpi-label">Produits en alerte</span>
        <span class="kpi-value <?= $stats['nb_alertes'] > 0 ? 'has-alerts' : '' ?>">
            <?= e((string) $stats['nb_alertes']) ?>
        </span>
        <span class="kpi-meta">Quantite &le; seuil d'alerte</span>
    </div>
</section>

<!-- Filtres + Tableau Produits -->
<section class="card">
    <div class="filter-bar">
        <form method="get" action="index.php" class="filter-form">
            <div class="filter-group">
                <label for="q">Rechercher par libelle</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    class="form-control"
                    placeholder="Nom du produit..."
                    value="<?= e($recherche) ?>"
                >
            </div>

            <div class="filter-group">
                <label for="categorie">Filtrer par categorie</label>
                <select id="categorie" name="categorie" class="form-control">
                    <option value="">Toutes les categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option
                            value="<?= e((string) $cat['id']) ?>"
                            <?= $categorieId === (int) $cat['id'] ? 'selected' : '' ?>
                        >
                            <?= e($cat['libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <?php if ($recherche !== '' || $categorieId !== null): ?>
                    <a href="index.php" class="btn btn-secondary">Reinitialiser</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <?php if (empty($produits)): ?>
            <div class="empty-state">
                <p>Aucun produit ne correspond a votre recherche.</p>
            </div>
        <?php else: ?>
            <table class="stock-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Libelle</th>
                        <th>Categorie</th>
                        <th>Prix unitaire</th>
                        <th>Quantite</th>
                        <th>Seuil</th>
                        <th>Statut</th>
                        <?php if ($isAdmin): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <?php
                            $enAlerte = $produit->estEnAlerte();
                            $enRupture = $produit->getQuantite() === 0;
                        ?>
                        <tr class="<?= $enAlerte ? 'row-alerte' : '' ?>">
                            <td>#<?= e((string) $produit->getId()) ?></td>
                            <td>
                                <div class="product-title"><?= e($produit->getLibelle()) ?></div>
                            </td>
                            <td>
                                <span class="category-pill">
                                    <?= e($produit->getCategorie() ?? 'Non categorise') ?>
                                </span>
                            </td>
                            <td><?= e(number_format($produit->getPrix(), 2, ',', ' ')) ?> DH</td>
                            <td>
                                <div class="qty-control">
                                    <form method="post" action="<?= e($formAction) ?>" class="qty-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="produit_id" value="<?= e((string) $produit->getId()) ?>">
                                        <input type="hidden" name="delta" value="-1">
                                        <button
                                            type="submit"
                                            class="btn-qty"
                                            title="Diminuer la quantite"
                                            aria-label="Diminuer la quantite"
                                            <?= $produit->getQuantite() <= 0 ? 'disabled' : '' ?>
                                        >-</button>
                                    </form>

                                    <span class="qty-value"><?= e((string) $produit->getQuantite()) ?></span>

                                    <form method="post" action="<?= e($formAction) ?>" class="qty-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="produit_id" value="<?= e((string) $produit->getId()) ?>">
                                        <input type="hidden" name="delta" value="1">
                                        <button
                                            type="submit"
                                            class="btn-qty"
                                            title="Augmenter la quantite"
                                            aria-label="Augmenter la quantite"
                                        >+</button>
                                    </form>
                                </div>
                            </td>
                            <td><?= e((string) $produit->getSeuilAlerte()) ?></td>
                            <td>
                                <?php if ($enRupture): ?>
                                    <span class="status-badge status-rupture">RUPTURE</span>
                                <?php elseif ($enAlerte): ?>
                                    <span class="status-badge status-alerte">ALERTE STOCK</span>
                                <?php else: ?>
                                    <span class="status-badge status-ok">EN STOCK</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td>
                                    <div class="actions-cell">
                                        <a
                                            href="modifier.php?id=<?= e((string) $produit->getId()) ?>"
                                            class="btn btn-secondary btn-sm"
                                        >Modifier</a>

                                        <form
                                            method="post"
                                            action="supprimer.php"
                                            onsubmit="return confirm('Confirmer la suppression de ce produit ?');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= e((string) $produit->getId()) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
