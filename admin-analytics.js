// ============================================
// ONYX GYM — Admin Analytics v3
// Dropdown nav · clean number fonts · spacious
// ============================================

const PROFIT_RATE = 0.30;

Chart.defaults.color       = 'rgba(255,255,255,0.42)';
Chart.defaults.borderColor = 'rgba(255,255,255,0.07)';
Chart.defaults.font.family = '"Inter", ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size   = 11;

const ACCENT = '#ccff00', BLUE = '#88aaff', GREEN = '#00cc66',
      RED = '#ff5555', PURPLE = '#bb88ff', ORANGE = '#ffaa44',
      TEAL = '#44ddcc', PINK = '#ff88cc';

const STATUS_COLORS = {
  PENDING:'#ffcc00', PROCESSING:'#88aaff', SHIPPED:'#bb88ff',
  DELIVERED:'#00cc66', CANCELLED:'#ff5555'
};

// ── Chart registry ─────────────────────────────
const CI = {};
const kill = id => { if (CI[id]) { CI[id].destroy(); delete CI[id]; } };

// ── State ──────────────────────────────────────
let activePeriod = 30, activeView = 'overview';
let allOrdersCache = [], allProductsCache = [];

// ── Helpers ────────────────────────────────────
const money = n => '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 });
const rev   = o => Number(o.totalAmount) || 0;
const prof  = o => rev(o) * PROFIT_RATE;
const set   = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

function getStartDate(period) {
  if (period === 'all') return null;
  const d = new Date(); d.setDate(d.getDate() - Number(period)); d.setHours(0,0,0,0); return d;
}
function filterByPeriod(orders, period) {
  if (period === 'all') return orders;
  const s = getStartDate(period);
  return orders.filter(o => new Date(o.createdAt) >= s);
}
function toDateKey(s) { return s ? s.slice(0,10) : 'unknown'; }
function dateRange(orders, period) {
  if (!orders.length) return [];
  const start = period === 'all'
    ? new Date(Math.min(...orders.map(o => +new Date(o.createdAt))))
    : getStartDate(period);
  const end = new Date(), days = [], cur = new Date(start);
  cur.setHours(0,0,0,0);
  while (cur <= end) { days.push(cur.toISOString().slice(0,10)); cur.setDate(cur.getDate()+1); }
  return days;
}
function dateLabel(d) {
  return new Date(d+'T00:00:00').toLocaleDateString('en-PH',{month:'short',day:'numeric'});
}
function mkGrad(ctx, h, c1, c2) {
  const g = ctx.createLinearGradient(0,0,0,h);
  g.addColorStop(0, c1); g.addColorStop(1, c2); return g;
}

// ── KPIs ───────────────────────────────────────
function computeKPIs(orders) {
  const del = orders.filter(o => o.status === 'DELIVERED');
  const can = orders.filter(o => o.status === 'CANCELLED');
  const tr  = orders.reduce((s,o) => s + rev(o), 0);
  const aov = orders.length ? tr / orders.length : 0;
  const pct = (n,d) => d ? ((n/d)*100).toFixed(1)+'%' : '—';
  set('kpi-revenue',       money(tr));
  set('kpi-revenue-sub',   `across ${orders.length} order${orders.length!==1?'s':''}`);
  set('kpi-profit',        money(tr * PROFIT_RATE));
  set('kpi-profit-sub',    '30% margin on all items');
  set('kpi-orders',        orders.length);
  set('kpi-orders-sub',    'in selected period');
  set('kpi-aov',           money(aov));
  set('kpi-aov-sub',       'average per transaction');
  set('kpi-delivered',     del.length);
  set('kpi-delivered-sub', pct(del.length, orders.length) + ' completion rate');
  set('kpi-cancelled',     can.length);
  set('kpi-cancelled-sub', pct(can.length, orders.length) + ' cancellation rate');
}

