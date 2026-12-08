<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/OrderService.php';

$back = order_back_url('order_list.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $back);
    exit;
}

$service = new OrderService();
$id      = $_POST['id'] ?? '';

if ($service->getDetail($id) === null) {
    order_flash_set("Order not found.", 'error');
} else {
    $result = $service->delete($id);
    if ($result['success']) {
        order_flash_set("Order $id has been deleted.");
    } else {
        order_flash_set(implode(' ', $result['errors']), 'error');
    }
}
header("Location: " . $back);
exit;