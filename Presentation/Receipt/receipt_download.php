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
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Receipt</title></head><body style="background:#fff;padding:20px;">'
   . $svc->renderHtml($data, false) . '</body></html>';