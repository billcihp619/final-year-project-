(() => {
  const bars = document.querySelector('.bars');
  const stats = [...document.querySelectorAll('.stats .stat')];
  if (!bars || stats.length < 3) return;

  const money = text => Number((text || '').replace(/[^0-9.-]/g, '')) || 0;
  const cols = [...bars.querySelectorAll('.col')];
  const labels = cols.map(c => c.querySelector('.d')?.textContent.trim() || '');
  const sales = cols.map(c => parseFloat(c.querySelector('.b.s')?.style.height) || 0);
  const expenses = cols.map(c => parseFloat(c.querySelector('.b.x')?.style.height) || 0);
  const weeklyText = bars.closest('.card')?.querySelector('h3 .muted')?.textContent.replace(/^.*sales\s*/i, '') || 'Last 7 days';

  const values = [
    { label:'Stock', value:money(stats[0].querySelector('b')?.textContent), color:'#7c3aed' },
    { label:'Receivables', value:money(stats[1].querySelector('b')?.textContent), color:'#06b6d4' },
    { label:'Payables', value:money(stats[2].querySelector('b')?.textContent), color:'#f97316' }
  ];

  const suite = document.createElement('section');
  suite.className = 'dashboard-chart-suite';
  suite.innerHTML = `
    <article class="chart-panel chart-trend-panel">
      <div class="chart-head"><div><div class="chart-kicker">Live performance</div><h3>Sales momentum</h3><div class="chart-total">${weeklyText}</div></div><span class="chart-chip">7 day pulse</span></div>
      <div class="trend-chart" role="img" aria-label="Animated sales and expenses trend over seven days"><div class="chart-tooltip"></div></div>
      <div class="chart-labels">${labels.map(x=>`<span>${x}</span>`).join('')}</div>
      <div class="legend"><span><i style="background:#4f46e5"></i>Sales</span><span><i style="background:#f97316"></i>Expenses</span></div>
    </article>
    <article class="chart-panel chart-mix-panel">
      <div class="chart-head"><div><div class="chart-kicker">Capital mix</div><h3>Where value sits</h3></div><span class="chart-chip">Today</span></div>
      <div class="donut-wrap"><svg viewBox="0 0 120 120" aria-hidden="true"><circle class="donut-track" cx="60" cy="60" r="43"></circle><g class="donut-segments"></g></svg><div class="donut-center"><b>100%</b><span>business mix</span></div></div>
      <div class="donut-legend"></div>
    </article>`;

  const original = bars.closest('.card');
  original.parentNode.insertBefore(suite, original);

  const trend = suite.querySelector('.trend-chart');
  const w = 700, h = 220, pad = 18;
  const points = arr => arr.map((v,i) => [pad + i*((w-pad*2)/6), h-pad-(v/100)*(h-pad*2)]);
  const smoothPath = pts => pts.map((p,i) => i ? `L ${p[0]} ${p[1]}` : `M ${p[0]} ${p[1]}`).join(' ');
  const sPts = points(sales), ePts = points(expenses);
  const area = `${smoothPath(sPts)} L ${sPts.at(-1)[0]} ${h-pad} L ${sPts[0][0]} ${h-pad} Z`;
  const grid = [25,50,75].map(v=>`<line x1="${pad}" y1="${h-pad-(v/100)*(h-pad*2)}" x2="${w-pad}" y2="${h-pad-(v/100)*(h-pad*2)}"/>`).join('');
  const circles = (pts, data, color, offset) => pts.map((p,i)=>`<circle class="chart-dot" data-series="${offset?'Expenses':'Sales'}" data-value="${data[i].toFixed(1)}" cx="${p[0]}" cy="${p[1]}" r="6" fill="${color}" stroke="#fff" stroke-width="3" style="animation-delay:${2.35+i*.09+offset}s"/>`).join('');
  trend.insertAdjacentHTML('beforeend', `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="none"><defs><linearGradient id="salesArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6366f1"/><stop offset="1" stop-color="#22d3ee" stop-opacity="0"/></linearGradient><linearGradient id="salesLine" x1="0" x2="1"><stop stop-color="#22d3ee"/><stop offset=".55" stop-color="#6366f1"/><stop offset="1" stop-color="#d946ef"/></linearGradient></defs><g class="chart-grid">${grid}</g><path class="chart-area" d="${area}" fill="url(#salesArea)"/><path class="chart-line" d="${smoothPath(sPts)}" stroke="url(#salesLine)"/><path class="chart-line expense" d="${smoothPath(ePts)}" stroke="#f97316"/>${circles(sPts,sales,'#6366f1',0)}${circles(ePts,expenses,'#f97316',.18)}</svg>`);

  const tooltip = trend.querySelector('.chart-tooltip');
  trend.querySelectorAll('.chart-dot').forEach(dot => {
    dot.addEventListener('pointerenter', () => { tooltip.innerHTML = `<b>${dot.dataset.series}</b><br>${dot.dataset.value}% of weekly peak`; tooltip.classList.add('show'); tooltip.style.left=`${dot.cx.baseVal.value/w*100}%`; tooltip.style.top=`${dot.cy.baseVal.value/h*100}%`; });
    dot.addEventListener('pointerleave', () => tooltip.classList.remove('show'));
  });

  const total = values.reduce((a,b)=>a+Math.max(0,b.value),0) || 1;
  let used = 0;
  suite.querySelector('.donut-segments').innerHTML = values.map((v,i) => { const pct=Math.max(0,v.value)/total*100; const dash=Math.max(0,pct-1.6); const out=`<circle class="donut-segment" cx="60" cy="60" r="43" pathLength="100" stroke="${v.color}" stroke-dashoffset="-${used}" style="--dash:${dash};animation-delay:${2+i*.18}s"/>`; used+=pct; return out; }).join('');
  suite.querySelector('.donut-legend').innerHTML = values.map(v=>`<div><i style="background:${v.color};color:${v.color}"></i><span>${v.label}</span><b>${(Math.max(0,v.value)/total*100).toFixed(0)}%</b></div>`).join('');
})();
