<?php
require_once __DIR__ . '/Database.php';

/**
 * Read-only report queries. Date ranges are always [from 00:00, toExclusive 00:00).
 * - Order Report / Dashboard count orders by orderDate.
 * - Sales / Product / Dashboard amounts use paymentDate and only count paymentStatus = 'Completed'.
 *
 * Amounts (same as PaymentService and the receipt):
 *   gross = paymentAmount (includes 10% service charge and 6% SST)
 *   nett  = gross - serviceCharge - sst (the menu subtotal)
 */
class ReportData {
    private PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        $this->pdo = $pdo ?? Database::connect();
    }

    private function rows(string $sql, array $params): array {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private static function span(string $from, string $to): array {
        return [$from . ' 00:00:00', $to . ' 00:00:00'];
    }

    // ===================== Orders (Dashboard / Order Report) =====================

    public function orderTotals(string $from, string $to): array {
        $rows = $this->rows(
            "SELECT COUNT(*) AS totalOrders,
                    COALESCE(SUM(CASE WHEN orderStatus = 'Pending'   THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN orderStatus = 'Completed' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN orderStatus = 'Cancelled' THEN 1 ELSE 0 END), 0) AS cancelled
             FROM orders
             WHERE orderDate >= ? AND orderDate < ?",
            self::span($from, $to)
        );
        return $rows[0];
    }

    /** Order count per order type (Dine-in / Takeaway). */
    public function ordersByType(string $from, string $to): array {
        return $this->rows(
            "SELECT orderType AS label, COUNT(*) AS qty
             FROM orders
             WHERE orderDate >= ? AND orderDate < ?
             GROUP BY orderType
             ORDER BY qty DESC",
            self::span($from, $to)
        );
    }

    // ===================== Sales =====================

    private const NETT = "(p.paymentAmount - COALESCE(p.serviceCharge, 0) - COALESCE(p.sst, 0))";

    public function salesTotals(string $from, string $to): array {
        $rows = $this->rows(
            "SELECT COUNT(*) AS payments,
                    COALESCE(SUM(p.paymentAmount), 0)         AS gross,
                    COALESCE(SUM(" . self::NETT . "), 0)      AS nett,
                    COALESCE(SUM(p.sst), 0)                   AS sst,
                    COALESCE(SUM(p.serviceCharge), 0)         AS service
             FROM payment p
             WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?",
            self::span($from, $to)
        );
        return $rows[0];
    }

    /** Gross sales per day / month / year. $group is whitelisted, so user input never reaches the SQL. */
    public function salesByPeriod(string $from, string $to, string $group): array {
        if ($group === 'year')      $expr = "DATE_FORMAT(p.paymentDate, '%Y')";
        elseif ($group === 'month') $expr = "DATE_FORMAT(p.paymentDate, '%Y-%m')";
        else                        $expr = "DATE(p.paymentDate)";
        return $this->rows(
            "SELECT $expr AS period, COUNT(*) AS payments,
                    COALESCE(SUM(p.paymentAmount), 0) AS gross
             FROM payment p
             WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?
             GROUP BY $expr
             ORDER BY period",
            self::span($from, $to)
        );
    }

    /** Payment methods: Cash / TNG eWallet / Credit/Debit Card (online payments are split by onlineType). */
    public function salesByMethod(string $from, string $to): array {
        return $this->rows(
            "SELECT CASE WHEN p.paymentMethod = 'Online Payment' AND p.onlineType IS NOT NULL AND p.onlineType <> ''
                         THEN p.onlineType ELSE COALESCE(p.paymentMethod, '-') END AS label,
                    COUNT(*) AS qty, COALESCE(SUM(p.paymentAmount), 0) AS amount
             FROM payment p
             WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?
             GROUP BY label
             ORDER BY amount DESC",
            self::span($from, $to)
        );
    }

    // ===================== Categories / Items (paid only) =====================

    /** Per category: quantity sold and menu subtotal (nett). */
    public function salesByCategory(string $from, string $to): array {
        return $this->rows(
            "SELECT COALESCE(NULLIF(m.category, ''), 'Others') AS label,
                    SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS amount
             FROM payment p
             JOIN orderitem oi ON oi.orderID = p.orderID
             JOIN menuitem m ON oi.menuItemID = m.menuItemID
             WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?
             GROUP BY label
             ORDER BY amount DESC",
            self::span($from, $to)
        );
    }

    /** Best sellers by quantity. */
    public function topItems(string $from, string $to, int $limit = 5): array {
        return $this->rows(
            "SELECT m.foodName AS label, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS amount
             FROM payment p
             JOIN orderitem oi ON oi.orderID = p.orderID
             JOIN menuitem m ON oi.menuItemID = m.menuItemID
             WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?
             GROUP BY m.menuItemID, m.foodName
             ORDER BY qty DESC, amount DESC, m.foodName
             LIMIT " . (int)$limit,
            self::span($from, $to)
        );
    }

    /** Product Sales Report: every menu item, including unsold ones (quantity 0). */
    public function productSales(string $from, string $to): array {
        return $this->rows(
            "SELECT m.menuItemID, COALESCE(NULLIF(m.category, ''), 'Others') AS category, m.foodName,
                    COALESCE(SUM(x.quantity), 0) AS qty, COALESCE(SUM(x.subtotal), 0) AS nett
             FROM menuitem m
             LEFT JOIN (
                 SELECT oi.menuItemID, oi.quantity, oi.subtotal
                 FROM orderitem oi
                 JOIN payment p ON p.orderID = oi.orderID
                 WHERE p.paymentStatus = 'Completed' AND p.paymentDate >= ? AND p.paymentDate < ?
             ) x ON x.menuItemID = m.menuItemID
             GROUP BY m.menuItemID, m.category, m.foodName
             ORDER BY category, m.foodName",
            self::span($from, $to)
        );
    }
}
