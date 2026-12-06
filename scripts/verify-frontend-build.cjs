const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');

const required = [
    'public/js/main.min.js',
    'public/js/login.min.js',
    'public/css/globals.css',
    'public/mix-manifest.json',
];
for (const file of required) {
    assert.ok(fs.statSync(file).size > 0, file + ' is empty');
}
const manifest = JSON.parse(fs.readFileSync('public/mix-manifest.json', 'utf8'));
for (const asset of ['/js/main.min.js', '/js/login.min.js', '/css/globals.css']) {
    assert.ok(Object.prototype.hasOwnProperty.call(manifest, asset), 'Missing manifest asset ' + asset);
    const resolved = manifest[asset].split('?')[0];
    assert.ok(fs.statSync(path.join('public', resolved)).size > 0, 'Missing emitted file ' + resolved);
}
const dir = 'public/js/bundle';
const chunks = fs.readdirSync(dir).filter(file => file.endsWith('.js'));
assert.ok(chunks.length > 0, 'No lazy-loaded JS chunks generated');
for (const file of [...required.filter(file => file.endsWith('.js')), ...chunks.map(file => path.join(dir, file))]) {
    execFileSync(process.execPath, ['--check', file], {stdio: 'inherit'});
}
const checks = {
    'cash_additions.js': ['signed_amount', 'sortSignedAmount'],
    'item_report.js': ['Sort_Out_Qty_Asc', 'Sort_Out_Qty_Desc'],
    'pos.js': ['Scan_Barcode', 'Submit_SearchProduct', 'loyalty_discount'],
    'index_sales.js': ['loyalty_discount'],
    'detail_sale.js': ['loyalty_discount'],
    'reservation_deposits.js': ['history_events', 'history_balance'],
};
for (const [name, markers] of Object.entries(checks)) {
    const file = path.join(dir, name);
    const code = fs.readFileSync(file, 'utf8');
    for (const marker of markers) assert.ok(code.includes(marker), file + ' missing ' + marker);
}
console.log('Production manifest, JS syntax and regression markers passed for ' + chunks.length + ' chunks.');
