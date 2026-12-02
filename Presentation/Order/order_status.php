<?php
/**
 * Admin changes an order's status straight from the order list (POST).
 * Order status and payment are separate; the rules live in OrderService::changeStatus().
 */
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/OrderService.php';

$back = order_back_url('order_list.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . $back); exit; }

$id = $_POST['id'] ?? '';
$to = $_POST['status'] ?? '';

$result = (new OrderService())->changeStatus($id, $to);
if ($result['success']) {
    order_flash_set("Order $id is now $to.");
} else {
    order_flash_set(implode(' ', $result['errors']), 'error');
}
header('Location: ' . $back);
exit;
