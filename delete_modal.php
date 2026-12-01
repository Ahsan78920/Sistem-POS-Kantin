<?php // Modal konfirmasi hapus. Variabel opsional: $deleteLabel. Form dikirim ke halaman yang sama. ?>
<div class="modal" id="deleteModal" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-head"><h3>Konfirmasi Hapus</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <p>Yakin ingin menghapus <?= e($deleteLabel ?? 'data') ?> <strong data-delete-name></strong>? Tindakan ini tidak dapat dibatalkan.</p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="">
      <div class="modal-actions">
        <button type="button" class="btn" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger">Ya, Hapus</button>
      </div>
    </form>
  </div>
</div>
