@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $adminScope ? 'Kelola Artikel' : 'Resep Saya' }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
</ol></nav>

@if ($errorsMap)
  <div class="alert alert-danger np-alert" role="alert">Artikel belum tersimpan. Periksa {{ count($errorsMap) }} isian yang ditandai merah.</div>
@endif
@if ($a && $adminScope)
  <p class="text-muted-np">Penulis: <strong class="text-body">{{ $a->penulis }}</strong> · dibuat {{ Nusantara::tanggal($a->created_at, true) }}</p>
@endif

<form method="post" action="{{ $formAction }}" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  @csrf
  <div class="row g-4">
    <div class="col-12">
      <div class="np-card card-pad">
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="judul">Judul resep</label>
            <input class="form-control{{ isset($errorsMap['judul']) ? ' is-invalid' : '' }}" id="judul" name="judul" value="{{ $d['judul'] }}" maxlength="150" placeholder="Contoh: Rawon Daging Kuah Hitam" required>
            <div class="invalid-feedback" data-for="judul">{{ $errorsMap['judul'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="daerah">Daerah asal</label>
            <select class="form-select{{ isset($errorsMap['daerah']) ? ' is-invalid' : '' }}" id="daerah" name="daerah" required>{!! Nusantara::options(config('nusantara.daerah'), $d['daerah']) !!}</select>
            <div class="invalid-feedback" data-for="daerah">{{ $errorsMap['daerah'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kategori">Jenis makanan</label>
            <select class="form-select{{ isset($errorsMap['kategori']) ? ' is-invalid' : '' }}" id="kategori" name="kategori" required>{!! Nusantara::options(config('nusantara.kategori'), $d['kategori']) !!}</select>
            <div class="invalid-feedback" data-for="kategori">{{ $errorsMap['kategori'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="ringkasan">Ringkasan singkat <span class="fw-normal text-muted-np">(opsional)</span></label>
            <input class="form-control{{ isset($errorsMap['ringkasan']) ? ' is-invalid' : '' }}" id="ringkasan" name="ringkasan" value="{{ $d['ringkasan'] }}" maxlength="255" placeholder="Satu kalimat singkat tentang hidangan ini">
            <div class="invalid-feedback" data-for="ringkasan">{{ $errorsMap['ringkasan'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="asal_usul">Cerita asal-usul</label>
            <textarea class="form-control{{ isset($errorsMap['asal_usul']) ? ' is-invalid' : '' }}" id="asal_usul" name="asal_usul" rows="6" placeholder="Ceritakan asal-usul hidangan, minimal 100 karakter" data-counter="#asalCount" data-min="100" aria-describedby="hint-asal_usul" required>{{ $d['asal_usul'] }}</textarea>
            <div class="form-text text-end" id="hint-asal_usul"><span id="asalCount"></span></div>
            <div class="invalid-feedback" data-for="asal_usul">{{ $errorsMap['asal_usul'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="bahan">Bahan</label>
            <textarea class="form-control{{ isset($errorsMap['bahan']) ? ' is-invalid' : '' }}" id="bahan" name="bahan" rows="10" placeholder="500 gram daging sapi&#10;5 buah kluwek&#10;8 siung bawang merah" required>{{ $d['bahan'] }}</textarea>
            <div class="invalid-feedback" data-for="bahan">{{ $errorsMap['bahan'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="langkah">Langkah memasak</label>
            <textarea class="form-control{{ isset($errorsMap['langkah']) ? ' is-invalid' : '' }}" id="langkah" name="langkah" rows="10" placeholder="Rebus daging hingga empuk.&#10;Haluskan bumbu." required>{{ $d['langkah'] }}</textarea>
            <div class="invalid-feedback" data-for="langkah">{{ $errorsMap['langkah'] ?? '' }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="np-card card-pad mb-4">
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="porsi">Porsi</label>
            <input class="form-control{{ isset($errorsMap['porsi']) ? ' is-invalid' : '' }}" id="porsi" name="porsi" type="number" min="1" placeholder="Contoh: 4" value="{{ $d['porsi'] }}" inputmode="numeric" required>
            <div class="invalid-feedback" data-for="porsi">{{ $errorsMap['porsi'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="waktu_masak">Waktu (menit)</label>
            <input class="form-control{{ isset($errorsMap['waktu_masak']) ? ' is-invalid' : '' }}" id="waktu_masak" name="waktu_masak" type="number" min="1" placeholder="Contoh: 90" value="{{ $d['waktu_masak'] }}" inputmode="numeric" required>
            <div class="invalid-feedback" data-for="waktu_masak">{{ $errorsMap['waktu_masak'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kesulitan">Tingkat kesulitan</label>
            <select class="form-select{{ isset($errorsMap['kesulitan']) ? ' is-invalid' : '' }}" id="kesulitan" name="kesulitan" required>{!! Nusantara::options(config('nusantara.kesulitan'), $d['kesulitan'], 'Pilih salah satu', true) !!}</select>
            <div class="invalid-feedback" data-for="kesulitan">{{ $errorsMap['kesulitan'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="narasumber">Narasumber</label>
            <input class="form-control{{ isset($errorsMap['narasumber']) ? ' is-invalid' : '' }}" id="narasumber" name="narasumber" value="{{ $d['narasumber'] }}" maxlength="150" placeholder="Nama (asal kota)" required>
            <div class="invalid-feedback" data-for="narasumber">{{ $errorsMap['narasumber'] ?? '' }}</div>
          </div>
          @if ($adminScope)
          <div class="col-12">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="publish"{{ $d['status'] === 'publish' ? ' selected' : '' }}>Tayang (publish)</option>
              <option value="pending"{{ $d['status'] === 'pending' ? ' selected' : '' }}>Menunggu (pending)</option>
            </select>
          </div>
          @endif
        </div>
      </div>

      <div class="np-card card-pad mb-4 field">
        <label class="form-label" for="gambar">Foto masakan</label>
        <img id="gambarPreview" class="photo-preview wide mb-3 d-block" src="{{ Nusantara::imgSrc($a->gambar ?? null, 'artikel', $d['judul'] ?: 'Foto resep') }}" alt="Pratinjau foto resep" width="320" height="240">
        <input class="form-control{{ isset($errorsMap['gambar']) ? ' is-invalid' : '' }}" id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#gambarPreview">
        <div class="invalid-feedback" data-for="gambar">{{ $errorsMap['gambar'] ?? '' }}</div>
      </div>

      <div class="d-grid gap-2">
        <button class="btn btn-accent btn-lg" type="submit">{{ $a ? 'Simpan Perubahan' : 'Terbitkan Resep' }}</button>
        <a class="btn btn-outline-np" href="{{ $listUrl }}">Batal</a>
      </div>
    </div>
  </div>
</form>
@endsection
