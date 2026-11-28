/* Persistent light/dark mode with system preference fallback. */
(() => {
  const root = document.documentElement;
  const key = 'shopwise-theme';
  const systemDark = () => matchMedia('(prefers-color-scheme: dark)').matches;
  const saved = localStorage.getItem(key);
  const initial = saved === 'light' || saved === 'dark' ? saved : (systemDark() ? 'dark' : 'light');
  root.dataset.theme = initial;

  const syncButton = () => {
    const button = document.querySelector('[data-theme-toggle]');
    if (!button) return;
    const dark = root.dataset.theme === 'dark';
    button.textContent = dark ? '☀' : '☾';
    button.setAttribute('aria-label', dark ? 'Use light mode' : 'Use dark mode');
    button.setAttribute('title', dark ? 'Use light mode' : 'Use dark mode');
  };

  addEventListener('DOMContentLoaded', () => {
    syncButton();
    document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      localStorage.setItem(key, root.dataset.theme);
      syncButton();
    });
  });
})();
