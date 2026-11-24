<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Quotation List</title>
<style>
@page { margin: 24px 22px; }
body { color: #30343b; font-family: "DejaVu Sans", sans-serif; font-size: 10px; }
h2 { margin: 0 0 16px; font-size: 17px; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { padding: 8px 7px; border-bottom: 1px solid #dfe3e8; vertical-align: top; overflow-wrap: break-word; }
th { text-align: left; background: #f2f3f5; color: #222; font-weight: bold; }
tr { page-break-inside: avoid; }
.value { text-align: right; }
.arabic { text-align: right; }
.status { text-transform: capitalize; }
</style>
</head>
<body>
<h2>Quotation List</h2>
<table>
<thead>
<tr>
<th width="15%">Date</th>
<th width="14%">Reference</th>
<th width="29%">Customer</th>
<th width="20%">Warehouse</th>
<th width="10%">Status</th>
<th width="12%" class="value">Total</th>
</tr>
</thead>
<tbody>
@foreach ($quotations as $quotation)
<tr>
<td>{{ $quotation->date }}</td>
<td>{{ $quotation->Ref }}</td>
<td class="arabic">{{ \App\Support\QuotationPdfArabic::visual(optional($quotation->client)->name ?? '-') }}</td>
<td class="arabic">{{ \App\Support\QuotationPdfArabic::visual(optional($quotation->warehouse)->name ?? '-') }}</td>
<td class="status">{{ $quotation->statut === 'complete' ? 'Completed' : ucfirst($quotation->statut) }}</td>
<td class="value">{{ number_format((float) $quotation->GrandTotal, 2, '.', ',') }}</td>
</tr>
@endforeach
</tbody>
</table>
</body>
</html>