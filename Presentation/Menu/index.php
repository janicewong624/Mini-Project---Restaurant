<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../Business/MenuService.php';

$isAdmin    = ($_SESSION['role'] ?? '') === 'Administrator';
$csrfToken  = '';
$isCustomer = ($_SESSION['role'] ?? '') === 'Customer';
$canOrder   = !$isAdmin;                       // 顧客和訪客都可以選餐
$cart       = $_SESSION['cart'] ?? [];
$orderFlash = '';

if ($canOrder) {
    require_once __DIR__ . '/../../Business/OrderService.php';
}
if ($isCustomer) {
    require_once __DIR__ . '/../includes/order_guard.php';
    $orderFlash = order_flash_get();
}
if ($isAdmin) {
    require_once __DIR__ . '/../includes/customer_admin_guard.php';
    $csrfToken = customer_admin_csrf_token();
}

$categories = MenuService::categories();

$icons = [
    'Bubble Milk Tea' => '🧋',
    'Noodle Soups' => '🍜',
    'Spaghetti' => '🍝',
    'Special Items' => '✨',
    'Nyonya Series' => '🌶️',
    'Beverages' => '🥤',
    'Western Food' => '🥩',
    'Rice' => '🍚',
];

$menuImageName = static function ($value): string {
    $filename = basename(str_replace('\\', '/', trim((string)$value)));
    return preg_match('/\.(jpe?g|png|webp)$/i', $filename) ? $filename : '';
};

$items = [];
$databaseError = '';
try {
    $items = (new MenuService())->getAll();
} catch (PDOException $error) {
    $databaseError = 'The menu is unavailable. Check that MySQL is running and apply Database/menu_setup.sql.';
}

$flash = is_string($_SESSION['menu_flash'] ?? null) ? $_SESSION['menu_flash'] : '';
unset($_SESSION['menu_flash']);
$adminError = is_string($_SESSION['menu_error'] ?? null) ? $_SESSION['menu_error'] : '';
unset($_SESSION['menu_error']);

$grouped = [];
foreach ($items as $item) {
    $category = trim((string)($item['category'] ?? ''));
    $category = $category !== '' ? $category : 'Special Items';
    $grouped[$category][] = $item;
}

$displayCategories = $categories;
foreach (array_keys($grouped) as $category) {
    if (!in_array($category, $displayCategories, true)) {
        $displayCategories[] = $category;
    }
}

$initialCategoryIndex = 0;
foreach ($displayCategories as $index => $category) {
    if (!empty($grouped[$category])) {
        $initialCategoryIndex = $index;
        break;
    }
}

$pageTitle = 'Menu';
$bodyClass = 'menu-page';
include __DIR__ . '/../includes/header.php';
if ($canOrder) include __DIR__ . '/../includes/order_head.php';   // 載入 order.css（數量加減、下方小計列）
if ($isAdmin): ?>
    <link rel="stylesheet" href="<?= $base ?>Assets/css/order.css?v=<?= @filemtime(__DIR__ . '/../../Assets/css/order.css') ?: 1 ?>">
<?php endif; ?>

<section class="menu-hero">
    <div class="menu-hero-content">
        <p class="menu-eyebrow">DineNest Collection</p>
        <h1 class="menu-title">Discover Our Menu</h1>
        <p class="menu-intro">From comforting classics to refreshing signatures, find your next favourite.</p>
    </div>
</section>

