const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync('resources/src/views/app/pages/reports/item_report.vue', 'utf8');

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

for (const [suffix, direction, arrow] of [['Desc', 'desc', '↓']]) {
    const name = 'Sort_Out_Qty_' + suffix;
    test('source ' + direction + ' action resets page and preserves filters', () => {
        const match = source.match(new RegExp(name + '\\(\\)\\s*\\{([\\s\\S]*?)\\n        \\},'));
        assert.ok(match, 'source method exists');
        exercise(vm.runInNewContext('(function(){' + match[1] + '})'), direction);
        assert.ok(source.includes('@click="' + name + '()"'));
        assert.ok(source.includes('{{ $t("out_qty") }} ' + arrow));
    });
}

test('only the original outgoing quantity shortcut is rendered', () => {
    assert.equal((source.match(/@click="Sort_Out_Qty_Desc\(\)"/g) || []).length, 1);
    assert.doesNotMatch(source, /Sort_Out_Qty_Asc/);
});