// ── Chart builders ─────────────────────────────
function buildLine(cid, key, orders, period) {
  kill(key);
  const days = dateRange(orders, period);
  const rbd = {}, pbd = {};
  days.forEach(d => { rbd[d]=0; pbd[d]=0; });
  orders.forEach(o => { const k=toDateKey(o.createdAt); if(k in rbd){rbd[k]+=rev(o);pbd[k]+=prof(o);} });
  const ctx = document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  const g1 = mkGrad(ctx, 360, 'rgba(204,255,0,0.2)',  'rgba(204,255,0,0)');
  const g2 = mkGrad(ctx, 360, 'rgba(136,170,255,0.15)','rgba(136,170,255,0)');
  CI[key] = new Chart(ctx, {
    type:'line',
    data:{ labels:days.map(dateLabel), datasets:[
      {label:'Revenue',      data:days.map(d=>rbd[d]), borderColor:ACCENT, backgroundColor:g1, borderWidth:2.5, pointRadius:days.length>30?0:3, tension:0.4, fill:true},
      {label:'Profit (30%)', data:days.map(d=>pbd[d]), borderColor:BLUE,   backgroundColor:g2, borderWidth:2,   pointRadius:days.length>30?0:3, tension:0.4, fill:true}
    ]},
    options:{
      responsive:true, maintainAspectRatio:false,
      interaction:{mode:'index',intersect:false},
      plugins:{legend:{position:'top',align:'end'},tooltip:{callbacks:{label:c=>` ${c.dataset.label}: ${money(c.parsed.y)}`}}},
      scales:{
        x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{maxTicksLimit:10}},
        y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{callback:v=>'₱'+Number(v).toLocaleString('en-PH',{notation:'compact'})}}
      }
    }
  });
}

function buildDoughnut(cid, key, orders) {
  kill(key);
  const sts = ['PENDING','PROCESSING','SHIPPED','DELIVERED','CANCELLED'];
  const ctx = document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  CI[key] = new Chart(ctx, {
    type:'doughnut',
    data:{labels:sts,datasets:[{data:sts.map(s=>orders.filter(o=>o.status===s).length),backgroundColor:sts.map(s=>STATUS_COLORS[s]+'99'),borderColor:sts.map(s=>STATUS_COLORS[s]),borderWidth:2,hoverBorderWidth:3,hoverOffset:6}]},
    options:{responsive:true,maintainAspectRatio:false,cutout:'65%',
      plugins:{legend:{position:'right',labels:{boxWidth:12,padding:14,font:{size:11}}},tooltip:{callbacks:{label:c=>` ${c.label}: ${c.parsed} orders`}}}}
  });
}

function buildPie(cid, key, orders, products) {
  kill(key);
  const catMap = Object.fromEntries(products.map(p=>[p.id,p.category||'Uncategorized']));
  const CR = {};
  orders.forEach(o => {
    const items = o.items||o.orderItems||[];
    if(items.length) items.forEach(item=>{const c=catMap[item.productId]||item.product?.category||'Uncategorized';CR[c]=(CR[c]||0)+Number(item.price)*Number(item.quantity);});
    else CR['General']=(CR['General']||0)+rev(o);
  });
  const cats=Object.keys(CR), vals=cats.map(c=>CR[c]);
  const pal=[ACCENT,BLUE,GREEN,ORANGE,PURPLE,TEAL,PINK,RED];
  const ctx=document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  CI[key] = new Chart(ctx,{
    type:'pie',
    data:{labels:cats,datasets:[{data:vals,backgroundColor:pal.slice(0,cats.length).map(c=>c+'cc'),borderColor:pal.slice(0,cats.length),borderWidth:2,hoverOffset:8}]},
    options:{responsive:true,maintainAspectRatio:false,
      plugins:{legend:{position:'right',labels:{boxWidth:12,padding:10,font:{size:11}}},tooltip:{callbacks:{label:c=>` ${c.label}: ${money(c.parsed)}`}}}}
  });
}

function buildOrdersBar(cid, key, orders, period) {
  kill(key);
  const days=dateRange(orders,period); const cbd={};
  days.forEach(d=>cbd[d]=0);
  orders.forEach(o=>{const k=toDateKey(o.createdAt);if(k in cbd)cbd[k]++;});
  const ctx=document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  CI[key]=new Chart(ctx,{
    type:'bar',
    data:{labels:days.map(dateLabel),datasets:[{label:'Orders',data:days.map(d=>cbd[d]),backgroundColor:PURPLE+'aa',borderColor:PURPLE,borderWidth:1,borderRadius:5}]},
    options:{responsive:true,maintainAspectRatio:false,
      plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>` ${c.parsed.y} order${c.parsed.y!==1?'s':''}`}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{maxTicksLimit:14}},y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{stepSize:1}}}}
  });
}

