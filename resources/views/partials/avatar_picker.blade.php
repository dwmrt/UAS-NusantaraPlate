@php
  use App\Support\Nusantara;
  $allowDelete = $allowDelete ?? false;
  $hasPhoto = Nusantara::hasPhoto($fotoFile ?? null);
  $src = Nusantara::avatarSrc($fotoFile ?? null, $nama ?: 'N P');
  $placeholder = Nusantara::avatarSrc(null, $nama ?: 'N P');
@endphp
<div class="avatar-picker d-flex align-items-center gap-3 flex-wrap" data-avatar-picker>
  <div class="dropdown">
    <button type="button" class="avatar-trigger" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ubah foto profil">
      <img id="fotoPreview" src="{{ $src }}" data-placeholder="{{ $placeholder }}" class="avatar-lg avatar-trigger-img" alt="Foto profil" width="112" height="112">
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
        <button type="button" class="dropdown-item avatar-menu-danger{{ $hasPhoto ? '' : ' d-none' }}" data-avatar-remove>
          <i class="fa-regular fa-trash-can fa-fw" aria-hidden="true"></i>Hapus foto profil
        </button>
      </li>
    </ul>
  </div>
  <div class="avatar-picker-info">
    <p class="mb-1 text-muted-np">Klik foto atau ikon pensil untuk mengganti foto profil.</p>
    <p class="mb-0 small text-muted-np">(JPG/PNG/WebP, otomatis dipotong 1:1)</p>
  </div>
</div>
<input class="visually-hidden{{ isset($errorsMap['foto']) ? ' is-invalid' : '' }}" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview="#fotoPreview" data-crop="avatar">
@if ($allowDelete)
  <input type="hidden" id="hapus_foto" name="hapus_foto" value="0">
@endif
<div class="invalid-feedback" data-for="foto">{{ $errorsMap['foto'] ?? '' }}</div>
