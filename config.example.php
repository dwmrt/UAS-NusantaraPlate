<?php
// Salin file ini menjadi config.php lalu sesuaikan nilainya.
define('DB_HOST', 'localhost');
define('DB_NAME', 'uas_nusantara_plate');
define('DB_USER', 'root');
define('DB_PASS', '');

// Path folder proyek relatif terhadap htdocs (tanpa garis miring di akhir)
define('BASE_URL', '/UAS-NusantaraPlate');

// FR-33: true = artikel baru milik user berstatus "pending" sampai disetujui admin
define('MODERASI_ARTIKEL', false);
