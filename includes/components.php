<?php
/** Komponen tampilan yang dipakai berulang. */

/** Kolom SELECT standar untuk kartu resep (dengan nama penulis & rata-rata rating). */
const ARTICLE_CARD_SELECT = 'a.id, a.judul, a.daerah, a.kategori, a.ringkasan, a.asal_usul, a.gambar, a.waktu_masak,
    a.kesulitan, a.views, a.created_at, u.nama AS penulis,
    (SELECT ROUND(AVG(c.rating),1) FROM comments c WHERE c.article_id = a.id) AS rating';

function recipe_card(array $a, string $headingTag = 'h3'): string
{
    $href = url('artikel_detail.php?id=' . (int)$a['id']);
    $desc = $a['ringkasan'] !== '' ? $a['ringkasan'] : excerpt($a['asal_usul'] ?? '', 110);
    ob_start(); ?>
    <article class="recipe-card">
      <div class="recipe-media">
        <img class="thumb" src="<?= e(img_src($a['gambar'], 'artikel', $a['judul'])) ?>" alt="<?= e($a['judul']) ?>" width="400" height="300" loading="lazy">
      </div>
      <div class="body">
        <div class="d-flex flex-wrap gap-2">
          <span class="badge badge-daerah"><?= e($a['daerah']) ?></span>
          <span class="badge badge-jenis"><?= e($a['kategori']) ?></span>
        </div>
        <<?= $headingTag ?>><a href="<?= e($href) ?>"><?= e($a['judul']) ?></a></<?= $headingTag ?>>
        <p><?= e($desc) ?></p>
        <div class="recipe-meta">
          <span><i class="fa-regular fa-clock me-1" aria-hidden="true"></i><?= (int)$a['waktu_masak'] ?> menit</span>
          <span><i class="fa-solid fa-signal me-1" aria-hidden="true"></i><?= e(KESULITAN_LIST[$a['kesulitan']] ?? '') ?></span>
          <?php if (!empty($a['rating'])): ?>
            <span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i><?= e($a['rating']) ?><span class="visually-hidden"> dari 5</span></span>
          <?php endif; ?>
          <span class="ms-auto"><i class="fa-regular fa-eye me-1" aria-hidden="true"></i><?= number_format((int)$a['views'], 0, ',', '.') ?><span class="visually-hidden"> kali dibaca</span></span>
        </div>
      </div>
    </article>
    <?php return ob_get_clean();
}

function gallery_item(array $g): string
{
    $src = img_src($g['file_foto'], 'galeri', $g['nama_makanan']);
    ob_start(); ?>
    <button type="button" class="gallery-item" data-bs-toggle="modal" data-bs-target="#lightbox"
            data-src="<?= e($src) ?>" data-title="<?= e($g['nama_makanan']) ?>" data-desc="<?= e($g['deskripsi']) ?>"
            data-meta="<?= e($g['daerah'] . ' · ' . $g['kategori'] . ' · oleh ' . ($g['pengunggah'] ?? '-')) ?>">
      <span class="gallery-media">
        <img src="<?= e($src) ?>" alt="<?= e($g['nama_makanan']) ?>" width="400" height="400" loading="lazy">
      </span>
      <span class="caption d-block">
        <strong><?= e($g['nama_makanan']) ?></strong>
        <small><?= e($g['daerah']) ?> · <?= e($g['kategori']) ?></small>
      </span>
    </button>
    <?php return ob_get_clean();
}

function lightbox_modal(): string
{
    return '<div class="modal fade" id="lightbox" tabindex="-1" aria-labelledby="lightboxTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h5" id="lightboxTitle"></h2>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
      <img class="lightbox-img" src="" alt="" width="800" height="600">
      <p class="lb-meta text-muted-np small mt-3 mb-1"></p>
      <p class="lb-desc mb-0"></p>
    </div>
  </div></div>
</div>';
}

function empty_state(string $icon, string $title, string $text = '', string $actionHtml = ''): string
{
    return '<div class="empty-state np-card"><i class="fa-solid ' . e($icon) . '" aria-hidden="true"></i>'
         . '<p class="h5 text-body">' . e($title) . '</p>'
         . ($text ? '<p class="mb-3">' . e($text) . '</p>' : '') . $actionHtml . '</div>';
}

