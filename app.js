const $=s=>document.querySelector(s),e=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt()+';'),
sz=b=>b>1e9?(b/1e9).toFixed(2)+' GB':b>=1e6?(b/1e6).toFixed(1)+' MB':Math.max(1,Math.round(b/1e3))+' KB',
isV=f=>f.cat==1||/\.(mp4|mkv|mov|webm|avi|m4v)$/i.test(f.name),
isI=f=>f.cat==3||/\.(jpe?g|png|gif|webp|bmp)$/i.test(f.name),
tm=s=>{s=Math.floor(s||0);const h=Math.floor(s/3600),m=Math.floor(s%3600/60),c=String(s%60).padStart(2,'0');return h?h+':'+String(m).padStart(2,'0')+':'+c:m+':'+c};
const R='M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z',
T='<text x="12" y="16.3" font-size="7" font-weight="700" text-anchor="middle" fill="currentColor">10</text>',
IC={play:'<path d="M8 5v14l11-7z"/>',pause:'<path d="M6 5h4v14H6zM14 5h4v14h-4z"/>',back:'<path d="'+R+'"/>'+T,
fwd:'<g transform="translate(24 0) scale(-1 1)"><path d="'+R+'"/></g>'+T,
fs:'<path d="M5 5h5v2H7v3H5zm9 0h5v5h-2V7h-3zM5 14h2v3h3v2H5zm12 0h2v5h-5v-2h3z"/>',
down:'<path d="M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z"/>',dl:'<path d="M5 20h14v-2H5zm7-4 5-5h-3V4h-4v7H7z"/>',folder:'<path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8z"/>',vid:'<path d="M4 6h11a2 2 0 0 1 2 2v2.5l4-2.5v8l-4-2.5V16a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"/>',img:'<path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2zM8.5 13.5l2.5 3 3.5-4.5 4.5 6H5z"/>',gear:'<path d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7.4 7.4 0 0 0-1.7-1L15 3.3h-4l-.4 2.6a7.4 7.4 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1c.5.4 1.1.7 1.7 1l.4 2.6h4l.4-2.6c.6-.3 1.2-.6 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z"/>',file:'<path d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/>'},
ico=(n,s=26)=>'<svg viewBox="0 0 24 24" width='+s+' height='+s+' fill=currentColor>'+IC[n]+'</svg>';
let U,M,F=[],S=[],TP={},LASTC=''; // LASTC = যে কপি করা লেখা একবার ব্যবহার হয়েছে বা ইউজার মুছে দিয়েছে; একই লেখা আর অটো বসবে না
 // TP = যে থাম্বনেইল সরাসরি লোড হয় না, সেগুলো মনে রাখে
const thb=f=>ico(f.dir?'folder':isV(f)?'vid':isI(f)?'img':'file',48)+(!f.dir&&!isV(f)&&!isI(f)?'<span class=ext>'+e((f.name.split('.').pop()||'').slice(0,5).toUpperCase())+'</span>':'')+(f.th?'<img loading=lazy referrerpolicy=no-referrer data-s="'+e(f.th)+'"'+(TP[f.th]?' data-p=1':'')+' src="'+e(TP[f.th]?'api.php?a=th&u='+encodeURIComponent(f.th):f.th)+'" onerror="thx(this)">':'');
const thx=i=>{if(!i.dataset.p){i.dataset.p=1;TP[i.dataset.s]=1;i.src='api.php?a=th&u='+encodeURIComponent(i.dataset.s)}else i.remove()};
const L=(f,dl)=>'api.php?a=go&url='+encodeURIComponent(U)+'&id='+f.id+'&sign='+encodeURIComponent(M.sign)+'&ts='+M.timestamp+'&sid='+M.shareid+'&uk='+M.uk+(dl?'&dl=1&n='+encodeURIComponent(f.name):'');
const api=async q=>{try{const j=await(await fetch('api.php?'+q)).json();if(j.login){location.reload();return{err:'লগইন করুন'}}return j}catch(x){return{err:'সার্ভার থেকে উত্তর আসেনি, আবার চেষ্টা করুন'}}};
const sp=t=>{$('#m').className='';$('#m').innerHTML='<i class=sp></i>'+t};
const fail=t=>{$('#ls').innerHTML='';S.length?hd():$('#cur').hidden=1;$('#m').className='er';$('#m').textContent=t};
const dlb=f=>{if(!CFG.dl)return '';const i=F.indexOf(f);return '<button class="btn big" onclick="dlx('+i+',this)"><span class=bi>'+ico('dl',22)+'</span><span class=bt2>ডাউনলোড (দ্রুত)</span></button>'};
// দ্রুত ডাউনলোড: ফাইল ৪ MB টুকরোয় ভেঙে একসাথে ৬টা সংযোগে আনে (TeraBox প্রতি সংযোগে গতি কমায়)। টুকরো ফেল করলে শুধু সেটাই আবার আনে, শুরু থেকে নয়
let DX=null;
// ডাউনলোড বাটনের ভেতরেই ছোট লোডিং ঘুরবে, তারপর ডাউনলোড শুরু হবে (আলাদা ফুল-স্ক্রিন লোডিং নেই)
function bst(b,busy,txt){if(!b)return;b.disabled=!!busy;b.classList.toggle('busy',!!busy);const bi=b.querySelector('.bi'),bt=b.querySelector('.bt2');if(bi)bi.innerHTML=busy?'<i class=sp></i>':ico('dl',22);if(bt)bt.textContent=txt||'ডাউনলোড (দ্রুত)'}
async function dlx(i,b){const f=F[i];if(DX)return;
  const ac=DX=new AbortController(),tm2=setTimeout(()=>ac.abort(),30000);bst(b,1,'অপেক্ষা করুন...');
  try{const r=await fetch(L(f),{headers:{Range:'bytes=0-1'},signal:ac.signal});clearTimeout(tm2);
    if(!r.ok){const t=(await r.text()).slice(0,120);DX=null;bst(b,0,'ফাইল আনা যায়নি');setTimeout(()=>bst(b,0),3000);console.warn(t);return}
    r.body&&r.body.cancel();DX=null;
    const a=document.createElement('a');a.href=L(f,1);a.download=f.name;document.body.appendChild(a);a.click();a.remove();
    bst(b,1,'ডাউনলোড শুরু হচ্ছে...');setTimeout(()=>bst(b,0),1800)}
  catch(x){clearTimeout(tm2);const to=ac.signal.aborted;DX=null;bst(b,0,to?'সার্ভার সাড়া দিচ্ছে না':'সংযোগ হয়নি');setTimeout(()=>bst(b,0),3000)}}
