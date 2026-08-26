<!DOCTYPE html>
<html lang="en">
<head>

    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>

    <title>IncomeList</title>
    <link rel="stylesheet" href="<?php echo e(asset('/css/pdf_style.css')); ?>" media="all"/>
    <link href="https://fonts.googleapis.com/css?family=Tajawal&display=swap" rel="stylesheet">

    <style>


        .table-bordered {
            border: 1px solid #D1D5DB;
        }
        .table {
            width: 100%;
            margin-bottom: 1rem;
            background-color: transparent;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #D1D5DB;
        }
        .table th, .table td {
            padding: 0.75rem;
            vertical-align: top;
            border-top: 1px solid #D1D5DB;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #D1D5DB;
        }
        .table th, .table td {
            padding: 0.75rem;
            vertical-align: top;
            border-top: 1px solid #D1D5DB;
        }
        th {
            text-align: inherit;
        }
        #Title-heading {
           float: none;
            margin-right: 160px;
            margin-top: 40px;
            padding-left: 6px;
            min-height: 90px;
            font-size: 85%;
            padding: 1.5%;
            font-size: 22px;
            color: #8A2BE2;
            font-weight: 900;
        }


    </style>
</head>

<body style="font-family:Arial">
<header class="">
    <div id="logo">
        <img src="<?php echo e(asset('/images/'.$setting['logo'])); ?>">
    </div>
    <div id="company">
        <div><strong> Date: </strong><?php echo e($from); ?> : <?php echo e($to); ?></div>

    </div>
    <div id="Title-heading" style="text-align-last: center;">
        IncomeList
    </div>
</header>
<main>

    <div id="details" class="clearfix">
        <table class="table table-hover table-bordered table-md">
            <tbody>
            <tr>
                <td>Sales (<?php echo e($item['sales']['nmbr']?$item['sales']['nmbr']:0); ?>)</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['sales']['sum']?$item['sales_before_discount']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Sales Return (<?php echo e($item['returns_sales']['nmbr']?$item['returns_sales']['nmbr']:0); ?>)</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['returns_sales']['sum']?$item['returns_sales']['sum']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Sales Discount</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['sales_discount']?$item['sales_discount']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Net Sales</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['net_sales']?$item['net_sales']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Cost of Goods Sold - COGS</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['cost_of_goods_sold']?$item['cost_of_goods_sold']:0),2)); ?></th>
            </tr>

            <tr>
                <td>Purchases (<?php echo e($item['purchases']['nmbr']?$item['purchases']['nmbr']:0); ?>)</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['purchases']['sum']?$item['purchases_before_discount']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Purchases Return (<?php echo e($item['returns_purchases']['nmbr']?$item['returns_purchases']['nmbr']:0); ?>)</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['returns_purchases']['sum']?$item['returns_purchases']['sum']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Purchases Discount</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['purchases_discount']?$item['purchases_discount']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Net Purchases</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['net_purchases']?$item['net_purchases']:0),2)); ?></th>
            </tr> <!---->

            <tr>
                <td>Start Capital</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['start_capital']?$item['start_capital']:0),2)); ?></th>
            </tr>
            <tr>
                <td>End Capital</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['end_capital']?$item['end_capital']:0),2)); ?></th>
            </tr>

            <tr>
                <td>Expenses</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['expenses']['sum']?$item['expenses']['sum']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Takes</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['takes']['sum']?$item['takes']['sum']:0),2)); ?></th>
            </tr>

            <tr>
                <td>Profit</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['profit']?$item['profit']:0),2)); ?></th>
            </tr>
            <tr>
                <td>Net Profit</td>
                <th><?php echo e($symbol); ?> <?php echo e(number_format(($item['net_profit']?$item['net_profit']:0),2)); ?></th>
            </tr>

            </tbody>
        </table>
    </div>

    <div style="text-align: center;">
        <img src="<?php echo e(asset('/images/logo_black.png')); ?>"  width="100"  style="margin-bottom: 5px"
             height="100">
        <h6 style="font-size: 13px;" class="text-center">
            <?php echo e($setting['CompanyAdress']); ?>

        </h6>
        <p style="font-size: 12px;">Phone : <?php echo e($setting['CompanyPhone']); ?><br>
            0568454578 / 0544644510
        </p>

    </div>
</main>
</body>
</html>
<?php /**PATH C:\Users\USER-Q\OneDrive\Desktop\taj-mahal.online\resources\views/pdf/income_list_pdf.blade.php ENDPATH**/ ?>