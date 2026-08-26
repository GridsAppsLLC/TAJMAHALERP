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