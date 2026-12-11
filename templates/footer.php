<?php
declare(strict_types=1);
?>
</main>

<?php if (!empty($_SESSION['user'])): ?>
    <footer class="footer">
        <div class="container footer-inner">
            <span>&copy; <?= date('Y') ?> E-Stock Pro — Gestion de Stock PHP POO &amp; MySQL</span>
            <span>Connecté en tant que <strong><?= e($_SESSION['user']['email']) ?></strong></span>
        </div>
    </footer>
<?php endif; ?>
</body>
</html>
