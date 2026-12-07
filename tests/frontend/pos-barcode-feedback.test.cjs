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
