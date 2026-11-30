<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();

$pageTitle = 'Reports';
$bodyClass = 'feedback-page order-page';
$navActive = '';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';

$cards = [
    ['sales_report.php', 'Sales Report', 'Gross and nett sales, SST, service charge, sales by day / month / year and payment methods.',
        '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    ['order_report.php', 'Order Report', 'Total, completed, pending and cancelled orders, and the split by order type.',
        '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>'],
    ['product_sales_report.php', 'Product Sales Report', 'Quantity, gross and nett sales for every menu item, with search.',
        '<path d="M4 6h16M4 12h16M4 18h10"/>'],
];
?>

<h1 class="page-title">Reports</h1>
<p class="page-sub">See how the restaurant is doing.</p>

<div class="ob-reportcards">
    <?php foreach ($cards as [$file, $title, $text, $icon]): ?>
    <a class="ob-reportcard" href="<?= $e($file) ?>">
        <span class="ob-reportcard-icon">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
        </span>
        <h3><?= $e($title) ?></h3>
        <p><?= $e($text) ?></p>
        <span class="ob-reportcard-btn">View Report <span aria-hidden="true">&rarr;</span></span>
    </a>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
