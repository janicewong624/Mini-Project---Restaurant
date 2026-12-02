<?php
/**
 * Centered message dialog; the user must press OK to continue.
 * Usage: $modalMsg = order_flash_get(); ... include 'flash_modal.php'; (after header.php)
 *
 * @var string  $modalMsg  message to show (empty string shows nothing)
 * @var Closure $e         htmlspecialchars shortcut
 */
$modalMsg  = $modalMsg ?? '';
$modalKind = ($GLOBALS['order_flash_kind'] ?? 'success') === 'error' ? 'error' : 'success';
if ($modalMsg === '') return;
?>
<div class="ob-modal" id="obModal" role="alertdialog" aria-modal="true" aria-describedby="obModalMsg">
    <div class="ob-modal-box <?= $modalKind ?>">
        <div class="ob-modal-icon" aria-hidden="true"><?= $modalKind === 'error' ? '!' : '✓' ?></div>
        <p id="obModalMsg"><?= $e($modalMsg) ?></p>
        <button type="button" class="btn btn-gold btn-sm" id="obModalOk">OK</button>
    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('obModal'), ok = document.getElementById('obModalOk');
    function close() { modal.remove(); document.removeEventListener('keydown', onKey); }
    function onKey(ev) { if (ev.key === 'Escape' || ev.key === 'Enter') { ev.preventDefault(); close(); } }
    ok.addEventListener('click', close);
    document.addEventListener('keydown', onKey);
    ok.focus();
})();
</script>
