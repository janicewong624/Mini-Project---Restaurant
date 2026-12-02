<?php
/**
 * Shared navigation bar: Both header.php and index.php include this file.
 * To modify the navigation bar, only edit this file.
 * 
 * @var string      $base            Website root path (calculated in header.php; '' in index.php)
 * @var string|null $role            Customer / Administrator / null
 * @var string      $name            User name
 * @var Closure     $e               standard for htmlspecialchars
 * @var string      $restaurantName  restaurant name
 */

$script  = strtolower(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));
$curPage = basename($script, '.php');
$curDir  = preg_match('#/presentation/([^/]+)/#', $script, $m) ? $m[1] : 'home';
$navCurrent = $curDir;
if ($curDir === 'receipt') $navCurrent = $role === 'Administrator' ? 'payment' : 'order';
if ($curDir === 'auth')  $navCurrent = $curPage === 'register' ? 'register' : '';
if ($curDir === 'order' && $role !== 'Administrator' && in_array($curPage, ['order_menu', 'order_summary', 'order_type'], true)) {
    $navCurrent = 'menu';          
}
$navA = fn(string $key): string => $navCurrent === $key ? ' class="active" aria-current="page"' : '';
?>
<nav class="navbar">
    <div class="container">
        <a href="<?= $base ?>index.php" class="logo">
            <span class="logo-mark">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M7 3v8a2 2 0 0 0 2 2v8M11 3v8M7 7h4M17 3c-2 2-3 5-3 8h3v10"/>
                </svg>
            </span>
            <span class="logo-text"><?= $e($restaurantName) ?></span>
        </a>

        <div class="nav-links">
            <?php if ($role !== 'Administrator'): ?>
                <a href="<?= $base ?>index.php"<?= $navA('home') ?>>Home</a>
            <?php endif; ?>

            <?php if ($role === 'Customer'): ?>
                <a href="<?= $base ?>presentation/menu/"<?= $navA('menu') ?>>Menu</a>
                <a href="<?= $base ?>presentation/order/"<?= $navA('order') ?>>My Orders</a>
                <a href="<?= $base ?>presentation/feedback/feedback_add.php"<?= $navA('feedback') ?>>Feedback</a>
                <a href="<?= $base ?>presentation/about/"<?= $navA('about') ?>>About</a>
                <a href="<?= $base ?>presentation/profile/"<?= $navA('profile') ?> title="Profile">👤 <?= $e($name) ?></a>
                <a href="<?= $base ?>presentation/auth/logout.php" class="btn-nav js-logout">Logout</a>

            <?php elseif ($role === 'Administrator'): ?>
                <a href="<?= $base ?>presentation/dashboard/"<?= $navA('dashboard') ?>>Dashboard</a>
                <a href="<?= $base ?>presentation/report/"<?= $navA('report') ?>>Reports</a>
                <a href="<?= $base ?>presentation/order/"<?= $navA('order') ?>>Orders</a>
                <a href="<?= $base ?>presentation/table/"<?= $navA('table') ?>>Tables</a>
                <a href="<?= $base ?>presentation/customer/"<?= $navA('customer') ?>>Customers</a>
                <a href="<?= $base ?>presentation/menu/"<?= $navA('menu') ?>>Menu</a>
                <a href="<?= $base ?>presentation/feedback/feedback_list.php"<?= $navA('feedback') ?>>Feedback</a>
                <a href="<?= $base ?>presentation/payment/payment_list.php"<?= $navA('payment') ?> title="Payments">💳 Payment</a>
                <a href="<?= $base ?>presentation/auth/logout.php" class="btn-nav js-logout">Logout</a>

            <?php else: ?>
                <a href="<?= $base ?>presentation/menu/"<?= $navA('menu') ?>>Menu</a>
                <a href="<?= $base ?>presentation/feedback/feedback_add.php"<?= $navA('feedback') ?>>Feedback</a>
                <a href="<?= $base ?>presentation/about/"<?= $navA('about') ?>>About</a>
                <a href="<?= $base ?>presentation/auth/register.php"<?= $navA('register') ?>>Register</a>
                <a href="<?= $base ?>presentation/auth/login.php" class="btn-nav">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<script>
// Logout confirmation: a dialog in the centre of the screen instead of the browser's confirm box
(function () {
    var links = document.querySelectorAll('.js-logout');
    if (!links.length) return;
    var box = null, url = '';
    function build() {
        box = document.createElement('div');
        box.className = 'lo-modal';
        box.hidden = true;
        box.setAttribute('role', 'alertdialog');
        box.setAttribute('aria-modal', 'true');
        box.innerHTML = '<div class="lo-box"><p>Are you sure you want to log out?</p>' +
            '<div class="lo-actions"><button type="button" class="btn btn-secondary btn-sm" data-no>Cancel</button>' +
            '<button type="button" class="btn btn-gold btn-sm" data-yes>Log out</button></div></div>';
        document.body.appendChild(box);
        box.addEventListener('click', function (ev) { if (ev.target === box || ev.target.hasAttribute('data-no')) close(); });
        box.querySelector('[data-yes]').addEventListener('click', function () { location.href = url; });
    }
    function onKey(ev) { if (ev.key === 'Escape') close(); }
    function close() { box.hidden = true; document.removeEventListener('keydown', onKey); }
    links.forEach(function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            url = a.href;
            if (!box) build();
            box.hidden = false;
            document.addEventListener('keydown', onKey);
            box.querySelector('[data-yes]').focus();
        });
    });
})();
</script>
