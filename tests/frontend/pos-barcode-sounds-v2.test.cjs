const assert = require('node:assert/strict');
const fs = require('node:fs');
const crypto = require('node:crypto');
const vm = require('node:vm');
const test = require('node:test');
const source = fs.readFileSync('resources/src/views/app/pages/pos.vue','utf8');
const files = {
    success: ['success.mp3','add210aa001334037b5bfb3d82df4a1416e5c74a'],
    unknown: ['unknown.mp3','34d9af5a53d5e00f4d98ba827677120be2a64c48'],
    stock: ['out_of_stock.mp3','137fd88604c0d82195b95511aa45faa84ae4c6cc'],
    error: ['error.mp3','05a643508e3cdc60cd3b9981e32db5bc6e078379']
};
function method(name, globals = {}) {
    const start = source.indexOf('            ' + name + '(');
    assert.notEqual(start,-1);
    const rest = source.slice(start+12);
    return vm.runInNewContext('(function '+rest.slice(0,rest.indexOf('\n            },'))+'\n})',globals);
}
test('all four approved audio assets exist and match verified MP3 blobs', () => {
    for (const [status,[name,sha]] of Object.entries(files)) {
        const bytes=fs.readFileSync('public/audio/pos-v2/'+name);
        const actual=crypto.createHash('sha1').update('blob '+bytes.length+'\0').update(bytes).digest('hex');
        assert.equal(actual,sha);
        assert.match(source,new RegExp(status+': "/audio/pos-v2/'+name+'"' ));
    }
});
test('successful file playback schedules repeated scans without overlapping', async () => {
    const times=[];
    const ctx={state:'running',currentTime:10,destination:{},createBufferSource(){return {connect(){},disconnect(){},start(t){times.push(t)}}}};
    const state={_scanAudioContext:ctx,_scanAudioFiles:{success:'/audio/pos-v2/success.mp3'},_scanAudioBuffers:{success:Promise.resolve({duration:.3})},preloadScanSounds(){},playScanToneFallback(){assert.fail('unexpected fallback')}};
    const play=method('playScanFeedback',{setTimeout,clearTimeout,Promise});
    play.call(state,'success');
    play.call(state,'success');
    await state._scanAudioDispatch;
    assert.equal(times.length,2);
    assert.ok(times[1]>=times[0]+.3);
});
test('a missing decoded asset uses the matching fallback without blocking sales', async () => {
    const calls=[];
    const state={_scanAudioContext:{state:'running'},_scanAudioFiles:{stock:'/audio/pos-v2/out_of_stock.mp3'},_scanAudioBuffers:{stock:Promise.resolve(null)},preloadScanSounds(){},playScanToneFallback(ctx,status){calls.push(status)}};
    method('playScanFeedback',{setTimeout,clearTimeout,Promise}).call(state,'stock');
    await state._scanAudioDispatch;
    assert.deepEqual(calls,['stock']);
});
test('destroyed screen does not play stale sounds', async () => {
    const state={_scanAudioDisposed:true,preloadScanSounds(){assert.fail('disposed')}};
    method('playScanFeedback',{setTimeout,clearTimeout,Promise}).call(state,'success');
    assert.equal(state._scanAudioDispatch,undefined);
});
