SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts, likes, favorites, comments, messages, gallery, articles, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Tabel utama

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(20) NOT NULL UNIQUE,
  alamat VARCHAR(255) NOT NULL,
  telp VARCHAR(16) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  foto VARCHAR(100) NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  daerah VARCHAR(50) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  ringkasan VARCHAR(255) NOT NULL DEFAULT '',
  asal_usul TEXT NOT NULL,
  bahan TEXT NOT NULL,
  langkah TEXT NOT NULL,
  porsi INT NOT NULL,
  waktu_masak INT NOT NULL COMMENT 'menit',
  kesulitan ENUM('mudah','sedang','sulit') NOT NULL DEFAULT 'sedang',
  narasumber VARCHAR(150) NOT NULL,
  gambar VARCHAR(100) NULL,
  status ENUM('pending','publish') NOT NULL DEFAULT 'publish',
  views INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_articles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_articles_filter (status, daerah, kategori)
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama_makanan VARCHAR(100) NOT NULL,
  daerah VARCHAR(50) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  file_foto VARCHAR(100) NULL,
  deskripsi TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_gallery_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_gallery_filter (daerah, kategori)
) ENGINE=InnoDB;

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  pesan TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel fitur tambahan

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  user_id INT NOT NULL,
  isi TEXT NOT NULL,
  rating TINYINT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE favorites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  article_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav (user_id, article_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE likes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  article_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_like (user_id, article_id),
  CONSTRAINT fk_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_like_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Pencatatan percobaan login gagal (pembatasan 5x salah)
CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt (email, ip, attempted_at)
) ENGINE=InnoDB;

-- DATA DEMO --

-- Admin pertama (dibuat manual sesuai aturan bisnis). Password: admin12345
INSERT INTO users (id, nama, username, alamat, telp, email, password, role, status, created_at) VALUES
(1, 'Admin Nusantara', 'admin', 'Surabaya, Jawa Timur', '081234567890', 'admin@nusantaraplate.test',
 '$2y$10$yk3kjnltG/nV8qkD3041yuRHRHAHGoa5y/ZLuHCf.DitX5pycZ/9O', 'admin', 'aktif', '2026-06-02 09:00:00');

-- 5 user kontributor demo. Password semua: user12345
INSERT INTO users (id, nama, username, alamat, telp, email, password, foto, role, status, created_at) VALUES
(2, 'Elise Zakaria', 'elise_zakaria', 'Kota Kediri, Jawa Timur', '081345678901', 'zakaria_elise@example.com', '$2y$10$oyv.b8.Iuv5ow66l.oWpj.ihk92./vWmlJLjBvPciL2Yo03/.wtfG', 'avatar-elise.jpg', 'user', 'aktif', '2026-02-14 09:15:00'),
(3, 'Anya Butler', 'anya_butler', 'Yogyakarta, DI Yogyakarta', '081567890123', 'anyabutler06@example.com', '$2y$10$oyv.b8.Iuv5ow66l.oWpj.ihk92./vWmlJLjBvPciL2Yo03/.wtfG', 'avatar-anya.jpg', 'user', 'aktif', '2026-03-19 14:20:00'),
(4, 'Katie Fraser', 'katie_fraser', 'Padang, Sumatera Barat', '082178901234', 'katie.fraser@example.com', '$2y$10$oyv.b8.Iuv5ow66l.oWpj.ihk92./vWmlJLjBvPciL2Yo03/.wtfG', 'avatar-katie.jpg', 'user', 'aktif', '2026-04-08 11:05:00'),
(5, 'Steven Maxwell', 'stevenmax', 'Palembang, Sumatera Selatan', '085289012345', 'steven7@example.com', '$2y$10$oyv.b8.Iuv5ow66l.oWpj.ihk92./vWmlJLjBvPciL2Yo03/.wtfG', 'avatar-steven.jpg', 'user', 'aktif', '2026-05-21 16:40:00'),
(6, 'Grace Franklin', 'grace69', 'Gianyar, Bali', '+6281901234567', 'grace.franklin@example.com', '$2y$10$oyv.b8.Iuv5ow66l.oWpj.ihk92./vWmlJLjBvPciL2Yo03/.wtfG', 'avatar-grace.jpg', 'user', 'aktif', '2026-06-12 10:00:00');

