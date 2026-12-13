<?php
// Shell for the post-login workspace mockup. Expects $role, $screen, $pageTitle and $assetRoot.
require __DIR__ . '/header.php';
$asset = function ($path) use ($assetRoot) {
    return htmlspecialchars($assetRoot . $path, ENT_QUOTES, 'UTF-8') . '?v=' . @filemtime(dirname(__DIR__) . '/' . $path);
};
?>
    <link rel="stylesheet" href="<?= $asset('assets/css/workspace.css') ?>">
    <script>
      window.WHEELTRACK_WS = <?= json_encode(['role' => $role, 'screen' => $screen, 'root' => $assetRoot], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
    </script>
    <script src="<?= $asset('assets/js/config.js') ?>"></script>
    <script src="<?= $asset('assets/js/workspace-data.js') ?>"></script>
    <script src="<?= $asset('assets/js/workspace.js') ?>"></script>
  </body>
</html>
