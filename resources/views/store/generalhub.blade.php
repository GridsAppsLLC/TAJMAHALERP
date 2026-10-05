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
            --accent: #d4af37;
            --accent-dark: #a97900;
            --gold-light: #f7d66a;
            --gold-soft: #fff5cf;
            --dark: #0b0f1c;
            --black: #080808;
            --cream: #fff8e5;
            --ink: #111827;
            --muted: #6b7280;
            --line: #eadfbf;
            --soft: #fffaf0;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: linear-gradient(180deg, #fffaf0 0%, #ffffff 28%, #fffdf8 100%);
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
            background: linear-gradient(90deg, #050505 0%, #111827 48%, #050505 100%);
            color: var(--gold-light);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            border-bottom: 1px solid rgba(212, 175, 55, .28);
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
            z-index: 200;
            background: rgba(8, 8, 8, .94);
            border-bottom: 1px solid rgba(212, 175, 55, .24);
            backdrop-filter: blur(14px);
            overflow: visible;
            box-shadow: 0 16px 44px rgba(8, 8, 8, .20);
        }

        .header-inner {
            min-height: 76px;
            display: grid;
            grid-template-columns: auto minmax(220px, 1fr) auto;
            align-items: center;
            gap: 22px;
        }

        .header-actions {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            justify-content: flex-end;
            white-space: nowrap;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 900;
            letter-spacing: 0;
            color: #fff;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: #0b0b0b;
            border: 1px solid rgba(247, 214, 106, .42);
            box-shadow: 0 16px 30px rgba(0, 0, 0, .35);
            overflow: hidden;
            padding: 5px;
        }

        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand small {
            display: block;
            margin-top: 2px;
            color: var(--gold-light);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .search {
            position: relative;
            z-index: 220;
            min-width: 0;
        }
        .search input {
            width: 100%;
            min-height: 48px;
            border: 1px solid rgba(247, 214, 106, .35);
            border-radius: 999px;
            background: rgba(255, 255, 255, .96);
            outline: none;
            padding: 0 52px 0 18px;
        }

        html[dir="rtl"] .search input {
            padding: 0 18px 0 52px;
            text-align: right;
        }

        .search input:focus {
            border-color: rgba(212, 175, 55, .72);
            box-shadow: 0 0 0 4px rgba(212, 175, 55, .20);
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
            background: linear-gradient(135deg, var(--gold-light), var(--accent));
            color: var(--black);
            font-weight: 900;
        }

        html[dir="rtl"] .search button {
            right: auto;
            left: 6px;
        }

        .search-suggestions {
            display: none;
            margin: 0 auto;
            padding: 14px 0 18px;
            background: #fff;
            border-bottom: 1px solid var(--line);
        }

        .search-suggestions-inner {
            width: min(1200px, calc(100% - 32px));
            margin: 0 auto;
            max-height: 430px;
            overflow-y: auto;
            overflow-x: hidden;
            border: 1px solid var(--line);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 18px 44px rgba(17, 24, 39, .10);
            padding: 10px;
        }

        .search-suggestions.open {
            display: block;
        }

        .suggestion-item {
            width: 100%;
            max-width: 100%;
            border: 0;
            border-radius: 16px;
            background: #fff;
            display: grid;
            grid-template-columns: 58px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            padding: 9px;
            text-align: left;
            overflow: hidden;
        }

        .suggestion-item:hover {
            background: var(--cream);
        }

        .suggestion-item img {
            width: 58px;
            height: 68px;
            border-radius: 14px;
            object-fit: cover;
            background: var(--soft);
        }

        .suggestion-name {
            display: block;
            color: var(--dark);
            font-size: 13px;
            font-weight: 900;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .suggestion-meta {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
        }

        .suggestion-price {
            color: var(--accent-dark);
            font-size: 13px;
            font-weight: 900;
            white-space: nowrap;
        }

        .suggestion-empty {
            padding: 18px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 800;
            text-align: center;
        }

        .icon-btn {
            position: relative;
            width: 46px;
            height: 46px;
            border: 1px solid rgba(247, 214, 106, .36);
            border-radius: 999px;
            background: rgba(255, 255, 255, .08);
            color: #fff;
            display: inline-grid;
            place-items: center;
            font-weight: 900;
        }

        .icon-btn:hover {
            background: rgba(247, 214, 106, .16);
            border-color: rgba(247, 214, 106, .65);
        }

        .lang-btn {
            width: auto;
            min-width: 52px;
            padding: 0 14px;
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
            background: linear-gradient(135deg, var(--gold-light), var(--accent));
            border: 2px solid var(--black);
            color: var(--black);
            font-size: 11px;
        }

        .nav {
            position: relative;
            z-index: 10;
            border-bottom: 1px solid rgba(212, 175, 55, .20);
            background: #fffaf0;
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
            border: 1px solid rgba(212, 175, 55, .26);
            background: #fff;
            border-radius: 999px;
            padding: 9px 16px;
            color: #2f2a18;
            font-size: 13px;
            font-weight: 900;
        }

        .cat-pill.active {
            background: linear-gradient(135deg, #0b0b0b, #1f2937);
            border-color: rgba(247, 214, 106, .48);
            color: var(--gold-light);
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
            border: 1px solid rgba(212, 175, 55, .30);
            border-radius: 28px;
            background: linear-gradient(180deg, #ffffff 0%, #fff8e2 100%);
            padding: 18px;
            box-shadow: 0 18px 45px rgba(91, 62, 0, .10);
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
            background: var(--gold-soft);
            color: var(--accent-dark);
        }

        .side-list button.active {
            background: linear-gradient(135deg, #0b0b0b, #1f2937);
            color: var(--gold-light);
        }

        .hero-panel {
            position: relative;
            min-height: 458px;
            overflow: hidden;
            border-radius: 30px;
            background:
                url("{{ asset('images/logo.png') }}") right 42px center / clamp(290px, 42vw, 560px) auto no-repeat,
                radial-gradient(circle at 78% 45%, rgba(255, 255, 255, .82), rgba(255, 231, 129, .34) 36%, rgba(255, 255, 255, 0) 58%),
                linear-gradient(135deg, #fff9e0 0%, #f8df82 35%, #d4af37 70%, #b88409 100%);
            border: 1px solid rgba(212, 175, 55, .45);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, .75),
                inset 0 -34px 80px rgba(130, 83, 0, .18),
                0 26px 60px rgba(106, 72, 0, .26);
            display: flex;
            align-items: center;
        }

        .hero-panel:before {
            content: "";
            position: absolute;
            inset: -1px;
            background:
                linear-gradient(112deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, .46) 31%, rgba(255, 246, 183, .28) 39%, rgba(255, 255, 255, 0) 52%);
            transform: translateX(-38%);
            pointer-events: none;
            opacity: .72;
        }

        .hero-panel:after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(255, 250, 232, .93), rgba(255, 255, 255, .22) 44%, rgba(57, 37, 0, .12)),
                radial-gradient(circle at 60% 68%, rgba(255, 247, 181, .42), rgba(255, 247, 181, 0) 31%);
        }

        .hero-copy {
            position: relative;
            z-index: 1;
            width: min(520px, 100%);
            padding: 48px;
        }

        html[dir="rtl"] .hero-panel {
            background:
                url("{{ asset('images/logo.png') }}") left 54px center / clamp(260px, 32vw, 440px) auto no-repeat,
                radial-gradient(circle at 22% 45%, rgba(255, 255, 255, .82), rgba(255, 231, 129, .34) 36%, rgba(255, 255, 255, 0) 58%),
                linear-gradient(135deg, #fff9e0 0%, #f8df82 35%, #d4af37 70%, #b88409 100%);
        }

        html[dir="rtl"] .hero-copy {
            margin-right: 0;
            margin-left: auto;
            width: min(480px, 48%);
            padding-right: 56px;
            padding-left: 24px;
            text-align: right;
        }

        .label {
            width: fit-content;
            display: inline-flex;
            border-radius: 10px;
            background: rgba(255, 255, 255, .82);
            border: 1px solid rgba(169, 121, 0, .22);
            color: var(--black);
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

        html[dir="rtl"] .hero h1 {
            font-size: clamp(32px, 3.7vw, 48px);
            line-height: 1.18;
        }

        .hero h1 span {
            font-family: "Playfair Display", serif;
            font-style: italic;
            color: var(--accent);
            background: linear-gradient(180deg, #fff9c7 0%, #f7d66a 30%, #d4af37 62%, #9f6f00 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 12px 24px rgba(95, 61, 0, .24);
            filter: drop-shadow(0 2px 0 rgba(255, 255, 255, .34));
        }

        .hero p {
            max-width: 410px;
            margin: 0;
            color: rgba(17, 24, 39, .78);
            font-size: 15px;
            font-weight: 700;
            line-height: 1.75;
        }

        html[dir="rtl"] .hero p {
            margin-right: 0;
            margin-left: auto;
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
            background: linear-gradient(135deg, #050505, #111827);
            color: var(--gold-light);
            box-shadow: 0 16px 30px rgba(8, 8, 8, .28);
        }

        .btn-light {
            background: #fff;
            color: var(--dark);
            border: 1px solid rgba(212, 175, 55, .32);
        }

        .benefits {
            margin-top: 22px;
            border: 1px solid rgba(212, 175, 55, .24);
            border-radius: 24px;
            background: rgba(255, 255, 255, .88);
            padding: 18px;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 14px;
            box-shadow: 0 16px 40px rgba(91, 62, 0, .08);
        }

        .benefit {
            display: grid;
            grid-template-columns: 52px minmax(0, 1fr);
            gap: 14px;
            align-items: center;
            min-width: 0;
        }

        .benefit-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #080808, #1f2937);
            color: var(--gold-light);
            font-size: 13px;
            font-weight: 900;
            line-height: 1;
        }

        .benefit strong {
            display: block;
            color: var(--dark);
            font-size: 13px;
            line-height: 1.25;
        }

        .benefit-text span {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            line-height: 1.25;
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
            border: 1px solid rgba(212, 175, 55, .26);
            border-radius: 22px;
            background: #fff8e5;
            margin-bottom: 18px;
        }

        .select {
            min-height: 42px;
            border: 1px solid rgba(212, 175, 55, .30);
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
            border: 1px solid rgba(212, 175, 55, .24);
            border-radius: 24px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 16px 36px rgba(91, 62, 0, .08);
            display: flex;
            flex-direction: column;
        }

        .product-media {
            position: relative;
            aspect-ratio: 4 / 5;
            background: linear-gradient(180deg, #fff8e5, #ffffff);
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
            border: 1px solid rgba(212, 175, 55, .24);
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
            color: var(--black);
            font-size: 18px;
            font-weight: 900;
        }

        .add-btn {
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 999px;
            color: var(--black);
            background: linear-gradient(135deg, var(--gold-light), var(--accent));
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
            background:
                radial-gradient(circle at 72% 48%, rgba(212, 175, 55, .22), rgba(212, 175, 55, .08) 24%, rgba(212, 175, 55, 0) 48%),
                linear-gradient(90deg, #070707 0%, #0b0f1c 43%, #0b0b0b 72%, #070707 100%);
            color: #fff;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            align-items: center;
            border: 1px solid rgba(212, 175, 55, .30);
            box-shadow: 0 24px 58px rgba(8, 8, 8, .20);
        }

        .style-band-copy {
            padding: 36px;
        }

        .style-band h2 {
            margin: 0 0 10px;
            font-size: clamp(28px, 4vw, 44px);
            line-height: 1.08;
            letter-spacing: 0;
            color: #fff;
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
            object-fit: contain;
            padding: 34px;
            background: transparent;
            filter: drop-shadow(0 18px 36px rgba(212, 175, 55, .22));
        }

        .drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 900;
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
            z-index: 901;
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
            background: #070707;
            color: rgba(247, 214, 106, .72);
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: center;
        }

        .footer strong { color: var(--gold-light); }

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
            .hero-panel {
                min-height: 420px;
                border-radius: 24px;
                background-position: center bottom 28px, center, center;
                background-size: 210px auto, cover, cover;
            }
            html[dir="rtl"] .hero-panel {
                background-position: center bottom 28px, center, center;
                background-size: 190px auto, cover, cover;
            }
            .hero-panel:before {
                transform: translateX(-18%);
                opacity: .45;
            }
            .hero-panel:after {
                background:
                    linear-gradient(180deg, rgba(255, 248, 217, .94), rgba(255, 238, 151, .48)),
                    radial-gradient(circle at 50% 72%, rgba(212, 175, 55, .24), rgba(212, 175, 55, 0) 42%);
            }
            .hero-copy { padding: 24px; align-self: start; }
            html[dir="rtl"] .hero-copy { margin-right: 0; }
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
            <span data-i18n="notice_left">New season fashion connected to Taj Mahal catalog</span>
            <span data-i18n="notice_right">Live products, prices, categories, and stock</span>
        </div>
    </div>

    <header class="header">
        <div class="wrap header-inner">
            <a class="brand" href="{{ route('store.generalhub') }}" aria-label="Taj Mahal Fashion Store">
                <span class="brand-mark"><img src="{{ asset('images/logo.png') }}" alt=""></span>
                <span>
                    <strong>Taj Mahal</strong>
                    <small data-i18n="brand_subtitle">Fashion Store</small>
                </span>
            </a>

            <form class="search" id="searchForm">
                <input id="searchInput" type="search" placeholder="Search shirts, jeans, dresses, shoes..." autocomplete="off" dir="auto">
                <button type="submit" aria-label="Search" data-i18n="search_button">Go</button>
            </form>

            <div class="header-actions">
                <button class="icon-btn lang-btn" type="button" id="languageToggle" aria-label="Switch language">AR</button>
                <button class="icon-btn" type="button" id="cartButton" aria-label="Open cart">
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
                <aside class="side-cats">
                    <h3 data-i18n="top_categories">Top Categories</h3>
                    <div class="side-list" id="sideCategoryList">
                        <button type="button" data-category="" data-name="" data-all-category><span>All Fashion</span><span>></span></button>
                    </div>
                </aside>

                <div class="hero-panel">
                    <div class="hero-copy">
                        <span class="label" data-i18n="hero_label">Taj Mahal Store</span>
                        <h1 data-i18n-html="hero_title">Fashion made for <span>everyday</span></h1>
                        <p data-i18n="hero_text">Shop live Taj Mahal products with current prices, categories, images, and stock from your catalog.</p>
                        <div class="hero-actions">
                            <button class="btn btn-dark" type="button" data-category="" data-name="" data-i18n="shop_now">Shop Now</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wrap benefits">
                <div class="benefit"><span class="benefit-icon">01</span><div class="benefit-text"><strong data-i18n="step1_title">Choose Category</strong><span data-i18n="step1_text">Pick your section</span></div></div>
                <div class="benefit"><span class="benefit-icon">02</span><div class="benefit-text"><strong data-i18n="step2_title">Search Product</strong><span data-i18n="step2_text">Find by name</span></div></div>
                <div class="benefit"><span class="benefit-icon">03</span><div class="benefit-text"><strong data-i18n="step3_title">Check Stock</strong><span data-i18n="step3_text">See availability</span></div></div>
                <div class="benefit"><span class="benefit-icon">04</span><div class="benefit-text"><strong data-i18n="step4_title">Add to Bag</strong><span data-i18n="step4_text">Build your cart</span></div></div>
                <div class="benefit"><span class="benefit-icon">05</span><div class="benefit-text"><strong data-i18n="step5_title">Checkout</strong><span data-i18n="step5_text">Send the order</span></div></div>
            </div>
        </section>

        <section class="section" id="productsSection">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2 id="productsTitle">Fresh Arrivals</h2>
                        <p id="productsSubtitle" data-i18n="loading_products">Loading products...</p>
                    </div>
                </div>

                <div class="toolbar">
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

                <div class="grid" id="productsGrid"></div>
                <div class="loading" id="loadingState" data-i18n="loading_products">Loading products...</div>
                <div class="empty" id="emptyState" hidden data-i18n="empty_products">No products found for this view.</div>
                <div style="display:flex; justify-content:center; margin-top:24px;">
                    <button class="btn btn-light" type="button" id="loadMoreButton" hidden data-i18n="load_more">Load More</button>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="wrap">
                <div class="style-band">
                    <div class="style-band-copy">
                        <span class="label" data-i18n="band_label">Taj Mahal Catalog</span>
                        <h2 data-i18n="band_title">Your store, connected to live products.</h2>
                        <p data-i18n="band_text">Browse the same Taj Mahal categories, images, prices, and stock in a clean storefront made for fast shopping.</p>
                    </div>
                    <img src="{{ asset('images/logo.png') }}" alt="Taj Mahal">
                </div>
            </div>
        </section>
    </main>

    <div class="drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="drawer" aria-label="Shopping cart">
        <div class="drawer-head">
            <strong data-i18n="your_bag">Your Bag</strong>
            <button class="icon-btn" type="button" id="closeCartButton" aria-label="Close cart">X</button>
        </div>
        <div class="drawer-body" id="cartItems"></div>
        <div class="drawer-foot">
            <div style="display:flex; justify-content:space-between; margin-bottom:14px;">
                <strong data-i18n="total">Total</strong>
                <strong id="cartTotal">ILS 0.00</strong>
            </div>
            <button class="btn btn-dark" type="button" style="width:100%;" id="checkoutButton" data-i18n="continue_checkout">Continue Checkout</button>
        </div>
    </aside>

    <footer class="footer">
        <div class="wrap footer-inner">
            <strong>Taj Mahal Fashion Store</strong>
        </div>
    </footer>

    <script>
        const api = {
            categories: "{{ url('/api/v1/categories') }}",
            products: "{{ url('/api/v1/products') }}"
        };

        const defaultProductImage = "{{ asset('images/product-default.png') }}";
        const translations = {
            en: {
                notice_left: "New season fashion connected to Taj Mahal catalog",
                notice_right: "Live products, prices, categories, and stock",
                brand_subtitle: "Fashion Store",
                search_placeholder: "Search shirts, jeans, dresses, shoes...",
                search_button: "Go",
                bag: "Bag",
                all_fashion: "All Fashion",
                top_categories: "Top Categories",
                hero_label: "Taj Mahal Store",
                hero_title: "Fashion made for <span>everyday</span>",
                hero_text: "Shop live Taj Mahal products with current prices, categories, images, and stock from your catalog.",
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
                band_label: "Taj Mahal Catalog",
                band_title: "Your store, connected to live products.",
                band_text: "Browse the same Taj Mahal categories, images, prices, and stock in a clean storefront made for fast shopping.",
                your_bag: "Your Bag",
                total: "Total",
                continue_checkout: "Continue Checkout",
                in_stock: "In stock",
                out_of_stock: "Out of stock",
                no_results: "No products found for",
                search_unavailable: "Search is unavailable right now.",
                cart_ready: "Cart is ready. Checkout API can be connected next.",
                lang_button: "AR"
            },
            ar: {
                notice_left: "موسم جديد متصل بكتالوج تاج محل",
                notice_right: "منتجات وأسعار وأقسام ومخزون مباشر",
                brand_subtitle: "متجر الأزياء",
                search_placeholder: "ابحث عن قمصان، جينز، فساتين، أحذية...",
                search_button: "بحث",
                bag: "السلة",
                all_fashion: "كل المنتجات",
                top_categories: "الأقسام",
                hero_label: "متجر تاج محل",
                hero_title: "أزياء مناسبة <span>لكل يوم</span>",
                hero_text: "تسوق منتجات تاج محل مباشرة مع الأسعار والأقسام والصور والمخزون من كتالوجك.",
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
                band_label: "كتالوج تاج محل",
                band_title: "متجرك متصل بالمنتجات المباشرة.",
                band_text: "تصفح نفس أقسام تاج محل وصوره وأسعاره ومخزونه من واجهة نظيفة وسريعة للتسوق.",
                your_bag: "سلتك",
                total: "المجموع",
                continue_checkout: "متابعة الدفع",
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
            reloadAfterLoading: false,
            categoryId: "",
            categoryName: "",
            search: "",
            sort: "newest",
            inStock: "",
            products: [],
            cart: JSON.parse(localStorage.getItem("tajmahal_cart") || "[]"),
            locale: localStorage.getItem("tajmahal_locale") || "en"
        };

        const t = (key) => (translations[state.locale] && translations[state.locale][key]) || translations.en[key] || key;

        function applyLanguage() {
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
            updateTitles();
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

        function buildSearchUrl(term) {
            const params = new URLSearchParams({
                page: 1,
                per_page: 6,
                sort: "name",
                search: (term || "").trim()
            });
            return `${api.products}?${params.toString()}`;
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
            nav.innerHTML = `<button class="cat-pill active" data-category="" data-name="" data-all-category>${t("all_fashion")}</button>${buttons}`;

            const side = document.getElementById("sideCategoryList");
            const sideButtons = categories.map((category) =>
                `<button type="button" data-category="${category.id}" data-name="${escapeText(category.name)}"><span>${escapeText(category.name)}</span><span>></span></button>`
            ).join("");
            side.innerHTML = `<button type="button" class="active" data-category="" data-name="" data-all-category><span>${t("all_fashion")}</span><span>></span></button>${sideButtons}`;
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
                const stockLabel = inStock ? t("in_stock") : t("out_of_stock");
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
            title.textContent = state.categoryName || (state.search ? t("style_search") : t("fresh_arrivals"));
            const productLabel = state.locale === "ar" ? "منتج" : `product${state.products.length === 1 ? "" : "s"}`;
            subtitle.textContent = `${state.products.length} ${productLabel} ${t("products_available")}`;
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

        function searchTerm(term, { scroll = true, syncInput = true } = {}) {
            const query = (term || "").trim();
            state.categoryId = "";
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
            state.page += 1;
            loadProducts({ append: true });
        });

        document.getElementById("cartButton").addEventListener("click", () => {
            closeSearchSuggestions();
            document.body.classList.add("cart-open");
        });
        document.getElementById("closeCartButton").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("drawerBackdrop").addEventListener("click", () => document.body.classList.remove("cart-open"));
        document.getElementById("checkoutButton").addEventListener("click", () => alert(t("cart_ready")));
        document.getElementById("languageToggle").addEventListener("click", () => {
            state.locale = state.locale === "ar" ? "en" : "ar";
            localStorage.setItem("tajmahal_locale", state.locale);
            closeSearchSuggestions();
            applyLanguage();
            renderProducts();
            renderCart();
        });

        applyLanguage();
        renderCart();
        loadCategories();
        loadProducts();
    </script>
</body>
</html>
