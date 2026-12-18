(() => {
  const root = document.documentElement;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Dynamic footer year
  const yr = document.getElementById('yr');
  if (yr) yr.textContent = String(new Date().getFullYear());

  // 2. Theme toggle with localStorage persistence
  const themeBtn = document.getElementById('theme');
  const themeIcon = document.getElementById('theme-icon');
  const themeLabel = document.getElementById('theme-label');

  function applyTheme(t) {
    root.setAttribute('data-theme', t);
    const isDark = t === 'dark';
    if (themeIcon) themeIcon.textContent = isDark ? '☀' : '☾';
    if (themeLabel) themeLabel.textContent = isDark ? 'Light' : 'Dark';
    if (themeBtn) themeBtn.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
  }

  try {
    const saved = localStorage.getItem('sd_theme');
    if (saved === 'light' || saved === 'dark') applyTheme(saved);
  } catch (_) {}

  themeBtn?.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    try { localStorage.setItem('sd_theme', next); } catch (_) {}
  });

  // 3. Mobile navigation drawer
  const menuBtn = document.getElementById('menu-toggle');
  const mobileNav = document.getElementById('mobile-nav');
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener('click', () => {
      const open = menuBtn.getAttribute('aria-expanded') === 'true';
      menuBtn.setAttribute('aria-expanded', String(!open));
      mobileNav.hidden = open;
    });
    mobileNav.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        menuBtn.setAttribute('aria-expanded', 'false');
        mobileNav.hidden = true;
      });
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !mobileNav.hidden) {
        menuBtn.setAttribute('aria-expanded', 'false');
        mobileNav.hidden = true;
      }
    });
  }

  // 4. Scroll progress bar & active nav link
  const progress = document.getElementById('scroll-progress');
  const navLinks = Array.from(document.querySelectorAll('header nav a[data-nav]'));
  const sections = navLinks.map(a => document.querySelector(a.getAttribute('href'))).filter(Boolean);

  function updateScroll() {
    if (!progress) return;
    const h = document.documentElement.scrollHeight - window.innerHeight;
    progress.style.width = h > 0 ? `${Math.min(100, (window.scrollY / h) * 100)}%` : '0%';
  }
  window.addEventListener('scroll', updateScroll, { passive: true });
  updateScroll();

  if ('IntersectionObserver' in window && sections.length) {
    const navObs = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        navLinks.forEach(a => a.classList.toggle('active', a.getAttribute('href') === `#${entry.target.id}`));
      });
    }, { rootMargin: '-40% 0px -50% 0px' });
    sections.forEach(s => navObs.observe(s));
  }

  // 5. Scroll reveal sections
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reducedMotion) {
    const revObs = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          revObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach(el => revObs.observe(el));
  } else {
    reveals.forEach(el => el.classList.add('in'));
  }

  // 6. Hero Artboard live coordinates & subtle parallax
  const stage = document.getElementById('stage');
  const coords = document.getElementById('coords');
  if (stage && coords && !reducedMotion) {
    stage.addEventListener('pointermove', e => {
      const r = stage.getBoundingClientRect();
      const nx = (e.clientX - r.left) / r.width;
      const ny = (e.clientY - r.top) / r.height;
      const x = Math.round(nx * 480);
      const y = Math.round(ny * 496);
      coords.textContent = `X: ${x} · Y: ${y}`;
      stage.style.setProperty('--px', `${((nx - 0.5) * 14).toFixed(1)}px`);
      stage.style.setProperty('--py', `${((ny - 0.5) * 14).toFixed(1)}px`);
    });
    stage.addEventListener('pointerleave', () => {
      stage.style.setProperty('--px', '0px');
      stage.style.setProperty('--py', '0px');
    });
  }

  // 7. Interactive Spotlight hover glow
  if (!reducedMotion) {
    document.querySelectorAll('.spotlight').forEach(card => {
      card.addEventListener('pointermove', e => {
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - r.left}px`);
        card.style.setProperty('--my', `${e.clientY - r.top}px`);
      });
    });
  }

  // 8. Interactive Skills Layers + Live Preview Artboard
  const layerButtons = Array.from(document.querySelectorAll('#layers .layer'));
  const layerCount = document.getElementById('layer-count');
  const resetLayers = document.getElementById('reset-layers');

  function syncLayers() {
    let visible = 0;
    layerButtons.forEach(btn => {
      const active = btn.getAttribute('aria-pressed') === 'true';
      if (active) visible++;
      const key = btn.dataset.layer;
      if (key) {
        const target = document.querySelector(`[data-preview="${key}"]`);
        if (target) target.classList.toggle('is-hidden', !active);
      }
    });
    if (layerCount) layerCount.textContent = `${visible} / ${layerButtons.length} visible`;
  }

  layerButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const current = btn.getAttribute('aria-pressed') === 'true';
      btn.setAttribute('aria-pressed', String(!current));
      syncLayers();
    });
  });

  resetLayers?.addEventListener('click', () => {
    layerButtons.forEach(btn => btn.setAttribute('aria-pressed', 'true'));
    syncLayers();
  });

  // 9. Hustle Hour browser preview tabs
  const bTabs = document.querySelectorAll('.b-tab');
  const bPanes = document.querySelectorAll('.b-pane');
  bTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.tab;
      bTabs.forEach(t => {
        const active = t === tab;
        t.classList.toggle('active', active);
        t.setAttribute('aria-selected', String(active));
      });
      bPanes.forEach(pane => {
        const match = pane.dataset.pane === target;
        pane.classList.toggle('active', match);
        pane.hidden = !match;
      });
    });
  });

  // 10. Toast & Copy Email
  const toast = document.getElementById('toast');
  let toastTimer = null;
  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 2400);
  }

  const copyBtn = document.getElementById('copy-email');
  copyBtn?.addEventListener('click', async () => {
    const email = copyBtn.dataset.email || '';
    try {
      await navigator.clipboard.writeText(email);
      showToast('Email copied to clipboard');
    } catch (_) {
      showToast(email);
    }
  });

  // 11. Contact Form (CSRF + JSON POST to api/contact.php)
  const form = document.getElementById('cf');
  const statusEl = document.getElementById('cf-status');
  const msgArea = form?.querySelector('textarea[name="message"]');
  const msgCount = document.getElementById('msg-count');
  let csrfToken = '';

  async function refreshCsrf() {
    try {
      const res = await fetch('api/csrf.php', { credentials: 'same-origin' });
      const data = await res.json();
      if (data.ok && data.token) csrfToken = data.token;
    } catch (_) {}
  }

  if (form) {
    refreshCsrf();

    msgArea?.addEventListener('input', () => {
      if (msgCount) msgCount.textContent = `${msgArea.value.length} / 2000`;
    });

    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (!statusEl) return;

      const submitBtn = form.querySelector('button[type="submit"]');
      const fd = new FormData(form);
      const payload = {
        name: String(fd.get('name') || '').trim(),
        email: String(fd.get('email') || '').trim(),
        message: String(fd.get('message') || '').trim(),
        website: String(fd.get('website') || '').trim()
      };

      statusEl.className = '';
      if (payload.name.length < 2) {
        statusEl.textContent = 'Please enter your name (at least 2 characters).';
        statusEl.classList.add('err');
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) {
        statusEl.textContent = 'Please enter a valid email address.';
        statusEl.classList.add('err');
        return;
      }
      if (payload.message.length < 10) {
        statusEl.textContent = 'Message must be at least 10 characters.';
        statusEl.classList.add('err');
        return;
      }

      if (!csrfToken) await refreshCsrf();

      if (submitBtn) submitBtn.disabled = true;
      statusEl.textContent = 'Sending...';

      try {
        const res = await fetch('api/contact.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          form.reset();
          if (msgCount) msgCount.textContent = '0 / 2000';
          statusEl.textContent = 'Message sent! Thanks for reaching out.';
          statusEl.classList.add('ok');
          showToast('Message sent successfully');
          csrfToken = '';
          refreshCsrf();
        } else {
          statusEl.textContent = data.error || 'Could not send message. Please try again.';
          statusEl.classList.add('err');
          if (res.status === 403) refreshCsrf();
        }
      } catch (_) {
        statusEl.textContent = 'Network error. Please try emailing me directly.';
        statusEl.classList.add('err');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }
})();