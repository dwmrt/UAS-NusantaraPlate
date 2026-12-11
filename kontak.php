<?php
require __DIR__ . '/includes/init.php';

$errors = [];
$d = ['nama' => '', 'email' => '', 'pesan' => ''];
$me = current_user();
if ($me) {
    $d['nama'] = $me['nama'];
    $d['email'] = $me['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = ['nama' => post('nama'), 'email' => post('email'), 'pesan' => post('pesan')];
    if ($m = v_nama($d['nama'])) $errors['nama'] = $m;
    if ($m = v_email($d['email'])) $errors['email'] = $m;
    if ($d['pesan'] === '') $errors['pesan'] = 'Pesan wajib diisi.';
    elseif (mb_strlen($d['pesan']) < 10) $errors['pesan'] = 'Pesan minimal 10 karakter.';
    elseif (mb_strlen($d['pesan']) > 2000) $errors['pesan'] = 'Pesan maksimal 2000 karakter.';
    if (!captcha_valid($_POST['captcha'] ?? '')) $errors['captcha'] = 'Kode keamanan salah. Ketik kode baru yang tampil di atas.';

    if (!$errors) {
        $db->prepare('INSERT INTO messages (nama, email, pesan) VALUES (?,?,?)')->execute([$d['nama'], $d['email'], $d['pesan']]);
        flash('success', 'Pesan Anda sudah terkirim. Terima kasih, admin akan membacanya segera.');
        redirect('kontak.php');
    }
}
captcha_new(); // kode untuk gambar captcha di form

$pageTitle = 'Contact Us';
$activeNav = 'kontak';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head batik-motif">
  <div class="container">
    <h1>Hubungi kami</h1>
    <p>Punya pertanyaan, koreksi resep, atau laporan konten yang menyalin dari situs lain? Kirim pesan lewat formulir ini.</p>
  </div>
</header>

<div class="container">
  <div class="row g-4 g-lg-5">
    <div class="col-lg-7">
      <form method="post" class="np-card p-4 p-lg-5 js-validate" novalidate>
        <?= csrf_field() ?>
        <p class="form-legend-wajib mb-3">Isian bertanda <span aria-hidden="true">*</span> wajib diisi.</p>
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="nama">Nama</label>
            <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($d['nama']) ?>" autocomplete="name" maxlength="100" placeholder="Nama lengkap Anda" required>
            <?= field_error($errors, 'nama') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="email">Email</label>
            <input class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" type="email" value="<?= e($d['email']) ?>" autocomplete="email" placeholder="nama@domain.com" required>
            <?= field_error($errors, 'email') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="pesan">Pesan</label>
            <textarea class="form-control<?= invalid($errors, 'pesan') ?>" id="pesan" name="pesan" rows="6" maxlength="2000" placeholder="Tulis pesan Anda, minimal 10 karakter" data-counter="#pesanCount" data-min="10" aria-describedby="hint-pesan" required><?= e($d['pesan']) ?></textarea>
            <div class="form-text text-end" id="hint-pesan"><span id="pesanCount"></span></div>
            <?= field_error($errors, 'pesan') ?>
          </div>
          <div class="col-12 field">
            <?= captcha_field($errors) ?>
          </div>
          <div class="col-12">
            <button class="btn btn-accent px-4" type="submit">Kirim Pesan</button>
          </div>
        </div>
      </form>
    </div>
    <div class="col-lg-5">
      <div class="np-card p-4">
        <h2 class="h5">Yang bisa Anda kirimkan</h2>
        <ul class="text-muted-np mb-0 ps-3">
          <li class="mb-2">Koreksi takaran atau langkah pada resep tertentu (sertakan judul resepnya).</li>
          <li class="mb-2">Laporan konten yang menyalin teks atau foto dari situs lain.</li>
          <li class="mb-2">Masalah saat mendaftar, login, atau mengunggah foto.</li>
          <li>Usulan daerah atau jenis makanan baru.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
