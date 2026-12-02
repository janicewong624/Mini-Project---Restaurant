<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/ReportService.php';
require_once __DIR__ . '/../includes/report_helpers.php';

$service = new ReportService();
$range   = $service->resolveRange($_GET['from'] ?? '', $_GET['to'] ?? '');
$searchQ = trim((string)($_GET['q'] ?? ''));
$r       = $service->productSales($range, $searchQ);

$showSearch  = true;
$reportTitle = 'Product Sales Report';
$pageTitle   = 'Product Sales Report';
$bodyClass   = 'feedback-page order-page list-page report-page';
$navActive   = 'product';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';
?>

<div class="ob-pagehead">
    <h1 class="page-title">Product Sales Report</h1>
    <a href="index.php" class="rp-back no-print"><span aria-hidden="true">&larr;</span> Back</a>
</div>

<?php include __DIR__ . '/../includes/report_filter.php'; ?>
<?php include __DIR__ . '/../includes/report_printhead.php'; ?>

<div class="ob-scroll" style="--ob-offset: 300px;">
<table class="table-clean rp-table" id="rpTable">
    <thead>
        <tr>
            <th>Category</th><th>Item</th>
            <th class="num">Qty</th><th class="num">Gross (RM)</th><th class="num">Nett (RM)</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($r['rows'] as $row): ?>
        <tr data-qty="<?= (int)$row['qty'] ?>" data-gross="<?= $e($row['gross']) ?>" data-nett="<?= $e($row['nett']) ?>"
            data-text="<?= $e(strtolower($row['category'] . ' ' . $row['foodName'])) ?>">
            <td><?= $e($row['category']) ?></td>
            <td><?= $e($row['foodName']) ?></td>
            <td class="num"><?= (int)$row['qty'] ?></td>
            <td class="num"><?= number_format($row['gross'], 2) ?></td>
            <td class="num"><?= number_format($row['nett'], 2) ?></td>
        </tr>
    <?php endforeach; ?>
        <tr id="rpEmpty" <?= $r['rows'] ? 'hidden' : '' ?>><td colspan="5">No items found.</td></tr>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2">Total</td>
            <td class="num" id="tQty"><?= (int)$r['totals']['qty'] ?></td>
            <td class="num" id="tGross"><?= number_format($r['totals']['gross'], 2) ?></td>
            <td class="num" id="tNett"><?= number_format($r['totals']['nett'], 2) ?></td>
        </tr>
    </tfoot>
</table>
</div>
<p class="tax-note rp-foot">Gross = total incl. 10% service charge and 6% SST. Nett = menu price total (excl. service charge and SST).</p>

<script>
// Live search: filter rows as you type and update the totals (print shows only the visible rows)
(function () {
    var input = document.getElementById('rpSearch');
    var rows  = Array.prototype.slice.call(document.querySelectorAll('#rpTable tbody tr[data-text]'));
    var empty = document.getElementById('rpEmpty');
    function fmt(n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function apply() {
        var q = input.value.trim().toLowerCase(), qty = 0, gross = 0, nett = 0, shown = 0;
        rows.forEach(function (tr) {
            var ok = q === '' || tr.dataset.text.indexOf(q) !== -1;
            tr.hidden = !ok;
            if (ok) { shown++; qty += +tr.dataset.qty; gross += +tr.dataset.gross; nett += +tr.dataset.nett; }
        });
        empty.hidden = shown !== 0;
        document.getElementById('tQty').textContent   = qty;
        document.getElementById('tGross').textContent = fmt(gross);
        document.getElementById('tNett').textContent  = fmt(nett);
    }
    input.addEventListener('input', apply);
    apply();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
