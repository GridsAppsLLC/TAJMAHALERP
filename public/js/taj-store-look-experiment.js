(() => {
  'use strict';
  if (typeof state === 'undefined' || typeof api === 'undefined' || typeof productPageId === 'undefined' || productPageId || new URLSearchParams(location.search).has('classic')) return;
  const oldHero=document.querySelector('main > .hero'); if(!oldHero)return;
  const groups=[
    {ids:[59,3250,2063],model:59,ar:'إطلالة يومية',en:'Everyday essentials',descAr:'جينز وإكسسوارات مختارة لتكملي إطلالتك.',descEn:'Denim and accessories to complete your everyday style.'},
    {ids:[1609,1610,2063],model:1609,ar:'أناقة الحجاب',en:'Modest elegance',descAr:'تشكيلة مختارة من الحجاب والإكسسوارات.',descEn:'A curated selection of scarves and accessories.'},
    {ids:[4198,2656,3020],model:4198,ar:'لمسات أنيقة',en:'The scarf edit',descAr:'اختاري الشال الذي يناسب ذوقك.',descEn:'Discover a selection of scarves for your own style.'}
  ];
  const ar=()=>document.documentElement.lang==='ar';
  const tr=(a,b)=>ar()?a:b;
  const host=document.createElement('section'); host.className='tm-look';host.setAttribute('aria-label','Shop the look');
  host.innerHTML='<div class="tm-look__top"><span>TAJ MAHAL / EDIT 01</span><button type="button" data-classic></button></div><div class="tm-look__heading"><h1></h1><p></p></div><div class="tm-look__layout"><div class="tm-look__stage"><span class="tm-look__number" aria-hidden="true">01</span><div class="tm-look__nav"><button type="button" data-step="-1" aria-label="Previous">‹</button><span class="tm-look__counter" aria-live="polite"></span><button type="button" data-step="1" aria-label="Next">›</button></div></div><div class="tm-look__details"><span class="tm-look__eyebrow"></span><h2></h2><p></p><div class="tm-look__products" aria-live="polite" aria-busy="true"></div><button type="button" class="tm-look__all" disabled></button></div></div><div class="tm-look__bottom"><span></span><a href="#productsSection"></a></div>';
  oldHero.before(host);document.body.classList.add('tm-look-active');
  const q=s=>host.querySelector(s), stage=q('.tm-look__stage'), products=q('.tm-look__products'), cache=new Map();
  let index=0,ready=false,failed=false;
  const cap=document.createElement('span');cap.className='tm-look__caption';stage.append(cap);
  const dots=document.createElement('div');dots.className='tm-look__dots';dots.setAttribute('role','group');stage.append(dots);
  stage.tabIndex=0;
  const tabs=document.createElement('div');tabs.className='tm-look__tabs';q('.tm-look__details p').after(tabs);
  const note=document.createElement('p');note.className='tm-look__disclaimer';q('.tm-look__all').after(note);
  const modelFiles={59:'57434931IMG_1820.jpeg',1609:'209466625268e52e-f033-4085-ac00-0ecdbbd78c2e.jpeg',4198:'1462663362a707b9-07ee-429e-b0ee-936997157d5b.jpeg'};
  const imagesBase=new URL('/images/products/',location.origin).href;
  const previewImages={3250:'/images/store/look-preview-3250.webp',2063:'/images/store/look-preview-2063.webp',4198:'/images/store/look-preview-4198.webp',1609:'/images/store/look-preview-1609.webp'};
  const heroPreviewIds=[2063,1609,4198];
  const models=groups.map((g,i)=>{
    const b=document.createElement('button');b.type='button';b.className='tm-look__model';b.dataset.model=i;
    const im=document.createElement('img');im.alt='';im.decoding='async';im.loading='eager';if(i===0)im.fetchPriority='high';im.src=previewImages[heroPreviewIds[i]]||'/images/store/look-model-'+g.model+'.webp';im.onerror=()=>{im.onerror=null;im.src=imagesBase+encodeURIComponent(modelFiles[g.model]);};b.append(im);stage.append(b);return b;
  });
  const getItems=()=>groups[index].ids.map(id=>cache.get(id)).filter(p=>p&&p.in_stock);
  function labels(){
    q('[data-classic]').textContent=tr('التصميم السابق','Classic view');
    q('.tm-look__heading h1').textContent=tr('اختاري إطلالتك','Shop the look');
    q('.tm-look__heading p').textContent=tr('تجربة تسوّق تفاعلية من تاج محل.','An interactive shopping experience by Taj Mahal.');
    q('.tm-look__eyebrow').textContent=tr('اختيارات تاج محل','THE TAJ MAHAL EDIT');
    q('.tm-look__bottom span').textContent=tr('اسحبي أو اختاري الإطلالة التالية','Swipe or select the next style');
    q('.tm-look__bottom a').textContent=tr('تصفّحي جميع المنتجات','Explore all products');
    q('[data-step="-1"]').setAttribute('aria-label',tr('السابق','Previous'));
    q('[data-step="1"]').setAttribute('aria-label',tr('التالي','Next'));
  }
  function render(){
    labels();
    const g=groups[index];
    q('.tm-look__number').textContent=String(index+1).padStart(2,'0');
    q('.tm-look__counter').textContent=String(index+1).padStart(2,'0')+' / 03';
    q('.tm-look__details h2').textContent=ar()?g.ar:g.en;
    q('.tm-look__details p').textContent=ar()?g.descAr:g.descEn;
    q('.tm-look__number').textContent='TAJ MAHAL / '+String(index+1).padStart(2,'0');
    q('.tm-look__top > span').textContent='TAJ MAHAL / EDIT '+String(index+1).padStart(2,'0');
    dots.setAttribute('aria-label',tr('اختيار الإطلالة','Choose a look'));
    if(!dots.children.length)groups.forEach((g,i)=>{const b=document.createElement('button');b.type='button';b.dataset.model=i;dots.append(b);});
    [...dots.children].forEach((b,i)=>{b.setAttribute('aria-label',ar()?groups[i].ar:groups[i].en);b.setAttribute('aria-pressed',String(i===index));});
    cap.textContent=tr('من تشكيلة تاج محل','FROM THE TAJ MAHAL COLLECTION');
    note.textContent=tr('صور العرض توضيحية؛ راجعي تفاصيل المنتج وصورته الأصلية قبل الشراء.','Illustrative styling images; see product details for original photos.');
    tabs.replaceChildren();
    groups.forEach((g,i)=>{const b=document.createElement('button');b.type='button';b.dataset.model=i;b.setAttribute('aria-pressed',String(i===index));b.textContent=ar()?g.ar:g.en;tabs.append(b);});
    models.forEach((m,i)=>{let pos=(i-index+3)%3;if(pos===2)pos=-1;m.dataset.pos=pos;m.setAttribute('aria-label',ar()?groups[i].ar:groups[i].en);m.setAttribute('aria-pressed',String(pos===0));m.tabIndex=pos===0?0:-1;});
    products.replaceChildren();
    const items=getItems();products.setAttribute('aria-busy',String(!ready));
    for(const p of items){
      const card=document.createElement('div');card.className='tm-look__item';
      const picture=document.createElement('button');picture.type='button';picture.className='tm-look__item-image';picture.dataset.lookProduct=p.id;picture.setAttribute('aria-label',p.name);
      const im=document.createElement('img');im.src=previewImages[p.id]||p.image||defaultProductImage;im.alt=p.name;im.onerror=()=>{im.onerror=null;im.src=p.image||defaultProductImage;};picture.append(im);
      const name=document.createElement('span');name.className='tm-look__item-name';name.textContent=p.name;
      const price=document.createElement('span');price.className='tm-look__price';price.textContent=money(p.final_price,p.currency);
      const add=document.createElement('button');add.type='button';add.className='tm-look__add';add.dataset.lookAdd=p.id;add.textContent=p.has_variants?tr('اختيار المقاس','Select options'):tr('إضافة +','Add +');
      card.append(picture,name,price,add);products.append(card);
    }
    if(!items.length){const e=document.createElement('div');e.className='tm-look__error';e.textContent=!ready?tr('جاري تحميل المنتجات…','Loading products…'):failed?tr('تعذر تحميل المنتجات. تصفحي المتجر أدناه.','Unable to load products. Browse the store below.'):tr('لا توجد منتجات متوفرة حالياً.','No available products right now.');products.append(e);}
    if(items.length && items.length<3){for(let i=items.length;i<3;i++){const e=document.createElement('div');e.className='tm-look__item tm-look__empty-slot';e.setAttribute('aria-hidden','true');products.append(e);}}
    const all=q('.tm-look__all'), total=items.reduce((v,p)=>v+Number(p.final_price||0),0);
    all.disabled=!ready||items.length!==g.ids.length||items.some(p=>p.has_variants)||new Set(items.map(p=>p.currency||'ILS')).size>1;
    all.replaceChildren();const label=document.createElement('span');label.textContent=tr('إضافة المجموعة للسلة','Add selection to bag');const value=document.createElement('span');value.textContent=items.length?money(total,items[0].currency):'—';all.append(label,value);
  }
  function select(i){const next=(i+groups.length)%groups.length;if(next===index)return;index=next;render();}
  stage.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();select(index+(e.key==='ArrowRight'?1:-1));}});
  function withProduct(p,fn){const prior=state.products; if(!prior.some(x=>String(x.id)===String(p.id)))state.products=prior.concat(p);try{return fn();}finally{state.products=prior;}}
  host.addEventListener('click',e=>{
    const button=e.target.closest('button');if(!button)return;
    if(button.hasAttribute('data-classic')){const u=new URL(location.href);u.searchParams.set('classic','1');location.href=u.href;return;}
    if(button.hasAttribute('data-step')){select(index+Number(button.dataset.step));return;}
    if(button.hasAttribute('data-model')){select(Number(button.dataset.model));return;}
    if(button.hasAttribute('data-look-product')||button.hasAttribute('data-look-add')){
      const p=cache.get(Number(button.dataset.lookProduct||button.dataset.lookAdd));if(!p||!p.in_stock)return;
      withProduct(p,()=>button.hasAttribute('data-look-product')||p.has_variants?openQuickView(p.id):addToCart(p.id));return;
    }
    if(button.classList.contains('tm-look__all')&&!button.disabled)getItems().forEach(p=>withProduct(p,()=>addToCart(p.id)));
  });
  let startX=null,startY=null;
  stage.addEventListener('touchstart',e=>{startX=e.touches[0].clientX;startY=e.touches[0].clientY;},{passive:true});
  stage.addEventListener('touchend',e=>{if(startX===null)return;const dx=e.changedTouches[0].clientX-startX,dy=e.changedTouches[0].clientY-startY;if(Math.abs(dx)>35&&Math.abs(dx)>Math.abs(dy))select(index+(dx<0?1:-1));startX=null;},{passive:true});
  new MutationObserver(render).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
  render();
  const ids=[...new Set(groups.flatMap(g=>g.ids))];
  Promise.allSettled(ids.map(async id=>{const result=await fetchJson(api.products+'/'+encodeURIComponent(id));if(result.data)cache.set(id,result.data);})).then(results=>{ready=true;failed=results.some(r=>r.status==='rejected');render();});
})();