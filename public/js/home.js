{
const RM=matchMedia('(prefers-reduced-motion: reduce)').matches;
if(RM)document.documentElement.classList.add('rm');
const $=(s,c=document)=>c.querySelector(s),$$=(s,c=document)=>[...c.querySelectorAll(s)];
const cl=(v,a=0,b=1)=>Math.min(b,Math.max(a,v));
const mob=()=>innerWidth<=900;
const CFG=window.MG_HOME||{},WA=CFG.wa||'218947007555',TX=CFG.text||{};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt=(s,o)=>String(s||'').replace(/\{(\w+)\}/g,(m,k)=>o[k]!=null?o[k]:m);
const ease=t=>1-Math.pow(1-t,3);

/* ---------- PRODUCTS DATA (من كتالوج MG) ---------- */
const P=CFG.products||[];
const SYS=CFG.systems;

/* ---------- SPLASH / INTRO ---------- */
const hero=$('.hero');let introDone=false;
function intro(){if(introDone)return;introDone=true;$('#splash').classList.add('out');setTimeout(()=>{hero.classList.add('go');counters(hero)},RM?0:250)}
if(RM){$('#splash').style.display='none';intro()}else{addEventListener('load',()=>setTimeout(intro,1300));setTimeout(intro,3200)}

/* ---------- HERO ORBIT (منتجات حقيقية) ---------- */
const orbit=$('#orbit'),stage=$('#stage');
const ring=CFG.orbit||[];
const items=ring.map((src,k)=>{const d=document.createElement('div');d.className='it';d.innerHTML=`<img src="${esc(src)}" alt="" draggable="false">`;orbit.appendChild(d);return d});
let ang=0,vel=RM?0:.0035,drag=null,heroP=0,heroOn=true;
function layout(){
  const W=stage.clientWidth,H=stage.clientHeight,R=Math.min(W*.42,330),ry=R*.26,N=items.length;
  const S=mob()?Math.min(W*.3,150):Math.min(W*.27,200);
  items.forEach((el,k)=>{
    const a=ang+k/N*Math.PI*2,x=Math.sin(a)*R*(1+heroP*1.6),z=Math.cos(a),y=-Math.cos(a)*ry*.35+Math.sin(a*2+ang*3)*6-heroP*H*.5*(.5+z*.5);
    const sc=.55+(z+1)*.32;
    el.style.setProperty('--s',S+'px');
    el.style.transform=`translate3d(${x}px,${y}px,0) scale(${sc}) rotate(${Math.sin(a)*-10}deg)`;
    el.style.zIndex=Math.round((z+1)*50);
    el.style.opacity=(.35+(z+1)*.33)*(1-heroP);
    el.style.filter=z<-.2?`blur(${(-z-.2)*3}px)`:'none';
  });
}
stage.addEventListener('pointerdown',e=>{drag={x:e.clientX,a:ang,t:performance.now(),lx:e.clientX};stage.setPointerCapture(e.pointerId)});
stage.addEventListener('pointermove',e=>{if(!drag)return;const dx=e.clientX-drag.x;ang=drag.a-dx*.006;const now=performance.now();vel=-(e.clientX-drag.lx)*.006/Math.max(16,now-drag.t)*16;drag.lx=e.clientX;drag.t=now});
const endDrag=()=>{drag=null};stage.addEventListener('pointerup',endDrag);stage.addEventListener('pointercancel',endDrag);
new IntersectionObserver(e=>heroOn=e[0].isIntersecting).observe(hero);

/* ---------- STORY ---------- */
const sTrack=$('#sTrack'),panels=$$('.panel',sTrack),sProg=$$('#sProg i b'),yrs=$$('[data-yr]'),pars=$$('[data-par]'),showroom=$('#showroom');
function story(p){
  const n=panels.length-1,x=p*n;
  sTrack.style.transform=`translate3d(${x*innerWidth}px,0,0)`;
  sProg.forEach((b,i)=>b.style.setProperty('--v',cl(x-i+1)));
  yrs.forEach((y,i)=>y.style.setProperty('--f',(cl((x-i+.55)/.6)*100)+'%'));
  pars.forEach(el=>{const i=panels.indexOf(el.closest('.panel'));el.style.transform=`translate3d(${(x-i)*-260*el.dataset.par}px,${Math.sin((x-i)*2)*20}px,0) rotate(${(x-i)*-25}deg)`});
  const k=cl((x-(n-1))/1);showroom.style.setProperty('--c',(k*k*120)+'%');showroom.style.setProperty('--k',k);
}

/* ---------- MANIFESTO ---------- */
const mt=$('#maniTxt');
(function split(){const out=[];mt.childNodes.forEach(nd=>{if(nd.nodeType===3){nd.textContent.split(/(\s+)/).forEach(w=>out.push(w.trim()?`<span class="w">${w}</span>`:w))}else{nd.textContent.split(/(\s+)/).forEach(w=>out.push(w.trim()?`<span class="w hl">${w}</span>`:w))}});mt.innerHTML=out.join('')})();
const words=$$('.w',mt);
function mani(p){const k=cl(p*1.25)*words.length;words.forEach((w,i)=>w.classList.toggle('on',i<k))}

/* ---------- PIPES ---------- */
const pps=$$('.pp'),ppi=$$('.pp-img'),ppd=$$('#ppDots i');let ppCur=-1;
function pipes(p){const i=Math.min(pps.length-1,Math.floor(p*pps.length));if(i===ppCur)return;ppCur=i;[pps,ppi,ppd].forEach(L=>L.forEach((el,j)=>el.classList.toggle('on',j===i)))}

/* ---------- APP PHONES ---------- */
const phs=$$('.ph');
function app(p){if(mob())return;const k=ease(cl(p*1.6));const W=Math.min(innerWidth*.26,330);
  phs.forEach((ph,i)=>{const o=i-1;ph.style.transform=`translateX(${-o*W*k}px) translateZ(${o===0?60*k:-40*k}px) rotateY(${o*-18*k}deg) rotateZ(${o*-3*k}deg)`;ph.style.zIndex=o===0?3:1})}
let walDone=false;
function wallet(){if(walDone)return;walDone=true;const to=+(CFG.wallet&&CFG.wallet.balance)||0,rate=+(CFG.wallet&&CFG.wallet.rate)||0,st=performance.now();
  $$('.tx').forEach((t,i)=>setTimeout(()=>t.classList.add('in'),RM?0:300+i*400));
  if(RM){$('#balN').textContent=to.toFixed(1);$('#balL').textContent=(to*rate).toFixed(2);return}
  (function f(n){const k=ease(cl((n-st)/2000)),v=to*k;$('#balN').textContent=v.toFixed(1);$('#balL').textContent=(v*rate).toFixed(2);if(k<1)requestAnimationFrame(f)})(st)}

/* ---------- SCROLL ENGINE ---------- */
const pins=[{el:$('[data-pin=story]'),fn:story},{el:$('[data-pin=mani]'),fn:mani},{el:$('[data-pin=pipes]'),fn:pipes},{el:$('[data-pin=app]'),fn:app}];
const top=$('#top');
function onScroll(){
  const y=scrollY;top.classList.toggle('solid',y>30);
  heroP=RM?0:cl(y/(hero.offsetHeight*.9));
  pins.forEach(({el,fn})=>{if(RM){fn(1);return}const r=el.getBoundingClientRect();if(r.bottom<-50||r.top>innerHeight+50)return;fn(cl(-r.top/(r.height-innerHeight)))});
}
addEventListener('scroll',()=>requestAnimationFrame(onScroll),{passive:true});
addEventListener('resize',()=>{onScroll();layout()});

/* ---------- MAIN LOOP ---------- */
let truckList=[];
function loop(t){
  if(heroOn){if(!drag&&!RM){ang+=vel;vel+=(.0035-vel)*.02}layout()}
  if(mapOn&&!RM)truckList.forEach(o=>{const s=((t/1000)*o.sp+o.off)%1,pt=o.p.getPointAtLength(s*o.L);o.c.setAttribute('cx',pt.x);o.c.setAttribute('cy',pt.y);o.c.style.opacity=Math.sin(s*Math.PI)});
  requestAnimationFrame(loop);
}

/* ---------- REVEAL ---------- */
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.15,rootMargin:'0px 0px -6% 0px'});
$$('[data-rv],.pil,.lab').forEach(el=>io.observe(el));
function counters(sc){$$('[data-count]',sc).forEach(el=>{const to=+el.dataset.count;if(RM){el.textContent=to;return}const st=performance.now();(function f(n){const k=ease(cl((n-st)/1700));el.textContent=Math.round(to*k);if(k<1)requestAnimationFrame(f)})(st)})}

