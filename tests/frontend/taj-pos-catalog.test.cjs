const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
const sidebar = fs.readFileSync('resources/src/containers/layouts/largeSidebar/Sidebar.vue','utf8');
const router = fs.readFileSync('resources/src/router.js','utf8');
const page = fs.readFileSync('resources/src/views/app/pages/store_catalog/index.vue','utf8');
const controller = fs.readFileSync('app/Http/Controllers/UserController.php','utf8');

test('POS catalog is its own permission-restricted sidebar route', () => {
    assert.match(sidebar, /v-if="currentUserPermissions && currentUserPermissions\.includes\('taj_catalog_manage'\)"/);
    assert.match(sidebar, /to="\/app\/store-catalog"/);
    assert.match(router, /name: "taj_catalog_management",\s*path: "\/app\/store-catalog"/);
    assert.match(page, /frameUrl: '\/store-management\/catalog\?embed=pos'/);
    assert.match(page, /includes\('taj_catalog_manage'\)/);
    assert.match(page, /frame\.contentWindow\.location\.pathname !== '\/store-management\/catalog'/);
});

test('catalog menu capability is derived only for active admins with available catalog', () => {
    assert.match(controller, /return in_array\(\$permission, \['financial_categories_admin', 'taj_catalog_manage'\], true\)/);
    assert.match(controller, /if \(Auth::user\(\)->hasAdminFeatureAccess\(\)\) \{[\s\S]*?if \(Auth::user\(\)->statut && \\App\\Services\\TajCatalog::manageable\(\)\) \{\s*\$permissions->push\('taj_catalog_manage'\)/);
});