const vcard=f=>{const i=F.indexOf(f),v=isV(f),pl=v&&CFG.play;
  return '<div class=vc><div class=t'+(pl?' onclick="op('+i+')"':'')+'>'+thb(f)+(v&&CFG.play?'<b>'+ico('play',30)+'</b>':'')+'</div><p>'+e(f.name)+' <small class=mu>'+sz(f.size)+'</small></p>'+
  (pl?'<button class=big onclick="op('+i+')">'+ico('play',22)+' ভিডিও প্লে</button>':'')+dlb(f)+'</div>'};
// নিজের বানানো স্ক্রল বার: ডান পাশে, আঙুলে ধরে টেনে বা ট্র্যাকে চেপে উপরে-নিচে করা যায়
function sbar(el){
  if(!el||el.dataset.sb)return;el.dataset.sb=1;
  const w=document.createElement('div');w.className='sbw';el.parentNode.insertBefore(w,el);w.appendChild(el);
  const tr=document.createElement('div'),th=document.createElement('i');tr.className='sbt';tr.appendChild(th);w.appendChild(tr);
  const up=()=>{const r=el.clientHeight,h=el.scrollHeight;if(h<=r+2){tr.hidden=1;el.style.paddingRight=0;return}
    tr.hidden=0;el.style.paddingRight='24px';const k=Math.max(44,r*r/h);th.style.height=k+'px';th.style.transform='translateY('+el.scrollTop/(h-r)*(r-k)+'px)'};
  el.addEventListener('scroll',up,{passive:true});
  if(window.ResizeObserver){const ro=new ResizeObserver(up);ro.observe(el);[...el.children].forEach(c=>ro.observe(c))}
  setTimeout(up,50);setTimeout(up,600);
  let y0=0,s0=0,on=0;
  const to=y=>{const r=el.clientHeight,h=el.scrollHeight,k=th.offsetHeight,m=r-k||1;el.scrollTop=s0+(y-y0)*(h-r)/m};
  tr.addEventListener('pointerdown',ev=>{ev.preventDefault();tr.setPointerCapture(ev.pointerId);on=1;
    if(ev.target!==th){const b=tr.getBoundingClientRect(),r=el.clientHeight,h=el.scrollHeight,k=th.offsetHeight,p=Math.max(0,Math.min(1,(ev.clientY-b.top-k/2)/((r-k)||1)));el.scrollTop=p*(h-r)}
    y0=ev.clientY;s0=el.scrollTop;tr.classList.add('on')});
  tr.addEventListener('pointermove',ev=>{if(on)to(ev.clientY)});
  const end=()=>{on=0;tr.classList.remove('on')};tr.addEventListener('pointerup',end);tr.addEventListener('pointercancel',end);
}
const mrow=f=>{const i=F.indexOf(f);return '<div class=mr onclick="op('+i+')"><div class=t>'+thb(f)+'<b>'+ico('play',18)+'</b></div><div class=mi><p>'+e(f.name)+'</p><small class=mu>'+sz(f.size)+'</small></div></div>'};
async function ld(d,na){
  if(!document.body.classList.contains('mini'))$('#pl').hidden=1;$('#ls').hidden=0;$('#ls').innerHTML='<div class=grid>'+'<div class="c sk"></div>'.repeat(4)+'</div>';
  const k=encodeURIComponent(U);
  if(!d){sp('১/২ লিংক চেক করে টোকেন বানানো হচ্ছে...');const t=await api('a=tok&url='+k);if(t.q)setq(t.q);if(t.err)return fail(t.err)}
  sp('২/২ ফাইল আনা হচ্ছে...');
  const r=await api('a=list&url='+k+(d?'&dir='+encodeURIComponent(d):''));
  if(r.err)return fail(r.err);
  $('#m').innerHTML='';M=r.meta;F=r.files.sort((a,b)=>b.dir-a.dir);
  const fd=F.filter(f=>f.dir),fl=F.filter(f=>!f.dir);
  if(!d&&!na&&!S.length&&fd.length===1&&!fl.length){S.push(fd[0].path);return ld(fd[0].path)} // লিংকের ভেতরে শুধু একটা ফোল্ডার থাকলে সরাসরি তার ভেতরেরটা দেখাই
  hd(fd.length,fl.length);$('#bcw').innerHTML=S.length?'<div class=bc><span onclick="gt(0)">🏠 হোম</span>'+S.map((p,k)=>'<span onclick="gt('+(k+1)+')">'+e(p.split('/').pop())+'</span>').join('')+'</div>':'';
  $('#ls').innerHTML=(fd.length?'<div class=grid>'+fd.map(f=>'<div class=c onclick="op('+F.indexOf(f)+')"><div class="t fd">'+thb(f)+'</div><p>'+e(f.name)+'</p></div>').join('')+'</div>':'')+
    (fl.length?'<div class=vl>'+fl.map(vcard).join('')+'</div>':'')||'<p class=mu>লিংকটা ঠিক আছে, কিন্তু ভেতরে কিছু নেই</p>';
  if(F.length){const l=$('#ls');l.innerHTML='<div class=sc>'+l.innerHTML+'</div>';sbar(l.firstChild)}
}
function st(){U=$('#u').value.trim();if(!U)return;S=[];$('#cur').hidden=1;$('#bcw').innerHTML='';ld()}
const TL=/terabox|1024tera|teraboxapp|terasharelink|4funbox|mirrobox|nephobox|momerybox|tibibox|teraboxlink|\/s\/1[\w-]+/i;
async function ps(auto){
  const inp=$('#u');
  if(!navigator.clipboard||!navigator.clipboard.readText){if(!auto){inp.focus();$('#m').className='er';$('#m').textContent='এই ব্রাউজার/লিংকে (HTTP) কপি করা লিংক পড়তে দেয় না। ঘরে চেপে ধরে "পেস্ট" দিন, অথবা সাইটে HTTPS চালু করুন'}return}
  try{const t=(await navigator.clipboard.readText()).trim();
    if(!t){if(!auto){$('#m').className='er';$('#m').textContent='কিছু কপি করা নেই'}return}
    if(auto&&(t===LASTC||!TL.test(t)))return;
    LASTC=t;inp.value=t;sx();st()}
  catch(x){if(!auto){inp.focus();$('#m').className='er';$('#m').textContent=window.isSecureContext?'ব্রাউজার ক্লিপবোর্ডের অনুমতি দেয়নি। অনুমতি দিন, নয়তো ঘরে চেপে ধরে পেস্ট করুন':'সাইট HTTP-তে আছে বলে ব্রাউজার কপি পড়তে দিচ্ছে না। ঘরে চেপে ধরে পেস্ট করুন, বা সাইটে HTTPS চালু করুন'}}}
