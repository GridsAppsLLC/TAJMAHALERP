const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/pos.vue', 'utf8');

function handler(code, name, compiled) {
    const begin = compiled ? '"' + name + '",function ' + name + '(' : '            ' + name + '(';
    const start = code.indexOf(begin);
    assert.notEqual(start, -1);
    const fn = code.slice(start + (compiled ? ('"' + name + '",function ').length : 12));
    const end = fn.indexOf(compiled ? '\n}),' : '\n            },');
    assert.notEqual(end, -1);
    return vm.runInNewContext('(function ' + fn.slice(0, end) + '\n})');
}

for (const [label, code, compiled] of [['source',source,false]]) {
    const scan = handler(code,'Scan_Barcode',compiled);
    const submit = handler(code,'Submit_SearchProduct',compiled);
    function fixture(selectedIndex, exact, matches) {
        const calls = [];
        const state = {
            sale: {warehouse_id: 1},
            unlockScanAudio() {},
            $refs: {autocomplete: {core: {selectedIndex}}},
            search_selection: null,
            Submit_SearchProduct: submit,
            Find_Scanned_Product() { return exact; },
            Matches_Product_List() { return matches; },
            Clear_Search_Input() { calls.push('clear'); },
            Add_Scanned_Product(p) { calls.push(p.code); },
            Check_Unavailable_Barcode(c) { calls.push('unknown:' + c); }
        };
        return {state,calls,event:{target:{value:'123'},preventDefault(){calls.push('prevent');},stopPropagation(){calls.push('stop');}}};
    }
    test(label+' selected suggestion is not intercepted by barcode handler',()=>{
        const f=fixture(0,{code:'123'},true);
        scan.call(f.state,f.event);
        assert.deepEqual(f.calls,[]);
        submit.call(f.state,{code:'chosen'});
        assert.deepEqual(f.calls,['clear','chosen']);
    });
    test(label+' highlighted current name result is submitted exactly once',()=>{
        const f=fixture(0,null,true);
        f.state.search_selection={input:'123',result:{code:'chosen'}};
        scan.call(f.state,f.event);
        assert.deepEqual(f.calls,['prevent','stop','clear','chosen']);
    });
    test(label+' stale selection cannot override a new exact barcode',()=>{
        const f=fixture(-1,{code:'123'},false);
        f.state.search_selection={input:'old',result:{code:'wrong'}};
        scan.call(f.state,f.event);
        assert.deepEqual(f.calls,['prevent','stop','clear','123']);
    });
    test(label+' direct barcode still enters scan queue',()=>{
        const f=fixture(-1,{code:'123'},false);
        scan.call(f.state,f.event);
        assert.deepEqual(f.calls,['prevent','stop','clear','123']);
    });
    test(label+' name search remains with autocomplete, null submit ignored',()=>{
        const f=fixture(-1,null,true);
        scan.call(f.state,f.event);
        submit.call(f.state,null);
        assert.deepEqual(f.calls,[]);
    });
    test(label+' unknown barcode still handled',()=>{
        const f=fixture(-1,null,false);
        scan.call(f.state,f.event);
        assert.deepEqual(f.calls,['prevent','stop','clear','unknown:123']);
    });
}