-- 10 artikel resep (ditulis ulang dengan kata-kata sendiri)
INSERT INTO articles (user_id, judul, daerah, kategori, ringkasan, asal_usul, bahan, langkah, porsi, waktu_masak, kesulitan, narasumber, status, views, created_at) VALUES
(2, 'Rawon Daging Kuah Hitam Khas Surabaya', 'Jawa Timur', 'Makanan Utama',
 'Sup daging berkuah hitam pekat dari kluwek dengan aroma rempah yang dalam.',
 'Rawon sudah lama menjadi hidangan kebanggaan Jawa Timur. Warna hitamnya berasal dari kluwek, biji pohon kepayang yang harus diolah dengan benar agar tidak beracun. Di keluarga kami, rawon selalu dimasak nenek setiap ada acara selamatan, dan aromanya menjadi penanda bahwa rumah sedang ramai oleh saudara yang datang berkumpul.',
 '500 gram daging sandung lamur\n2 liter air\n5 buah kluwek, ambil isinya\n8 siung bawang merah\n5 siung bawang putih\n3 butir kemiri sangrai\n2 cm kunyit\n2 cm jahe\n2 batang serai, memarkan\n4 lembar daun jeruk\n1 sendok teh garam\n1 sendok teh gula merah',
 'Rebus daging hingga empuk, lalu potong dadu dan sisihkan kaldunya.\nRendam isi kluwek dengan air panas sebentar, kemudian haluskan bersama bawang merah, bawang putih, kemiri, kunyit, dan jahe.\nTumis bumbu halus bersama serai dan daun jeruk sampai harum dan matang.\nMasukkan tumisan bumbu ke dalam kaldu, tambahkan potongan daging.\nBumbui dengan garam dan gula merah, masak dengan api kecil selama 30 menit.\nSajikan dengan nasi putih, tauge pendek, telur asin, dan sambal.',
 6, 120, 'sedang', 'Nenek Sumarni (Surabaya)', 'publish', 214, '2026-07-10 09:00:00'),

(3, 'Gudeg Nangka Muda Yogyakarta', 'DI Yogyakarta', 'Makanan Utama',
 'Olahan nangka muda yang dimasak lama dengan santan dan gula jawa hingga legit.',
 'Gudeg lahir dari kebiasaan masyarakat Mataram memanfaatkan nangka muda yang melimpah. Proses memasaknya sangat lama, bahkan semalaman, sehingga menghasilkan warna cokelat kemerahan dari daun jati. Ibu saya selalu bilang bahwa gudeg mengajarkan kesabaran, karena rasanya baru keluar setelah dimasak perlahan berjam-jam.',
 '1 kg nangka muda, potong-potong\n4 butir telur rebus, kupas\n1 liter santan kental\n200 gram gula jawa\n6 lembar daun salam\n3 cm lengkuas\n5 lembar daun jati\n10 siung bawang merah\n6 siung bawang putih\n4 butir kemiri\n1 sendok makan ketumbar\n2 sendok teh garam',
 'Tata daun jati di dasar panci agar warna gudeg menjadi kemerahan.\nHaluskan bawang merah, bawang putih, kemiri, dan ketumbar.\nMasukkan nangka, telur, bumbu halus, daun salam, lengkuas, dan gula jawa ke panci.\nTuang santan hingga semua bahan terendam.\nMasak dengan api sangat kecil selama 4 jam sambil sesekali diaduk perlahan.\nAngkat ketika kuah sudah menyusut dan nangka berwarna cokelat.',
 8, 240, 'sulit', 'Ibu Suryani (Bantul)', 'publish', 187, '2026-08-15 10:00:00'),

