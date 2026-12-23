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
    assert.ok(fs.statSync(file).isFile(), file + ' is missing');
    if (file !== 'public/css/globals.css' || fs.statSync('resources/src/assets/styles/sass/globals/globals.scss').size > 0) {
        assert.ok(fs.statSync(file).size > 0, file + ' is empty');
    }
}
// Laravel Mix 5 emits /js//main.min.js and /js//login.min.js.
const normalize = value => value.split('?')[0].replace(/\/{2,}/g, '/');
const manifest = Object.fromEntries(Object.entries(JSON.parse(fs.readFileSync('public/mix-manifest.json', 'utf8'))).map(([key, value]) => [normalize(key), normalize(value)]));
for (const asset of ['/js/main.min.js', '/js/login.min.js', '/css/globals.css']) {
    assert.ok(Object.prototype.hasOwnProperty.call(manifest, asset), 'Missing manifest asset ' + asset);
    const resolved = manifest[asset];
    assert.equal(resolved, asset, 'Unexpected manifest mapping for ' + asset);
    assert.ok(fs.statSync(path.join('public', resolved)).isFile(), 'Missing emitted file ' + resolved);
}
const dir = 'public/js/bundle';
const chunks = fs.readdirSync(dir).filter(file => file.endsWith('.js'));
assert.ok(chunks.length > 0, 'No lazy-loaded JS chunks generated');
for (const file of [...required.filter(file => file.endsWith('.js')), ...chunks.map(file => path.join(dir, file))]) {
    execFileSync(process.execPath, ['--check', file], {stdio: 'inherit'});
}
const checks = {
    'taj_catalog_management.js': ['taj_catalog_manage', '/store-management/catalog?embed=pos', 'data-taj-catalog'],
    'largeSidebar.js': ['/app/store-catalog', 'taj_catalog_manage'],
    'cash_additions.js': ['signed_amount', 'scrollTableBy'],
    'item_report.js': ['Sort_Out_Qty_Desc'],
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
