<?php
declare(strict_types=1);

/**
 * Formulaire partage pour ajouter et modifier un produit.
 * Variables attendues : $formAction, $submitLabel, $valeurs, $erreurs, $categories, $csrfToken.
 */
?>
<div class="card form-card">
    <div class="card-body">
        <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger" style="margin-bottom: 1.2rem;">
                <strong>Veuillez corriger les erreurs suivantes :</strong>
                <ul>
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= e($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="libelle">Libelle du produit *</label>
                <input
                    type="text"
                    id="libelle"
                    name="libelle"
                    class="form-control"
                    maxlength="150"
                    value="<?= e((string) ($valeurs['libelle'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="prix">Prix unitaire (DH) *</label>
                    <input
                        type="number"
                        id="prix"
                        name="prix"
                        class="form-control"
                        step="0.01"
                        min="0.01"
                        value="<?= e((string) ($valeurs['prix'] ?? '')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="categorie_id">Categorie</label>
                    <select id="categorie_id" name="categorie_id" class="form-control">
                        <option value="">-- Sans categorie --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option
                                value="<?= e((string) $cat['id']) ?>"
                                <?= (string) ($valeurs['categorie_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>
                            >
                                <?= e($cat['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="quantite">Quantite en stock *</label>
                    <input
                        type="number"
                        id="quantite"
                        name="quantite"
                        class="form-control"
                        min="0"
                        step="1"
                        value="<?= e((string) ($valeurs['quantite'] ?? '0')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="seuil_alerte">Seuil d'alerte *</label>
                    <input
                        type="number"
                        id="seuil_alerte"
                        name="seuil_alerte"
                        class="form-control"
                        min="0"
                        step="1"
                        value="<?= e((string) ($valeurs['seuil_alerte'] ?? '5')) ?>"
                        required
                    >
                </div>
            </div>

            <div class="form-actions">
                <a href="index.php" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= e($submitLabel) ?></button>
            </div>
        </form>
    </div>
</div>