function buildProductsBar(cid, key, orders) {
  kill(key);
  const PR={},PP={};
  orders.forEach(o=>{
    const items=o.items||o.orderItems||[];
    if(items.length) items.forEach(item=>{const n=item.productName||item.product?.name||`Product #${item.productId}`;const r=Number(item.price)*Number(item.quantity);PR[n]=(PR[n]||0)+r;PP[n]=(PP[n]||0)+r*PROFIT_RATE;});
    else{PR[`Order #${o.id}`]=(PR[`Order #${o.id}`]||0)+rev(o);PP[`Order #${o.id}`]=(PP[`Order #${o.id}`]||0)+prof(o);}
  });
  const sorted=Object.entries(PR).sort((a,b)=>b[1]-a[1]).slice(0,8);
  const labels=sorted.map(([n])=>n.length>24?n.slice(0,22)+'…':n);
  const ctx=document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  CI[key]=new Chart(ctx,{
    type:'bar',
    data:{labels,datasets:[
      {label:'Revenue',      data:sorted.map(([,v])=>v),       backgroundColor:ACCENT+'bb',borderColor:ACCENT,borderWidth:1,borderRadius:5},
      {label:'Profit (30%)',data:sorted.map(([n])=>PP[n]||0),backgroundColor:BLUE+'bb',  borderColor:BLUE,  borderWidth:1,borderRadius:5}
    ]},
    options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,
      plugins:{legend:{position:'top',align:'end'},tooltip:{callbacks:{label:c=>` ${c.dataset.label}: ${money(c.parsed.x)}`}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{callback:v=>'₱'+Number(v).toLocaleString('en-PH',{notation:'compact'})}},y:{grid:{display:false}}}}
  });
}

function buildArea(cid, key, orders, period) {
  kill(key);
  const days=dateRange(orders,period); const pbd={};
  days.forEach(d=>pbd[d]=0);
  orders.forEach(o=>{const k=toDateKey(o.createdAt);if(k in pbd)pbd[k]+=prof(o);});
  let run=0; const cum=days.map(d=>{run+=pbd[d];return run;});
  const ctx=document.getElementById(cid)?.getContext('2d'); if(!ctx) return;
  const g=mkGrad(ctx,380,GREEN+'55',GREEN+'00');
  CI[key]=new Chart(ctx,{
    type:'line',
    data:{labels:days.map(dateLabel),datasets:[{label:'Cumulative Profit',data:cum,borderColor:GREEN,backgroundColor:g,borderWidth:2.5,pointRadius:days.length>30?0:3,tension:0.35,fill:true}]},
    options:{responsive:true,maintainAspectRatio:false,
      plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>` Profit: ${money(c.parsed.y)}`}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{maxTicksLimit:10}},y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{callback:v=>'₱'+Number(v).toLocaleString('en-PH',{notation:'compact'})}}}}
  });
}

