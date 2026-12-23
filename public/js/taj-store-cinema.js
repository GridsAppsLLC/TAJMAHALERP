(() => {
 'use strict';
 if(typeof state==='undefined'||typeof productPageId==='undefined'||productPageId)return;
 const params=new URLSearchParams(location.search);
 if(params.has('classic')||params.get('look')==='split')return;
 const old=document.querySelector('main > .hero');if(!old)return;
 const groups=Array.isArray(window.tajStoreLooks)&&window.tajStoreLooks.length===3?window.tajStoreLooks:[
 {ids:[59,3250,2063],feature:2063,ar:'تفاصيل تصنع الفرق',en:'Details make the difference',descAr:'لمسات بسيطة، وأناقة ترافقك كل يوم.',descEn:'Effortless details for your everyday style.',image:'look-preview-2063.webp',pos:'50% 48%',point:[70,45]},
 {ids:[1609,1610,2063],feature:1609,ar:'أناقة بطريقتك',en:'Elegance, your way',descAr:'اختيارات من الحجاب والإكسسوارات بلمسة تاج محل.',descEn:'A curated edit of scarves and accessories.',image:'look-preview-1609.webp',pos:'50% 42%',point:[69,42]},
 {ids:[4198,2656,3020],feature:4198,ar:'لمسات من الفخامة',en:'A touch of elegance',descAr:'اكتشفي الشالات التي تكمّل إطلالتك.',descEn:'Discover scarves to complete your look.',image:'look-preview-4198.webp',pos:'50% 43%',point:[70,49]}
 ];
 const ar=()=>document.documentElement.lang==='ar',tr=(a,b)=>ar()?a:b;
 const host=document.createElement('section');host.className='tm-cinema';host.setAttribute('aria-label','Taj Mahal style experience');
 host.innerHTML='<div class="tm-cinema__frame"><div class="tm-cinema__visual"></div><div class="tm-cinema__shade"></div><div class="tm-cinema__edition"></div><a class="tm-cinema__previous"></a><div class="tm-cinema__copy"><span class="tm-cinema__kicker">TAJ MAHAL / THE STYLE EXPERIENCE</span><h1></h1><p></p><button type="button" class="tm-cinema__featured" hidden><span class="tm-cinema__featured-name"></span><strong></strong><span class="tm-cinema__featured-arrow" aria-hidden="true">↗</span></button><div class="tm-cinema__actions"><button class="tm-cinema__discover" type="button"></button><a href="#productsSection" class="tm-cinema__browse"></a></div></div><button class="tm-cinema__hotspot" type="button" hidden><span>+</span></button><div class="tm-cinema__hint"></div><div class="tm-cinema__panel" hidden><div class="tm-cinema__panel-head"><span></span><button type="button" class="tm-cinema__close" aria-label="Close">×</button></div><div class="tm-cinema__choices"></div><div class="tm-cinema__product" aria-live="polite"></div><button type="button" class="tm-cinema__all" disabled></button><p class="tm-cinema__note"></p></div><div class="tm-cinema__controls"><div class="tm-cinema__steps"></div><div class="tm-cinema__arrows"><button type="button" data-step="-1">‹</button><span aria-live="polite"></span><button type="button" data-step="1">›</button></div></div></div><div class="tm-cinema__strip"><span>THE EDIT / 01 — 03</span><div class="tm-cinema__tabs"></div><a href="#productsSection" class="tm-cinema__all-link"></a></div>';
 host.insertAdjacentHTML('beforeend','<div class="tm-cinema__shop"><div class="tm-cinema__shop-head"><div><span class="tm-cinema__shop-kicker"></span><h2></h2><p></p></div><a href="#productsSection" class="tm-cinema__shop-link"></a></div><div class="tm-cinema__shop-grid" aria-busy="true" aria-live="polite"></div><div class="tm-cinema__shop-foot"><div><span></span><strong></strong></div><button type="button" class="tm-cinema__shop-all" disabled></button></div><p class="tm-cinema__shop-note"></p></div>');
 host.querySelector('.tm-cinema__actions').insertAdjacentHTML('beforeend','<button type="button" class="tm-cinema__share"></button>');
 host.querySelector('.tm-cinema__copy').insertBefore(host.querySelector('.tm-cinema__shop'),host.querySelector('.tm-cinema__actions'));
 old.before(host);document.body.classList.add('tm-look-active','tm-cinema-active');
 const q=s=>host.querySelector(s),frame=q('.tm-cinema__frame'),panel=q('.tm-cinema__panel'),visual=q('.tm-cinema__visual'),cache=new Map();
 let index=/^[123]$/.test(params.get("edit")||"")?Number(params.get("edit"))-1:0,selected=groups[index].feature,opened=false,ready=false,failed=false;
 const previous=new URL(location.href);previous.searchParams.set('look','split');q('.tm-cinema__previous').href=previous.href;
 const mobile=matchMedia('(max-width: 760px)');
 const slides=groups.map((g,i)=>{const img=document.createElement('img');img.alt='';img.width=1200;img.height=1200;img.decoding='async';img.loading='eager';img.fetchPriority=i===index?'high':'low';img.style.objectPosition=g.pos;if(i===index)img.classList.add('active');visual.append(img);return img;});
 const sourceFor=i=>(mobile.matches?groups[i].mobileUrl:groups[i].url)||'/images/store/'+groups[i].image.replace('.webp',mobile.matches?'-mobile.webp':'.webp');
 function loadSlide(i){const img=slides[i],url=sourceFor(i);if(img.getAttribute('src')!==url)img.src=url;return img;}
 let visualIndex=index,visualRequest=0;
 function showSlide(i){const token=++visualRequest,img=loadSlide(i);const reveal=()=>{if(token!==visualRequest||!img.naturalWidth)return;slides.forEach((s,k)=>s.classList.toggle('active',k===i));visualIndex=i;};if(img.complete&&img.naturalWidth)reveal();else img.decode().then(reveal).catch(()=>{if(token===visualRequest&&i!==visualIndex)frame.classList.remove('tm-cinema--loading');});}
 loadSlide(index);
 const warmSlides=()=>{groups.forEach((_,i)=>{if(i!==index)loadSlide(i);});};
 if('requestIdleCallback' in window)requestIdleCallback(warmSlides,{timeout:1800});else setTimeout(warmSlides,1000);
 mobile.addEventListener('change',()=>showSlide(index));

 const getItems=()=>groups[index].ids.map(id=>cache.get(id)).filter(p=>p&&p.in_stock);
 function withProduct(p,fn){const prior=state.products;if(!prior.some(x=>String(x.id)===String(p.id)))state.products=prior.concat(p);try{return fn();}finally{state.products=prior;}}
 function action(p,view=false,source=null){if(!p||!p.in_stock)return;withProduct(p,()=>view||p.has_variants?openQuickView(p.id):addToCart(p.id,1,null,source));}
 function showPanel(value,focus=false){opened=value;panel.hidden=!value;frame.classList.toggle('tm-cinema--open',value);q('.tm-cinema__hotspot').setAttribute('aria-expanded',String(value));q('.tm-cinema__hint').hidden=value||q('.tm-cinema__hotspot').hidden;if(value){renderPanel();if(focus)q('.tm-cinema__close').focus();}}
 function renderPanel(){
  const items=getItems(),g=groups[index],choices=q('.tm-cinema__choices'),product=q('.tm-cinema__product');
  q('.tm-cinema__panel-head > span').textContent=tr('تسوّقي الاختيارات','SHOP THE EDIT');
  q('.tm-cinema__close').setAttribute('aria-label',tr('إغلاق','Close'));
  q('.tm-cinema__note').textContent=tr('صورة العرض توضيحية. صور المنتجات الأصلية في التفاصيل.','Styling preview is illustrative. Original photos in product details.');
  choices.replaceChildren();product.replaceChildren();
  if(!items.some(p=>Number(p.id)===selected))selected=items.length?Number(items[0].id):g.feature;
  for(const p of items){const b=document.createElement('button');b.type='button';b.dataset.pick=p.id;b.setAttribute('aria-pressed',String(Number(p.id)===selected));b.setAttribute('aria-label',p.name);const img=document.createElement('img');img.src=p.thumbnail||p.image||defaultProductImage;img.alt='';img.onerror=()=>{img.onerror=null;img.src=defaultProductImage};b.append(img);choices.append(b);}
  const p=items.find(p=>Number(p.id)===selected);
  if(p){const image=document.createElement('img');image.src=p.thumbnail||p.image||defaultProductImage;image.alt=p.name;image.onerror=()=>{image.onerror=null;image.src=defaultProductImage};const info=document.createElement('div');const title=document.createElement('h2');title.textContent=p.name;const price=document.createElement('strong');price.textContent=money(p.final_price,p.currency);const actions=document.createElement('div');actions.className='tm-cinema__product-actions';const add=document.createElement('button');add.type='button';add.dataset.addLook=p.id;add.textContent=p.has_variants?tr('اختيار المقاس','Select options'):tr('إضافة للسلة +','Add to bag +');const details=document.createElement('button');details.type='button';details.dataset.viewLook=p.id;details.textContent=tr('التفاصيل','Details');actions.append(add,details);info.append(title,price,actions);product.append(image,info);}
  else{product.textContent=!ready?tr('جاري تحميل الاختيارات…','Loading the edit…'):failed?tr('تعذر التحميل. تصفحي المنتجات أدناه.','Unable to load. Browse products below.'):tr('لا توجد منتجات متاحة.','No available products.');}
  const all=q('.tm-cinema__all'),total=items.reduce((a,p)=>a+Number(p.final_price||0),0);all.disabled=!ready||items.length!==g.ids.length||items.some(p=>p.has_variants)||new Set(items.map(p=>p.currency||'ILS')).size>1;all.textContent=tr('إضافة المجموعة · ','Add the edit · ')+(items.length?money(total,items[0].currency):'—');
  if(items.some(p=>p.has_variants))all.title=tr('اختاري المقاسات لكل قطعة أولاً','Select options for each item first');else all.removeAttribute('title');
 }
 function renderShop(){
  const items=getItems(),g=groups[index],grid=q('.tm-cinema__shop-grid');
  q('.tm-cinema__shop-kicker').textContent=tr('تسوّقي مباشرة','SHOP THE EDIT');
  q('.tm-cinema__shop-head h2').textContent=tr('منتجات هذه الإطلالة','Products in this edit');
  q('.tm-cinema__shop-head p').textContent=tr('اختاري القطعة التي تعجبك أو أضيفي المجموعة.','Choose your favorite piece or shop the edit.');
  q('.tm-cinema__shop-link').textContent=tr('كل المنتجات ←','All products →');
  q('.tm-cinema__shop-foot span').textContent=tr('إجمالي المجموعة','Edit total');
  q('.tm-cinema__shop-note').textContent=tr('صور الحملة توضيحية، والصور أدناه من المنتجات الفعلية.','Campaign images are illustrative; product photos below are from the catalog.');
  grid.setAttribute('aria-busy',String(!ready));grid.replaceChildren();
  for(const p of items){
   const card=document.createElement('article');card.className='tm-cinema__shop-card';
   const photo=document.createElement('button');photo.type='button';photo.className='tm-cinema__shop-photo';photo.dataset.viewLook=p.id;photo.setAttribute('aria-label',p.name);
   const img=document.createElement('img');img.src=p.thumbnail||p.image||defaultProductImage;img.alt=p.name;img.decoding='async';img.onerror=()=>{img.onerror=null;img.src=defaultProductImage};photo.append(img);
   const info=document.createElement('div');info.className='tm-cinema__shop-info';
   const title=document.createElement('button');title.type='button';title.className='tm-cinema__shop-name';title.dataset.viewLook=p.id;title.textContent=p.name;
   const price=document.createElement('strong');price.textContent=money(p.final_price,p.currency);
   const add=document.createElement('button');add.type='button';add.className='tm-cinema__shop-add';add.dataset.addLook=p.id;add.textContent=p.has_variants?tr('اختيار المقاس','Select options'):tr('إضافة للسلة','Add to bag');
   info.append(title,price,add);card.append(photo,info);grid.append(card);
  }
  if(!items.length&&!ready){for(let i=0;i<3;i++){const skeleton=document.createElement('div');skeleton.className='tm-cinema__shop-card tm-cinema__shop-skeleton';skeleton.setAttribute('aria-hidden','true');skeleton.innerHTML='<span></span><span></span><span></span>';grid.append(skeleton);}}
  if(!items.length&&ready){const msg=document.createElement('p');msg.className='tm-cinema__shop-empty';msg.textContent=failed?tr('تعذر تحميل المنتجات. حاولي تحديث الصفحة.','Unable to load products. Refresh to retry.'):tr('لا توجد منتجات متاحة في هذه المجموعة.','No available products in this edit.');grid.append(msg);}
  const total=items.reduce((sum,p)=>sum+Number(p.final_price||0),0),sameCurrency=new Set(items.map(p=>p.currency||'ILS')).size===1;
  q('.tm-cinema__shop-foot strong').textContent=items.length&&sameCurrency?money(total,items[0].currency):'—';
  const all=q('.tm-cinema__shop-all');all.disabled=!ready||items.length!==g.ids.length||!sameCurrency||items.some(p=>p.has_variants);
  all.textContent=items.some(p=>p.has_variants)?tr('اختاري مقاسات القطع أولاً','Select item options first'):tr('أضيفي المجموعة للسلة','Add the edit to bag');
 }
 function render(){
  const g=groups[index];showSlide(index);
  q('.tm-cinema__edition').textContent='TAJ MAHAL / '+String(index+1).padStart(2,'0');
  q('.tm-cinema__previous').textContent=tr('التصميم السابق','Previous design');
  q('.tm-cinema__copy h1').textContent=ar()?g.ar:g.en;q('.tm-cinema__copy p').textContent=ar()?g.descAr:g.descEn;
  q('.tm-cinema__discover').textContent=tr('تسوّقي المجموعة','Shop the collection');q('.tm-cinema__browse').textContent=tr('كل المنتجات','All products');
  q('.tm-cinema__share').textContent=tr('مشاركة الإطلالة','Share this look');
  q('.tm-cinema__hint').hidden=true;
  q('.tm-cinema__all-link').textContent=tr('تصفحي المجموعة ←','Explore collection →');
  q('.tm-cinema__arrows span').textContent=String(index+1).padStart(2,'0')+' / 03';
  q('[data-step="-1"]').setAttribute('aria-label',tr('السابق','Previous'));q('[data-step="1"]').setAttribute('aria-label',tr('التالي','Next'));
  const hot=q('.tm-cinema__hotspot');hot.hidden=true;q('.tm-cinema__hint').hidden=true;
  const feature=cache.get(g.feature),featured=q('.tm-cinema__featured');
  featured.hidden=true;
  if(feature?.in_stock){featured.dataset.viewLook=feature.id;q('.tm-cinema__featured-name').textContent=feature.name;featured.querySelector('strong').textContent=money(feature.final_price,feature.currency);featured.setAttribute('aria-label',tr('تفاصيل المنتج: ','Product details: ')+feature.name);}
  for(const target of [q('.tm-cinema__steps'),q('.tm-cinema__tabs')]){target.replaceChildren();groups.forEach((item,i)=>{const b=document.createElement('button');b.type='button';b.dataset.slide=i;b.setAttribute('aria-pressed',String(i===index));b.setAttribute('aria-label',ar()?item.ar:item.en);if(target.classList.contains('tm-cinema__tabs')){const n=document.createElement('small');n.textContent='0'+(i+1);const label=document.createElement('span');label.textContent=ar()?item.ar:item.en;b.append(n,label);}target.append(b);});}
  renderPanel();renderShop();
 }
 function select(i){const next=(i+groups.length)%groups.length;if(next===index)return;const img=loadSlide(next);const request=++visualRequest;const commit=()=>{if(request!==visualRequest||!img.naturalWidth)return;index=next;selected=groups[index].feature;render();};if(img.complete&&img.naturalWidth)commit();else img.decode().then(commit).catch(()=>{});}
 host.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;if(b.dataset.step!==undefined)select(index+Number(b.dataset.step));else if(b.dataset.slide!==undefined)select(Number(b.dataset.slide));else if(b.classList.contains('tm-cinema__share')){
 const url=new URL(location.href);url.search='';url.hash='';url.searchParams.set('edit',String(index+1));
 const title=(ar()?groups[index].ar:groups[index].en)+' | Taj Mahal';
 const items=getItems(),complete=items.length===groups[index].ids.length&&new Set(items.map(p=>p.currency||'ILS')).size===1;
 const total=complete?money(items.reduce((sum,p)=>sum+Number(p.final_price||0),0),items[0].currency):'';
 const text=title+(total?'\n'+tr('إجمالي سعر القطع: ','Total for the pieces: ')+total:'')+'\n'+tr('تسوّقي الإطلالة من تاج محل','Shop this look at Taj Mahal');
 const wa='https://wa.me/?text='+encodeURIComponent(text+'\n'+url.href);
 const fallback=()=>{if(navigator.clipboard){navigator.clipboard.writeText(text+'\n'+url.href).then(()=>{b.textContent=tr('تم نسخ المشاركة','Share copied');setTimeout(()=>b.textContent=tr('مشاركة الإطلالة','Share this look'),1500);}).catch(()=>location.assign(wa));}else location.assign(wa);};
 if(navigator.share){navigator.share({title,text,url:url.href}).catch(e=>{if(e.name!=='AbortError')fallback();});}else fallback();
 }else if(b.classList.contains('tm-cinema__discover')){q('.tm-cinema__shop').scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});}else if(b.classList.contains('tm-cinema__hotspot')){selected=groups[index].feature;showPanel(true);q('.tm-cinema__hint').hidden=true;}else if(b.classList.contains('tm-cinema__close')){showPanel(false);render();q('.tm-cinema__hotspot').focus();}else if(b.dataset.pick!==undefined){selected=Number(b.dataset.pick);renderPanel();}else if(b.dataset.addLook)action(cache.get(Number(b.dataset.addLook)),false,(b.closest(".tm-cinema__shop-card")?.querySelector("img")||b).getBoundingClientRect());else if(b.dataset.viewLook)action(cache.get(Number(b.dataset.viewLook)),true);else if((b.classList.contains('tm-cinema__all')||b.classList.contains('tm-cinema__shop-all'))&&!b.disabled)getItems().forEach(p=>action(p,false,(host.querySelector(`.tm-cinema__shop-photo[data-view-look="${p.id}"] img`)||b).getBoundingClientRect()));});
 frame.addEventListener('keydown',e=>{if(e.key==='Escape'&&opened){showPanel(false);render();q('.tm-cinema__hotspot').focus();}else if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();select(index+(e.key==='ArrowRight'?1:-1));}});
 let touch=null;frame.addEventListener('touchstart',e=>{if(e.target.closest('.tm-cinema__panel,.tm-cinema__shop-grid'))return;touch=[e.touches[0].clientX,e.touches[0].clientY];},{passive:true});frame.addEventListener('touchend',e=>{if(!touch)return;const dx=e.changedTouches[0].clientX-touch[0],dy=e.changedTouches[0].clientY-touch[1];touch=null;if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy))select(index+(dx<0?1:-1));},{passive:true});
 new MutationObserver(render).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
 const seed=window.tajHeroProducts;
 function acceptProducts(items){for(const p of items){if(p&&p.id!=null)cache.set(Number(p.id),p);}ready=true;failed=false;}
 if(Array.isArray(seed))acceptProducts(seed);
 render();
 if(!ready){
  const ids=[...new Set(groups.flatMap(g=>g.ids))];
  fetchJson(api.products+'?'+new URLSearchParams({ids:ids.join(','),per_page:String(ids.length)})).then(result=>{
   if(!Array.isArray(result.data))throw new Error('Invalid catalog response');
   acceptProducts(result.data);render();
  }).catch(()=>{ready=true;failed=true;render();});
 }
})();