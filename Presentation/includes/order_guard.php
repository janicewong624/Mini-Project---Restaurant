<?php
/**
 * Login guards shared by the Order / Table / Report / Dashboard pages.
 * Required session keys: userID, name, role (Customer | Administrator).
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// true = auto-login with a test account when nobody is logged in (a yellow banner is shown).
// Must be false in the final version.
const ORDER_DEV_MODE = true;

/** Dev mode: log in as the first customer in the database; add ?as=admin to switch to admin. */
function order_dev_login(): void {
    if (!ORDER_DEV_MODE) return;

    $isDev = !empty($_SESSION['_dev']);
    if (!empty($_SESSION['role']) && !$isDev) return;   // real login, leave it alone

    $as = $_GET['as'] ?? ($isDev && ($_SESSION['role'] ?? '') === 'Administrator' ? 'admin' : 'customer');
    if ($as === 'admin') {
        $_SESSION['userID'] = 'A0001';
        $_SESSION['name']   = 'Dev Admin';
        $_SESSION['role']   = 'Administrator';
        $_SESSION['_dev']   = true;
    } elseif ($as === 'customer') {
        require_once __DIR__ . '/../../Data/UserData.php';
        $customers = (new UserData())->getCustomers();
        if (!$customers) order_deny('No customer account is available for the development login.');

        $_SESSION['userID'] = (string)$customers[0]['userID'];
        $_SESSION['name']   = $customers[0]['name'];
        $_SESSION['role']   = 'Customer';
        $_SESSION['_dev']   = true;
    }
}

function order_deny(string $message): void {
    http_response_code(403);
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Access denied</title></head>"
       . "<body style='font-family:sans-serif;padding:40px;'>"
       . "<h2>Access denied</h2><p>" . htmlspecialchars($message) . "</p>"
       . "<p><a href='../../index.php'>Back to home</a></p></body></html>";
    exit;
}

/** Requires a logged-in user of any role. Returns ['role' => ..., 'userID' => ..., 'name' => ...]. */
function guard_any(): array {
    order_dev_login();
    if (empty($_SESSION['role']) || empty($_SESSION['userID'])) {
        header('Location: ../auth/login.php');
        exit;
    }
    return [
        'role'   => $_SESSION['role'],
        'userID' => $_SESSION['userID'],
        'name'   => $_SESSION['name'] ?? '',
    ];
}

function guard_customer(): array {
    $u = guard_any();
    if ($u['role'] !== 'Customer') order_deny('This page is for customers only.');
    return $u;
}

function guard_admin(): array {
    $u = guard_any();
    if ($u['role'] !== 'Administrator') order_deny('This page is for administrators only.');
    return $u;
}

/** One-time message shown after a redirect. $kind is 'success' or 'error'. */
function order_flash_set(string $msg, string $kind = 'success'): void {
    $_SESSION['order_flash'] = $msg;
    $_SESSION['order_flash_kind'] = $kind;
}
function order_flash_get(): string {
    $m = $_SESSION['order_flash'] ?? '';
    $GLOBALS['order_flash_kind'] = $_SESSION['order_flash_kind'] ?? 'success';   // read by flash_modal.php to pick the icon colour
    unset($_SESSION['order_flash'], $_SESSION['order_flash_kind']);
    return $m;
}

/**
 * Where the Back button should go: the page the user came from, filters included.
 * Only same-folder relative URLs (e.g. order_list.php?status=Pending) are accepted,
 * so it cannot be abused to redirect to another site.
 */
function order_back_url(string $default = 'order_list.php'): string {
    $b = (string)($_POST['back'] ?? $_GET['back'] ?? '');
    return preg_match('/^[A-Za-z0-9_]+\.php(\?[A-Za-z0-9_=&%.+\-]*)?$/', $b) ? $b : $default;
}
