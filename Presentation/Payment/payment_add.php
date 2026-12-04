<?php
session_start();
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Administrator');
require_once __DIR__ . '/../../business/PaymentService.php';

$service    = new PaymentService();
$orders     = $service->getPayableOrders();
$errors     = [];
$orderID    = $_GET['orderID'] ?? '';
$method     = '';
$onlineType = '';

// 從列表／Edit 帶過來：若這筆 Pending 付款已選過付款方式，預設帶入（仍可修改）
if ($orderID !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pending = $service->getPendingByOrder($orderID);
    if ($pending) {
        $method     = $pending['paymentMethod'] ?? '';
        $onlineType = $pending['onlineType'] ?? '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderID    = $_POST['orderID'] ?? '';
    $method     = $_POST['method'] ?? '';
    $onlineType = $_POST['onlineType'] ?? '';
    $result     = $service->add($orderID, $method, $onlineType);

    if ($result['success']) {
        header("Location: ../Receipt/receipt_view.php?id=" . urlencode($result['id']));
        exit;
    }
    $errors = $result['errors'];
}

$pageTitle = 'Take Payment';
$bodyClass = 'feedback-page payment-page';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Take Payment</h1>
<p class="page-sub">Confirm payment received at the counter.</p>

<div class="panel">
    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= $e($err) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <div class="form-group">
            <label class="field" for="orderID">Order</label>
            <select id="orderID" name="orderID" class="form-control">
                <option value="">-- Select order --</option>
                <?php foreach ($orders as $o): ?>
                    <option value="<?= $e($o['orderID']) ?>"
                            data-amount="<?= number_format((float)$o['totalAmount'], 2, '.', '') ?>"
                            data-method="<?= $e($o['paymentMethod'] ?? '') ?>"
                            data-online="<?= $e($o['onlineType'] ?? '') ?>"
                        <?= $orderID === $o['orderID'] ? 'selected' : '' ?>>
                        <?= $e($o['orderID']) ?> · <?= $o['tableNumber'] !== null ? 'Table ' . $e($o['tableNumber']) : 'Takeaway' ?> · <?= $e($o['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="field">Payment Summary</label>
            <div class="form-control" style="line-height:1.8;">
                Subtotal: RM <span id="gGross">0.00</span><br>
                Service Charge (10%): RM <span id="gSvc">0.00</span><br>
                SST (6%): RM <span id="gSst">0.00</span><br>
                <strong>Total: RM <span id="gNett">0.00</span></strong>
            </div>
        </div>

        <div class="form-group">
            <label class="field" for="method">Payment Method</label>
            <select id="method" name="method" class="form-control">
                <option value="">-- Select method --</option>
                <?php foreach (PaymentService::METHODS as $m): ?>
                    <option value="<?= $e($m) ?>" <?= $method === $m ? 'selected' : '' ?>><?= $e($m) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" id="onlineBox" style="display:none;">
            <label class="field" for="onlineType">Online Payment Type</label>
            <select id="onlineType" name="onlineType" class="form-control">
                <option value="">-- Select type --</option>
                <?php foreach (PaymentService::ONLINE_TYPES as $t): ?>
                    <option value="<?= $e($t) ?>" <?= $onlineType === $t ? 'selected' : '' ?>><?= $e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-gold btn-sm">Confirm Payment</button>
        <a href="payment_list.php" class="btn btn-secondary btn-sm">Back</a>
    </form>
</div>

<script>
const sel       = document.getElementById('orderID');
const methodSel = document.getElementById('method');
const onlineBox = document.getElementById('onlineBox');
const onlineSel = document.getElementById('onlineType');

function showAmount() {
    const g = parseFloat(sel.options[sel.selectedIndex].dataset.amount) || 0;
    const s = Math.round(g * 0.10 * 100) / 100;
    const t = Math.round((g + s) * 0.06 * 100) / 100;
    document.getElementById('gGross').textContent = g.toFixed(2);
    document.getElementById('gSvc').textContent   = s.toFixed(2);
    document.getElementById('gSst').textContent   = t.toFixed(2);
    document.getElementById('gNett').textContent  = (g + s + t).toFixed(2);
}

function toggleOnline() {
    const on = methodSel.value === 'Online Payment';
    onlineBox.style.display = on ? 'block' : 'none';
    if (!on) onlineSel.value = '';
}

// 換選訂單：更新金額，並帶入該訂單已選過的付款方式（可再修改）
sel.addEventListener('change', () => {
    showAmount();
    const o = sel.options[sel.selectedIndex];
    methodSel.value = o.dataset.method || '';
    toggleOnline();
    onlineSel.value = o.dataset.online || '';
});
methodSel.addEventListener('change', toggleOnline);

showAmount();
toggleOnline();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>