<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 8px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            direction: rtl;
            font-size: 11px;
            color: #111827;
            margin: 0;
        }
        .invoice {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            border-bottom: 1px solid #111827;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .logo {
            width: 150px;
            height: 95px;
            object-fit: contain;
            margin-bottom: 2px;
        }
        h1 {
            font-size: 20px;
            margin: 2px 0 5px;
        }
        p {
            margin: 1px 0;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }
        .meta td {
            border: 1px solid #111827;
            padding: 5px;
            width: 50%;
            vertical-align: top;
        }
        .label {
            display: block;
            color: #6b7280;
            font-size: 10px;
            margin-bottom: 2px;
        }
        .value {
            font-weight: bold;
            font-size: 12px;
        }
        table.items,
        table.summary {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .items th,
        .items td,
        .summary th,
        .summary td {
            border: 1px solid #111827;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
        }
        .items th,
        .summary th {
            background: #f3f4f6;
            font-weight: bold;
        }
        .summary th {
            text-align: right;
        }
        .summary td {
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 10px;
            border-top: 1px dashed #111827;
            padding-top: 6px;
        }
    </style>
</head>
<body>
<div class="invoice">
    <div class="header">
        <img src="{{ public_path('images/logo_black.png') }}" class="logo" alt="">
        <h1>فاتورة مشتريات موظفة</h1>
        <p>0529007337 / 0597979072</p>
        <p>www.tajmahal.ps</p>
    </div>

    <table class="meta">
        <tr>
            <td><span class="label">رقم الفاتورة</span><span class="value">{{ $account->Ref }}</span></td>
            <td><span class="label">الموظفة</span><span class="value">{{ $account->employee_name }}</span></td>
        </tr>
        <tr>
            <td><span class="label">الرقم الوظيفي</span><span class="value">{{ $account->employee_code ?: '-' }}</span></td>
            <td><span class="label">الشهر</span><span class="value">{{ optional($account->month)->format('Y-m') }}</span></td>
        </tr>
        <tr>
            <td><span class="label">المخزن</span><span class="value">{{ optional($account->warehouse)->name }}</span></td>
            <td><span class="label">الحالة</span><span class="value">{{ $account->status === 'approved' ? 'معتمدة' : 'مفتوحة' }}</span></td>
        </tr>
    </table>

    <table class="items">
        <thead>
        <tr>
            <th>الصنف</th>
            <th>الكود</th>
            <th>الكمية</th>
            <th>السعر</th>
            <th>الخصم</th>
            <th>المجموع</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($account->details as $detail)
            @if ($detail->status === 'held')
                <tr>
                    <td>{{ optional($detail->product)->name }}</td>
                    <td>{{ optional($detail->productVariant)->name ? optional($detail->productVariant)->name . '-' . optional($detail->product)->code : optional($detail->product)->code }}</td>
                    <td>{{ number_format($detail->quantity, 2) }}</td>
                    <td>{{ number_format($detail->price, 2) }}</td>
                    <td>{{ number_format($detail->discount, 2) }}</td>
                    <td>{{ number_format($detail->total, 2) }}</td>
                </tr>
            @endif
        @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr><th>قبل الخصم</th><td>{{ number_format($account->subtotal, 2) }}</td></tr>
        <tr><th>خصم الموظفة</th><td>{{ number_format($account->discount_total, 2) }}</td></tr>
        <tr><th>الإجمالي</th><td>{{ number_format($account->GrandTotal, 2) }}</td></tr>
        <tr><th>المقتطع من الراتب</th><td>{{ number_format($account->salary_deducted_amount, 2) }}</td></tr>
        <tr><th>المتبقي</th><td>{{ number_format($account->salary_remaining_amount, 2) }}</td></tr>
    </table>

    <div class="footer">
        <p>شكراً لكم</p>
    </div>
</div>
</body>
</html>
