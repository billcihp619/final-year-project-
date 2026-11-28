/* Reliable ShopWise light/dark mode. Light is the default. */
(() => {
  'use strict';
  const root = document.documentElement;
  const key = 'shopwise-theme';
  const saved = localStorage.getItem(key);
  root.dataset.theme = saved === 'dark' ? 'dark' : 'light';

  const sync = () => {
    const dark = root.dataset.theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      button.textContent = dark ? '☀' : '☾';
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.setAttribute('aria-pressed', String(dark));
    });
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#171514' : '#fff8ef');
  };

  addEventListener('DOMContentLoaded', () => {
    sync();
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      button.addEventListener('click', event => {
        event.preventDefault();
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem(key, root.dataset.theme);
        sync();
      });
    });
  });
})();
