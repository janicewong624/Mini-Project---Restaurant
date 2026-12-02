<?php
/**
 * Report heading that only appears when printing: restaurant, report name, period, print time.
 * (hidden on screen, see .print-only in order.css)
 *
 * @var Closure $e
 * @var string  $restaurantName
 * @var string  $reportTitle
 * @var array   $range  result of ReportService::resolveRange()
 */
?>
<div class="print-only print-head">
    <div class="print-brand"><?= $e($restaurantName) ?></div>
    <h1><?= $e($reportTitle) ?></h1>
    <div class="print-meta">
        <span>Period: <strong><?= date('d/m/Y', strtotime($range['from'])) ?> &ndash; <?= date('d/m/Y', strtotime($range['to'])) ?></strong></span>
        <span>Printed: <?= date('d/m/Y H:i') ?></span>
    </div>
</div>