<div class="menu-shell">
    <div class="menu-content">
        <p class="menu-note">ALL PRICES ARE IN RINGGIT MALAYSIA AND ARE SUBJECT TO 10% SERVICE CHARGE AND 6% SST.</p>

        <div class="menu-toolbar">
            <div>
                <p class="menu-toolbar-label" id="menu-item-count">
                    <?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?>
                </p>
                <h2>Our Selection</h2>
            </div>
            <div class="menu-toolbar-actions">
                <?php if ($isAdmin): ?>
                    <a class="btn btn-gold btn-sm" href="menu_add.php">+ Add Menu Item</a>
                <?php endif; ?>
                <label class="menu-search">
                    <span class="sr-only">Search menu</span>
                    <input type="search" id="menu-search" placeholder="Search dishes & drinks">
                </label>
            </div>
        </div>

        <?php if ($databaseError !== ''): ?>
            <div class="alert alert-error menu-alert"><?= $e($databaseError) ?></div>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
            <?php
            $modalMsg = $flash;
            $GLOBALS['order_flash_kind'] = 'success';
            include __DIR__ . '/../includes/flash_modal.php';
            ?>
        <?php elseif ($isCustomer): ?>
            <?php $modalMsg = $orderFlash; include __DIR__ . '/../includes/flash_modal.php'; ?>
        <?php endif; ?>
        <?php if ($adminError !== ''): ?>
            <div class="alert alert-error menu-alert"><?= $e($adminError) ?></div>
        <?php endif; ?>

        <nav class="menu-category-navigation" aria-label="Menu categories">
            <button type="button" class="menu-category-arrow" id="menu-category-previous"
                    aria-label="Previous category"<?= $initialCategoryIndex === 0 ? ' disabled' : '' ?>>‹</button>
            <div class="menu-category-tabs" id="menu-category-tabs">
                <?php foreach ($displayCategories as $index => $category): ?>
                    <button type="button" class="menu-category-tab"
                            data-category-index="<?= $index ?>"
                            aria-current="<?= $index === $initialCategoryIndex ? 'true' : 'false' ?>">
                        <span><?= $e($icons[$category] ?? '•') ?></span>
                        <?= $e($category) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="menu-category-arrow" id="menu-category-next"
                    aria-label="Next category"<?= $initialCategoryIndex >= count($displayCategories) - 1 ? ' disabled' : '' ?>>›</button>
            <span class="menu-category-count" id="menu-category-count">
                <?= $initialCategoryIndex + 1 ?> / <?= count($displayCategories) ?>
            </span>
        </nav>

        <?php if ($canOrder): ?><form method="post" action="../Order/order_menu.php" id="menuOrderForm"><?php endif; ?>
        <div class="menu-category-stage" id="menu-category-stage" tabindex="0"
             aria-label="Menu categories. Scroll vertically, swipe horizontally, or use the arrow buttons to browse.">
        <?php foreach ($displayCategories as $index => $category): ?>
            <?php
            $categoryId = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $category));
            $categoryItems = $grouped[$category] ?? [];
            ?>
            <section class="menu-category" id="<?= $e($categoryId) ?>"
                     data-category-name="<?= $e(strtolower($category)) ?>"
                     data-category-index="<?= $index ?>">
                <header class="menu-category-header">
                    <div class="menu-category-icon"><?= $e($icons[$category] ?? '•') ?></div>
                    <div>
                        <p>Menu Selection</p>
                        <h2><?= $e($category) ?></h2>
                    </div>
                </header>

                <?php if ($categoryItems): ?>
                    <div class="menu-grid">
                        <?php foreach ($categoryItems as $item): ?>
                            <article class="menu-card" data-search="<?= $e(strtolower($item['foodName'] . ' ' . ($item['description'] ?? '') . ' ' . $category)) ?>">
                                <div class="menu-card-photo">
                                    <?php $imageName = $menuImageName($item['image'] ?? ''); ?>
                                    <?php if (!empty($item['isPopular'])): ?><span class="menu-popular-badge">Popular</span><?php endif; ?>
                                    <?php if ($imageName !== ''): ?>
                                        <img src="<?= $base ?>Assets/images/menu/<?= rawurlencode($imageName) ?>"
                                             alt="<?= $e($item['foodName']) ?>" loading="lazy"
                                             onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                    <?php endif; ?>
                                    <span class="menu-card-placeholder"<?= $imageName !== '' ? ' hidden' : '' ?>><?= $e($icons[$category] ?? '•') ?></span>
                                </div>
                                <div class="menu-card-body">
                                    <h3><?= $e($item['foodName']) ?></h3>
                                    <?php if (!empty($item['description'])): ?>
                                        <p><?= $e($item['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="menu-card-price">
                                    <span>RM</span>
                                    <strong><?= number_format((float)$item['price'], 2) ?></strong>
                                </div>
                                <?php if ($canOrder): $q = (int)($cart[$item['menuItemID']] ?? 0); ?>
                                    <div class="menu-card-order">
                                        <div class="qty-stepper small" data-price="<?= $e($item['price']) ?>">
                                            <button type="button" class="qty-minus" aria-label="Less">−</button>
                                            <input type="number" name="qty[<?= $e($item['menuItemID']) ?>]" value="<?= $q ?>"
                                                   min="0" max="<?= OrderService::MAX_QTY ?>" aria-label="Quantity of <?= $e($item['foodName']) ?>">
                                            <button type="button" class="qty-plus" aria-label="More">+</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($isAdmin): ?>
                                    <div class="menu-card-actions">
                                        <a href="menu_edit.php?id=<?= rawurlencode((string)$item['menuItemID']) ?>">Edit</a>
                                        <form class="menu-delete-form" method="post" action="menu_delete.php"
                                              data-item-name="<?= $e($item['foodName']) ?>" onsubmit="return false;">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= $e($item['menuItemID']) ?>">
                                            <button type="submit">Delete</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="menu-empty">
                        <span><?= $e($icons[$category] ?? '•') ?></span>
                        <p>New selections coming soon</p>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <p class="menu-no-results" id="menu-no-results" hidden>No menu items match your search.</p>
        </div>

        <?php if ($canOrder): ?>
            <div class="ob-total-bar">
                <div><span id="totalCount">0</span> item(s) · <strong>RM <span id="totalAmount">0.00</span></strong></div>
                <button type="submit" class="btn btn-gold btn-sm">Review Order</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdmin): ?>
    <dialog class="menu-delete-dialog" id="menu-delete-dialog"
            aria-labelledby="menu-delete-title" aria-describedby="menu-delete-description">
        <div class="menu-delete-dialog-card">
            <div class="menu-delete-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M12 8v5m0 3h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"
                          stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <p class="menu-delete-eyebrow">Please confirm</p>
            <h2 id="menu-delete-title">Delete this menu item?</h2>
            <p id="menu-delete-description">
                Are you sure you want to delete <strong id="menu-delete-item-name"></strong>?
                This action cannot be undone.
            </p>
            <div class="menu-delete-dialog-actions">
                <button type="button" class="menu-delete-cancel" id="menu-delete-cancel">Keep item</button>
                <button type="button" class="menu-delete-confirm" id="menu-delete-confirm">Yes, delete</button>
            </div>
        </div>
    </dialog>
<?php endif; ?>

<script>
const menuSearch = document.getElementById('menu-search');
const menuCards = Array.from(document.querySelectorAll('.menu-card'));
const menuCategories = Array.from(document.querySelectorAll('.menu-category'));
const categoryTabs = Array.from(document.querySelectorAll('.menu-category-tab'));
const previousCategory = document.getElementById('menu-category-previous');
const nextCategory = document.getElementById('menu-category-next');
const categoryCount = document.getElementById('menu-category-count');
const categoryStage = document.getElementById('menu-category-stage');
const noResults = document.getElementById('menu-no-results');
const menuItemCount = document.getElementById('menu-item-count');
let availableCategoryIndexes = menuCategories.map((category, index) => index);
let activeCategoryIndex = <?= $initialCategoryIndex ?>;

const deleteDialog = document.getElementById('menu-delete-dialog');
if (deleteDialog) {
    const deleteItemName = document.getElementById('menu-delete-item-name');
    const cancelDeleteButton = document.getElementById('menu-delete-cancel');
    const confirmDeleteButton = document.getElementById('menu-delete-confirm');
    let pendingDeleteForm = null;

    document.querySelectorAll('.menu-delete-form').forEach(form => {
        form.addEventListener('submit', event => {
            event.preventDefault();
            pendingDeleteForm = form;
            deleteItemName.textContent = form.dataset.itemName || 'this menu item';
            deleteDialog.showModal();
            cancelDeleteButton.focus();
        });
    });

    cancelDeleteButton.addEventListener('click', () => deleteDialog.close());
    confirmDeleteButton.addEventListener('click', () => {
        if (pendingDeleteForm) {
            pendingDeleteForm.submit();
        }
    });
    deleteDialog.addEventListener('close', () => {
        pendingDeleteForm = null;
    });
}

const siteNavbar = document.querySelector('.navbar');
if (siteNavbar) {
    const updateCategoryStickyOffset = () => {
        document.documentElement.style.setProperty(
            '--menu-category-sticky-top',
            `${siteNavbar.offsetHeight}px`
        );
    };
    updateCategoryStickyOffset();
    if ('ResizeObserver' in window) {
        new ResizeObserver(updateCategoryStickyOffset).observe(siteNavbar);
    } else {
        window.addEventListener('resize', updateCategoryStickyOffset, { passive: true });
    }
}

const showCategory = (index, scrollToCategory = false) => {
    activeCategoryIndex = index;

    categoryTabs.forEach((tab, tabIndex) => {
        const active = tabIndex === activeCategoryIndex;
        tab.setAttribute('aria-current', active ? 'true' : 'false');
    });

    const position = availableCategoryIndexes.indexOf(activeCategoryIndex);
    previousCategory.disabled = position <= 0;
    nextCategory.disabled = position < 0 || position >= availableCategoryIndexes.length - 1;
    categoryCount.textContent = position < 0
        ? `0 / ${availableCategoryIndexes.length}`
        : `${position + 1} / ${availableCategoryIndexes.length}`;

    if (scrollToCategory) {
        menuCategories[activeCategoryIndex].scrollIntoView({ behavior: 'smooth', block: 'start' });
        categoryTabs[activeCategoryIndex].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }
};

const moveCategory = (direction) => {
    const position = availableCategoryIndexes.indexOf(activeCategoryIndex);
    const nextPosition = Math.max(0, Math.min(availableCategoryIndexes.length - 1, position + direction));
    if (availableCategoryIndexes[nextPosition] !== undefined) {
        showCategory(availableCategoryIndexes[nextPosition], true);
    }
};

categoryTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => {
        if (availableCategoryIndexes.includes(index)) {
            showCategory(index, true);
        }
    });
});
previousCategory.addEventListener('click', () => moveCategory(-1));
nextCategory.addEventListener('click', () => moveCategory(1));

