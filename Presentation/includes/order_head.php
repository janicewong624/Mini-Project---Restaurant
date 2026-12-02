<?php
/**
 * Include after header.php: loads order.css, then shows the dev-mode banner.
 *
 * @var string $base  site root path (set in header.php)
 */
?>
<link rel="stylesheet" href="<?= $base ?>Assets/css/order.css?v=<?= @filemtime(__DIR__ . '/../../Assets/css/order.css') ?: 1 ?>">
<?php include __DIR__ . '/order_nav.php'; ?>