function op(i){const f=F[i];if(f.dir){S.push(f.path);ld(f.path)}else if(CFG.play&&isV(f))pl(f)}
const gt=k=>{S=S.slice(0,k);ld(S[S.length-1],1)};
function bk(){S.pop();ld(S[S.length-1],1)}
// ±১০ সেকেন্ড: পরপর কয়েকবার চাপলে প্রতিবার আলাদা লোড না করে, শেষ চাপের পর একবারই ভিডিও সরে (অনেক কম লোডিং)
let PT=null,PTT=0;
const sk=n=>{const v=$('#v');if(!v)return;const b=PT!=null?PT:v.currentTime;PT=Math.max(0,Math.min((v.duration||1e9)-0.5,b+n));
  const c=$('#ct');if(c)c.textContent=tm(PT);const g=$('#sb');if(g&&v.duration)g.value=PT/v.duration*1000;
  clearTimeout(PTT);PTT=setTimeout(()=>{if(PT!=null){v.currentTime=PT;PT=null}},450)};
const bd=document.body;let MP=null;
const clrp=()=>{const w=$('#w');if(w)w.style.left=w.style.top=w.style.right=w.style.bottom=''};
function mini(){if(!$('#v')){shut();return}bd.classList.add('mini');bd.classList.remove('watch');$('#ls').hidden=0;const w=$('#w');if(w&&MP){const r=w.getBoundingClientRect();w.style.right=w.style.bottom='auto';w.style.left=Math.max(0,Math.min(innerWidth-r.width,MP.l))+'px';w.style.top=Math.max(0,Math.min(innerHeight-r.height,MP.t))+'px'}}
function expand(){bd.classList.remove('mini');clrp();bd.classList.add('watch');$('#ls').hidden=1;scrollTo(0,0);history.pushState({w:1},'')}
function shut(){rel();$('#pl').innerHTML='';$('#pl').hidden=1;bd.classList.remove('mini','watch');$('#ls').hidden=0}
onpopstate=()=>{if($('#pl').hidden||bd.classList.contains('mini'))return;mini()}; // পেছনে চাপলে ভিডিও বন্ধ না হয়ে নিচে ছোট হয়ে চলতে থাকে
// ভিডিও বন্ধ করলে ডাউনলোড থামিয়ে বাফারের ডাটা ফেলে দেয়: কিছু জমা থাকে না
let HL=null,FA=null,BU=null;
function rel(){const v=$('#v');if(FA){FA.abort();FA=null}if(BU){URL.revokeObjectURL(BU);BU=null}if(HL){try{HL.destroy()}catch(x){}HL=null}if(v){try{v.pause();v.removeAttribute('src');v.load()}catch(x){}}}
addEventListener('pagehide',rel);
function pl(f){rel();document.body.classList.remove('mini');
  const v=isV(f);document.body.classList.add('watch');$('#ls').hidden=1;const p=$('#pl');p.hidden=0;scrollTo(0,0);
  history.state&&history.state.w?history.replaceState({w:1},''):history.pushState({w:1},'');
  const more=F.filter(x=>!x.dir&&x!==f&&isV(x));
  p.innerHTML=(v?'<div class=vw id=w><video id=v poster="'+e(f.th)+'" playsinline preload=auto></video><div class=ov id=ov>'+
    '<div class=tr><button class=rb onclick="history.back()">'+ico('down',30)+'</button><div class=rg><button class="rb" id=gb aria-label="সেটিং">'+ico('gear',26)+'</button></div></div>'+
    '<div class=mid><button class=rb onclick="sk(-10)">'+ico('back',32)+'</button><button class="rb pp" id=pp>'+ico('play',38)+'</button><button class=rb onclick="sk(10)">'+ico('fwd',32)+'</button></div>'+
    '<div class=bt><span class=tp><b id=ct>0:00</b> / <span id=dt>0:00</span></span><button class="rb sm" id=fs>'+ico('fs',20)+'</button></div>'+
    '<input type=range id=sb class=sbar min=0 max=1000 value=0></div><div class=fl id=fl></div><div class=mc><button class=rb id=mpp></button><button class=rb id=mx>✕</button></div><i class=mpg id=mpg></i><i class=sp id=bf hidden></i><div class=setp id=sp hidden></div></div>'
    :'<div class=wp><button class=ghost onclick="history.back()">← ফিরুন</button></div><img src="'+L(f)+'" style="width:100%;display:block">')+
    '<div class=wp><h3 style="margin:14px 0 2px">'+e(f.name)+'</h3><p class=mu style="margin:0">'+sz(f.size)+'</p>'+dlb(f)+
    (more.length?'<h3>আরও ভিডিও <small class=mu>('+more.length+')</small></h3><div class=ml>'+more.map(mrow).join('')+'</div>':'')+'</div>';
  if(v)bind(f);
  sbar($('#pl .ml'));
}
function bind(f){
  const w=$('#w'),v=$('#v'),ov=$('#ov'),sb=$('#sb'),pp=$('#pp'),bf=$('#bf');let t,lt=0,dr=0,rate=1;const sps=[0.25,0.5,0.75,1,1.25,1.5,1.75,2];
  const show=()=>{ov.classList.remove('h');clearTimeout(t);if(!v.paused)t=setTimeout(()=>ov.classList.add('h'),3000)};
  const flash=(x,s)=>{const o=$('#fl');o.textContent=s;o.style.left=x<.5?'12%':'auto';o.style.right=x<.5?'auto':'12%';o.classList.add('on');setTimeout(()=>o.classList.remove('on'),500)};
  let dg=null,dm=0;
  w.addEventListener('pointerdown',ev=>{if(!document.body.classList.contains('mini')||ev.target.closest('.mc button'))return;const r=w.getBoundingClientRect();dg={x:ev.clientX,y:ev.clientY,l:r.left,t:r.top};dm=0;try{w.setPointerCapture(ev.pointerId)}catch(x){}});
  w.addEventListener('pointermove',ev=>{if(!dg)return;const dx=ev.clientX-dg.x,dy=ev.clientY-dg.y;if(!dm&&Math.hypot(dx,dy)<8)return;dm=1;
    const r=w.getBoundingClientRect(),l=Math.max(0,Math.min(innerWidth-r.width,dg.l+dx)),t=Math.max(0,Math.min(innerHeight-r.height,dg.t+dy));
    w.style.right=w.style.bottom='auto';w.style.left=l+'px';w.style.top=t+'px';MP={l,t}});
  const dend=()=>{dg=null;setTimeout(()=>dm=0,80)};w.addEventListener('pointerup',dend);w.addEventListener('pointercancel',dend);
  w.onclick=ev=>{if(document.body.classList.contains('mini')){if(!dm&&!ev.target.closest('.mc button'))expand();return}if(ev.target.closest('button,input,.setp'))return;const n=Date.now(),r=w.getBoundingClientRect(),x=(ev.clientX-r.left)/r.width;
    if(n-lt<320&&(x<.35||x>.65)){sk(x<.5?-10:10);flash(x,x<.5?'−১০ সে.':'+১০ সে.');lt=0;show();return}
    lt=n;ov.classList.contains('h')?show():ov.classList.add('h')};
  pp.onclick=()=>v.paused?v.play():v.pause();
  const mpp=$('#mpp'),mpg=$('#mpg');mpp.innerHTML=ico('play',22);mpp.onclick=()=>v.paused?v.play():v.pause();$('#mx').onclick=shut;
  v.onplay=()=>{pp.innerHTML=ico('pause',38);mpp.innerHTML=ico('pause',22);show()};v.onpause=()=>{pp.innerHTML=ico('play',38);mpp.innerHTML=ico('play',22);show()};
  v.onwaiting=()=>bf.hidden=0;v.onplaying=v.oncanplay=()=>bf.hidden=1;
  v.onloadedmetadata=()=>{$('#dt').textContent=tm(v.duration);if((cm==='orig'||cm==='full')&&isFinite(v.duration))OD=v.duration};
  v.ondurationchange=()=>{if(cm!=='orig'&&cm!=='full'&&OD&&isFinite(v.duration)&&v.duration<OD-3)fb(v.currentTime,'এই মানে পুরো ভিডিও নেই (মাত্র '+Math.round(v.duration)+' সেকেন্ড)। অরিজিনালে ফিরছি')};
  v.onended=()=>{if(cm!=='orig'&&cm!=='full'&&OD&&v.currentTime<OD-3)fb(v.currentTime,'স্ট্রিম মাঝপথে শেষ। অরিজিনালে ফিরছি')};
  v.ontimeupdate=()=>{if(v.duration)mpg.style.width=v.currentTime/v.duration*100+'%';if(PT==null){$('#ct').textContent=tm(v.currentTime);if(!dr&&v.duration)sb.value=v.currentTime/v.duration*1000}};
  sb.oninput=()=>{dr=1;$('#ct').textContent=tm(sb.value/1000*v.duration)};sb.onchange=()=>{v.currentTime=sb.value/1000*v.duration;dr=0};
  $('#fs').onclick=()=>{if(document.fullscreenElement){document.exitFullscreen();return}
    w.requestFullscreen?w.requestFullscreen():v.webkitEnterFullscreen&&v.webkitEnterFullscreen();
    screen.orientation&&screen.orientation.lock&&screen.orientation.lock('landscape').catch(()=>{})};
  // ভিডিওর মান: অরিজিনাল (সরাসরি ফাইল) বা দ্রুত স্ট্রিম (৪৮০পি/৭২০পি/৩৬০পি)। বড় ফাইল (২০০ এমবির বেশি) প্রথমে ৪৮০পি-তে চলে
  const FL=f.size>0&&f.size<=6e8; // ৬০০ এমবি পর্যন্ত ফাইল আগে পুরোটা নামিয়ে চালাই (ফোনের মেমোরি বাঁচাতে এর বেশি হলে সরাসরি স্ট্রিম)
  const QL=[...(FL?[['full','অরিজিনাল (আগে পুরো লোড, সবচেয়ে মসৃণ)']]:[]),['orig','অরিজিনাল (সরাসরি স্ট্রিম)'],['1080','1080p'],['720','720p'],['480','480p'],['360','360p'],['240','240p']];let qi=0,tried={},lb=0,OD=0,cm='orig',pend=0; // সবসময় অরিজিনাল (পুরো দৈর্ঘ্য) দিয়ে শুরু। ৪৮০পি/৭২০পি TeraBox-এ অনেক সময় শুধু ৩০ সেকেন্ডের প্রিভিউ দেয়
  const H=m=>'api.php?a=hls&url='+encodeURIComponent(U)+'&id='+f.id+'&sign='+encodeURIComponent(M.sign)+'&ts='+M.timestamp+'&sid='+M.shareid+'&uk='+M.uk+'&q=M3U8_AUTO_'+m;
  const note=(s,ms)=>{let n=$('#qn');if(!n){w.insertAdjacentHTML('beforeend','<p id=qn class=qn></p>');n=$('#qn')}n.textContent=s;n.hidden=0;clearTimeout(n.t);n.t=setTimeout(()=>n.hidden=1,ms||4500)};
  const load=(t0,auto)=>{const m=QL[qi][0];tried[m]=1;cm=m;pend=t0||0;bf.hidden=0;rs();
    if(HL){try{HL.destroy()}catch(x){}HL=null}
    if(FA){FA.abort();FA=null}
    {const o=$('#fp');if(o)o.hidden=1}
    if(m==='full'){full(t0,auto);return}
    if(m==='orig'){v.src=L(f);v.addEventListener('loadedmetadata',()=>{if(t0)v.currentTime=t0},{once:true});if(auto)v.play().catch(()=>{});return}
    if(window.Hls&&Hls.isSupported()){
      HL=new Hls({maxBufferLength:90,maxMaxBufferLength:180,startPosition:t0||-1});
      HL.loadSource(H(m));HL.attachMedia(v);
      HL.on(Hls.Events.MANIFEST_PARSED,()=>{if(auto)v.play().catch(()=>{})});
      HL.on(Hls.Events.ERROR,(_,d)=>{if(d.fatal)bad(v.currentTime)});
    }else if(v.canPlayType('application/vnd.apple.mpegurl')){v.src=H(m);if(t0)v.currentTime=t0;if(auto)v.play().catch(()=>{})}
    else bad(t0)};
  // ভিডিওতে চাপ দিলে পুরো ফাইল ৩টা সংযোগে একসাথে (দ্রুত) ফোনে নামিয়ে নেয়, তারপর চালায়। এরপর সামনে-পেছনে/টানলে নেট লাগে না
  const full=async(t0,auto)=>{
    const ac=FA=new AbortController();v.pause();bf.hidden=1;
    const tot=f.size,CS=4*1048576,N=Math.ceil(tot/CS),parts=new Array(N),oi=FL?1:0,t1=Date.now();let got=0,nx=0;
    if(!$('#fp'))w.insertAdjacentHTML('beforeend','<div id=fp class=fp><b id=fpt></b><div class=fpb><i id=fpbar></i></div><small id=fps></small><button id=fpx type=button>এখনই সরাসরি চালান</button></div>');
    const fp=$('#fp');fp.hidden=0;$('#fpx').onclick=()=>{qi=oi;tried={};load(t0,true)};
    const upd=()=>{const p=Math.min(99,Math.floor(got/tot*100)),el=(Date.now()-t1)/1000,sp=got/Math.max(el,.5)/1048576,rem=sp>0.02?Math.ceil((tot-got)/1048576/sp):0;
      $('#fpt').textContent='ভিডিও প্রস্তুত হচ্ছে '+p+'%';$('#fpbar').style.width=p+'%';
      $('#fps').textContent=(got/1048576).toFixed(0)+' / '+(tot/1048576).toFixed(0)+' MB · '+sp.toFixed(1)+' MB/s'+(rem?' · বাকি '+(rem>=60?Math.floor(rem/60)+' মি ':'')+rem%60+' সে':'')};
    upd();
    const one=async()=>{while(nx<N){const k=nx++,a=k*CS,b=Math.min(tot-1,a+CS-1);
      for(let tr=0;;tr++){let cl=0;
        try{const r=await fetch(L(f),{headers:{Range:'bytes='+a+'-'+b},signal:ac.signal});
          if(!r.body||!(r.status===206||(r.status===200&&N===1)))throw 0;
          const rd=r.body.getReader(),pc=[];
          for(;;){const{done,value}=await rd.read();if(done)break;pc.push(value);cl+=value.length;got+=value.length;upd()}
          if(cl!==b-a+1)throw 0;
          parts[k]=pc;break}
        catch(x){got-=cl;if(ac.signal.aborted||tr>=3)throw x;await new Promise(r=>setTimeout(r,700*(tr+1)))}}}};
    try{await Promise.all([one(),one(),one()]);
      if(FA!==ac)return;
      const mt=/\.webm$/i.test(f.name)?'video/webm':'video/mp4',url=URL.createObjectURL(new Blob(parts.flat(),{type:mt}));BU&&URL.revokeObjectURL(BU);BU=url;
      fp.hidden=1;v.src=url;v.addEventListener('loadedmetadata',()=>{if(t0)v.currentTime=t0},{once:true});if(auto)v.play().catch(()=>{});bf.hidden=1
    }catch(x){if(FA!==ac)return;ac.abort();FA=null;fp.hidden=1;note('পুরো লোড হয়নি, সরাসরি স্ট্রিমে চালাচ্ছি',6000);qi=oi;tried={};load(t0,true)}};
  const fb=(t,msg)=>{note(msg,6000);qi=0;tried={};load(Math.max(t||0,pend||0),true)}; // স্ট্রিম ছোট/নষ্ট হলে অরিজিনালে, একই জায়গা থেকে
  const bad=t0=>{if(Date.now()-lb<1500)return;lb=Date.now();bf.hidden=1; // অন্য মানে নিজে নিজে যাই না (HLS প্রায়ই ৩০ সেকেন্ডের প্রিভিউ), কারণ দেখাই
    if(cm!=='orig'&&cm!=='full'){fb(t0,'এই মান চালু হয়নি, অরিজিনালে ফিরছি');return}
    fetch(L(f),{headers:{Range:'bytes=0-1'}}).then(async r=>{if(r.ok){r.body&&r.body.cancel();note('ফাইল পাওয়া গেছে কিন্তু ব্রাউজার চালাতে পারছে না (ফরম্যাট/কোডেক)। ডাউনলোড করে দেখুন',9000)}
      else note('অরিজিনাল ফাইল আনা যায়নি: '+(await r.text()).slice(0,160),9000)}).catch(()=>note('সার্ভারের সাথে সংযোগ হয়নি',9000))};
  let pg='m';const CK='<svg viewBox="0 0 24 24" width=22 height=22 fill=currentColor><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>',
    CH='<svg viewBox="0 0 24 24" width=20 height=20 fill=currentColor><path d="m9 6 6 6-6 6-1.4-1.4 4.6-4.6-4.6-4.6z"/></svg>',
    SI='<svg viewBox="0 0 24 24" width=26 height=26 fill=currentColor><path d="M3 17v2h6v-2zM3 5v2h10V5zm10 16v-2h8v-2h-8v-2h-2v6zM7 9v2H3v2h4v2h2V9zm14 4v-2H11v2zm-6-4h2V7h4V5h-4V3h-2z"/></svg>',
    SP='<svg viewBox="0 0 24 24" width=26 height=26 fill=currentColor><path d="M10 8v8l6-4zm7.9-3.4-1 1.7A8 8 0 0 1 20 12a8 8 0 0 1-8 8 8 8 0 0 1-8-8 8 8 0 0 1 3.1-6.3l-1-1.7A10 10 0 0 0 2 12a10 10 0 0 0 10 10 10 10 0 0 0 10-10c0-2.9-1.2-5.5-3.2-7.4z"/></svg>';
  const rl=x=>x===1?'Normal':x+'x',ql=k=>QL[k][1];
  const rs=()=>{let h;
    if(pg==='m')h='<div class=row data-g=q>'+SI+'<span>Quality</span><em>'+e(ql(qi))+'</em>'+CH+'</div><div class=row data-g=s>'+SP+'<span>Playback speed</span><em>'+rl(rate)+'</em>'+CH+'</div>';
    else if(pg==='q')h='<div class=hd2 data-g=m>‹ Quality</div>'+QL.map((x,k)=>'<div class=row data-q='+k+'><span class=ck>'+(k===qi?CK:'')+'</span><span>'+e(x[1])+'</span></div>').join('')+'<small>শুধু "অরিজিনাল" পুরো দৈর্ঘ্যে চলে। বাকিগুলো TeraBox-এর স্ট্রিম, এগুলো মাঝে মাঝে ~৩০ সেকেন্ডে থেমে যায়</small>';
    else h='<div class=hd2 data-g=m>‹ Playback speed</div>'+sps.map(x=>'<div class=row data-s='+x+'><span class=ck>'+(x===rate?CK:'')+'</span><span>'+rl(x)+'</span></div>').join('');
    sp.innerHTML='<div class=sh>'+(pg==='m'?'<i class=grab></i>':'')+h+'</div>'};
  const gb=$('#gb'),sp=$('#sp');
  gb.onclick=()=>{pg='m';rs();sp.hidden=0;clearTimeout(t)};
  sp.onclick=ev=>{const r=ev.target.closest('[data-g],[data-q],[data-s]');if(!r){if(ev.target===sp){sp.hidden=1;show()}return}
    const d=r.dataset;
    if(d.g){pg=d.g;rs()}
    else if(d.s){rate=+d.s;v.defaultPlaybackRate=rate;v.playbackRate=rate;sp.hidden=1;show()}
    else{const t0=v.currentTime,go=!v.paused;qi=+d.q;tried={};sp.hidden=1;load(t0,go);show()}};
  v.onloadstart=()=>{v.defaultPlaybackRate=rate;v.playbackRate=rate};
  v.onerror=()=>bad(v.currentTime);
  load(0,1);
}

