<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/ReportService.php';
require_once __DIR__ . '/../includes/report_helpers.php';

$service = new ReportService();
$range   = $service->resolveRange($_GET['from'] ?? '', $_GET['to'] ?? '');
$r       = $service->sales($range, $_GET['group'] ?? '');
$t       = $r['totals'];
$group   = $r['group'];

// 圖表資料：x 軸標籤依 Day / Month / Year 不同
$cols = [];
foreach ($r['byPeriod'] as $p) {
    if ($group === 'year')       { $full = $p['period'];                                      $short = $p['period']; }
    elseif ($group === 'month')  { $ts = strtotime($p['period'] . '-01'); $full = date('F Y', $ts); $short = date('M y', $ts); }
    else                         { $ts = strtotime($p['period']);         $full = date('d M Y', $ts); $short = date('d/m', $ts); }
    $cols[] = ['label' => $full, 'short' => $short, 'gross' => (float)$p['gross'], 'payments' => (int)$p['payments']];
}
$groupName = ['day' => 'Day', 'month' => 'Month', 'year' => 'Year'][$group];

$showGroup   = true;
$reportTitle = 'Sales Report';
$pageTitle   = 'Sales Report';
$bodyClass   = 'feedback-page order-page list-page report-page';
$navActive   = 'sales';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';
?>

<div class="ob-pagehead">
    <h1 class="page-title">Sales Report</h1>
    <p class="page-sub">Sales from payments received (Completed).</p>
    <?php include __DIR__ . '/../includes/report_links.php'; ?>
</div>

<?php include __DIR__ . '/../includes/report_filter.php'; ?>
<?php include __DIR__ . '/../includes/report_printhead.php'; ?>

<!-- 1. 數據卡片 -->
<div class="ob-stats rp-stats-5">
    <div class="ob-stat"><small>Gross Sales</small><strong><?= $e(rm($t['gross'])) ?></strong></div>
    <div class="ob-stat"><small>Nett Sales</small><strong><?= $e(rm($t['nett'])) ?></strong></div>
    <div class="ob-stat"><small>SST (6%)</small><strong><?= $e(rm($t['sst'])) ?></strong></div>
    <div class="ob-stat"><small>Service Charge (10%)</small><strong><?= $e(rm($t['service'])) ?></strong></div>
    <div class="ob-stat"><small>Average Order Value</small><strong><?= $e(rm($t['average'])) ?></strong></div>
</div>

<!-- 2. Sales by Day / Month / Year -->
<section class="rp-card rp-full">
    <h2>Sales by <?= $e($groupName) ?></h2>
    <p class="rp-note">Gross sales per <?= strtolower($e($groupName)) ?>.</p>
    <div class="rc rc-columns" <?= chart_attrs('columns', [
        'title' => 'Gross sales by ' . strtolower($groupName), 'items' => $cols, 'valueKey' => 'gross',
        'xTitle' => $groupName, 'yTitle' => 'Gross sales (RM)',
        'tip' => [
            ['label' => 'Gross sales', 'key' => 'gross',    'fmt' => 'money'],
            ['label' => 'Paid orders', 'key' => 'payments', 'fmt' => 'int'],
        ],
    ]) ?>></div>
</section>

<!-- 3. Payment method -->
<section class="rp-card rp-full">
    <h2>Payment Method</h2>
    <p class="rp-note">Share of gross sales (amount paid) by payment method.</p>
    <div class="rc" <?= chart_attrs('donut', [
        'title' => 'Payment method', 'items' => $r['byMethod'],
        'valueKey' => 'amount', 'valueFmt' => 'money', 'centerLabel' => 'Gross sales',
        'tip' => [
            ['label' => 'Amount',     'key' => 'amount',  'fmt' => 'money'],
            ['label' => 'Percentage', 'key' => 'percent', 'fmt' => 'pct'],
        ],
    ]) ?>></div>
</section>

<?= report_scripts($base) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