(4, 'Rendang Daging Minang', 'Sumatera Barat', 'Lauk dan Sayur',
 'Daging dimasak bersama santan dan bumbu rempah hingga kering dan berwarna gelap.',
 'Rendang berasal dari tradisi Minangkabau dan dahulu menjadi bekal perantau karena bisa awet berhari-hari. Kata rendang berasal dari kata merandang, yaitu memasak perlahan sampai santan habis. Di kampung kami, memasak rendang dilakukan bergotong royong oleh para ibu menjelang hari raya.',
 '1 kg daging sapi bagian paha\n2 liter santan dari 3 butir kelapa\n15 siung bawang merah\n8 siung bawang putih\n100 gram cabai merah keriting\n4 cm jahe\n4 cm lengkuas\n3 cm kunyit\n2 batang serai\n1 lembar daun kunyit\n5 lembar daun jeruk\n2 sendok teh garam',
 'Potong daging melawan serat dengan ketebalan sekitar 2 cm.\nHaluskan bawang merah, bawang putih, cabai, jahe, lengkuas, dan kunyit.\nRebus santan bersama bumbu halus, serai, daun kunyit, dan daun jeruk sambil terus diaduk.\nMasukkan daging ketika santan mulai berminyak.\nMasak dengan api kecil sambil diaduk hingga santan mengering dan daging berwarna cokelat gelap.\nTambahkan garam dan koreksi rasa sebelum diangkat.',
 10, 300, 'sulit', 'Amak Rosna (Bukittinggi)', 'publish', 302, '2026-09-25 13:00:00'),

(6, 'Pempek Kapal Selam Palembang', 'Sumatera Selatan', 'Jajanan dan Kue',
 'Olahan ikan tenggiri berisi telur dengan kuah cuko yang asam pedas manis.',
 'Pempek dipercaya berasal dari kreasi warga keturunan Tionghoa di tepian Sungai Musi yang mengolah ikan berlimpah menjadi makanan kenyal. Kapal selam adalah jenis pempek berukuran besar dengan isi telur utuh. Di rumah, pempek selalu dibuat bersama-sama oleh bapak dan anak-anak setiap akhir pekan.',
 '500 gram daging ikan tenggiri giling\n250 ml air es\n300 gram tepung sagu\n2 sendok teh garam\n5 butir telur ayam\n250 gram gula merah (untuk cuko)\n8 siung bawang putih (untuk cuko)\n10 buah cabai rawit (untuk cuko)\n3 sendok makan cuka (untuk cuko)\n500 ml air (untuk cuko)',
 'Campur ikan giling, air es, dan garam hingga rata.\nMasukkan tepung sagu sedikit demi sedikit, aduk sampai adonan bisa dibentuk.\nAmbil adonan, bentuk seperti mangkuk, isi dengan telur kocok, lalu rapatkan.\nRebus pempek dalam air mendidih sampai mengapung, angkat dan tiriskan.\nRebus semua bahan cuko hingga mendidih lalu saring.\nGoreng pempek sebelum disajikan bersama cuko dan irisan mentimun.',
 5, 90, 'sedang', 'Bapak Hasan (Palembang)', 'publish', 159, '2026-11-30 15:00:00'),

(2, 'Soto Lamongan Koya Gurih', 'Jawa Timur', 'Makanan Utama',
 'Soto ayam berkuah kuning dengan taburan koya dari kerupuk udang dan bawang putih.',
 'Soto Lamongan dikenal luas karena para perantau dari Lamongan membuka warung soto di berbagai kota. Ciri khasnya adalah koya, bubuk gurih dari kerupuk udang dan bawang putih goreng. Resep ini saya dapat dari ibu yang dulu pernah berjualan soto di depan pasar.',
 '1 ekor ayam kampung\n2,5 liter air\n6 siung bawang merah\n4 siung bawang putih\n3 cm kunyit\n2 cm jahe\n3 butir kemiri\n2 batang serai\n4 lembar daun jeruk\n100 gram kerupuk udang (untuk koya)\n5 siung bawang putih goreng (untuk koya)\n2 sendok teh garam',
 'Rebus ayam bersama serai dan daun jeruk hingga matang, lalu suwir dagingnya.\nHaluskan bawang merah, bawang putih, kunyit, jahe, dan kemiri lalu tumis sampai harum.\nMasukkan bumbu ke dalam kaldu dan bumbui dengan garam.\nHaluskan kerupuk udang dan bawang putih goreng untuk membuat koya.\nTata soun, kol, tauge, dan suwiran ayam di mangkuk.\nSiram dengan kuah panas lalu taburi koya di atasnya.',
 6, 75, 'mudah', 'Ibu Siti Aminah (Lamongan)', 'publish', 143, '2026-07-28 08:00:00'),

