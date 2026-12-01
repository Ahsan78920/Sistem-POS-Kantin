<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');
$self = 'owner/users.php';
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $action = post('action');
    try {
        if ($action === 'save') {
            $id = (int)post('id'); $username = post('username'); $role = post('role'); $pw = (string)($_POST['password'] ?? '');
            $err = [];
            if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) $err[] = 'Username 3-100 karakter, hanya huruf, angka, titik, garis bawah, atau strip.';
            if (!in_array($role, ['Owner', 'Kasir'], true)) $err[] = 'Role tidak valid.';
            if ($id === 0 && strlen($pw) < 6) $err[] = 'Password minimal 6 karakter.';
            if ($id > 0 && $pw !== '' && strlen($pw) < 6) $err[] = 'Password baru minimal 6 karakter.';
            if ($id > 0 && $id === $me['id'] && $role !== 'Owner') $err[] = 'Anda tidak dapat mengubah role akun Anda sendiri.';
            if ($err) { flash('error', implode(' ', $err)); redirect($self); }
            if ($id > 0) {
                if ($pw !== '') {
                    exec_stmt($db, 'UPDATE `user` SET username=?, role=?, password=? WHERE id_user=?', 'sssi', [$username, $role, password_hash($pw, PASSWORD_DEFAULT), $id]);
                } else {
                    exec_stmt($db, 'UPDATE `user` SET username=?, role=? WHERE id_user=?', 'ssi', [$username, $role, $id]);
                }
                if ($id === $me['id']) $_SESSION['user']['username'] = $username;
                flash('success', 'Akun berhasil diperbarui.');
            } else {
                exec_stmt($db, 'INSERT INTO `user` (username, password, role) VALUES (?,?,?)', 'sss', [$username, password_hash($pw, PASSWORD_DEFAULT), $role]);
                flash('success', 'Akun baru berhasil dibuat.');
            }
        } elseif ($action === 'delete') {
            $id = (int)post('id');
            $used = (int)fetch_one($db, 'SELECT (SELECT COUNT(*) FROM `transaction` WHERE id_user=?) + (SELECT COUNT(*) FROM stok_opname WHERE id_user=?) AS n', 'ii', [$id, $id])['n'];
            if ($id === $me['id']) flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            elseif ($used > 0) flash('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi/opname.');
            elseif (exec_stmt($db, 'DELETE FROM `user` WHERE id_user = ?', 'i', [$id]) > 0) flash('success', 'Akun berhasil dihapus.');
            else flash('error', 'Akun tidak ditemukan.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', $ex->getCode() === 1062 ? 'Username sudah digunakan. Pilih username lain.' : 'Terjadi kesalahan saat menyimpan data.');
    }
    redirect($self);
}

$q = trim($_GET['q'] ?? '');
$rows = $q !== '' ? fetch_all($db, 'SELECT id_user, username, role FROM `user` WHERE username LIKE ? ORDER BY role, username', 's', ['%' . $q . '%'])
                  : fetch_all($db, 'SELECT id_user, username, role FROM `user` ORDER BY role, username');
$pageTitle = 'Akun Pengguna'; $active = 'users'; $deleteLabel = 'akun';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <form method="get" class="toolbar">
    <div class="grow"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari username..."></div>
    <button class="btn" type="submit"><?= icon('search') ?> Cari</button>
    <button type="button" class="btn btn-primary" data-modal-open="userModal" data-title="Tambah Akun" data-fill-id="" data-fill-username="" data-fill-password="" data-fill-role="Kasir"><?= icon('plus') ?> Tambah Akun</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
      <td><?= (int)$r['id_user'] ?></td><td><strong><?= e($r['username']) ?></strong><?= (int)$r['id_user'] === $me['id'] ? ' <span class="badge info">Anda</span>' : '' ?></td>
      <td><span class="badge <?= $r['role'] === 'Owner' ? 'warning' : 'success' ?>"><?= e($r['role']) ?></span></td>
      <td class="actions">
        <button type="button" class="btn btn-sm" data-modal-open="userModal" data-title="Edit Akun" data-fill-id="<?= (int)$r['id_user'] ?>" data-fill-username="<?= e($r['username']) ?>" data-fill-password="" data-fill-role="<?= e($r['role']) ?>"><?= icon('edit', 15) ?> Edit</button>
        <?php if ((int)$r['id_user'] !== $me['id']): ?><button type="button" class="btn btn-sm btn-danger" data-delete="<?= (int)$r['id_user'] ?>" data-name="<?= e($r['username']) ?>"><?= icon('trash', 15) ?> Hapus</button><?php endif; ?>
      </td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="empty">Akun tidak ditemukan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<div class="modal" id="userModal" role="dialog" aria-modal="true"><div class="modal-box">
  <div class="modal-head"><h3 data-modal-title>Tambah Akun</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
  <form method="post" data-validate novalidate autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
    <label>Username<input name="username" maxlength="100" required data-msg="Username wajib diisi."></label>
    <label>Password <small class="muted">(kosongkan jika tidak diganti saat edit)</small><input type="password" name="password" autocomplete="new-password"></label>
    <label>Role<select name="role"><option>Kasir</option><option>Owner</option></select></label>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form></div></div>
<?php require __DIR__ . '/../includes/delete_modal.php'; require __DIR__ . '/../includes/footer.php'; ?>
