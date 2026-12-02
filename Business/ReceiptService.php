<?php
require_once __DIR__ . '/../Data/ReceiptData.php';
require_once __DIR__ . '/MailService.php';

class ReceiptService {
    const NAME     = 'DineNest Restaurant';
    const ADDRESS  = 'No. 1, Jalan Contoh, Taman Contoh, 53300 Kuala Lumpur';
    const PHONE    = '+603-1234 5678';
    const TAX_NOTE = 'ALL PRICES ARE IN RINGGIT MALAYSIA AND ARE SUBJECT TO 10% SERVICE CHARGE AND 6% SST.';

    private ReceiptData $data;

    public function __construct(?PDO $pdo = null) {
        $this->data = new ReceiptData($pdo);
    }

    public function generate(string $paymentID): void {
        foreach (['Original', 'Duplicate'] as $type) {
            if (!$this->data->exists($paymentID, $type)) {
                $this->data->insert($paymentID, $type);
            }
        }
    }

    public function view(string $paymentID, string $type, ?string $onlyUserID = null): ?array {
        if (!in_array($type, ['Original', 'Duplicate'], true)) $type = 'Original';
        $receipt = $this->data->findByPayment($paymentID, $type);
        $header  = $this->data->getHeader($paymentID);
        if (!$receipt || !$header) return null;
        // Customers may only open their own receipts
        if ($onlyUserID !== null && (string)$header['userID'] !== $onlyUserID) return null;
        return [
            'receipt' => $receipt,
            'header'  => $header,
            'items'   => $this->data->getItems($header['orderID']),
            'type'    => $type,
        ];
    }

    /** 收據內容（不含外框），Email 與 Download 共用 */
    public function renderInner(array $data): string {
        $h = $data['header'];
        $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

        $total   = (float)$h['paymentAmount'];
        $service = (float)($h['serviceCharge'] ?? 0);
        $sst     = (float)($h['sst'] ?? 0);
        $sub     = $total - $service - $sst;
        $status  = $h['paymentStatus'] === 'Completed' ? 'PAID' : strtoupper($h['paymentStatus']);
        $method  = $h['paymentMethod'] . (!empty($h['onlineType']) ? ' (' . $h['onlineType'] . ')' : '');

        $rows = '<tr><th align="left" style="border-bottom:1px solid #999;">Item</th>'
              . '<th style="border-bottom:1px solid #999;">Qty</th>'
              . '<th align="right" style="border-bottom:1px solid #999;">Amount</th></tr>';
        foreach ($data['items'] as $it) {
            $rows .= '<tr><td>' . $e($it['foodName']) . '</td><td align="center">x' . (int)$it['quantity']
                   . '</td><td align="right">RM ' . number_format((float)$it['subtotal'], 2) . '</td></tr>';
        }

        return '<h2 style="text-align:center;margin:0;">' . $e(self::NAME) . '</h2>'
            . '<p style="text-align:center;margin:4px 0 12px;font-size:13px;color:#555;">' . $e(self::ADDRESS) . '<br>Tel: ' . $e(self::PHONE) . '</p>'
            . '<hr style="border:0;border-top:1px dashed #999;">'
            . '<p>Receipt No : ' . $e($data['receipt']['receiptID']) . '<br>'
            . 'Payment ID : ' . $e($h['paymentID']) . '<br>'
            . 'Order ID : ' . $e($h['orderID']) . ' (' . $e($h['orderType']) . ')<br>'
            . 'Date &amp; Time : ' . date('d/m/Y H:i', strtotime($h['paymentDate'])) . '<br>'
            . 'Customer : ' . $e($h['customerName']) . '<br>'
            . 'Table : ' . $e($h['tableNumber'] ?? '-') . '<br>'
            . 'Status : ' . $e($status) . '</p>'
            . '<hr style="border:0;border-top:1px dashed #999;">'
            . '<table width="100%" cellpadding="4" style="font-size:15px;border-collapse:collapse;">' . $rows . '</table>'
            . '<hr style="border:0;border-top:1px dashed #999;">'
            . '<p>Subtotal : RM ' . number_format($sub, 2) . '<br>'
            . 'Service Charge (10%) : RM ' . number_format($service, 2) . '<br>'
            . 'SST (6%) : RM ' . number_format($sst, 2) . '</p>'
            . '<p style="font-size:19px;"><strong>TOTAL : RM ' . number_format($total, 2) . '</strong></p>'
            . '<p>Payment Method : ' . $e($method) . '</p>'
            . '<hr style="border:0;border-top:1px dashed #999;">'
            . '<p style="text-align:center;margin:12px 0 4px;">Thank you for dining with us!</p>'
            . '<p style="text-align:center;font-size:11px;color:#555;">' . self::TAX_NOTE . '</p>';
    }

    /** Email 用：灰底 + 白紙 + 點狀上下邊 + 陰影（郵件客戶端不支援真鋸齒） */
    public function renderHtml(array $data): string {
        return '<div style="background:#ffffff;padding:20px 10px;">'
            . '<div style="font-family:\'Courier New\',monospace;font-size:15px;max-width:420px;margin:auto;background:#fff;'
            . 'border:1px solid #ddd;padding:24px;color:#222;">'
            . $this->renderInner($data)
            . '</div></div>';
    }

    public function emailToCustomer(string $paymentID): array {
        $data = $this->view($paymentID, 'Original');
        if (!$data) return ['success' => false, 'error' => 'Receipt not found.'];
        $h = $data['header'];
        if ($h['paymentStatus'] !== 'Completed') {
            return ['success' => false, 'error' => 'Only completed payments can be emailed.'];
        }

        $greeting = '<div style="font-family:Arial,sans-serif;text-align:left;margin:0 0 18px;color:#222;line-height:1.7;font-size:15px;">'
            . '<p style="margin:0 0 10px;">Dear ' . htmlspecialchars($h['customerName'], ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p style="margin:0 0 10px;">Thank you for dining with us at ' . htmlspecialchars(self::NAME, ENT_QUOTES, 'UTF-8') . '! '
            . 'We hope you enjoyed your meal and look forward to serving you again soon.</p>'
            . '<p style="margin:0;">Please find your receipt below.</p></div>';

        return (new MailService())->send(
            $h['customerEmail'], $h['customerName'],
            'Your receipt from ' . self::NAME . ' - Order ' . $h['orderID'],
            $greeting . $this->renderHtml($data)
        );
    }
}