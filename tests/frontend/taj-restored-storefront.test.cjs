const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
const source = fs.readFileSync('resources/views/store/generalhub.blade.php','utf8');
const ux = fs.readFileSync('public/js/taj-store-ux.js','utf8');

test('saved storefront visual assets coexist with new catalog management and loading logic',()=>{
    for (const asset of ['taj-store-vyra-local.css','taj-store-cinema.css','taj-store-commerce.css','taj-discovery.css','taj-store-restored-catalog.css','taj-store-cinema.js','taj-store-ux.js']) {
        assert.ok(source.includes(asset),asset);
    }
    for (const marker of ['TajCatalog::form(null, true)','id="tmCollections"','id="tmSheet"','id="stockSelect"','catalog_options','new AbortController()','initDrawer();','renderDiscovery()','product.attributes']) {
        assert.ok(source.includes(marker),marker);
    }
    assert.ok(!source.includes('taj-store-commerce.js'),'obsolete commerce JS must not replace current checkout');
    assert.ok(!ux.includes('shopFilter'),'old filter drawer must not compete with unified sheet');
});

test('restored old product cards use live catalog prices and current quick-view/add event delegation',()=>{
    const a=source.indexOf('function renderStoreCard(product)');
    const b=source.indexOf('function closeSearchSuggestions()',a);
    const card=source.slice(a,b);
    assert.ok(a>=0 && b>a);
    for (const marker of ['product.final_price','product.in_stock','product.has_variants','escapeText(product.name)','data-view','data-favorite','data-add']) assert.ok(card.includes(marker),marker);
});

test('restored cart animation does not automatically open cart and checkout remains the current WhatsApp flow',()=>{
    const a=source.indexOf('function addToCart('),b=source.indexOf('const quickView',a);
    const cart=source.slice(a,b);
    assert.ok(cart.includes('saveCart();'));
    assert.ok(cart.includes('taj:added'));
    assert.ok(!cart.includes('classList.add("cart-open")'));
    const c=source.indexOf('function checkoutCart()'),d=source.indexOf('function renderCart()',c);
    const checkout=source.slice(c,d);
    assert.ok(checkout.includes('https://wa.me/'));
    assert.ok(checkout.includes('state.cart = [];'));
    assert.ok(checkout.includes('saveCart();'));
    assert.ok(!checkout.includes('tajQuoteCoupon'));
});

test('all registered categories including empty ones appear in both shop category menus',()=>{
    const vm = require('node:vm');
    const start = source.indexOf('function renderCategories(categories)');
    const end = source.indexOf('function renderSkeletons()', start);
    const nav = {innerHTML:''}, side = {innerHTML:''};
    const state = {categoryId:'42',categoryName:'',categories:[]};
    const context = {state,document:{getElementById:id=>id==='categoryNav'?nav:side,querySelectorAll:()=>[]},
        updateSubcategories(){},renderDiscovery(){},updateTitles(){},t:k=>k,escapeText:String};
    vm.runInNewContext(source.slice(start,end) + '\nrenderCategories([{id:42,name:"Dresses",products_count:0,sub_categories:[]},{id:9,name:"Clothing",products_count:20,sub_categories:[]}]);',context);
    for(const menu of [nav,side]){
        assert.match(menu.innerHTML,/data-category="42"/);
        assert.match(menu.innerHTML,/data-category="9"/);
        assert.ok(menu.innerHTML.indexOf('data-category="9"') < menu.innerHTML.indexOf('data-category="42"'));
    }
    assert.equal(state.categories.length,2);
    assert.equal(state.categoryName,'Dresses');
});
