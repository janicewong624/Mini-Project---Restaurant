<?php
/**
 * Yellow dev-mode banner, shown only while ORDER_DEV_MODE is true.
 *
 * @var Closure     $e     htmlspecialchars shortcut (set in header.php)
 * @var string|null $role  Customer / Administrator / null (set in header.php)
 */
?>
<?php if (!empty($_SESSION['_dev'])): ?>
    <div class="ob-dev no-print">
        DEV MODE: login is not ready, you are viewing as <strong><?= $e($role) ?></strong>.
        <?php
            $other = $role === 'Administrator' ? 'customer' : 'admin';
            $q = http_build_query(array_merge($_GET, ['as' => $other]));
        ?>
        <a href="?<?= $e($q) ?>">Switch to <?= $other ?></a>
        <span>(set ORDER_DEV_MODE to false in includes/order_guard.php once login works)</span>
    </div>
<?php endif; ?>
