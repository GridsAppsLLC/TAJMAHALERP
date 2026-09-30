<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Taj Mahal Fashion Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Playfair+Display:ital,wght@1,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #f97316;
            --accent-dark: #ea580c;
            --dark: #111827;
            --cream: #fff7ed;
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f9fafb;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: #fff;
        }

        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }
        button { cursor: pointer; }
        img { max-width: 100%; display: block; }

        .wrap {
            width: min(1200px, calc(100% - 32px));
            margin: 0 auto;
        }

        .notice {
            background: var(--dark);
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .notice-inner {
            min-height: 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(255, 255, 255, .95);
            border-bottom: 1px solid var(--line);
            backdrop-filter: blur(14px);
        }

        .header-inner {
            min-height: 76px;
            display: grid;
            grid-template-columns: auto minmax(220px, 1fr) auto;
            align-items: center;
            gap: 22px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 900;
            letter-spacing: 0;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--dark);
            box-shadow: 0 16px 30px rgba(17, 24, 39, .18);
        }

        .brand small {
            display: block;
            margin-top: 2px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .search { position: relative; }
        .search input {
            width: 100%;
            min-height: 48px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
            outline: none;
            padding: 0 52px 0 18px;
        }

        .search input:focus {
            border-color: rgba(249, 115, 22, .55);
            box-shadow: 0 0 0 4px rgba(249, 115, 22, .12);
            background: #fff;
        }

        .search button {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 999px;
            background: var(--accent);
            color: #fff;
            font-weight: 900;
        }

        .icon-btn {
            position: relative;
            width: 46px;
            height: 46px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--dark);
            display: inline-grid;
            place-items: center;
            font-weight: 900;
        }

        .badge {
            position: absolute;
            right: -5px;
            top: -6px;
            min-width: 22px;
            height: 22px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: var(--accent);
            border: 2px solid #fff;
            color: #fff;
            font-size: 11px;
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
            flex: 0 0 auto;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 999px;
            padding: 9px 16px;
            color: #374151;
            font-size: 13px;
            font-weight: 900;
        }

        .cat-pill.active {
            background: var(--dark);
            border-color: var(--dark);
            color: #fff;
        }

        .hero {
            padding: 26px 0 18px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 22px;
        }

        .side-cats {
            border: 1px solid var(--line);
            border-radius: 28px;
            background: #fff;
            padding: 18px;
            box-shadow: 0 18px 45px rgba(17, 24, 39, .06);
        }

        .side-cats h3 {
            margin: 0 0 14px;
            color: var(--accent-dark);
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .side-list {
            display: grid;
            gap: 7px;
        }

        .side-list button {
            min-height: 40px;
            border: 0;
            border-radius: 14px;
            background: transparent;
            padding: 0 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #374151;
            font-size: 13px;
            font-weight: 900;
            text-align: left;
        }

        .side-list button:hover {
            background: var(--cream);
            color: var(--accent-dark);
        }

        .hero-panel {
            position: relative;
            min-height: 458px;
            overflow: hidden;
            border-radius: 30px;
            background: #f6b13f url("{{ asset('images/themes/urbanic/urbanic-hero-banner.png') }}") center/cover no-repeat;
            box-shadow: 0 24px 55px rgba(17, 24, 39, .16);
            display: flex;
            align-items: center;
        }

        .hero-panel:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(255, 243, 199, .82), rgba(255, 255, 255, .12) 58%, rgba(17, 24, 39, .05));
        }

        .hero-copy {
            position: relative;
            z-index: 1;
            width: min(520px, 100%);
            padding: 48px;
        }

        .label {
            width: fit-content;
            display: inline-flex;
            border-radius: 10px;
            background: rgba(255, 255, 255, .78);
            border: 1px solid rgba(17, 24, 39, .08);
            color: var(--dark);
            padding: 7px 11px;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 18px 0 14px;
            font-size: clamp(36px, 5vw, 64px);
            line-height: 1.02;
            letter-spacing: 0;
            font-weight: 900;
        }

        .hero h1 span {
            font-family: "Playfair Display", serif;
            font-style: italic;
            color: #fff;
            text-shadow: 0 8px 24px rgba(17, 24, 39, .22);
        }

        .hero p {
            max-width: 410px;
            margin: 0;
            color: rgba(17, 24, 39, .78);
            font-size: 15px;
            font-weight: 700;
            line-height: 1.75;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            min-height: 48px;
            border-radius: 999px;
            border: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 22px;
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .btn-dark {
            background: var(--dark);
            color: #fff;
            box-shadow: 0 16px 30px rgba(17, 24, 39, .24);
        }

        .btn-light {
            background: #fff;
            color: var(--dark);
            border: 1px solid rgba(17, 24, 39, .12);
        }

        .benefits {
            margin-top: 22px;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: #fff;
            padding: 18px;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 14px;
            box-shadow: 0 16px 40px rgba(17, 24, 39, .05);
        }

        .benefit {
            display: flex;
            gap: 11px;
            align-items: center;
            min-width: 0;
        }

        .benefit-icon {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            background: var(--cream);
            color: var(--accent-dark);
            font-weight: 900;
        }

        .benefit strong {
            display: block;
            font-size: 12px;
        }

        .benefit span {
            display: block;
            margin-top: 2px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
        }

        .section {
            padding: 34px 0;
        }

        .section-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .section-head h2 {
            margin: 0;
            font-size: 27px;
            font-weight: 900;
            letter-spacing: 0;
        }

        .section-head p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 700;
        }

        .collection-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
        }

        .collection-card {
            position: relative;
            min-height: 210px;
            border: 0;
            border-radius: 24px;
            overflow: hidden;
            color: #fff;
            background: var(--dark);
            padding: 0;
            text-align: left;
            box-shadow: 0 18px 38px rgba(17, 24, 39, .11);
        }

        .collection-card img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: .9;
            transition: transform .24s ease;
        }

        .collection-card:hover img {
            transform: scale(1.05);
        }

        .collection-card:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, .04), rgba(17, 24, 39, .72));
        }

        .collection-card strong {
            position: absolute;
            left: 16px;
            right: 16px;
            bottom: 16px;
            z-index: 1;
            font-size: 18px;
            font-weight: 900;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 22px;
            background: var(--soft);
            margin-bottom: 18px;
        }

        .select {
            min-height: 42px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            padding: 0 14px;
            color: #374151;
            outline: none;
            font-size: 13px;
            font-weight: 800;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }

        .product-card {
            min-width: 0;
            border: 1px solid var(--line);
            border-radius: 24px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 16px 36px rgba(17, 24, 39, .06);
            display: flex;
            flex-direction: column;
        }

        .product-media {
            position: relative;
            aspect-ratio: 4 / 5;
            background: var(--soft);
            display: grid;
            place-items: center;
            overflow: hidden;
        }

        .product-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .24s ease;
        }

        .product-card:hover .product-media img {
            transform: scale(1.04);
        }

        .stock {
            position: absolute;
            left: 12px;
            top: 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .92);
            border: 1px solid var(--line);
            color: #166534;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 900;
        }

        .stock.out { color: #991b1b; }

        .product-body {
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }

        .product-meta {
            color: var(--accent-dark);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .08em;
            text-transform: uppercase;
            min-height: 16px;
        }

        .product-name {
            margin: 0;
            min-height: 43px;
            font-size: 15px;
            line-height: 1.42;
            font-weight: 900;
        }

        .price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: auto;
        }

        .price {
            color: var(--dark);
            font-size: 18px;
            font-weight: 900;
        }

        .add-btn {
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 999px;
            color: #fff;
            background: var(--dark);
            font-size: 21px;
            line-height: 1;
        }

        .add-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .style-band {
            margin: 18px 0 4px;
            border-radius: 30px;
            background: var(--dark);
            color: #fff;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            align-items: center;
        }

        .style-band-copy {
            padding: 36px;
        }

        .style-band h2 {
            margin: 0 0 10px;
            font-size: clamp(28px, 4vw, 44px);
            line-height: 1.08;
            letter-spacing: 0;
        }

        .style-band p {
            margin: 0;
            color: rgba(255, 255, 255, .72);
            line-height: 1.75;
            font-size: 14px;
        }

        .style-band img {
            width: 100%;
            height: 330px;
            object-fit: cover;
        }

        .drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(17, 24, 39, .46);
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
            width: min(430px, 100%);
            background: #fff;
            transform: translateX(102%);
            transition: transform .22s ease;
            display: flex;
            flex-direction: column;
            box-shadow: -22px 0 50px rgba(17, 24, 39, .2);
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
            grid-template-columns: 68px minmax(0, 1fr) auto;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--line);
        }

        .cart-row img {
            width: 68px;
            height: 68px;
            border-radius: 16px;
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
        }

        .qty span {
            min-width: 28px;
            text-align: center;
            font-size: 12px;
            font-weight: 900;
        }

        .empty,
        .loading {
            padding: 38px 16px;
            border: 1px dashed #d1d5db;
            border-radius: 22px;
            text-align: center;
            color: var(--muted);
            background: var(--soft);
            font-weight: 800;
        }

        .footer {
            margin-top: 34px;
            padding: 32px 0;
            background: var(--dark);
            color: #d1d5db;
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: center;
        }

        .footer strong { color: #fff; }

        @media (max-width: 1040px) {
            .header-inner {
                grid-template-columns: 1fr auto;
            }

            .search {
                grid-column: 1 / -1;
                order: 3;
                padding-bottom: 12px;
            }

            .hero-grid {
                grid-template-columns: 1fr;
            }

            .side-cats {
                display: none;
            }

            .benefits {
                grid-template-columns: repeat(2, 1fr);
            }

            .collection-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .wrap { width: min(100% - 22px, 1200px); }
            .notice-inner { justify-content: center; text-align: center; }
            .notice-inner span:last-child { display: none; }
            .brand strong { font-size: 14px; }
            .hero-panel { min-height: 420px; border-radius: 24px; background-position: center right; }
            .hero-panel:after { background: linear-gradient(180deg, rgba(255, 243, 199, .88), rgba(255, 243, 199, .32)); }
            .hero-copy { padding: 24px; align-self: start; }
            .benefits { grid-template-columns: 1fr; }
            .collection-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .collection-card { min-height: 170px; border-radius: 20px; }
            .grid { gap: 12px; }
            .product-media { aspect-ratio: 1 / 1.25; }
            .product-body { padding: 12px; }
            .product-name { font-size: 13px; min-height: 38px; }
            .price { font-size: 15px; }
            .add-btn { width: 38px; height: 38px; }
            .style-band { grid-template-columns: 1fr; }
            .style-band img { height: 230px; }
            .footer-inner { display: block; }
        }
    </style>
</head>
<body>
    <div class="notice">
        <div class="wrap notice-inner">
            <span>New season fashion connected to Taj Mahal catalog</span>
            <span>Live products, prices, categories, and stock</span>
        </div>
    </div>

    <header class="header">
        <div class="wrap header-inner">
            <a class="brand" href="{{ route('store.generalhub') }}" aria-label="Taj Mahal Fashion Store">
                <span class="brand-mark">TM</span>
                <span>
                    <strong>Taj Mahal</strong>
                    <small>Fashion Store</small>
                </span>
            </a>

            <form class="search" id="searchForm">
                <input id="searchInput" type="search" placeholder="Search shirts, jeans, dresses, shoes..." autocomplete="off">
                <button type="submit" aria-label="Search">Go</button>
            </form>

            <button class="icon-btn" type="button" id="cartButton" aria-label="Open cart">
                Bag
                <span class="badge" id="cartCount">0</span>
            </button>
        </div>
    </header>

    <nav class="nav">
        <div class="wrap nav-scroll" id="categoryNav">
            <button class="cat-pill active" data-category="">All Fashion</button>
        </div>
    </nav>

    <main>
        <section class="hero">
            <div class="wrap hero-grid">
                <aside class="side-cats">
                    <h3>Top Categories</h3>
                    <div class="side-list">
                        <button type="button" data-search-term="shirt"><span>Shirts</span><span>></span></button>
                        <button type="button" data-search-term="dress"><span>Dresses</span><span>></span></button>
                        <button type="button" data-search-term="jeans"><span>Jeans</span><span>></span></button>
                        <button type="button" data-search-term="jacket"><span>Jackets</span><span>></span></button>
                        <button type="button" data-search-term="shoe"><span>Shoes</span><span>></span></button>
                        <button type="button" data-search-term="bag"><span>Bags</span><span>></span></button>
                        <button type="button" data-search-term="watch"><span>Watches</span><span>></span></button>
                        <button type="button" data-search-term="sunglasses"><span>Sunglasses</span><span>></span></button>
                    </div>
                </aside>

                <div class="hero-panel">
                    <div class="hero-copy">
                        <span class="label">New Season</span>
                        <h1>Summer looks good on <span>you</span></h1>
                        <p>Switching the storefront to a fashion-first experience, while still using your current Taj Mahal API and stock data.</p>
                        <div class="hero-actions">
                            <button class="btn btn-dark" type="button" data-search-term="women">Shop Women</button>
                            <button class="btn btn-light" type="button" data-search-term="men">Shop Men</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wrap benefits">
                <div class="benefit"><span class="benefit-icon">01</span><div><strong>Fashion Focus</strong><span>Built for apparel</span></div></div>
                <div class="benefit"><span class="benefit-icon">02</span><div><strong>Live Catalog</strong><span>From /api/v1</span></div></div>
                <div class="benefit"><span class="benefit-icon">03</span><div><strong>Real Stock</strong><span>Warehouse quantity</span></div></div>
                <div class="benefit"><span class="benefit-icon">04</span><div><strong>Fast Search</strong><span>Find products</span></div></div>
                <div class="benefit"><span class="benefit-icon">05</span><div><strong>Easy Cart</strong><span>Ready for checkout API</span></div></div>
            </div>
        </section>

        <section class="section">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2>Shop the Edit</h2>
                        <p>Fashion collections inspired by Urbanic, connected to your real catalog.</p>
                    </div>
                </div>
                <div class="collection-grid">
                    <button class="collection-card" type="button" data-search-term="women">
                        <img src="{{ asset('images/themes/urbanic/collection-women.jpg') }}" alt="">
                        <strong>Women</strong>
                    </button>
                    <button class="collection-card" type="button" data-search-term="men">
                        <img src="{{ asset('images/themes/urbanic/collection-men.jpg') }}" alt="">
                        <strong>Men</strong>
                    </button>
                    <button class="collection-card" type="button" data-search-term="kids">
                        <img src="{{ asset('images/themes/urbanic/collection-kids.jpg') }}" alt="">
                        <strong>Kids</strong>
                    </button>
                    <button class="collection-card" type="button" data-search-term="shoes">
                        <img src="{{ asset('images/themes/urbanic/collection-shoes.jpg') }}" alt="">
                        <strong>Shoes</strong>
                    </button>
                    <button class="collection-card" type="button" data-search-term="bag">
                        <img src="{{ asset('images/themes/urbanic/collection-bags.jpg') }}" alt="">
                        <strong>Bags</strong>
                    </button>
                </div>
            </div>
        </section>

        <section class="section" id="productsSection">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2 id="productsTitle">Fresh Arrivals</h2>
                        <p id="productsSubtitle">Loading Taj Mahal fashion products...</p>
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
                    <button class="btn btn-light" type="button" id="loadMoreButton" hidden>Load More</button>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="wrap">
                <div class="style-band">
                    <div class="style-band-copy">
                        <span class="label">Streetwear & Apparel</span>
                        <h2>More fashion energy, less department-store noise.</h2>
                        <p>This version keeps the reliable Taj Mahal API underneath, but changes the shopping feel to apparel: taller product cards, editorial collections, warmer color accents, and a stronger style-first hero.</p>
                    </div>
                    <img src="{{ asset('images/themes/urbanic/urb-bomber-jacket.jpg') }}" alt="">
                </div>
            </div>
        </section>
    </main>

    <div class="drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="drawer" aria-label="Shopping cart">
        <div class="drawer-head">
            <strong>Your Bag</strong>
            <button class="icon-btn" type="button" id="closeCartButton" aria-label="Close cart">X</button>
        </div>
        <div class="drawer-body" id="cartItems"></div>
        <div class="drawer-foot">
            <div style="display:flex; justify-content:space-between; margin-bottom:14px;">
                <strong>Total</strong>
                <strong id="cartTotal">ILS 0.00</strong>
            </div>
            <button class="btn btn-dark" type="button" style="width:100%;" id="checkoutButton">Continue Checkout</button>
        </div>
    </aside>

    <footer class="footer">
        <div class="wrap footer-inner">
            <strong>Taj Mahal Fashion Store</strong>
            <span>Urbanic-inspired storefront connected to Taj Mahal API v1.</span>
        </div>
    </footer>

    <script>
        const api = {
            categories: "{{ url('/api/v1/categories') }}",
            products: "{{ url('/api/v1/products') }}"
        };

        const defaultProductImage = "{{ asset('images/product-default.png') }}";

        const state = {
            page: 1,
            perPage: 12,
            hasMore: false,
            loading: false,
            reloadAfterLoading: false,
            categoryId: "",
            categoryName: "",
            search: "",
            sort: "newest",
            inStock: "",
            products: [],
            cart: JSON.parse(localStorage.getItem("tajmahal_cart") || "[]")
        };

        const money = (value, currency = "ILS") => `${currency} ${Number(value || 0).toFixed(2)}`;
        let searchTimer = null;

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
            const params = new URLSearchParams({ page, per_page: state.perPage, sort: state.sort });
            if (state.categoryId) params.set("category_id", state.categoryId);
            if (state.search) params.set("search", state.search);
            if (state.inStock) params.set("in_stock", state.inStock);
            return `${api.products}?${params.toString()}`;
        }

        async function loadCategories() {
            try {
                const payload = await fetchJson(api.categories);
                renderCategories(Array.isArray(payload.data) ? payload.data : []);
            } catch (error) {
                document.getElementById("categoryNav").innerHTML = `<button class="cat-pill active" data-category="">All Fashion</button>`;
            }
        }

        async function loadProducts({ append = false } = {}) {
            if (state.loading) {
                state.reloadAfterLoading = true;
                return;
            }
            state.loading = true;
            state.reloadAfterLoading = false;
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

                if (state.reloadAfterLoading) {
                    state.page = 1;
                    loadProducts();
                }
            }
        }

        function renderCategories(categories) {
            const nav = document.getElementById("categoryNav");
            const buttons = categories.map((category) =>
                `<button class="cat-pill" data-category="${category.id}" data-name="${escapeText(category.name)}">${escapeText(category.name)}</button>`
            ).join("");
            nav.innerHTML = `<button class="cat-pill active" data-category="" data-name="">All Fashion</button>${buttons}`;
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
                const image = product.image || defaultProductImage;
                const inStock = Boolean(product.in_stock);
                const stockLabel = inStock ? "In stock" : "Out of stock";
                const category = product.category ? product.category.name : "";
                return `
                    <article class="product-card">
                        <div class="product-media">
                            <span class="stock ${inStock ? "" : "out"}">${stockLabel}</span>
                            <img src="${escapeText(image)}" alt="${escapeText(product.name)}" loading="lazy" onerror="this.onerror=null;this.src='${defaultProductImage}'">
                        </div>
                        <div class="product-body">
                            <div class="product-meta">${escapeText(category || product.code || "Fashion")}</div>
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
            title.textContent = state.categoryName || (state.search ? "Style Search" : "Fresh Arrivals");
            subtitle.textContent = `${state.products.length} product${state.products.length === 1 ? "" : "s"} loaded from Taj Mahal API`;
        }

        function setCategory(id, name) {
            state.categoryId = id || "";
            state.categoryName = name || "";
            state.search = "";
            state.page = 1;
            document.getElementById("searchInput").value = "";
            document.querySelectorAll("[data-category]").forEach((button) => {
                button.classList.toggle("active", String(button.dataset.category || "") === String(state.categoryId));
            });
            loadProducts();
            document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
        }

        function searchTerm(term, { scroll = true } = {}) {
            state.categoryId = "";
            state.categoryName = "";
            state.search = term || "";
            state.page = 1;
            document.getElementById("searchInput").value = state.search;
            document.querySelectorAll("[data-category]").forEach((button) => button.classList.toggle("active", !button.dataset.category));
            loadProducts();
            if (scroll) {
                document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
            }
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
                    image: product.image || defaultProductImage,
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
                    <img src="${escapeText(item.image)}" alt="" onerror="this.onerror=null;this.src='${defaultProductImage}'">
                    <div>
                        <strong>${escapeText(item.name)}</strong>
                        <div style="color:#6b7280; font-size:13px; margin-top:4px;">${money(item.price, item.currency)}</div>
                        <div class="qty">
                            <button type="button" data-qty="${item.id}" data-delta="-1">-</button>
                            <span>${item.qty}</span>
                            <button type="button" data-qty="${item.id}" data-delta="1">+</button>
                        </div>
                    </div>
                    <button class="icon-btn" type="button" data-remove="${item.id}" aria-label="Remove item">X</button>
                </div>
            `).join("") : `<div class="empty">Your bag is empty.</div>`;
        }

        document.addEventListener("click", (event) => {
            const categoryButton = event.target.closest("[data-category]");
            if (categoryButton) setCategory(categoryButton.dataset.category, categoryButton.dataset.name);

            const termButton = event.target.closest("[data-search-term]");
            if (termButton) searchTerm(termButton.dataset.searchTerm);

            const addButton = event.target.closest("[data-add]");
            if (addButton) addToCart(addButton.dataset.add);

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
        });

        document.getElementById("searchForm").addEventListener("submit", (event) => {
            event.preventDefault();
            searchTerm(document.getElementById("searchInput").value.trim());
        });

        document.getElementById("searchInput").addEventListener("input", (event) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchTerm(event.target.value.trim(), { scroll: false });
            }, 350);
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
