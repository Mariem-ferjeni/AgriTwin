<?php // Bas de page commun au Front Office et au Back Office ?>
</main>
<?php require_once __DIR__ . '/icones.php'; ?>
<button type="button" class="bouton-haut" id="bouton-haut" onclick="window.scrollTo({ top: 0 })" title="Haut de page" aria-label="Haut de page"><?= icone('haut') ?></button>
<?php if (isset($backOffice)): ?></div><?php endif; ?>
<?php require __DIR__ . '/grigori.php'; // Grigori, l'assistant d'AgriTwin ?>
<script src="../assets/validation.js?v=<?= filemtime(__DIR__ . '/../assets/validation.js') ?>"></script>
<script src="../assets/tableau.js?v=<?= filemtime(__DIR__ . '/../assets/tableau.js') ?>"></script>
</body>
</html>
