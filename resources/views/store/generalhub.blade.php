<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Taj Mahal Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --hub-blue: #2857e0;
            --hub-blue-dark: #14347e;
            --hub-green: #1cb672;
            --hub-orange: #f5a623;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --soft: #f8fafc;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: #fff;
        }

        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }
        img { max-width: 100%; display: block; }

        .wrap {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
        }

        .topbar {
            background: var(--hub-blue-dark);
            color: white;
            font-size: 13px;
        }

        .topbar-inner {
            min-height: 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255,255,255,.94);
            border-bottom: 1px solid var(--line);
            backdrop-filter: blur(14px);
        }

        .header-inner {
            min-height: 74px;
            display: grid;
            grid-template-columns: auto minmax(220px, 1fr) auto;
            align-items: center;
            gap: 20px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            letter-spacing: 0;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            color: white;
            background: linear-gradient(135deg, var(--hub-blue), var(--hub-green));
            box-shadow: 0 12px 28px rgba(40,87,224,.22);
        }

        .search {
            position: relative;
        }

        .search input {
            width: 100%;
            min-height: 46px;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 0 48px 0 16px;
            outline: none;
            background: var(--soft);
        }

        .search input:focus {
            border-color: rgba(40,87,224,.55);
            box-shadow: 0 0 0 4px rgba(40,87,224,.10);
            background: #fff;
        }

        .search button {
            position: absolute;
            right: 6px;
            top: 6px;
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 10px;
            background: var(--hub-blue);
            color: white;
            cursor: pointer;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .icon-btn {
            position: relative;
            width: 44px;
            height: 44px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
            color: var(--ink);
            cursor: pointer;
        }

        .badge {
            position: absolute;
            right: -7px;
            top: -7px;
            min-width: 21px;
            height: 21px;
            border-radius: 999px;
            background: var(--hub-orange);
            color: white;
            display: grid;
            place-items: center;
            font-size: 11px;
            font-weight: 800;
            border: 2px solid white;
        }

        .nav {
            border-bottom: 1px solid var(--line);
            background: #fff;
        }

        .nav-scroll {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 12px 0;
            scrollbar-width: none;
        }

        .nav-scroll::-webkit-scrollbar { display: none; }

        .cat-pill {
            white-space: nowrap;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 999px;
            padding: 9px 15px;
            color: #334155;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }

        .cat-pill.active {
            background: var(--hub-blue);
            border-color: var(--hub-blue);
            color: #fff;
        }

        .hero {
            padding: 28px 0 22px;
        }

        .hero-panel {
            min-height: 420px;
            border: 1px solid #dbeafe;
            border-radius: 28px;
            overflow: hidden;
            background: linear-gradient(135deg, #ebf3fe 0%, #f8fbff 52%, #e6f0ff 100%);
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(300px, .92fr);
            gap: 22px;
            align-items: center;
            padding: 46px;
            box-shadow: 0 18px 45px rgba(15,23,42,.06);
        }

        .eyebrow {
            width: fit-content;
            display: inline-flex;
            gap: 8px;
            align-items: center;
            color: var(--hub-blue);
            background: rgba(255,255,255,.78);
            border: 1px solid rgba(40,87,224,.18);
            border-radius: 999px;
            padding: 8px 13px;
            font-size: 13px;
            font-weight: 800;
        }

        .hero h1 {
            margin: 18px 0 14px;
            font-size: clamp(34px, 5vw, 58px);
            line-height: 1.04;
            letter-spacing: 0;
        }

        .hero h1 span { color: var(--hub-blue); }

        .hero p {
            max-width: 560px;
            margin: 0;
            color: #475569;
            line-height: 1.75;
            font-size: 16px;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 26px;
        }

        .btn {
            border: 0;
            border-radius: 14px;
            min-height: 48px;
            padding: 0 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 800;
            cursor: pointer;
        }

        .btn-primary {
            color: #fff;
            background: var(--hub-blue);
            box-shadow: 0 14px 28px rgba(40,87,224,.2);
        }

        .btn-secondary {
            color: #1e293b;
            background: #fff;
            border: 1px solid var(--line);
        }

        .hero-image {
            align-self: end;
            justify-self: center;
            width: min(100%, 520px);
            filter: drop-shadow(0 18px 26px rgba(15,23,42,.16));
        }

        .trust {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            padding: 18px;
            border: 1px solid var(--line);
            border-radius: 22px;
            box-shadow: 0 14px 35px rgba(15,23,42,.05);
        }

        .trust-item {
            display: flex;
            gap: 12px;
            align-items: center;
            min-width: 0;
        }

        .trust-icon {
            width: 44px;
            height: 44px;
            flex: 0 0 auto;
            border-radius: 13px;
            display: grid;
            place-items: center;
            color: var(--hub-blue);
            background: #eff6ff;
        }

        .trust h3 {
            margin: 0 0 3px;
            font-size: 14px;
        }

        .trust p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .section {
            padding: 36px 0;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 18px;
        }

        .section-head h2 {
            margin: 0;
            font-size: 25px;
            letter-spacing: 0;
        }

        .section-head p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 13px;
        }

        .category-card {
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 14px 9px;
            background: #fff;
            text-align: center;
            cursor: pointer;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }

        .category-card:hover {
            transform: translateY(-3px);
            border-color: rgba(40,87,224,.45);
            box-shadow: 0 16px 32px rgba(15,23,42,.08);
        }

        .category-card img {
            width: 66px;
            height: 66px;
            object-fit: contain;
            margin: 0 auto 10px;
            border-radius: 999px;
            background: #f1f5f9;
            padding: 8px;
        }

        .category-card span {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 800;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 20px;
            background: var(--soft);
            margin-bottom: 18px;
        }

        .select {
            min-height: 42px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            padding: 0 12px;
            color: #334155;
            outline: none;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }

        .product-card {
            min-width: 0;
            border: 1px solid var(--line);
            border-radius: 20px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 14px 32px rgba(15,23,42,.05);
            display: flex;
            flex-direction: column;
        }

        .product-media {
            position: relative;
            aspect-ratio: 1 / 1;
            background: #f8fafc;
            display: grid;
            place-items: center;
            overflow: hidden;
        }

        .product-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .22s ease;
        }

        .product-card:hover .product-media img {
            transform: scale(1.04);
        }

        .stock {
            position: absolute;
            left: 12px;
            top: 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.92);
            border: 1px solid var(--line);
            color: #166534;
            padding: 5px 9px;
            font-size: 11px;
            font-weight: 800;
        }

        .stock.out { color: #991b1b; }

        .product-body {
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }

        .product-name {
            margin: 0;
            min-height: 42px;
            font-size: 15px;
            line-height: 1.4;
            font-weight: 800;
        }

        .product-meta {
            color: var(--muted);
            font-size: 12px;
            min-height: 17px;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: auto;
        }

        .price {
            font-size: 18px;
            font-weight: 900;
            color: var(--hub-blue-dark);
        }

        .add-btn {
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 13px;
            color: #fff;
            background: var(--hub-blue);
            cursor: pointer;
            font-size: 21px;
            line-height: 1;
        }

        .promo-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .promo {
            position: relative;
            min-height: 190px;
            border-radius: 22px;
            overflow: hidden;
            color: #fff;
            display: flex;
            align-items: end;
            padding: 22px;
            background: #0f172a;
        }

        .promo img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: .74;
        }

        .promo:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(15,23,42,.08), rgba(15,23,42,.78));
        }

        .promo-content {
            position: relative;
            z-index: 1;
        }

        .promo h3 {
            margin: 0 0 7px;
            font-size: 22px;
        }

        .promo p {
            margin: 0;
            color: rgba(255,255,255,.82);
            font-size: 13px;
        }

        .drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(15,23,42,.42);
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease;
        }

        .drawer {
            position: fixed;
            right: 0;
            top: 0;
            bottom: 0;
            z-index: 41;
            width: min(420px, 100%);
            background: #fff;
            transform: translateX(102%);
            transition: transform .22s ease;
            display: flex;
            flex-direction: column;
            box-shadow: -20px 0 45px rgba(15,23,42,.18);
        }

        body.cart-open .drawer-backdrop {
            opacity: 1;
            pointer-events: auto;
        }

        body.cart-open .drawer {
            transform: translateX(0);
        }

        .drawer-head,
        .drawer-foot {
            padding: 18px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .drawer-foot {
            border-top: 1px solid var(--line);
            border-bottom: 0;
            display: block;
        }

        .drawer-body {
            flex: 1;
            overflow: auto;
            padding: 16px;
        }

        .cart-row {
            display: grid;
            grid-template-columns: 68px minmax(0,1fr) auto;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--line);
        }

        .cart-row img {
            width: 68px;
            height: 68px;
            border-radius: 14px;
            object-fit: cover;
            background: var(--soft);
        }

        .qty {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--line);
            border-radius: 999px;
            overflow: hidden;
            margin-top: 8px;
        }

        .qty button {
            width: 30px;
            height: 28px;
            border: 0;
            background: #fff;
            cursor: pointer;
        }

        .qty span {
            min-width: 28px;
            text-align: center;
            font-weight: 800;
            font-size: 12px;
        }

        .empty,
        .loading {
            padding: 40px 16px;
            border: 1px dashed #cbd5e1;
            border-radius: 20px;
            text-align: center;
            color: var(--muted);
            background: var(--soft);
        }

        .footer {
            margin-top: 36px;
            padding: 34px 0;
            color: #cbd5e1;
            background: #0f172a;
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: center;
        }

        .footer strong { color: #fff; }

        @media (max-width: 980px) {
            .header-inner {
                grid-template-columns: 1fr auto;
            }

            .search {
                grid-column: 1 / -1;
                order: 3;
                padding-bottom: 12px;
            }

            .hero-panel {
                grid-template-columns: 1fr;
                padding: 30px;
            }

            .trust {
                grid-template-columns: repeat(2, 1fr);
            }

            .category-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            .grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .promo-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 580px) {
            .wrap { width: min(100% - 22px, 1180px); }
            .topbar-inner { justify-content: center; text-align: center; }
            .topbar-inner span:last-child { display: none; }
            .brand strong { font-size: 14px; }
            .hero { padding-top: 18px; }
            .hero-panel { border-radius: 22px; padding: 22px; min-height: auto; }
            .hero p { font-size: 14px; }
            .trust { grid-template-columns: 1fr; }
            .category-grid { grid-template-columns: repeat(2, 1fr); }
            .grid { gap: 12px; }
            .product-body { padding: 12px; }
            .product-name { font-size: 13px; min-height: 38px; }
            .price { font-size: 15px; }
            .add-btn { width: 38px; height: 38px; }
            .footer-inner { display: block; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="wrap topbar-inner">
            <span>Free delivery on selected orders</span>
            <span>Secure checkout | Real-time Taj Mahal catalog</span>
        </div>
    </div>

    <header class="header">
        <div class="wrap header-inner">
            <a class="brand" href="{{ route('store.generalhub') }}" aria-label="Taj Mahal Store">
                <span class="brand-mark">TM</span>
                <strong>Taj Mahal Store</strong>
            </a>

            <form class="search" id="searchForm">
                <input id="searchInput" type="search" placeholder="Search products, categories, codes..." autocomplete="off">
                <button type="submit" aria-label="Search">⌕</button>
            </form>

            <div class="actions">
                <button class="icon-btn" type="button" id="cartButton" aria-label="Open cart">
                    🛒
                    <span class="badge" id="cartCount">0</span>
                </button>
            </div>
        </div>
    </header>

    <nav class="nav">
        <div class="wrap nav-scroll" id="categoryNav">
            <button class="cat-pill active" data-category="">All Departments</button>
        </div>
    </nav>

    <main>
        <section class="hero">
            <div class="wrap">
                <div class="hero-panel">
                    <div>
                        <div class="eyebrow">Multi-category department store</div>
                        <h1>Everything you need, <span>all in one place</span></h1>
                        <p>Browse Taj Mahal products through the live public catalog API. Products, prices, stock, and categories come directly from your current backend.</p>
                        <div class="hero-actions">
                            <button class="btn btn-primary" type="button" data-scroll-products>Shop Now</button>
                            <button class="btn btn-secondary" type="button" id="clearFiltersButton">View All Deals</button>
                        </div>
                    </div>
                    <img class="hero-image" src="{{ asset('images/themes/generalhub/hero-products.jpg') }}" alt="Featured products">
                </div>
            </div>
        </section>

        <section>
            <div class="wrap trust">
                <div class="trust-item">
                    <div class="trust-icon">✓</div>
                    <div><h3>Live Catalog</h3><p>Connected to /api/v1</p></div>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">↻</div>
                    <div><h3>Fresh Stock</h3><p>Stock from warehouses</p></div>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">₪</div>
                    <div><h3>Real Prices</h3><p>Final customer pricing</p></div>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">⚑</div>
                    <div><h3>Fast Storefront</h3><p>Built on Taj Mahal</p></div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2>Shop by Category</h2>
                        <p>Choose a department from your current category tree.</p>
                    </div>
                </div>
                <div class="category-grid" id="categoryGrid"></div>
            </div>
        </section>

        <section class="section">
            <div class="wrap">
                <div class="promo-grid">
                    <article class="promo">
                        <img src="{{ asset('images/themes/generalhub/promo-summer-sale.jpg') }}" alt="">
                        <div class="promo-content"><h3>Season Picks</h3><p>Fresh products from your live catalog.</p></div>
                    </article>
                    <article class="promo">
                        <img src="{{ asset('images/themes/generalhub/promo-smart-home.jpg') }}" alt="">
                        <div class="promo-content"><h3>Smart Finds</h3><p>Explore electronics, home, and daily essentials.</p></div>
                    </article>
                    <article class="promo">
                        <img src="{{ asset('images/themes/generalhub/promo-beauty-picks.jpg') }}" alt="">
                        <div class="promo-content"><h3>Popular Now</h3><p>Discover products customers can order today.</p></div>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="productsSection">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2 id="productsTitle">Featured Products</h2>
                        <p id="productsSubtitle">Loading Taj Mahal products...</p>
                    </div>
                </div>

                <div class="toolbar">
                    <select class="select" id="sortSelect" aria-label="Sort products">
                        <option value="newest">Newest</option>
                        <option value="name">Name</option>
                        <option value="price_asc">Price low to high</option>
                        <option value="price_desc">Price high to low</option>
                    </select>
                    <select class="select" id="stockSelect" aria-label="Stock filter">
                        <option value="">All products</option>
                        <option value="1">In stock only</option>
                    </select>
                </div>

                <div class="grid" id="productsGrid"></div>
                <div class="loading" id="loadingState">Loading products...</div>
                <div class="empty" id="emptyState" hidden>No products found for this view.</div>
                <div style="display:flex; justify-content:center; margin-top:24px;">
                    <button class="btn btn-secondary" type="button" id="loadMoreButton" hidden>Load More</button>
                </div>
            </div>
        </section>
    </main>

    <div class="drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="drawer" aria-label="Shopping cart">
        <div class="drawer-head">
            <strong>Your Cart</strong>
            <button class="icon-btn" type="button" id="closeCartButton" aria-label="Close cart">×</button>
        </div>
        <div class="drawer-body" id="cartItems"></div>
        <div class="drawer-foot">
            <div style="display:flex; justify-content:space-between; margin-bottom:14px;">
                <strong>Total</strong>
                <strong id="cartTotal">ILS 0.00</strong>
            </div>
            <button class="btn btn-primary" type="button" style="width:100%;" id="checkoutButton">Continue Checkout</button>
        </div>
    </aside>

    <footer class="footer">
        <div class="wrap footer-inner">
            <strong>Taj Mahal Store</strong>
            <span>GeneralHub MegaStore theme connected to Taj Mahal API v1.</span>
        </div>
    </footer>

    <script>
        const api = {
            categories: "{{ url('/api/v1/categories') }}",
            products: "{{ url('/api/v1/products') }}"
        };

        const themeImages = [
            "{{ asset('images/themes/generalhub/cat-electronics.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-fashion.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-home.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-beauty.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-accessories.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-sports.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-toys.jpg') }}",
            "{{ asset('images/themes/generalhub/cat-essentials.jpg') }}"
        ];

        const fallbackProductImage = "{{ asset('images/themes/generalhub/hero-products.jpg') }}";
        const state = {
            page: 1,
            perPage: 12,
            hasMore: false,
            loading: false,
            categoryId: "",
            categoryName: "",
            search: "",
            sort: "newest",
            inStock: "",
            products: [],
            cart: JSON.parse(localStorage.getItem("tajmahal_cart") || "[]")
        };

        const money = (value, currency = "ILS") => {
            const amount = Number(value || 0);
            return `${currency} ${amount.toFixed(2)}`;
        };

        const escapeText = (value) => String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");

        async function fetchJson(url) {
            const response = await fetch(url, { headers: { "Accept": "application/json" } });
            if (!response.ok) throw new Error(`Request failed: ${response.status}`);
            return response.json();
        }

        function buildProductUrl(page) {
            const params = new URLSearchParams({
                page: page,
                per_page: state.perPage,
                sort: state.sort
            });

            if (state.categoryId) params.set("category_id", state.categoryId);
            if (state.search) params.set("search", state.search);
            if (state.inStock) params.set("in_stock", state.inStock);

            return `${api.products}?${params.toString()}`;
        }

        async function loadCategories() {
            try {
                const payload = await fetchJson(api.categories);
                const categories = Array.isArray(payload.data) ? payload.data : [];
                renderCategories(categories);
            } catch (error) {
                document.getElementById("categoryGrid").innerHTML = `<div class="empty">Categories could not be loaded.</div>`;
            }
        }

        async function loadProducts({ append = false } = {}) {
            if (state.loading) return;
            state.loading = true;
            document.getElementById("loadingState").hidden = append;
            document.getElementById("emptyState").hidden = true;
            document.getElementById("loadMoreButton").hidden = true;

            try {
                const payload = await fetchJson(buildProductUrl(state.page));
                const products = Array.isArray(payload.data) ? payload.data : [];
                state.products = append ? state.products.concat(products) : products;
                state.hasMore = Boolean(payload.meta && payload.meta.has_more);
                renderProducts();
            } catch (error) {
                document.getElementById("productsGrid").innerHTML = "";
                document.getElementById("emptyState").hidden = false;
                document.getElementById("emptyState").textContent = "Products could not be loaded from the API.";
            } finally {
                state.loading = false;
                document.getElementById("loadingState").hidden = true;
                document.getElementById("loadMoreButton").hidden = !state.hasMore;
                updateTitles();
            }
        }

        function renderCategories(categories) {
            const nav = document.getElementById("categoryNav");
            const grid = document.getElementById("categoryGrid");

            const navButtons = categories.map((category) =>
                `<button class="cat-pill" data-category="${category.id}" data-name="${escapeText(category.name)}">${escapeText(category.name)}</button>`
            ).join("");

            nav.innerHTML = `<button class="cat-pill active" data-category="" data-name="">All Departments</button>${navButtons}`;

            grid.innerHTML = categories.slice(0, 8).map((category, index) => `
                <button class="category-card" type="button" data-category="${category.id}" data-name="${escapeText(category.name)}">
                    <img src="${themeImages[index % themeImages.length]}" alt="">
                    <span>${escapeText(category.name)}</span>
                </button>
            `).join("") || `<div class="empty">No categories available yet.</div>`;
        }

        function renderProducts() {
            const grid = document.getElementById("productsGrid");
            const empty = document.getElementById("emptyState");

            if (!state.products.length) {
                grid.innerHTML = "";
                empty.hidden = false;
                return;
            }

            empty.hidden = true;
            grid.innerHTML = state.products.map((product) => {
                const image = product.image || fallbackProductImage;
                const inStock = Boolean(product.in_stock);
                const stockLabel = inStock ? "In stock" : "Out of stock";
                const category = product.category ? product.category.name : "";

                return `
                    <article class="product-card">
                        <div class="product-media">
                            <span class="stock ${inStock ? "" : "out"}">${stockLabel}</span>
                            <img src="${escapeText(image)}" alt="${escapeText(product.name)}" loading="lazy">
                        </div>
                        <div class="product-body">
                            <p class="product-meta">${escapeText(category || product.code || "")}</p>
                            <h3 class="product-name">${escapeText(product.name)}</h3>
                            <div class="price-row">
                                <span class="price">${money(product.final_price, product.currency)}</span>
                                <button class="add-btn" type="button" data-add="${product.id}" ${inStock ? "" : "disabled"} aria-label="Add ${escapeText(product.name)}">+</button>
                            </div>
                        </div>
                    </article>
                `;
            }).join("");
        }

        function updateTitles() {
            const title = document.getElementById("productsTitle");
            const subtitle = document.getElementById("productsSubtitle");
            title.textContent = state.categoryName || (state.search ? "Search Results" : "Featured Products");
            subtitle.textContent = `${state.products.length} product${state.products.length === 1 ? "" : "s"} loaded from Taj Mahal API`;
        }

        function setCategory(id, name) {
            state.categoryId = id || "";
            state.categoryName = name || "";
            state.page = 1;
            document.querySelectorAll("[data-category]").forEach((button) => {
                button.classList.toggle("active", String(button.dataset.category || "") === String(state.categoryId));
            });
            loadProducts();
            document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
        }

        function addToCart(productId) {
            const product = state.products.find((item) => String(item.id) === String(productId));
            if (!product) return;

            const existing = state.cart.find((item) => String(item.id) === String(product.id));
            if (existing) {
                existing.qty += 1;
            } else {
                state.cart.push({
                    id: product.id,
                    name: product.name,
                    image: product.image || fallbackProductImage,
                    price: Number(product.final_price || product.price || 0),
                    currency: product.currency || "ILS",
                    qty: 1
                });
            }

            saveCart();
            document.body.classList.add("cart-open");
        }

        function saveCart() {
            localStorage.setItem("tajmahal_cart", JSON.stringify(state.cart));
            renderCart();
        }

        function renderCart() {
            const count = state.cart.reduce((sum, item) => sum + item.qty, 0);
            const total = state.cart.reduce((sum, item) => sum + item.qty * item.price, 0);
            const currency = state.cart[0] ? state.cart[0].currency : "ILS";

            document.getElementById("cartCount").textContent = count;
            document.getElementById("cartTotal").textContent = money(total, currency);

            document.getElementById("cartItems").innerHTML = state.cart.length ? state.cart.map((item) => `
                <div class="cart-row">
                    <img src="${escapeText(item.image)}" alt="">
                    <div>
                        <strong>${escapeText(item.name)}</strong>
                        <div style="color:#64748b; font-size:13px; margin-top:4px;">${money(item.price, item.currency)}</div>
                        <div class="qty">
                            <button type="button" data-qty="${item.id}" data-delta="-1">-</button>
                            <span>${item.qty}</span>
                            <button type="button" data-qty="${item.id}" data-delta="1">+</button>
                        </div>
                    </div>
                    <button class="icon-btn" type="button" data-remove="${item.id}" aria-label="Remove item">×</button>
                </div>
            `).join("") : `<div class="empty">Your cart is empty.</div>`;
        }

        document.addEventListener("click", (event) => {
            const categoryButton = event.target.closest("[data-category]");
            if (categoryButton) {
                setCategory(categoryButton.dataset.category, categoryButton.dataset.name);
            }

            const addButton = event.target.closest("[data-add]");
            if (addButton) {
                addToCart(addButton.dataset.add);
            }

            const qtyButton = event.target.closest("[data-qty]");
            if (qtyButton) {
                const item = state.cart.find((cartItem) => String(cartItem.id) === String(qtyButton.dataset.qty));
                if (item) {
                    item.qty += Number(qtyButton.dataset.delta);
                    state.cart = state.cart.filter((cartItem) => cartItem.qty > 0);
                    saveCart();
                }
            }

            const removeButton = event.target.closest("[data-remove]");
            if (removeButton) {
                state.cart = state.cart.filter((item) => String(item.id) !== String(removeButton.dataset.remove));
                saveCart();
            }

            if (event.target.matches("[data-scroll-products]")) {
                document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
            }
        });

        document.getElementById("searchForm").addEventListener("submit", (event) => {
            event.preventDefault();
            state.search = document.getElementById("searchInput").value.trim();
            state.page = 1;
            loadProducts();
            document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
        });

        document.getElementById("sortSelect").addEventListener("change", (event) => {
            state.sort = event.target.value;
            state.page = 1;
            loadProducts();
        });

        document.getElementById("stockSelect").addEventListener("change", (event) => {
            state.inStock = event.target.value;
            state.page = 1;
            loadProducts();
        });

        document.getElementById("loadMoreButton").addEventListener("click", () => {
            state.page += 1;
            loadProducts({ append: true });
        });

        document.getElementById("clearFiltersButton").addEventListener("click", () => {
            state.categoryId = "";
            state.categoryName = "";
            state.search = "";
            document.getElementById("searchInput").value = "";
            state.page = 1;
            loadProducts();
        });

        document.getElementById("cartButton").addEventListener("click", () => document.body.classList.add("cart-open"));
        document.getElementById("closeCartButton").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("drawerBackdrop").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("checkoutButton").addEventListener("click", () => alert("Cart is ready. Checkout API can be connected next."));

        renderCart();
        loadCategories();
        loadProducts();
    </script>
</body>
</html>
