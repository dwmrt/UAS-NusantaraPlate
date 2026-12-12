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

  document.querySelectorAll('input[type=file][data-preview]').forEach(input => {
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
      fetch(window.NP_BASE + '/api/cek.php?field=' + encodeURIComponent(el.name) + '&value=' + encodeURIComponent(v) + (el.dataset.except ? '&except=' + el.dataset.except : ''))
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
      img.src = window.NP_BASE + '/api/captcha_img.php?baru=1&t=' + Date.now();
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
      lb.querySelector('.lb-meta').textContent = b.dataset.meta;
    });
  }

  /* ---------------- Kalkulator porsi ---------------- */
  const porsi = document.getElementById('porsiInput');
  if (porsi) {
    const base = +porsi.dataset.base;
    const items = document.querySelectorAll('.ingredient-list [data-text]');
    const parseQty = s => {
      if (s.includes('/')) { const [a, b] = s.split('/'); return +a / +b; }
      return parseFloat(s.replace(',', '.'));
    };
    const fmt = n => (Math.round(n * 100) / 100).toString().replace('.', ',');
    const render = () => {
      let n = parseInt(porsi.value, 10);
      if (!n || n < 1) n = 1;
      if (n > 100) n = 100;
      porsi.value = n;
      const k = n / base;
      items.forEach(li => {
        const t = li.dataset.text;
        const m = t.match(/^(\d+(?:[.,]\d+)?(?:\/\d+)?)(\s.*)$/);
        li.querySelector('span').textContent = m ? fmt(parseQty(m[1]) * k) + m[2] : t;
      });
    };
    document.querySelectorAll('[data-porsi]').forEach(b => b.addEventListener('click', () => {
      porsi.value = (parseInt(porsi.value, 10) || base) + (+b.dataset.porsi);
      render();
    }));
    porsi.addEventListener('change', render);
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
})();
