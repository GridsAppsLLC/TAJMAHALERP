<!DOCTYPE html>
<html id="html" lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8"/>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
    <link rel=icon href=/images/favicon.ico>
    <link rel="stylesheet" href="/css/master.css">

    <title>GridsApps | GridsApps POS</title>
    <style>
        body,
        .loading_wrap {
            background: #000;
        }

        .loading {
            border-color: rgba(212, 175, 55, 0.28);
            border-top-color: #d4af37;
        }

        .auth-layout-wrap {
            background:
                radial-gradient(circle at 50% 18%, rgba(213, 183, 47, 0.13), transparent 32rem),
                linear-gradient(135deg, #000 0%, #111 46%, #050505 100%) !important;
            color: #f8f1d8;
        }

        .auth-layout-wrap .auth-content {
            min-width: 340px;
        }

        .auth-layout-wrap .card {
            background: linear-gradient(180deg, #111 0%, #050505 100%);
            border: 1px solid rgba(213, 183, 47, 0.48);
            border-radius: 8px;
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.58), 0 0 0 1px rgba(213, 183, 47, 0.12) inset;
            color: #f8f1d8;
        }

        .auth-layout-wrap .card::before {
            content: "";
            display: block;
            height: 4px;
            background: linear-gradient(90deg, transparent, #d5b72f, transparent);
        }

        .auth-layout-wrap h1,
        .auth-layout-wrap label,
        .auth-layout-wrap .custom-control-label {
            color: #f8f1d8;
        }

        .auth-layout-wrap h1 {
            color: #d5b72f;
            font-weight: 700;
        }

        .auth-layout-wrap .form-control {
            background: #000;
            border: 1px solid rgba(213, 183, 47, 0.55) !important;
            color: #fff;
            box-shadow: none;
        }

        .auth-layout-wrap .form-control:focus {
            background: #050505;
            border-color: #d5b72f !important;
            box-shadow: 0 0 0 0.2rem rgba(213, 183, 47, 0.18);
            color: #fff;
        }

        .auth-layout-wrap .custom-control-label::before {
            background-color: #000;
            border-color: rgba(213, 183, 47, 0.65);
        }

        .auth-layout-wrap .custom-control-input:checked ~ .custom-control-label::before {
            background-color: #d5b72f;
            border-color: #d5b72f;
        }

        .auth-layout-wrap .btn-primary {
            background: #d5b72f !important;
            border-color: #d5b72f !important;
            color: #000 !important;
            font-weight: 700;
        }

        .auth-layout-wrap .btn-primary:hover,
        .auth-layout-wrap .btn-primary:focus {
            background: #f0cf45 !important;
            border-color: #f0cf45 !important;
            box-shadow: 0 0 0 0.2rem rgba(213, 183, 47, 0.22);
        }

        .auth-layout-wrap a,
        .auth-layout-wrap a.text-muted {
            color: #d5b72f !important;
        }

        .auth-layout-wrap a:hover {
            color: #f0cf45 !important;
        }

        @media (max-width: 767px) {
            .auth-layout-wrap .auth-content {
                min-width: 100%;
                width: 100%;
                padding: 15px;
            }
        }
    </style>
</head>

<body class="text-left">
<noscript>
    <strong>
        We're sorry but Stocky doesn't work properly without JavaScript
        enabled. Please enable it to continue.</strong
    >
</noscript>

<!-- built files will be auto injected -->
<div class=" loading_wrap
" id="loading_wrap">
    <div class="loader_logo">
        <img src="/images/logo-login.png" class="" alt="logo"/>

    </div>

    <div class="loading"></div>
</div>
<div id="login">
    <login-component></login-component>
</div>

<script src="/js/login.min.js?v=3.3.2"></script>
<script>
    let language = localStorage.getItem("language");
    if (language === "ar") {
        document.getElementById("html").dir = "rtl";
    }
</script>
</body>
</html>
<?php /**PATH C:\Users\USER-Q\OneDrive\Desktop\dev.taj-mahal.online\resources\views/auth/login.blade.php ENDPATH**/ ?>