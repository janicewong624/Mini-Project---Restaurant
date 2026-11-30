<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/ReportService.php';
require_once __DIR__ . '/../includes/report_helpers.php';

$service = new ReportService();
$range   = $service->resolveRange($_GET['from'] ?? '', $_GET['to'] ?? '');
$d       = $service->dashboard($range);

$showPrint  = false;
$pageTitle  = 'Dashboard';
$bodyClass  = 'feedback-page order-page list-page report-page';
$navActive  = '';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';

$tip = [
    ['label' => 'Quantity',   'key' => 'qty',     'fmt' => 'int'],
    ['label' => 'Amount',     'key' => 'amount',  'fmt' => 'money'],
    ['label' => 'Percentage', 'key' => 'percent', 'fmt' => 'pct'],
];
?>

<h1 class="page-title">Dashboard</h1>
<p class="page-sub">A quick look at orders and sales.</p>

<?php include __DIR__ . '/../includes/report_filter.php'; ?>

<div class="ob-stats rp-stats-2">
    <div class="ob-stat"><small>Total Orders</small><strong><?= (int)$d['totalOrders'] ?></strong></div>
    <div class="ob-stat wide"><small>Nett Sales</small><strong><?= $e(rm($d['nettSales'])) ?></strong></div>
</div>

<div class="rp-grid-2">
    <section class="rp-card">
        <h2>Sales by Category</h2>
        <p class="rp-note">Share of sales (menu amount) per category.</p>
        <div class="rc" <?= chart_attrs('donut', [
            'title' => 'Sales by category', 'items' => $d['categories'],
            'valueKey' => 'amount', 'valueFmt' => 'money', 'centerLabel' => 'Total sales', 'tip' => $tip,
        ]) ?>></div>
    </section>

    <section class="rp-card">
        <h2>Top 5 Menu Items</h2>
        <p class="rp-note">Best sellers by quantity sold.</p>
        <div class="rc" <?= chart_attrs('hbars', [
            'title' => 'Top 5 menu items', 'items' => $d['topItems'],
            'valueKey' => 'qty', 'valueFmt' => 'int', 'tip' => $tip,
        ]) ?>></div>
    </section>
</div>

<?= report_scripts($base) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
