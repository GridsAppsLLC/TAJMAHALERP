<!DOCTYPE html>
<html id="html" lang="<?php echo e(app()->getLocale()); ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <link rel=icon href=/images/favicon.ico>
    <link rel="stylesheet" href="/css/master.css">

    <title>GridsApps  | GridsApps POS</title>
      <style>
          :root{
              --primary: #d4af37;
          }

          body,
          .loading_wrap {
              background: #000;
          }

          .loading {
              border-color: rgba(212, 175, 55, 0.28);
              border-top-color: #d4af37;
          }
      </style>

  </head>

  <body class="text-left">
    <noscript>
      <strong>
        We're sorry but GridsApps doesn't work properly without JavaScript
        enabled. Please enable it to continue.</strong
      >
    </noscript>

    <!-- built files will be auto injected -->
    <div class="loading_wrap" id="loading_wrap">
      <div class="loader_logo">
      <img src="/images/logo-login.png" class="" alt="logo" />

      </div>

      <div class="loading"></div>
    </div>
    <div id="app">
    </div>

    <script src="/js/main.min.js?v=20260920-0005"></script>
    <script>
        (function () {
            function useGoldLogo() {
                var logo = document.querySelector('.main-header .logo img');
                if (logo) {
                    logo.src = '/images/logo.png';
                    logo.alt = 'Taj Mahal';
                }
            }

            useGoldLogo();
            setTimeout(useGoldLogo, 500);
            setTimeout(useGoldLogo, 1500);
        })();

        (function () {
            function normalizeWebsiteCase(phoneLine) {
                phoneLine.innerHTML = phoneLine.innerHTML.replace(
                    /Www\.Tajmahal\.Ps|WWW\.TAJMAHAL\.PS|Tajmahal\.Ps|TAJMAHAL\.PS/gi,
                    'www.tajmahal.ps'
                );
            }

            function showInvoiceContacts() {
                var phoneLine = document.querySelector('#invoice-POS .info p');
                if (!phoneLine) {
                    return;
                }

                normalizeWebsiteCase(phoneLine);

                if (phoneLine.dataset.tajContactAdded === 'true') {
                    return;
                }

                if (phoneLine.innerHTML.indexOf('0568454578') !== -1 || phoneLine.innerHTML.indexOf('0544644510') !== -1) {
                    phoneLine.innerHTML = phoneLine.innerHTML.replace(
                        /0568454578\s*\/\s*0544644510/g,
                        '0529007337 / 0597979072<br><span class="taj-website">www.tajmahal.ps</span>'
                    );
                } else if (phoneLine.innerHTML.indexOf('0529007337') === -1) {
                    phoneLine.insertAdjacentHTML(
                        'beforeend',
                        '<br><span class="taj-extra-contact">0529007337 / 0597979072<br><span class="taj-website">www.tajmahal.ps</span></span>'
                    );
                }
                normalizeWebsiteCase(phoneLine);
                phoneLine.dataset.tajContactAdded = 'true';
            }

            showInvoiceContacts();
            setInterval(showInvoiceContacts, 500);
        })();
    </script>
    <style>
        .layout-sidebar-large .main-header,
        .layout-sidebar-large .sidebar-left,
        .layout-sidebar-large .sidebar-left-secondary,
        .sidebar-gray .sidebar-left,
        .sidebar-gradient-black-gray .sidebar-left {
            background: #000 !important;
            background-image: none !important;
        }

        .layout-sidebar-large .main-header {
            border-bottom: 1px solid rgba(212, 175, 55, 0.22);
        }

        .layout-sidebar-large .main-header .logo img {
            width: 96px;
            height: auto;
            max-height: 74px;
            object-fit: contain;
        }

        .layout-sidebar-large .main-header .header-part-right .user img {
            background: #000;
            border: 1px solid rgba(212, 175, 55, 0.55);
            object-fit: contain;
            padding: 2px;
        }

        .layout-sidebar-large .main-header .menu-toggle div,
        .layout-sidebar-large .main-header .header-icon {
            color: #d4af37;
        }

        .layout-sidebar-large .main-header .menu-toggle div {
            background: #d4af37;
        }

        .layout-sidebar-large .main-header .header-part-right .header-icon,
        .layout-sidebar-large .main-header .header-part-right .header-icon i,
        .layout-sidebar-large .main-header .header-part-right .header-icon span,
        .layout-sidebar-large .main-header .header-part-right .dropdown .btn,
        .layout-sidebar-large .main-header .header-part-right .dropdown .btn i {
            color: #111 !important;
        }

        .layout-sidebar-large .sidebar-left .navigation-left .nav-item,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item .nav-item-hold,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item .nav-icon,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item .nav-text,
        .layout-sidebar-large .sidebar-left-secondary,
        .layout-sidebar-large .sidebar-left-secondary header,
        .layout-sidebar-large .sidebar-left-secondary h6,
        .layout-sidebar-large .sidebar-left-secondary p,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a .item-name,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a .nav-icon,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a .dd-arrow {
            color: rgba(255, 255, 255, 0.86) !important;
        }

        .layout-sidebar-large .sidebar-left .navigation-left .nav-item .nav-text,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a .item-name {
            font-size: 16px !important;
            font-weight: 800 !important;
        }

        .layout-sidebar-large .sidebar-left .navigation-left .nav-item .nav-icon,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a .nav-icon {
            font-weight: 800 !important;
        }

        .layout-sidebar-large .sidebar-left .navigation-left .nav-item.active,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item:hover {
            background: #3b3a3e !important;
            background-image: none !important;
        }

        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a:hover,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.open,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.router-link-active {
            background: #3b3a3e !important;
            background-image: none !important;
            border-radius: 4px;
        }

        .layout-sidebar-large .sidebar-left .navigation-left .nav-item.active .nav-item-hold,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item:hover .nav-item-hold,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item.active .nav-icon,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item:hover .nav-icon,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item.active .nav-text,
        .layout-sidebar-large .sidebar-left .navigation-left .nav-item:hover .nav-text,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a:hover,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.open,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.router-link-active,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a:hover .item-name,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.open .item-name,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.router-link-active .item-name,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a:hover .nav-icon,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.open .nav-icon,
        .layout-sidebar-large .sidebar-left-secondary .childNav li.nav-item a.router-link-active .nav-icon {
            color: #fff !important;
        }

        .app-footer,
        .footer_wrap .app-footer,
        .layout-sidebar-large .app-footer {
            background: #000 !important;
            background-image: none !important;
            border-top: 1px solid rgba(212, 175, 55, 0.35) !important;
            color: #fff !important;
            box-shadow: none !important;
        }

        .app-footer .footer-bottom,
        .app-footer .border-top {
            border-top-color: rgba(212, 175, 55, 0.35) !important;
        }

        .app-footer,
        .app-footer p,
        .app-footer strong,
        .app-footer div,
        .app-footer span {
            color: #fff !important;
        }

        .app-footer .logo {
            width: 68px;
            height: 68px;
            object-fit: contain;
            background: #000;
            border: 1px solid rgba(212, 175, 55, 0.5);
            border-radius: 50%;
            padding: 4px;
        }

        .main-content .btn,
        .main-content button.btn {
            font-weight: 700;
        }

        .main-content .btn-outline-primary,
        .main-content .btn-outline-info,
        .main-content .btn-outline-secondary,
        .main-content .btn-outline-dark {
            color: #fff !important;
            border-color: rgba(255, 255, 255, 0.75) !important;
            background-color: #000 !important;
        }

        .main-content .btn-outline-info {
            color: #d4af37 !important;
            border-color: #d4af37 !important;
        }

        .main-content .btn-outline-success {
            color: #19d38a !important;
            border-color: #19d38a !important;
            background-color: #000 !important;
        }

        .main-content .btn-outline-danger {
            color: #ff5b57 !important;
            border-color: #ff5b57 !important;
            background-color: #000 !important;
        }

        .main-content .btn-outline-primary:hover,
        .main-content .btn-outline-info:hover,
        .main-content .btn-outline-secondary:hover,
        .main-content .btn-outline-dark:hover,
        .main-content .btn-outline-success:hover,
        .main-content .btn-outline-danger:hover {
            color: #000 !important;
            background-color: #d4af37 !important;
            border-color: #d4af37 !important;
        }

        .main-content .btn-outline-primary i,
        .main-content .btn-outline-info i,
        .main-content .btn-outline-secondary i,
        .main-content .btn-outline-dark i,
        .main-content .btn-outline-success i,
        .main-content .btn-outline-danger i {
            color: inherit !important;
        }

        .main-content .btn-outline-info.disabled,
        .main-content .btn-outline-info:disabled,
        .main-content .btn-outline-info[disabled] {
            color: #d4af37 !important;
            border-color: #d4af37 !important;
            background-color: #000 !important;
            opacity: 1 !important;
        }

        .main-content .card-icon-bg,
        .main-content .card-icon-bg .card-body {
            background: #000 !important;
            border: 1px solid rgba(212, 175, 55, 0.18);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
        }

        .main-content .card-icon-bg .card-body:hover {
            background: #000 !important;
            color: #fff !important;
        }

        .main-content .card-icon-bg a,
        .main-content .card-icon-bg .content,
        .main-content .card-icon-bg .content p,
        .main-content .card-icon-bg .text-primary,
        .main-content .card-icon-bg .card-body:hover a,
        .main-content .card-icon-bg .card-body:hover .content,
        .main-content .card-icon-bg .card-body:hover .content p,
        .main-content .card-icon-bg .card-body:hover .text-primary {
            color: #fff !important;
        }

        .main-content .card-icon-bg .content p.text-24,
        .main-content .card-icon-bg .card-body:hover .content p.text-24 {
            color: #d4af37 !important;
            font-weight: 700;
        }

        .main-content .card-icon-bg i,
        .main-content .card-icon-bg .card-body:hover i {
            color: rgba(255, 255, 255, 0.42) !important;
        }

        .main-content .card:not(.card-icon-bg) {
            color: #111;
        }

        .main-content .card-header,
        .main-content .custome-title,
        .main-content .table thead,
        .main-content .table thead tr,
        .main-content .table thead th,
        .main-content .vgt-table thead,
        .main-content .vgt-table thead tr,
        .main-content .vgt-table thead th,
        .main-content .vgt-table th.line-numbers,
        .main-content .vgt-table th.vgt-checkbox-col,
        .main-content .vgt-table th.vgt-row-header,
        .main-content .vgt-global-search,
        .main-content .vgt-wrap__footer,
        .main-content .bg-gray-200,
        .main-content .bg-gray-300,
        .main-content .bg-gray-400,
        .main-content .bg-gray-500,
        .main-content .bg-primary,
        .main-content .bg-dark {
            background: #000 !important;
            background-image: none !important;
            background-color: #000 !important;
            color: #fff !important;
            border-color: rgba(212, 175, 55, 0.22) !important;
        }

        .main-content .vgt-table thead th span,
        .main-content .vgt-table thead th div,
        .main-content .table thead th,
        .main-content .card-header *,
        .main-content .custome-title * {
            color: #fff !important;
        }

        .main-content .nav-tabs .nav-link.active,
        .main-content .nav-tabs .nav-item.show .nav-link,
        .main-content .nav-pills .nav-link.active,
        .main-content .nav .nav-link.active,
        .main-content .nav.nav-tabs,
        .main-content .nav.nav-pills {
            background: #000 !important;
            background-color: #000 !important;
            color: #fff !important;
            border-color: #000 !important;
        }

        .main-content .nav-tabs .nav-link,
        .main-content .nav-pills .nav-link,
        .main-content .nav .nav-link {
            color: #111 !important;
        }

        .main-content .nav-tabs .nav-link.active,
        .main-content .nav-pills .nav-link.active,
        .main-content .nav .nav-link.active {
            color: #fff !important;
        }

        #invoice-POS .taj-website,
        #invoice-POS .taj-extra-contact,
        #invoice-POS .info p {
            text-transform: none !important;
        }
    </style>
    <script>
        let language = localStorage.getItem("language");
        if (language === "ar") {
            document.getElementById("html").dir = "rtl";
        }
    </script>
  </body>
</html>
<?php /**PATH C:\Users\USER-Q\OneDrive\Desktop\dev.taj-mahal.online\resources\views/layouts/master.blade.php ENDPATH**/ ?>