<?php
// Entry point for /Order/: send each role to its own order page.
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_any();

header('Location: ' . ($user['role'] === 'Administrator' ? 'order_list.php' : 'my_orders.php'));
exit;