menuSearch.addEventListener('input', () => {
    const query = menuSearch.value.trim().toLowerCase();
    let visibleCount = 0;

    menuCards.forEach(card => {
        const visible = !query || card.dataset.search.includes(query);
        card.hidden = !visible;
        if (visible) visibleCount++;
    });

    availableCategoryIndexes = [];
    menuCategories.forEach((category, index) => {
        const hasMatches = category.querySelectorAll('.menu-card:not([hidden])').length > 0;
        category.hidden = query !== '' && !hasMatches;
        categoryTabs[index].hidden = query !== '' && !hasMatches;
        if (query === '' || hasMatches) {
            availableCategoryIndexes.push(index);
        }
    });

    noResults.hidden = visibleCount !== 0;
    menuItemCount.textContent = `${visibleCount} item${visibleCount === 1 ? '' : 's'}`;
    if (availableCategoryIndexes.length === 0) {
        previousCategory.disabled = true;
        nextCategory.disabled = true;
        categoryCount.textContent = '0 / 0';
        return;
    }
    const activeCategoryIsUnavailable = !availableCategoryIndexes.includes(activeCategoryIndex);
    if (activeCategoryIsUnavailable) {
        activeCategoryIndex = availableCategoryIndexes[0];
    }
    showCategory(activeCategoryIndex, activeCategoryIsUnavailable);
});