// ফোল্ডারের হেডার: নাম, কয়টা ফোল্ডার/ফাইল, আর ডানে পেছনে যাওয়ার বাটন
IC.arr='<path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20z"/>';
function hd(a,b){const c=$('#cur');c.hidden=0;c.innerHTML='<div><h2>ফোল্ডারের ভেতর</h2>'+(a==null?'':'<p class=mu>'+a+' ফোল্ডার · '+b+' ফাইল</p>')+'</div>'+(S.length?'<button class=bk onclick="bk()" aria-label="পেছনে">'+ico('arr',24)+'</button>':'')}
// লিংকের ঘরের গোল ✕: শুধু লেখা মুছে দেয়, কিছু কপি করে না
function sx(){$('#cx').hidden=!$('#u').value}
function clr(){const i=$('#u');i.value='';sx();$('#m').textContent='';i.focus();
  // মুছে দেওয়ার পর একই কপি করা লিংক যেন আবার নিজে না বসে
  try{navigator.clipboard.readText().then(t=>{LASTC=(t||'').trim()}).catch(()=>{})}catch(x){}}
// ঢুকলেই পপআপ। ✕ দিলে বন্ধ, পেজ রিলোড দিলে প্রতিবার আবার আসবে
function pcl(){const p=$('#pop');if(p)p.hidden=1}
(()=>{const p=$('#pop');if(!p)return;p.hidden=0;p.onclick=ev=>{if(ev.target===p)pcl()};addEventListener('keydown',ev=>{if(ev.key==='Escape')pcl()})})();

