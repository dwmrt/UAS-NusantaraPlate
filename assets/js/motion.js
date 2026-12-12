/* Nusantara Plate: animasi scroll dan hover di halaman publik.
 *
 * - Lenis: smooth scroll, digerakkan dari ticker GSAP agar ScrollTrigger selalu sinkron.
 * - GSAP + ScrollTrigger: judul halaman dan judul section muncul per kata saat masuk layar.
 * - Motion: kartu resep dan foto galeri masuk berurutan, lalu terangkat saat hover/fokus.
 *
 * Semua dilewati bila pengguna memilih prefers-reduced-motion atau library gagal dimuat.
 */
(function () {
  'use strict';

  const root = document.documentElement;
  const done = () => root.classList.remove('motion-pending');

  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return done();

  try {
    const hasGsap = window.gsap && window.ScrollTrigger;
    const M = window.Motion;

    /* ---------------- Lenis + ScrollTrigger ---------------- */
    if (hasGsap) gsap.registerPlugin(ScrollTrigger);

    if (window.Lenis && hasGsap) {
      // allowNestedScroll: textarea, tabel, dan menu yang bisa di-scroll tetap memakai scroll bawaannya
      const lenis = new Lenis({ lerp: 0.12, allowNestedScroll: true });
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(t => lenis.raf(t * 1000));
      gsap.ticker.lagSmoothing(0);

      // Modal dan sidebar mobile Bootstrap mengunci scroll halaman; Lenis ikut berhenti
      document.addEventListener('show.bs.modal', () => lenis.stop());
      document.addEventListener('hidden.bs.modal', () => lenis.start());
      document.addEventListener('show.bs.offcanvas', () => lenis.stop());
      document.addEventListener('hidden.bs.offcanvas', () => lenis.start());
    }

    /* ---------------- Judul muncul per kata ---------------- */
    if (hasGsap) {
      const headings = document.querySelectorAll('.hero h1, .page-head h1, .section-title, .article-title');
      headings.forEach(h => {
        // Hanya judul berisi teks polos; judul yang memuat elemen lain dibiarkan apa adanya
        if ([...h.childNodes].some(n => n.nodeType !== Node.TEXT_NODE)) return;
        const parts = h.textContent.trim().split(/\s+/);
        if (!parts.length || !parts[0]) return;

        h.textContent = '';
        const inner = parts.map((word, i) => {
          const wrap = document.createElement('span');
          wrap.className = 'split-word';
          const span = document.createElement('span');
          span.textContent = word;
          wrap.appendChild(span);
          h.appendChild(wrap);
          if (i < parts.length - 1) h.appendChild(document.createTextNode(' '));
          return span;
        });

        gsap.set(inner, { yPercent: 115 });
        gsap.to(inner, {
          yPercent: 0,
          duration: 0.9,
          ease: 'power3.out',
          stagger: 0.06,
          scrollTrigger: { trigger: h, start: 'top 90%', once: true },
        });
      });
    }

    /* ---------------- Kartu: masuk saat terlihat, hover ---------------- */
    if (M && M.animate && M.inView) {
      const cards = document.querySelectorAll('.recipe-card, .gallery-item');
      const ease = [0.22, 1, 0.36, 1];

      cards.forEach(c => { c.style.opacity = '0'; });

      // Kartu yang masuk layar pada frame yang sama dianimasikan sebagai satu gelombang berurutan
      let queue = [];
      let frame = 0;
      const flush = () => {
        M.animate(queue, { opacity: [0, 1], y: [28, 0] }, { duration: 0.7, ease, delay: M.stagger(0.08) });
        queue = [];
        frame = 0;
      };
      M.inView(cards, el => {
        queue.push(el);
        if (!frame) frame = requestAnimationFrame(flush);
      }, { margin: '0px 0px -8% 0px' });

      const spring = { type: 'spring', stiffness: 380, damping: 30 };
      const lift = (card, on) => {
        M.animate(card, { y: on ? -6 : 0 }, spring);
        const img = card.querySelector('img');
        if (img) M.animate(img, { scale: on ? 1.05 : 1 }, spring);
      };

      if (M.hover) {
        M.hover(cards, el => {
          lift(el, true);
          return () => lift(el, false);
        });
      }
      // Pengguna keyboard mendapat gerakan yang sama saat kartu menerima fokus
      cards.forEach(c => {
        c.addEventListener('focusin', () => lift(c, true));
        c.addEventListener('focusout', () => lift(c, false));
      });

      root.classList.add('motion-on');
    }
  } catch (err) {
    console.error('motion.js:', err);
    document.querySelectorAll('.recipe-card, .gallery-item').forEach(c => { c.style.opacity = ''; });
  } finally {
    done();
  }
})();
