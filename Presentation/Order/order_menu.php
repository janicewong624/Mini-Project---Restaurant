<?php
/**
 * Receives the quantities posted from the Menu page.
 *   POST -> validate, store in the cart, go to Order Summary (guests log in first; the cart is kept)
 *   GET  -> back to Menu
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../Business/OrderService.php';

$menuUrl = '../Menu/index.php';

// Guest: keep the cart, then ask them to log in
if (empty($_SESSION['userID'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $service = new OrderService();
        [$cart, $errors] = $service->normalizeQuantities($_POST['qty'] ?? []);
        if ($errors || !$cart) {
            $_SESSION['menu_error'] = $errors ? implode(' ', $errors) : 'Please choose at least one item.';
            header("Location: $menuUrl");
            exit;
        }
        $_SESSION['cart'] = $cart;
    }
    $_SESSION['after_login']  = 'Presentation/Order/order_summary.php';
    $_SESSION['login_notice'] = 'Please log in to place your order. Your selection has been saved.';
    header('Location: ../auth/login.php');
    exit;
}

// Logged-in customer
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $menuUrl");
    exit;
}

$service = new OrderService();
[$cart, $errors] = $service->normalizeQuantities($_POST['qty'] ?? []);

if (!$errors && !$cart) {
    $errors[] = "Please choose at least one item.";
}
if ($errors) {
    order_flash_set(implode(' ', $errors), 'error');
    header("Location: $menuUrl");
    exit;
}

$_SESSION['cart'] = $cart;
header("Location: order_summary.php");
exit;