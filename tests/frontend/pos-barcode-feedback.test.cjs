const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/pos.vue', 'utf8');
const match = source.match(/increment_qty_scanner: function \(code\) \{([\s\S]*?)\n            \},/);
assert.ok(match);
const increment = vm.runInNewContext('(function(code){' + match[1] + '})');
for (const [available, expected, quantity] of [[true,'success',2],[false,'stock',1]]) {
    test('scan increment sound follows actual stock-safe quantity change: ' + expected, () => {
        const sounds = [];
        const state = {details:[{code:'A',quantity:1,product_id:1}], canSetDetailQuantity:()=>available,
            GetExtraDiscountDynamic(){}, CaclulTotal(){}, $forceUpdate(){}, playScanFeedback(s){sounds.push(s)}};
        increment.call(state,'A');
        assert.equal(state.details[0].quantity,quantity);
        assert.deepEqual(sounds,[expected]);
    });
}
test('unknown scan and request failures have separate feedback', () => {
    assert.match(source,/data.status === "unknown"\) \{\s*this.playScanFeedback\("unknown"\)/);
    assert.match(source,/data.status === "out_of_stock"\) \{\s*this.playScanFeedback\("stock"\)/);
    assert.match(source,/delete this.scan_pending\[product.code\];\s*this.playScanFeedback\("error"\)/);
});

function method(name, globals = {}) {
    const start = source.indexOf('            ' + name + '(');
    assert.notEqual(start, -1);
    const rest = source.slice(start + 12);
    const end = rest.indexOf('\n            },');
    return vm.runInNewContext('(function ' + rest.slice(0, end) + '\n})', globals);
}
test('repeated scans and clicks share the same pending product load', () => {
    const add = method('Add_Scanned_Product');
    const calls = [];
    const state = {sale:{warehouse_id:1},details:[],scan_pending:{},unlockScanAudio(){},
        hasAvailableStock:()=>true,Check_Product_Exist(p){calls.push(p.code)},playScanFeedback(){}};
    add.call(state,{id:1,code:'A'});
    add.call(state,{id:1,code:'A'});
    assert.deepEqual(calls,['A']);
    assert.equal(state.scan_pending.A,1);
});
test('checkout is blocked while any product lookup is pending', () => {
    const verify = method('verifiedForm');
    for (const [pending,lookups] of [[{A:0},0],[{},1]]) {
        const state={scan_pending:pending,scan_lookups:lookups,details:[{quantity:1,current:3}],makeToast(){},$t:s=>s};
        assert.equal(verify.call(state),false);
    }
});
test('warehouse response from an earlier cart cannot overwrite current product list', async () => {
    let resolve;
    const axios={get:()=>new Promise(r=>{resolve=r})};
    const load=method('Get_Products_By_Warehouse',{axios});
    const state={scan_generation:1,sale:{warehouse_id:1},products_pos:[]};
    const promise=load.call(state,1);
    state.scan_generation++;
    state.sale.warehouse_id=2;
    state.products_pos=[{code:'NEW'}];
    resolve({data:[{code:'OLD'}]});
    await promise;
    assert.deepEqual(state.products_pos,[{code:'NEW'}]);
});
