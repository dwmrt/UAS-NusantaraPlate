<?php
/**
 * Form tambah/edit artikel resep. Dipakai oleh user/artikel_form.php dan admin/artikel_form.php.
 * $ADMIN_SCOPE = true  -> admin boleh mengelola artikel siapa pun.
 * $ADMIN_SCOPE = false -> hanya artikel milik user login (cek user_id di query).
 */
$me = $ADMIN_SCOPE ? require_admin() : require_login();
$listUrl = $ADMIN_SCOPE ? 'admin/artikel.php' : 'user/artikel.php';

$id = (int)($_GET['id'] ?? 0);
$a = null;
if ($id) {
    if ($ADMIN_SCOPE) {
        $st = $db->prepare('SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ?');
        $st->execute([$id]);
    } else {
        $st = $db->prepare('SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND a.user_id = ?');
        $st->execute([$id, $me['id']]);
    }
    $a = $st->fetch();
    if (!$a) {
        flash('danger', 'Artikel tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
        redirect($listUrl);
    }
}

$fields = ['judul', 'daerah', 'kategori', 'ringkasan', 'asal_usul', 'bahan', 'langkah', 'porsi', 'waktu_masak', 'kesulitan', 'narasumber'];
$d = $a ? array_intersect_key($a, array_flip($fields)) : array_fill_keys($fields, '');
$d = array_map('strval', $d);
$d['status'] = $a['status'] ?? 'publish';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) $d[$f] = post($f);
    $errors = validate_article($d);
    $up = check_upload('gambar');
    if ($up['error']) $errors['gambar'] = $up['error'];

    if ($ADMIN_SCOPE) {
        $d['status'] = in_array($_POST['status'] ?? '', ['publish', 'pending'], true) ? $_POST['status'] : 'publish';
    } elseif (!$a) {
        $d['status'] = MODERASI_ARTIKEL ? 'pending' : 'publish';
    }

    if (!$errors) {
        $gambar = $a['gambar'] ?? null;
        if ($up['present']) {
            $baru = store_upload('gambar', 'artikel', $up['ext']);
            if ($baru) {
                delete_upload($gambar, 'artikel');
                $gambar = $baru;
            }
        }
        $vals = [$d['judul'], $d['daerah'], $d['kategori'], $d['ringkasan'], $d['asal_usul'], $d['bahan'], $d['langkah'],
                 (int)$d['porsi'], (int)$d['waktu_masak'], $d['kesulitan'], $d['narasumber'], $gambar, $d['status']];
        $set = 'judul=?, daerah=?, kategori=?, ringkasan=?, asal_usul=?, bahan=?, langkah=?, porsi=?, waktu_masak=?, kesulitan=?, narasumber=?, gambar=?, status=?';
        if ($a) {
            if ($ADMIN_SCOPE) {
                $db->prepare("UPDATE articles SET $set WHERE id = ?")->execute([...$vals, $id]);
            } else {
                $db->prepare("UPDATE articles SET $set WHERE id = ? AND user_id = ?")->execute([...$vals, $id, $me['id']]);
            }
            flash('success', 'Artikel "' . $d['judul'] . '" berhasil diperbarui.');
        } else {
            $db->prepare("INSERT INTO articles SET user_id = ?, $set")->execute([$me['id'], ...$vals]);
            flash('success', $d['status'] === 'pending'
                ? 'Artikel tersimpan dan menunggu persetujuan admin sebelum tampil di publik.'
                : 'Artikel "' . $d['judul'] . '" berhasil diterbitkan.');
        }
        redirect($listUrl);
    }
}

$pageTitle = $a ? 'Edit Resep' : 'Tulis Resep Baru';
$activeMenu = $ADMIN_SCOPE ? 'a-artikel' : 'artikel';
require ROOT_PATH . '/includes/panel_header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="<?= e(url($listUrl)) ?>"><?= $ADMIN_SCOPE ? 'Kelola Artikel' : 'Resep Saya' ?></a></li>
  <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
</ol></nav>

<?php if ($errors): ?>
  <div class="alert alert-danger np-alert" role="alert">Artikel belum tersimpan. Periksa <?= count($errors) ?> isian yang ditandai merah.</div>
