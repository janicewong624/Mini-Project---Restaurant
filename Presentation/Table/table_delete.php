<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/TableService.php';

// No page of its own any more: the confirm dialog lives in table_list.php and posts here.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: table_list.php");
    exit;
}

$service = new TableService();
$id      = $_POST['id'] ?? '';
$table   = $service->getById($id);

if ($table === null) {
    order_flash_set("Table not found.", 'error');
} else {
    $result = $service->delete($id);
    if ($result['success']) {
        order_flash_set("Table " . $table['tableNumber'] . " has been deleted.");
    } else {
        order_flash_set(implode(' ', $result['errors']), 'error');
    }
}
header("Location: table_list.php");
exit;