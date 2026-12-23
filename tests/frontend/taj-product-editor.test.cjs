const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
for (const file of ['Add_product.vue', 'Edit_product.vue']) {
    test(file + ' displays a specific catalog validation message', () => {
        const source = fs.readFileSync('resources/src/views/app/pages/products/' + file, 'utf8');
        assert.match(source, /const fieldError = errors\.catalog_options \|\| errors\.name/);
        assert.match(source, /const message = fieldError \? fieldError\[0\] : this\.\$t\("InvalidData"\)/);
        assert.match(source, /this\.makeToast\("danger", message, this\.\$t\("Failed"\)\)/);
    });
}
