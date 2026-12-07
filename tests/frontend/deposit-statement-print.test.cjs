const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/sales/reservation_deposits.vue', 'utf8');
test('deposit statement uses portrait roll layout and preserves all history fields', () => {
    const print = source.slice(source.indexOf('printHistory(){'), source.indexOf('openDeposit(row)'));
    assert.match(print, /@page\{size:portrait/);
    assert.match(print, /max-width:72mm/);
    assert.match(print, /break-inside:avoid/);
    assert.match(print, /event\.created_at,self\.historyLabel\(event\.action\),event\.amount,event\.balance_after,event\.sale_ref,event\.actor/);
    assert.match(print, /history_complete/);
    assert.match(print, /original_amount/);
    assert.match(print, /history_balance/);
    assert.match(print, /textContent=value/);
    assert.doesNotMatch(print, /createElement\('table'\)/);
});
