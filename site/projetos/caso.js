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