/**
 * Isian captcha: gambar kode bergelombang (dibuat api/captcha_img.php dari kode di sesi),
 * tombol ganti kode, input, dan keterangan. Panggil captcha_new() sebelum merender form.
 */
function captcha_field(array $errors): string
{
    $src = url('api/captcha_img.php?t=' . bin2hex(random_bytes(4)));
    ob_start(); ?>
    <label class="form-label" for="captcha">Kode keamanan</label>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
      <img class="captcha-img" src="<?= e($src) ?>" width="260" height="75"
           alt="Gambar kode keamanan: <?= CAPTCHA_LENGTH ?> huruf dan angka yang dibengkokkan" data-captcha-img>
      <button type="button" class="btn btn-outline-np btn-tap" data-captcha-refresh>
        <i class="fa-solid fa-rotate me-1" aria-hidden="true"></i>Ganti Kode
      </button>
    </div>
    <input class="form-control<?= invalid($errors, 'captcha') ?>" id="captcha" name="captcha" maxlength="<?= CAPTCHA_LENGTH ?>"
           autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Ketik <?= CAPTCHA_LENGTH ?> karakter di gambar" style="max-width:260px" required>
    <?= field_error($errors, 'captcha') ?>
    <?php return ob_get_clean();
}

function status_badge(string $status): string
{
    $label = ['publish' => 'Tayang', 'pending' => 'Menunggu', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'][$status] ?? $status;
    return '<span class="badge badge-status-' . e($status) . '">' . e($label) . '</span>';
}

/** Pemilih foto profil bulat dengan tombol pensil dan menu dropdown (terintegrasi cropper). */
function avatar_picker(?string $fotoFile, string $nama, array $errors, bool $allowDelete = false): string
{
    $hasPhoto = $fotoFile && is_file(UPLOAD_PATH . '/profil/' . $fotoFile);
    $src = avatar_src($fotoFile, $nama);
    $placeholder = avatar_src(null, $nama ?: 'N P');
    ob_start(); ?>
    <div class="avatar-picker d-flex align-items-center gap-3 flex-wrap" data-avatar-picker>
      <div class="dropdown">
        <button type="button" class="avatar-trigger" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ubah foto profil">
          <img id="fotoPreview" src="<?= e($src) ?>" data-placeholder="<?= e($placeholder) ?>" class="avatar-lg avatar-trigger-img" alt="Foto profil" width="112" height="112">
          <span class="avatar-edit-badge" aria-hidden="true"><i class="fa-solid fa-pen"></i></span>
        </button>
        <ul class="dropdown-menu avatar-menu shadow-sm">
          <li>
            <button type="button" class="dropdown-item" data-avatar-pick>
              <i class="fa-regular fa-image fa-fw" aria-hidden="true"></i>Pilih dari galeri
            </button>
          </li>
          <li>
            <button type="button" class="dropdown-item d-none" data-avatar-recrop>
              <i class="fa-solid fa-crop-simple fa-fw" aria-hidden="true"></i>Atur ulang crop
            </button>
          </li>
          <li>
            <button type="button" class="dropdown-item avatar-menu-danger<?= $hasPhoto ? '' : ' d-none' ?>" data-avatar-remove>
              <i class="fa-regular fa-trash-can fa-fw" aria-hidden="true"></i>Hapus foto profil
            </button>
          </li>
        </ul>
      </div>
      <div class="avatar-picker-info">
        <p class="mb-1 text-muted-np">Klik foto atau ikon pensil untuk mengganti foto profil.</p>
        <p class="mb-0 small text-muted-np">(JPG/PNG, maks. 2 MB)</p>
      </div>
    </div>
    <input class="visually-hidden<?= invalid($errors, 'foto') ?>" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#fotoPreview" data-crop="avatar">
    <?php if ($allowDelete): ?>
      <input type="hidden" id="hapus_foto" name="hapus_foto" value="0">
    <?php endif; ?>
    <?= field_error($errors, 'foto') ?>
    <?php return ob_get_clean();
}
