// ShopWise interactions: transaction rows, totals, filters, motion and navigation.
(() => {
  'use strict';
  const money = n => 'GH₵ ' + Number(n || 0).toLocaleString('en-GH', {minimumFractionDigits:2,maximumFractionDigits:2});
  const $ = (s, root=document) => root.querySelector(s);
  const $$ = (s, root=document) => [...root.querySelectorAll(s)];

  // Dynamic sale and purchase item entry.
  $$('form[data-items]').forEach(form => {
    const body = $('.items', form), tpl = $('#item-row');
    const totalEl = $('[data-total]', form), oweEl = $('[data-owe]', form);
    const paid = $('[name=paid]', form), creditBox = $('.credit-box', form);
    if (!body || !tpl || !totalEl || !paid || !creditBox) return;
    let paidTouched = paid.value !== '';
    paid.addEventListener('input', () => { paidTouched = true; update(); });

    function add(){
      const row = tpl.content.firstElementChild.cloneNode(true);
      body.appendChild(row); bind(row); update();
      row.animate([{opacity:0,transform:'translateY(16px) scale(.98)'},{opacity:1,transform:'none'}],{duration:320,easing:'cubic-bezier(.2,.8,.2,1)'});
      return row;
    }
    function bind(row){
      const select=$('select',row), qty=$('[name="qty[]"]',row), price=$('[name="price[]"]',row), hint=$('.hint',row), remove=$('.remove',row);
      if(!select||!qty||!price) return;
      select.addEventListener('change',()=>{
        const option=select.selectedOptions[0];
        price.value=option?.dataset.price||'';
        if(hint) hint.textContent=option?.dataset.hint||'';
        if(option?.dataset.stock) qty.max=option.dataset.stock; else qty.removeAttribute('max');
        update(); qty.focus();
      });
      [qty,price].forEach(input=>input.addEventListener('input',update));
      remove?.addEventListener('click',()=>{
        row.animate([{opacity:1,transform:'none'},{opacity:0,transform:'translateX(20px) scale(.96)'}],{duration:180}).finished.then(()=>{row.remove();if(!body.children.length)add();update();});
      });
    }
    function update(){
      let total=0;
      $$('.item',body).forEach(row=>{
        const qty=parseFloat($('[name="qty[]"]',row)?.value)||0;
        const price=parseFloat($('[name="price[]"]',row)?.value)||0;
        const line=Math.round(qty*price*100)/100;
        const lineEl=$('.line',row); if(lineEl) lineEl.textContent=money(line);
        total+=line;
      });
      total=Math.round(total*100)/100; totalEl.textContent=money(total);
      if(!paidTouched) paid.value=total?total.toFixed(2):'';
      const owing=Math.round((total-(parseFloat(paid.value)||0))*100)/100;
      creditBox.hidden=!(owing>0); if(oweEl) oweEl.textContent=money(Math.max(owing,0));
    }
    $('.add-item',form)?.addEventListener('click',add);
    $('[data-unpaid]',form)?.addEventListener('click',()=>{paid.value='0';paidTouched=true;update();});
    if(!body.children.length) add(); else $$('.item',body).forEach(bind);
  });

  // Confirm destructive actions.
  $$('[data-confirm]').forEach(el=>el.addEventListener('click',event=>{if(!confirm(el.dataset.confirm))event.preventDefault();}));

  // Responsive live list filtering.
  $$('[data-filter]').forEach(input=>{
    const target=$(input.dataset.filter); if(!target)return;
    input.addEventListener('input',()=>{
      const value=input.value.trim().toLowerCase(); let shown=0;
      $$('[data-name]',target).forEach(el=>{const match=(el.dataset.name||'').toLowerCase().includes(value);el.hidden=!match;if(match)shown++;});
      input.setAttribute('aria-label',`${shown} matching results`);
    });
  });

  // Reveal content as it enters the viewport.
  const revealTargets=$$('.hero,.stat,.tile,.card,.alert,.list');
  if(!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window){
    revealTargets.forEach((el,index)=>{el.classList.add('reveal');el.style.transitionDelay=`${Math.min(index%8,6)*45}ms`;});
    const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('in');observer.unobserve(entry.target);}}),{threshold:.08,rootMargin:'0px 0px -24px'});
    revealTargets.forEach(el=>observer.observe(el));
  } else revealTargets.forEach(el=>el.classList.add('in'));

  // Number count-up for dashboard values while preserving GH₵ formatting.
  $$('.hero .big,.stat b').forEach(el=>{
    const original=el.textContent.trim();
    const raw=original.replace(/[^0-9.-]/g,''); const end=parseFloat(raw);
    if(!Number.isFinite(end)||end===0||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
    const prefix=original.includes('GH₵')?'GH₵ ':''; const start=performance.now();
    const tick=now=>{const p=Math.min((now-start)/900,1),e=1-Math.pow(1-p,3);el.textContent=prefix+(end*e).toLocaleString('en-GH',{minimumFractionDigits:2,maximumFractionDigits:2});if(p<1)requestAnimationFrame(tick);else el.textContent=original;};
    requestAnimationFrame(tick);
  });

  // Tiny pointer parallax on the hero for a more visual dashboard.
  const hero=$('.hero');
  if(hero && matchMedia('(pointer:fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches){
    hero.addEventListener('pointermove',e=>{const r=hero.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;hero.style.transform=`perspective(900px) rotateX(${-y*2.2}deg) rotateY(${x*2.2}deg)`;});
    hero.addEventListener('pointerleave',()=>hero.style.transform='');
  }

  // Close the mobile sidebar after navigation and on Escape.
  const sidebar=$('#app-sidebar');
  $$('.side-nav a').forEach(link=>link.addEventListener('click',()=>sidebar?.classList.remove('open')));
  document.addEventListener('keydown',e=>{if(e.key==='Escape')sidebar?.classList.remove('open');});
})();