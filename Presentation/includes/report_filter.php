<?php
/**
 * Date filter bar shared by the Dashboard and the reports, with the quick-range buttons beside it.
 *
 * @var Closure $e           htmlspecialchars shortcut (set in header.php)
 * @var array   $range       result of ReportService::resolveRange() (from, to, errors...)
 * @var bool    $showGroup   optional, Sales Report only (Day / Month / Year)
 * @var string  $group       optional, 'day' | 'month' | 'year'
 * @var bool    $showSearch  optional, Product Sales Report only
 * @var string  $searchQ     optional, search text
 * @var bool    $showPrint   optional, default true; the Dashboard sets it to false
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
<form method="get" class="ob-filter ob-filter-full no-print">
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

<div class="rp-presetbar no-print">
    <div class="ob-presets">
        <?php foreach ($presets as $label => [$pf, $pt]):
            $qs = ['from' => $pf, 'to' => $pt];
            // No group in the link: the Sales Report picks Day / Month / Year from the range length
            if ($showSearch && $searchQ !== '') $qs['q'] = $searchQ;
            $isCurrent = $range['from'] === $pf && $range['to'] === $pt;
        ?>
            <a href="?<?= $e(http_build_query($qs)) ?>" class="<?= $isCurrent ? 'active' : '' ?>"><?= $e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <p class="ob-range">Period: <strong><?= date('d/m/Y', strtotime($range['from'])) ?></strong> to
       <strong><?= date('d/m/Y', strtotime($range['to'])) ?></strong></p>
</div>


<?php foreach ($range['errors'] as $err): ?>
    <div class="alert alert-error ob-alert"><?= $e($err) ?></div>
<?php endforeach; ?>
