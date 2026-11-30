<?php
/**
 * 報表頁共用的小工具（Dashboard / Sales / Order / Product 都會用到）。
 */

if (!function_exists('chart_attrs')) {
    /**
     * 產生圖表容器的 data-* 屬性，Assets/js/charts.js 會自動畫出來。
     * 用法：<div class="rc" <?= chart_attrs('donut', $config) ?>></div>
     */
    function chart_attrs(string $type, array $config): string {
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return 'data-chart="' . htmlspecialchars($type) . '" data-config="' . htmlspecialchars($json, ENT_QUOTES) . '"';
    }
}

if (!function_exists('rm')) {
    function rm($n): string { return 'RM ' . number_format((float)$n, 2); }
}

/** 圖表程式（放在每個報表頁最下面，footer 之前） */
function report_scripts(string $base): string {
    $f = __DIR__ . '/../../Assets/js/charts.js';
    return '<script src="' . htmlspecialchars($base) . 'Assets/js/charts.js?v=' . (@filemtime($f) ?: 1) . '"></script>';
}
