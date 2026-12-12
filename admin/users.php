<?php
require __DIR__ . '/../includes/init.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id === (int)$me['id']) {
        flash('danger', 'Anda tidak bisa menghapus atau menonaktifkan akun Anda sendiri.');
        redirect('admin/users.php');
    }
    $st = $db->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) {
        flash('danger', 'User tidak ditemukan.');
    } elseif ($action === 'status') {
        $baru = $u['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$baru, $id]);
        flash('success', 'Akun ' . $u['nama'] . ($baru === 'aktif' ? ' diaktifkan kembali.' : ' dinonaktifkan. User ini tidak bisa login.'));
    } elseif ($action === 'hapus') {
        // Kumpulkan nama file milik user sebelum baris terhapus (ON DELETE CASCADE)
        $fa = $db->prepare('SELECT gambar FROM articles WHERE user_id = ?');
        $fa->execute([$id]);
        $fg = $db->prepare('SELECT file_foto FROM gallery WHERE user_id = ?');
        $fg->execute([$id]);
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        foreach ($fa->fetchAll(PDO::FETCH_COLUMN) as $f) delete_upload($f, 'artikel');
        foreach ($fg->fetchAll(PDO::FETCH_COLUMN) as $f) delete_upload($f, 'galeri');
        delete_upload($u['foto'], 'profil');
        flash('success', 'User ' . $u['nama'] . ' beserta artikel dan fotonya telah dihapus.');
    }
    redirect('admin/users.php');
}

$rows = $db->query('SELECT u.*, (SELECT COUNT(*) FROM articles a WHERE a.user_id = u.id) artikel,
                    (SELECT COUNT(*) FROM gallery g WHERE g.user_id = u.id) foto
                    FROM users u ORDER BY u.created_at DESC')->fetchAll();

$pageTitle = 'Kelola User';
$activeMenu = 'a-users';
$useDataTables = true;
require ROOT_PATH . '/includes/panel_header.php';
?>
<section class="np-card">
  <div class="card-head">
    <h2><?= count($rows) ?> akun</h2>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=users&format=excel')) ?>"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>Excel</a>
      <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=users&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
      <a class="btn btn-accent btn-sm btn-tap" href="<?= e(url('admin/user_form.php')) ?>"><i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>Tambah User</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Konten</th><th>Daftar</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $u): $self = $u['id'] == $me['id']; ?>
        <tr>
          <td><div class="d-flex align-items-center gap-2"><img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" class="avatar-sm" alt="" width="30" height="30"><span><?= e($u['nama']) ?><?= $self ? ' <small class="text-accent">(Anda)</small>' : '' ?><br><small class="text-muted-np">@<?= e($u['username']) ?></small></span></div></td>
          <td><?= e($u['email']) ?></td>
          <td class="text-nowrap"><?= e($u['telp']) ?></td>
          <td><?= $u['role'] === 'admin' ? '<strong>Admin</strong>' : 'User' ?></td>
          <td><?= status_badge($u['status']) ?></td>
          <td class="text-nowrap small"><?= (int)$u['artikel'] ?> resep · <?= (int)$u['foto'] ?> foto</td>
          <td data-order="<?= e($u['created_at']) ?>" class="text-nowrap"><?= tanggal($u['created_at']) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-np btn-tap" href="<?= e(url('admin/user_form.php?id=' . $u['id'])) ?>" aria-label="Edit <?= e($u['nama']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <?php if (!$self): ?>
              <form method="post" class="d-inline js-confirm" data-icon="question"
                    data-title="<?= $u['status'] === 'aktif' ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' ?>"
                    data-message="<?= $u['status'] === 'aktif' ? e($u['nama']) . ' tidak akan bisa login sampai diaktifkan lagi.' : e($u['nama']) . ' bisa login kembali.' ?>"
                    data-ok="<?= $u['status'] === 'aktif' ? 'Ya, nonaktifkan' : 'Ya, aktifkan' ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-outline-np btn-tap" type="submit" aria-label="<?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($u['nama']) ?>">
                  <i class="fa-solid <?= $u['status'] === 'aktif' ? 'fa-user-lock' : 'fa-user-check' ?>" aria-hidden="true"></i>
                </button>
              </form>
              <form method="post" class="d-inline js-confirm" data-title="Hapus user ini?" data-message="Akun <?= e($u['nama']) ?> beserta <?= (int)$u['artikel'] ?> resep dan <?= (int)$u['foto'] ?> fotonya akan dihapus permanen.">
                <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus <?= e($u['nama']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
