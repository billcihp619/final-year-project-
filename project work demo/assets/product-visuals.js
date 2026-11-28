/* Unit-card selection and live product preview. */
(() => {
  const picker = document.querySelector('[data-unit-picker]');
  if (!picker) return;
  const customWrap = document.querySelector('[data-custom-unit-wrap]');
  const customInput = customWrap?.querySelector('input');
  const preview = document.querySelector('[data-unit-preview]');
  const glyphs = {pcs:'◫',bag:'🛍️',box:'📦',crate:'🧺',bottle:'🧴',carton:'🥛',kg:'⚖️',litre:'💧',pack:'🧩',roll:'🧻',custom:'🏷️'};
  const sync = () => {
    const selected = picker.querySelector('input:checked')?.value || 'pcs';
    customWrap?.classList.toggle('show', selected === 'custom');
    if (customInput) customInput.required = selected === 'custom';
    if (preview) preview.textContent = glyphs[selected] || glyphs.custom;
  };
  picker.addEventListener('change', sync);
  sync();
})();