/* ---------- PRODUCT WALL ---------- */
const comb=$('#comb'),sysEl=$('#sys'),pill=$('.pill',sysEl);let cur='eu';
function rowsFor(n){const a=mob()?[3,2]:[5,4];const rows=[];let k=0,j=0;while(k<n){const c=Math.min(a[j%2],n-k);rows.push(c);k+=c;j++}return rows}
function hexHTML(p,idx){const cls=p.pipe?'pipe':p.s;return `<div class="hex ${cls}" style="transition-delay:${idx*.05}s"><div class="hex-in"><div class="face"><div class="niche"><img src="${esc(p.i)}" alt="" loading="lazy"></div><span class="nm">${esc(p.n)}</span></div><div class="face back"><div class="niche"></div></div></div><button data-i="${P.indexOf(p)}" aria-label="${esc(p.n)}"></button></div>`}
function renderWall(animate){
  const list=P.filter(p=>p.s===cur),rows=rowsFor(list.length);let k=0;
  const html=rows.map(c=>`<div class="crow">${list.slice(k,k+=c).map((p,j)=>hexHTML(p,k-c+j)).join('')}</div>`).join('');
  const S=SYS[cur];
  $('#sysMeta').innerHTML=`<div><b class="ltr">${esc(S.fit)}</b>${esc(TX.metaFit)}</div><div><b class="ltr">${esc(S.pipe)}</b>${esc(TX.metaPipe)}</div><div><b class="ltr">${esc(S.d)}</b>${esc(TX.metaDiameter)}</div><div><b>${esc(S.m)}</b>${esc(TX.metaMaterial)}</div>`;
  if(!animate){comb.innerHTML=html;return}
  const old=$$('.hex',comb);old.forEach((h,i)=>{h.style.transitionDelay='0s';setTimeout(()=>h.classList.add('flip'),i*40)});
  setTimeout(()=>{comb.innerHTML=html;const nw=$$('.hex',comb);nw.forEach(h=>{h.classList.add('flip');h.style.transition='none'});requestAnimationFrame(()=>requestAnimationFrame(()=>nw.forEach((h,i)=>{h.style.transition='';setTimeout(()=>h.classList.remove('flip'),i*45)})))},RM?0:old.length*40+420);
}
function movePill(){const b=$('button.on',sysEl);pill.style.width=b.offsetWidth+'px';pill.style.left=b.offsetLeft+'px';sysEl.classList.toggle('us',cur==='us')}
$$('button',sysEl).forEach(b=>b.onclick=()=>{if(b.dataset.s===cur)return;$$('button',sysEl).forEach(x=>x.classList.toggle('on',x===b));cur=b.dataset.s;movePill();renderWall(!RM);if(navigator.vibrate)navigator.vibrate(10)});
renderWall(false);movePill();
new IntersectionObserver((es,o)=>{if(es[0].isIntersecting){comb.classList.add('in');o.disconnect()}},{threshold:.15}).observe(comb);
let lastW=innerWidth;addEventListener('resize',()=>{movePill();if((lastW>900)!==(innerWidth>900)){renderWall(false)}lastW=innerWidth});
document.fonts&&document.fonts.ready.then(movePill);

