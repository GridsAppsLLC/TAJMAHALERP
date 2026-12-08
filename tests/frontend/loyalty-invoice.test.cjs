const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
for (const source of [
    'resources/src/views/app/pages/pos.vue',
    'resources/src/views/app/pages/sales/index_sale.vue',
    'resources/src/views/app/pages/sales/detail_sale.vue'
]) {
    test(source + ' exposes stored discount separately and hides zero', () => {
        const vue = fs.readFileSync(source, 'utf8');
        assert.match(vue, /v-if="(?:invoice_pos\.)?sale\.loyalty_discount > 0"/);
        assert.match(vue, />خصم نقاط<\/td>/);
        assert.doesNotMatch(vue, /خصم نقاط الولاء|Loyalty Points Discount/);
        assert.match(vue, /sale\.GrandTotal/);
    });
}
test('API and PDF use saved redemption and do not recompute totals', () => {
    const php = fs.readFileSync('app/Http/Controllers/SalesController.php', 'utf8');
    assert.equal((php.match(/\['loyalty_discount'\] = app\(RewardsService::class\)->redeemedValueForSale\(/g)||[]).length, 3);
    const pdf = fs.readFileSync('resources/views/pdf/sale_pdf.blade.php', 'utf8');
    assert.match(pdf, />خصم نقاط<\/span>/);
    assert.doesNotMatch(pdf, /خصم نقاط الولاء|Loyalty Points Discount/);
    assert.match(pdf, /\$sale\['GrandTotal'\]/);
});
