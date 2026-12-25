/* Nusantara Plate — interaksi sisi browser */
(function () {
  'use strict';

  const MAX_BYTES = 2 * 1024 * 1024;
  const swalTheme = { confirmButtonColor: '#B85D3B', cancelButtonColor: '#5C6470' };

  /* ---------------- Show / hide password ---------------- */
  document.querySelectorAll('[data-toggle-pass]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.querySelector(btn.dataset.togglePass);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
    });
  });

  /* ---------------- Helper error per field ---------------- */
  function feedbackFor(el) {
    const scope = el.closest('.field') || el.parentElement;
    return scope.querySelector('.invalid-feedback[data-for="' + el.name + '"]') || scope.querySelector('.invalid-feedback');
  }
  function setError(el, msg) {
    const fb = feedbackFor(el);
    if (msg) {
      el.classList.add('is-invalid');
      el.setAttribute('aria-invalid', 'true');
      if (fb) { fb.textContent = msg; fb.style.display = 'block'; }
    } else {
      el.classList.remove('is-invalid');
      el.removeAttribute('aria-invalid');
      if (fb) { fb.textContent = ''; fb.style.display = ''; }
    }
    return !msg;
  }

  /* ---------------- Validasi file foto ---------------- */
  function checkFile(input) {
    const f = input.files && input.files[0];
    if (!f) return input.required ? 'Foto wajib diunggah.' : '';
    if (!['image/jpeg', 'image/png'].includes(f.type) || !/\.(jpe?g|png)$/i.test(f.name)) return 'Format foto harus JPG atau PNG.';
    if (f.size > MAX_BYTES) return 'Ukuran foto maksimal 2 MB (file ini ' + (f.size / 1048576).toFixed(1) + ' MB).';
    return '';
  }

  document.querySelectorAll('input[type=file][data-preview]:not([data-crop])').forEach(input => {
    input.addEventListener('change', () => {
      const msg = checkFile(input);
      setError(input, msg);
      const img = document.querySelector(input.dataset.preview);
      if (!img) return;
      if (!msg && input.files[0]) {
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('d-none');
      }
    });
  });

  /* ---------------- Crop foto profil (1:1 bulat) ---------------- */
  const avatarInputs = document.querySelectorAll('input[type=file][data-crop="avatar"]');
  if (avatarInputs.length) {
    const MAX_RAW_BYTES = 15 * 1024 * 1024;
    const OUT_SIZE = 512;
    const modalEl = document.createElement('div');
    modalEl.className = 'modal fade';
    modalEl.id = 'avatarCropModal';
    modalEl.tabIndex = -1;
    modalEl.setAttribute('aria-labelledby', 'avatarCropTitle');
    modalEl.setAttribute('aria-hidden', 'true');
    modalEl.innerHTML =
      '<div class="modal-dialog modal-dialog-centered">' +
        '<div class="modal-content">' +
          '<div class="modal-header">' +
            '<h2 class="modal-title h5" id="avatarCropTitle">Sesuaikan foto profil</h2>' +
            '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>' +
          '</div>' +
          '<div class="modal-body">' +
            '<div class="cropper-stage" tabindex="0" role="application" aria-label="Area geser foto profil. Gunakan seret atau tombol panah untuk mengatur posisi.">' +
              '<canvas width="320" height="320"></canvas>' +
            '</div>' +
            '<p class="cropper-hint text-center mt-2 mb-3">Geser foto untuk mengatur posisi, gunakan penggeser atau gulir untuk memperbesar.</p>' +
            '<div class="d-flex align-items-center gap-2 mb-3">' +
              '<button type="button" class="btn btn-sm btn-outline-np btn-icon" data-crop-zoom="-0.15" aria-label="Perkecil"><i class="fa-solid fa-magnifying-glass-minus" aria-hidden="true"></i></button>' +
              '<input type="range" class="form-range cropper-zoom flex-fill" min="1" max="3" step="0.01" value="1" aria-label="Perbesaran foto">' +
              '<button type="button" class="btn btn-sm btn-outline-np btn-icon" data-crop-zoom="0.15" aria-label="Perbesar"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i></button>' +
            '</div>' +
            '<div class="d-flex justify-content-center gap-2">' +
              '<button type="button" class="btn btn-sm btn-outline-np" data-crop-rotate><i class="fa-solid fa-rotate-right me-1" aria-hidden="true"></i>Putar 90°</button>' +
              '<button type="button" class="btn btn-sm btn-outline-np" data-crop-reset><i class="fa-solid fa-arrows-to-dot me-1" aria-hidden="true"></i>Reset</button>' +
            '</div>' +
          '</div>' +
          '<div class="modal-footer">' +
            '<button type="button" class="btn btn-outline-np" data-bs-dismiss="modal">Batal</button>' +
            '<button type="button" class="btn btn-accent" data-crop-apply>Terapkan Foto</button>' +
          '</div>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modalEl);

    const stage = modalEl.querySelector('.cropper-stage');
    const canvas = modalEl.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    const zoomRange = modalEl.querySelector('.cropper-zoom');
    const applyBtn = modalEl.querySelector('[data-crop-apply]');
    const modal = window.bootstrap && bootstrap.Modal ? new bootstrap.Modal(modalEl) : null;

    const st = {
      input: null, img: null, rawFile: null, rawUrl: null,
      zoom: 1, ox: 0, oy: 0, rot: 0, dragging: false, applied: false,
      startX: 0, startY: 0, startOx: 0, startOy: 0, pointerId: null,
      savedMap: new WeakMap(),
    };

    const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
    const stageSize = () => Math.max(200, Math.round(stage.clientWidth || 320));
    const effDims = () => {
      if (!st.img) return [1, 1];
      return st.rot % 180 === 0
        ? [st.img.naturalWidth, st.img.naturalHeight]
        : [st.img.naturalHeight, st.img.naturalWidth];
    };
    const baseScale = () => {
      const s = stageSize();
      const [w, h] = effDims();
      return Math.max(s / w, s / h);
    };
    const clampOffset = () => {
      if (!st.img) return;
      const s = stageSize();
      const [w, h] = effDims();
      const sc = baseScale() * st.zoom;
      const maxX = Math.max(0, (w * sc - s) / 2);
      const maxY = Math.max(0, (h * sc - s) / 2);
      st.ox = clamp(st.ox, -maxX, maxX);
      st.oy = clamp(st.oy, -maxY, maxY);
    };
    const draw = () => {
      if (!st.img) return;
      const s = stageSize();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      if (canvas.width !== Math.round(s * dpr) || canvas.height !== Math.round(s * dpr)) {
        canvas.width = Math.round(s * dpr);
        canvas.height = Math.round(s * dpr);
      }
      clampOffset();
      const sc = baseScale() * st.zoom;

      ctx.save();
      ctx.scale(dpr, dpr);
      ctx.fillStyle = '#1C2536';
      ctx.fillRect(0, 0, s, s);

      ctx.save();
      ctx.translate(s / 2 + st.ox, s / 2 + st.oy);
      ctx.rotate(st.rot * Math.PI / 180);
      ctx.scale(sc, sc);
      ctx.drawImage(st.img, -st.img.naturalWidth / 2, -st.img.naturalHeight / 2);
      ctx.restore();

      // Masker gelap di luar lingkaran avatar agar posisi wajah terlihat jelas
      const r = s / 2 - 4;
      ctx.save();
      ctx.fillStyle = 'rgba(28, 37, 54, 0.56)';
      ctx.beginPath();
      ctx.rect(0, 0, s, s);
      ctx.arc(s / 2, s / 2, r, 0, Math.PI * 2, true);
      ctx.fill('evenodd');

      ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)';
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(s / 2, s / 2, r, 0, Math.PI * 2);
      ctx.stroke();

      if (st.dragging) {
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(s / 3, 0); ctx.lineTo(s / 3, s);
        ctx.moveTo(2 * s / 3, 0); ctx.lineTo(2 * s / 3, s);
        ctx.moveTo(0, s / 3); ctx.lineTo(s, s / 3);
        ctx.moveTo(0, 2 * s / 3); ctx.lineTo(s, 2 * s / 3);
        ctx.stroke();
      }
      ctx.restore();
      ctx.restore();
    };
    const setZoom = next => {
      const prev = st.zoom;
      st.zoom = clamp(next, 1, 3);
      st.ox *= st.zoom / prev;
      st.oy *= st.zoom / prev;
      zoomRange.value = st.zoom.toFixed(2);
      draw();
    };
    const resetView = () => {
      st.zoom = 1; st.ox = 0; st.oy = 0; st.rot = 0;
      zoomRange.value = '1';
      draw();
    };

    stage.addEventListener('pointerdown', e => {
      if (!st.img) return;
      st.dragging = true;
      st.pointerId = e.pointerId;
      st.startX = e.clientX;
      st.startY = e.clientY;
      st.startOx = st.ox;
      st.startOy = st.oy;
      stage.classList.add('is-dragging');
      stage.setPointerCapture(e.pointerId);
      draw();
    });
    stage.addEventListener('pointermove', e => {
      if (!st.dragging || e.pointerId !== st.pointerId) return;
      st.ox = st.startOx + (e.clientX - st.startX);
      st.oy = st.startOy + (e.clientY - st.startY);
      draw();
    });
    const endDrag = e => {
      if (!st.dragging || (e && e.pointerId !== st.pointerId)) return;
      st.dragging = false;
      stage.classList.remove('is-dragging');
      draw();
    };
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
    stage.addEventListener('wheel', e => {
      if (!st.img) return;
      e.preventDefault();
      setZoom(st.zoom + (e.deltaY < 0 ? 0.12 : -0.12));
    }, { passive: false });
    stage.addEventListener('keydown', e => {
      if (!st.img) return;
      const step = e.shiftKey ? 20 : 6;
      if (e.key === 'ArrowLeft') { e.preventDefault(); st.ox -= step; draw(); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); st.ox += step; draw(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); st.oy -= step; draw(); }
      else if (e.key === 'ArrowDown') { e.preventDefault(); st.oy += step; draw(); }
      else if (e.key === '+' || e.key === '=') { e.preventDefault(); setZoom(st.zoom + 0.15); }
      else if (e.key === '-') { e.preventDefault(); setZoom(st.zoom - 0.15); }
    });

    zoomRange.addEventListener('input', () => setZoom(parseFloat(zoomRange.value)));
    modalEl.querySelectorAll('[data-crop-zoom]').forEach(btn => {
      btn.addEventListener('click', () => setZoom(st.zoom + parseFloat(btn.dataset.cropZoom)));
    });
    modalEl.querySelector('[data-crop-rotate]').addEventListener('click', () => {
      st.rot = (st.rot + 90) % 360;
      const tmp = st.ox; st.ox = -st.oy; st.oy = tmp;
      draw();
    });
    modalEl.querySelector('[data-crop-reset]').addEventListener('click', resetView);
    modalEl.addEventListener('shown.bs.modal', draw);
    window.addEventListener('resize', () => { if (modalEl.classList.contains('show')) draw(); });

    const setFileOnInput = (input, file) => {
      const dt = new DataTransfer();
      if (file) dt.items.add(file);
      input.files = dt.files;
    };

    modalEl.addEventListener('hidden.bs.modal', () => {
      if (st.rawUrl) { URL.revokeObjectURL(st.rawUrl); st.rawUrl = null; }
      if (!st.applied && st.input) {
        const prev = st.savedMap.get(st.input);
        if (prev && prev.croppedFile) setFileOnInput(st.input, prev.croppedFile);
        else st.input.value = '';
      }
      st.img = null;
      st.dragging = false;
      stage.classList.remove('is-dragging');
    });

    const openCropper = (input, rawFile, initState) => {
      if (st.rawUrl) { URL.revokeObjectURL(st.rawUrl); st.rawUrl = null; }
      st.input = input;
      st.rawFile = rawFile;
      st.applied = false;
      const failRead = () => {
        if (st.rawUrl) { URL.revokeObjectURL(st.rawUrl); st.rawUrl = null; }
        setError(input, 'File gambar tidak dapat dibaca (pastikan bukan file rusak atau format HEIC). Pilih foto JPG, PNG, atau WebP lain.');
        input.value = '';
      };
      const loadIntoImg = src => {
        const img = new Image();
        img.onload = () => {
          if (!img.naturalWidth || !img.naturalHeight) { failRead(); return; }
          st.img = img;
          st.zoom = initState ? initState.zoom : 1;
          st.ox = initState ? initState.ox : 0;
          st.oy = initState ? initState.oy : 0;
          st.rot = initState ? initState.rot : 0;
          zoomRange.value = st.zoom.toFixed(2);
          if (modal) modal.show();
        };
        img.onerror = failRead;
        img.src = src;
      };
      if (window.FileReader) {
        const reader = new FileReader();
        reader.onload = () => loadIntoImg(reader.result);
        reader.onerror = () => {
          st.rawUrl = URL.createObjectURL(rawFile);
          loadIntoImg(st.rawUrl);
        };
        reader.readAsDataURL(rawFile);
      } else {
        st.rawUrl = URL.createObjectURL(rawFile);
        loadIntoImg(st.rawUrl);
      }
    };

    applyBtn.addEventListener('click', () => {
      if (!st.img || !st.input) return;
      applyBtn.disabled = true;
      const s = stageSize();
      const ratio = OUT_SIZE / s;
      const sc = baseScale() * st.zoom;

      const out = document.createElement('canvas');
      out.width = OUT_SIZE;
      out.height = OUT_SIZE;
      const octx = out.getContext('2d');
      const isPng = st.rawFile && st.rawFile.type === 'image/png';
      if (!isPng) {
        octx.fillStyle = '#FFFFFF';
        octx.fillRect(0, 0, OUT_SIZE, OUT_SIZE);
      }
      octx.translate(OUT_SIZE / 2 + st.ox * ratio, OUT_SIZE / 2 + st.oy * ratio);
      octx.rotate(st.rot * Math.PI / 180);
      octx.scale(sc * ratio, sc * ratio);
      octx.drawImage(st.img, -st.img.naturalWidth / 2, -st.img.naturalHeight / 2);

      const finish = (blob, mime, ext) => {
        applyBtn.disabled = false;
        if (!blob) {
          setError(st.input, 'Gagal memproses foto. Silakan coba lagi.');
          if (modal) modal.hide();
          return;
        }
        const base = (st.rawFile.name || 'profil').replace(/\.[^.]+$/, '').replace(/[^\w-]+/g, '_').slice(0, 40) || 'profil';
        const croppedFile = new File([blob], base + '.' + ext, { type: mime, lastModified: Date.now() });
        setFileOnInput(st.input, croppedFile);
        setError(st.input, checkFile(st.input));

        const prev = st.savedMap.get(st.input);
        if (prev && prev.previewUrl) URL.revokeObjectURL(prev.previewUrl);
        const previewUrl = URL.createObjectURL(croppedFile);
        const previewImg = document.querySelector(st.input.dataset.preview);
        if (previewImg) {
          previewImg.src = previewUrl;
          previewImg.classList.remove('d-none');
        }
        const hapusInput = document.getElementById('hapus_foto');
        if (hapusInput) {
          if (hapusInput.type === 'checkbox') hapusInput.checked = false;
          else hapusInput.value = '0';
        }

        const saved = {
          rawFile: st.rawFile,
          croppedFile,
          previewUrl,
          view: { zoom: st.zoom, ox: st.ox, oy: st.oy, rot: st.rot },
          recropBtn: prev ? prev.recropBtn : null,
          removeBtn: prev ? prev.removeBtn : null,
        };
        if (saved.recropBtn) saved.recropBtn.classList.remove('d-none');
        if (saved.removeBtn) saved.removeBtn.classList.remove('d-none');
        st.savedMap.set(st.input, saved);
        st.applied = true;
        if (modal) modal.hide();
      };

      const exportJpeg = () => {
        if (isPng) {
          const flat = document.createElement('canvas');
          flat.width = OUT_SIZE;
          flat.height = OUT_SIZE;
          const fctx = flat.getContext('2d');
          fctx.fillStyle = '#FFFFFF';
          fctx.fillRect(0, 0, OUT_SIZE, OUT_SIZE);
          fctx.drawImage(out, 0, 0);
          flat.toBlob(b => finish(b, 'image/jpeg', 'jpg'), 'image/jpeg', 0.92);
          return;
        }
        out.toBlob(b => finish(b, 'image/jpeg', 'jpg'), 'image/jpeg', 0.92);
      };
      if (isPng) {
        out.toBlob(b => {
          if (b && b.size <= MAX_BYTES) finish(b, 'image/png', 'png');
          else exportJpeg();
        }, 'image/png');
      } else {
        exportJpeg();
      }
    });

    avatarInputs.forEach(input => {
      const scope = input.closest('.field') || input.parentElement;
      const picker = scope ? scope.querySelector('[data-avatar-picker]') : null;
      const pickBtn = picker ? picker.querySelector('[data-avatar-pick]') : null;
      const recropBtn = picker ? picker.querySelector('[data-avatar-recrop]') : null;
      const removeBtn = picker ? picker.querySelector('[data-avatar-remove]') : null;

      st.savedMap.set(input, { rawFile: null, croppedFile: null, previewUrl: null, view: null, recropBtn, removeBtn });

      if (pickBtn) {
        pickBtn.addEventListener('click', () => input.click());
      }
      if (recropBtn) {
        recropBtn.addEventListener('click', () => {
          const saved = st.savedMap.get(input);
          if (saved && saved.rawFile) openCropper(input, saved.rawFile, saved.view);
        });
      }
      if (removeBtn) {
        removeBtn.addEventListener('click', () => {
          const saved = st.savedMap.get(input);
          if (saved && saved.previewUrl) URL.revokeObjectURL(saved.previewUrl);
          input.value = '';
          setError(input, '');
          const previewImg = document.querySelector(input.dataset.preview);
          if (previewImg && previewImg.dataset.placeholder) {
            previewImg.src = previewImg.dataset.placeholder;
          }
          const hapusInput = document.getElementById('hapus_foto');
          if (hapusInput) {
            if (hapusInput.type === 'checkbox') hapusInput.checked = true;
            else hapusInput.value = '1';
          }
          if (recropBtn) recropBtn.classList.add('d-none');
          removeBtn.classList.add('d-none');
          st.savedMap.set(input, { rawFile: null, croppedFile: null, previewUrl: null, view: null, recropBtn, removeBtn });
        });
      }

      input.addEventListener('change', () => {
        const f = input.files && input.files[0];
        if (!f) {
          setError(input, '');
          return;
        }
        const okMime = !f.type || ['image/jpeg', 'image/png', 'image/webp'].includes(f.type);
        const okExt = /\.(jpe?g|png|webp)$/i.test(f.name);
        if (!okMime || !okExt) {
          setError(input, 'Format foto harus JPG, PNG, atau WebP.');
          return;
        }
        if (f.size > MAX_RAW_BYTES) {
          setError(input, 'Ukuran file terlalu besar (maksimal 15 MB sebelum dipotong).');
          return;
        }
        setError(input, '');
        openCropper(input, f, null);
      });
    });
  }

  /* ---------------- Aturan validasi per nama field ---------------- */
  const lines = v => v.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
  const rules = {
    nama: v => !v ? 'Nama wajib diisi.' : (!/^[\p{L} ]+$/u.test(v) ? 'Nama hanya boleh berisi huruf dan spasi.' : ''),
    username: v => !v ? 'Username wajib diisi.' : (!/^\w{4,20}$/.test(v) ? 'Username 4–20 karakter, hanya huruf, angka, dan underscore.' : ''),
    alamat: v => !v ? 'Domisili wajib diisi.' : '',
    telp: v => {
      if (!v) return 'Nomor telepon wajib diisi.';
      if (!/^(08|\+62)\d+$/.test(v)) return 'Nomor telepon harus diawali 08 atau +62 dan hanya berisi angka.';
      const d = v.replace(/\D/g, '').length;
      return d < 10 || d > 13 ? 'Nomor telepon harus 10 sampai 13 digit angka.' : '';
    },
    email: v => !v ? 'Email wajib diisi.' : (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v) ? 'Format email tidak valid (contoh: nama@domain.com).' : ''),
    password: (v, el) => {
      if (el.dataset.login !== undefined) return v ? '' : 'Password wajib diisi.';
      if (el.dataset.optional !== undefined && !v) return '';
      return v.length < 8 ? 'Password minimal 8 karakter.' : '';
    },
    password2: (v, el, form) => {
      const p1 = form.querySelector('[name=password]');
      if (p1 && p1.dataset.optional !== undefined && !p1.value && !v) return '';
      return !v ? 'Konfirmasi password wajib diisi.' : (p1 && v !== p1.value ? 'Konfirmasi password tidak sama dengan password.' : '');
    },
    password_lama: v => !v ? 'Password lama wajib diisi.' : '',
    captcha: (v, el) => {
      const n = el.maxLength > 0 ? el.maxLength : 6;
      if (!v) return 'Kode keamanan wajib diisi.';
      return new RegExp('^[a-z0-9]{' + n + '}$', 'i').test(v) ? '' : 'Kode keamanan terdiri dari ' + n + ' huruf dan angka, tanpa spasi.';
    },
    judul: v => !v ? 'Judul wajib diisi.' : (v.length > 150 ? 'Judul maksimal 150 karakter.' : ''),
    daerah: v => !v ? 'Pilih daerah dari daftar.' : '',
    kategori: v => !v ? 'Pilih jenis makanan dari daftar.' : '',
    kesulitan: v => !v ? 'Pilih tingkat kesulitan.' : '',
    asal_usul: v => !v ? 'Cerita asal-usul wajib diisi.' : (v.length < 100 ? 'Cerita asal-usul minimal 100 karakter (saat ini ' + v.length + ').' : ''),
    bahan: v => lines(v).length ? '' : 'Bahan wajib diisi, satu bahan per baris.',
    langkah: v => lines(v).length ? '' : 'Langkah memasak wajib diisi, satu langkah per baris.',
    porsi: v => /^\d+$/.test(v) && +v > 0 ? '' : 'Porsi harus berupa angka positif.',
    waktu_masak: v => /^\d+$/.test(v) && +v > 0 ? '' : 'Waktu masak harus berupa angka positif (menit).',
    narasumber: v => !v ? 'Narasumber wajib diisi (misalnya nenek, ibu, atau buku).' : '',
    nama_makanan: v => !v ? 'Nama makanan wajib diisi.' : '',
    deskripsi: v => !v ? 'Deskripsi wajib diisi.' : '',
    pesan: v => !v ? 'Pesan wajib diisi.' : (v.length < 10 ? 'Pesan minimal 10 karakter.' : ''),
    isi: v => !v ? 'Komentar wajib diisi.' : '',
  };

  function validateField(el, form) {
    if (el.type === 'file') return setError(el, checkFile(el));
    const rule = rules[el.name];
    if (!rule) return true;
    const v = el.type === 'password' ? el.value : el.value.trim();
    return setError(el, rule(v, el, form));
  }

  document.querySelectorAll('form.js-validate').forEach(form => {
    form.setAttribute('novalidate', '');
    const fields = () => form.querySelectorAll('input[name], select[name], textarea[name]');
    fields().forEach(el => {
      el.addEventListener('blur', () => { if (el.value || el.classList.contains('is-invalid')) validateField(el, form); });
      el.addEventListener('input', () => { if (el.classList.contains('is-invalid')) validateField(el, form); });
    });
    form.addEventListener('submit', e => {
      let firstBad = null;
      fields().forEach(el => { if (!validateField(el, form) && !firstBad) firstBad = el; });
      // Hasil cek ketersediaan username/email
      form.querySelectorAll('[data-taken="1"]').forEach(el => { if (!firstBad) firstBad = el; });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
        if (window.Swal) Swal.fire({ icon: 'error', title: 'Periksa kembali isian', text: 'Masih ada data yang belum valid. Lihat pesan merah di bawah kolom.', ...swalTheme });
      }
    });
  });

  /* ---------------- Cek username / email sudah terdaftar ---------------- */
  document.querySelectorAll('[data-check-unique]').forEach(el => {
    el.addEventListener('blur', () => {
      const v = el.value.trim();
      if (!v || el.classList.contains('is-invalid')) return;
      fetch(window.NP_BASE + '/cek-unik?field=' + encodeURIComponent(el.name) + '&value=' + encodeURIComponent(v) + (el.dataset.except ? '&except=' + el.dataset.except : ''))
        .then(r => r.json())
        .then(d => {
          el.dataset.taken = d.taken ? '1' : '0';
          if (d.taken) setError(el, (el.name === 'email' ? 'Email' : 'Username') + ' sudah terdaftar, gunakan yang lain.');
        }).catch(() => {});
    });
    el.addEventListener('input', () => { el.dataset.taken = '0'; });
  });

  /* ---------------- Captcha: ganti kode tanpa memuat ulang halaman ---------------- */
  document.querySelectorAll('[data-captcha-refresh]').forEach(btn => {
    btn.addEventListener('click', () => {
      const scope = btn.closest('.field') || document;
      const img = scope.querySelector('[data-captcha-img]');
      const input = scope.querySelector('#captcha');
      btn.disabled = true;
      // ?baru=1 membuat kode baru di sesi lalu langsung menggambarnya
      img.onload = () => {
        btn.disabled = false;
        input.value = '';
        setError(input, '');
        input.focus();
      };
      img.onerror = () => {
        btn.disabled = false;
        setError(input, 'Gambar kode gagal dimuat. Muat ulang halaman untuk mendapatkan kode lain.');
      };
      img.src = window.NP_BASE + '/captcha-img?baru=1&t=' + Date.now();
    });
  });

  /* ---------------- Penghitung karakter ---------------- */
  document.querySelectorAll('[data-counter]').forEach(el => {
    const out = document.querySelector(el.dataset.counter);
    const min = +(el.dataset.min || 0);
    const upd = () => {
      const n = el.value.trim().length;
      out.textContent = n + ' karakter' + (min ? (n < min ? ', kurang ' + (min - n) : ' ✓') : '');
      out.classList.toggle('text-success', min && n >= min);
    };
    el.addEventListener('input', upd); upd();
  });

  /* ---------------- Konfirmasi hapus / aksi ---------------- */
  document.addEventListener('submit', e => {
    const form = e.target;
    if (!form.classList.contains('js-confirm') || form.dataset.confirmed) return;
    e.preventDefault();
    const go = () => { form.dataset.confirmed = '1'; form.submit(); };
    if (!window.Swal) { if (confirm(form.dataset.message || 'Yakin?')) go(); return; }
    Swal.fire({
      icon: form.dataset.icon || 'warning',
      title: form.dataset.title || 'Hapus data ini?',
      text: form.dataset.message || 'Data yang dihapus tidak dapat dikembalikan.',
      showCancelButton: true,
      confirmButtonText: form.dataset.ok || 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      focusCancel: true,
      ...swalTheme,
    }).then(r => { if (r.isConfirmed) go(); });
  });

  document.querySelectorAll('.js-logout').forEach(a => {
    a.addEventListener('click', e => {
      if (!window.Swal) return;
      e.preventDefault();
      Swal.fire({ icon: 'question', title: 'Keluar dari akun?', showCancelButton: true, confirmButtonText: 'Ya, logout', cancelButtonText: 'Batal', reverseButtons: true, ...swalTheme })
        .then(r => { if (r.isConfirmed) location.href = a.href; });
    });
  });

  /* ---------------- DataTables ---------------- */
  if (window.jQuery && jQuery.fn.DataTable) {
    jQuery('.js-datatable').each(function () {
      const noSort = [];
      jQuery(this).find('thead th').each((i, th) => { if (th.dataset.sort === 'false') noSort.push(i); });
      jQuery(this).DataTable({
        pageLength: 10,
        order: [],
        columnDefs: [{ orderable: false, targets: noSort }],
        language: {
          search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data', info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
          infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', zeroRecords: 'Data tidak ditemukan',
          emptyTable: 'Belum ada data', paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' },
        },
      });
    });
  }

  /* ---------------- Lightbox galeri ---------------- */
  const lb = document.getElementById('lightbox');
  if (lb) {
    lb.addEventListener('show.bs.modal', e => {
      const b = e.relatedTarget;
      lb.querySelector('.lightbox-img').src = b.dataset.src;
      lb.querySelector('.lightbox-img').alt = b.dataset.title;
      lb.querySelector('.modal-title').textContent = b.dataset.title;
      lb.querySelector('.lb-desc').textContent = b.dataset.desc;
      const metaEl = lb.querySelector('.lb-meta');
      metaEl.textContent = b.dataset.meta || '';
      if (b.dataset.author) {
        metaEl.appendChild(document.createTextNode(' · oleh '));
        if (b.dataset.authorUrl) {
          const a = document.createElement('a');
          a.href = b.dataset.authorUrl;
          a.className = 'author-link fw-semibold';
          a.textContent = b.dataset.author;
          metaEl.appendChild(a);
        } else {
          metaEl.appendChild(document.createTextNode(b.dataset.author));
        }
      }
    });
  }

  /* ---------------- Kalkulator porsi (tanpa desimal, ramah dapur) ---------------- */
  const porsi = document.getElementById('porsiInput');
  if (porsi) {
    const base = +porsi.dataset.base;
    const items = document.querySelectorAll('.ingredient-list [data-text]');
    const parseQty = s => {
      const mixed = s.match(/^(\d+)\s+(\d+)\/(\d+)$/);
      if (mixed) return +mixed[1] + (+mixed[2] / +mixed[3]);
      if (s.includes('/')) { const [a, b] = s.split('/'); return +a / +b; }
      return parseFloat(s.replace(',', '.'));
    };
    const toQuarterFraction = (val, minQuarter = false) => {
      let q = Math.round(val * 4);
      if (minQuarter && q < 1) q = 1;
      if (q < 1) return '1/4';
      const whole = Math.floor(q / 4);
      const rem = q % 4;
      const frac = rem === 1 ? '1/4' : rem === 2 ? '1/2' : rem === 3 ? '3/4' : '';
      if (whole && frac) return whole + ' ' + frac;
      return frac || String(whole);
    };
    const toHalfFraction = val => {
      let h = Math.round(val * 2);
      if (h < 1) h = 1;
      const whole = Math.floor(h / 2);
      const rem = h % 2;
      if (whole && rem) return whole + ' 1/2';
      return rem ? '1/2' : String(whole);
    };
    const roundWeight = val => {
      if (val >= 50) return Math.max(5, Math.round(val / 5) * 5);
      return Math.max(1, Math.round(val));
    };
    const formatIngredient = (rawText, factor) => {
      if (factor === 1) return rawText;
      const m = rawText.match(/^(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?)\s+(.*)$/);
      if (!m) return rawText;
      const val = parseQty(m[1]) * factor;
      const rest = m[2];

      let u;
      if ((u = rest.match(/^(kg|kilogram)\b(.*)/i))) {
        if (val < 1) return roundWeight(val * 1000) + ' gram' + u[2];
        return toQuarterFraction(val) + ' ' + u[1] + u[2];
      }
      if ((u = rest.match(/^(liter|ltr)\b(.*)/i))) {
        if (val < 1) return roundWeight(val * 1000) + ' ml' + u[2];
        return toQuarterFraction(val) + ' ' + u[1] + u[2];
      }
      if ((u = rest.match(/^(gram|gr|g|ml)\b(.*)/i))) {
        return roundWeight(val) + ' ' + u[1] + u[2];
      }
      if ((u = rest.match(/^(sendok makan|sdm)\b(.*)/i))) {
        if (val < 0.5) return toQuarterFraction(val * 3, true) + ' sendok teh' + u[2];
        return toQuarterFraction(val, true) + ' ' + u[1] + u[2];
      }
      if ((u = rest.match(/^(sendok teh|sdt)\b(.*)/i))) {
        return toQuarterFraction(val, true) + ' ' + u[1] + u[2];
      }
      if ((u = rest.match(/^(ekor|ikat)\b(.*)/i))) {
        return toHalfFraction(val) + ' ' + u[1] + u[2];
      }
      return Math.max(1, Math.round(val)) + ' ' + rest;
    };
    const render = () => {
      let n = parseInt(porsi.value, 10);
      if (!n || n < 1) n = 1;
      if (n > 100) n = 100;
      porsi.value = n;
      const k = n / base;
      items.forEach(li => {
        const target = li.querySelector('.ingredient-text') || li.querySelector('span');
        if (target) target.textContent = formatIngredient(li.dataset.text, k);
      });
    };
    document.querySelectorAll('[data-porsi]').forEach(b => b.addEventListener('click', () => {
      porsi.value = (parseInt(porsi.value, 10) || base) + (+b.dataset.porsi);
      render();
    }));
    porsi.addEventListener('change', render);
  }

  /* ---------------- Ceklis bahan interaktif ---------------- */
  const checklist = document.querySelector('.ingredient-checklist');
  if (checklist) {
    const boxes = [...checklist.querySelectorAll('.ingredient-checkbox')];
    const total = boxes.length;
    const progressEl = document.getElementById('bahanProgress');
    const resetBtn = document.getElementById('btnResetBahan');
    const syncChecklist = () => {
      let done = 0;
      boxes.forEach(cb => {
        const li = cb.closest('li');
        if (li) li.classList.toggle('is-checked', cb.checked);
        if (cb.checked) done++;
      });
      if (progressEl) {
        progressEl.textContent = done === total && total > 0
          ? 'Semua bahan (' + total + ' item) sudah siap dimasak!'
          : 'Centang bahan yang sudah disiapkan (' + done + ' dari ' + total + ' siap)';
      }
      if (resetBtn) resetBtn.classList.toggle('d-none', done === 0);
    };
    boxes.forEach(cb => cb.addEventListener('change', syncChecklist));
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        boxes.forEach(cb => { cb.checked = false; });
        syncChecklist();
      });
    }
    syncChecklist();
  }

  /* ---------------- Salin tautan resep ---------------- */
  document.querySelectorAll('.js-copy-link').forEach(btn => {
    btn.addEventListener('click', async () => {
      const url = btn.dataset.url || location.href;
      let ok = false;
      if (navigator.clipboard && window.isSecureContext) {
        try { await navigator.clipboard.writeText(url); ok = true; } catch (_) {}
      }
      if (!ok) {
        const ta = document.createElement('textarea');
        ta.value = url;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { ok = document.execCommand('copy'); } catch (_) {}
        ta.remove();
      }
      if (window.Swal) {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: ok ? 'success' : 'info',
          title: ok ? 'Tautan resep disalin ke papan klip.' : 'Salin tautan dari bilah alamat browser.',
          showConfirmButton: false,
          timer: 2200,
          timerProgressBar: true,
        });
      }
    });
  });

  /* ---------------- Garis bawah navbar yang mengikuti hover & aktif ---------------- */
  const navList = document.querySelector('.np-navbar .navbar-nav');
  if (navList) {
    const links = [...navList.querySelectorAll('.nav-link')];
    const activeLink = navList.querySelector('.nav-link.active');
    const bar = document.createElement('li');
    bar.className = 'nav-indicator';
    bar.setAttribute('aria-hidden', 'true');
    navList.appendChild(bar);

    const mqDesktop = window.matchMedia('(min-width: 992px)');
    let current = activeLink;

    const moveTo = (link, animate = true) => {
      if (!mqDesktop.matches || !link) {
        bar.style.opacity = '0';
        return;
      }
      if (!animate) bar.classList.remove('is-ready');
      const navRect = navList.getBoundingClientRect();
      const rect = link.getBoundingClientRect();
      const cs = getComputedStyle(link);
      const pl = parseFloat(cs.paddingLeft) || 0;
      const pr = parseFloat(cs.paddingRight) || 0;
      const x = rect.left - navRect.left + pl;
      const w = Math.max(0, rect.width - pl - pr);
      bar.style.transform = 'translateX(' + x.toFixed(1) + 'px)';
      bar.style.width = w.toFixed(1) + 'px';
      bar.style.opacity = '1';
      if (!animate) {
        requestAnimationFrame(() => bar.classList.add('is-ready'));
      }
    };

    const sync = () => {
      if (mqDesktop.matches) {
        navList.classList.add('has-indicator');
        moveTo(current, false);
      } else {
        navList.classList.remove('has-indicator');
        bar.style.opacity = '0';
      }
    };

    links.forEach(link => {
      link.addEventListener('mouseenter', () => { current = link; moveTo(link, true); });
      link.addEventListener('focus', () => { current = link; moveTo(link, true); });
    });
    navList.addEventListener('mouseleave', () => { current = activeLink; moveTo(activeLink, true); });
    navList.addEventListener('focusout', e => {
      if (!navList.contains(e.relatedTarget)) {
        current = activeLink;
        moveTo(activeLink, true);
      }
    });

    window.addEventListener('resize', sync);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(sync);
    sync();
  }

  /* ---------------- Tutup otomatis notifikasi sukses / info ---------------- */
  document.querySelectorAll('.np-alert.alert-dismissible.alert-success, .np-alert.alert-dismissible.alert-info').forEach(el => {
    let timer = null;
    const close = () => {
      if (!document.body.contains(el)) return;
      if (window.bootstrap && bootstrap.Alert) {
        bootstrap.Alert.getOrCreateInstance(el).close();
      } else {
        el.remove();
      }
    };
    const start = () => { timer = setTimeout(close, 3500); };
    const stop = () => { clearTimeout(timer); timer = null; };

    el.addEventListener('mouseenter', stop);
    el.addEventListener('mouseleave', start);
    el.addEventListener('focusin', stop);
    el.addEventListener('focusout', start);
    el.addEventListener('closed.bs.alert', () => {
      const wrap = el.parentElement;
      if (wrap && wrap.matches('.container.pt-3') && !wrap.querySelector('.np-alert')) wrap.remove();
    });
    start();
  });

  document.querySelectorAll('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));

  /* ---------------- Skeleton foto asli saat gambar dimuat ---------------- */
  document.querySelectorAll('.recipe-media img, .gallery-media img').forEach(img => {
    const box = img.closest('.recipe-media, .gallery-media');
    if (!box) return;
    if (img.complete && img.naturalWidth > 0) return;
    box.classList.add('is-img-loading');
    const done = () => box.classList.remove('is-img-loading');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  });

  document.querySelectorAll('.article-hero-img').forEach(img => {
    if (img.complete && img.naturalWidth > 0) return;
    img.classList.add('is-img-loading');
    const done = () => img.classList.remove('is-img-loading');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  });

  /* ---------------- Bilah progres navigasi & skeleton grid ---------------- */
  const topBar = document.createElement('div');
  topBar.className = 'np-top-progress';
  topBar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(topBar);

  const startTopBar = () => topBar.classList.add('is-active');
  const stopTopBar = () => topBar.classList.remove('is-active');

  const skelGrid = document.querySelector('[data-skeleton-grid]');
  let savedGridHtml = skelGrid ? skelGrid.innerHTML : null;

  const buildSkeletonCards = type => {
    if (type === 'gallery') {
      let cols = '';
      for (let i = 0; i < 6; i++) {
        cols += '<div class="col-6 col-lg-4">'
          + '<div class="skel-gallery-card">'
          + '<span class="np-skel skel-gallery-media"></span>'
          + '<div class="skel-gallery-body">'
          + '<span class="np-skel np-skel-title" style="width:68%"></span>'
          + '<span class="np-skel np-skel-line" style="width:48%"></span>'
          + '</div></div></div>';
      }
      return '<div class="row g-3 g-lg-4 mb-4" role="status" aria-label="Memuat galeri">' + cols + '</div>';
    }
    let cols = '';
    for (let i = 0; i < 6; i++) {
      cols += '<div class="col-12 col-md-6 col-lg-4">'
        + '<div class="skel-recipe-card">'
        + '<span class="np-skel skel-recipe-media"></span>'
        + '<div class="skel-body">'
        + '<div class="d-flex gap-2">'
        + '<span class="np-skel np-skel-pill" style="width:88px"></span>'
        + '<span class="np-skel np-skel-pill" style="width:76px"></span>'
        + '</div>'
        + '<span class="np-skel np-skel-title" style="width:84%"></span>'
        + '<span class="np-skel np-skel-line" style="width:96%"></span>'
        + '<span class="np-skel np-skel-line" style="width:64%"></span>'
        + '<div class="d-flex justify-content-between pt-2 mt-auto">'
        + '<span class="np-skel np-skel-line" style="width:36%"></span>'
        + '<span class="np-skel np-skel-line" style="width:22%"></span>'
        + '</div></div></div></div>';
    }
    return '<div class="row g-4 mb-4" role="status" aria-label="Memuat daftar resep">' + cols + '</div>';
  };

  const showGridSkeleton = () => {
    if (!skelGrid || skelGrid.dataset.showingSkel === '1') return;
    skelGrid.dataset.showingSkel = '1';
    skelGrid.setAttribute('aria-busy', 'true');
    skelGrid.innerHTML = buildSkeletonCards(skelGrid.dataset.skeletonGrid);
  };

  const filterForm = document.querySelector('form.filter-bar');
  if (filterForm && skelGrid) {
    filterForm.addEventListener('submit', () => {
      startTopBar();
      showGridSkeleton();
    });
    filterForm.querySelectorAll('a[href]').forEach(a => {
      a.addEventListener('click', e => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        startTopBar();
        showGridSkeleton();
      });
    });
  }

  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    if (a.target === '_blank' || a.hasAttribute('download') || a.classList.contains('js-logout')) return;
    const rawHref = a.getAttribute('href') || '';
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) return;
    try {
      const u = new URL(a.href, location.href);
      if (u.origin !== location.origin) return;
      if (u.pathname === location.pathname && u.search === location.search && u.hash) return;
    } catch (_) {
      return;
    }
    startTopBar();
    if (skelGrid && a.closest('.np-pagination')) {
      showGridSkeleton();
    }
  });

  /* ---------------- Status tombol loading saat form dikirim ---------------- */
  const loadingButtons = [];
  document.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if (form.classList.contains('js-confirm') && !form.dataset.confirmed) return;
    const btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (btn && !btn.classList.contains('is-loading') && !btn.classList.contains('btn-link')) {
      btn.dataset.origHtml = btn.innerHTML;
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      const label = btn.textContent.trim();
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (label || 'Memproses...');
      loadingButtons.push(btn);
    }
    startTopBar();
  });

  window.addEventListener('pageshow', () => {
    stopTopBar();
    if (skelGrid && skelGrid.dataset.showingSkel === '1' && savedGridHtml !== null) {
      skelGrid.innerHTML = savedGridHtml;
      skelGrid.removeAttribute('aria-busy');
      delete skelGrid.dataset.showingSkel;
    }
    while (loadingButtons.length) {
      const btn = loadingButtons.pop();
      if (btn.dataset.origHtml !== undefined) {
        btn.innerHTML = btn.dataset.origHtml;
        delete btn.dataset.origHtml;
      }
      btn.classList.remove('is-loading');
      btn.removeAttribute('aria-busy');
    }
  });
})();
