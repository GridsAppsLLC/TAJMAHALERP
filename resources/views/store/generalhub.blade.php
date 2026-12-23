<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $lookShare['title'] ?? (isset($storeProduct) ? $storeProduct->name . ' | Taj Mahal' : 'Taj Mahal Fashion Store') }}</title>
    @if(!empty($lookShare))
    <meta name="description" content="{{ $lookShare['description'] }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Taj Mahal">
    <meta property="og:title" content="{{ $lookShare['title'] }}">
    <meta property="og:description" content="{{ $lookShare['description'] }}">
    <meta property="og:url" content="{{ $lookShare['url'] }}">
    <meta property="og:image" content="{{ $lookShare['image'] }}">
    @if(strpos($lookShare['image'],'look-share-')!==false)
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/jpeg">
    @endif
    <meta property="og:image:alt" content="{{ $lookShare['title'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $lookShare['title'] }}">
    <meta name="twitter:description" content="{{ $lookShare['description'] }}">
    <meta name="twitter:image" content="{{ $lookShare['image'] }}">
    <link rel="canonical" href="{{ $lookShare['url'] }}">
    @endif
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/store/taj-favicon-burgundy-v2.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/store/taj-favicon-burgundy-v2.ico') }}">
    @if(!isset($storeProduct) && !request()->has('classic') && request()->query('look') !== 'split')
    <link rel="preload" as="image" href="{{ $initialLook['mobileUrl'] ?? asset('images/store/look-preview-2063-mobile.webp') }}" media="(max-width: 760px)" fetchpriority="high">
    <link rel="preload" as="image" href="{{ $initialLook['url'] ?? asset('images/store/look-preview-2063.webp') }}" media="(min-width: 761px)" fetchpriority="high">
    @elseif(!isset($storeProduct) && request()->has('classic'))
    <link rel="preload" as="image" href="{{ asset('images/store/taj-burgundy-hero-v1.webp') }}" media="(min-width: 761px)" fetchpriority="high">
    <link rel="preload" as="image" href="{{ asset('images/store/taj-burgundy-hero-mobile-v2.webp') }}" media="(max-width: 760px)" fetchpriority="high">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Manrope:wght@400;500;600;700;800&family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --onyx: #0d0c0a;
            --onyx-2: #17150f;
            --onyx-3: #221f17;
            --ivory: #f6f2e9;
            --paper: #fbf9f4;
            --sand: #ece5d6;
            --gold: #c8a35a;
            --gold-2: #e7d29d;
            --gold-3: #f5ead0;
            --gold-deep: #8c6a2b;
            --ink: #1b1813;
            --muted: #7b7366;
            --line: rgba(27, 24, 19, .10);
            --line-strong: rgba(27, 24, 19, .18);
            --line-gold: rgba(200, 163, 90, .32);
            --gold-gradient: linear-gradient(135deg, #f3e2b3 0%, #d6b46d 38%, #b8893a 70%, #e3c88a 100%);
            --serif: "Cormorant Garamond", "Amiri", "Times New Roman", serif;
            --sans: "Manrope", "IBM Plex Sans Arabic", system-ui, -apple-system, "Segoe UI", sans-serif;
            --ease: cubic-bezier(.22, .61, .36, 1);
            --radius: 6px;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--sans);
            color: var(--ink);
            background: var(--paper);
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; color: inherit; }
        button { cursor: pointer; }
        img { max-width: 100%; display: block; }
        svg { flex: 0 0 auto; }
        ::selection { background: var(--gold-2); color: var(--onyx); }
        :focus-visible { outline: 2px solid var(--gold); outline-offset: 3px; }
        [hidden] { display: none !important; }
        .price, .cart-price, #cartTotal, .points-box strong, .suggestion-price, .qv-price { font-variant-numeric: lining-nums; }

        .wrap {
            width: min(1280px, calc(100% - 48px));
            margin: 0 auto;
        }

        .eyebrow,
        .label {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--gold-deep);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .32em;
            text-transform: uppercase;
        }

        html[lang="ar"] .eyebrow,
        html[lang="ar"] .label { letter-spacing: .04em; font-size: 13px; }

        /* ---------- Notice ---------- */
        .notice {
            background: var(--onyx);
            color: var(--gold-2);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .28em;
            text-transform: uppercase;
            border-bottom: 1px solid rgba(200, 163, 90, .16);
        }

        html[lang="ar"] .notice { letter-spacing: .02em; font-size: 12px; }

        .notice-inner {
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 22px;
            text-align: center;
        }

        .notice-inner .dot {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: var(--gold);
            transform: rotate(45deg);
        }

        /* ---------- Header ---------- */
        .header {
            position: sticky;
            top: 0;
            z-index: 200;
            background: rgba(13, 12, 10, .92);
            backdrop-filter: saturate(140%) blur(18px);
            -webkit-backdrop-filter: saturate(140%) blur(18px);
            border-bottom: 1px solid rgba(200, 163, 90, .18);
        }

        .header-inner {
            min-height: 84px;
            display: grid;
            grid-template-columns: auto minmax(220px, 520px) auto;
            justify-content: space-between;
            align-items: center;
            gap: 28px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            color: #fff;
        }

        .brand-mark {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: radial-gradient(circle at 50% 35%, #2a251b, #0d0c0a 70%);
            border: 1px solid var(--line-gold);
            box-shadow: 0 0 0 4px rgba(200, 163, 90, .06);
            padding: 7px;
        }

        .brand-mark img { width: 100%; height: 100%; object-fit: contain; }

        .brand strong {
            display: block;
            font-family: var(--serif);
            font-size: 25px;
            font-weight: 600;
            letter-spacing: .06em;
            line-height: 1;
        }

        .brand small {
            display: block;
            margin-top: 6px;
            color: var(--gold);
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: .36em;
            text-transform: uppercase;
        }

        html[lang="ar"] .brand small { letter-spacing: .04em; font-size: 12px; }

        .header-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            justify-content: flex-end;
            white-space: nowrap;
        }

        .icon-btn {
            position: relative;
            min-width: 44px;
            height: 44px;
            border: 1px solid transparent;
            border-radius: 999px;
            background: transparent;
            color: #f3eee3;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 12px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            transition: color .25s var(--ease), border-color .25s var(--ease), background .25s var(--ease);
        }

        html[lang="ar"] .icon-btn { letter-spacing: 0; font-size: 13px; }

        .icon-btn:hover {
            color: var(--gold-2);
            border-color: rgba(200, 163, 90, .38);
            background: rgba(200, 163, 90, .06);
        }

        .lang-btn { border-color: rgba(200, 163, 90, .28); }

        .badge {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            display: inline-grid;
            place-items: center;
            background: var(--gold-gradient);
            color: var(--onyx);
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0;
        }

        /* ---------- Search ---------- */
        .search {
            position: relative;
            z-index: 220;
            min-width: 0;
        }

        .search input {
            width: 100%;
            min-height: 46px;
            border: 1px solid rgba(200, 163, 90, .26);
            border-radius: 999px;
            background: rgba(255, 255, 255, .05);
            color: #f6f2e9;
            outline: none;
            padding-block: 0;
            padding-inline: 20px 54px;
            font-size: 13.5px;
            transition: border-color .25s var(--ease), background .25s var(--ease), box-shadow .25s var(--ease);
        }

        .search input::placeholder { color: rgba(246, 242, 233, .45); }
        .search input::-webkit-search-cancel-button { filter: invert(1) sepia(1) saturate(2); }

        .search input:focus {
            border-color: rgba(200, 163, 90, .7);
            background: rgba(255, 255, 255, .08);
            box-shadow: 0 0 0 4px rgba(200, 163, 90, .12);
        }

        .search button {
            position: absolute;
            top: 5px;
            inset-inline-end: 5px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: var(--gold-gradient);
            color: var(--onyx);
            transition: transform .25s var(--ease);
        }

        .search button:hover { transform: scale(1.06); }

        .search-suggestions {
            display: none;
            position: sticky;
            top: 84px;
            z-index: 190;
            padding: 14px 0 22px;
            background: rgba(251, 249, 244, .97);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 30px 60px rgba(13, 12, 10, .10);
        }

        .search-suggestions.open { display: block; animation: fadeDown .3s var(--ease); }

        .search-suggestions-inner {
            width: min(1280px, calc(100% - 48px));
            margin: 0 auto;
            max-height: 430px;
            overflow-y: auto;
            overflow-x: hidden;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 6px;
        }

        .suggestion-item {
            width: 100%;
            border: 1px solid transparent;
            border-radius: var(--radius);
            background: transparent;
            display: grid;
            grid-template-columns: 56px minmax(0, 1fr) auto;
            align-items: center;
            gap: 14px;
            padding: 8px;
            text-align: start;
            transition: background .2s var(--ease), border-color .2s var(--ease);
        }

        .suggestion-item:hover { background: #fff; border-color: var(--line-gold); }

        .suggestion-item img {
            width: 56px;
            height: 70px;
            border-radius: 4px;
            object-fit: cover;
            background: var(--sand);
        }

        .suggestion-name {
            display: block;
            color: var(--ink);
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .suggestion-meta {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .suggestion-price {
            font-family: var(--serif);
            color: var(--gold-deep);
            font-size: 19px;
            font-weight: 600;
            white-space: nowrap;
        }

        .suggestion-empty {
            grid-column: 1 / -1;
            padding: 22px;
            color: var(--muted);
            font-size: 14px;
            text-align: center;
        }

        /* ---------- Category nav ---------- */
        .nav {
            position: relative;
            z-index: 10;
            background: var(--paper);
            border-bottom: 1px solid var(--line);
        }

        .nav-scroll {
            display: flex;
            justify-content: safe center;
            gap: 4px;
            overflow-x: auto;
            padding: 6px 0;
            scrollbar-width: none;
        }

        .nav-scroll::-webkit-scrollbar { display: none; }

        .cat-pill {
            position: relative;
            flex: 0 0 auto;
            border: 0;
            background: transparent;
            padding: 14px 16px;
            color: var(--muted);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            transition: color .25s var(--ease);
        }

        html[lang="ar"] .cat-pill { letter-spacing: 0; font-size: 14px; }

        .cat-pill:after {
            content: "";
            position: absolute;
            inset-inline: 16px;
            bottom: 6px;
            height: 1px;
            background: var(--gold);
            transform: scaleX(0);
            transition: transform .35s var(--ease);
        }

        .cat-pill:hover { color: var(--ink); }
        .cat-pill:hover:after { transform: scaleX(.5); }
        .cat-pill.active { color: var(--ink); }
        .cat-pill.active:after { transform: scaleX(1); }

        /* ---------- Hero ---------- */
        .hero { padding: 28px 0 0; }

        .hero-grid { display: block; }
        .side-cats { display: none; }

        .hero-panel {
            position: relative;
            overflow: hidden;
            border-radius: 4px;
            color: #f6f2e9;
            padding: 54px 32px 40px;
            text-align: center;
            background:
                radial-gradient(ellipse 34% 46% at 50% 30%, rgba(214, 180, 109, .20), rgba(214, 180, 109, .05) 50%, rgba(214, 180, 109, 0) 72%),
                radial-gradient(ellipse 120% 90% at 50% 120%, rgba(200, 163, 90, .12), rgba(200, 163, 90, 0) 60%),
                radial-gradient(ellipse 140% 110% at 50% 40%, #1c1912 0%, #0f0e0b 55%, #070605 100%);
            isolation: isolate;
        }

        .hero-panel:before {
            content: "";
            position: absolute;
            inset: 18px;
            border: 1px solid rgba(200, 163, 90, .14);
            pointer-events: none;
            z-index: 3;
        }

        .hero-panel:after {
            content: "";
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='88' height='88' viewBox='0 0 88 88'%3E%3Cg fill='none' stroke='%23c8a35a' stroke-width='.8'%3E%3Cpath d='M22 22h44v44H22z'/%3E%3Cpath d='M44 13l31 31-31 31-31-31z'/%3E%3Ccircle cx='44' cy='44' r='9'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 88px 88px;
            background-position: center;
            opacity: .05;
            -webkit-mask-image: radial-gradient(ellipse 60% 70% at 50% 40%, #000 0%, rgba(0, 0, 0, .35) 55%, transparent 85%);
            mask-image: radial-gradient(ellipse 60% 70% at 50% 40%, #000 0%, rgba(0, 0, 0, .35) 55%, transparent 85%);
            pointer-events: none;
            z-index: -1;
        }

        .hero-corner {
            position: absolute;
            width: 46px;
            height: 46px;
            border: 0 solid var(--gold);
            z-index: 4;
            pointer-events: none;
        }

        .hero-corner:after {
            content: "";
            position: absolute;
            width: 7px;
            height: 7px;
            background: var(--gold);
            transform: rotate(45deg);
        }

        .hero-corner.tl { top: 12px; left: 12px; border-top-width: 1px; border-left-width: 1px; }
        .hero-corner.tr { top: 12px; right: 12px; border-top-width: 1px; border-right-width: 1px; }
        .hero-corner.bl { bottom: 12px; left: 12px; border-bottom-width: 1px; border-left-width: 1px; }
        .hero-corner.br { bottom: 12px; right: 12px; border-bottom-width: 1px; border-right-width: 1px; }
        .hero-corner.tl:after { top: -4px; left: -4px; }
        .hero-corner.tr:after { top: -4px; right: -4px; }
        .hero-corner.bl:after { bottom: -4px; left: -4px; }
        .hero-corner.br:after { bottom: -4px; right: -4px; }

        .hero-content {
            position: relative;
            z-index: 2;
            display: grid;
            justify-items: center;
        }

        .hero .label { color: var(--gold); animation: rise .9s var(--ease) both; }

        .hero-logo {
            position: relative;
            width: min(260px, 60%);
            aspect-ratio: 700 / 482;
            margin: 26px auto 24px;
            animation: rise 1s .1s var(--ease) both;
        }

        .hero-logo > img {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter:
                drop-shadow(0 10px 18px rgba(0, 0, 0, .55))
                drop-shadow(0 0 22px rgba(230, 190, 100, .16));
        }

        .hero h1 {
            margin: 0 0 18px;
            font-family: var(--serif);
            font-size: clamp(30px, 3.4vw, 48px);
            line-height: 1.04;
            font-weight: 500;
            letter-spacing: -.005em;
            color: #f8f4ea;
            animation: rise 1s .35s var(--ease) both;
        }

        html[lang="ar"] .hero h1 {
            font-size: clamp(28px, 3vw, 42px);
            line-height: 1.4;
            font-weight: 700;
            letter-spacing: 0;
        }

        .hero h1 span {
            display: inline-block;
            font-style: italic;
            font-weight: 500;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            padding-inline-end: .08em;
        }

        html[lang="ar"] .hero h1 span { font-style: normal; font-weight: 700; }

        .hero p {
            max-width: 520px;
            margin: 0 auto;
            color: rgba(246, 242, 233, .66);
            font-size: 15.5px;
            line-height: 1.85;
            animation: rise 1s .45s var(--ease) both;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 14px;
            margin-top: 28px;
            animation: rise 1s .55s var(--ease) both;
        }

        .hero .btn-ghost {
            background: rgba(255, 255, 255, .02);
            color: #f6f2e9;
            border-color: rgba(200, 163, 90, .45);
        }

        .hero .btn-ghost:hover {
            background: rgba(200, 163, 90, .1);
            border-color: var(--gold);
            color: var(--gold-2);
        }

        /* ---------- Buttons ---------- */
        .btn {
            position: relative;
            min-height: 52px;
            border-radius: 999px;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 0 30px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .24em;
            overflow: hidden;
            transition: transform .3s var(--ease), box-shadow .3s var(--ease), background .3s var(--ease), color .3s var(--ease), border-color .3s var(--ease);
        }

        html[lang="ar"] .btn { letter-spacing: 0; font-size: 14px; }

        .btn:hover { transform: translateY(-1px); }

        .btn-dark {
            background: var(--onyx);
            color: var(--gold-2);
            border-color: rgba(200, 163, 90, .35);
        }

        .btn-dark:hover {
            box-shadow: 0 18px 36px rgba(13, 12, 10, .28);
            border-color: var(--gold);
        }

        .hero .btn-dark,
        .btn-gold {
            background: var(--gold-gradient);
            color: var(--onyx);
            border-color: transparent;
            box-shadow: 0 14px 34px rgba(200, 163, 90, .22);
        }

        .hero .btn-dark:hover,
        .btn-gold:hover { box-shadow: 0 20px 44px rgba(200, 163, 90, .34); }

        .btn-light {
            background: transparent;
            color: var(--ink);
            border-color: var(--line-strong);
        }

        .btn-light:hover {
            background: var(--onyx);
            color: var(--gold-2);
            border-color: var(--onyx);
        }

        .btn-arrow { transition: transform .3s var(--ease); }
        .btn:hover .btn-arrow { transform: translateX(4px); }
        html[dir="rtl"] .btn-arrow { transform: scaleX(-1); }
        html[dir="rtl"] .btn:hover .btn-arrow { transform: scaleX(-1) translateX(4px); }

        /* ---------- Promises strip ---------- */
        .benefits {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            border-bottom: 1px solid var(--line);
        }

        .benefit {
            display: grid;
            justify-items: center;
            align-content: start;
            gap: 10px;
            padding: 38px 22px 34px;
            text-align: center;
            min-width: 0;
        }

        .benefit + .benefit { border-inline-start: 1px solid var(--line); }

        .benefit-icon {
            width: 52px;
            height: 52px;
            margin-bottom: 4px;
            border-radius: 50%;
            border: 1px solid var(--line-gold);
            display: grid;
            place-items: center;
            color: var(--gold-deep);
            transition: background .4s var(--ease), color .4s var(--ease), border-color .4s var(--ease);
        }

        .benefit:hover .benefit-icon {
            background: var(--onyx);
            border-color: var(--onyx);
            color: var(--gold-2);
        }

        .benefit strong {
            display: block;
            color: var(--ink);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            line-height: 1.3;
        }

        html[lang="ar"] .benefit strong { letter-spacing: 0; font-size: 14.5px; }

        .benefit span:not(.benefit-icon) {
            display: block;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        /* ---------- Sections ---------- */
        .section { padding: 84px 0; }

        .section-head {
            display: grid;
            justify-items: center;
            text-align: center;
            gap: 14px;
            margin-bottom: 44px;
        }

        .section-head h2 {
            margin: 0;
            font-family: var(--serif);
            font-size: clamp(36px, 4.4vw, 58px);
            font-weight: 500;
            line-height: 1.05;
            letter-spacing: -.005em;
        }

        html[lang="ar"] .section-head h2 { font-weight: 700; line-height: 1.35; }

        .section-head p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            padding: 0 0 22px;
            margin-bottom: 34px;
            border-bottom: 1px solid var(--line);
        }

        .select {
            min-height: 42px;
            border: 1px solid var(--line-strong);
            border-radius: 999px;
            background-color: transparent;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%238c6a2b' stroke-width='1.3'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            appearance: none;
            -webkit-appearance: none;
            padding-block: 0;
            padding-inline: 18px 40px;
            color: var(--ink);
            outline: none;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .06em;
            transition: border-color .25s var(--ease);
        }

        html[dir="rtl"] .select { background-position: left 16px center; }
        .select:hover,
        .select:focus { border-color: var(--gold); }

        /* ---------- Product grid ---------- */
        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 48px 24px;
        }

        .product-card {
            min-width: 0;
            display: flex;
            flex-direction: column;
            animation: rise .7s var(--ease) both;
        }

        .product-card:nth-child(4n+2) { animation-delay: .06s; }
        .product-card:nth-child(4n+3) { animation-delay: .12s; }
        .product-card:nth-child(4n+4) { animation-delay: .18s; }

        .product-media {
            position: relative;
            aspect-ratio: 3 / 4;
            border-radius: var(--radius);
            background: linear-gradient(180deg, #efe9dc, #e6dece);
            overflow: hidden;
        }

        .product-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 1.1s var(--ease);
        }

        .product-card:hover .product-media img { transform: scale(1.06); }

        .product-media:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(13, 12, 10, 0) 55%, rgba(13, 12, 10, .28));
            opacity: 0;
            transition: opacity .5s var(--ease);
            pointer-events: none;
        }

        .product-card:hover .product-media:after { opacity: 1; }

        .stock {
            position: absolute;
            inset-inline-start: 12px;
            top: 12px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border-radius: 999px;
            background: rgba(251, 249, 244, .88);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: var(--ink);
            padding: 6px 11px;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        html[lang="ar"] .stock { letter-spacing: 0; font-size: 11.5px; }

        .stock:before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #4d8b5a;
        }

        .stock.out:before { background: #b3473b; }
        .stock.out { color: var(--muted); }

        .quick-add {
            position: absolute;
            inset-inline: 12px;
            bottom: 12px;
            z-index: 2;
            min-height: 46px;
            border: 0;
            border-radius: 999px;
            background: rgba(13, 12, 10, .9);
            backdrop-filter: blur(8px);
            color: var(--gold-2);
            display: none;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .22em;
            text-transform: uppercase;
            transform: translateY(14px);
            opacity: 0;
            transition: transform .45s var(--ease), opacity .45s var(--ease), background .3s var(--ease);
        }

        html[lang="ar"] .quick-add { letter-spacing: 0; font-size: 13px; }
        .quick-add:hover { background: var(--onyx); }
        .quick-add:disabled { cursor: not-allowed; color: rgba(246, 242, 233, .55); }

        @media (hover: hover) {
            .quick-add { display: inline-flex; }
            .product-card:hover .quick-add,
            .quick-add:focus-visible { transform: translateY(0); opacity: 1; }
        }

        .product-body {
            padding: 18px 2px 0;
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex: 1;
        }

        .product-meta {
            color: var(--gold-deep);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .24em;
            text-transform: uppercase;
            min-height: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        html[lang="ar"] .product-meta { letter-spacing: 0; font-size: 12px; }

        .product-name {
            margin: 0;
            min-height: 42px;
            font-size: 14.5px;
            line-height: 1.45;
            font-weight: 500;
            color: var(--ink);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: auto;
            padding-top: 4px;
        }

        .price {
            font-family: var(--serif);
            color: var(--ink);
            font-size: 22px;
            font-weight: 600;
            letter-spacing: .01em;
        }

        .add-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--line-strong);
            border-radius: 50%;
            background: transparent;
            color: var(--ink);
            display: grid;
            place-items: center;
            transition: background .3s var(--ease), color .3s var(--ease), border-color .3s var(--ease), transform .3s var(--ease);
        }

        .add-btn:hover:not(:disabled) {
            background: var(--onyx);
            border-color: var(--onyx);
            color: var(--gold-2);
            transform: rotate(90deg);
        }

        .add-btn:disabled { opacity: .35; cursor: not-allowed; }

        /* ---------- Editorial band ---------- */
        .style-band {
            position: relative;
            border-radius: 4px;
            background:
                radial-gradient(ellipse 50% 90% at 80% 50%, rgba(200, 163, 90, .2), rgba(200, 163, 90, 0) 65%),
                linear-gradient(110deg, #0d0c0a 0%, #1a1712 60%, #0d0c0a 100%);
            color: #f6f2e9;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            align-items: center;
            isolation: isolate;
        }

        .style-band:before {
            content: "";
            position: absolute;
            inset: 18px;
            border: 1px solid rgba(200, 163, 90, .2);
            pointer-events: none;
        }

        html[dir="rtl"] .style-band {
            background:
                radial-gradient(ellipse 50% 90% at 20% 50%, rgba(200, 163, 90, .2), rgba(200, 163, 90, 0) 65%),
                linear-gradient(250deg, #0d0c0a 0%, #1a1712 60%, #0d0c0a 100%);
        }

        .style-band-copy { padding: 84px clamp(40px, 6vw, 88px); }
        .style-band .label { color: var(--gold); }

        .style-band h2 {
            margin: 22px 0 18px;
            font-family: var(--serif);
            font-size: clamp(34px, 4.2vw, 60px);
            line-height: 1.05;
            font-weight: 500;
            color: #f8f4ea;
        }

        html[lang="ar"] .style-band h2 { font-weight: 700; line-height: 1.35; }

        .style-band p {
            max-width: 460px;
            margin: 0 0 34px;
            color: rgba(246, 242, 233, .62);
            line-height: 1.85;
            font-size: 15px;
        }

        .style-band img {
            width: 100%;
            height: 380px;
            object-fit: contain;
            padding: 60px;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, .5)) drop-shadow(0 0 26px rgba(200, 163, 90, .16));
        }

        /* ---------- Cart drawer ---------- */
        .drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 900;
            background: rgba(13, 12, 10, .5);
            backdrop-filter: blur(4px);
            opacity: 0;
            pointer-events: none;
            transition: opacity .35s var(--ease);
        }

        .drawer {
            position: fixed;
            inset-block: 0;
            inset-inline-end: 0;
            z-index: 901;
            width: min(440px, 100%);
            background: var(--paper);
            transform: translateX(102%);
            visibility: hidden;
            transition: transform .5s var(--ease), visibility 0s linear .5s;
            display: flex;
            flex-direction: column;
            box-shadow: -30px 0 80px rgba(13, 12, 10, .25);
        }

        html[dir="rtl"] .drawer { transform: translateX(-102%); box-shadow: 30px 0 80px rgba(13, 12, 10, .25); }

        body.cart-open .drawer-backdrop { opacity: 1; pointer-events: auto; }
        body.cart-open .drawer { transform: translateX(0); visibility: visible; transition-delay: 0s; }

        .drawer-head,
        .account-head {
            padding: 22px 24px;
            background: var(--onyx);
            color: #f6f2e9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .drawer-head strong,
        .account-head strong {
            font-family: var(--serif);
            font-size: 26px;
            font-weight: 500;
            letter-spacing: .02em;
        }

        .drawer-foot {
            padding: 22px 24px 26px;
            border-top: 1px solid var(--line);
            background: #fff;
        }

        .drawer-foot .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 18px;
        }

        .drawer-foot .total-row strong:first-child {
            font-size: 11px;
            letter-spacing: .24em;
            text-transform: uppercase;
            color: var(--muted);
        }

        #cartTotal {
            font-family: var(--serif);
            font-size: 28px;
            font-weight: 600;
        }

        .drawer-body {
            flex: 1;
            overflow: auto;
            padding: 8px 24px;
        }

        .cart-row {
            display: grid;
            grid-template-columns: 76px minmax(0, 1fr) auto;
            gap: 16px;
            padding: 18px 0;
            border-bottom: 1px solid var(--line);
            align-items: start;
        }

        .cart-row img {
            width: 76px;
            height: 96px;
            border-radius: 4px;
            object-fit: cover;
            background: var(--sand);
        }

        .cart-row strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
        }

        .cart-price {
            margin-top: 5px;
            font-family: var(--serif);
            font-size: 18px;
            font-weight: 600;
            color: var(--gold-deep);
        }

        .cart-row .icon-btn {
            color: var(--muted);
            min-width: 34px;
            height: 34px;
            padding: 0;
        }

        .cart-row .icon-btn:hover { color: var(--ink); border-color: var(--line-strong); background: transparent; }

        .qty {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--line-strong);
            border-radius: 999px;
            overflow: hidden;
            margin-top: 12px;
        }

        .qty button {
            width: 32px;
            height: 30px;
            border: 0;
            background: transparent;
            transition: background .2s var(--ease);
        }

        .qty button:hover { background: var(--gold-3); }

        .qty span {
            min-width: 26px;
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
        }

        .empty,
        .loading {
            padding: 64px 16px;
            text-align: center;
            color: var(--muted);
            font-family: var(--serif);
            font-size: 22px;
            font-style: italic;
        }

        .drawer .empty { padding: 80px 10px; }

        .loading:before {
            content: "";
            display: block;
            width: 34px;
            height: 34px;
            margin: 0 auto 18px;
            border-radius: 50%;
            border: 1px solid var(--line-gold);
            border-top-color: var(--gold);
            animation: spin 1s linear infinite;
        }

        /* ---------- Account modal ---------- */
        .account-modal {
            position: fixed;
            inset: 0;
            z-index: 920;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(13, 12, 10, .6);
            backdrop-filter: blur(6px);
        }

        body.account-open .account-modal { display: flex; }

        .account-card {
            width: min(460px, 100%);
            max-height: calc(100vh - 36px);
            overflow: auto;
            border-radius: 6px;
            background: var(--paper);
            box-shadow: 0 40px 100px rgba(0, 0, 0, .4);
            animation: rise .45s var(--ease) both;
        }

        .account-body { padding: 26px 24px 28px; }

        .account-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--line);
        }

        .account-tabs button {
            position: relative;
            min-height: 46px;
            border: 0;
            background: transparent;
            color: var(--muted);
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .22em;
        }

        html[lang="ar"] .account-tabs button { letter-spacing: 0; font-size: 14px; }

        .account-tabs button:after {
            content: "";
            position: absolute;
            inset-inline: 0;
            bottom: -1px;
            height: 2px;
            background: var(--gold);
            transform: scaleX(0);
            transition: transform .35s var(--ease);
        }

        .account-tabs button.active { color: var(--ink); }
        .account-tabs button.active:after { transform: scaleX(1); }

        .account-field {
            display: grid;
            gap: 8px;
            margin-bottom: 16px;
        }

        .account-field label {
            color: var(--muted);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        html[lang="ar"] .account-field label { letter-spacing: 0; font-size: 13px; }

        .account-field input {
            width: 100%;
            min-height: 48px;
            border: 1px solid var(--line-strong);
            border-radius: 4px;
            background: #fff;
            padding: 0 16px;
            outline: none;
            transition: border-color .25s var(--ease), box-shadow .25s var(--ease);
        }

        .account-field input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(200, 163, 90, .14);
        }

        .account-note,
        .account-message {
            color: var(--muted);
            font-size: 13.5px;
            line-height: 1.65;
        }

        .account-note { margin: 0 0 20px; }
        .account-message { min-height: 20px; margin: 12px 0 0; text-align: center; }
        .account-message.error { color: #a23b30; }

        .account-actions {
            display: flex;
            justify-content: center;
            margin-top: 16px;
        }

        .account-link {
            border: 0;
            background: transparent;
            color: var(--muted);
            font-size: 13px;
            padding: 0;
            text-decoration: underline;
            text-decoration-color: var(--line-gold);
            text-underline-offset: 4px;
        }

        .account-link:hover { color: var(--gold-deep); }

        .customer-card {
            position: relative;
            overflow: hidden;
            border-radius: 6px;
            background:
                radial-gradient(ellipse 70% 90% at 100% 0%, rgba(200, 163, 90, .28), rgba(200, 163, 90, 0) 60%),
                linear-gradient(135deg, #0d0c0a, #221f17);
            color: #f6f2e9;
            padding: 26px 22px;
            border: 1px solid rgba(200, 163, 90, .3);
        }

        .customer-card h3 {
            margin: 0 0 4px;
            font-family: var(--serif);
            font-size: 30px;
            font-weight: 500;
        }

        .customer-meta {
            display: grid;
            gap: 10px;
            margin-top: 18px;
            color: rgba(246, 242, 233, .86);
            font-size: 13px;
        }

        .customer-meta div {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, .08);
            padding-bottom: 10px;
        }

        .customer-meta span {
            color: var(--gold);
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: .2em;
        }

        .customer-meta strong { font-weight: 600; text-align: end; word-break: break-word; }

        .points-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        .points-box {
            border-radius: 4px;
            background: rgba(255, 255, 255, .04);
            border: 1px solid rgba(200, 163, 90, .2);
            padding: 14px;
        }

        .points-box span {
            display: block;
            color: var(--gold);
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .22em;
        }

        .points-box strong {
            display: block;
            margin-top: 6px;
            font-family: var(--serif);
            font-size: 30px;
            font-weight: 600;
            color: var(--gold-2);
        }

        /* ---------- Footer ---------- */
        .footer {
            margin-top: 0;
            padding: 72px 0 30px;
            background: var(--onyx);
            color: rgba(246, 242, 233, .55);
            border-top: 1px solid rgba(200, 163, 90, .2);
        }

        .footer-inner {
            display: grid;
            justify-items: center;
            text-align: center;
            gap: 16px;
        }

        .footer-mark {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            border: 1px solid var(--line-gold);
            padding: 10px;
        }

        .footer-mark img { width: 100%; height: 100%; object-fit: contain; }

        .footer strong {
            font-family: var(--serif);
            font-size: 30px;
            font-weight: 500;
            letter-spacing: .08em;
            color: #f6f2e9;
        }

        .footer p {
            margin: 0;
            max-width: 420px;
            font-size: 13.5px;
            line-height: 1.8;
        }

        .footer-base {
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, .07);
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 11px;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        html[lang="ar"] .footer-base { letter-spacing: 0; font-size: 12.5px; }

        /* ---------- Header on scroll ---------- */
        .header-inner { transition: min-height .35s var(--ease); }
        .brand-mark { transition: width .35s var(--ease), height .35s var(--ease); }
        body.scrolled .header { box-shadow: 0 14px 40px rgba(13, 12, 10, .22); }
        @media (min-width: 1101px) {
            body.scrolled .header-inner { min-height: 66px; }
            body.scrolled .brand-mark { width: 40px; height: 40px; }
        }

        .badge.bump { animation: bump .5s var(--ease); }

        /* ---------- Image placeholders ---------- */
        .media-placeholder {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            background:
                radial-gradient(ellipse 70% 55% at 50% 45%, rgba(255, 255, 255, .65), rgba(255, 255, 255, 0) 70%),
                linear-gradient(165deg, #f4efe4 0%, #e9e0cd 100%);
        }

        .media-placeholder:before {
            content: "";
            position: absolute;
            inset: 12px;
            border: 1px solid rgba(200, 163, 90, .28);
            border-radius: 3px;
        }

        .product-media .media-placeholder img,
        .qv-main .media-placeholder img {
            width: 46%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 8px 14px rgba(140, 106, 43, .22));
            transition: transform 1.1s var(--ease);
        }

        .product-card:hover .media-placeholder img { transform: scale(1.06); }

        /* ---------- Skeletons ---------- */
        .skeleton .product-media,
        .skeleton-line {
            background: linear-gradient(100deg, #ece5d6 30%, #f6f1e7 50%, #ece5d6 70%);
            background-size: 300% 100%;
            animation: shimmer 1.6s ease-in-out infinite;
        }

        .skeleton-line {
            height: 10px;
            border-radius: 99px;
        }

        .skeleton .product-body { gap: 12px; }
        .skeleton-line.w40 { width: 40%; }
        .skeleton-line.w80 { width: 80%; height: 13px; }
        .skeleton-line.w30 { width: 30%; height: 16px; margin-top: 6px; }

        /* ---------- Product clickable ---------- */
        [data-view] { cursor: pointer; }
        .product-name[data-view]:hover { color: var(--gold-deep); }

        /* ---------- Quick view ---------- */
        .qv-modal {
            position: fixed;
            inset: 0;
            z-index: 910;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(13, 12, 10, .62);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        body.qv-open .qv-modal { display: flex; }

        .qv-card {
            position: relative;
            width: min(980px, 100%);
            max-height: calc(100vh - 48px);
            overflow: auto;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            background: var(--paper);
            border-radius: 6px;
            box-shadow: 0 50px 120px rgba(0, 0, 0, .45);
            animation: rise .45s var(--ease) both;
        }

        .qv-close {
            position: absolute;
            top: 14px;
            inset-inline-end: 14px;
            z-index: 3;
            width: 42px;
            height: 42px;
            border: 1px solid var(--line-strong);
            border-radius: 50%;
            background: rgba(251, 249, 244, .9);
            display: grid;
            place-items: center;
            color: var(--ink);
            transition: background .25s var(--ease), color .25s var(--ease);
        }

        .qv-close:hover { background: var(--onyx); color: var(--gold-2); border-color: var(--onyx); }

        .qv-gallery {
            padding: 18px;
            display: grid;
            gap: 12px;
            align-content: start;
        }

        .qv-main {
            position: relative;
            aspect-ratio: 3 / 4;
            border-radius: 4px;
            overflow: hidden;
            background: var(--sand);
        }

        .qv-main > img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .qv-thumbs {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .qv-thumbs button {
            flex: 0 0 64px;
            height: 80px;
            padding: 0;
            border: 1px solid transparent;
            border-radius: 4px;
            overflow: hidden;
            background: var(--sand);
            opacity: .6;
            transition: opacity .25s var(--ease), border-color .25s var(--ease);
        }

        .qv-thumbs button.active,
        .qv-thumbs button:hover { opacity: 1; border-color: var(--gold); }
        .qv-thumbs img { width: 100%; height: 100%; object-fit: cover; }

        .qv-info {
            padding: 58px 44px 40px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .qv-info h2 {
            margin: 0;
            font-family: var(--serif);
            font-size: clamp(30px, 3vw, 42px);
            font-weight: 500;
            line-height: 1.12;
        }

        html[lang="ar"] .qv-info h2 { font-weight: 700; line-height: 1.4; }

        .qv-code {
            color: var(--muted);
            font-size: 11px;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .qv-price {
            font-family: var(--serif);
            font-size: 34px;
            font-weight: 600;
            color: var(--ink);
        }

        .qv-stock {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--ink);
        }

        html[lang="ar"] .qv-stock,
        html[lang="ar"] .qv-code { letter-spacing: 0; font-size: 13px; }

        .qv-stock:before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4d8b5a;
        }

        .qv-stock.out { color: var(--muted); }
        .qv-stock.out:before { background: #b3473b; }

        .qv-details {
            margin: 6px 0 0;
            padding: 18px 0;
            border-block: 1px solid var(--line);
            display: grid;
            gap: 10px;
        }

        .qv-details div {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 13.5px;
        }

        .qv-details dt {
            color: var(--muted);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        html[lang="ar"] .qv-details dt { letter-spacing: 0; font-size: 13px; }
        .qv-details dd { margin: 0; font-weight: 600; text-align: end; }

        .qv-buy {
            display: flex;
            gap: 12px;
            margin-top: auto;
            padding-top: 8px;
        }

        .qv-buy .qty { margin-top: 0; height: 52px; }
        .qv-buy .qty button { width: 40px; height: 100%; }
        .qv-buy .qty span { min-width: 30px; font-size: 14px; }
        .qv-buy .btn { flex: 1; }
        .qv-buy .btn:disabled { opacity: .45; cursor: not-allowed; transform: none; }

        @media (max-width: 820px) {
            .qv-modal { padding: 0; align-items: flex-end; }
            .qv-card {
                grid-template-columns: 1fr;
                max-height: 92vh;
                border-radius: 14px 14px 0 0;
            }
            .qv-gallery { padding: 12px 12px 0; }
            .qv-main { aspect-ratio: auto; height: min(40vh, 380px); }
            .qv-info { padding: 22px 20px 0; }
            .qv-buy { position: sticky; bottom: 0; background: var(--paper); padding: 14px 0 18px; margin-top: 4px; box-shadow: 0 -12px 20px -12px rgba(13, 12, 10, .12); }
        }

        /* ---------- Variant picker ---------- */
        .qv-options { display: grid; gap: 18px; }
        .qv-options:empty { display: none; }

        .qv-option-label {
            display: flex;
            gap: 8px;
            margin-bottom: 10px;
            color: var(--muted);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        .qv-option-label b { color: var(--ink); font-weight: 600; letter-spacing: .06em; text-transform: none; font-size: 13px; }
        html[lang="ar"] .qv-option-label { letter-spacing: 0; font-size: 13px; }

        .swatches,
        .sizes { display: flex; flex-wrap: wrap; gap: 10px; }

        .swatch {
            position: relative;
            width: 36px;
            height: 36px;
            padding: 0;
            border: 1px solid var(--line-strong);
            border-radius: 50%;
            background: var(--swatch, #ddd);
            box-shadow: inset 0 0 0 3px var(--paper);
            transition: border-color .25s var(--ease), transform .25s var(--ease);
        }

        .swatch:hover { transform: scale(1.06); }
        .swatch.active { border-color: var(--ink); box-shadow: inset 0 0 0 3px var(--paper), 0 0 0 1px var(--ink); }

        .size-chip {
            min-width: 50px;
            height: 42px;
            padding: 0 16px;
            border: 1px solid var(--line-strong);
            border-radius: 4px;
            background: #fff;
            font-size: 13px;
            font-weight: 600;
            transition: background .25s var(--ease), color .25s var(--ease), border-color .25s var(--ease);
        }

        .size-chip:hover { border-color: var(--ink); }
        .size-chip.active { background: var(--onyx); border-color: var(--onyx); color: var(--gold-2); }

        .swatch.unavailable { opacity: .45; }
        .swatch.unavailable:after {
            content: "";
            position: absolute;
            left: 50%;
            top: 4px;
            bottom: 4px;
            width: 1px;
            background: var(--ink);
            transform: rotate(45deg);
        }

        .size-chip.unavailable { color: var(--muted); text-decoration: line-through; background: transparent; }
        .swatch:disabled,
        .size-chip:disabled { cursor: not-allowed; transform: none; }

        .cart-variant {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 4px;
            color: var(--muted);
            font-size: 12px;
        }

        .cart-variant i {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            border: 1px solid var(--line-strong);
            background: var(--swatch, transparent);
        }

        /* ---------- Motion ---------- */
        @keyframes rise {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        @keyframes shimmer {
            from { background-position: 100% 0; }
            to { background-position: -100% 0; }
        }

        @keyframes bump {
            0%, 100% { transform: scale(1); }
            40% { transform: scale(1.35); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *:before, *:after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
                scroll-behavior: auto !important;
            }
        }

        /* ---------- Responsive ---------- */
        @media (max-width: 1100px) {
            .header-inner { grid-template-columns: 1fr auto; gap: 14px; }
            .search { grid-column: 1 / -1; order: 3; padding-bottom: 14px; }
            .search-suggestions { top: 0; position: relative; }
            .benefits { grid-template-columns: repeat(2, 1fr); }
            .benefit:nth-child(3) { border-inline-start: 0; }
            .benefit:nth-child(n+3) { border-top: 1px solid var(--line); }
            .grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 820px) {
            .style-band { grid-template-columns: 1fr; }
            .hero-logo { width: min(240px, 58%); }
            .style-band-copy { padding: 60px 36px 10px; text-align: center; }
            .style-band p { margin-inline: auto; }
            .style-band img { height: 260px; padding: 30px 40px 50px; }
            .grid { grid-template-columns: repeat(2, 1fr); gap: 36px 16px; }
        }

        @media (max-width: 640px) {
            .wrap,
            .search-suggestions-inner { width: calc(100% - 32px); }
            .notice-inner > :not(:first-child) { display: none; }
            .header-inner { min-height: 70px; }
            .brand-mark { width: 42px; height: 42px; }
            .brand strong { font-size: 21px; }
            .brand small { letter-spacing: .26em; }
            .icon-btn { padding: 0 10px; }
            .account-btn .btn-text,
            #cartButton [data-i18n] { display: none; }
            .hero { padding-top: 16px; }
            .hero-panel:before,
            .style-band:before { inset: 10px; }
            .hero-panel { padding: 44px 20px 30px; }
            .hero-corner { width: 30px; height: 30px; }
            .hero-logo { width: min(210px, 64%); margin: 22px auto 20px; }
            .hero h1 { font-size: 30px; }
            html[lang="ar"] .hero h1 { font-size: 28px; }
            .hero-actions .btn { width: 100%; }
            .benefit { padding: 26px 10px 24px; gap: 8px; }
            .benefit-icon { width: 44px; height: 44px; }
            .benefit span:not(.benefit-icon) { font-size: 12px; }
            .section { padding: 60px 0; }
            .section-head { margin-bottom: 30px; }
            .toolbar { justify-content: stretch; }
            .toolbar .select { flex: 1; }
            .grid { gap: 30px 12px; }
            .product-body { padding-top: 12px; }
            .product-name { font-size: 13px; min-height: 38px; }
            .price { font-size: 19px; }
            .add-btn { width: 36px; height: 36px; }
            .stock { padding: 5px 9px; font-size: 8.5px; letter-spacing: .12em; }
            .style-band-copy { padding: 52px 24px 6px; }
            .footer-base { flex-direction: column; align-items: center; }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/taj-store-editorial.css') }}?v=7">
    <meta name="theme-color" content="#592333">
    @if(empty($lookShare))
    <meta name="description" content="Taj Mahal Fashion Store — fashion catalog, prices and WhatsApp orders.">
    <meta property="og:type" content="{{ isset($storeProduct) ? 'product' : 'website' }}">
    <meta property="og:description" content="Browse Taj Mahal fashion, current prices and order through WhatsApp.">
    <meta property="og:title" content="{{ $storeProduct->name ?? 'Taj Mahal Fashion Store' }}">
    <meta property="og:image" content="{{ isset($storeProduct) && $storeProduct->image && trim(explode(',', $storeProduct->image)[0]) !== 'no-image.png' ? asset('images/products/' . rawurlencode(trim(explode(',', $storeProduct->image)[0]))) : (!empty($storeSettings['hero_image_path']) ? route('store.hero-image') : asset('images/store/taj-reference-bg-hq.webp')) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @endif
    <link rel="manifest" href="{{ asset('store.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/store/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/taj-store-features.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/taj-store-vyra-local.css') }}?v=22">
<link rel="stylesheet" href="/css/taj-store-look-experiment.css?v=9">
<link rel="stylesheet" href="/css/taj-store-cinema.css?v=6">
<link rel="stylesheet" href="/css/taj-store-ux.css?v=4">
<link rel="stylesheet" href="/css/taj-store-commerce.css?v=5">
    <link rel="stylesheet" href="{{ asset('css/taj-discovery.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/taj-store-restored-catalog.css') }}?v=1">
</head>
<body>
    <div class="notice">
        <div class="wrap notice-inner">
            <span data-i18n="notice_left">Discover the new season at Taj Mahal</span>
            <span class="dot" aria-hidden="true"></span>
            <span data-i18n="notice_right">Shop and earn rewards</span>
        </div>
    </div>

    <header class="header">
        <div class="wrap header-inner">
            <a class="brand brand-logo-only" href="{{ route('store.generalhub') }}" aria-label="Taj Mahal Fashion Store">
                <span class="brand-mark"><img src="{{ asset('images/logo.png') }}" alt="Taj Mahal" width="700" height="482"></span>
            </a>

            <form class="search" id="searchForm">
                <input id="searchInput" type="search" placeholder="Search shirts, jeans, dresses, shoes..." autocomplete="off" dir="auto">
                <button type="submit" aria-label="Search"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
            </form>

            <div class="header-actions">
                <button class="icon-btn lang-btn" type="button" id="languageToggle" aria-label="Switch language">AR</button>
                <button class="icon-btn account-btn" type="button" id="accountButton" aria-label="Open account">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                    <span class="btn-text" id="accountButtonLabel" data-i18n="account">Account</span>
                </button>
                <button class="icon-btn" type="button" id="favoritesButton" aria-label="Saved products"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20.8 8.6c0 4.4-8.8 9.4-8.8 9.4s-8.8-5-8.8-9.4C3.2 3.3 9.2 3.1 12 7c2.8-3.9 8.8-3.7 8.8 1.6Z"/></svg><span id="favoriteCount">0</span></button>
                <button class="icon-btn" type="button" id="cartButton" aria-label="Open cart">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                    <span data-i18n="bag">Bag</span>
                    <span class="badge" id="cartCount">0</span>
                </button>
            </div>
        </div>
    </header>

    <nav class="nav">
        <div class="wrap nav-scroll" id="categoryNav">
            <button class="cat-pill active" data-category="" data-name="" data-all-category>All Fashion</button>
        </div>
    </nav>

    <div class="search-suggestions" id="searchSuggestions"></div>

    <main>
        <section class="hero">
            <div class="wrap hero-grid">
                <div class="hero-panel" @if(!empty($storeSettings['hero_image_path'])) style="background-image:url('{{ route('store.hero-image') }}')" @endif>
                    <div class="hero-content">
                        <img class="hero-brand-logo" src="{{ asset('images/logo.png') }}" alt="Taj Mahal" fetchpriority="high" decoding="async" width="700" height="482">
                        <span class="hero-brand-subtitle" data-i18n="brand_subtitle">Fashion Store</span>
                        <h1 data-i18n-html="hero_title">Elegance, crafted for <span>every day.</span></h1>
                        <p data-i18n="hero_text">Discover curated fashion, timeless details and a refined shopping experience.</p>
                        <div class="hero-actions">
                            <button class="btn btn-dark" type="button" data-category="" data-name=""><span data-i18n="shop_now">Shop Now</span><svg class="btn-arrow" width="18" height="10" viewBox="0 0 18 10" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="M0 5h16M12 1l4 4-4 4"/></svg></button>
                            <button class="btn btn-ghost" type="button" id="heroAccount" data-i18n="shop_membership">My membership</button>
                        </div>
                    </div>
                    <div class="shop-hero-photo"><picture><source media="(max-width: 760px)" srcset="{{ asset('images/store/taj-burgundy-hero-mobile-v2.webp') }}"><img src="{{ asset('images/store/taj-burgundy-hero-v1.webp') }}" alt="" width="1672" height="941" fetchpriority="{{ request()->has('classic') ? 'high' : 'low' }}" loading="{{ request()->has('classic') ? 'eager' : 'lazy' }}" decoding="async"></picture></div>
                </div>
            </div>
        </section>

                <div class="shop-brand-strip" aria-hidden="true"><div class="shop-brand-strip-track"><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span></div><div class="shop-brand-strip-track"><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span><span>TAJ MAHAL</span><span>✦</span></div></div>
                <section class="wrap tm-showcase" hidden>
                    <h2 id="tmCollectionTitle">المجموعات</h2>
                    <div id="tmCollections"></div>
                </section>
                <section class="wrap store-categories" id="shopCategories">
                    <h2 data-i18n="top_categories">Shop by category</h2>
                    <div class="side-list" id="sideCategoryList">
                        <button type="button" data-category="" data-name="" data-all-category><span>All Fashion</span><span>></span></button>
                    </div>
                </section>


        <section class="section" id="productsSection">
            <div class="wrap">
                <div class="section-head">
                    <span class="eyebrow" data-i18n="collection_eyebrow">The Collection</span>
                    <h2 id="productsTitle">Fresh Arrivals</h2>
                    <p id="productsSubtitle" data-i18n="loading_products">Loading products...</p>
                </div>

                @if(config('taj_catalog.enabled') && ($tajFields = \App\Services\TajCatalog::form(null, true)))
                <style>
                    html[lang="ar"] .taj-filters [lang="en"],html[lang="en"] .taj-filters [lang="ar"]{display:none}
                    .taj-filters{border:1px solid #ded8cf;border-radius:16px;margin:16px 0;overflow:hidden}
                    .taj-filters summary{display:flex;align-items:center;gap:10px;padding:14px 18px;font-weight:650;cursor:pointer;list-style:none}
                    .taj-filters summary:after{content:'+';margin-inline-start:auto;font-size:20px}
                    .taj-filters[open] summary:after{content:'−'}
                    .taj-filters fieldset{border:0;border-top:1px solid #e6e1d9;padding:8px 0 14px;min-width:0;margin:0 16px}
                    .taj-filters legend{font-weight:600;padding-inline-end:12px;font-size:15px}
                    .taj-filters label{display:inline-flex;position:relative;cursor:pointer;margin-block:4px;margin-inline-end:5px}
                    .taj-filters fieldset input{position:absolute;opacity:0}
                    .taj-filters fieldset input:focus-visible~span{outline:2px solid #ab7d47}
                    .taj-filters label span{padding:8px 15px;border-radius:24px;border:1px solid #ded8cf;font-size:14px}
                    .taj-filters fieldset input:checked~span{background:#30241e;color:white;border-color:#30241e}
                    .taj-filters fieldset input:checked~span:before{content:'✓ ';font-weight:700}
                    .taj-filters .actions{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:#faf7f2;color:#30241e}
                    .taj-filters button{padding:10px 14px;border-radius:24px;cursor:pointer;background:#30241e;color:white;border:none;font:inherit}
                    @media(max-width:680px){.taj-filters .choices{max-height:49vh;overflow:auto;overscroll-behavior:contain}.taj-filters label span{padding:10px 12px}}
                </style>
                <details class="taj-filters">
                    <summary><span lang="ar">خصائص المنتج والمجموعات</span><span lang="en">Product filters and collections</span><small id="tajSelected"></small></summary>
                    <div class="choices">
                    @foreach($tajFields['groups'] as $group)
                        <fieldset data-categories="{{ implode(',', $group['categories']) }}">
                            <legend><span lang="ar">{{ $group['ar'] }}</span><span lang="en">{{ $group['en'] }}</span></legend>
                            @foreach($group['items'] as $option)
                                <label>@if($option->image)<img loading="lazy" width="40" height="40" style="border-radius:12px;object-fit:cover;margin-inline-end:6px" src="{{ $option->image }}" alt="">@endif<input type="checkbox" value="{{ $option->id }}"><span lang="ar">{{ $option->ar }}</span><span lang="en">{{ $option->en }}</span></label>
                            @endforeach
                        </fieldset>
                    @endforeach
                    </div>
                    <div class="actions">
                        <button type="button" id="tajClear"><span lang="ar">مسح الخيارات</span><span lang="en">Clear selections</span></button>
                        <button type="button" id="tajShow"><span lang="ar">عرض النتائج</span><span lang="en">View results</span> <span id="tajTotal" aria-live="polite"></span></button>
                    </div>
                </details>
                <dialog id="tmSheet" class="taj-filters" aria-labelledby="tmSheetTitle">
                    <header><strong id="tmSheetTitle"><span lang="ar">فلترة وترتيب</span><span lang="en">Filter and sort</span></strong>
                    <button type="button" aria-label="إغلاق / Close">×</button></header>
                </dialog>
                @endif
                <div class="toolbar">
                    <select class="select" id="subCategoryFilter" aria-label="Subcategory"><option value="">—</option></select>
                    <input class="select store-filter" id="minPrice" type="number" min="0" placeholder="Min price" aria-label="Minimum price">
                    <input class="select store-filter" id="maxPrice" type="number" min="0" placeholder="Max price" aria-label="Maximum price">
                    <input class="select store-filter" id="sizeFilter" list="sizeFilterList" maxlength="60" placeholder="Size" aria-label="Size">
                    <input class="select store-filter" id="colorFilter" list="colorFilterList" maxlength="60" placeholder="Color" aria-label="Color">
                    <button class="btn btn-light filter-reset" id="resetFilters" type="button" data-i18n="filter_reset">Reset filters</button>
                    <select class="select" id="sortSelect" aria-label="Sort products">
                        <option value="newest" data-i18n="sort_newest">Newest</option>
                        <option value="name" data-i18n="sort_name">Name</option>
                        <option value="price_asc" data-i18n="sort_price_asc">Price low to high</option>
                        <option value="price_desc" data-i18n="sort_price_desc">Price high to low</option>
                    </select>
                    <select class="select" id="stockSelect" aria-label="Stock filter">
                        <option value="" data-i18n="stock_all">All products</option>
                        <option value="1" data-i18n="stock_in">In stock only</option>
                    </select>
                </div>

                <datalist id="sizeFilterList"></datalist><datalist id="colorFilterList"></datalist>
                <div class="grid" id="productsGrid"></div>
                <div class="loading" id="loadingState" data-i18n="loading_products">Loading products...</div>
                <div class="empty" id="emptyState" hidden data-i18n="empty_products">No products found for this view.</div>
                <div style="display:flex; justify-content:center; margin-top:24px;">
                    <button class="btn btn-light" type="button" id="loadMoreButton" hidden data-i18n="load_more">Load More</button>
                </div>
            </div>
        </section>

        <section class="shop-membership-section" id="shopMembership">
            <div class="wrap">
                <div class="shop-member-banner">
                    <div class="shop-member-copy"><span class="shop-member-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M3 7h18v4H3zM5 11h14v10H5zM12 7v14M12 7C5 7 7 0 12 7M12 7c7 0 5-7 0 0"/></svg></span><div><h2 data-i18n="footer_member_title">Your style. Your rewards.</h2><p data-i18n="footer_member_text">Join Taj Mahal and enjoy rewards as you shop.</p></div></div>
                    <button class="btn" type="button" data-open-account data-i18n="shop_membership">My membership</button>
                </div>
            </div>
        </section>
    </main>

    <div class="drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="drawer" aria-label="Shopping cart">
        <div class="drawer-head">
            <strong data-i18n="your_bag">Your Bag</strong>
            <button class="icon-btn" type="button" id="closeCartButton" aria-label="Close cart"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="drawer-body" id="cartItems"></div>
        <div class="drawer-foot">
            <label class="store-note"><span data-i18n="order_note">Order notes</span><textarea id="orderNote" maxlength="500" rows="2"></textarea></label>
            <p class="order-disclaimer" data-i18n="order_disclaimer">Stock, price and rewards are confirmed by staff. Sending this request does not create a sale.</p>
            <div class="total-row">
                <strong data-i18n="total">Total</strong>
                <strong id="cartTotal">ILS 0.00</strong>
            </div>
            <button class="btn btn-dark" type="button" style="width:100%;" id="checkoutButton" data-i18n="continue_checkout">Order via WhatsApp</button>
        </div>
    </aside>

    <section class="qv-modal" id="quickView" aria-label="Product details">
        <div class="qv-card" role="dialog" aria-modal="true" aria-labelledby="qvName">
            <button class="qv-close" type="button" id="closeQuickView" aria-label="Close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            <div class="qv-gallery">
                <div class="qv-main" id="qvMain"></div>
                <div class="qv-thumbs" id="qvThumbs"></div>
            </div>
            <div class="qv-info">
                <span class="eyebrow" id="qvCategory"></span>
                <h2 id="qvName"></h2>
                <span class="qv-code" id="qvCode"></span>
                <span class="qv-price" id="qvPrice"></span>
                <span class="qv-stock" id="qvStock"></span>
                <div class="qv-options" id="qvOptions"></div>
                <dl class="qv-details" id="qvDetails"></dl>
                <div class="product-links"><a id="fullProductLink" class="btn btn-light" data-i18n="full_details">Full details</a><button id="shareProduct" type="button" class="btn btn-light" data-i18n="share_product">Share</button></div>
                <div class="qv-buy">
                    <div class="qty">
                        <button type="button" id="qvMinus" aria-label="Decrease">-</button>
                        <span id="qvQty">1</span>
                        <button type="button" id="qvPlus" aria-label="Increase">+</button>
                    </div>
                    <button class="btn btn-dark" type="button" id="qvAdd"><span id="qvAddLabel">Add to bag</span></button>
                </div>
            </div>
        </div>
        <section id="tmSimilar" hidden><h2></h2><div></div></section>
    </section>

    <section class="account-modal" id="accountModal" aria-label="Customer account">
        <div class="account-card">
            <div class="account-head">
                <strong data-i18n="account">Account</strong>
                <button class="icon-btn" type="button" id="closeAccountButton" aria-label="Close account"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="account-body">
                <div id="accountSignedOut">
                    <div class="account-tabs">
                        <button type="button" class="active" data-auth-mode="login" data-i18n="login">Login</button>
                        <button type="button" data-auth-mode="signup" data-i18n="signup">Sign up</button>
                    </div>
                    <p class="account-note" id="accountHelp" data-i18n="login_help">Enter the phone number saved in Taj Mahal to see your points.</p>
                    <form id="accountForm">
                        <div class="account-field" id="nameField" hidden>
                            <label for="accountName" data-i18n="full_name">Full name</label>
                            <input id="accountName" type="text" autocomplete="name">
                        </div>
                        <div class="account-field">
                            <label for="accountPhone" data-i18n="phone">Phone</label>
                            <input id="accountPhone" type="tel" autocomplete="tel" required>
                        </div>
                        <div class="account-field" id="passwordField">
                            <label for="accountPassword" data-i18n="password">Password</label>
                            <input id="accountPassword" type="password" autocomplete="current-password" required>
                        </div>
                        <div class="account-field" id="confirmPasswordField" hidden>
                            <label for="accountPasswordConfirmation" data-i18n="confirm_password">Confirm password</label>
                            <input id="accountPasswordConfirmation" type="password" autocomplete="new-password">
                        </div>
                        <div class="account-field" id="emailField" hidden>
                            <label for="accountEmail" data-i18n="email_optional">Email optional</label>
                            <input id="accountEmail" type="email" autocomplete="email">
                        </div>
                        <button class="btn btn-dark" type="submit" style="width:100%;" id="accountSubmitButton" data-i18n="login">Login</button>
                        <div class="account-actions">
                            <button class="account-link" type="button" id="forgotPasswordButton" data-i18n="forgot_password">Forgot password?</button>
                            <button class="account-link" type="button" id="backToLoginButton" data-i18n="back_to_login" hidden>Back to login</button>
                        </div>
                        <div class="account-message" id="accountMessage"></div>
                    </form>
                </div>
                <div id="accountSignedIn" hidden>
                    <div class="membership-pass"><div class="membership-label">TAJ MAHAL PRIVILEGE</div><svg id="memberBarcode" role="img" aria-label="Membership barcode"></svg><strong id="memberBarcodeCode"></strong><small data-i18n="scan_member">Show your membership code to staff when paying.</small></div>
                    <div class="customer-card">
                        <h3 id="customerName"></h3>
                        <div class="customer-meta">
                            <div><span data-i18n="customer_code">Customer code</span><strong id="customerCode"></strong></div>
                            <div><span data-i18n="phone">Phone</span><strong id="customerPhone"></strong></div>
                            <div><span data-i18n="email">Email</span><strong id="customerEmail"></strong></div>
                            <div><span data-i18n="reward_status">Status</span><strong id="customerStatus"></strong></div>
                        </div>
                        <div class="points-grid">
                            <div class="points-box">
                                <span data-i18n="points">Points</span>
                                <strong id="customerPoints">0</strong>
                            </div>
                            <div class="points-box">
                                <span data-i18n="points_value">Value</span>
                                <strong id="customerValue">0</strong>
                            </div>
                            <div class="points-box">
                                <span data-i18n="points_earned">Earned</span>
                                <strong id="customerPointsEarned">0</strong>
                            </div>
                            <div class="points-box">
                                <span data-i18n="points_redeemed">Redeemed</span>
                                <strong id="customerPointsRedeemed">0</strong>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-light" type="button" style="width:100%; margin-top:14px;" id="logoutButton" data-i18n="logout">Logout</button>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="wrap">
            <div class="shop-footer-grid">
                <div class="shop-footer-brand"><a href="{{ route('store.generalhub') }}"><img src="{{ asset('images/logo.png') }}" alt="Taj Mahal"></a><p data-i18n="footer_text">Curated fashion, timeless details, and a shopping experience made with care.</p></div>
                <div class="shop-footer-column"><h3 data-i18n="footer_shop">Shop</h3><a href="{{ route('store.generalhub') }}" data-i18n="shop_home">Home</a><a href="{{ route('store.generalhub') }}#shopCategories" data-i18n="shop_categories">Categories</a><a href="{{ route('store.generalhub') }}#productsSection" data-i18n="shop_products">Products</a></div>
                <div class="shop-footer-column"><h3 data-i18n="footer_account">Your account</h3><button type="button" data-open-account data-i18n="account">Account</button><button type="button" data-open-account data-i18n="shop_membership">My membership</button><button type="button" id="footerFavorites" data-i18n="favorites">Saved products</button><button type="button" id="footerCart" data-i18n="bag">Bag</button></div>
                <div class="shop-footer-column"><h3 data-i18n="footer_help">Need help?</h3><p data-i18n="footer_help_text">Contact us for help with products and orders.</p><a class="shop-footer-wa" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $storeSettings['whatsapp'] ?? '970598579108') }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 11.5a8 8 0 0 1-8 8 8 8 0 0 1-4-1L4 20l1.4-4A8 8 0 1 1 20 11.5Z"/><path d="M9 8c-2 2 3 7 5 7l2-2-3-2-1 1-2-2 1-1-2-1Z"/></svg><span data-i18n="footer_whatsapp">WhatsApp</span></a><div class="shop-social-links">
<a class="shop-social-link" href="https://www.facebook.com/palestine.tajmahal" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 21v-8h2.7l.4-3H14V8c0-.9.3-1.5 1.6-1.5H17V3.8c-.5-.1-1.4-.2-2.4-.2-2.4 0-4.1 1.5-4.1 4.2V10H8v3h2.5v8z"/></svg><span data-i18n="footer_facebook">Facebook</span></a>
<a class="shop-social-link" href="https://m.me/palestine.tajmahal" target="_blank" rel="noopener noreferrer" aria-label="Messenger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3C6.7 3 3 6.7 3 11.4c0 2.7 1.2 4.9 3.3 6.5V21l3-1.7c.9.2 1.8.4 2.7.4 5.3 0 9-3.7 9-8.4S17.3 3 12 3Z"/><path d="m7 14 4-5 3 2 3-2-4 5-3-2z" fill="currentColor" stroke="none"/></svg><span data-i18n="footer_messenger">Messenger</span></a>
</div></div>
            </div>
            @if(auth()->check() && auth()->user()->hasAdminFeatureAccess())
                <p style="text-align:center;margin:0 0 15px"><a href="{{ route('store.settings') }}" style="color:#d5b674;text-decoration:underline">Store management / إدارة المتجر</a></p>
            @endif
            <div class="footer-base">
                <span>&copy; {{ date('Y') }} Taj Mahal Fashion Store</span>
                <span data-i18n="footer_rights">All rights reserved</span><span class="shop-footer-payment"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="3"/></svg><span data-i18n="notice_left">Cash on delivery</span></span>
            </div>
        </div>
    </footer>

    <nav class="mobile-store-nav" aria-label="Store navigation">
        <button type="button" id="mobileHome"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.5"><path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/></svg><span data-i18n="mobile_home">Home</span></button>
        <button type="button" data-category="" data-name=""><svg viewBox="0 0 24 24" fill="none" stroke-width="1.5"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg><span data-i18n="mobile_shop">Shop</span></button>
        <button type="button" id="mobileBag"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.5"><path d="M5 8h14l-1 13H6L5 8zM9 8V6a3 3 0 0 1 6 0v2"/></svg><span data-i18n="bag">Bag</span></button>
        <button type="button" data-open-account><svg viewBox="0 0 24 24" fill="none" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><span data-i18n="account">Account</span></button>
    </nav>

    <script>
        const api = {
            categories: "{{ url('/api/v1/categories') }}",
            products: "{{ url('/api/v1/products') }}",
            customerLogin: "{{ url('/api/v1/customers/login') }}",
            customerRegister: "{{ url('/api/v1/customers/register') }}",
            customerProfile: "{{ url('/api/v1/customers/profile') }}",
            customerPasswordReset: "{{ url('/api/v1/customers/password/reset') }}",
            prices: "{{ url('/api/v1/prices') }}"
        };

        const defaultProductImage = "{{ asset('images/product-default.png') }}";
        const logoImage = "{{ asset('images/logo.png') }}";
        const translations = {
            en: {
                mobile_home: "Home", mobile_shop: "Shop", hero_brand_note: "THE SIGNATURE OF ELEGANCE",
                notice_left: "Discover the new season at Taj Mahal",
                notice_right: "Shop and earn rewards",
                brand_subtitle: "Fashion Store",
                search_placeholder: "Search shirts, jeans, dresses, shoes...",
                search_button: "Go",
                account: "Account",
                login: "Login",
                signup: "Sign up",
                login_help: "Enter the phone number saved in Taj Mahal to see your points.",
                signup_help: "Create your shopping profile or link an existing customer by phone.",
                full_name: "Full name",
                phone: "Phone",
                password: "Password",
                confirm_password: "Confirm password",
                forgot_password: "Forgot password?",
                back_to_login: "Back to login",
                reset_password: "Reset password",
                reset_help: "Enter your phone number and choose a new password.",
                email_optional: "Email optional",
                email: "Email",
                customer_code: "Customer code",
                reward_status: "Status",
                points: "Points",
                points_value: "Value",
                points_earned: "Earned",
                points_redeemed: "Redeemed",
                logout: "Logout",
                account_saved: "Welcome back. Your points are now connected.",
                account_created: "Your account is connected to Taj Mahal.",
                password_reset: "Your password has been reset.",
                account_not_found: "This phone is not registered. Please sign up first.",
                invalid_credentials: "Phone or password is incorrect.",
                phone_registered: "This phone already has an online account. Please login or reset the password.",
                password_mismatch: "Password confirmation does not match.",
                account_error: "Could not connect your account. Try again.",
                signed_in_as: "Hi",
                bag: "Bag",
                all_fashion: "All Fashion",
                top_categories: "Shop by category",
                hero_label: "New Season Collection",
                hero_title: "Elegance, crafted for <span>every day.</span>",
                hero_text: "Discover curated fashion, timeless details and a refined shopping experience.",
                shop_now: "Shop Now",
                step1_title: "Choose Category",
                step1_text: "Pick your section",
                step2_title: "Search Product",
                step2_text: "Find by name",
                step3_title: "Check Stock",
                step3_text: "See availability",
                step4_title: "Add to Bag",
                step4_text: "Build your cart",
                step5_title: "Checkout",
                step5_text: "Send the order",
                fresh_arrivals: "Fresh Arrivals",
                style_search: "Style Search",
                loading_products: "Loading products...",
                products_available: "available",
                sort_newest: "Newest",
                sort_name: "Name",
                sort_price_asc: "Price low to high",
                sort_price_desc: "Price high to low",
                stock_all: "All products",
                stock_in: "In stock only",
                empty_products: "No products found for this view.",
                load_more: "Load More",
                band_label: "Taj Mahal",
                band_title: "Where every piece tells a story.",
                band_text: "Timeless cuts, considered details, and collections chosen with care, all from the Taj Mahal catalog.",
                explore_collection: "Explore the collection",
                hero_secondary: "Join & earn points",
                promise1_title: "Authentic Pieces",
                promise1_text: "Original Taj Mahal collections",
                promise2_title: "Live Stock",
                promise2_text: "Real-time availability",
                promise3_title: "Reward Points",
                promise3_text: "Earn points on every order",
                promise4_title: "Easy Ordering",
                promise4_text: "Order in a few simple steps",
                product_code: "Code",
                brand: "Brand",
                unit: "Unit",
                category: "Category",
                color: "Color",
                size: "Size",
                select_options: "Select options",
                choose_option: "Choose size & color",
                loading_options: "Loading options...",
                hero_f1: "Live prices",
                hero_f2: "Real-time stock",
                hero_f3: "Reward points",
                collection_eyebrow: "The Collection",
                add_to_bag: "Add to bag",
                footer_text: "Curated fashion, timeless details, and a shopping experience made with care.",
                footer_rights: "All rights reserved",
                your_bag: "Your Bag",
                total: "Total",
                continue_checkout: "Order via WhatsApp",
                in_stock: "In stock",
                out_of_stock: "Out of stock",
                no_results: "No products found for",
                search_unavailable: "Search is unavailable right now.",
                cart_ready: "Cart is ready. Checkout API can be connected next.",
                checkout_success: "Order saved. Your points have been updated.",
                checkout_login_required: "Login or sign up before checkout.",
                checkout_empty: "Your bag is empty.",
                checkout_error: "Checkout could not be completed. Please review stock and try again.",
                lang_button: "AR"
            },
            ar: {
                mobile_home: "الرئيسية", mobile_shop: "تسوق", hero_brand_note: "توقيع الأناقة",
                notice_left: "موسم جديد متصل بكتالوج تاج محل",
                notice_right: "منتجات وأسعار وأقسام ومخزون مباشر",
                brand_subtitle: "متجر الأزياء",
                search_placeholder: "ابحث عن قمصان، جينز، فساتين، أحذية...",
                search_button: "بحث",
                account: "حسابي",
                login: "دخول",
                signup: "تسجيل",
                login_help: "ادخل رقم الهاتف المسجل في تاج محل لعرض نقاطك.",
                signup_help: "انشئ حساب تسوق أو اربط زبون موجود برقم الهاتف.",
                full_name: "الاسم الكامل",
                phone: "رقم الهاتف",
                password: "كلمة السر",
                confirm_password: "تأكيد كلمة السر",
                forgot_password: "نسيت كلمة السر؟",
                back_to_login: "رجوع لتسجيل الدخول",
                reset_password: "تغيير كلمة السر",
                reset_help: "ادخل رقم الهاتف واختار كلمة سر جديدة.",
                email_optional: "الإيميل اختياري",
                points: "النقاط",
                points_value: "القيمة",
                logout: "خروج",
                account_saved: "أهلا فيك. تم ربط نقاطك.",
                account_created: "تم ربط حسابك بتاج محل.",
                password_reset: "تم تغيير كلمة السر.",
                account_not_found: "هذا الرقم غير مسجل. اعمل تسجيل أولا.",
                invalid_credentials: "رقم الهاتف أو كلمة السر غير صحيحة.",
                password_mismatch: "تأكيد كلمة السر غير مطابق.",
                account_error: "تعذر ربط حسابك. حاول مرة ثانية.",
                signed_in_as: "مرحبا",
                bag: "السلة",
                all_fashion: "كل المنتجات",
                top_categories: "الأقسام",
                hero_label: "تشكيلة الموسم الجديد",
                hero_title: "أناقة صُنعت <span>لكل يوم.</span>",
                hero_text: "اكتشف أزياء مختارة بعناية وتفاصيل خالدة وتجربة تسوق راقية.",
                shop_now: "تسوق الآن",
                step1_title: "اختر القسم",
                step1_text: "حدد القسم المناسب",
                step2_title: "ابحث عن المنتج",
                step2_text: "ابحث بالاسم",
                step3_title: "تأكد من المخزون",
                step3_text: "شاهد التوفر",
                step4_title: "أضف للسلة",
                step4_text: "جهز طلبك",
                step5_title: "إتمام الطلب",
                step5_text: "أرسل الطلب",
                fresh_arrivals: "وصل حديثا",
                style_search: "نتائج البحث",
                loading_products: "جاري تحميل المنتجات...",
                products_available: "متوفر",
                sort_newest: "الأحدث",
                sort_name: "الاسم",
                sort_price_asc: "السعر من الأقل للأعلى",
                sort_price_desc: "السعر من الأعلى للأقل",
                stock_all: "كل المنتجات",
                stock_in: "المتوفر فقط",
                empty_products: "لا توجد منتجات في هذا العرض.",
                load_more: "تحميل المزيد",
                band_label: "تاج محل",
                band_title: "كل قطعة تحكي قصة أناقة.",
                band_text: "قصّات خالدة وتفاصيل مدروسة وتشكيلات مختارة بعناية، كلها من كتالوج تاج محل.",
                explore_collection: "اكتشف التشكيلة",
                hero_secondary: "انضم واجمع النقاط",
                promise1_title: "قطع أصلية",
                promise1_text: "تشكيلات تاج محل الأصلية",
                promise2_title: "مخزون مباشر",
                promise2_text: "التوفر لحظة بلحظة",
                promise3_title: "نقاط مكافآت",
                promise3_text: "اجمع نقاط مع كل طلب",
                promise4_title: "طلب سهل",
                promise4_text: "اطلب بخطوات بسيطة",
                product_code: "الكود",
                brand: "الماركة",
                unit: "الوحدة",
                category: "القسم",
                color: "اللون",
                size: "المقاس",
                select_options: "اختر الخيارات",
                choose_option: "اختر المقاس واللون",
                loading_options: "جاري تحميل الخيارات...",
                hero_f1: "أسعار مباشرة",
                hero_f2: "مخزون لحظي",
                hero_f3: "نقاط مكافآت",
                collection_eyebrow: "التشكيلة",
                add_to_bag: "أضف إلى السلة",
                checkout_empty: "سلتك فارغة.",
                footer_text: "أزياء مختارة وتفاصيل خالدة وتجربة تسوق مصنوعة بعناية.",
                footer_rights: "جميع الحقوق محفوظة",
                your_bag: "سلتك",
                total: "المجموع",
                continue_checkout: "إتمام الطلب عبر واتساب",
                in_stock: "متوفر",
                out_of_stock: "غير متوفر",
                no_results: "لا توجد منتجات لـ",
                search_unavailable: "البحث غير متاح حاليا.",
                cart_ready: "السلة جاهزة. يمكن ربط واجهة إتمام الطلب لاحقا.",
                lang_button: "EN"
            }
        };

        const state = {
            page: 1,
            perPage: 12,
            hasMore: false,
            loading: false,
            catalogError: false,
            categoryId: "",
            categoryName: "",
            search: "",
            sort: "newest",
            inStock: "",
            products: [],
            cart: readStoredCart(),
            customer: JSON.parse(localStorage.getItem("tajmahal_customer") || "null"),
            favorites: JSON.parse(localStorage.getItem("tajmahal_favorites") || "[]"), savedOnly: false,
            authMode: "login",
            locale: localStorage.getItem("tajmahal_locale") || "en"
        };

        if(state.customer && !state.customer.store_token){state.customer=null;localStorage.removeItem("tajmahal_customer");}
        const storeProductUrl = id => "{{ url('/onlinestore/products') }}/" + encodeURIComponent(id);
        Object.assign(translations.en,{favorites:"Saved products",image_unavailable:"Photo coming soon",filter_reset:"Reset",order_note:"Order notes",order_disclaimer:"Staff confirm availability, price and rewards. This is a request, not a completed sale.",full_details:"Full details",share_product:"Share",scan_member:"Show this member code to staff when paying.",all_subcategories:"All subcategories",min_price:"Min price",max_price:"Max price",filter_size:"Size",filter_color:"Color"});
        Object.assign(translations.ar,{favorites:"المفضلة",image_unavailable:"الصورة قريباً",filter_reset:"مسح الفلاتر",order_note:"ملاحظات الطلب",order_disclaimer:"تؤكد الموظفة التوفر والسعر والنقاط. إرسال الطلب ليس عملية بيع.",full_details:"التفاصيل كاملة",share_product:"مشاركة",scan_member:"أبرز رقم العضوية للموظفة عند الشراء.",all_subcategories:"كل الأقسام الفرعية",min_price:"أقل سعر",max_price:"أعلى سعر",filter_size:"المقاس",filter_color:"اللون"});
        const settings = @json($storeSettings ?? []);
        for(const lang of ["en","ar"]){
            if(settings["hero_title_"+lang]) translations[lang].hero_title=String(settings["hero_title_"+lang]).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");
            if(settings["hero_text_"+lang]) translations[lang].hero_text=settings["hero_text_"+lang];
        }
        translations.en.products_unavailable = "Products could not be loaded. Please try again.";
        translations.ar.products_unavailable = "\u062a\u0639\u0630\u0651\u0631 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a. \u062d\u0627\u0648\u0644 \u0645\u0631\u0629 \u0623\u062e\u0631\u0649.";
        const t = (key) => (translations[state.locale] && translations[state.locale][key]) || translations.en[key] || key;

        Object.assign(translations.en,{shop_home:"Home",shop_categories:"Categories",shop_products:"Products",shop_benefits:"Benefits",shop_membership:"My membership",notice_left:"Cash on delivery",notice_right:"Shop and earn rewards",brand_subtitle:"The new collection",hero_title:"Carefully selected pieces <span>for your refined taste</span>",hero_text:"Shop with us for a look filled with confidence and beauty.",shop_now:"Explore the collection",fresh_arrivals:"All products",shop_filter:"Filter",shop_sort:"Sort:",shop_details:"View details"});
        Object.assign(translations.ar,{shop_home:"الرئيسية",shop_categories:"التصنيفات",shop_products:"المنتجات",shop_benefits:"مزايا التسوق",shop_membership:"عضويتي",notice_left:"الدفع عند الاستلام",notice_right:"تسوّق واجمع نقاط المكافآت",brand_subtitle:"المجموعة الجديدة",hero_title:"قطع مختارة بعناية <span>تناسب ذوقك الرفيع</span>",hero_text:"تسوقي معنا لاطلالة مليئة بالثقة والجمال",shop_now:"تصفّح المجموعة",fresh_arrivals:"كل المنتجات",shop_filter:"فلترة",shop_sort:"ترتيب:",shop_details:"عرض التفاصيل"});
        document.getElementById("heroAccount").addEventListener("click",()=>document.getElementById("accountButton").click());
        Object.assign(translations.en,{footer_member_title:"Your style. Your rewards.",footer_member_text:"Join Taj Mahal and enjoy rewards as you shop.",footer_shop:"Shop",footer_account:"Your account",footer_help:"Need help?",footer_help_text:"Contact us for help with products and orders.",footer_whatsapp:"WhatsApp"});
        Object.assign(translations.ar,{footer_member_title:"أناقتك تستاهل مكافأة",footer_member_text:"انضم إلى تاج محل واجمع نقاط المكافآت مع مشترياتك.",footer_shop:"تسوّق",footer_account:"حسابي",footer_help:"بحاجة لمساعدة؟",footer_help_text:"تواصل معنا للاستفسار عن المنتجات والطلبات.",footer_whatsapp:"تواصل عبر واتساب"});
        document.getElementById("footerFavorites").addEventListener("click",()=>document.getElementById("favoritesButton").click());
        document.getElementById("footerCart").addEventListener("click",()=>document.getElementById("cartButton").click());
        Object.assign(translations.en,{footer_facebook:"Facebook",footer_messenger:"Messenger"});
        Object.assign(translations.ar,{footer_facebook:"فيسبوك",footer_messenger:"ماسنجر"});

        function applyLanguage() {
            const summary=document.querySelector('details.taj-filters summary');
            if(summary && matchMedia('(max-width:680px)').matches){
                summary.querySelector('[lang="ar"]').textContent='فلترة وترتيب';
                summary.querySelector('[lang="en"]').textContent='Filter and sort';
            }
            document.getElementById("tmCollectionTitle").textContent = state.locale==="ar" ? "تسوّقي حسب المجموعة" : "Shop collections";
            renderDiscovery();
            document.documentElement.lang = state.locale;
            document.documentElement.dir = state.locale === "ar" ? "rtl" : "ltr";
            document.querySelectorAll("[data-i18n]").forEach((element) => {
                element.textContent = t(element.dataset.i18n);
            });
            document.querySelectorAll("[data-i18n-html]").forEach((element) => {
                element.innerHTML = t(element.dataset.i18nHtml);
            });
            document.querySelectorAll("[data-all-category]").forEach((element) => {
                const label = element.querySelector("span") || element;
                label.textContent = t("all_fashion");
            });
            document.getElementById("searchInput").placeholder = t("search_placeholder");
            document.getElementById("languageToggle").textContent = t("lang_button");
            setAuthMode(state.authMode);
            renderCustomer();
            updateTitles();
            updateSubcategories();
            for (const [id,key] of [["minPrice","min_price"],["maxPrice","max_price"],["sizeFilter","filter_size"],["colorFilter","filter_color"]]) document.getElementById(id).placeholder=t(key);
        }

        const money = (value, currency = "ILS") => `${currency} ${Number(value || 0).toFixed(2)}`;
        let searchTimer = null;
        let searchSuggestionToken = 0;

        const escapeText = (value) => String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");

        async function fetchJson(url, signal) {
            const response = await fetch(url, { signal, headers: { "Accept": "application/json" } });
            if (!response.ok) throw new Error(`Request failed: ${response.status}`);
            return response.json();
        }

        async function postJson(url, body) {
            const response = await fetch(url, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json", ...(state.customer && state.customer.store_token ? {"Authorization": "Bearer " + state.customer.store_token} : {})
                },
                body: JSON.stringify(body)
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const error = new Error(`Request failed: ${response.status}`);
                error.status = response.status;
                error.payload = payload;
                throw error;
            }
            return payload;
        }

        function buildProductUrl(page) {
            const params = new URLSearchParams({ page, per_page: state.perPage, sort: state.sort });
            if (state.categoryId) params.set("category_id", state.categoryId);
            if (state.search) params.set("search", state.search);
            if (state.inStock) params.set("in_stock", state.inStock);
            for (const [id,key] of [["minPrice","min_price"],["maxPrice","max_price"],["sizeFilter","size"],["colorFilter","color"],["subCategoryFilter","sub_category_id"]]) {
                const value = document.getElementById(id).value.trim();
                if (value) params.set(key,value);
            }
            const options = Array.from(document.querySelectorAll(".taj-filters fieldset input:checked"), el => el.value);
            if (options.length) params.set("catalog_options", options.join(","));
            if (params.has("size") || params.has("color")) params.set("available_variant","1");
            return `${api.products}?${params.toString()}`;
        }

        function buildSearchUrl(term) {
            const params = new URLSearchParams({
                page: 1,
                per_page: 6,
                sort: "name",
                search: (term || "").trim()
            });
            return `${api.products}?${params.toString()}`;
        }

        const tmDiscovery = { covers:{}, collections:[], variants:[] };
        function tmPhoto(url) {
            const img = new Image();
            img.alt = "";
            img.loading = "lazy";
            img.onerror = () => { img.onerror = null; img.classList.add("tm-logo"); img.src = logoImage; };
            if (!url) img.className = "tm-logo";
            img.src = url || logoImage;
            return img;
        }

        function renderDiscovery() {
            const strip = document.getElementById("tmCollections");
            strip.replaceChildren();
            for (const entry of tmDiscovery.collections) {
                const button = document.createElement("button");
                button.type = "button";
                button.dataset.collection = entry.id;
                const label = document.createElement("span");
                label.textContent = entry[state.locale] || entry.ar;
                button.append(tmPhoto(entry.image),label);
                button.onclick = () => {
                    const target = document.querySelector('.taj-filters fieldset input[value="'+entry.id+'"]');
                    if (!target) return;
                    state.categoryId = state.categoryName = state.search = "";
                    document.getElementById("searchInput").value = "";
                    document.getElementById("subCategoryFilter").value = "";
                    document.querySelectorAll("[data-category]").forEach(el => el.classList.toggle("active", !el.dataset.category));
                    updateSubcategories();
                    document.querySelectorAll(".taj-filters fieldset input").forEach(el => el.checked = el === target);
                    for (const id of ["minPrice","maxPrice","sizeFilter","colorFilter","stockSelect"]) document.getElementById(id).value = "";
                    state.inStock = "";
                    target.dispatchEvent(new Event("change",{bubbles:true}));
                    document.getElementById("productsSection").scrollIntoView({behavior:"smooth"});
                };
                strip.append(button);
            }
            strip.parentElement.hidden = !strip.childElementCount;
            document.querySelectorAll("#sideCategoryList button[data-category]").forEach(button => {
                button.querySelector("img")?.remove();
                if (button.dataset.category && tmDiscovery.covers[button.dataset.category]) button.prepend(tmPhoto(tmDiscovery.covers[button.dataset.category]));
            });
            updateDiscoverSelection();
        }

        function updateDiscoverSelection(){
            const chosen = new Set(Array.from(document.querySelectorAll(".taj-filters fieldset input:checked"), el=>el.value));
            const names=[];
            document.querySelectorAll("#tmCollections button").forEach(button=>{
                const active=chosen.has(button.dataset.collection);
                button.setAttribute("aria-pressed",String(active));
                if(active) names.push(button.textContent);
            });
            return names.join(" · ");
        }

        async function loadDiscovery(){
            if (!document.querySelector(".taj-filters") || productPageId) return;
            try{
                const payload=await fetchJson("{{ url('/api/v1/discovery') }}");
                Object.assign(tmDiscovery,payload.data);
                renderDiscovery();
                const size=document.getElementById("sizeFilter"),color=document.getElementById("colorFilter");
                const updateLists=()=>{
                    for (const [input,key,other,otherKey] of [[size,"name",color,"color"],[color,"color",size,"name"]]) {
                        const list=document.getElementById(input.id+"List");
                        const choices=tmDiscovery.variants.filter(v=>!other.value || v[otherKey]===other.value).map(v=>v[key]).filter(Boolean);
                        list.replaceChildren(...Array.from(new Set(choices),v=>new Option(v,v)));
                        input.hidden=!tmDiscovery.variants.some(v=>v[key]);
                    }
                };
                size.oninput=color.oninput=updateLists;
                document.getElementById("resetFilters").addEventListener("click",updateLists);
                updateLists();
            }catch(e){ console.warn("Catalog suggestions unavailable"); }
        }

        function renderSimilar(product){
            const panel=document.getElementById("tmSimilar");
            const list=panel.querySelector("div");
            list.replaceChildren();
            panel.querySelector("h2").textContent=state.locale==="ar"?"قطع مشابهة":"You may also like";
            for (const item of product.similar || []){
                const link=document.createElement("a");
                link.href=storeProductUrl(item.id);
                const title=document.createElement("span"),price=document.createElement("b");
                title.textContent=item.name;
                price.textContent=money(item.final_price,item.currency);
                link.append(tmPhoto(item.image),title,price);
                list.append(link);
            }
            panel.hidden=!list.childElementCount;
        }

        function initDrawer(){
            const panel=document.querySelector(".taj-filters");
            if (!panel) return;
            const sheet=document.getElementById("tmSheet");
            const toolbar=document.getElementById("resetFilters").parentElement;
            const marker=document.createComment("toolbar");
            toolbar.before(marker);
            const mobile=matchMedia("(max-width: 680px)");
            const restore=()=>{
                marker.after(toolbar);
                panel.append(sheet.querySelector(".choices"),sheet.querySelector(".actions"));
                panel.open=false;
                document.body.classList.remove("tm-sheet-open");
            };
            sheet.addEventListener("close",restore);
            sheet.querySelector("button").onclick=()=>sheet.close();
            sheet.addEventListener("click",event=>{if(event.target===sheet && event.clientY<sheet.getBoundingClientRect().top)sheet.close()});
            panel.querySelector("summary").addEventListener("click",event=>{
                if(!mobile.matches)return;
                event.preventDefault();
                const choices=panel.querySelector(".choices");
                if(!choices)return;
                choices.prepend(toolbar);
                sheet.append(choices,panel.querySelector(".actions"));
                sheet.showModal();
                choices.scrollTop=0;
                document.body.classList.add("tm-sheet-open");
            });
            mobile.addEventListener("change",()=>{if(sheet.open)sheet.close()});
        }
        async function loadCategories() {
            try {
                const payload = await fetchJson(api.categories);
                renderCategories(Array.isArray(payload.data) ? payload.data : []);
            } catch (error) {
                document.getElementById("categoryNav").innerHTML = `<button class="cat-pill active" data-category="" data-name="" data-all-category>${t("all_fashion")}</button>`;
                document.getElementById("sideCategoryList").innerHTML = `<button type="button" class="active" data-category="" data-name="" data-all-category><span>${t("all_fashion")}</span><span>></span></button>`;
            }
        }

        let productRequest = 0;
        let productController = null;
        async function loadProducts({ append = false } = {}) {
            if (append && (state.loading || state.savedOnly || !state.hasMore)) return;
            const request = ++productRequest;
            if (productController) productController.abort();
            productController = new AbortController();
            const signal = productController.signal;
            const saved = state.savedOnly;
            const page = state.page;
            const empty = document.getElementById("emptyState");
            const more = document.getElementById("loadMoreButton");
            const total = document.getElementById("tajTotal");
            state.loading = true;
            state.catalogError = false;
            empty.hidden = true;
            empty.dataset.i18n = "empty_products";
            empty.textContent = t("empty_products");
            more.hidden = true;
            document.getElementById("loadingState").hidden = true;
            if (!append) {
                state.products = [];
                state.hasMore = false;
                if (total) total.textContent = "...";
                renderSkeletons();
                document.getElementById("productsSubtitle").textContent=t("loading_products");
            }

            try {
                const payload = saved
                    ? { data: await fetchSavedProducts(signal), meta: { has_more: false } }
                    : await fetchJson(buildProductUrl(page), signal);
                if (request !== productRequest) return;
                const products = Array.isArray(payload.data) ? payload.data : [];
                if (total) total.textContent = payload.meta?.total ?? products.length;
                state.products = append ? state.products.concat(products) : products;
                state.hasMore = Boolean(payload.meta?.has_more);
                state.loading = false;
                renderProducts();
            } catch (error) {
                if (request !== productRequest || error.name === "AbortError") return;
                state.catalogError = true;
                if (append) {
                    state.page = Math.max(1,page-1);
                } else {
                    if (total) total.textContent = "";
                    state.products = [];
                    state.hasMore = false;
                    document.getElementById("productsGrid").replaceChildren();
                }
                empty.dataset.i18n = "products_unavailable";
                empty.textContent = t("products_unavailable");
                empty.hidden = false;
            } finally {
                if (request === productRequest) {
                    state.loading = false;
                    productController = null;
                    more.hidden = saved || !state.hasMore;
                    updateTitles();
                }
            }
        }

        function renderCategories(categories) {
            categories = categories.map(c=>({
                ...c,sub_categories:(c.sub_categories||[]).filter(sub=>Number(sub.products_count)>0)
            }));
            categories.sort((a,b) => Number(Number(b.products_count)>0) - Number(Number(a.products_count)>0));
            state.categories = categories;
            const activeCategory = categories.find(category => String(category.id) === String(state.categoryId));
            state.categoryName = activeCategory?.name || "";
            updateSubcategories();
            const nav = document.getElementById("categoryNav");
            const buttons = categories.map((category) =>
                `<button class="cat-pill" data-category="${category.id}" data-name="${escapeText(category.name)}">${escapeText(category.name)}</button>`
            ).join("");
            nav.innerHTML = `<button class="cat-pill active" data-category="" data-name="" data-all-category>${t("all_fashion")}</button>${buttons}`;

            const side = document.getElementById("sideCategoryList");
            const sideButtons = categories.map((category) =>
                `<button type="button" data-category="${category.id}" data-name="${escapeText(category.name)}"><span>${escapeText(category.name)}</span><span>></span></button>`
            ).join("");
            side.innerHTML = `<button type="button" class="active" data-category="" data-name="" data-all-category><span>${t("all_fashion")}</span><span>></span></button>${sideButtons}`;
            document.querySelectorAll("[data-category]").forEach(button => {
                button.classList.toggle("active", String(button.dataset.category || "") === String(state.categoryId || ""));
            });
            renderDiscovery();
            updateTitles();
        }

        function renderSkeletons() {
            const card = `
                <article class="product-card skeleton" aria-hidden="true">
                    <div class="product-media"></div>
                    <div class="product-body">
                        <span class="skeleton-line w40"></span>
                        <span class="skeleton-line w80"></span>
                        <span class="skeleton-line w30"></span>
                    </div>
                </article>`;
            document.getElementById("productsGrid").innerHTML = card.repeat(8);
        }

        function mediaMarkup(image, alt) {
            if (!image) {
                return `<div class="media-placeholder"><img src="${logoImage}" alt=""><small>${t("image_unavailable")}</small></div>`;
            }
            return `<img src="${escapeText(image)}" alt="${escapeText(alt)}" loading="lazy" onerror="this.onerror=null;this.src='${defaultProductImage}'">`;
        }

        function renderProducts() {
            const grid = document.getElementById("productsGrid");
            const empty = document.getElementById("emptyState");
            if (state.loading && !state.products.length && !state.catalogError) return;
            if (!state.products.length) {
                grid.innerHTML = "";
                empty.hidden = false;
                return;
            }

            empty.hidden = true;
            grid.innerHTML = state.products.map(renderStoreCard).join("");
        }

        function renderStoreCard(product) {
            const id=Number(product.id), inStock=Boolean(product.in_stock), variants=Boolean(product.has_variants);
            const saved=state.favorites.includes(String(id)), ar=state.locale==="ar";
            const category=product.category?.name || (ar?"تاج محل":"Taj Mahal");
            const current=Number(product.final_price), old=Number(product.compare_at_price), discount=old>current&&current>=0?Math.round(100*(1-current/old)):0;
            const price=money(current,product.currency);
            const action=variants?'data-view':'data-add';
            return `<article class="product-card tm-catalog-card" data-card-id="${id}">
                <div class="product-media tm-catalog-media" data-view="${id}">
                    ${mediaMarkup(product.thumbnail || product.image,product.name)}
                    <button class="favorite-toggle ${saved?'saved':''}" type="button" data-favorite="${id}" aria-label="${t('favorites')}" aria-pressed="${saved}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20.8 8.6c0 4.4-8.8 9.4-8.8 9.4s-8.8-5-8.8-9.4C3.2 3.3 9.2 3.1 12 7c2.8-3.9 8.8-3.7 8.8 1.6Z"/></svg></button>
                    ${discount>0?`<span class="tm-catalog-sale">−${discount}%</span>`:''}
                    ${!inStock?`<span class="tm-catalog-sale tm-catalog-sold">${t('out_of_stock')}</span>`:''}
                    <button class="tm-catalog-preview" type="button" data-view="${id}" aria-label="${ar?'معاينة المنتج':'Quick view'}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.7"/></svg></button>
                </div>
                <div class="product-body tm-catalog-body">
                    <span class="tm-catalog-category">${escapeText(category)}</span>
                    <h3 class="product-name"><a href="${storeProductUrl(id)}">${escapeText(product.name)}</a></h3>
                    <div class="tm-catalog-price"><strong>${price}</strong>${discount?`<del>${money(old,product.currency)}</del>`:''}</div>
                    <div class="tm-catalog-actions"><button type="button" class="tm-catalog-add" ${inStock?` ${action}="${id}"`:'disabled'}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 8h14l1 13H4L5 8Z M9 8V6a3 3 0 0 1 6 0v2"/><path d="M12 11v6m-3-3h6"/></svg><span>${!inStock?t('out_of_stock'):variants?t('select_options'):t('add_to_bag')}</span></button><button type="button" class="tm-catalog-detail" data-view="${id}" aria-label="${ar?'تفاصيل المنتج':'Product details'}" title="${ar?'تفاصيل المنتج':'Product details'}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4M11 8v6M8 11h6"/></svg></button></div>
                </div>
            </article>`;
        }

        function closeSearchSuggestions() {
            document.getElementById("searchSuggestions").classList.remove("open");
        }

        function renderSearchSuggestions(products, term) {
            const panel = document.getElementById("searchSuggestions");
            if (!term) {
                panel.classList.remove("open");
                panel.innerHTML = "";
                return;
            }

            panel.classList.add("open");
            if (!products.length) {
                panel.innerHTML = `<div class="search-suggestions-inner"><div class="suggestion-empty">${t("no_results")} "${escapeText(term)}"</div></div>`;
                return;
            }

            const rows = products.map((product) => {
                const image = product.image || defaultProductImage;
                const category = product.category ? product.category.name : "";
                const stock = product.in_stock ? t("in_stock") : t("out_of_stock");
                return `
                    <button class="suggestion-item" type="button" data-suggestion="${product.id}" data-name="${escapeText(product.name)}">
                        <img src="${escapeText(image)}" alt="" onerror="this.onerror=null;this.src='${defaultProductImage}'">
                        <span>
                            <span class="suggestion-name">${escapeText(product.name)}</span>
                            <span class="suggestion-meta">${escapeText(category || product.code || "Fashion")} · ${stock}</span>
                        </span>
                        <span class="suggestion-price">${money(product.final_price, product.currency)}</span>
                    </button>
                `;
            }).join("");
            panel.innerHTML = `<div class="search-suggestions-inner">${rows}</div>`;
        }

        async function loadSearchSuggestions(term) {
            const token = ++searchSuggestionToken;
            const cleanTerm = term.trim();
            if (!cleanTerm) {
                renderSearchSuggestions([], "");
                return;
            }

            try {
                const payload = await fetchJson(buildSearchUrl(cleanTerm));
                if (token !== searchSuggestionToken) return;
                renderSearchSuggestions(Array.isArray(payload.data) ? payload.data : [], cleanTerm);
            } catch (error) {
                if (token !== searchSuggestionToken) return;
                const panel = document.getElementById("searchSuggestions");
                panel.classList.add("open");
                panel.innerHTML = `<div class="search-suggestions-inner"><div class="suggestion-empty">${t("search_unavailable")}</div></div>`;
            }
        }

        function updateTitles() {
            const title = document.getElementById("productsTitle");
            const subtitle = document.getElementById("productsSubtitle");
            if (state.savedOnly) { title.textContent = t("favorites"); subtitle.textContent = String(state.products.length); return; }
            const collectionName = updateDiscoverSelection();
            title.textContent = state.categoryName || collectionName || (state.search ? t("style_search") : t("all_fashion"));
            if (state.loading) { subtitle.textContent=t("loading_products"); return; }
            const fullTotal = document.getElementById('tajTotal')?.textContent;
            const count = fullTotal && /^[0-9]+$/.test(fullTotal) ? Number(fullTotal) : state.products.length;
            subtitle.textContent = state.locale === "ar" ? count + " منتج" : count + (count === 1 ? " product" : " products");
        }

        function setCategory(id, name) {
            if(productPageId){window.location.assign("{{ route('store.generalhub') }}?category="+encodeURIComponent(id||""));return;}
            state.savedOnly = false;
            state.categoryId = id || "";
            updateSubcategories();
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

        function searchTerm(term, { scroll = true, syncInput = true } = {}) {
            if(productPageId){if(scroll) window.location.assign("{{ route('store.generalhub') }}?search="+encodeURIComponent(term||""));return;}
            state.savedOnly = false;
            const query = (term || "").trim();
            state.categoryId = "";
            updateSubcategories();
            state.categoryName = "";
            state.search = query;
            state.page = 1;
            if (syncInput) {
                document.getElementById("searchInput").value = term || "";
            }
            document.querySelectorAll("[data-category]").forEach((button) => button.classList.toggle("active", !button.dataset.category));
            loadProducts();
            if (scroll) {
                document.getElementById("productsSection").scrollIntoView({ behavior: "smooth", block: "start" });
            }
        }

        const cartKey = (item) => item.key || `${item.id}:${item.variant_id || ""}`;

        function addToCart(productId, qty = 1, variant = null, source = null) {
            state.cart = readStoredCart();
            const product = state.products.find((item) => String(item.id) === String(productId))
                || (quickView.product && String(quickView.product.id) === String(productId) ? quickView.product : null);
            if (!product) return;
            if (product.has_variants && !variant) {
                openQuickView(product.id);
                return;
            }
            const key = `${product.id}:${variant ? variant.id : ""}`;
            const existing = state.cart.find((item) => cartKey(item) === key);
            if (existing) {
                existing.qty += qty;
            } else {
                state.cart.push({
                    key,
                    id: product.id,
                    variant_id: variant ? variant.id : null,
                    variant_name: variant ? variant.name : "",
                    variant_color: variant ? variant.color : "",
                    name: product.name,
                    code: product.code || "",
                    image: product.image || defaultProductImage,
                    price: Number(product.final_price ?? product.price ?? 0),
                    currency: product.currency || "ILS",
                    qty
                });
            }
            saveCart();
            const badge = document.getElementById("cartCount");
            badge.classList.remove("bump");
            void badge.offsetWidth;
            badge.classList.add("bump");
            document.dispatchEvent(new CustomEvent("taj:added",{detail:{product,qty,source}}));
        }

        const quickView = { product: null, qty: 1, token: 0, loading: false, color: null, variantId: null };

        const normalizeColor = (color) => (color ? String(color).trim().toLowerCase() : "");

        function quickViewVariants() {
            return quickView.product && Array.isArray(quickView.product.variants) ? quickView.product.variants : [];
        }

        function selectedVariant() {
            return quickViewVariants().find((variant) => String(variant.id) === String(quickView.variantId)) || null;
        }

        function renderVariantOptions() {
            const container = document.getElementById("qvOptions");
            const product = quickView.product;
            const variants = quickViewVariants().filter(v => v.in_stock);
            if (!product || !product.has_variants) {
                container.innerHTML = "";
                return;
            }
            if (!variants.length) {
                container.innerHTML = quickView.loading ? `<span class="qv-code">${t("loading_options")}</span>` : "";
                return;
            }

            const groups = [];
            variants.forEach((variant) => {
                const color = normalizeColor(variant.color);
                let group = groups.find((entry) => entry.color === color);
                if (!group) {
                    group = { color, variants: [] };
                    groups.push(group);
                }
                group.variants.push(variant);
            });

            const hasColors = groups.some((group) => group.color);
            const activeGroup = hasColors ? groups.find((group) => group.color === quickView.color) : groups[0];
            const selected = selectedVariant();
            let html = "";

            if (hasColors) {
                const colorName = activeGroup ? activeGroup.color : "";
                html += `<div><div class="qv-option-label">${t("color")}${colorName ? `<b>${escapeText(colorName)}</b>` : ""}</div><div class="swatches">${groups.map((group) => {
                    const available = group.variants.some((variant) => variant.in_stock);
                    return `<button type="button" class="swatch ${group.color === quickView.color ? "active" : ""} ${available ? "" : "unavailable"}" style="--swatch:${escapeText(/^(#[0-9a-f]{3,8}|[a-z]+)$/i.test(group.color) ? group.color : "#e5e0d5")}" data-qv-color="${escapeText(group.color)}" ${available ? "" : "disabled"} title="${escapeText(group.color || t("color"))}" aria-label="${escapeText(group.color || t("color"))}"></button>`;
                }).join("")}</div></div>`;
            }

            const sizeVariants = activeGroup ? activeGroup.variants : [];
            if (sizeVariants.length) {
                html += `<div><div class="qv-option-label">${t("size")}</div><div class="sizes">${sizeVariants.map((variant) =>
                    `<button type="button" class="size-chip ${String(variant.id) === String(quickView.variantId) ? "active" : ""} ${variant.in_stock ? "" : "unavailable"}" data-qv-variant="${variant.id}" ${variant.in_stock ? "" : "disabled"}>${escapeText(variant.name)}</button>`
                ).join("")}</div></div>`;
            }

            container.innerHTML = html;
        }

        function updateQuickViewBuy() {
            const product = quickView.product;
            if (!product) return;
            const button = document.getElementById("qvAdd");
            const label = document.getElementById("qvAddLabel");
            const needsVariant = Boolean(product.has_variants);
            const variant = selectedVariant();
            if (!product.in_stock) {
                button.disabled = true;
                label.textContent = t("out_of_stock");
            } else if (needsVariant && !variant) {
                button.disabled = true;
                label.textContent = quickView.loading ? t("loading_options") : t("choose_option");
            } else {
                button.disabled = false;
                label.textContent = t("add_to_bag");
            }
        }

        function chooseColor(color) {
            quickView.color = color;
            const available = quickViewVariants().filter((variant) => normalizeColor(variant.color) === color && variant.in_stock);
            quickView.variantId = available.length === 1 ? available[0].id : null;
            renderVariantOptions();
            updateQuickViewBuy();
        }

        function renderQuickView() {
            const product = quickView.product;
            if (!product) return;
            const images = Array.isArray(product.images) && product.images.length ? product.images : (product.image ? [product.image] : []);
            const inStock = Boolean(product.in_stock);
            const category = product.category ? product.category.name : "";
            document.getElementById("qvMain").innerHTML = mediaMarkup(images[0] || null, product.name);
            document.getElementById("qvThumbs").innerHTML = images.length > 1 ? images.map((image, index) =>
                `<button type="button" class="${index === 0 ? "active" : ""}" data-qv-image="${escapeText(image)}" aria-label="Image ${index + 1}"><img src="${escapeText(image)}" alt=""></button>`
            ).join("") : "";
            document.getElementById("qvCategory").textContent = category || "Taj Mahal";
            document.getElementById("qvName").textContent = product.name;
            document.getElementById("fullProductLink").href = storeProductUrl(product.id);
            document.getElementById("qvCode").textContent = product.code ? `${t("product_code")} ${product.code}` : "";
            document.getElementById("qvPrice").textContent = money(product.final_price, product.currency);
            const stock = document.getElementById("qvStock");
            stock.textContent = inStock ? t("in_stock") : t("out_of_stock");
            stock.classList.toggle("out", !inStock);
            const details = [
                [t("category"), category],
                [t("brand"), product.brand ? product.brand.name : ""],
                [t("unit"), product.unit || ""]
            ].filter((row) => row[1]);
            for (const attribute of (product.attributes || [])) {
                const pair=attribute[state.locale] || attribute.ar;
                if(pair) details.push(pair);
            }
            if (productPageId) renderSimilar(product);
            const detailsList = document.getElementById("qvDetails");
            detailsList.hidden = !details.length;
            detailsList.innerHTML = details.map(([label, value]) => `<div><dt>${escapeText(label)}</dt><dd>${escapeText(value)}</dd></div>`).join("");
            document.getElementById("qvQty").textContent = quickView.qty;
            renderVariantOptions();
            updateQuickViewBuy();
            if (!quickView.loading) document.dispatchEvent(new CustomEvent("taj:view",{detail:product}));
        }

        async function openQuickView(productId) {
            const product = state.products.find((item) => String(item.id) === String(productId));
            if (!product) return;
            const token = ++quickView.token;
            quickView.product = product;
            quickView.qty = 1;
            quickView.color = null;
            quickView.variantId = null;
            quickView.loading = true;
            renderQuickView();
            closeSearchSuggestions();
            document.body.classList.add("qv-open");
            try {
                const payload = productPageId && Array.isArray(product.variants) ? {data:product} : await fetchJson(`${api.products}/${encodeURIComponent(productId)}`);
                if (token === quickView.token && payload.data) {
                    quickView.product = Object.assign({}, product, payload.data);
                    quickView.loading = false;
                    const available = quickViewVariants().filter((variant) => variant.in_stock);
                    if (quickView.product.has_variants && !available.length) quickView.product.in_stock = false;
                    if (available.length === 1) {
                        quickView.variantId = available[0].id;
                        quickView.color = normalizeColor(available[0].color);
                    } else if (available.length) {
                        quickView.color = normalizeColor(available[0].color);
                        if (available.filter(v=>normalizeColor(v.color)===quickView.color).length===1) quickView.variantId=available[0].id;
                    }
                    renderQuickView();
                }
            } catch (error) {
                // The list data is already shown; details are optional.
                if (token === quickView.token) {
                    quickView.loading = false;
                    renderQuickView();
                }
            }
        }

        function closeQuickView() {
            if(document.body.classList.contains("standalone-product")) return;
            document.body.classList.remove("qv-open");
        }

        function readStoredCart() {
            try {
                const items = JSON.parse(localStorage.getItem("tajmahal_cart") || "[]");
                return Array.isArray(items) ? items : [];
            } catch (_) { return []; }
        }

        function syncCart() {
            state.cart = readStoredCart();
            renderCart();
            if (!state.cart.length) document.getElementById("orderNote").value = "";
        }

        function saveCart() {
            localStorage.setItem("tajmahal_cart", JSON.stringify(state.cart));
            renderCart();
        }

        function setAuthMode(mode) {
            state.authMode = mode === "signup" || mode === "reset" ? mode : "login";
            document.querySelectorAll("[data-auth-mode]").forEach((button) => {
                button.classList.toggle("active", button.dataset.authMode === state.authMode);
            });
            const signup = state.authMode === "signup";
            const reset = state.authMode === "reset";
            document.getElementById("nameField").hidden = !signup;
            document.getElementById("passwordField").hidden = false;
            document.getElementById("confirmPasswordField").hidden = !(signup || reset);
            document.getElementById("emailField").hidden = !signup;
            document.getElementById("forgotPasswordButton").hidden = state.authMode !== "login";
            document.getElementById("backToLoginButton").hidden = !reset;
            document.getElementById("accountHelp").textContent = t(reset ? "reset_help" : (signup ? "signup_help" : "login_help"));
            document.getElementById("accountSubmitButton").textContent = t(reset ? "reset_password" : (signup ? "signup" : "login"));
            document.getElementById("accountPassword").autocomplete = state.authMode === "login" ? "current-password" : "new-password";
            document.getElementById("accountPasswordConfirmation").required = signup || reset;
            setAccountMessage("");
        }

        function setAccountMessage(message, isError = false) {
            const element = document.getElementById("accountMessage");
            element.textContent = message;
            element.classList.toggle("error", isError);
        }

        function saveCustomer(customer) {
            state.customer = customer;
            if (customer) {
                localStorage.setItem("tajmahal_customer", JSON.stringify(customer));
            } else {
                localStorage.removeItem("tajmahal_customer");
            }
            renderCustomer();
        }

        function renderCustomer() {
            const customer = state.customer;
            document.getElementById("accountSignedOut").hidden = Boolean(customer);
            document.getElementById("accountSignedIn").hidden = !customer;
            document.getElementById("accountButtonLabel").textContent = customer
                ? `${t("signed_in_as")} ${customer.name || customer.phone || ""}`.trim()
                : t("account");

            document.dispatchEvent(new CustomEvent("taj:customer"));
            if (!customer) return;

            document.getElementById("customerName").textContent = customer.name || t("account");
            document.getElementById("customerCode").textContent = customer.code || "";
            renderMemberBarcode(String(customer.code || ""));
            document.getElementById("customerPhone").textContent = customer.phone || "";
            document.getElementById("customerEmail").textContent = customer.email || "-";
            document.getElementById("customerStatus").textContent = customer.reward_status || "active";
            document.getElementById("customerPoints").textContent = Number(customer.points || 0).toLocaleString();
            document.getElementById("customerValue").textContent = money(customer.points_value || 0);
            document.getElementById("customerPointsEarned").textContent = Number(customer.points_earned || 0).toLocaleString();
            document.getElementById("customerPointsRedeemed").textContent = Number(customer.points_redeemed || 0).toLocaleString();
        }

        async function refreshCustomerProfile() {
            if (!state.customer || !state.customer.id) return;
            if (!state.customer.store_token) { saveCustomer(null); return; }

            try {
                const payload = await postJson(api.customerProfile, { customer_id: state.customer.id });
                if (payload.data) {
                    saveCustomer(payload.data);
                }
            } catch (error) {
                saveCustomer(null);
            }
        }

        async function submitAccount(event) {
            event.preventDefault();
            const submit = document.getElementById("accountSubmitButton");
            submit.disabled = true;
            setAccountMessage("");

            try {
                const phone = document.getElementById("accountPhone").value.trim();
                const password = document.getElementById("accountPassword").value;
                const passwordConfirmation = document.getElementById("accountPasswordConfirmation").value;
                let payload;

                if ((state.authMode === "signup" || state.authMode === "reset") && password !== passwordConfirmation) {
                    setAccountMessage(t("password_mismatch"), true);
                    return;
                }

                if (state.authMode === "signup") {
                    payload = await postJson(api.customerRegister, {
                        name: document.getElementById("accountName").value.trim(),
                        phone,
                        email: document.getElementById("accountEmail").value.trim(),
                        password
                    });
                } else if (state.authMode === "reset") {
                    payload = await postJson(api.customerPasswordReset, {
                        phone,
                        password,
                        password_confirmation: passwordConfirmation
                    });
                } else {
                    payload = await postJson(api.customerLogin, { phone, password });
                }

                saveCustomer(payload.data);
                setAccountMessage(t(state.authMode === "signup" ? "account_created" : (state.authMode === "reset" ? "password_reset" : "account_saved")));
            } catch (error) {
                const code = error.payload && error.payload.error ? error.payload.error.code : "";
                if (code === "staff_verification_required") { setAccountMessage(state.locale === "ar" ? "تواصل مع المتجر للتحقق من الحساب أو استعادة كلمة السر." : "Contact the store to verify your account or recover your password.", true); return; }
                const message = code === "phone_already_registered"
                    ? t("phone_registered")
                    : (error.status === 404
                    ? t("account_not_found")
                    : (error.status === 401 ? t("invalid_credentials") : t("account_error")));
                setAccountMessage(message, true);
            } finally {
                submit.disabled = false;
            }
        }

        function checkoutCart() {
            syncCart();
            if (!state.cart.length) {
                alert(t("checkout_empty"));
                return;
            }
            const ar = state.locale === "ar";
            const lines = [ar ? "مرحباً تاج محل، أرغب بطلب المنتجات التالية:" : "Hello Taj Mahal, I would like to order the following products:", ""];
            const totals = new Map();
            state.cart.forEach((item, index) => {
                const qty = Number(item.qty);
                const price = Number(item.price);
                const currency = item.currency || "ILS";
                const options = [item.variant_name, item.variant_color].filter(Boolean).join(" / ");
                const subtotal = qty * price;
                lines.push((index + 1) + ". " + item.name + (options ? " (" + options + ")" : "") + (item.code ? " [" + item.code + "]" : ""));
                lines.push((ar ? "الكمية: " : "Quantity: ") + qty + " | " + (ar ? "السعر: " : "Price: ") + money(price, currency) + " | " + (ar ? "المجموع: " : "Subtotal: ") + money(subtotal, currency));
                totals.set(currency, (totals.get(currency) || 0) + subtotal);
            });
            lines.push("", (ar ? "إجمالي الطلب: " : "Order total: ") + Array.from(totals, ([currency, total]) => money(total, currency)).join(" + "));
            const note = document.getElementById("orderNote").value.trim();
            if (note) lines.push("", (ar ? "ملاحظات: " : "Notes: ") + note);
            if (state.customer && state.customer.code) lines.push((ar ? "رقم العضوية: " : "Member code: ") + state.customer.code);
            lines.push("", ar ? "يرجى تأكيد توفر المنتجات وإتمام الطلب. شكراً." : "Please confirm availability and help me complete the order. Thank you.");
            const url = "https://wa.me/" + @json($storeSettings['whatsapp'] ?? '970598579108') + "?text=" + encodeURIComponent(lines.join("\n"));
            state.cart = [];
            saveCart();
            document.getElementById("orderNote").value = "";
            document.body.classList.remove("cart-open");
            window.location.assign(url);
        }

        function renderCart() {
            const count = state.cart.reduce((sum, item) => sum + item.qty, 0);
            const total = state.cart.reduce((sum, item) => sum + item.qty * item.price, 0);
            const currency = state.cart[0] ? state.cart[0].currency : "ILS";
            document.getElementById("checkoutButton").disabled = !state.cart.length;
            document.getElementById("cartCount").textContent = count;
            document.dispatchEvent(new CustomEvent("taj:cart",{detail:count}));
            document.getElementById("cartTotal").textContent = money(total, currency);
            document.getElementById("cartItems").innerHTML = state.cart.length ? state.cart.map((item) => `
                <div class="cart-row">
                    <img src="${escapeText(item.image)}" alt="" onerror="this.onerror=null;this.src='${defaultProductImage}'">
                    <div>
                        <strong>${escapeText(item.name)}</strong>
                        ${item.variant_name ? `<span class="cart-variant">${item.variant_color ? `<i style="--swatch:${escapeText(item.variant_color)}"></i>` : ""}${escapeText(item.variant_name)}</span>` : ""}
                        <div class="cart-price">${money(item.price, item.currency)}</div>
                        <div class="qty">
                            <button type="button" data-qty="${escapeText(cartKey(item))}" data-delta="-1">-</button>
                            <span>${item.qty}</span>
                            <button type="button" data-qty="${escapeText(cartKey(item))}" data-delta="1">+</button>
                        </div>
                    </div>
                    <button class="icon-btn" type="button" data-remove="${escapeText(cartKey(item))}" aria-label="Remove item"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
            `).join("") : `<div class="empty">${t("checkout_empty")}</div>`;
        }

        document.addEventListener("click", (event) => {
            if (!event.target.closest(".search")) {
                closeSearchSuggestions();
            }

            const suggestionButton = event.target.closest("[data-suggestion]");
            if (suggestionButton) {
                searchTerm(suggestionButton.dataset.name);
                closeSearchSuggestions();
            }

            const categoryButton = event.target.closest("[data-category]");
            if (categoryButton) setCategory(categoryButton.dataset.category, categoryButton.dataset.name);

            const termButton = event.target.closest("[data-search-term]");
            if (termButton) searchTerm(termButton.dataset.searchTerm);

            const favorite = event.target.closest("[data-favorite]");
            if (favorite) { toggleFavorite(favorite.dataset.favorite); return; }
            const addButton = event.target.closest("[data-add]");
            if (addButton) {
                const source=(addButton.closest(".product-card")?.querySelector(".product-media img")||addButton).getBoundingClientRect();
                addToCart(addButton.dataset.add,1,null,source);
            }

            const viewTarget = !addButton && event.target.closest("[data-view]");
            if (viewTarget) openQuickView(viewTarget.dataset.view);

            const colorButton = event.target.closest("[data-qv-color]");
            if (colorButton && !colorButton.disabled) chooseColor(colorButton.dataset.qvColor);

            const variantButton = event.target.closest("[data-qv-variant]");
            if (variantButton && !variantButton.disabled) {
                quickView.variantId = variantButton.dataset.qvVariant;
                renderVariantOptions();
                updateQuickViewBuy();
            }

            const thumbButton = event.target.closest("[data-qv-image]");
            if (thumbButton) {
                document.getElementById("qvMain").innerHTML = mediaMarkup(thumbButton.dataset.qvImage, quickView.product ? quickView.product.name : "");
                document.querySelectorAll("[data-qv-image]").forEach((button) => button.classList.toggle("active", button === thumbButton));
            }

            const qtyButton = event.target.closest("[data-qty]");
            if (qtyButton) {
                state.cart = readStoredCart();
                const item = state.cart.find((cartItem) => cartKey(cartItem) === qtyButton.dataset.qty);
                if (item) {
                    item.qty += Number(qtyButton.dataset.delta);
                    state.cart = state.cart.filter((cartItem) => cartItem.qty > 0);
                    saveCart();
                }
            }

            const removeButton = event.target.closest("[data-remove]");
            if (removeButton) {
                state.cart = readStoredCart();
                state.cart = state.cart.filter((item) => cartKey(item) !== removeButton.dataset.remove);
                saveCart();
            }

            const authModeButton = event.target.closest("[data-auth-mode]");
            if (authModeButton) {
                setAuthMode(authModeButton.dataset.authMode);
            }
        });

        document.getElementById("searchForm").addEventListener("submit", (event) => {
            event.preventDefault();
            searchTerm(document.getElementById("searchInput").value);
            closeSearchSuggestions();
        });

        document.getElementById("searchInput").addEventListener("input", (event) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                const term = event.target.value;
                searchTerm(term, { scroll: false, syncInput: false });
                loadSearchSuggestions(term);
            }, 350);
        });

        document.getElementById("searchInput").addEventListener("focus", (event) => {
            const term = event.target.value.trim();
            if (term) {
                loadSearchSuggestions(term);
            }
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
            if (state.loading || !state.hasMore || state.savedOnly) return;
            state.page += 1;
            loadProducts({ append: true });
        });

        document.getElementById("cartButton").addEventListener("click", () => {
            closeSearchSuggestions();
            document.body.classList.add("cart-open");
        });
        document.querySelectorAll("[data-open-account]").forEach((button) => {
            button.addEventListener("click", () => document.getElementById("accountButton").click());
        });

        document.getElementById("accountButton").addEventListener("click", () => {
            closeSearchSuggestions();
            document.body.classList.add("account-open");
            refreshCustomerProfile();
        });
        document.getElementById("closeAccountButton").addEventListener("click", () => document.body.classList.remove("account-open"));
        document.getElementById("accountModal").addEventListener("click", (event) => {
            if (event.target.id === "accountModal") document.body.classList.remove("account-open");
        });
        document.getElementById("accountForm").addEventListener("submit", submitAccount);
        document.getElementById("forgotPasswordButton").addEventListener("click", () => setAccountMessage(state.locale==="ar"?"تواصل مع المتجر لاستعادة كلمة السر بعد التحقق من ملكية الحساب.":"Contact the store for verified password recovery.",true));
        document.getElementById("backToLoginButton").addEventListener("click", () => setAuthMode("login"));
        document.getElementById("logoutButton").addEventListener("click", () => {
            saveCustomer(null);
            setAuthMode("login");
        });
        document.getElementById("closeCartButton").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("closeQuickView").addEventListener("click", () => {if(productPageId) window.location.assign("{{ route('store.generalhub') }}"); else closeQuickView();});
        document.getElementById("quickView").addEventListener("click", (event) => {
            if (event.target.id === "quickView") closeQuickView();
        });
        document.getElementById("qvMinus").addEventListener("click", () => {
            quickView.qty = Math.max(1, quickView.qty - 1);
            document.getElementById("qvQty").textContent = quickView.qty;
        });
        document.getElementById("qvPlus").addEventListener("click", () => {
            quickView.qty += 1;
            document.getElementById("qvQty").textContent = quickView.qty;
        });
        document.getElementById("qvAdd").addEventListener("click", () => {
            if (!quickView.product) return;
            const variant = selectedVariant();
            if (quickView.product.has_variants && !variant) return;
            closeQuickView();
            const source=(document.querySelector("#qvMain img")||document.getElementById("qvAdd")).getBoundingClientRect();
            addToCart(quickView.product.id, quickView.qty, variant, source);
        });
        document.addEventListener("keydown", (event) => {
            if (event.key !== "Escape") return;
            closeQuickView();
            document.body.classList.remove("cart-open", "account-open");
        });
        window.addEventListener("scroll", () => {
            document.body.classList.toggle("scrolled", window.scrollY > 40);
        }, { passive: true });
        document.getElementById("drawerBackdrop").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("checkoutButton").addEventListener("click", checkoutCart);
        document.getElementById("languageToggle").addEventListener("click", () => {
            state.locale = state.locale === "ar" ? "en" : "ar";
            localStorage.setItem("tajmahal_locale", state.locale);
            closeSearchSuggestions();
            applyLanguage();
            renderProducts();
            renderCart();
            renderQuickView();
        });

        document.getElementById("mobileHome").addEventListener("click", () => {if(productPageId) window.location.assign("{{ route('store.generalhub') }}"); else window.scrollTo({top:0,behavior:"smooth"});});
        document.getElementById("mobileBag").addEventListener("click", () => document.getElementById("cartButton").click());
        function updateSubcategories() {
            document.querySelectorAll('.taj-filters fieldset[data-categories]').forEach(field => {
                const categories = field.dataset.categories;
                field.hidden = Boolean(state.categoryId && categories && !categories.split(',').includes(String(state.categoryId)));
                if (field.hidden) field.querySelectorAll('input').forEach(input => { input.checked = false; });
            });
            const selectedCount = document.getElementById('tajSelected');
            if (selectedCount) selectedCount.textContent = document.querySelectorAll('.taj-filters fieldset input:checked').length || '';
            const el=document.getElementById("subCategoryFilter"), selected=el.value;
            const subs=(state.categories || []).filter(c=>!state.categoryId || String(c.id)===String(state.categoryId)).flatMap(c=>c.sub_categories || []);
            el.replaceChildren(new Option(t("all_subcategories"),""));
            subs.forEach(c=>el.add(new Option(c.name,c.id)));
            if (Array.from(el.options).some(o=>o.value===selected)) el.value=selected;
        }
        function toggleFavorite(id) {
            id=String(id);
            state.favorites=state.favorites.includes(id)?state.favorites.filter(x=>x!==id):[...state.favorites,id];
            localStorage.setItem("tajmahal_favorites",JSON.stringify(state.favorites));
            document.getElementById("favoriteCount").textContent=state.favorites.length;
            if(state.savedOnly) loadProducts(); else renderProducts();
        }
        async function fetchSavedProducts(signal) {
            const products=[];
            const ids=state.favorites.filter(id=>/^\d+$/.test(id));
            for (let i=0;i<ids.length;i+=50) {
                const params=new URLSearchParams({ids:ids.slice(i,i+50).join(","),per_page:50});
                const payload=await fetchJson(api.products+"?"+params,signal);
                if (Array.isArray(payload.data)) products.push(...payload.data);
            }
            return products;
        }

        document.getElementById("favoritesButton").addEventListener("click",()=>{
            if(productPageId){window.location.assign("{{ route('store.generalhub') }}?saved=1");return;}
            state.savedOnly=!state.savedOnly;
            state.page=1;loadProducts();document.getElementById("productsSection").scrollIntoView({behavior:"smooth"});
        });
        document.getElementById("favoriteCount").textContent=state.favorites.length;
        for(const id of ["minPrice","maxPrice","sizeFilter","colorFilter","subCategoryFilter"]) document.getElementById(id).addEventListener("change",()=>{state.savedOnly=false;state.page=1;loadProducts()});
        const tajPanel = document.querySelector(".taj-filters");
        if (tajPanel) {
            document.getElementById("tajShow").onclick = () => {
                const drawer = document.getElementById("tmSheet");
                if (drawer.open) drawer.close();
                tajPanel.open = false;
                document.getElementById("productsGrid").scrollIntoView({block:"start"});
            };
            document.getElementById("tajClear").onclick = () => {
                if (document.getElementById("tmSheet").open) {
                    document.getElementById("resetFilters").click();
                    return;
                }
                document.querySelectorAll(".taj-filters fieldset input").forEach(el => { el.checked = false; });
                document.getElementById("tajSelected").textContent = "";
                state.savedOnly = false; state.page = 1; loadProducts();
            };
        }
        document.querySelectorAll(".taj-filters fieldset input").forEach(el => el.addEventListener("change", () => {
            document.getElementById("tajSelected").textContent = document.querySelectorAll(".taj-filters fieldset input:checked").length || "";
            document.getElementById("tajTotal").textContent = "…";
            state.savedOnly = false;
            state.page = 1;
            loadProducts();
        }));
        document.getElementById("resetFilters").addEventListener("click",()=>{
            if (tajPanel) document.getElementById("tajSelected").textContent = "";
            document.querySelectorAll(".taj-filters fieldset input").forEach(el => { el.checked = false; });
            for(const id of ["minPrice","maxPrice","sizeFilter","colorFilter","subCategoryFilter","stockSelect"]) document.getElementById(id).value="";
            state.inStock="";state.savedOnly=false;state.page=1;loadProducts();
        });
        document.getElementById("shareProduct").addEventListener("click",()=>{
            if(!quickView.product)return;
            const url=storeProductUrl(quickView.product.id);
            window.open("https://wa.me/?text="+encodeURIComponent(quickView.product.name+" "+url),"_blank","noopener,noreferrer");
        });
        function renderMemberBarcode(code) {
            const svg=document.getElementById("memberBarcode");
            svg.replaceChildren();document.getElementById("memberBarcodeCode").textContent=code;
            const patterns={"0":"nnnwwnwnn","1":"wnnwnnnnw","2":"nnwwnnnnw","3":"wnwwnnnnn","4":"nnnwwnnnw","5":"wnnwwnnnn","6":"nnwwwnnnn","7":"nnnwnnwnw","8":"wnnwnnwnn","9":"nnwwnnwnn","*":"nwnnwnwnn"};
            if(!/^\d+$/.test(code)){svg.hidden=true;return} svg.hidden=false;
            let x=12;
            for(const ch of "*"+code+"*"){
                Array.from(patterns[ch]).forEach((v,i)=>{const w=v==="w"?3:1;if(i%2===0){const rect=document.createElementNS("http://www.w3.org/2000/svg","rect");rect.setAttribute("x",x);rect.setAttribute("y",5);rect.setAttribute("width",w);rect.setAttribute("height",42);rect.setAttribute("fill","#17130d");svg.append(rect)}x+=w});x+=1;
            }
            svg.setAttribute("viewBox","0 0 "+(x+12)+" 52");
        }
        const productPageId = @json(isset($storeProduct) ? $storeProduct->id : null);
        async function initializeProductPage(){
            try{
                const payload=await fetchJson(api.products+"/"+productPageId);
                state.products=[payload.data];await openQuickView(productPageId);
                document.body.classList.add("standalone-product");
                document.getElementById("fullProductLink").hidden=true;
            }catch(e){document.getElementById("productsSection").scrollIntoView()}
        }
        if("serviceWorker" in navigator && window.isSecureContext) navigator.serviceWorker.register("{{ asset('store-sw.js') }}",{scope:"/onlinestore"}).catch(()=>{});
        // Fit the campaign and its benefit strip into the initial desktop viewport.
        function fitStoreHero() {
            const hero = document.querySelector(".hero");
            if (!hero) return;
            const benefits = hero.querySelector(".hero-benefits-band");
            if (!benefits) return;
            if (window.innerWidth <= 900) {
                hero.style.removeProperty("--tm-hero-height");
                return;
            }
            const top = hero.getBoundingClientRect().top + window.scrollY;
            const available = window.innerHeight - top - benefits.getBoundingClientRect().height - 1;
            hero.style.setProperty("--tm-hero-height", Math.max(365, Math.floor(available)) + "px");
        }
        fitStoreHero();
        window.addEventListener("resize", fitStoreHero, {passive:true});
        if (document.fonts) document.fonts.ready.then(fitStoreHero);
        if (window.ResizeObserver) {
            const heroFitObserver = new ResizeObserver(fitStoreHero);
            document.querySelectorAll(".notice,.header,.nav,.hero-benefits-band").forEach(el => heroFitObserver.observe(el));
        }
        // Restored pages and other tabs must use the persisted cart, never stale memory.
        window.addEventListener("pageshow", syncCart);
        window.addEventListener("focus", syncCart);
        document.addEventListener("visibilitychange", () => {
            if (document.visibilityState === "visible") syncCart();
        });
        window.addEventListener("storage", event => {
            if (event.key === "tajmahal_cart" || event.key === null) syncCart();
        });
        applyLanguage();
        syncCart();
        initDrawer();
        if (productPageId) {
            initializeProductPage();
            loadCategories();
        } else {
            const params=new URLSearchParams(location.search);
            state.savedOnly=params.has("saved");
            state.categoryId=params.get("category") || "";
            state.search=params.get("search") || "";
            document.getElementById("searchInput").value=state.search;
            const firstProducts=loadProducts();
            const firstCategories=loadCategories();
            Promise.allSettled([firstProducts,firstCategories]).then(loadDiscovery);
        }
        if(state.customer) refreshCustomerProfile();
    </script>
@if(request()->query('look') === 'split')
<script src="{{ asset('js/taj-store-look-experiment.js') }}?v=restore1"></script>
@else
<script src="{{ asset('js/taj-store-cinema.js') }}?v=restore1"></script>
@endif
<script src="{{ asset('js/taj-store-ux.js') }}?v=restore2"></script>
</body>
</html>
