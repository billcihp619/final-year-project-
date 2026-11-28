/* ShopWise navigation, accessible reveals, forms and interactive 3D surfaces. */
(() => {
  'use strict';
  const body = document.body;
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = matchMedia('(pointer: fine)').matches;

  const menu = document.querySelector('[data-menu-toggle]');
  const scrim = document.querySelector('[data-sidebar-scrim]');
  const closeSidebar = () => body.classList.remove('sidebar-open');
  menu?.addEventListener('click', () => body.classList.toggle('sidebar-open'));
  scrim?.addEventListener('click', closeSidebar);
  addEventListener('keydown', event => { if (event.key === 'Escape') closeSidebar(); });
  document.querySelectorAll('.side-nav a').forEach(link => link.addEventListener('click', closeSidebar));

  const targets = document.querySelectorAll('.hero,.stats,.tiles,.card,.list,.alerts,.dashboard-chart-suite');
  targets.forEach(element => element.classList.remove('reveal','in'));
  if (reduceMotion || !('IntersectionObserver' in window)) {
    targets.forEach(element => element.classList.add('is-visible'));
  } else {
    targets.forEach(element => element.classList.add('reveal-studio'));
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    }), {threshold:.08,rootMargin:'0px 0px -24px'});
    targets.forEach(element => observer.observe(element));
  }

  if (!reduceMotion && finePointer) {
    document.querySelectorAll('.hero,.stat,.tile,.chart-panel').forEach(element => {
      element.classList.add('sw3d');
      if (getComputedStyle(element).position === 'static') element.style.position = 'relative';
      const glow = document.createElement('span');
      glow.className = 'sw-glow';
      glow.setAttribute('aria-hidden','true');
      element.appendChild(glow);
      element.addEventListener('pointermove', event => {
        const box = element.getBoundingClientRect();
        const x = (event.clientX-box.left)/box.width;
        const y = (event.clientY-box.top)/box.height;
        element.style.setProperty('--x',`${x*100}%`);
        element.style.setProperty('--y',`${y*100}%`);
        element.style.transform = `perspective(1000px) rotateX(${(.5-y)*5}deg) rotateY(${(x-.5)*5}deg) translateY(-3px)`;
      });
      element.addEventListener('pointerleave', () => { element.style.transform = ''; });
    });
  }

  document.querySelectorAll('input[type="number"]').forEach(input => input.addEventListener('wheel', () => input.blur(), {passive:true}));
  document.querySelectorAll('input[name="phone_local"]').forEach(input => input.addEventListener('input', () => {
    input.value = input.value.replace(/\D/g,'').slice(0,9);
    input.setCustomValidity(input.value.length === 9 ? '' : 'Enter exactly 9 digits after +233.');
  }));
  document.querySelectorAll('.scroll-x').forEach(scroller => {
    scroller.tabIndex = 0;
    scroller.setAttribute('aria-label',scroller.getAttribute('aria-label') || 'Scrollable data table');
  });
})();