// ইউজার প্যানেল: লিংকের সীমা, লগইন, লগআউট
const PER={total:'মোট',day:'প্রতিদিন',month:'প্রতি মাসে'};
function setq(q){const t=$('#qt'),f=$('#qf');if(!t||!q)return;
  if(q.lim==null){t.innerHTML='ব্যবহৃত <b>'+q.used+'</b>টা লিংক · সীমা নেই';f.style.width='0'}
  else{f.style.width=(q.lim?Math.min(100,q.used/q.lim*100):100)+'%';f.className=q.left?'':'full';
    t.innerHTML='ব্যবহৃত <b>'+q.used+'</b> / '+q.lim+' ('+PER[q.per]+') · '+(q.left?'বাকি <b>'+q.left+'</b>টা লিংক':'<span class=er>সীমা শেষ</span>')}}
async function lo(){await api('a=logout');location.reload()}
async function lgin(ev){ev.preventDefault();const m=$('#m');m.className='';m.textContent='অপেক্ষা করুন...';const fd=new FormData();fd.append('u',$('#lu').value);fd.append('p',$('#lp').value);
  try{const j=await(await fetch('api.php?a=login',{method:'POST',body:fd})).json();if(j.ok)location.reload();else{m.className='er';m.textContent=j.err||'লগইন হয়নি'}}
  catch(x){m.className='er';m.textContent='সার্ভার থেকে উত্তর আসেনি'}return false}
if(CFG.q)setq(CFG.q);

// অটো পেস্ট: কপি করা লিংক TeraBox-এর হলে ঘর খালি থাকলে নিজে বসে খুলে যায় (HTTPS লাগে); পেস্ট করলেও নিজে খোলে
(()=>{const inp=$('#u');if(!inp)return;
  let tmr;const auto=()=>{clearTimeout(tmr);tmr=setTimeout(()=>{if(!inp.value&&!document.hidden&&!DX&&$('#pl').hidden&&document.activeElement!==inp)ps(true)},250)};
  window.addEventListener('focus',auto);document.addEventListener('visibilitychange',auto);
  setTimeout(auto,300); // ঘরে ক্লিক/ফোকাসে আর অটো পেস্ট হয় না, তাই লিংক কাটা/মোছা যায়
  inp.addEventListener('paste',()=>setTimeout(()=>{sx();LASTC=inp.value.trim();if(TL.test(inp.value))st()},50));
  inp.addEventListener('input',()=>{if(!inp.value)try{navigator.clipboard.readText().then(t=>{LASTC=(t||'').trim()}).catch(()=>{})}catch(x){}}); // হাতে/কাটে ঘর খালি করলেও একই লিংক আর বসবে না
})();
