<?php
/**
 * 標題右邊（filter 框外面）的報表按鈕：Sales / Order / Product Sales Report。
 * 目前所在的報表不顯示它自己的按鈕。在 Orders 頁面（$navActive = 'orders'）全部都會顯示。
 *
 * @var string      $base       網站根路徑（header.php 算出來的）
 * @var Closure     $e          htmlspecialchars 的簡寫（header.php 定義的）
 * @var string|null $navActive  目前頁面代號：'sales' | 'orders-report' | 'product'（可以不設）
 */
$navActive = $navActive ?? '';
$RP = $base . 'Presentation/Report/';
$links = [
    'sales'         => ['sales_report.php',   'Sales Report',         '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    'orders-report' => ['order_report.php',   'Order Report',         '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>'],
    'product'       => ['product_sales_report.php', 'Product Sales Report', '<path d="M4 6h16M4 12h16M4 18h10"/>'],
];
?>
<div class="ob-quicklinks no-print">
    <?php foreach ($links as $key => [$file, $label, $icon]): if ($navActive === $key) continue; ?>
    <a href="<?= $e($RP . $file) ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
        <?= $e($label) ?>
    </a>
    <?php endforeach; ?>
</div>
