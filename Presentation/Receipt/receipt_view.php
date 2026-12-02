<?php
session_start();
require_once __DIR__ . '/../includes/auth_check.php';
if (empty($_SESSION['userID'])) { header('Location: ../auth/login.php'); exit; }
$isAdmin = ($_SESSION['role'] ?? '') === 'Administrator';
if (!$isAdmin && ($_SESSION['role'] ?? '') !== 'Customer') { http_response_code(403); exit('Access denied.'); }
$ownerOnly = $isAdmin ? null : (string)$_SESSION['userID'];
require_once __DIR__ . '/../../Business/ReceiptService.php';

$id   = $_GET['id'] ?? '';
$type = $isAdmin ? ($_GET['type'] ?? 'Original') : 'Original';   // customers only get the Customer Copy

$mailMsg = ''; $mailOk = false;
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $r = (new ReceiptService())->emailToCustomer($id);
    $mailOk  = $r['success'];
    $mailMsg = $mailOk ? 'Receipt has been emailed to the customer.' : ($r['error'] ?? 'Failed to send.');
}

$data = (new ReceiptService())->view($id, $type, $ownerOnly);
if ($data === null) {
    $backUrl = $isAdmin ? '../Payment/payment_list.php' : '../Order/my_orders.php';
    exit("Receipt not found. <a href='" . $backUrl . "'>Back</a>");
}
$h      = $data['header'];
$type   = $data['type'];
$voided = $h['paymentStatus'] === 'Cancelled';
$nett    = (float)$h['paymentAmount'];
$service = (float)($h['serviceCharge'] ?? 0);
$sst     = (float)($h['sst'] ?? 0);
$gross   = $nett - $service - $sst;

$pageTitle = 'Receipt';
$bodyClass = 'feedback-page payment-page receipt-page';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($mailMsg): ?>
    <div class="alert <?= $mailOk ? 'alert-success' : 'alert-error' ?> no-print" style="max-width:380px;margin:0 auto 14px;">
        <?= $e($mailMsg) ?>
    </div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="receipt-tabs no-print">
    <a href="?id=<?= urlencode($id) ?>&type=Original"  class="<?= $type === 'Original'  ? 'active' : '' ?>">Customer Copy (Original)</a>
    <a href="?id=<?= urlencode($id) ?>&type=Duplicate" class="<?= $type === 'Duplicate' ? 'active' : '' ?>">Restaurant Copy (Duplicate)</a>
</div>
<?php endif; ?>

<div class="receipt">
    <?php if ($voided): ?><div class="receipt-void">VOIDED</div><?php endif; ?>
    <h2><?= $e(ReceiptService::NAME) ?></h2>
    <p class="center rc-sub"><?= $e(ReceiptService::ADDRESS) ?><br>Tel: <?= $e(ReceiptService::PHONE) ?></p>
    <hr>
    <p>Receipt No : <?= $e($data['receipt']['receiptID']) ?></p>
    <p>Payment ID : <?= $e($h['paymentID']) ?></p>
    <p>Order ID   : <?= $e($h['orderID']) ?> (<?= $e($h['orderType']) ?>)</p>
    <p>Date &amp; Time : <?= date('d/m/Y H:i', strtotime($h['paymentDate'])) ?></p>
    <p>Customer   : <?= $e($h['customerName']) ?></p>
    <p>Table      : <?= $e($h['tableNumber'] ?? '-') ?></p>
    <p>Status     : <?= $voided ? 'CANCELLED' : 'PAID' ?></p>
    <hr>
    <table>
        <tr><th>Item</th><th>Qty</th><th class="r">Amount</th></tr>
        <?php foreach ($data['items'] as $it): ?>
        <tr>
            <td><?= $e($it['foodName']) ?></td>
            <td style="text-align:center;">x<?= (int)$it['quantity'] ?></td>
            <td class="r">RM <?= number_format((float)$it['subtotal'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <p>Subtotal : RM <?= number_format($gross, 2) ?></p>
    <p>Service Charge (10%) : RM <?= number_format($service, 2) ?></p>
    <p>SST (6%) : RM <?= number_format($sst, 2) ?></p>
    <p class="total">TOTAL <span>RM <?= number_format($nett, 2) ?></span></p>
    <p>Payment Method : <?= $e($h['paymentMethod']) ?><?= !empty($h['onlineType']) ? ' (' . $e($h['onlineType']) . ')' : '' ?></p>
    <hr>
    <p class="center">Thank you for dining with us!</p>
        <p class="center rc-sub" style="font-size:.72rem;">ALL PRICES ARE IN RINGGIT MALAYSIA AND ARE SUBJECT TO 10% SERVICE CHARGE AND 6% SST.</p>
</div>

<div class="no-print" style="display:flex;justify-content:center;align-items:center;flex-wrap:wrap;gap:8px;margin-top:16px;">
    <button onclick="window.print()" class="btn btn-gold btn-sm">Print</button>
    <a href="receipt_download.php?id=<?= urlencode($id) ?>&type=<?= urlencode($type) ?>" class="btn btn-gold btn-sm">Download</a>
    <?php if ($isAdmin && !$voided): ?>
        <form method="post" style="margin:0;">
            <button type="submit" name="send_email" class="btn btn-gold btn-sm">Email to Customer</button>
        </form>
    <?php endif; ?>
    <?php if ($isAdmin): ?>
        <a href="../Payment/payment_list.php" class="btn btn-secondary btn-sm">Back to Payments</a>
    <?php else: ?>
        <a href="../Order/my_orders.php" class="btn btn-secondary btn-sm">Back to My Orders</a>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>