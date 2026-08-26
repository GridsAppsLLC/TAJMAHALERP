<template>
    <!-- ============ Body content start ============= -->
    <div class="main-content">
        <b-row>
            <!-- ICON BG -->
            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_sales')" lg="3" md="6" sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/sales/list"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Full-Bag"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Sales') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.today_sales ? report_today.today_sales : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_purchases')" lg="3" md="6"
                sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/purchases/list"
                        style="display: flex;justify-content: space-between;width: 100%;">

                        <i class="i-Full-Cart"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Purchases') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.today_purchases ? report_today.today_purchases : 0), 2)}}
                            </p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_return_sales')" lg="3"
                md="6" sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/sale_return/list"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Right-4"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('SalesReturn') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.return_sales ? report_today.return_sales : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col  v-if="currentUserPermissions && currentUserPermissions.includes('home_card_return_purchases')" lg="3" md="6" sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/purchase_return/list"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Left-4"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('PurchasesReturn') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.purchases_return ? report_today.purchases_return : 0),
                                2)}}
                            </p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col  v-if="currentUserPermissions && currentUserPermissions.includes('home_card_expenses')" lg="3" md="6" sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/expenses/list"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Wallet-2"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Expenses') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.expenses ? report_today.expenses : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_takes')" lg="3" md="6" sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/takes/list"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Coins-3"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Takes') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.takes ? report_today.takes : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_revenue')" lg="3" md="6"
                sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/reports/profit_and_loss"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Coins"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Revenue') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.revenue ? report_today.revenue : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

            <b-col v-if="currentUserPermissions && currentUserPermissions.includes('home_card_profit')" lg="3" md="6"
                sm="12">
                <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
                    <router-link tag="a" class="nav-item-hold" to="/app/reports/profit_and_loss"
                        style="display: flex;justify-content: space-between;width: 100%;">
                        <i class="i-Money-Bag"></i>
                        <div class="content">
                            <p class="text-primary mt-2 mb-0">{{ $t('Profit') }}</p>
                            <p class="text-primary text-24 line-height-1 mb-2">{{ currentUser.currency }}
                                {{ formatNumber((report_today.profit ? report_today.profit : 0), 2)}}</p>
                        </div>
                    </router-link>
                </b-card>
            </b-col>

        </b-row>

        <b-row>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_today_sales_purchases')"
                lg="8" md="12" sm="12">
                <b-card class="mb-30" style="flex: 100%">
                    <h4 class="card-title m-0">{{ $t('This_Today_Sales_Purchases') }}</h4>
                    <div class="chart-wrapper">
                        <div v-once class="typo__p text-right" v-if="loading">
                            <div class="spinner sm spinner-primary mt-3"></div>
                        </div>
                        <v-chart v-if="!loading" :options="echartTodaySales" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>

            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_hot_selling_year')" lg="4"
                md="12" sm="12">
                <b-card class="mb-30" style="flex: 100%">
                    <h4 class="card-title mb-3">{{ $t('Top_Selling_Products') }}</h4>
                    <b-tabs active-nav-item-class="nav nav-tabs" content-class="mt-3">

                        <!-- Top_Selling_Products Table -->
                        <b-tab :title="$t('Year')">
                            <h4 class="card-title m-0">{{ $t('Top_Selling_Products') }} ({{ new Date().getFullYear() }})
                            </h4>
                            <div class="chart-wrapper">
                                <div v-once class="typo__p text-right" v-if="loading">
                                    <div class="spinner sm spinner-primary mt-3"></div>
                                </div>
                                <v-chart v-if="!loading" :options="echartProduct" :autoresize="true"></v-chart>
                            </div>
                        </b-tab>

                        <!-- $Top_Products_Month Table -->
                        <b-tab :title="$t('Month')">
                            <h4 class="card-title m-0">{{ $t('Month') }}</h4>
                            <div class="chart-wrapper">
                                <div v-once class="typo__p text-right" v-if="loading">
                                    <div class="spinner sm spinner-primary mt-3"></div>
                                </div>
                                <v-chart v-if="!loading" :options="echartProductMonth" :autoresize="true"></v-chart>
                            </div>
                        </b-tab>

                        <!-- $Top_Products_Week Table -->
                        <b-tab :title="$t('Week')">
                            <h4 class="card-title m-0">{{ $t('Week') }}</h4>
                            <div class="chart-wrapper">
                                <div v-once class="typo__p text-right" v-if="loading">
                                    <div class="spinner sm spinner-primary mt-3"></div>
                                </div>
                                <v-chart v-if="!loading" :options="echartProductWeek" :autoresize="true"></v-chart>
                            </div>
                        </b-tab>

                        <!-- $Top_Products_Today Table -->
                        <b-tab :title="$t('Today')">
                            <h4 class="card-title m-0">{{ $t('Today') }}</h4>
                            <div class="chart-wrapper">
                                <div v-once class="typo__p text-right" v-if="loading">
                                    <div class="spinner sm spinner-primary mt-3"></div>
                                </div>
                                <v-chart v-if="!loading" :options="echartProductToday" :autoresize="true"></v-chart>
                            </div>
                        </b-tab>

                    </b-tabs>

                </b-card>
            </b-col>


        </b-row>

        <b-row>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_week_sales_purchases')"
                lg="8" md="12" sm="12">
                <b-card class="mb-30" style="flex: 100%">
                    <h4 class="card-title m-0">{{ $t('This_Week_Sales_Purchases') }}</h4>
                    <div class="chart-wrapper">
                        <div v-once class="typo__p text-right" v-if="loading">
                            <div class="spinner sm spinner-primary mt-3"></div>
                        </div>
                        <v-chart v-if="!loading" :options="echartSales" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>

            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_hot_selling_month')" lg="4"
                md="12" sm="12">
                <div class="card mb-30" style="flex: 100%">
                    <h5 class="card-title custome-title border-bottom p-3 mb-2">{{ $t('Top_Selling_Products') }} ({{
                        CurrentMonth
                    }})
                    </h5>
                    <div class="card-body p-0">

                        <vue-good-table :columns="columns_products" :rtl="false" styleClass="order-table vgt-table"
                            row-style-class="text-left" :rows="products">
                            <template slot="table-row" slot-scope="props">
                                <div v-if="props.column.field == 'quantity'">
                                    <span>{{ formatNumber(props.row.quantity, 2) }} {{ props.row.unit_product }}</span>
                                </div>
                                <div v-else-if="props.column.field == 'total'">
                                    <span>{{ currentUser.currency }} {{ formatNumber(props.row.total, 2) }}</span>
                                </div>
                            </template>
                        </vue-good-table>
                    </div>
                </div>
            </b-col>

        </b-row>

        <b-row>
            <!-- Stock Alert -->
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_stock_alert')"
                class="col-md-8">
                <div class="card mb-30" style="flex: 100%">
                    <h5 class="card-title custome-title border-bottom p-3 mb-2">{{ $t('StockAlert') }}</h5>
                    <div class="card-body p-0">

                        <vue-good-table :rtl="false" :columns="columns_stock" styleClass="order-table vgt-table mb-3"
                            row-style-class="text-left" :rows="stock_alerts">
                            <template slot="table-row" slot-scope="props">
                                <div v-if="props.column.field == 'stock_alert'">
                                    <span class="badge badge-outline-danger">{{ props.row.stock_alert }}</span>
                                </div>
                            </template>
                        </vue-good-table>
                    </div>
                </div>
            </b-col>

            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_top_clients_month')" col
                lg="4" md="12" sm="12">
                <b-card class="mb-30" style="flex: 100%">
                    <h4 class="card-title m-0">{{ $t('TopCustomers') }} ({{ CurrentMonth }})</h4>
                    <div class="chart-wrapper">
                        <v-chart :options="echartCustomer" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>

        </b-row>

        <b-row>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                v-if="currentUserPermissions && currentUserPermissions.includes('home_card_payment_sender_recipient')"
                lg="6" md="12" sm="12">
                <b-card class="mb-30" style="flex: 100%">
                    <h4 class="card-title m-0">{{ $t('Payment_Sent_Received') }}</h4>
                    <div class="chart-wrapper">
                        <v-chart :options="echartPayment" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                   v-if="currentUserPermissions && currentUserPermissions.includes('home_card_revenue_paid_due')"
                   lg="6" md="12" sm="12" style="flex: 100%">
                <b-card class="mb-30">
                    <h4 class="card-title m-0">{{ $t('RevenuePaidDue') }}</h4>
                    <div class="chart-wrapper">
                        <v-chart :options="echartSalesWithPaidDueChart" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                   v-if="currentUserPermissions && currentUserPermissions.includes('home_card_daily_payment_status')"
                   lg="6" md="12" sm="12" style="flex: 100%">
                <b-card class="mb-30">
                    <h4 class="card-title m-0">{{ $t('DailyPaymentStatus') }}</h4>
                    <div class="chart-wrapper">
                        <v-chart :options="echartTopPaymentMethod" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>
            <b-col v-bind:class="{ 'd-flex align-items-stretch': !loading }"
                   v-if="currentUserPermissions && currentUserPermissions.includes('home_card_stock_categories')"
                   lg="6" md="12" sm="12" style="flex: 100%">
                <b-card class="mb-30">
                    <h4 class="card-title m-0">{{ $t('Stock_Categories') }}</h4>
                    <div class="chart-wrapper">
                        <v-chart :options="echartTopCategories" :autoresize="true"></v-chart>
                    </div>
                </b-card>
            </b-col>
        </b-row>

        <!-- Last Sales -->
        <b-row>
            <div v-if="currentUserPermissions && currentUserPermissions.includes('home_card_recent_sales')"
                class="col-md-12">
                <div class="card mb-30">
                    <h5 class="card-title custome-title border-bottom p-3 mb-2">{{ $t('Recent_Sales') }}</h5>
                    <div class="card-body p-0">

                        <vue-good-table v-if="!loading" :columns="columns_sales" :rtl="false"
                            styleClass="order-table vgt-table" row-style-class="text-left" :rows="sales">
                            <template slot="table-row" slot-scope="props">
                                <div v-if="props.column.field == 'statut'">
                                    <span v-if="props.row.statut == 'completed'" class="badge badge-outline-success">{{
                                        $t('complete')
                                    }}</span>
                                    <span v-else-if="props.row.statut == 'pending'" class="badge badge-outline-info">{{
                                        $t('Pending')
                                    }}</span>
                                    <span v-else class="badge badge-outline-warning">{{ $t('Ordered') }}</span>
                                </div>

                                <div v-else-if="props.column.field == 'payment_status'">
                                    <span v-if="props.row.payment_status == 'paid'"
                                        class="badge badge-outline-success">{{ $t('Paid') }}</span>
                                    <span v-else-if="props.row.payment_status == 'partial'"
                                        class="badge badge-outline-primary">{{ $t('partial') }}</span>
                                    <span v-else class="badge badge-outline-warning">{{ $t('Unpaid') }}</span>
                                </div>
                            </template>
                        </vue-good-table>
                    </div>
                </div>
            </div>
        </b-row>

        <!-- Last Purchases -->
        <b-row>
            <div v-if="currentUserPermissions && currentUserPermissions.includes('home_card_recent_purchases')"
                class="col-md-12">
                <div class="card mb-30">
                    <h5 class="card-title custome-title border-bottom p-3 mb-2">{{ $t('Recent_Purchases') }}</h5>
                    <div class="card-body p-0">

                        <vue-good-table v-if="!loading" :columns="columns_purchases" :rtl="false"
                            styleClass="order-table vgt-table" row-style-class="text-left" :rows="purchases">
                            <template slot="table-row" slot-scope="props">
                                <div v-if="props.column.field == 'statut'">
                                    <span v-if="props.row.statut == 'completed'" class="badge badge-outline-success">{{
                                        $t('complete')
                                    }}</span>
                                    <span v-else-if="props.row.statut == 'pending'" class="badge badge-outline-info">{{
                                        $t('Pending')
                                    }}</span>
                                    <span v-else class="badge badge-outline-warning">{{ $t('Ordered') }}</span>
                                </div>

                                <div v-else-if="props.column.field == 'payment_status'">
                                    <span v-if="props.row.payment_status == 'paid'"
                                        class="badge badge-outline-success">{{ $t('Paid') }}</span>
                                    <span v-else-if="props.row.payment_status == 'partial'"
                                        class="badge badge-outline-primary">{{ $t('partial') }}</span>
                                    <span v-else class="badge badge-outline-warning">{{ $t('Unpaid') }}</span>
                                </div>
                            </template>
                        </vue-good-table>
                    </div>
                </div>
            </div>
        </b-row>
    </div>
    <!-- ============ Body content End ============= -->