/* ---------- SHEET ---------- */
const sheet=$('#sheet'),scrim=$('#scrim');
function openP(i){const p=P[i],S=SYS[p.s],SH=TX.sheet||{};
  $('#shImg').style.setProperty('--c',p.pipe?'linear-gradient(160deg,#1E4CA7,#0E2D72)':S.c);
  $('#shPic').src=p.i;$('#shPic').alt=p.n;
  $('#shK').textContent=`${S.n} · ${p.t}`;$('#shT').textContent=`${p.n} MG`;
  $('#shD').textContent=p.pipe?SH.pipe_desc:fmt(SH.fit_desc,{system:S.n,fit:S.fit});
  $('#shS').innerHTML=`<div><small>${esc(SH.label_system)}</small>${esc(S.n)}</div><div><small>${esc(SH.label_type)}</small>${esc(p.t)}</div><div><small>${esc(SH.label_diameter)}</small><span class="ltr">${esc(S.d)}</span></div><div><small>${esc(SH.label_material)}</small>${esc(S.m)}</div>`;
  $('#shW').href=`https://wa.me/${WA}?text=${encodeURIComponent(fmt(SH.wa_text,{product:p.n,system:S.n}))}`;
  sheet.style.setProperty('--dy','0px');sheet.classList.add('on');scrim.classList.add('on');document.body.style.overflow='hidden';setTimeout(()=>$('#shX').focus({preventScroll:true}),60)}
