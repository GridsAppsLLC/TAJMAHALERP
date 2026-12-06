const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/take/cash_additions.vue', 'utf8');
const bundle = fs.readFileSync('public/js/bundle/cash_additions.js', 'utf8');
const php = fs.readFileSync('app/Http/Controllers/CashAdditionController.php', 'utf8');
for (const [name, code, pattern] of [
    ['source', source, /onSortChange\(params\)\s*\{([\s\S]*?)\n        \},/],
    ['bundle', bundle, /onSortChange:function onSortChange\(params\)\{([\s\S]*?this\.loadCashAdditions\(\);)\n\},/]
]) {
    test(name + ' amount sort resets page without clearing filters', () => {
        const match = code.match(pattern);
        assert.ok(match);
        const sort = vm.runInNewContext('(function(params){' + match[1] + '})');
        for (const direction of ['asc', 'desc']) {
            let calls = 0;
            const state = { serverParams: {page: 4}, search: 'sample', limit: 25, loadCashAdditions(){ calls++; } };
            sort.call(state, [{field: 'signed_amount', type: direction}]);
            assert.equal(state.serverParams.page, 1);
            assert.equal(state.serverParams.sort.field, 'signed_amount');
            assert.equal(state.serverParams.sort.type, direction);
            assert.equal(state.search, 'sample');
            assert.equal(state.limit, 25);
            assert.equal(calls, 1);
        }
        assert.ok(code.includes('↑') && code.includes('↓'));
        assert.ok(code.includes('sortSignedAmount'));
    });
}
test('backend uses signed amount and a fixed direction allowlist', () => {
    assert.ok(php.includes("CASE WHEN type = 'deduction' THEN -amount ELSE amount END"));
    assert.ok(php.includes("$request->SortType === 'asc' ? 'asc' : 'desc'"));
    assert.ok(php.includes("$order === 'signed_amount'"));
});
