<?php
session_start();
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Administrator');
require_once __DIR__ . '/../../business/ReceiptService.php';

$svc  = new ReceiptService();
$data = $svc->view($_GET['id'] ?? '', $_GET['type'] ?? 'Original');
if (!$data) { http_response_code(404); exit('Receipt not found.'); }

$name = 'receipt_' . preg_replace('/[^A-Za-z0-9_-]/', '', $data['header']['paymentID']) . '.html';
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $name . '"');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Receipt</title>
<style>
  body { background:#fff; padding:30px; font-family:"Courier New",monospace; }
  .rc { max-width:420px; margin:30px auto; background:#fff; padding:26px 24px;
        font-size:15px; color:#222; filter:none; border:1px solid #ddd; }
  .rc::before, .rc::after { display:none; }
</style>
</head>
<body>
<div class="rc"><?= $svc->renderInner($data) ?></div>
</body>
</html>