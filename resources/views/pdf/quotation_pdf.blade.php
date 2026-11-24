<!DOCTYPE html>
<html lang="en">
   <head>
      <meta charset="utf-8">
      <title>Quotation _{{$quote['Ref']}}</title>
      <style>
         {!! file_get_contents(public_path('css/pdf_style.css')) !!}
         /* Dompdf ships with DejaVu Sans; unlike Arial/SourceSansPro it has Arabic glyphs. */
         body, table, th, td, div, span, strong { font-family: "DejaVu Sans", sans-serif !important; }
         /* The global PDF stylesheet sets #comp to weight 600; Dompdf falls back
            to Times-Bold for that weight and prints Arabic company names as ???. */
         #comp { font-family: "DejaVu Sans", sans-serif !important; font-weight: 400 !important; }
         body { width: auto !important; height: auto !important; padding: 10px 14px 0 !important; }
         #logo { width: 85px !important; }
         #Title-heading { margin-right: 22px !important; }
         #total { margin-right: 18px !important; }
         .arabic { direction: rtl; unicode-bidi: embed; }
      </style>
   </head>

   <body>
      <header class="clearfix">
         <div id="logo">
         @php
            $logoFile = public_path('images/' . basename($setting['logo'] ?? ''));
            $logoData = is_file($logoFile) && filesize($logoFile) < 300000
                ? 'data:image/' . strtolower(pathinfo($logoFile, PATHINFO_EXTENSION)) . ';base64,' . base64_encode(file_get_contents($logoFile))
                : null;
         @endphp
         @if ($logoData)
         <img src="{{ $logoData }}">
         @endif
         </div>
         <div id="company">
            <div><strong> Date: </strong>{{$quote['date']}}</div>
            <div><strong> Number: </strong> {{$quote['Ref']}}</div>
            <div><strong> Status: </strong> {{$quote['statut']}}</div>
         </div>
         <div id="Title-heading">
            Quotation  {{$quote['Ref']}}
         </div>
         </div>
      </header>
      <main>
         <div id="details" class="clearfix">
            <div id="client">
               <table class="table-sm">
                  <thead>
                     <tr>
                        <th class="desc">Customer Info</th>
                     </tr>
                  </thead>
                  <tbody>
                     <tr>
                        <td>
                           <div><strong>Name:</strong> {{ \App\Support\QuotationPdfArabic::visual($quote['client_name']) }}</div>
                           <div><strong>Phone:</strong> {{$quote['client_phone']}}</div>
                           <div><strong>Adress:</strong>   {{ \App\Support\QuotationPdfArabic::visual($quote['client_adr']) }}</div>
                           <div><strong>Email:</strong>  {{$quote['client_email']}}</div>
                        </td>
                     </tr>
                  </tbody>
               </table>
            </div>
            <div id="invoice">
               <table  class="table-sm">
                  <thead>
                     <tr>
                        <th class="desc">Company Info</th>
                     </tr>
                  </thead>
                  <tbody>
                     <tr>
                        <td>
                           <div id="comp">{{ \App\Support\QuotationPdfArabic::visual($setting['CompanyName']) }}</div>
                           <div><strong>Adress:</strong>  {{ \App\Support\QuotationPdfArabic::visual($setting['CompanyAdress']) }}</div>
                           <div><strong>Phone:</strong>  {{$setting['CompanyPhone']}}</div>
                           <div><strong>Email:</strong>  {{$setting['email']}}</div>
                        </td>
                     </tr>
                  </tbody>
               </table>
            </div>
         </div>
         <div id="details_inv">
            <table class="table-sm">
               <thead>
                  <tr>
                     <th>PRODUCT</th>
                     <th>UNIT PRICE</th>
                     <th>QUANTITY</th>
                     <th>DISCOUNT</th>
                     <th>TAX</th>
                     <th>TOTAL</th>
                  </tr>
               </thead>
               <tbody>
                  @foreach ($details as $detail)
                  <tr>
                     <td>{{$detail['code']}} ({{ \App\Support\QuotationPdfArabic::visual($detail['name']) }})</td>
                     <td>{{$detail['price']}} </td>
                     <td>{{$detail['quantity']}}/{{ \App\Support\QuotationPdfArabic::visual($detail['unitSale']) }}</td>
                     <td>{{$detail['DiscountNet']}} </td>
                     <td>{{$detail['taxe']}} </td>
                     <td>{{$detail['total']}} </td>
                  </tr>
                  @endforeach
               </tbody>
            </table>
         </div>
         <div id="total">
            <table>
               <tr>
                  <td>Order Tax</td>
                  <td>{{$quote['TaxNet']}} </td>
               </tr>
               <tr>
                  <td>Discount</td>
                  <td>{{$quote['discount']}} </td>
               </tr>
               <tr>
                  <td>Shipping</td>
                  <td>{{$quote['shipping']}} </td>
               </tr>
               <tr>
                  <td>Total</td>
                  <td>{{$symbol}} {{$quote['GrandTotal']}} </td>
               </tr>
            </table>
         </div>
         <div id="signature">Signature</div>
      </main>
   </body>
</html>
