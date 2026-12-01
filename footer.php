  </main>
</div>
<div class="toast-stack" id="toasts"></div>
<?php if (!empty($flash)): ?>
<script>window.__flash = <?= json_encode(['type' => $flash['type'], 'msg' => $flash['msg']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php foreach (($extraJs ?? []) as $js): ?>
<script src="<?= e(base_url($js)) ?>"></script>
<?php endforeach; ?>
</body></html>