let scrollUpdateScheduled = false;
const updateCategoryFromScroll = () => {
    if (scrollUpdateScheduled) return;
    scrollUpdateScheduled = true;
    window.requestAnimationFrame(() => {
        scrollUpdateScheduled = false;
        const activationLine = window.innerHeight * 0.35;
        let currentIndex = availableCategoryIndexes[0];
        availableCategoryIndexes.forEach(index => {
            if (menuCategories[index].getBoundingClientRect().top <= activationLine) {
                currentIndex = index;
            }
        });
        if (currentIndex !== undefined && currentIndex !== activeCategoryIndex) {
            showCategory(currentIndex);
        }
    });
};
window.addEventListener('scroll', updateCategoryFromScroll, { passive: true });
window.addEventListener('resize', updateCategoryFromScroll, { passive: true });

categoryStage.addEventListener('keydown', (event) => {
    if (event.target.tagName === 'INPUT') return;
    if (event.key === 'ArrowLeft') {
        moveCategory(-1);
    } else if (event.key === 'ArrowRight') {
        moveCategory(1);
    }
});

let swipeStart = null;
categoryStage.addEventListener('touchstart', (event) => {
    const touch = event.changedTouches[0];
    swipeStart = { x: touch.clientX, y: touch.clientY };
}, { passive: true });

categoryStage.addEventListener('touchend', (event) => {
    if (!swipeStart) return;
    const touch = event.changedTouches[0];
    const deltaX = touch.clientX - swipeStart.x;
    const deltaY = touch.clientY - swipeStart.y;
    if (Math.abs(deltaX) > 50 && Math.abs(deltaX) > Math.abs(deltaY) * 1.2) {
        moveCategory(deltaX < 0 ? 1 : -1);
    }
    swipeStart = null;
}, { passive: true });

showCategory(activeCategoryIndex);
</script>

<?php if ($canOrder): ?>
<script>
// 顧客選餐：數量加減 + 下方小計列
const steppers = document.querySelectorAll('.qty-stepper');
const MAX_QTY = <?= OrderService::MAX_QTY ?>;
function recalc() {
    let count = 0, amount = 0;
    steppers.forEach(s => {
        const q = parseInt(s.querySelector('input').value, 10) || 0;
        count += q; amount += q * parseFloat(s.dataset.price);
    });
    document.getElementById('totalCount').textContent = count;
    document.getElementById('totalAmount').textContent = amount.toFixed(2);
}
steppers.forEach(s => {
    const input = s.querySelector('input');
    s.querySelector('.qty-minus').addEventListener('click', () => { input.value = Math.max(0, (parseInt(input.value, 10) || 0) - 1); recalc(); });
    s.querySelector('.qty-plus').addEventListener('click',  () => { input.value = Math.min(MAX_QTY, (parseInt(input.value, 10) || 0) + 1); recalc(); });
    input.addEventListener('input', recalc);
});
recalc();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
