// Item entry for sales and purchases: add rows, compute totals, show credit fields when not fully paid.
(function () {
  const fmt = n => 'GH₵ ' + n.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  document.querySelectorAll('form[data-items]').forEach(form => {
    const body = form.querySelector('.items');
    const tpl = document.getElementById('item-row');
    const totalEl = form.querySelector('[data-total]');
    const oweEl = form.querySelector('[data-owe]');
    const paid = form.querySelector('[name=paid]');
    const creditBox = form.querySelector('.credit-box');
    let paidTouched = paid.value !== '';

    paid.addEventListener('input', () => { paidTouched = true; update(); });

    function add() {
      const r = tpl.content.firstElementChild.cloneNode(true);
      body.appendChild(r);
      bind(r);
      update();
      return r;
    }

    function bind(r) {
      const sel = r.querySelector('select');
      const q = r.querySelector('[name="qty[]"]');
      const p = r.querySelector('[name="price[]"]');
      const hint = r.querySelector('.hint');
      sel.addEventListener('change', () => {
        const o = sel.selectedOptions[0];
        p.value = o.dataset.price || '';
        hint.textContent = o.dataset.hint || '';
        if (q.max !== undefined) { if (o.dataset.stock) q.max = o.dataset.stock; else q.removeAttribute('max'); }
        update();
        q.focus();
      });
      [q, p].forEach(i => i.addEventListener('input', update));
      r.querySelector('.remove').addEventListener('click', () => {
        r.remove();
        if (!body.children.length) add();
        update();
      });
    }

    function update() {
      let t = 0;
      body.querySelectorAll('.item').forEach(r => {
        const q = parseFloat(r.querySelector('[name="qty[]"]').value) || 0;
        const p = parseFloat(r.querySelector('[name="price[]"]').value) || 0;
        const lt = Math.round(q * p * 100) / 100;
        r.querySelector('.line').textContent = fmt(lt);
        t += lt;
      });
      t = Math.round(t * 100) / 100;
      totalEl.textContent = fmt(t);
      if (!paidTouched) paid.value = t ? t.toFixed(2) : '';
      const owe = Math.round((t - (parseFloat(paid.value) || 0)) * 100) / 100;
      creditBox.hidden = !(owe > 0);
      oweEl.textContent = fmt(Math.max(owe, 0));
    }

    form.querySelector('.add-item').addEventListener('click', add);
    form.querySelector('[data-unpaid]')?.addEventListener('click', () => { paid.value = '0'; paidTouched = true; update(); });
    add();
  });

  // Confirm dangerous actions
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', ev => { if (!confirm(el.dataset.confirm)) ev.preventDefault(); });
  });

  // Live filter for lists
  document.querySelectorAll('[data-filter]').forEach(inp => {
    const target = document.querySelector(inp.dataset.filter);
    inp.addEventListener('input', () => {
      const v = inp.value.toLowerCase();
      target.querySelectorAll('[data-name]').forEach(el => { el.hidden = !el.dataset.name.includes(v); });
    });
  });
})();
