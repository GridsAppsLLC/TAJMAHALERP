const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
const page = fs.readFileSync('resources/src/views/app/pages/store_catalog/index.vue','utf8');
const panel = fs.readFileSync('resources/src/views/app/pages/products/TajProductFields.vue','utf8');
test('POS catalog follows the active locale and keeps current tab and query', () => {
    assert.match(page, /catalogLocale\(\) \{\s*return this\.\$i18n\.locale === 'ar' \? 'ar' : 'en';/);
    assert.match(page, /watch: \{\s*catalogLocale\(\) \{\s*this\.syncLocale\(\)/);
    assert.match(page, /url\.searchParams\.set\('lang', this\.catalogLocale\)/);
    assert.match(page, /raw = frame\.contentWindow\.location\.href/);
});
test('POS product metadata labels and errors follow active locale', () => {
    assert.match(panel, /item\[this\.catalogLocale\]/);
    assert.match(panel, /TajCatalogFieldsSummary/);
    for (const file of ['Add_product.vue','Edit_product.vue']) {
        const source = fs.readFileSync('resources/src/views/app/pages/products/'+file,'utf8');
        assert.match(source, /self\.data\.set\("catalog_locale", self\.\$i18n\.locale === "ar" \? "ar" : "en"\)/);
    }
});
