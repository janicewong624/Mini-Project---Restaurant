<?php
require_once __DIR__ . '/../Data/ReportData.php';

class ReportService {
    private ReportData $data;

    public function __construct() {
        $this->data = new ReportData();
    }

    /** 'YYYY-MM-DD' 而且是真的有這一天才回傳，否則 null */
    private static function validDate(string $s): ?string {
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $s : null;
    }

    /**
     * 整理報表的日期範圍。沒填 = 本月 1 號到今天。
     * @return array{from:string,to:string,toExclusive:string,errors:string[]}
     */
    public function resolveRange(string $from, string $to): array {
        $errors = [];
        $f = self::validDate(trim($from));
        $t = self::validDate(trim($to));

        if (trim($from) !== '' && $f === null) $errors[] = "Start date is not a valid date.";
        if (trim($to)   !== '' && $t === null) $errors[] = "End date is not a valid date.";

        $f = $f ?? date('Y-m-01');
        $t = $t ?? date('Y-m-d');

        if ($f > $t) {
            $errors[] = "Start date must not be after end date. Showing this month instead.";
            $f = date('Y-m-01');
            $t = date('Y-m-d');
        }
        return [
            'from'        => $f,
            'to'          => $t,
            'toExclusive' => date('Y-m-d', strtotime($t . ' +1 day')),
            'errors'      => $errors,
        ];
    }

    /** 服務費 10%、SST 6%（和 PaymentService 一樣：SST 是 (小計 + 服務費) 的 6%） */
    private const SERVICE_RATE = 0.10;
    private const SST_RATE     = 0.06;

    /** 把數量 / 金額的列表加上百分比（依 $key 欄位算占比，加總 = 100%） */
    private static function withPercent(array $rows, string $key): array {
        $sum = array_sum(array_map(fn($r) => (float)$r[$key], $rows));
        foreach ($rows as &$r) {
            $r['percent'] = $sum > 0 ? round((float)$r[$key] / $sum * 100, 1) : 0.0;
        }
        return $rows;
    }

    /** Dashboard：Total Orders、Nett Sales、category 圓餅、前五名菜色 */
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

    /** Sales Report：數據卡片 + 每日 / 月 / 年 gross sales + 付款方式 */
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
            'byPeriod' => $this->data->salesByPeriod($f, $t, $group),
            'byMethod' => self::withPercent($this->data->salesByMethod($f, $t), 'amount'),
        ];
    }

    /** Order Report：Total / Completed / Pending / Cancelled + 訂單類型圓餅 */
    public function orders(array $range): array {
        $f = $range['from'];
        $t = $range['toExclusive'];
        return [
            'totals' => $this->data->orderTotals($f, $t),
            'byType' => self::withPercent($this->data->ordersByType($f, $t), 'qty'),
        ];
    }

    /** Product Sales Report：全部菜單項目（可用 $search 搜尋 item / category） */
    public function productSales(array $range, string $search = ''): array {
        $rows = $this->data->productSales($range['from'], $range['toExclusive']);

        $search = trim($search);
        if ($search !== '') {
            $rows = array_values(array_filter($rows, fn($r) =>
                stripos($r['foodName'], $search) !== false || stripos($r['category'], $search) !== false));
        }

        $mult = (1 + self::SERVICE_RATE) * (1 + self::SST_RATE);     // nett -> gross（加服務費和 SST）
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
