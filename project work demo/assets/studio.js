/* ShopWise Studio interactions: responsive navigation, progressive reveals and form polish. */
(() => {
  const body = document.body;
  const menu = document.querySelector('[data-menu-toggle]');
  const scrim = document.querySelector('[data-sidebar-scrim]');
  const closeSidebar = () => body.classList.remove('sidebar-open');
  menu?.addEventListener('click', () => body.classList.toggle('sidebar-open'));
  scrim?.addEventListener('click', closeSidebar);
  addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
  document.querySelectorAll('.side-nav a').forEach(a => a.addEventListener('click', closeSidebar));

  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const targets = document.querySelectorAll('.hero,.stats,.tiles,.card,.list,.alerts,.dashboard-chart-suite');
  if (reduce || !('IntersectionObserver' in window)) {
    targets.forEach(el => el.classList.add('is-visible'));
  } else {
    targets.forEach(el => el.classList.add('reveal-studio'));
    const io = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      io.unobserve(entry.target);
    }), { threshold:.08, rootMargin:'0px 0px -24px' });
    targets.forEach(el => io.observe(el));
  }

  document.querySelectorAll('input[type="number"]').forEach(input => {
    input.addEventListener('wheel', () => input.blur(), { passive:true });
  });
})();
