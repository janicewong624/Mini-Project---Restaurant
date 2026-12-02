<?php
require_once __DIR__ . '/../Data/ReportData.php';

class ReportService {
    private ReportData $data;

    public function __construct() {
        $this->data = new ReportData();
    }

    /** Returns the string only if it is a real 'YYYY-MM-DD' date, otherwise null. */
    private static function validDate(string $s): ?string {
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $s : null;
    }

    /**
     * Normalises the report date range. Empty = 1st of this month to today.
     * @return array{from:string,to:string,toExclusive:string,errors:string[]}
     */
    public function resolveRange(string $from, string $to): array {
        $errors = [];
        $f = self::validDate(trim($from));
        $t = self::validDate(trim($to));

        if (trim($from) !== '' && $f === null) $errors[] = "Start date is not a valid date.";
        if (trim($to)   !== '' && $t === null) $errors[] = "End date is not a valid date.";

        // Default range = this year (1 Jan to today)
        $f = $f ?? date('Y-01-01');
        $t = $t ?? date('Y-m-d');

        if ($f > $t) {
            $errors[] = "Start date must not be after end date. Showing this year instead.";
            $f = date('Y-01-01');
            $t = date('Y-m-d');
        }
        return [
            'from'        => $f,
            'to'          => $t,
            'toExclusive' => date('Y-m-d', strtotime($t . ' +1 day')),
            'errors'      => $errors,
        ];
    }

    /** Service charge 10%, SST 6% (as in PaymentService: SST is 6% of subtotal + service charge). */
    private const SERVICE_RATE = 0.10;
    private const SST_RATE     = 0.06;

    /** Adds a 'percent' share to each row, based on the $key column (shares add up to 100%). */
    private static function withPercent(array $rows, string $key): array {
        $sum = array_sum(array_map(fn($r) => (float)$r[$key], $rows));
        foreach ($rows as &$r) {
            $r['percent'] = $sum > 0 ? round((float)$r[$key] / $sum * 100, 1) : 0.0;
        }
        return $rows;
    }

    /** Dashboard: total orders, nett sales, sales by category, top 5 items. */
    public function dashboard(array $range): array {
        $f = $range['from'];
        $t = $range['toExclusive'];
        return [
            'totalOrders' => (int)$this->data->orderTotals($f, $t)['totalOrders'],
            'nettSales'   => (float)$this->data->salesTotals($f, $t)['nett'],
            'categories'  => self::withPercent($this->data->salesByCategory($f, $t), 'amount'),
            'topItems'    => self::withPercent($this->data->topItems($f, $t, 5), 'amount'),
        ];
    }

    /** Sales Report: summary totals, gross sales per day / month / year, and payment methods. */
    public function sales(array $range, string $group = ''): array {
        $f = $range['from'];
        $t = $range['toExclusive'];

        if (!in_array($group, ['day', 'month', 'year'], true)) {
            $days  = (strtotime($range['to']) - strtotime($range['from'])) / 86400 + 1;
            $group = $days > 366 ? 'year' : ($days > 62 ? 'month' : 'day');
        }

        $totals = $this->data->salesTotals($f, $t);
        $totals['average'] = (int)$totals['payments'] > 0 ? (float)$totals['gross'] / (int)$totals['payments'] : 0.0;

        return [
            'group'    => $group,
            'totals'   => $totals,
            'byPeriod' => self::fillPeriods($this->data->salesByPeriod($f, $t, $group), $range['from'], $range['to'], $group),
            'byMethod' => self::withPercent($this->data->salesByMethod($f, $t), 'amount'),
        ];
    }

    /** Order Report: total / completed / pending / cancelled, and orders by type. */
    public function orders(array $range): array {
        $f = $range['from'];
        $t = $range['toExclusive'];
        return [
            'totals' => $this->data->orderTotals($f, $t),
            'byType' => self::withPercent($this->data->ordersByType($f, $t), 'qty'),
        ];
    }

    /**
     * Makes sure every day / month / year in the range has a row, so periods without
     * sales still appear on the chart with 0.
     * @param array  $rows  rows from ReportData::salesByPeriod (period, payments, gross)
     * @param string $from  first date of the range (Y-m-d)
     * @param string $to    last date of the range (Y-m-d)
     */
    private static function fillPeriods(array $rows, string $from, string $to, string $group): array {
        $found = [];
        foreach ($rows as $r) $found[$r['period']] = $r;

        if ($group === 'year')       { $step = 'P1Y'; $fmt = 'Y';     $start = new DateTime(substr($from, 0, 4) . '-01-01'); }
        elseif ($group === 'month')  { $step = 'P1M'; $fmt = 'Y-m';   $start = new DateTime(substr($from, 0, 7) . '-01'); }
        else                         { $step = 'P1D'; $fmt = 'Y-m-d'; $start = new DateTime($from); }

        $end = new DateTime($to);
        $out = [];
        for ($d = $start; $d <= $end; $d->add(new DateInterval($step))) {
            $key   = $d->format($fmt);
            $out[] = $found[$key] ?? ['period' => $key, 'payments' => 0, 'gross' => 0];
        }
        return $out;
    }

    /** Product Sales Report: every menu item (optionally filtered by $search on item / category). */
    public function productSales(array $range, string $search = ''): array {
        $rows = $this->data->productSales($range['from'], $range['toExclusive']);

        $search = trim($search);
        if ($search !== '') {
            $rows = array_values(array_filter($rows, fn($r) =>
                stripos($r['foodName'], $search) !== false || stripos($r['category'], $search) !== false));
        }

        $mult = (1 + self::SERVICE_RATE) * (1 + self::SST_RATE);     // nett -> gross (add service charge and SST)
        $tot  = ['qty' => 0, 'gross' => 0.0, 'nett' => 0.0];
        foreach ($rows as &$r) {
            $r['qty']   = (int)$r['qty'];
            $r['nett']  = (float)$r['nett'];
            $r['gross'] = round($r['nett'] * $mult, 2);
            $tot['qty']  += $r['qty'];
            $tot['gross'] += $r['gross'];
            $tot['nett']  += $r['nett'];
        }
        return ['rows' => $rows, 'totals' => $tot];
    }
}