function buildRadar(cid, key, orders) {
  kill(key);
  const CD={};
  orders.forEach(o=>{
    const n=o.user?.fullName||`Customer #${o.userId||o.user?.id||'?'}`;
    if(!CD[n])CD[n]={revenue:0,profit:0,orders:0};
    CD[n].revenue+=rev(o);CD[n].profit+=prof(o);CD[n].orders++;
  });
  const top6=Object.entries(CD).sort((a,b)=>b[1].revenue-a[1].revenue).slice(0,6);
  const el=document.getElementById(cid); if(!el) return;
  if(!top6.length){el.parentElement.innerHTML='<p style="text-align:center;color:var(--text-muted);font-size:0.8rem;padding-top:120px">No customer data in this period.</p>';return;}
  const mR=Math.max(...top6.map(([,d])=>d.revenue),1);
  const mP=Math.max(...top6.map(([,d])=>d.profit),1);
  const mO=Math.max(...top6.map(([,d])=>d.orders),1);
  const pal=[ACCENT,BLUE,GREEN,ORANGE,PURPLE,TEAL];
  const ctx=el.getContext('2d');
  CI[key]=new Chart(ctx,{
    type:'radar',
    data:{labels:['Revenue','Profit','Order Count'],datasets:top6.map(([name,d],i)=>({
      label:name.length>16?name.slice(0,14)+'…':name,
      data:[(d.revenue/mR)*100,(d.profit/mP)*100,(d.orders/mO)*100],
      borderColor:pal[i],backgroundColor:pal[i]+'22',borderWidth:2,pointBackgroundColor:pal[i],pointRadius:4
    }))},
    options:{responsive:true,maintainAspectRatio:false,
      plugins:{legend:{position:'right',labels:{boxWidth:12,padding:14,font:{size:11}}},
        tooltip:{callbacks:{title:c=>c[0].dataset.label,label:c=>{const[,d]=top6[c.datasetIndex];if(c.label==='Revenue')return` Revenue: ${money(d.revenue)}`;if(c.label==='Profit')return` Profit: ${money(d.profit)}`;return` Orders: ${d.orders}`;}}
      }},
      scales:{r:{min:0,max:100,grid:{color:'rgba(255,255,255,0.07)'},angleLines:{color:'rgba(255,255,255,0.07)'},pointLabels:{color:'rgba(255,255,255,0.6)',font:{size:11,weight:'600'}},ticks:{display:false}}}}
  });
}

// ── View switch ────────────────────────────────
function switchView(view) {
  document.querySelectorAll('.an-view').forEach(el => el.style.display = 'none');
  document.querySelectorAll('.an-dd-item').forEach(btn => btn.classList.remove('is-active'));
  const target = document.getElementById('view-' + view);
  if (target) target.style.display = '';
  const btn = document.querySelector(`.an-dd-item[data-view="${view}"]`);
  if (btn) btn.classList.add('is-active');

  // Update dropdown label
  const label = btn?.querySelector('span:first-of-type')?.textContent || view;
  const ddLabel = document.getElementById('an-dd-label');
  if (ddLabel) ddLabel.textContent = label;

  activeView = view;
  const f = filterByPeriod(allOrdersCache, activePeriod);

  switch (view) {
    case 'overview':
      computeKPIs(f);
      buildLine('chart-overview-line', 'ov-line', f, activePeriod);
      break;
    case 'revenue':
      buildLine('chart-revenue-line',   'rv-line', f, activePeriod);
      buildArea('chart-cumulative-area','rv-area', f, activePeriod);
      break;
    case 'orders':
      buildOrdersBar('chart-orders-bar',      'or-bar',  f, activePeriod);
      buildDoughnut( 'chart-status-doughnut', 'or-dnut', f);
      buildPie(      'chart-category-pie',    'or-pie',  f, allProductsCache);
      break;
    case 'products':
      buildProductsBar('chart-products-bar', 'pr-bar', f);
      break;
    case 'customers':
      buildRadar('chart-customers-radar', 'cu-rad', f);
      break;
  }
}

// ── Dropdown toggle ────────────────────────────
function initDropdown() {
  const trigger = document.getElementById('an-dropdown-trigger');
  const menu    = document.getElementById('an-dropdown-menu');
  if (!trigger || !menu) return;

  trigger.addEventListener('click', e => {
    e.stopPropagation();
    const open = menu.classList.toggle('is-open');
    trigger.classList.toggle('is-open', open);
    trigger.setAttribute('aria-expanded', open);
  });

  menu.querySelectorAll('.an-dd-item').forEach(btn => {
    btn.addEventListener('click', () => {
      menu.classList.remove('is-open');
      trigger.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', false);
      switchView(btn.dataset.view);
    });
  });

  document.addEventListener('click', () => {
    menu.classList.remove('is-open');
    trigger.classList.remove('is-open');
    trigger.setAttribute('aria-expanded', false);
  });
}