</template>
<script>
import { mapGetters } from "vuex";

import ECharts from "vue-echarts/components/ECharts.vue";

// import ECharts modules manually to reduce bundle size
import "echarts/lib/chart/scatter";
import "echarts/lib/chart/pie";
import "echarts/lib/chart/bar";
import "echarts/lib/chart/line";
import "echarts/lib/component/tooltip";
import "echarts/lib/component/legend";


export default {
    components: {
        "v-chart": ECharts
    },
    metaInfo: {
        // if no subcomponents specify a metaInfo.title, this title will be used
        title: "Dashboard"
    },
    data() {
        return {
            sales: [],
            purchases: [],
            stock_alerts: [],
            report_today: {
                revenue: 0,
                today_purchases: 0,
                return_sales: 0,
                purchases_return: 0,
                profit: 0,
                expenses: 0,
                takes: 0,
                stocks: 0,
            },
            products: [],
            CurrentMonth: "",
            loading: true,
            echartSales: {},
            echartTodaySales: {},
            echartProduct: {},
            echartProductMonth: {},
            echartProductWeek: {},
            echartProductToday: {},
            echartCustomer: {},
            echartTopCategories: {},
            echartTopPaymentMethod: {},
            echartSalesWithPaidDueChart: {},
            echartPayment: {}
        };
    },
    computed: {
        ...mapGetters(["currentUser", 'currentUserPermissions']),
        columns_sales() {
            return [
                {
                    label: this.$t("Reference"),
                    field: "Ref",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Customer"),
                    field: "client_name",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                // {
                //   label: this.$t("Status"),
                //   field: "statut",
                //   html: true,
                //   tdClass: "gull-border-none text-left",
                //   thClass: "text-left",
                //   sortable: false
                // },
                {
                    label: this.$t("Total"),
                    field: "GrandTotal",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Paid"),
                    field: "paid_amount",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Due"),
                    field: "due",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                // {
                //   label: this.$t("PaymentStatus"),
                //   field: "payment_status",
                //   html: true,
                //   sortable: false,
                //   tdClass: "text-left gull-border-none",
                //   thClass: "text-left"
                // }
            ];
        },
        columns_purchases() {
            return [
                {
                    label: this.$t("Date"),
                    field: "date",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Reference"),
                    field: "Ref",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Supplier"),
                    field: "provider_name",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                // {
                //   label: this.$t("Status"),
                //   field: "statut",
                //   html: true,
                //   tdClass: "gull-border-none text-left",
                //   thClass: "text-left",
                //   sortable: false
                // },
                {
                    label: this.$t("Total"),
                    field: "GrandTotal",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Paid"),
                    field: "paid_amount",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Due"),
                    field: "due",
                    type: "decimal",
                    tdClass: "gull-border-none text-left",
                    thClass: "text-left",
                    sortable: false
                },
                // {
                //   label: this.$t("PaymentStatus"),
                //   field: "payment_status",
                //   html: true,
                //   sortable: false,
                //   tdClass: "text-left gull-border-none",
                //   thClass: "text-left"
                // }
            ];
        },
        columns_stock() {
            return [
                {
                    label: this.$t("ProductCode"),
                    field: "code",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("ProductName"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("warehouse"),
                    field: "warehouse",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Quantity"),
                    field: "quantity",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("AlertQuantity"),
                    field: "stock_alert",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                }
            ];
        },
        columns_products() {
            return [
                {
                    label: this.$t("ProductName"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Quantity"),
                    field: "quantity",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                },
                {
                    label: this.$t("Total"),
                    field: "total",
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false
                }
            ];
        }
    },
    methods: {
        //---------------------------------- Report Dashboard With Echart
        report_with_echart() {
            axios
                .get(`chart/report_with_echart`)
                .then(response => {
                    const responseData = response.data;

                    this.report_today = response.data.report_dashboard.original.report;
                    this.stock_alerts =
                        response.data.report_dashboard.original.stock_alert;
                    this.products = response.data.report_dashboard.original.products;
                    this.sales = response.data.report_dashboard.original.last_sales;
                    this.purchases = response.data.report_dashboard.original.last_purchases;
                    var dark_heading = "#c2c6dc";


                    this.echartCustomer = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },

                        formatter: function (params) {
                            return `${params.name}: (${params.data.value} sales) (${params.percent
                                }%)`;
                        },

                        series: [
                            {
                                name: "Top Customers",
                                type: "pie",
                                radius: "50%",
                                center: "50%",

                                data: responseData.customers.original,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowColor: "rgba(0, 0, 0, 0.5)"
                                    }
                                }
                            }
                        ]
                    };
                    this.echartTopCategories = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            trigger: 'item',
                            show: true,
                        },
                        legend: {
                            top: '5%',
                            left: 'center'
                        },



                        series: [
                            {
                                name: this.$t('Stock_Categories'),
                                type: 'pie',
                                radius: ['40%', '70%'],
                                avoidLabelOverlap: false,
                                itemStyle: {
                                    borderRadius: 10,
                                    borderColor: '#fff',
                                    borderWidth: 2
                                },
                                label: {
                                    show: false,
                                    position: 'center'
                                },
                                emphasis: {
                                    label: {
                                        show: true,
                                        fontSize: 40,
                                        fontWeight: 'bold'
                                    }
                                },
                                labelLine: {
                                    show: false
                                },
                                data: responseData.Top_Categories.original,

                            }
                        ]
                    };
                    this.echartTopPaymentMethod = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            trigger: 'item',
                            show: true,
                        },
                        legend: {
                            top: '5%',
                            left: 'center'
                        },



                        series: [
                            {
                                name: this.$t('DailyPaymentStatus'),
                                type: 'pie',
                                radius: ['40%', '70%'],
                                avoidLabelOverlap: false,
                                itemStyle: {
                                    borderRadius: 10,
                                    borderColor: '#fff',
                                    borderWidth: 2
                                },
                                label: {
                                    show: false,
                                    position: 'center'
                                },
                                emphasis: {
                                    label: {
                                        show: true,
                                        fontSize: 40,
                                        fontWeight: 'bold'
                                    }
                                },
                                labelLine: {
                                    show: false
                                },
                                data: responseData.TopPaymentMethod.original,

                            }
                        ]
                    };
                    this.echartSalesWithPaidDueChart = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            trigger: 'item',
                            show: true,
                        },
                        legend: {
                            top: '5%',
                            left: 'center'
                        },



                        series: [
                            {
                                name: this.$t('RevenuePaidDue'),
                                type: 'pie',
                                radius: ['40%', '70%'],
                                avoidLabelOverlap: false,
                                itemStyle: {
                                    borderRadius: 10,
                                    borderColor: '#fff',
                                    borderWidth: 2
                                },
                                label: {
                                    show: false,
                                    position: 'center'
                                },
                                emphasis: {
                                    label: {
                                        show: true,
                                        fontSize: 40,
                                        fontWeight: 'bold'
                                    }
                                },
                                labelLine: {
                                    show: false
                                },
                                data: responseData.salesWithPaidDueChart.original,

                            }
                        ]
                    };

                    this.echartPayment = {
                        tooltip: {
                            trigger: "axis"
                        },
                        legend: {
                            data: ["Payment sent", "Payment received"]
                        },
                        grid: {
                            left: "3%",
                            right: "4%",
                            bottom: "3%",
                            containLabel: true
                        },
                        toolbox: {
                            feature: {
                                saveAsImage: {}
                            }
                        },
                        xAxis: {
                            type: "category",
                            boundaryGap: false,
                            data: responseData.payments.original.days
                        },
                        yAxis: {
                            type: "value"
                        },
                        series: [
                            {
                                name: "Payment sent",
                                type: "line",
                                data: responseData.payments.original.payment_sent
                            },
                            {
                                name: "Payment received",
                                type: "line",
                                data: responseData.payments.original.payment_received
                            }
                        ]
                    };
                    this.echartProduct = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },
                        formatter: function (params) {
                            return `${params.name}: (${params.percent}%)`;
                        },
                        series: [
                            {
                                name: "Top Selling Products",
                                type: "pie",
                                radius: "50%",
                                center: "50%",

                                data: responseData.product_report.original,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowColor: "rgba(0, 0, 0, 1)"
                                    }
                                }
                            }
                        ]
                    };
                    this.echartProductMonth = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },
                        formatter: function (params) {
                            return `${params.name}: (${params.percent}%)`;
                        },
                        series: [
                            {
                                name: "Top Selling Products Monthly",
                                type: "pie",
                                radius: "50%",
                                center: "50%",

                                data: responseData.Top_Products_Month.original,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowColor: "rgba(0, 0, 0, 1)"
                                    }
                                }
                            }
                        ]
                    };
                    this.echartProductWeek = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },
                        formatter: function (params) {
                            return `${params.name}: (${params.percent}%)`;
                        },
                        series: [
                            {
                                name: "Top Selling Products Week",
                                type: "pie",
                                radius: "50%",
                                center: "50%",

                                data: responseData.Top_Products_Week.original,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowColor: "rgba(0, 0, 0, 1)"
                                    }
                                }
                            }
                        ]
                    };
                    this.echartProductToday = {
                        color: ["#FFD700", "#FFB14E", "#FA8775", "#EA5F94", "#CD34B5", "#9D02D7", "#3b3a3e", "#96D800"].reverse(),
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },
                        formatter: function (params) {
                            return `${params.name}: (${params.percent}%)`;
                        },
                        series: [
                            {
                                name: "Top Selling Products Today",
                                type: "pie",
                                radius: "50%",
                                center: "50%",

                                data: responseData.Top_Products_Today.original,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowColor: "rgba(0, 0, 0, 1)"
                                    }
                                }
                            }
                        ]
                    };
                    this.echartSales = {
                        legend: {
                            borderRadius: 0,
                            orient: "horizontal",
                            x: "right",
                            data: ["Sales", "Purchases", "SalesReturn", "PurchasesReturn", "Revenue", "Profit"]
                        },
                        grid: {
                            left: "8px",
                            right: "8px",
                            bottom: "0",
                            containLabel: true
                        },
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },

                        xAxis: [
                            {
                                type: "category",
                                data: responseData.sales.original.days,
                                axisTick: {
                                    alignWithLabel: true
                                },
                                splitLine: {
                                    show: false
                                },
                                axisLabel: {
                                    color: dark_heading,
                                    interval: 0,
                                    rotate: 30
                                },
                                axisLine: {
                                    show: true,
                                    color: dark_heading,

                                    lineStyle: {
                                        color: dark_heading
                                    }
                                }
                            }
                        ],
                        yAxis: [
                            {
                                type: "value",

                                axisLabel: {
                                    color: dark_heading
                                    // formatter: "${value}"
                                },
                                axisLine: {
                                    show: false,
                                    color: dark_heading,

                                    lineStyle: {
                                        color: dark_heading
                                    }
                                },
                                min: 0,
                                splitLine: {
                                    show: true,
                                    interval: "auto"
                                }
                            }
                        ],

                        series: [
                            {
                                name: "Sales",
                                data: responseData.sales.original.data,
                                label: { show: false, color: "#3b3a3e" },
                                type: "bar",
                                color: "#96D800",//green
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgba(150, 216, 0, 1)"
                                    }
                                }
                            },
                            {
                                name: "Purchases",
                                data: responseData.purchases.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "bar",
                                barGap: 0,
                                color: "#9D02D7",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(157,2,215)"
                                    }
                                }
                            },
                            {
                                name: "SalesReturn",
                                data: responseData.return_sales.original.data,
                                label: { show: false, color: "#3b3a3e" },
                                type: "bar",
                                color: "#CD34B5",//green
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(205,52,181)"
                                    }
                                }
                            },
                            {
                                name: "PurchasesReturn",
                                data: responseData.purchases_return.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "bar",
                                barGap: 0,
                                color: "#ffb14c",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(255,177,76)"
                                    }
                                }
                            },
                             {
                                 name: "Revenue",
                                 data: responseData.revenue.original.data,

                                 label: { show: false, color: "#0168c1" },
                                 type: "bar",
                                 barGap: 0,
                                 color: "#EA5F94",
                               smooth: true,
                                 itemStyle: {
                                    emphasis: {
                                         shadowBlur: 10,
                                        shadowOffsetX: 0,
                                         shadowOffsetY: -2,
                                         shadowColor: "rgb(334,65,148)"
                                   }
                                 }
                             },
                             {
                                 name: "Profit",
                                 data: responseData.profit.original.data,

                                 label: { show: false, color: "#0168c1" },
                                 type: "bar",
                                 barGap: 0,
                                 color: "#3b3a3e",
                                 smooth: true,
                                 itemStyle: {
                                     emphasis: {
                                         shadowBlur: 10,
                                         shadowOffsetX: 0,
                                         shadowOffsetY: -2,
                                         shadowColor: "rgb(59,130,246)"
                                     }
                                 }
                             }
                        ]
                    };
                    this.echartTodaySales = {
                        legend: {
                            borderRadius: 0,
                            orient: "horizontal",
                            x: "right",
                            data: ["Sales", "Purchases", "SalesReturn", "PurchasesReturn", "Revenue", "Profit"]
                        },
                        grid: {
                            left: "8px",
                            right: "8px",
                            bottom: "0",
                            containLabel: true
                        },
                        tooltip: {
                            show: true,
                            backgroundColor: "rgba(0, 0, 0, .8)"
                        },

                        xAxis: [
                            {
                                type: "category",
                                data: responseData.sales_today.original.days,
                                axisTick: {
                                    alignWithLabel: true
                                },
                                splitLine: {
                                    show: false
                                },
                                axisLabel: {
                                    color: dark_heading,
                                    interval: 0,
                                    rotate: 30
                                },
                                axisLine: {
                                    show: true,
                                    color: dark_heading,

                                    lineStyle: {
                                        color: dark_heading
                                    }
                                }
                            }
                        ],
                        yAxis: [
                            {
                                type: "value",

                                axisLabel: {
                                    color: dark_heading
                                    // formatter: "${value}"
                                },
                                axisLine: {
                                    show: false,
                                    color: dark_heading,

                                    lineStyle: {
                                        color: dark_heading
                                    }
                                },
                                min: 0,
                                splitLine: {
                                    show: true,
                                    interval: "auto"
                                }
                            }
                        ],

                        series: [
                            {
                                name: "Sales",
                                data: responseData.sales_today.original.data,
                                label: { show: false, color: "#3b3a3e" },
                                type: "scatter",
                                color: "#96D800",//green
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgba(150, 216, 0, 1)"
                                    }
                                }
                            },
                            {
                                name: "Purchases",
                                data: responseData.purchases_today.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "scatter",
                                barGap: 0,
                                color: "#9D02D7",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(157,2,215)"
                                    }
                                }
                            },
                            {
                                name: "SalesReturn",
                                data: responseData.return_sales_today.original.data,
                                label: { show: false, color: "#3b3a3e" },
                                type: "scatter",
                                color: "#CD34B5",//green
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(205,52,181)"
                                    }
                                }
                            },
                            {
                                name: "PurchasesReturn",
                                data: responseData.purchases_return_today.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "scatter",
                                barGap: 0,
                                color: "#ffb14f",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(255,177,76)"
                                    }
                                }
                            }
                           /* {
                                name: "Revenue",
                                data: responseData.revenue_today.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "scatter",
                                barGap: 0,
                                color: "#EA5F94",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(234,95,148)"
                                    }
                                }
                            },

                            {
                                name: "Profit",
                                data: responseData.profit_today.original.data,

                                label: { show: false, color: "#0168c1" },
                                type: "scatter",
                                barGap: 0,
                                color: "#3b3a3e",
                                smooth: true,
                                itemStyle: {
                                    emphasis: {
                                        shadowBlur: 10,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: -2,
                                        shadowColor: "rgb(59,130,246)"
                                    }
                                }
                            },*/
                        ]
                    };
                    this.loading = false;
                    // setTimeout(function () { this.loading = false; }, 2000);
                })
                .catch(response => {
                });
        },

        //------------------------------Get Month -------------------------\\
        GetMonth() {
            var months = [
                "January",
                "February",
                "March",
                "April",
                "May",
                "June",
                "July",
                "August",
                "September",
                "October",
                "November",
                "December"
            ];
            var now = new Date();
            this.CurrentMonth = months[now.getMonth()];
        },

        //------------------------------Formetted Numbers -------------------------\\
        formatNumber(number, dec) {
            const value = (typeof number === "string"
                ? number
                : number.toString()
            ).split(".");
            if (dec <= 0) return value[0];
            let formated = value[1] || "";
            if (formated.length > dec)
                return `${value[0]}.${formated.substr(0, dec)}`;
            while (formated.length < dec) formated += "0";
            return `${value[0]}.${formated}`;
        }
    },
    async mounted() {
        await this.report_with_echart();
        this.GetMonth();
    }
};
</script>