function closeP(){sheet.classList.remove('on');scrim.classList.remove('on');document.body.style.overflow=''}
comb.addEventListener('click',e=>{const b=e.target.closest('button[data-i]');if(b)openP(+b.dataset.i)});
scrim.onclick=closeP;$('#shX').onclick=closeP;$('#shM').onclick=closeP;addEventListener('keydown',e=>{if(e.key==='Escape')closeP()});
let y0=null;const hg=$('#hgrab');
hg.addEventListener('pointerdown',e=>{y0=e.clientY;sheet.classList.add('drag');hg.setPointerCapture(e.pointerId)});
hg.addEventListener('pointermove',e=>{if(y0!==null)sheet.style.setProperty('--dy',Math.max(0,e.clientY-y0)+'px')});
hg.addEventListener('pointerup',e=>{sheet.classList.remove('drag');if(e.clientY-y0>90)closeP();else sheet.style.setProperty('--dy','0px');y0=null});

/* ---------- CERTIFICATES ---------- */
const certs=$$('.cert'),certBox=$('#certs');let fanned=false;
function fan(on){const W=certBox.clientWidth,mid=(certs.length-1)/2,sp=mob()?Math.min(W*.22,90):Math.min(W*.24,330);
  certs.forEach((c,i)=>{const o=i-mid;c.style.transform=on?`translateX(${-o*sp}px) translateY(${Math.abs(o)*(mob()?34:24)}px) rotate(${o*-(mob()?8:6)}deg) translateZ(${o===0?40:0}px)`:`translateY(${60+i*-6}px) rotate(${(i-mid)*3}deg) scale(.9)`;c.style.zIndex=on?(o===0?3:2-Math.abs(o)):i})}
fan(RM);
new IntersectionObserver((es,o)=>{if(es[0].isIntersecting){setTimeout(()=>{fanned=true;fan(true)},200);o.disconnect()}},{threshold:.35}).observe(certBox);
certs.forEach(c=>c.addEventListener('click',()=>c.classList.toggle('flipped')));
addEventListener('resize',()=>fan(fanned||RM));