(5, 'Tahu Takwa Kediri', 'Jawa Timur', 'Lauk dan Sayur',
 'Tahu kuning padat dan kenyal yang direbus dengan kunyit, oleh-oleh khas Kediri.',
 'Tahu takwa mulai dikenal di Kediri sejak awal abad ke-20 dan dibuat oleh perajin tahu keturunan Tionghoa. Nama takwa berasal dari bahasa Hokkian yang berarti tahu kuning. Teksturnya lebih padat dibanding tahu biasa sehingga tidak mudah hancur ketika digoreng.',
 '1 kg kedelai kuning\n5 liter air\n100 ml air cuka atau air whey\n5 cm kunyit\n2 sendok makan garam',
 'Rendam kedelai semalaman lalu kupas kulitnya.\nGiling kedelai dengan air hingga halus, saring untuk mengambil sarinya.\nMasak sari kedelai hingga mendidih, lalu tambahkan air cuka sedikit demi sedikit sampai menggumpal.\nCetak gumpalan tahu dalam kotak berlapis kain dan beri pemberat hingga padat.\nPotong tahu lalu rebus dalam air kunyit dan garam selama 20 menit.\nTiriskan dan goreng sebentar sebelum disajikan.',
 8, 180, 'sulit', 'Bapak Liem (perajin tahu, Kediri)', 'publish', 96, '2026-10-30 09:30:00'),

(3, 'Getuk Pisang Kukus', 'Jawa Tengah', 'Jajanan dan Kue',
 'Kue tradisional dari pisang dan tepung beras yang dibungkus daun pisang lalu dikukus.',
 'Getuk pisang banyak dijumpai di pasar tradisional Jawa Tengah dan Jawa Timur sebagai jajanan sarapan. Kue ini lahir dari kebiasaan memanfaatkan pisang yang terlalu matang agar tidak terbuang. Nenek saya biasa membuatnya setiap panen pisang raja di kebun belakang rumah.',
 '10 buah pisang raja matang\n100 gram tepung beras\n150 gram gula pasir\n100 gram kelapa parut\n1/2 sendok teh garam\n10 lembar daun pisang',
 'Haluskan pisang hingga lembut.\nCampur pisang dengan tepung beras, gula pasir, kelapa parut, dan garam.\nAmbil dua sendok adonan dan letakkan di atas daun pisang.\nGulung daun pisang dan lipat kedua ujungnya.\nKukus selama 40 menit hingga matang.\nDinginkan sebentar sebelum disajikan.',
 10, 60, 'mudah', 'Mbah Ponirah (Magelang)', 'publish', 88, '2026-08-20 07:00:00'),

(4, 'Es Dawet Ayu Banjarnegara', 'Jawa Tengah', 'Minuman Tradisional',
 'Minuman segar dari cendol hijau, santan, dan gula merah cair.',
 'Dawet ayu berasal dari Banjarnegara dan konon namanya diambil dari penjual dawet yang berparas cantik. Warna hijaunya alami dari daun pandan dan daun suji. Minuman ini selalu hadir di hajatan sebagai lambang rezeki yang terus mengalir.',
 '100 gram tepung beras\n50 gram tepung sagu\n600 ml air pandan suji\n1/2 sendok teh garam\n250 gram gula merah\n200 ml air (untuk sirup)\n500 ml santan encer\nes batu secukupnya',
 'Campur tepung beras, tepung sagu, air pandan, dan garam lalu masak sambil diaduk hingga mengental.\nTekan adonan melalui cetakan dawet ke dalam baskom berisi air es.\nRebus gula merah dengan air hingga larut lalu saring.\nRebus santan dengan sedikit garam sambil diaduk agar tidak pecah.\nTata dawet di gelas, tambahkan sirup gula merah, santan, dan es batu.',
 6, 45, 'mudah', 'Ibu Warsini (Banjarnegara)', 'publish', 121, '2026-09-30 12:00:00'),

