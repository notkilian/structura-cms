<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}
?>
<footer class="site-footer">
    <div class="site-footer-inner">
        <p>© <?= e(date('Y')) ?> <?= e($siteTitle) ?></p>
        <p class="site-footer-note"><?= e(t('site.footer_note')) ?></p>
    </div>
</footer>
</body>
</html>
