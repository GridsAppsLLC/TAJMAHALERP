const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/shared/horizontalTableScroll.js','utf8');
const mixin = vm.runInNewContext('(' + source.slice(source.indexOf('export default {') + 15).trim().replace(/;$/, '') + ')');
test('top arrows move horizontally and synchronize bottom scroll', () => {
    const table = {scrollLeft:100,clientWidth:200};
    const top = {scrollLeft:100};
    const state = {_tableScrollElement:table,$refs:{topScrollbar:top},syncTopFromTable:mixin.methods.syncTopFromTable};
    mixin.methods.scrollTableBy.call(state,1);
    assert.equal(table.scrollLeft,230);
    assert.equal(top.scrollLeft,230);
    mixin.methods.scrollTableBy.call(state,-1);
    assert.equal(table.scrollLeft,100);
    assert.equal(top.scrollLeft,100);
    mixin.methods.syncTableFromTop.call(state,{target:{scrollLeft:60}});
    assert.equal(table.scrollLeft,60);
});
test('both requested views expose horizontal controls', () => {
    for (const path of ['take/cash_additions.vue','reports/item_report.vue']) {
        const vue=fs.readFileSync('resources/src/views/app/pages/'+path,'utf8');
        assert.match(vue, /@click="scrollTableBy\(-1\)"/);
        assert.match(vue, /@click="scrollTableBy\(1\)"/);
        assert.match(vue, /@scroll="syncTableFromTop"/);
    }
});
