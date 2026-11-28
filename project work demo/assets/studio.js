/* ShopWise Studio interactions: navigation, reveals, form polish and contrast-safe overrides. */
(() => {
  'use strict';

  // This layer loads after every stylesheet and fixes conflicts between the older theme files.
  const contrastFix = document.createElement('style');
  contrastFix.id = 'shopwise-contrast-fix';
  contrastFix.textContent = `
    .desktop-sidebar{color:#211b18!important;background:rgba(255,253,249,.97)!important}
    .side-brand b{color:#211b18!important}
    .side-brand small,.side-foot{color:#806f66!important}
    .side-nav a{color:#8a817d!important}
    .side-nav a:hover,.side-nav a.on{color:#fff!important}

    .auth .card{color:#211b18!important;background:rgba(255,253,249,.96)!important}
    .auth .form label,.auth fieldset legend{color:#493b34!important}
    .auth .hint{color:#806f66!important}
    .auth .form input,.auth .form select,.auth .form textarea{
      color:#211b18!important;background:#fff!important;border-color:rgba(60,40,30,.18)!important;
    }
    .auth .form input::placeholder,.auth .form textarea::placeholder{color:#aaa09a!important;opacity:1}
    .phone-field{display:flex!important;align-items:stretch!important;overflow:hidden!important;background:#fff!important;border:1.5px solid rgba(60,40,30,.18)!important;border-radius:13px!important}
    .phone-field span{display:flex!important;align-items:center!important;padding:0 14px!important;background:#fff0e8!important;color:#d83d32!important;font-weight:850!important;border-right:1px solid rgba(60,40,30,.12)!important}
    .phone-field input{margin:0!important;border:0!important;border-radius:0!important;box-shadow:none!important;min-width:0!important}
    .auth .btn.primary{color:#fff!important}

    .stat,.tile,.list,.card{color:#211b18!important}
    .stat b,.tile,.tile span,.li,.li b,.card h2,.card h3{color:#211b18!important}
    .stat span,.stat small,.li small{color:#806f66!important}
    .tile .ic{color:#00a896!important}
    .alert.info,.alert.info b{color:#007f73!important}
    .topbar,.tb-title h1{color:#211b18!important}
    .tb-title small{color:#806f66!important}

    [data-theme="dark"] .auth .card,[data-theme="dark"] .stat,[data-theme="dark"] .tile,[data-theme="dark"] .list{
      color:#211b18!important;background:rgba(255,253,249,.96)!important;
    }
    [data-theme="dark"] .auth .form label,[data-theme="dark"] .auth fieldset legend,[data-theme="dark"] .stat b,[data-theme="dark"] .tile{
      color:#211b18!important;
    }
  `;
  document.head.appendChild(contrastFix);

  const body = document.body;
  const menu = document.querySelector('[data-menu-toggle]');
  const scrim = document.querySelector('[data-sidebar-scrim]');
  const closeSidebar = () => body.classList.remove('sidebar-open');
  menu?.addEventListener('click', () => body.classList.toggle('sidebar-open'));
  scrim?.addEventListener('click', closeSidebar);
  addEventListener('keydown', event => { if (event.key === 'Escape') closeSidebar(); });
  document.querySelectorAll('.side-nav a').forEach(link => link.addEventListener('click', closeSidebar));

  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const targets = document.querySelectorAll('.hero,.stats,.tiles,.card,.list,.alerts,.dashboard-chart-suite');
  if (reduce || !('IntersectionObserver' in window)) {
    targets.forEach(element => element.classList.add('is-visible'));
  } else {
    targets.forEach(element => element.classList.add('reveal-studio'));
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    }), { threshold:.08, rootMargin:'0px 0px -24px' });
    targets.forEach(element => observer.observe(element));
  }

  document.querySelectorAll('input[type="number"]').forEach(input => {
    input.addEventListener('wheel', () => input.blur(), { passive:true });
  });
})();