<?php endif; ?>
<?php if ($a && $ADMIN_SCOPE): ?>
  <p class="text-muted-np">Penulis: <strong class="text-body"><?= e($a['penulis']) ?></strong> · dibuat <?= tanggal($a['created_at'], true) ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-12">
      <div class="np-card card-pad">
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="judul">Judul resep</label>
            <input class="form-control<?= invalid($errors, 'judul') ?>" id="judul" name="judul" value="<?= e($d['judul']) ?>" maxlength="150" placeholder="Contoh: Rawon Daging Kuah Hitam" required>
            <?= field_error($errors, 'judul') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="daerah">Daerah asal</label>
            <select class="form-select<?= invalid($errors, 'daerah') ?>" id="daerah" name="daerah" required><?= options(DAERAH_LIST, $d['daerah']) ?></select>
            <?= field_error($errors, 'daerah') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kategori">Jenis makanan</label>
            <select class="form-select<?= invalid($errors, 'kategori') ?>" id="kategori" name="kategori" required><?= options(KATEGORI_LIST, $d['kategori']) ?></select>
            <?= field_error($errors, 'kategori') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="ringkasan">Ringkasan singkat <span class="fw-normal text-muted-np">(opsional)</span></label>
            <input class="form-control<?= invalid($errors, 'ringkasan') ?>" id="ringkasan" name="ringkasan" value="<?= e($d['ringkasan']) ?>" maxlength="255" placeholder="Satu kalimat singkat tentang hidangan ini">
            <?= field_error($errors, 'ringkasan') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="asal_usul">Cerita asal-usul</label>
            <textarea class="form-control<?= invalid($errors, 'asal_usul') ?>" id="asal_usul" name="asal_usul" rows="6" placeholder="Ceritakan asal-usul hidangan, minimal 100 karakter" data-counter="#asalCount" data-min="100" aria-describedby="hint-asal_usul" required><?= e($d['asal_usul']) ?></textarea>
            <div class="form-text text-end" id="hint-asal_usul"><span id="asalCount"></span></div>
            <?= field_error($errors, 'asal_usul') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="bahan">Bahan</label>
            <textarea class="form-control<?= invalid($errors, 'bahan') ?>" id="bahan" name="bahan" rows="10" placeholder="500 gram daging sapi&#10;5 buah kluwek&#10;8 siung bawang merah" required><?= e($d['bahan']) ?></textarea>
            <?= field_error($errors, 'bahan') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="langkah">Langkah memasak</label>
            <textarea class="form-control<?= invalid($errors, 'langkah') ?>" id="langkah" name="langkah" rows="10" placeholder="Rebus daging hingga empuk.&#10;Haluskan bumbu." required><?= e($d['langkah']) ?></textarea>
            <?= field_error($errors, 'langkah') ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="np-card card-pad mb-4">
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="porsi">Porsi</label>
            <input class="form-control<?= invalid($errors, 'porsi') ?>" id="porsi" name="porsi" type="number" min="1" placeholder="Contoh: 4" value="<?= e($d['porsi']) ?>" inputmode="numeric" required>
            <?= field_error($errors, 'porsi') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="waktu_masak">Waktu (menit)</label>
            <input class="form-control<?= invalid($errors, 'waktu_masak') ?>" id="waktu_masak" name="waktu_masak" type="number" min="1" placeholder="Contoh: 90" value="<?= e($d['waktu_masak']) ?>" inputmode="numeric" required>
            <?= field_error($errors, 'waktu_masak') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kesulitan">Tingkat kesulitan</label>
            <select class="form-select<?= invalid($errors, 'kesulitan') ?>" id="kesulitan" name="kesulitan" required><?= options(KESULITAN_LIST, $d['kesulitan'], 'Pilih salah satu', true) ?></select>
            <?= field_error($errors, 'kesulitan') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="narasumber">Narasumber</label>
            <input class="form-control<?= invalid($errors, 'narasumber') ?>" id="narasumber" name="narasumber" value="<?= e($d['narasumber']) ?>" maxlength="150" placeholder="Nama (asal kota)" required>
            <?= field_error($errors, 'narasumber') ?>
          </div>
          <?php if ($ADMIN_SCOPE): ?>
          <div class="col-12">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="publish"<?= $d['status'] === 'publish' ? ' selected' : '' ?>>Tayang (publish)</option>
              <option value="pending"<?= $d['status'] === 'pending' ? ' selected' : '' ?>>Menunggu (pending)</option>
            </select>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="np-card card-pad mb-4 field">
        <label class="form-label" for="gambar">Foto masakan</label>
        <img id="gambarPreview" class="photo-preview wide mb-3 d-block" src="<?= e(img_src($a['gambar'] ?? null, 'artikel', $d['judul'] ?: 'Foto resep')) ?>" alt="Pratinjau foto resep" width="320" height="240">
        <input class="form-control<?= invalid($errors, 'gambar') ?>" id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#gambarPreview">
        <?= field_error($errors, 'gambar') ?>
      </div>

      <div class="d-grid gap-2">
        <button class="btn btn-accent btn-lg" type="submit"><?= $a ? 'Simpan Perubahan' : 'Terbitkan Resep' ?></button>
        <a class="btn btn-outline-np" href="<?= e(url($listUrl)) ?>">Batal</a>
      </div>
    </div>
  </div>
</form>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
