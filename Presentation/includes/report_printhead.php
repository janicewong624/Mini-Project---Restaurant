<?php
/**
 * 列印時才會出現的報表抬頭：餐廳名稱、報表名稱、日期範圍、列印時間。
 * （螢幕上看不到，見 order.css 的 .print-only）
 *
 * @var Closure $e            htmlspecialchars 的簡寫
 * @var string  $restaurantName
 * @var string  $reportTitle  報表名稱
 * @var array   $range        ReportService::resolveRange() 的結果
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
