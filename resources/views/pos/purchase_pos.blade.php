<div style="max-width:400px;margin:0px auto;direction: rtl;">
    <div class="info" style="text-align: center;">
        <img src="{{asset('/images/logo_black.png')}}"
             width="200"
             style="margin-bottom: 5px"
             height="150">
        <h6 style="font-size: 18px;" class="text-center">
            {{$settings['CompanyAdress']}}</h6>
        <p style="font-size: 16px;">{{trans('Phone')}} : {{$settings['CompanyPhone']}}<br>
            0529007337 / 0597979072<br>
            www.tajmahal.ps
        </p>
        <hr style="margin-top:0;margin-bottom: 0">
        <p style="font-size: 16px;"> {{trans('date')}} : {{$purchase['date']}}<br>
            {{trans('Supplier')}} : {{$purchase['supplier_name']}}<br>
            {{trans('Cashier')}} : {{$purchase['username']}}<br>
        </p>


    </div>

    <table style="border: 1px solid black;border-collapse: collapse;width: 100%;"
           class="table_data">
        <thead>
        <tr style="background: #eee; ">
            <th style="text-align: center;border: 1px solid;" colspan="3">{{trans('name')}}</th>
            <th style="text-align: center;border: 1px solid;">{{trans('Qty')}}</th>
            <th style="text-align: center;border: 1px solid;">{{trans('UnitPrice')}}</th>
            <th style="text-align: center;border: 1px solid;">{{trans('UnitDiscount')}}</th>
            <th style="text-align: center;border: 1px solid;">{{trans('SubTotal')}}</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($details as $detail)
            <tr>
                <td style="border: 1px solid black;text-align: start;" colspan="3">

                    {{$detail['name']}}

                </td>


                <td
                    style="text-align:center;border: 1px solid black;"
                >{{$detail['quantity']}}/{{$detail['unit_purchase']}}
                </td>

                <td
                    style="text-align:center;border: 1px solid black;"
                >{{$detail['cost']}}
                </td>


                <td
                    style="text-align:center;border: 1px solid black;"
                >{{$detail['DiscountNet']}}
                </td>


                <td
                    style="text-align:center;border: 1px solid black;"
                >{{$detail['total']}}
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table style="margin-top: 25px;border-collapse: collapse;width: 100%;">
        <tbody>


        <tr style="margin-top:10px">
            <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                colspan="3" class="total">{{trans('discount_order')}}
            </td>
            <td
                style="text-align:center;border: 1px solid black;"
                class="total"
            >
                {{$purchase['discount']}}
            </td>
        </tr>

        <tr style="margin-top:10px" v-if="invoice_pos.sale.type_sale=='online'">
            <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                colspan="3" class="total">{{trans('Shipping')}}
            </td>
            <td
                style="text-align:center;border: 1px solid black;"
                class="total"
            >
                {{$purchase['shipping']}}
            </td>
        </tr>

        <tr style="margin-top:10px">
            <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                colspan="3" class="total">{{trans('Total')}}
            </td>
            <td
                style="text-align:center;border: 1px solid black;"
                class="total"
            >{{$symbol}} {{$purchase['GrandTotal']}}
            </td>
        </tr>

        </tbody>
    </table>

    <div id="legalcopy" style="text-align: center;">

        <p class="legal" style="text-align: center;">
            <strong>{{trans('Thank_you_for_your_business')}}</strong><br><br>
        </p>
        <div style="text-align: center;" id="bar">
            {{$purchase['Ref']}}
        </div>
    </div>
</div>
