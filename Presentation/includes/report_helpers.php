<?php
/**
 * Small helpers shared by the Dashboard and report pages.
 */

if (!function_exists('chart_attrs')) {
    /**
     * Builds the data-* attributes of a chart container; Assets/js/charts.js draws it.
     * Usage: <div class="rc" <?= chart_attrs('donut', $config) ?>></div>
     */
    function chart_attrs(string $type, array $config): string {
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return 'data-chart="' . htmlspecialchars($type) . '" data-config="' . htmlspecialchars($json, ENT_QUOTES) . '"';
    }
}

if (!function_exists('rm')) {
    function rm($n): string { return 'RM ' . number_format((float)$n, 2); }
}

/** Chart script tag; place it at the bottom of each report page, before the footer. */
function report_scripts(string $base): string {
    $f = __DIR__ . '/../../Assets/js/charts.js';
    return '<script src="' . htmlspecialchars($base) . 'Assets/js/charts.js?v=' . (@filemtime($f) ?: 1) . '"></script>';
}
