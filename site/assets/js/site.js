(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
  const desktop = window.matchMedia('(min-width: 769px)');

  // CURSOR (herdado do cassiusfraga.com, só em mouse)
  const cursor = document.getElementById('cursor');
  const ring = document.getElementById('cursorRing');
  if (cursor && ring && fine.matches && !reduce.matches) {
    document.body.classList.add('has-cursor');
    let cx = innerWidth / 2, cy = innerHeight / 2, rx = cx, ry = cy;
    addEventListener('mousemove', e => {
      cx = e.clientX; cy = e.clientY;
      cursor.style.left = cx + 'px'; cursor.style.top = cy + 'px';
      cursor.style.opacity = ring.style.opacity = '1';
    });
    (function tick() {
      rx += (cx - rx) * 0.13; ry += (cy - ry) * 0.13;
      ring.style.left = rx + 'px'; ring.style.top = ry + 'px';
      requestAnimationFrame(tick);
    })();
    document.addEventListener('mouseover', e => {
      const on = !!e.target.closest('a, button');
      cursor.classList.toggle('grow', on); ring.classList.toggle('grow', on);
    });
  }

  // NAV: logo aparece na home depois do hero
  const hero = document.getElementById('hero');
  const onScroll = () => {
    // a casa do nav só aparece depois que a página começa a rolar
    document.body.classList.toggle('past', scrollY > 24);
    if (hero) document.body.classList.toggle('scrolled', hero.getBoundingClientRect().bottom < 120);
  };

  // PARALLAX leve no hero e nos cards
  const heroInner = document.querySelector('.hero-inner');
  const cards = [...document.querySelectorAll('.work-card')];
  let ticking = false;
  const clamp = (v, a, b) => Math.min(Math.max(v, a), b);
  const update = () => {
    ticking = false;
    onScroll();
    if (reduce.matches || !desktop.matches) return;
    const vh = innerHeight;
    if (hero && heroInner) {
      const p = clamp(-hero.getBoundingClientRect().top / hero.offsetHeight, 0, 1);
      heroInner.style.transform = `translate3d(0, ${p * 80}px, 0)`;
      heroInner.style.opacity = String(1 - p * 0.9);
    }
    cards.forEach(c => {
      const r = c.getBoundingClientRect();
      c.style.setProperty('--work-shift', clamp((r.top + r.height / 2 - vh / 2) * -0.06, -24, 24) + 'px');
    });
  };
  const request = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
  addEventListener('scroll', request, { passive: true });
  addEventListener('resize', request);
  update();

  // REVEAL
  const io = 'IntersectionObserver' in window
    ? new IntersectionObserver(entries => entries.forEach(en => {
        if (en.isIntersecting) { en.target.classList.add('visible'); io.unobserve(en.target); }
      }), { rootMargin: '0px 0px -10% 0px' })
    : null;
  document.querySelectorAll('.reveal').forEach(el => io ? io.observe(el) : el.classList.add('visible'));

  // FILTROS da página de projetos
  const filters = [...document.querySelectorAll('.filter')];
  filters.forEach(btn => btn.addEventListener('click', () => {
    const f = btn.dataset.filter;
    filters.forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
    cards.forEach(c => { c.hidden = f !== 'all' && c.dataset.category !== f; });
    request();
  }));
})();
