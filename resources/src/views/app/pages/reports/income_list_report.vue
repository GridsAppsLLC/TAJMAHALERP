<template>
    <div class="main-content">
        <breadcumb :page="$t('income_list_report')" :folder="$t('Reports')"/>
        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <b-row v-if="!isLoading">
            <div class="table-responsive">
                <b-col md="12">
                    <b-button variant="outline-info ripple m-1" size="sm" v-b-toggle.sidebar-right>
                        <i class="i-Filter-2"></i>
                        {{ $t("Filter") }}
                    </b-button>
                    <a target="_blank" :href="'/report/IncomeListPDFReport?to=' + this.Filter_date_to+'&from='+this.Filter_date_from+'&type_sale='+this.Filter_Type_Sale"  size="sm" class="btn btn-outline-success ripple m-1 btn-sm">
                        <i class="i-File-Copy"></i> PDF
                    </a>
<!--                    <button @click="print()" class="btn btn-warning btn-icon ripple btn-sm">-->
<!--                        <i class="i-Billing"></i>-->
<!--                        {{$t('print')}}-->
<!--                    </button>-->
                </b-col>
                <b-col md="12" class="mt-4" id="print_income_list">
                    <b-row>
                        <!-- /.Total Sales -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Full-Bag"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span class="bold">{{infos.sales.nmbr?infos.sales.nmbr:0}}</span>
                                        {{$t('Sales')}}
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.sales.sum?infos.sales_before_discount:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.sales}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Returns Sales -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Right-4"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span
                                            class="bold">{{infos.returns_sales.nmbr?infos.returns_sales.nmbr:0}}</span>
                                        {{$t('SalesReturn')}}
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.returns_sales.sum?infos.returns_sales.sum:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.returns_sales}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Discount Sales -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Financial"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Sales_Discount')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.sales_discount?infos.sales_discount:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.sales_discount}}
                                    </p>
                                </div>
                            </div>

                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Net_Sales -->
                        <b-col md="12" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Full-Bag"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Net_Sales')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.net_sales?infos.net_sales:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.net_sales}}
                                    </p>
                                </div>
                            </div>
                        </b-col>


                        <!-- /.Cost Of Goods Sold -->
                        <b-col md="12" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Financial"></i>
                                    <p class="text-primary mt-2 mb-2">Cost of Goods Sold - COGS</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.cost_of_goods_sold?infos.cost_of_goods_sold:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.cost_of_goods_sold}}
                                    </p>
                                </div>
                            </div>
                        </b-col>


                        <!-- /.Total Purchases -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Full-Cart"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span class="bold">{{infos.purchases.nmbr?infos.purchases.nmbr:0}}</span>
                                        {{$t('Purchases')}}
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.purchases.sum?infos.purchases_before_discount:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.purchases}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Returns Purchases -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Left-4"></i>
                                    <p class="text-primary mt-2 mb-2">
                    <span
                        class="bold"
                    >{{infos.returns_purchases.nmbr?infos.returns_purchases.nmbr:0}}</span>
                                        {{$t('PurchasesReturn')}}
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.returns_purchases.sum?infos.returns_purchases.sum:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.returns_purchases}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Discount Purchases -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Financial"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Purchases_Discount')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.purchases_discount?infos.purchases_discount:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.purchases_discount}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total Net_Purchases -->
                        <b-col md="12" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Full-Cart"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Net_Purchases')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.net_purchases?infos.net_purchases:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.net_purchases}}
                                    </p>
                                </div>
                            </div>
                        </b-col>


                        <!-- /.col -->
                        <!-- /.Total Start_Capital -->
                        <b-col md="6" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Coins"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Start_Capital')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.start_capital?infos.start_capital:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.start_capital}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Total End_Capital -->
                        <b-col md="6" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Coins"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('End_Capital')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.end_capital?infos.end_capital:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.end_capital}}
                                    </p>
                                </div>
                            </div>
                        </b-col>


                        <!-- /.col -->
                        <!-- /.Expense -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Wallet-2"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span class="bold">{{$t('Expenses')}}</span>
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.expenses.sum?infos.expenses.sum:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.expenses}}
                                    </p>
                                </div>
                            </div>
                        </b-col>

                        <!-- /.col -->
                        <!-- /.Take -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Coins-3"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span class="bold">{{$t('Takes')}}</span>
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.takes.sum?infos.takes.sum:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.takes}}
                                    </p>
                                </div>
                            </div>
                        </b-col>

                        <!-- /.Cash Additions -->
                        <b-col md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Money-2"></i>
                                    <p class="text-primary mt-2 mb-2">
                                        <span class="bold">كاش إضافي</span>
                                    </p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.cash_additions && infos.cash_additions.sum?infos.cash_additions.sum:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.cash_additions}}
                                    </p>
                                </div>
                            </div>
                        </b-col>

                        <!-- /.col -->
                        <!-- /.Profit & Loss -->
                        <b-col md="6" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Money-Bag"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Profit')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}} {{formatNumber((infos.profit?infos.profit:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.profit}}
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                        <!-- /.Net Profit & Loss -->
                        <b-col md="6" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Money-Bag"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('Net_Profit')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.net_profit?infos.net_profit:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        {{infos.footer_card.net_profit}}
                                    </p>
                                </div>

                            </div>
                        </b-col>


                        <!-- /.Paiements Received -->
                        <b-col style="display: none;" md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Data-Upload"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('PaiementsReceived')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.payment_received?infos.payment_received:0),2)}}</p>
                                </div>

                                <div class="card-footer">
                                    <p>
                                        (
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.paiement_sales.sum?infos.paiement_sales.sum:0),2)}}</span>
                                        {{$t('PaymentsSales')}}
                                        +
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.PaymentPurchaseReturns.sum?infos.PaymentPurchaseReturns.sum:0),2)}}</span>
                                        {{$t('PurchasesReturn')}})
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->

                        <!-- /.Paiements Sent -->
                        <b-col style="display: none;" md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Data-Upload"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('PaiementsSent')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.payment_sent?infos.payment_sent:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        (
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.paiement_purchases.sum?infos.paiement_purchases.sum:0),2)}}</span>
                                        {{$t('PaymentsPurchases')}}
                                        +
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.PaymentSaleReturns.sum?infos.PaymentSaleReturns.sum:0),2)}}</span>
                                        {{$t('SalesReturn')}})
                                        +
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.expenses.sum?infos.expenses.sum:0),2)}}</span>
                                        {{$t('Expenses')}})
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->

                        <!-- /.Paiements Net -->
                        <b-col style="display: none;" md="4" sm="12">
                            <div class="card card-icon text-center mb-30">
                                <div class="card-body">
                                    <i class="i-Data-Upload"></i>
                                    <p class="text-primary mt-2 mb-2">{{$t('PaiementsNet')}}</p>
                                    <p
                                        class="text-primary text-24 line-height-1 m-0"
                                    >{{currentUser.currency}}
                                        {{formatNumber((infos.paiement_net?infos.paiement_net:0),2)}}</p>
                                </div>
                                <div class="card-footer">
                                    <p>
                                        (
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.payment_received?infos.payment_received:0),2)}}</span>
                                        {{$t('Recieved')}}
                                        -
                                        <span
                                            class="bold"
                                        >{{currentUser.currency}} {{formatNumber((infos.payment_sent?infos.payment_sent:0),2)}}</span>
                                        {{$t('Sent')}})
                                    </p>
                                </div>
                            </div>
                        </b-col>
                        <!-- /.col -->
                    </b-row>
                </b-col>
            </div>
        </b-row>

        <!-- Sidebar Filter -->
        <b-sidebar id="sidebar-right" :title="$t('Filter')" bg-variant="white" right shadow>
            <div class="px-3 py-2">
                <b-row>
                    <!-- date  -->
                    <b-col md="12">
                        <b-form-group :label="$t('date_from')">
                            <b-form-input type="datetime-local" v-model="Filter_date_from"></b-form-input>
                        </b-form-group>
                    </b-col>

                    <!-- date  -->
                    <b-col md="12">
                        <b-form-group :label="$t('date_to')">
                            <b-form-input type="datetime-local" v-model="Filter_date_to"></b-form-input>
                        </b-form-group>
                    </b-col>


                    <b-col md="6" sm="12">
                        <b-button
                            @click="Submit()"
                            variant="primary btn-block ripple m-1"
                            size="sm"
                        >
                            <i class="i-Filter-2"></i>
                            {{ $t("Filter") }}
                        </b-button>
                    </b-col>
                    <b-col md="6" sm="12">
                        <b-button @click="Reset_Filter()" variant="danger ripple btn-block m-1" size="sm">
                            <i class="i-Power-2"></i>
                            {{ $t("Reset") }}
                        </b-button>
                    </b-col>
                </b-row>
            </div>
        </b-sidebar>

    </div>
