<?php

return [
    'enabled' => env('TAJ_CATALOG_ENABLED', false),
    // Editorial collection covers; explicitly uploaded covers take precedence.
    'collection_covers' => [
        'New arrivals' => 'images/store/collection-new-arrivals.webp',
        'Best sellers' => 'images/store/collection-best-sellers.webp',
        'Last piece' => 'images/store/collection-last-piece.webp',
        'Under 50 ILS' => 'images/store/collection-under-50.webp',
        'Under 100 ILS' => 'images/store/collection-under-100.webp',
    ],
    'fields' => [
        'season' => ['الموسم', 'Season', 'صيفي|شتوي|ربيعي|خريفي|جميع المواسم', 'Summer|Winter|Spring|Autumn|All seasons'],
        'fabric' => ['الخامة', 'Fabric', 'قطن|كتان|صوف|جينز|جلد|ساتان|مخمل|بوليستر|شيفون|حرير|فرو|شمواه', 'Cotton|Linen|Wool|Denim|Leather|Satin|Velvet|Polyester|Chiffon|Silk|Fur|Suede'],
        'fit' => ['القصة', 'Fit', 'ضيق|عادي|واسع|أوفر سايز', 'Slim|Regular|Loose|Oversized'],
        'length' => ['الطول', 'Length', 'قصير|متوسط|طويل', 'Short|Medium|Long'],
        'sleeves' => ['الأكمام', 'Sleeves', 'بدون أكمام|قصيرة|ثلاثة أرباع|طويلة', 'Sleeveless|Short|Three-quarter|Long'],
        'occasion' => ['المناسبة', 'Occasion', 'يومي|رسمي|سهرة|رياضي|منزلي', 'Everyday|Formal|Evening|Sports|Home'],
        'pattern' => ['النقشة', 'Pattern', 'سادة|مخطط|كاروهات|مورد|مطبوع|حيواني', 'Solid|Striped|Checked|Floral|Printed|Animal'],
        'collection' => ['المجموعات', 'Collections', 'وصل حديثاً|الأكثر مبيعاً|الأكثر طلباً|التخفيضات|تصفية نهائية|آخر قطعة|عاد للمخزون|تشكيلة الصيف|تشكيلة الشتاء|تشكيلة رمضان|تشكيلة العيد|تشكيلة المحجبات|المقاسات الكبيرة|أساسيات الخزانة|إطلالة كاملة|أقل من 50 شيكل|أقل من 100 شيكل|عروض خاصة بالأونلاين', 'New arrivals|Best sellers|Trending|Sale|Outlet|Last piece|Back in stock|Summer collection|Winter collection|Ramadan|Eid|Modest wear|Plus size|Basics|Shop the look|Under 50 ILS|Under 100 ILS|Online exclusives'],
    ],
];