// ── Demo data ──────────────────────────────────
function generateDemoOrders() {
  const names=['Juan dela Cruz','Maria Santos','Carlo Reyes','Ana Lim','Bong Garcia','Rina Torres'];
  const prods=[
    {id:1,name:'Adjustable Dumbbell',category:'Equipment',  price:8500},
    {id:2,name:'Treadmill 7.0AT',    category:'Equipment',  price:45000},
    {id:3,name:'Whey Protein',       category:'Supplements',price:2200},
    {id:4,name:'Indoor Cycle GR7',   category:'Equipment',  price:28000},
    {id:5,name:'Creatine 500g',      category:'Supplements',price:1100},
    {id:6,name:'Foldable Bench',     category:'Equipment',  price:6500},
    {id:7,name:'Mass Gainer',        category:'Supplements',price:1800},
    {id:8,name:'Half Rack',          category:'Equipment',  price:32000},
    {id:9,name:'Rowing Machine',     category:'Equipment',  price:18500},
    {id:10,name:'Ascent Trainer',    category:'Equipment',  price:55000},
  ];
  const statuses=['PENDING','PROCESSING','SHIPPED','DELIVERED','DELIVERED','DELIVERED','CANCELLED'];
  const now=new Date();
  return Array.from({length:85},(_,i)=>{
    const daysAgo=Math.floor(Math.random()*90);
    const date=new Date(now); date.setDate(date.getDate()-daysAgo);
    const ui=Math.floor(Math.random()*names.length);
    const items=[]; let sub=0;
    for(let j=0;j<Math.floor(Math.random()*3)+1;j++){
      const p=prods[Math.floor(Math.random()*prods.length)];
      const qty=Math.floor(Math.random()*3)+1;
      items.push({productId:p.id,productName:p.name,price:p.price,quantity:qty});
      sub+=p.price*qty;
    }
    return{id:i+1,user:{id:ui+1,fullName:names[ui]},userId:ui+1,
      status:statuses[Math.floor(Math.random()*statuses.length)],
      totalAmount:sub+150,createdAt:date.toISOString(),items};
  });
}
function generateDemoProducts(){
  return[
    {id:1,name:'Adjustable Dumbbell',category:'Equipment',  price:8500},
    {id:2,name:'Treadmill 7.0AT',    category:'Equipment',  price:45000},
    {id:3,name:'Whey Protein',       category:'Supplements',price:2200},
    {id:4,name:'Indoor Cycle GR7',   category:'Equipment',  price:28000},
    {id:5,name:'Creatine 500g',      category:'Supplements',price:1100},
    {id:6,name:'Foldable Bench',     category:'Equipment',  price:6500},
    {id:7,name:'Mass Gainer',        category:'Supplements',price:1800},
    {id:8,name:'Half Rack',          category:'Equipment',  price:32000},
    {id:9,name:'Rowing Machine',     category:'Equipment',  price:18500},
    {id:10,name:'Ascent Trainer',    category:'Equipment',  price:55000},
  ];
}

// ── Live data attempt ──────────────────────────
function tryLiveData(){
  return new Promise(resolve=>{
    const t=setTimeout(()=>resolve(null),3000);
    if(typeof getAllOrders!=='function'){clearTimeout(t);resolve(null);return;}
    Promise.all([
      getAllOrders().catch(()=>null),
      (typeof getAllProductsAdmin==='function'?getAllProductsAdmin():typeof getProducts==='function'?getProducts():Promise.resolve(null)).catch(()=>null)
    ]).then(([o,p])=>{
      clearTimeout(t);
      const orders=Array.isArray(o)?o:[], products=Array.isArray(p)?p:[];
      resolve(orders.length||products.length?{orders,products}:null);
    }).catch(()=>{clearTimeout(t);resolve(null);});
  });
}

// ── Init ───────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {

  initDropdown();

  // Period buttons
  document.querySelectorAll('.an-period-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.an-period-btn').forEach(b=>b.classList.remove('is-active'));
      btn.classList.add('is-active');
      activePeriod = btn.dataset.period==='all' ? 'all' : Number(btn.dataset.period);
      switchView(activeView);
    });
  });

  // Step 1: demo data immediately
  allOrdersCache   = generateDemoOrders();
  allProductsCache = generateDemoProducts();
  document.getElementById('analytics-loading').style.display = 'none';
  switchView('overview');

  // Step 2: swap live data if backend responds
  tryLiveData().then(live => {
    if (!live) return;
    allOrdersCache   = live.orders;
    allProductsCache = live.products;
    const banner = document.getElementById('analytics-demo-banner');
    if (banner) banner.style.display = 'none';
    switchView(activeView);
  });
});