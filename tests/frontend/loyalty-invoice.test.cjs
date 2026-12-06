const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
for (const [source, bundle] of [
    ['resources/src/views/app/pages/pos.vue', 'public/js/bundle/pos.js'],
    ['resources/src/views/app/pages/sales/index_sale.vue', 'public/js/bundle/index_sales.js'],
    ['resources/src/views/app/pages/sales/detail_sale.vue', 'public/js/bundle/detail_sale.js']
]) {
    test(source + ' exposes stored discount separately and hides zero', () => {
        const vue = fs.readFileSync(source, 'utf8');
        const js = fs.readFileSync(bundle, 'utf8');
        assert.match(vue, /v-if="(?:invoice_pos\.)?sale\.loyalty_discount > 0"/);
        assert.match(vue, /Loyalty Points Discount/);
        assert.match(js, /loyalty_discount>0\?/);
        assert.match(js, /Loyalty Points Discount/);
        assert.match(vue, /sale\.GrandTotal/);
        assert.doesNotThrow(() => new Function(js));
    });
}
test('API and PDF use saved redemption and do not recompute totals', () => {
    const php = fs.readFileSync('app/Http/Controllers/SalesController.php', 'utf8');
    assert.equal((php.match(/\['loyalty_discount'\] = app\(RewardsService::class\)->redeemedValueForSale\(/g)||[]).length, 3);
    const pdf = fs.readFileSync('resources/views/pdf/sale_pdf.blade.php', 'utf8');
    assert.match(pdf, /Loyalty Points Discount/);
    assert.match(pdf, /\$sale\['GrandTotal'\]/);
});
