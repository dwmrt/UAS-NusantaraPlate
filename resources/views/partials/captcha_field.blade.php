@php
  use App\Services\CaptchaService;
  $src = route('api.captcha', ['t' => bin2hex(random_bytes(4))]);
  $hasErr = isset($errorsMap['captcha']);
@endphp
<label class="form-label" for="captcha">Kode keamanan</label>
<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
  <img class="captcha-img" src="{{ $src }}" width="260" height="75"
       alt="Gambar kode keamanan: {{ CaptchaService::LENGTH }} huruf dan angka yang dibengkokkan" data-captcha-img>
  <button type="button" class="btn btn-outline-np btn-tap" data-captcha-refresh>
    <i class="fa-solid fa-rotate me-1" aria-hidden="true"></i>Ganti Kode
  </button>
</div>
<input class="form-control{{ $hasErr ? ' is-invalid' : '' }}" id="captcha" name="captcha" maxlength="{{ CaptchaService::LENGTH }}"
       autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Ketik {{ CaptchaService::LENGTH }} karakter di gambar" style="max-width:260px" required>
<div class="invalid-feedback" data-for="captcha">{{ $errorsMap['captcha'] ?? '' }}</div>