(6, 'Coto Makassar', 'Sulawesi Selatan', 'Makanan Utama',
 'Sup jeroan dan daging sapi berkuah kental dari kacang tanah sangrai.',
 'Coto Makassar sudah dikenal sejak masa Kerajaan Gowa dan dulu disajikan untuk para bangsawan. Kuahnya kental karena memakai air cucian beras dan kacang tanah sangrai. Coto biasa dinikmati bersama ketupat yang dibungkus daun kelapa yang disebut buras.',
 '500 gram daging sapi\n250 gram jeroan sapi\n2 liter air cucian beras\n100 gram kacang tanah sangrai, haluskan\n8 siung bawang merah\n6 siung bawang putih\n1 sendok makan ketumbar\n1 sendok teh jintan\n2 batang serai\n3 cm lengkuas\n2 sendok teh garam',
 'Rebus daging dan jeroan hingga empuk lalu potong kecil.\nSangrai ketumbar dan jintan lalu haluskan bersama bawang merah dan bawang putih.\nTumis bumbu halus dengan serai dan lengkuas sampai harum.\nMasukkan tumisan ke air cucian beras, lalu tambahkan kacang tanah halus.\nMasukkan potongan daging dan jeroan, masak hingga kuah mengental.\nSajikan panas dengan ketupat, daun bawang, dan bawang goreng.',
 6, 150, 'sedang', 'Daeng Rahma (Makassar)', 'publish', 77, '2026-12-03 10:00:00'),

(5, 'Sambal Matah Bali', 'Bali', 'Sambal dan Bumbu',
 'Sambal mentah dari irisan bawang merah, cabai, dan serai yang disiram minyak panas.',
 'Matah dalam bahasa Bali berarti mentah, karena semua bahan sambal ini tidak dimasak. Sambal matah biasa menemani ayam betutu, sate lilit, atau ikan bakar. Teman saya dari Gianyar mengajarkan bahwa kunci sambal matah adalah irisan yang tipis dan bahan yang benar-benar segar.',
 '10 siung bawang merah, iris tipis\n15 buah cabai rawit, iris\n3 batang serai, ambil bagian putih\n4 lembar daun jeruk, iris tipis\n1 buah jeruk limau\n1/2 sendok teh terasi bakar\n1 sendok teh garam\n4 sendok makan minyak kelapa',
 'Iris tipis bawang merah, cabai, serai, dan daun jeruk.\nCampurkan semua irisan dengan garam dan terasi bakar dalam mangkuk.\nPeras jeruk limau di atasnya lalu remas perlahan.\nPanaskan minyak kelapa hingga benar-benar panas.\nSiramkan minyak panas ke campuran sambal dan aduk rata.',
 4, 15, 'mudah', 'Komang Ari (Gianyar)', 'publish', 65, '2026-11-05 18:00:00'),

(3, 'Karedok Sunda Bumbu Kencur', 'Jawa Barat', 'Lauk dan Sayur',
 'Sayuran segar mentah khas Sunda yang dibalut bumbu kacang aromatik dengan kencur dan daun kemangi.',
 'Karedok lahir dari kebiasaan masyarakat Sunda menyantap lalapan segar langsung dari kebun. Berbeda dari gado-gado yang sayurannya direbus, karedok memakai sayuran mentah seperti kacang panjang, kol, tauge, mentimun, dan kemangi agar teksturnya tetap renyah. Ciri khas utamanya adalah aroma kencur dan gula aren yang diulek langsung di atas cobek tanah liat.',
 '150 gram kacang tanah goreng\n3 cm kencur segar\n2 siung bawang putih\n5 buah cabai rawit merah\n1 sendok teh terasi bakar\n40 gram gula merah, sisir halus\n1 sendok teh garam\n2 sendok makan air asam jawa\n100 ml air matang\n100 gram kacang panjang, iris tipis\n100 gram tauge segar\n100 gram kol, iris halus\n1 buah mentimun, potong dadu kecil\n1 ikat daun kemangi\n50 gram emping atau kerupuk (pelengkap)',
 'Ulek kacang tanah goreng, kencur, bawang putih, cabai rawit, terasi bakar, gula merah, dan garam hingga halus.\nTuangkan air asam jawa dan air matang sedikit demi sedikit sambil diaduk hingga bumbu mengental.\nMasukkan kacang panjang, tauge, kol, mentimun, dan daun kemangi ke dalam cobek.\nAduk perlahan hingga seluruh sayuran terbalut rata oleh bumbu kacang.\nSajikan segera di piring bersama emping melinjo dan bawang goreng.',
 4, 25, 'mudah', 'Teh Cicih (Bandung)', 'publish', 84, '2026-11-18 11:30:00'),