/* ---------- MAP ---------- */
const prj=(lo,la)=>[(lo-9)*40+10,(33.4-la)*40+10];
const B=[[11.56,33.17],[12.08,32.93],[12.49,32.8],[12.73,32.78],[13.19,32.9],[13.6,32.8],[14.26,32.65],[14.57,32.47],[15.09,32.38],[15.25,32.05],[15.6,31.6],[16.1,31.3],[16.59,31.21],[17.4,30.95],[18.2,30.75],[18.9,30.45],[19.58,30.41],[20.05,30.85],[20.07,31.45],[19.95,31.95],[20.07,32.12],[20.4,32.45],[20.9,32.7],[21.6,32.9],[22.2,32.92],[22.64,32.77],[23.1,32.65],[23.25,32.3],[23.96,32.08],[24.6,31.95],[25.15,31.65],[24.88,31.3],[24.98,30.5],[24.7,30],[25,29.2],[25,22],[25,20],[24,20],[24,19.5],[15.98,23.45],[14.98,23],[13.55,23.15],[11.98,23.52],[11.56,24.3],[10.25,24.6],[10,25.35],[9.45,26.1],[9.87,26.5],[9.9,27.3],[9.8,28.1],[9.6,29],[9.4,30],[9.95,30.45],[10.25,30.9],[10.3,31.4],[10.9,31.8],[11.1,32.3]];
const ly=$('#ly');ly.setAttribute('d','M'+B.map(c=>prj(...c).map(n=>n.toFixed(1)).join(' ')).join(' L')+'Z');ly.style.setProperty('--len',ly.getTotalLength());
const C=CFG.cities||[];
const NS='http://www.w3.org/2000/svg',RG=$('#routes'),CG=$('#cities'),TG=$('#trucks'),hub=prj(C[0].lo,C[0].la);
C.forEach((c,i)=>{const [x,y]=prj(c.lo,c.la);
  if(i>0){const r=document.createElementNS(NS,'path');const mx=(x+hub[0])/2,my=Math.min(y,hub[1])-30-Math.abs(x-hub[0])*.14;r.setAttribute('d',`M${hub[0]} ${hub[1]} Q${mx} ${my} ${x} ${y}`);r.setAttribute('class','route');RG.appendChild(r);const L=r.getTotalLength();r.style.setProperty('--rl',L);r.style.transitionDelay=(1.9+i*.12)+'s';
    if(!c.sm){const t=document.createElementNS(NS,'circle');t.setAttribute('r',3.5);t.setAttribute('class','truck');TG.appendChild(t);truckList.push({c:t,p:r,L,sp:.18+i*.01,off:i*.17})}}
  const g=document.createElementNS(NS,'g');g.setAttribute('class','city'+(c.hub?' hub':'')+(c.sm?' sm':''));g.setAttribute('tabindex','0');g.setAttribute('role','button');g.setAttribute('aria-label',c.n);g.dataset.i=i;g.style.setProperty('--pd',(i*.22)+'s');
  const an=c.a||'start',dx=c.dx!=null?c.dx:(an==='start'?-12:0);
  g.innerHTML=`<circle class="hit" cx="${x}" cy="${y}" r="20"/><circle class="pl" cx="${x}" cy="${y}" r="${c.hub?9:6}"/><circle class="dot" cx="${x}" cy="${y}" r="${c.hub?7.5:5}"/><text x="${x+dx}" y="${y+(c.dy||5)}" text-anchor="${an}">${esc(c.n)}</text>`;
  g.querySelector('.dot').style.transitionDelay=(2+i*.12)+'s';CG.appendChild(g)});
$$('.city.hub',CG).forEach(h=>CG.appendChild(h));
$('#cchips').innerHTML=C.map((c,i)=>`<button data-i="${i}">${esc(c.n)}</button>`).join('');
$('#citySel').innerHTML=C.map(c=>`<option>${esc(c.n)}</option>`).join('')+`<option>${esc(TX.otherCity)}</option>`;
function card(c){$('#mK').textContent=c.k||'';$('#mN').textContent=c.n;$('#mP').textContent=c.t||fmt(TX.mapDefault,{city:c.n});
  $('#mB').href=`https://wa.me/${WA}?text=${encodeURIComponent(fmt(TX.mapWa,{city:c.n}))}`}
function selC(i){const c=C[i];$$('.city',CG).forEach(g=>g.classList.toggle('sel',+g.dataset.i===i));$$('#cchips button').forEach(b=>b.classList.toggle('on',+b.dataset.i===i));
  card(c);
  if(!RM)$('.mcard').animate([{opacity:.3,transform:'translateY(10px)'},{opacity:1,transform:'none'}],{duration:500,easing:'cubic-bezier(.22,1,.36,1)'})}
