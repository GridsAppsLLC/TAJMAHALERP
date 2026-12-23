const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync('resources/views/store/generalhub.blade.php', 'utf8');
const start = source.indexOf('        let productRequest = 0;');
const end = source.indexOf('        function renderCategories(categories)', start);
assert.ok(start >= 0 && end > start);

function fixture() {
    const elements = new Map();
    const requests = [];
    const snapshots = [];
    const state = {page:1, savedOnly:false, products:[], hasMore:false, loading:false};
    const document = {getElementById(id){
        if (!elements.has(id)) elements.set(id, {hidden:false, textContent:'', dataset:{}, replaceChildren(){}});
        return elements.get(id);
    }};
    function pending(url, signal) {
        return new Promise((resolve, reject)=>requests.push({url,signal,resolve,reject}));
    }
    const ctx = vm.createContext({
        state, document, AbortController, t:key=>key,
        buildProductUrl:page=>'/products?page='+page,
        fetchJson:pending,
        fetchSavedProducts:signal=>pending('/saved',signal),
        renderSkeletons(){},
        renderProducts(){ snapshots.push(Array.from(state.products,p=>p.id)); },
        updateTitles(){}
    });
    vm.runInContext(source.slice(start,end),ctx);
    return {state, requests, snapshots, elements, load:ctx.loadProducts};
}
const response=(ids,more=false)=>({data:ids.map(id=>({id})),meta:{total:ids.length,has_more:more}});

test('new filter cancels prior request and ignores stale responses', async()=>{
    const f=fixture();
    const old=f.load();
    const next=f.load();
    assert.equal(f.requests[0].signal.aborted,true);
    f.requests[1].resolve(response([2,3]));
    await next;
    f.requests[0].resolve(response([1]));
    await old;
    assert.deepEqual(Array.from(f.state.products,p=>p.id),[2,3]);
    assert.deepEqual(f.snapshots,[[2,3]]);
    assert.equal(f.state.loading,false);
});

test('failed load more preserves existing rows and allows retrying same page',async()=>{
    const f=fixture();
    const first=f.load();
    f.requests[0].resolve(response([1,2],true));
    await first;
    f.state.page=2;
    const more=f.load({append:true});
    f.requests[1].reject(new Error('network'));
    await more;
    assert.equal(f.state.page,1);
    assert.equal(f.state.hasMore,true);
    assert.equal(f.elements.get('loadMoreButton').hidden,false);
    assert.deepEqual(Array.from(f.state.products,p=>p.id),[1,2]);
});

test('switching from catalog to saved products cannot be overwritten by prior result',async()=>{
    const f=fixture();
    const old=f.load();
    f.state.savedOnly=true;
    const saved=f.load();
    assert.equal(f.requests[0].signal.aborted,true);
    f.requests[1].resolve([{id:9}]);
    await saved;
    f.requests[0].resolve(response([1,2],true));
    await old;
    assert.deepEqual(Array.from(f.state.products,p=>p.id),[9]);
    assert.equal(f.elements.get('loadMoreButton').hidden,true);
});

test('error message resets after a successful empty result',async()=>{
    const f=fixture();
    const fail=f.load();
    f.requests[0].reject(new Error('network'));
    await fail;
    assert.equal(f.elements.get('emptyState').dataset.i18n,'products_unavailable');
    const next=f.load();
    f.requests[1].resolve(response([]));
    await next;
    assert.equal(f.elements.get('emptyState').dataset.i18n,'empty_products');
    assert.equal(f.state.catalogError,false);
});