(6, 'Papeda Ikan Kuah Kuning', 'Maluku dan Papua', 'Makanan Utama',
 'Bubur sagu kenyal bening yang disantap hangat bersama ikan tongkol berkuah kuning segar berbumbu kunyit dan kemangi.',
 'Papeda adalah makanan pokok masyarakat pesisir Maluku dan Papua yang diolah dari pati sagu hutan. Karena rasanya tawar dengan tekstur lembut dan kenyal, papeda selalu dipadukan dengan ikan kuah kuning yang kaya rempah dan sedikit asam dari jeruk nipis. Di meja makan keluarga, papeda diambil dengan cara digulung memakai sepasang sumpit kayu lalu langsung diseruput bersama kuah hangat.',
 '200 gram tepung sagu murni\n800 ml air panas mendidih\n200 ml air suhu ruang (untuk melarutkan sagu)\n500 gram ikan tongkol atau kakap, potong sedang\n1 buah jeruk nipis\n6 siung bawang merah\n4 siung bawang putih\n4 cm kunyit bakar\n3 cm jahe\n4 butir kemiri sangrai\n2 batang serai, memarkan\n4 lembar daun jeruk\n1 ikat daun kemangi\n10 buah cabai rawit utuh\n1 liter air\n2 sendok teh garam',
 'Lumuri potongan ikan dengan air jeruk nipis dan sedikit garam, diamkan 15 menit lalu bilas.\nHaluskan bawang merah, bawang putih, kunyit bakar, jahe, dan kemiri, kemudian tumis bersama serai dan daun jeruk hingga harum.\nTuangkan 1 liter air dan didihkan, lalu masukkan ikan serta cabai rawit utuh.\nMasak dengan api sedang hingga ikan matang, bumbui garam, lalu masukkan daun kemangi sesaat sebelum diangkat.\nUntuk papeda, larutkan tepung sagu dengan air suhu ruang hingga tidak bergerindil.\nTuang air mendidih perlahan sambil terus diaduk cepat hingga sagu berubah bening dan kental, lalu sajikan bersama ikan kuah kuning.',
 5, 50, 'sedang', 'Mama Yosepha (Jayapura)', 'publish', 92, '2026-12-08 13:15:00');

-- 10 foto galeri (file_foto NULL = memakai gambar ilustrasi bawaan; ganti lewat menu Edit)
INSERT INTO gallery (user_id, nama_makanan, daerah, kategori, file_foto, deskripsi, created_at) VALUES
(2, 'Rawon Setan', 'Jawa Timur', 'Makanan Utama', NULL, 'Rawon yang disajikan tengah malam di warung pinggir jalan Surabaya, lengkap dengan tauge dan telur asin.', '2026-07-12 20:00:00'),
(3, 'Gudeg Kendil', 'DI Yogyakarta', 'Makanan Utama', NULL, 'Gudeg yang dikemas dalam kendil tanah liat, oleh-oleh khas dari kawasan Wijilan.', '2026-08-16 09:00:00'),
(4, 'Rendang Lebaran', 'Sumatera Barat', 'Lauk dan Sayur', NULL, 'Rendang hasil masak bersama keluarga besar menjelang hari raya Idulfitri.', '2026-09-26 10:00:00'),
(6, 'Pempek Lenjer', 'Sumatera Selatan', 'Jajanan dan Kue', NULL, 'Pempek berbentuk lonjong panjang yang dipotong-potong dan disiram cuko.', '2026-12-01 16:00:00'),
(2, 'Soto Lamongan', 'Jawa Timur', 'Makanan Utama', NULL, 'Semangkuk soto dengan taburan koya melimpah di warung dekat Pasar Lamongan.', '2026-07-29 07:30:00'),
(5, 'Tahu Takwa Goreng', 'Jawa Timur', 'Lauk dan Sayur', NULL, 'Tahu takwa yang baru digoreng, renyah di luar dan padat di dalam.', '2026-10-31 15:00:00'),
(3, 'Getuk Pisang', 'Jawa Tengah', 'Jajanan dan Kue', NULL, 'Getuk pisang yang masih hangat dibungkus daun pisang.', '2026-08-21 06:30:00'),
(4, 'Es Dawet Ayu', 'Jawa Tengah', 'Minuman Tradisional', NULL, 'Segelas dawet ayu dengan santan dan gula merah, pelepas dahaga di siang hari.', '2026-10-01 13:00:00'),
(6, 'Papeda Kuah Kuning', 'Maluku dan Papua', 'Makanan Utama', NULL, 'Bubur sagu yang lengket disantap bersama ikan tongkol berkuah kuning.', '2026-12-05 12:00:00'),
(5, 'Sambal Matah', 'Bali', 'Sambal dan Bumbu', NULL, 'Sambal matah segar pendamping ayam bakar khas Bali.', '2026-11-06 19:00:00'),
(3, 'Karedok Sunda', 'Jawa Barat', 'Lauk dan Sayur', NULL, 'Karedok sayuran mentah segar dengan siraman bumbu kacang kencur dan taburan emping.', '2026-11-19 12:00:00');

