<?php // Bas de page commun au Front Office et au Back Office ?>
</main>
<?php if (isset($backOffice)): ?></div><?php endif; ?>
<script src="../assets/validation.js?v=<?= filemtime(__DIR__ . '/../assets/validation.js') ?>"></script>
<?php if (isset($backOffice)): ?><script src="../assets/tableau.js?v=<?= filemtime(__DIR__ . '/../assets/tableau.js') ?>"></script><?php endif; ?>
</body>
</html>