</template>


<script>
    import NProgress from "nprogress";
    import {mapActions, mapGetters} from "vuex";

    export default {
        metaInfo: {
            title: "income_list_report"
        },
        data() {
            return {
                isLoading: true,
                Filter_date_from: "",
                Filter_date_to: "",
                Filter_Type_Sale: "",
                infos: [],
                today: new Date().toJSON().slice(0, 10)
            };
        },

        computed: {
            ...mapGetters(["currentUser"])
        },

        methods: {
            //------------------------------Formetted Numbers -------------------------\\
            formatNumber(number, dec) {
                const value = Number(number);
                if (Number.isNaN(value)) {
                    return Number(0).toFixed(dec);
                }
                return value.toFixed(dec);
            },

            //----------------------------- Submit Date Picker -------------------\\
            Submit() {
                var self = this;
                self.IncomeListReport();
            },

            //----------------------------- IncomeListReport-------------------\\
            IncomeListReport() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                this.setToStrings();
                axios
                    .get(
                        "report/IncomeListReport?filter=true&to=" +
                        this.Filter_date_to +
                        "&from=" +
                        this.Filter_date_from +
                        "&type_sale=" +
                        this.Filter_Type_Sale
                    )
                    .then(response => {
                        this.infos = response.data.data;
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                    })
                    .catch(response => {
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                    });
            },

            getData() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);

                axios
                    .get("report/IncomeListReport?to=" + this.today + "&from=" + this.today)
                    .then(response => {
                        this.infos = response.data.data;
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                        this.isLoading = false;
                    })
                    .catch(response => {
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                        setTimeout(() => {
                            this.isLoading = false;
                        }, 500);
                    });
            },

            //------ Reset Filter
            Reset_Filter() {

                this.Filter_Type_Sale = "";
                this.Filter_date_from = "";
                this.Filter_date_to = "";
                this.Submit();
            },

            //---------------------------------------- Set To Strings-------------------------\\
            setToStrings() {
                // Simply replaces null values with strings=''
                if (this.Filter_Type_Sale === null) {
                    this.Filter_Type_Sale = "";
                }
            },
            //-----------------------------------IncomeList_PDF PDF  -------------------------\\
            IncomeList_PDF() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                let id = this.$route.params.id;

                axios
                    .get("report/IncomeListPDFReport?to=" + this.Filter_date_to + "&from=" + this.Filter_date_from + "&type_sale=" + this.Filter_Type_Sale, {
                        responseType: "blob", // important
                        headers: {
                            "Content-Type": "application/json"
                        }
                    })
                    .then(response => {
                        const url = window.URL.createObjectURL(new Blob([response.data]));
                        const link = document.createElement("a");
                        link.href = url;
                        link.setAttribute("download", "IncomeList" + ".pdf");
                        document.body.appendChild(link);
                        link.click();
                        // Complete the animation of the  progress bar.
                        setTimeout(() => NProgress.done(), 500);
                    })
                    .catch(() => {
                        // Complete the animation of the  progress bar.
                        setTimeout(() => NProgress.done(), 500);
                    });
            },
            //------------------------------ Print -------------------------\\
            print() {
                var divContents = document.getElementById("print_income_list").innerHTML;
                var a = window.open("", "", "height=500, width=500");
                a.document.write(
                    '<link rel="stylesheet" href="/assets_setup/css/bootstrap.css" media="all"><html>'
                );
                a.document.write('  <img src="/images/logo_black.png" alt width="200" style="margin-bottom: 5px"\n' +
                    '                                     height="150">');
                a.document.write("<body >");
                a.document.write(divContents);
                a.document.write("</body></html>");
                a.document.close();
                a.print();
            },
            //-----------------------------Autoload function-------------------\\

        }, //end Methods


        created: function () {
            this.getData();
        }
    };
</script>
