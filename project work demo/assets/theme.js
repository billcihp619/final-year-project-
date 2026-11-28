(() => {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const nodes = [...document.querySelectorAll('.hero, .stats, .alerts, .tiles, .card, .list, .pills')];
  if (reduced || !('IntersectionObserver' in window)) {
    nodes.forEach(node => node.classList.add('is-visible'));
    return;
  }
  nodes.forEach((node, i) => {
    node.classList.add('reveal');
    node.style.transitionDelay = `${Math.min(i * 42, 210)}ms`;
  });
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    });
  }, { threshold: .08, rootMargin: '0px 0px -30px' });
  nodes.forEach(node => observer.observe(node));
})();
