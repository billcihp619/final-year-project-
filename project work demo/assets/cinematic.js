(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hero = document.querySelector('.hero');
  if (!hero || reduce) return;

  let frame = 0;
  hero.addEventListener('pointermove', event => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
      const box = hero.getBoundingClientRect();
      const x = ((event.clientX - box.left) / box.width) * 100;
      const y = ((event.clientY - box.top) / box.height) * 100;
      hero.style.setProperty('--mx', `${x}%`);
      hero.style.setProperty('--my', `${y}%`);
      const rx = ((y / 100) - .5) * -2.2;
      const ry = ((x / 100) - .5) * 2.2;
      hero.style.transform = `perspective(1000px) rotateX(${rx}deg) rotateY(${ry}deg)`;
    });
  });

  hero.addEventListener('pointerleave', () => {
    hero.style.transform = '';
    hero.style.setProperty('--mx', '78%');
    hero.style.setProperty('--my', '22%');
  });
})();
