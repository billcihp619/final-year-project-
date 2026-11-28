(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  document.body.classList.add('motion-ready');

  const intro = document.createElement('div');
  intro.className = 'motion-intro';
  intro.setAttribute('aria-hidden', 'true');
  intro.innerHTML = '<div class="motion-intro__word">ShopWise<span>Own every cedi</span></div>';
  document.body.prepend(intro);
  window.setTimeout(() => intro.remove(), 2400);

  if (matchMedia('(pointer:fine)').matches) {
    const glow = document.createElement('div');
    glow.className = 'pointer-glow';
    document.body.appendChild(glow);
    window.addEventListener('pointermove', e => {
      glow.style.transform = `translate3d(${e.clientX}px,${e.clientY}px,0)`;
    }, { passive: true });
  }

  document.querySelectorAll('.tile, .stat, .card').forEach(card => {
    card.classList.add('motion-card');
    if (!matchMedia('(pointer:fine)').matches) return;
    card.addEventListener('pointermove', e => {
      const r = card.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - .5;
      const y = (e.clientY - r.top) / r.height - .5;
      card.style.transform = `perspective(900px) rotateX(${y * -7}deg) rotateY(${x * 7}deg) translateY(-5px)`;
    });
    card.addEventListener('pointerleave', () => { card.style.transform = ''; });
  });
})();
