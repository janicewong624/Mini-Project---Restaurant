<?php
/**
 * 報表共用的日期篩選列。
 *
 * @var Closure $e            htmlspecialchars 的簡寫（header.php 定義的）
 * @var array   $range        ReportService::resolveRange() 的結果（from, to, errors...）
 * @var bool    $showGroup    可選，Sales Report 才會設成 true（Day / Month / Year）
 * @var string  $group        可選，'day' | 'month' | 'year'
 * @var bool    $showSearch   可選，Product Sales Report 才會設成 true
 * @var string  $searchQ      可選，搜尋字串
 * @var bool    $showPrint    可選，預設 true；Dashboard 設成 false
 */
$showGroup  = $showGroup  ?? false;
$group      = $group      ?? '';
$showSearch = $showSearch ?? false;
$searchQ    = $searchQ    ?? '';
$showPrint  = $showPrint  ?? true;

$today = date('Y-m-d');
$presets = [
    'Today'        => [$today, $today],
    'This month'   => [date('Y-m-01'), $today],
    'Last 30 days' => [date('Y-m-d', strtotime('-29 days')), $today],
    'This year'    => [date('Y-01-01'), $today],
];
?>
<form method="get" class="ob-filter no-print">
    <?php if ($showSearch): ?>
        <label class="grow">Search
            <input type="search" name="q" id="rpSearch" class="form-control" placeholder="Item or category" value="<?= $e($searchQ) ?>" autocomplete="off">
        </label>
    <?php endif; ?>
    <label>From <input type="date" name="from" class="form-control" value="<?= $e($range['from']) ?>"></label>
    <label>To <input type="date" name="to" class="form-control" value="<?= $e($range['to']) ?>"></label>
    <?php if ($showGroup): ?>
        <label>Group by
            <select name="group" class="form-control">
                <option value="day"   <?= $group === 'day'   ? 'selected' : '' ?>>Day</option>
                <option value="month" <?= $group === 'month' ? 'selected' : '' ?>>Month</option>
                <option value="year"  <?= $group === 'year'  ? 'selected' : '' ?>>Year</option>
            </select>
        </label>
    <?php endif; ?>
    <button type="submit" class="btn btn-gold btn-sm">Apply</button>
    <?php if ($showPrint): ?>
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">Print</button>
    <?php endif; ?>
</form>

<div class="ob-presets no-print">
    <?php foreach ($presets as $label => [$pf, $pt]):
        $qs = ['from' => $pf, 'to' => $pt];
        // 快速範圍不帶 group，讓 Sales Report 依範圍長度自動挑 Day / Month / Year
        if ($showSearch && $searchQ !== '') $qs['q'] = $searchQ;
    ?>
        <a href="?<?= $e(http_build_query($qs)) ?>"><?= $e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php foreach ($range['errors'] as $err): ?>
    <div class="alert alert-error ob-alert"><?= $e($err) ?></div>
<?php endforeach; ?>

<p class="ob-range no-print">Period: <strong><?= date('d/m/Y', strtotime($range['from'])) ?></strong> to
   <strong><?= date('d/m/Y', strtotime($range['to'])) ?></strong></p>
