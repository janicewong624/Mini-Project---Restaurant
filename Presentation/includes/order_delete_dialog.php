<script>
// Delete order: centred confirm dialog, then POST to order_delete.php
(function () {
    document.querySelectorAll('.js-order-delete').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            var id = link.dataset.order, back = link.dataset.back || 'order_list.php';

            var box = document.createElement('div');
            box.className = 'lo-modal';
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-modal', 'true');
            var inner = document.createElement('div');
            inner.className = 'lo-box';
            var p = document.createElement('p');
            p.textContent = 'Delete order ' + id + '? This cannot be undone.';
            var actions = document.createElement('div');
            actions.className = 'lo-actions';
            actions.innerHTML = '<button type="button" class="btn btn-secondary btn-sm" data-no>Cancel</button>' +
                '<button type="button" class="btn btn-gold btn-sm" data-yes style="background:#c0504d;">Delete</button>';
            inner.appendChild(p); inner.appendChild(actions); box.appendChild(inner);
            document.body.appendChild(box);

            function close() { box.remove(); document.removeEventListener('keydown', onKey); }
            function onKey(e) { if (e.key === 'Escape') close(); }
            box.addEventListener('click', function (e) {
                if (e.target === box || e.target.hasAttribute('data-no')) close();
            });
            box.querySelector('[data-yes]').addEventListener('click', function () {
                var f = document.createElement('form');
                f.method = 'post'; f.action = 'order_delete.php';
                [['id', id], ['back', back]].forEach(function (kv) {
                    var i = document.createElement('input');
                    i.type = 'hidden'; i.name = kv[0]; i.value = kv[1];
                    f.appendChild(i);
                });
                document.body.appendChild(f);
                f.submit();
            });
            document.addEventListener('keydown', onKey);
            box.querySelector('[data-no]').focus();
        });
    });
})();
</script>