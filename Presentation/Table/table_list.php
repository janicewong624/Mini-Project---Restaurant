<?php
require_once __DIR__ . '/../includes/order_guard.php';
$user = guard_admin();
require_once __DIR__ . '/../../Business/TableService.php';

$service = new TableService();
$tables  = $service->getAll();
$flash   = order_flash_get();

$pageTitle = 'Tables';
$bodyClass = 'feedback-page order-page list-page';
$navActive = 'tables';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/order_head.php';
?>

<h1 class="page-title">Tables</h1>

<?php $modalMsg = $flash; include __DIR__ . '/../includes/flash_modal.php'; ?>

<div class="ob-filter no-print" style="justify-content:space-between;">
    <input type="search" id="tblSearch" class="form-control" placeholder="Search table no. or status" style="min-width:300px;" autocomplete="off">
    <a href="table_add.php" class="btn btn-gold btn-sm">+ Add Table</a>
</div>

<div class="ob-scroll" style="--ob-offset: 340px;">
<table class="table-clean">
    <thead>
        <tr>
            <th>ID</th><th>Table No.</th><th>Seats</th><th>Status</th><th>Active Orders</th><th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$tables): ?>
        <tr><td colspan="6">No tables yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($tables as $t): ?>
        <tr>
            <td><?= $e($t['tableID']) ?></td>
            <td><strong><?= $e($t['tableNumber']) ?></strong></td>
            <td><?= (int)$t['seatingCapacity'] ?></td>
            <td><span class="badge badge-<?= strtolower($e($t['tableStatus'])) ?>"><?= $e($t['tableStatus']) ?></span></td>
            <td><?= (int)$t['activeOrders'] ?></td>
            <td class="actions">
                <a class="link-edit" href="table_edit.php?id=<?= urlencode($t['tableID']) ?>">Edit</a>
                <a class="link-delete" href="#" data-delete="<?= $e($t['tableID']) ?>" data-table="<?= $e($t['tableNumber']) ?>">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<script>
(function () {
    var input = document.getElementById('tblSearch');
    var rows  = document.querySelectorAll('.table-clean tbody tr');
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        rows.forEach(function (tr) {
            tr.style.display = (q === '' || tr.textContent.toLowerCase().indexOf(q) !== -1) ? '' : 'none';
        });
    });
})();
</script>

<script>
// Delete: centred confirm dialog, then POST to table_delete.php 
(function () {
    document.querySelectorAll('.link-delete[data-delete]').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            var id = link.dataset.delete, no = link.dataset.table;

            var box = document.createElement('div');
            box.className = 'lo-modal';
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-modal', 'true');
            var p = document.createElement('p');
            p.textContent = 'Delete Table ' + no + '? This cannot be undone.';
            var actions = document.createElement('div');
            actions.className = 'lo-actions';
            actions.innerHTML = '<button type="button" class="btn btn-secondary btn-sm" data-no>Cancel</button>' +
                '<button type="button" class="btn btn-gold btn-sm" data-yes style="background:#c0504d;">Delete</button>';
            var inner = document.createElement('div');
            inner.className = 'lo-box';
            inner.appendChild(p); inner.appendChild(actions);
            box.appendChild(inner);
            document.body.appendChild(box);

            function close() { box.remove(); document.removeEventListener('keydown', onKey); }
            function onKey(e) { if (e.key === 'Escape') close(); }
            box.addEventListener('click', function (e) {
                if (e.target === box || e.target.hasAttribute('data-no')) close();
            });
            box.querySelector('[data-yes]').addEventListener('click', function () {
                var f = document.createElement('form');
                f.method = 'post'; f.action = 'table_delete.php';
                var i = document.createElement('input');
                i.type = 'hidden'; i.name = 'id'; i.value = id;
                f.appendChild(i); document.body.appendChild(f);
                f.submit();
            });
            document.addEventListener('keydown', onKey);
            box.querySelector('[data-no]').focus();
        });
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
