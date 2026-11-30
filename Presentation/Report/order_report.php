<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/ReportService.php';
require_once __DIR__ . '/../includes/report_helpers.php';

$service = new ReportService();
$range   = $service->resolveRange($_GET['from'] ?? '', $_GET['to'] ?? '');
$r       = $service->orders($range);
$t       = $r['totals'];

$reportTitle = 'Order Report';
$pageTitle   = 'Order Report';
$bodyClass   = 'feedback-page order-page list-page report-page';
$navActive   = 'orders-report';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';
?>

<div class="ob-pagehead">
    <h1 class="page-title">Order Report</h1>
    <p class="page-sub">How many orders came in, and what kind of orders they were.</p>
    <?php include __DIR__ . '/../includes/report_links.php'; ?>
</div>

<?php include __DIR__ . '/../includes/report_filter.php'; ?>
<?php include __DIR__ . '/../includes/report_printhead.php'; ?>

<div class="ob-stats rp-stats-4">
    <div class="ob-stat"><small>Total Orders</small><strong><?= (int)$t['totalOrders'] ?></strong></div>
    <div class="ob-stat"><small>Completed</small><strong><?= (int)$t['completed'] ?></strong></div>
    <div class="ob-stat"><small>Pending</small><strong><?= (int)$t['pending'] ?></strong></div>
    <div class="ob-stat"><small>Cancelled</small><strong><?= (int)$t['cancelled'] ?></strong></div>
</div>

<section class="rp-card rp-full">
    <h2>Order Type</h2>
    <p class="rp-note">Dine-in vs takeaway (all orders in this period).</p>
    <div class="rc" <?= chart_attrs('donut', [
        'title' => 'Order type', 'items' => $r['byType'],
        'valueKey' => 'qty', 'valueFmt' => 'int', 'centerLabel' => 'Orders',
        'tip' => [
            ['label' => 'Quantity',   'key' => 'qty',     'fmt' => 'int'],
            ['label' => 'Percentage', 'key' => 'percent', 'fmt' => 'pct'],
        ],
    ]) ?>></div>
</section>

<?= report_scripts($base) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