-- Foto artikel dan galeri (file ada di uploads/artikel dan uploads/galeri)
UPDATE articles SET gambar = 'rawon.jpg' WHERE id = 1;
UPDATE articles SET gambar = 'gudeg.jpg' WHERE id = 2;
UPDATE articles SET gambar = 'rendang.jpg' WHERE id = 3;
UPDATE articles SET gambar = 'pempek.jpg' WHERE id = 4;
UPDATE articles SET gambar = 'soto-lamongan.jpg' WHERE id = 5;
UPDATE articles SET gambar = 'tahu-takwa.jpg' WHERE id = 6;
UPDATE articles SET gambar = 'getuk-pisang.jpg' WHERE id = 7;
UPDATE articles SET gambar = 'es-dawet-ayu.jpg' WHERE id = 8;
UPDATE articles SET gambar = 'coto-makassar.jpg' WHERE id = 9;
UPDATE articles SET gambar = 'sambal-matah.jpg' WHERE id = 10;
UPDATE articles SET gambar = 'karedok-sunda.jpg' WHERE id = 11;
UPDATE articles SET gambar = 'papeda-kuah-kuning.jpg' WHERE id = 12;
UPDATE gallery SET file_foto = 'rawon-setan.jpg' WHERE id = 1;
UPDATE gallery SET file_foto = 'gudeg-kendil.jpg' WHERE id = 2;
UPDATE gallery SET file_foto = 'rendang-lebaran.jpg' WHERE id = 3;
UPDATE gallery SET file_foto = 'pempek-lenjer.jpg' WHERE id = 4;
UPDATE gallery SET file_foto = 'soto-lamongan.jpg' WHERE id = 5;
UPDATE gallery SET file_foto = 'tahu-takwa-goreng.jpg' WHERE id = 6;
UPDATE gallery SET file_foto = 'getuk-pisang.jpg' WHERE id = 7;
UPDATE gallery SET file_foto = 'es-dawet-ayu.jpg' WHERE id = 8;
UPDATE gallery SET file_foto = 'papeda-kuah-kuning.jpg' WHERE id = 9;
UPDATE gallery SET file_foto = 'sambal-matah.jpg' WHERE id = 10;
UPDATE gallery SET file_foto = 'karedok-sunda.jpg' WHERE id = 11;

-- Komentar & rating, favorit, like contoh
INSERT INTO comments (article_id, user_id, isi, rating, created_at) VALUES
(1, 3, 'Kuahnya pekat dan harum, persis rawon di Surabaya. Terima kasih resepnya!', 5, '2026-07-15 12:00:00'),
(1, 4, 'Saya kurangi kluweknya sedikit, hasilnya tetap enak.', 4, '2026-08-02 19:00:00'),
(3, 2, 'Rendangnya berhasil walau butuh kesabaran ekstra.', 5, '2026-10-02 20:00:00'),
(4, 5, 'Cukonya mantap, pedas manisnya pas.', 5, '2026-12-02 18:00:00'),
(7, 6, 'Getuk pisang favorit anak-anak di rumah.', 4, '2026-09-01 08:00:00');

INSERT INTO favorites (user_id, article_id) VALUES (2,3),(2,4),(3,1),(4,1),(5,8),(6,2);
INSERT INTO likes (user_id, article_id) VALUES (2,3),(3,1),(4,1),(5,1),(6,3),(3,4);

