const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync('resources/src/views/app/pages/reports/item_report.vue', 'utf8');
const bundle = fs.readFileSync('public/js/bundle/item_report.js', 'utf8');

function exercise(method, direction) {
    const calls = [];
    const state = {
        serverParams: { page: 4, perPage: 50, sort: { field: 'id', type: 'desc' } },
        search: 'sample',
        Filter_Name: 'sample name',
        Filter_date_from: '2026-12-01',
        Filter_date_to: '2026-12-31',
        updateParams(params) {
            this.serverParams = Object.assign({}, this.serverParams, params);
        },
        Get_Items(page) { calls.push(page); }
    };
    method.call(state);
    assert.equal(state.serverParams.sort.field, 'out_qty');
    assert.equal(state.serverParams.sort.type, direction);
    assert.equal(state.serverParams.page, 1);
    assert.equal(state.serverParams.perPage, 50);
    assert.equal(state.search, 'sample');
    assert.equal(state.Filter_Name, 'sample name');
    assert.equal(state.Filter_date_from, '2026-12-01');
    assert.equal(state.Filter_date_to, '2026-12-31');
    assert.deepEqual(calls, [1]);
}

for (const [suffix, direction, arrow] of [['Asc', 'asc', '↑'], ['Desc', 'desc', '↓']]) {
    const name = 'Sort_Out_Qty_' + suffix;
    test('source ' + direction + ' action resets page and preserves filters', () => {
        const match = source.match(new RegExp(name + '\\(\\)\\s*\\{([\\s\\S]*?)\\n        \\},'));
        assert.ok(match, 'source method exists');
        exercise(vm.runInNewContext('(function(){' + match[1] + '})'), direction);
        assert.ok(source.includes('@click="' + name + '()"'));
        assert.ok(source.includes('{{ $t("out_qty") }} ' + arrow));
    });
    test('served bundle ' + direction + ' action matches source', () => {
        const match = bundle.match(new RegExp(name + ':function ' + name + '\\(\\)\\{([\\s\\S]*?this\\.Get_Items\\(1\\);)\\n\\},'));
        assert.ok(match, 'bundle method exists');
        exercise(vm.runInNewContext('(function(){' + match[1] + '})'), direction);
        assert.ok(bundle.includes('return _vm.' + name + '();'));
        assert.ok(bundle.includes('_vm._s(_vm.$t("out_qty"))+" ' + arrow));
    });
}
