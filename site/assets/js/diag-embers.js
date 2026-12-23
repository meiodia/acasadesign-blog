// Fundo do hero: a chama do logo desenhada em meio-tom, com pontos numa grade hexagonal.
// O mouse espalha os pontos; os que ele toca esquentam (vermelho bem fraco), sobem como brasa
// e esfriam enquanto voltam para o lugar. Mesmo parado, a opacidade dos pontos tremula de leve,
// em ondas que sobem como chama (inclusive no celular). No celular, tocar no hero espalha os pontos
// como o mouse. Com "reduzir movimento", só o tremular (mais lento) continua: é opacidade, não movimento.
(() => {
  const hero = document.getElementById('diagnostico');
  const canvas = hero && hero.querySelector('.diag-dots');
  if (!canvas || !canvas.getContext) return;
  const ctx = canvas.getContext('2d');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const fine = matchMedia('(hover: hover) and (pointer: fine)');

  const REACH = 90;     // raio, em px, em que o mouse mexe nos pontos
  const FORCE = 1.1;    // empurrão para os lados, no centro do mouse
  const UPDRAFT = 1.5;  // empurrão para cima: os pontos sobem como chama, não abrem um buraco
  const SPRING = .05;   // força que puxa o ponto de volta para casa
  const DAMP = .86;     // quanto da velocidade sobra a cada quadro
  const LIFT = .26;     // empuxo para cima de um ponto quente (a brasa sobe)
  const FLICKER = .35;  // tremor lateral de um ponto quente
  const COOL = .955;    // quanto do calor sobra a cada quadro (~1,5 s para esfriar)
  const STREAK = 9;     // rastro máximo de um ponto em movimento, em px
  const EMBER_ALPHA = .5; // opacidade máxima de um ponto em brasa: sutil de propósito
  const BASE = [239, 232, 218], EMBER = [255, 61, 46];
  const WARM = [247, 147, 132]; // a chama do símbolo, já levemente quente quando parada
  const AMB_FLAME = .6;  // variação de opacidade da chama parada (±): o tremular do fogo
  const AMB_FIELD = .3;  // variação do campo de pontos em volta, mais discreta
  const AMB_FPS = 30;    // o tremular é lento: 30 quadros por segundo bastam e poupam bateria

  let dots = [], w = 0, h = 0, raf = 0, onScreen = true, ready = false;
  let pointer = { x: -1e4, y: -1e4 };

  const img = new Image();
  img.src = canvas.dataset.src;

  function build() {
    const dpr = Math.min(devicePixelRatio || 1, 2);
    w = hero.clientWidth; h = hero.clientHeight;
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const gap = w < 769 ? 11 : 13, rowH = gap * Math.sqrt(3) / 2, rMax = gap * .36;
    const cols = Math.ceil(w / gap) + 2, rows = Math.ceil(h / rowH) + 2;

    // A chama, do tamanho da grade: quase da altura do hero, centrada
    const probe = document.createElement('canvas');
    probe.width = cols; probe.height = rows;
    const pc = probe.getContext('2d', { willReadFrequently: true });
    const ratio = (img.naturalWidth || 98) / (img.naturalHeight || 108);
    const sh = rows * .92, sw = sh * ratio;
    pc.drawImage(img, (cols - sw) / 2, (rows - sh) / 2, sw, sh);
    const data = pc.getImageData(0, 0, cols, rows).data;

    dots = [];
    for (let row = 0; row < rows; row++) {
      const y = row * rowH;
      for (let col = 0; col < cols; col++) {
        const x = col * gap + (row % 2 ? gap / 2 : 0);
        const i = (row * cols + col) * 4;
        const a = data[i + 3] / 255;
        const lum = (.2126 * data[i] + .7152 * data[i + 1] + .0722 * data[i + 2]) / 255;
        const warm = a > .3 && data[i] > 200 && data[i + 1] < 120; // a chama
        const v = warm ? a : a * Math.min(1, lum * 1.6);   // o miolo escuro da chama some
        // fora do símbolo, um campo de pontos bem pequenos que some para as bordas
        const ex = (x - w / 2) / (w * .62), ey = (y - h * .48) / (h * .62);
        const fall = Math.max(0, 1 - Math.hypot(ex, ey));
        const alpha = 1.5 * (.03 + .085 * v) * (.25 + .75 * fall); // +50% de presença
        if (alpha < .015) continue;
        dots.push({ hx: x, hy: y, x, y, vx: 0, vy: 0, heat: 0, warm,
          r: rMax * (.2 + .8 * v), a: alpha, ph: Math.random() * 6.283,
          // as pontas de cima tremulam mais que a base, como numa chama
          amp: (warm ? AMB_FLAME : AMB_FIELD) * (1.25 - .5 * y / h) });
      }
    }
    ready = true;
    draw();
    wake();
  }

  let lastDraw = 0, busy = false;
  function step(now) {
    raf = 0;
    if (!onScreen) return;
    const wasBusy = busy;
    busy = false;
    for (const d of dots) {
      const dx = d.x - pointer.x, dy = d.y - pointer.y, dist = Math.hypot(dx, dy);
      if (dist < REACH && dist > .01) {
        const k = 1 - dist / REACH;
        d.vx += dx / dist * k * FORCE; d.vy += dy / dist * k * FORCE - k * UPDRAFT;
        if (k > d.heat) d.heat = k;
      }
      if (d.heat > .01) {
        d.vy -= LIFT * d.heat;
        d.vx += (Math.random() - .5) * FLICKER * d.heat;
        d.heat *= COOL;
        busy = true;
      } else d.heat = 0;
      d.vx = (d.vx + (d.hx - d.x) * SPRING) * DAMP;
      d.vy = (d.vy + (d.hy - d.y) * SPRING) * DAMP;
      d.x += d.vx; d.y += d.vy;
      if (Math.abs(d.vx) + Math.abs(d.vy) > .02 || Math.abs(d.hx - d.x) + Math.abs(d.hy - d.y) > .05) busy = true;
      else { d.x = d.hx; d.y = d.hy; d.vx = d.vy = 0; }
    }
    // com o mouse mexendo, desenha todo quadro; só tremulando, a 30 fps
    if (busy || wasBusy || now - lastDraw >= 1000 / AMB_FPS - 2) { draw(now); lastDraw = now; }
    if (busy || ambient) raf = requestAnimationFrame(step);
  }

  const rgba = (c, a) => `rgba(${c[0]},${c[1]},${c[2]},${a})`;
  const mix = (a, b, t) => [0, 1, 2].map(i => Math.round(a[i] + (b[i] - a[i]) * t));

  // Tremular do fogo: ondas suaves que sobem (o y entra com sinal positivo e o tempo empurra para cima),
  // dobradas por uma onda lateral lenta e um pulso próprio de cada ponto.
  function flick(d, t) {
    const n = Math.sin(d.hy * .03 + t * 2.1 + Math.sin(d.hx * .018 + t * .6) * 1.8) * .55
            + Math.sin(d.hx * .045 - d.hy * .02 + t * 1.4) * .25
            + Math.sin(t * 2.7 + d.ph) * .2;
    return 1 + d.amp * n;
  }

  function draw(now) {
    ctx.clearRect(0, 0, w, h);
    const t = (now || performance.now()) / 1000 * speed;
    // Pontos frios e parados: em lotes por cor e opacidade (em degraus de 0,25%), para desenhar rápido
    const cold = new Map(), hot = new Map();
    for (const d of dots) {
      if (d.heat > .02 || Math.abs(d.vx) + Math.abs(d.vy) > .5) continue;
      const lvl = Math.round(d.a * (ambient ? flick(d, t) : 1) * 400);
      if (lvl < 1) continue;
      const m = d.warm ? hot : cold;
      let list = m.get(lvl);
      if (!list) m.set(lvl, list = []);
      list.push(d);
    }
    for (const [m, color] of [[cold, BASE], [hot, WARM]]) {
      for (const [lvl, list] of m) {
        ctx.beginPath();
        for (const d of list) { ctx.moveTo(d.x + d.r, d.y); ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2); }
        ctx.fillStyle = rgba(color, lvl / 400); ctx.fill();
      }
    }
    // Pontos quentes ou em movimento: um a um, com cor de brasa e um rastro curto
    ctx.lineCap = 'round';
    for (const d of dots) {
      const speed = Math.abs(d.vx) + Math.abs(d.vy);
      if (d.heat <= .02 && speed <= .5) continue;
      const t = Math.min(1, d.heat * 1.3);
      const c = mix(d.warm ? WARM : BASE, EMBER, t);
      const a = d.a + (EMBER_ALPHA - d.a) * t;
      const r = d.r * (1 + .3 * t);
      if (speed > .5) {
        const k = Math.min(2, STREAK / speed);
        ctx.strokeStyle = rgba(c, a.toFixed(3)); ctx.lineWidth = r * 1.7;
        ctx.beginPath(); ctx.moveTo(d.x, d.y); ctx.lineTo(d.x - d.vx * k, d.y - d.vy * k); ctx.stroke();
      } else {
        ctx.fillStyle = rgba(c, a.toFixed(3));
        ctx.beginPath(); ctx.arc(d.x, d.y, r, 0, Math.PI * 2); ctx.fill();
      }
    }
  }

  // tremular ligado sempre, exceto com "reduzir movimento"
  const ambient = true;
  let speed = reduce.matches ? .5 : 1;
  reduce.addEventListener && reduce.addEventListener('change', () => { speed = reduce.matches ? .5 : 1; });
  const wake = () => { if (!raf && ready && onScreen) raf = requestAnimationFrame(step); };

  const at = e => { const b = hero.getBoundingClientRect(); pointer = { x: e.clientX - b.left, y: e.clientY - b.top }; wake(); };
  const away = () => { pointer = { x: -1e4, y: -1e4 }; wake(); };
  if (!reduce.matches) {
    // mouse: segue o cursor
    hero.addEventListener('pointermove', e => { if (e.pointerType === 'mouse') at(e); });
    hero.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse') away(); });
    // toque: o dedo espalha os pontos onde encosta e enquanto arrasta; ao soltar, eles voltam.
    // Não bloqueia a rolagem da página.
    let lift;
    const touch = e => { if (e.pointerType === 'mouse') return; clearTimeout(lift); at(e); };
    const release = e => { if (e.pointerType === 'mouse') return; clearTimeout(lift); lift = setTimeout(away, 180); };
    hero.addEventListener('pointerdown', touch);
    hero.addEventListener('pointermove', touch);
    hero.addEventListener('pointerup', release);
    hero.addEventListener('pointercancel', release);
    // na rolagem o navegador cancela o ponteiro: touchmove continua dando a posição do dedo
    hero.addEventListener('touchmove', e => { const t = e.touches[0]; if (t) { clearTimeout(lift); at(t); lift = setTimeout(away, 180); } }, { passive: true });
  }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => { onScreen = en.isIntersecting; if (onScreen) wake(); }).observe(hero);
  }

  let timer, lastW = 0;
  addEventListener('resize', () => {
    clearTimeout(timer);
    // no celular a barra do navegador muda a altura ao rolar: só refaz se a largura mudar
    timer = setTimeout(() => { if (hero.clientWidth !== lastW || fine.matches) { lastW = hero.clientWidth; build(); } }, 150);
  });
  const start = () => { lastW = hero.clientWidth; build(); canvas.classList.add('on'); };
  img.complete && img.naturalWidth ? start() : img.addEventListener('load', start);
})();