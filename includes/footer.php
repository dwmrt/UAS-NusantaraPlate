</main>

<footer class="np-footer mt-5">
  <div class="container position-relative py-5">
    <div class="row g-4">
      <div class="col-lg-5">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 mb-3" href="<?= e(url()) ?>">
    
          <span>Nusantara<span class="text-accent">Plate</span></span>
        </a>
        <p class="footer-muted mb-0">Merawat resep dan cerita kuliner tradisional dari Sabang sampai Merauke, ditulis oleh anggota dari dapur keluarga masing-masing.</p>
      </div>
      <div class="col-6 col-lg-3">
        <h2 class="footer-title">Jelajahi</h2>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= e(url('artikel.php')) ?>">Resep Nusantara</a></li>
          <li><a href="<?= e(url('galeri.php')) ?>">Galeri Makanan</a></li>
          <li><a href="<?= e(url('daerah.php')) ?>">Peta Rasa Daerah</a></li>
          <li><a href="<?= e(url('artikel.php?urut=populer')) ?>">Resep Terpopuler</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-4">
        <h2 class="footer-title">Portal</h2>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= e(url('tentang.php')) ?>">Tentang Kami</a></li>
          <li><a href="<?= e(url('kontak.php')) ?>">Contact Us</a></li>
          <?php if (!is_logged_in()): ?>
            <li><a href="<?= e(url('register.php')) ?>">Jadi Kontributor</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
    <hr class="footer-rule">
    <p class="footer-muted small mb-0">&copy; <?= date('Y') ?> Nusantara Plate · Proyek UAS Pemrograman Web. Resep ditulis ulang dengan kata-kata sendiri.</p>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (!empty($useDataTables)): ?>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<?php endif; ?>
<?php if (!empty($useChart)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@15.0.2/dist/motion.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.30/dist/lenis.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>?v=3"></script>
<script src="<?= e(url('assets/js/motion.js')) ?>?v=1"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