CG.addEventListener('click',e=>{const g=e.target.closest('.city');if(g)selC(+g.dataset.i)});
CG.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){const g=e.target.closest('.city');if(g){e.preventDefault();selC(+g.dataset.i)}}});
$('#cchips').addEventListener('click',e=>{const b=e.target.closest('button');if(b){selC(+b.dataset.i);b.scrollIntoView({inline:'center',block:'nearest',behavior:RM?'auto':'smooth'})}});
if(C.length)card(C[0]);
let mapOn=false;
new IntersectionObserver((es,o)=>{if(es[0].isIntersecting){$('.map').classList.add('in');mapOn=true;setTimeout(()=>C.length&&selC(0),RM?0:2800);o.disconnect()}},{threshold:.25}).observe($('#libya'));

/* ---------- CHAIN COIN ---------- */
const chain=$('#chain'),coin=$('#coin'),nodes=$$('.node',chain),cf=$('#chainFill');
new IntersectionObserver((es,o)=>{if(!es[0].isIntersecting)return;o.disconnect();
  if(RM){nodes.forEach(n=>n.classList.add('lit'));cf.setAttribute('x2',0);coin.style.insetInlineStart='87.5%';return}
  const st=performance.now(),D=3200;(function f(n){const k=cl((n-st)/D),e=k<.5?2*k*k:1-Math.pow(-2*k+2,2)/2;
    coin.style.insetInlineStart=(12.5+e*75)+'%';cf.setAttribute('x2',100-e*100);coin.style.transform=`translateY(${-Math.abs(Math.sin(e*Math.PI*3))*14}px) rotateY(${e*720}deg)`;
    nodes.forEach((nd,i)=>nd.classList.toggle('lit',e>=i/3-.01));if(k<1)requestAnimationFrame(f)})(st)},{threshold:.6}).observe(chain);

/* ---------- WALLET ---------- */
new IntersectionObserver((es,o)=>{if(es[0].isIntersecting){wallet();o.disconnect()}},{threshold:.3}).observe($('[data-ph="2"]'));

/* ---------- FORM ---------- */
$('#form').addEventListener('submit',e=>{e.preventDefault();const f=new FormData(e.target);
  const t=`${TX.formGreeting||'MG'}\nالاسم: ${f.get('name')}\nالمدينة: ${f.get('city')}\nالصفة: ${f.get('role')}\n${f.get('msg')||''}`;
  const a=$('#waGo');a.href=`https://wa.me/${WA}?text=${encodeURIComponent(t)}`;a.hidden=false;a.focus()});

/* ---------- ACTIVE SECTION / TAB BAR / APP TITLE ---------- */
const tabbar=$('#tabbar'),ind=$('.ind',tabbar),mTitle=$('#mTitle');
const TM={home:'home',story:'story',vision:'story',products:'products',quality:'quality',map:'quality',network:'contact',app:'contact',login:'contact',contact:'contact'};
let curSec='home';
function setSec(el){const id=el.dataset.sec;curSec=id;const t=TM[id]||'home';
  $$('a',tabbar).forEach(a=>a.classList.toggle('on',a.dataset.tab===t));
  const a=$(`a[data-tab="${t}"]`,tabbar);if(a&&mob()){ind.style.width=(a.offsetWidth-10)+'px';ind.style.left=(a.offsetLeft+5)+'px'}
  $$('.nav a').forEach(n=>n.classList.toggle('on',n.dataset.n===id));
  if(mTitle.textContent!==el.dataset.t){mTitle.style.opacity=0;setTimeout(()=>{mTitle.textContent=el.dataset.t;mTitle.style.opacity=''},150)}
  top.classList.toggle('light',el.hasAttribute('data-light'));
}
const secIO=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)setSec(e.target)}),{rootMargin:'-8% 0px -88% 0px'});
$$('[data-sec]').forEach(s=>secIO.observe(s));
setSec(hero);addEventListener('resize',()=>{const el=$(`[data-sec="${curSec}"]`);el&&setSec(el)});
$$('a',tabbar).forEach(a=>a.addEventListener('click',()=>{if(navigator.vibrate)navigator.vibrate(8)}));

layout();onScroll();requestAnimationFrame(loop);
}
