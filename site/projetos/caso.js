(() => {
  const d = document.documentElement, b = document.body;
  // Usa a mesma preferência de idioma da home, quando ela existir no navegador.
  let key = 'lang', val = null;
  try { for (const k of Object.keys(localStorage)) if (/lang|idioma|locale/i.test(k)) { key = k; val = localStorage.getItem(k); } } catch (e) {}
  const q = new URLSearchParams(location.search).get('lang');
  const set = (en, save) => {
    d.lang = en ? 'en' : 'pt-BR';
    document.title = en ? b.dataset.en : b.dataset.pt;
    document.querySelectorAll('img[data-en],video[data-en]').forEach(m => {
      const a = m.tagName === 'IMG' ? 'alt' : 'aria-label';
      m.dataset.pt = m.dataset.pt || m.getAttribute(a);
      m.setAttribute(a, en ? m.dataset.en : m.dataset.pt);
    });
    if (save) try { localStorage.setItem(key, en ? 'en' : 'pt'); } catch (e) {}
  };
  if (/^en/i.test(q || val || '')) set(true);
  document.getElementById('lang').addEventListener('click', () => set(d.lang !== 'en', true));
  const rv = document.querySelectorAll('.rv');
  if (!('IntersectionObserver' in window)) return rv.forEach(x => x.classList.add('on'));
  const io = new IntersectionObserver(es => es.forEach(x => { if (x.isIntersecting) { x.target.classList.add('on'); io.unobserve(x.target); } }), { rootMargin: '0px 0px -8% 0px' });
  rv.forEach(x => io.observe(x));
})();

// VÍDEOS: tocam sozinhos quando aparecem. Se o aparelho bloquear (Modo Pouca Energia,
// economia de dados, navegador dentro de app), entra a versão em imagem animada (-anim.webp).
(() => {
  const troca = v => {
    if (v.dataset.trocado) return;
    v.dataset.trocado = '1';
    const i = new Image();
    i.alt = v.getAttribute('aria-label') || '';
    if (v.dataset.en) i.dataset.en = v.dataset.en;
    if (v.dataset.pt) i.dataset.pt = v.dataset.pt;
    i.width = v.width; i.height = v.height;
    i.style.cssText = 'display:block;width:100%;height:auto';
    i.onload = () => { v.pause(); v.replaceWith(i); };
    i.onerror = () => { v.controls = true; };
    i.src = v.getAttribute('src').replace('.mp4', '-anim.webp');
  };
  const toca = v => {
    v.muted = v.defaultMuted = true;
    const p = v.play();
    if (p) p.catch(e => { if (e.name === 'NotAllowedError') troca(v); });
  };
  const vs = [...document.querySelectorAll('video[autoplay]')];
  if (!('IntersectionObserver' in window)) return vs.forEach(toca);
  const o = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) toca(e.target); else e.target.pause();
  }), { threshold: 0.15 });
  vs.forEach(v => o.observe(v));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) vs.forEach(v => { const r = v.getBoundingClientRect(); if (v.isConnected && r.bottom > 0 && r.top < innerHeight) toca(v); });
  });
})();
