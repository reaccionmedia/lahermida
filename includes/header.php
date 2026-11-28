<?php
/**
 * Header Maestro Reusable - La Hermida PWA (Desde 1968)
 * Incluye detección bimodal serverside (platform-ios / platform-android), tipografía Merchant-ExtraBold y estilos adaptativos.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../pwa_platform_detector.php';
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'La Hermida - Catálogo de Cueros';
$activePage = $activePage ?? 'catalogo';
$isAuthPage = $isAuthPage ?? false;
?>
<!DOCTYPE html>
<html lang="es" class="<?php echo e($pwa_platform); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#61140C">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="La Hermida">
    <meta name="description" content="Catálogo y Sistema de Cotización PWA - Curtiembre La Hermida (Desde 1968)">
    <title><?php echo e($pageTitle); ?></title>

    <!-- PWA Manifest & Icons -->
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/img/icon-192.png">
    <link rel="apple-touch-icon" href="assets/img/icon-192.png">

    <!-- Precarga de Tipografía Merchant-ExtraBold para la palabra "Catálogo" -->
    <link rel="preload" href="assets/fonts/Merchant-ExtraBold.ttf" as="font" type="font/ttf" crossorigin>

    <!-- Google Fonts: Nunito Sans & Roboto -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800&family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Estilos Bimodales PWA + Réplica Fiel de Mockups La Hermida -->
    <?php $cssVer = @filemtime(__DIR__ . '/../assets/css/estilos.min.css') ?: time(); ?>
    <link rel="stylesheet" href="assets/css/estilos.min.css?v=<?php echo $cssVer; ?>">

    <script>
    (function clearAppCacheOnEntry() {
        try {
            if (sessionStorage.getItem('hermida_cache_cleared')) return;
            sessionStorage.setItem('hermida_cache_cleared', '1');
            if ('caches' in window) {
                caches.keys().then(function (keys) {
                    return Promise.all(keys.map(function (key) { return caches.delete(key); }));
                }).catch(function () {});
            }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function (regs) {
                    return Promise.all(regs.map(function (reg) { return reg.update(); }));
                }).catch(function () {});
            }
        } catch (e) {}
    })();
    </script>
</head>
<body class="<?php echo $isAuthPage ? 'auth-body' : 'app-body'; ?> platform-android:bg-[#ffffff] platform-ios:bg-[#ffffff]">

<?php if (!$isAuthPage): ?>
<!-- Splash Screen La Hermida -->
<div id="harmony-splash" class="harmony-splash" style="background-image: none; background-color: #211615;">
    <div class="splash-content text-center position-relative" style="z-index: 2;">
        <div class="mb-3">
            <img src="assets/img/logo-hermida.svg" alt="La Hermida" width="226" height="30" style="filter: brightness(0) invert(1);">
        </div>
        <div class="splash-spinner-wrap mt-4">
            <div class="splash-spinner" style="border-top-color: #61140C; border-left-color: #61140C;"></div>
        </div>
    </div>
</div>
<script>
(function() {
    function hideHarmonySplash() {
        var s = document.getElementById('harmony-splash');
        if (s && !s.classList.contains('splash-hidden')) {
            s.classList.add('splash-hidden');
            s.style.opacity = '0';
            s.style.visibility = 'hidden';
            s.style.pointerEvents = 'none';
            setTimeout(function() { s.style.display = 'none'; }, 300);
        }
    }
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(hideHarmonySplash, 180);
    } else {
        document.addEventListener('DOMContentLoaded', function() { setTimeout(hideHarmonySplash, 180); });
        window.addEventListener('load', function() { setTimeout(hideHarmonySplash, 180); });
    }
    setTimeout(hideHarmonySplash, 700);
})();
</script>
<?php endif; ?>
