<template>
    <div class="main-content customer-points-page">
        <breadcumb page="نقاط الزبائن" :folder="$t('Customers')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <div v-else>
            <b-row class="mb-3">
                <b-col lg="3" md="6" sm="12" class="mb-3">
                    <div class="reward-card">
                        <span>النقاط الحالية</span>
                        <strong>{{report.outstanding_points || 0}}</strong>
                    </div>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="mb-3">
                    <div class="reward-card">
                        <span>النقاط المصدرة</span>
                        <strong>{{report.issued_points || 0}}</strong>
                    </div>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="mb-3">
                    <div class="reward-card">
                        <span>النقاط المستخدمة</span>
                        <strong>{{report.redeemed_points || 0}}</strong>
                    </div>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="mb-3">
                    <div class="reward-card">
                        <span>قيمة الالتزام</span>
                        <strong>{{report.liability_value || 0}} شيكل</strong>
                    </div>
                </b-col>
            </b-row>

            <b-card class="mb-3">
                <b-row class="align-items-end">
                    <b-col lg="6" md="8" sm="12">
                        <b-form-group label="بحث برقم الجوال أو الاسم أو رقم البطاقة">
                            <b-form-input
                                v-model="search"
                                @input="queueSearchClients"
                                @keyup.enter="searchClients"
                                placeholder="اكتب رقم الجوال، الاسم، أو رقم البطاقة"
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="4" sm="12">
                        <b-button variant="primary" block @click="searchClients">
                            <i class="i-Search-People"></i>
                            بحث
                        </b-button>
                    </b-col>
                </b-row>
            </b-card>

            <b-row>
                <b-col lg="5" md="12" class="mb-3">
                    <b-card title="الزبائن">
                        <div class="table-responsive reward-table">
                            <table class="table table-hover table-sm">
                                <thead>
                                <tr>
                                    <th>الزبونة</th>
                                    <th>الجوال</th>
                                    <th>البطاقة</th>
                                    <th>النقاط</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-if="!clients.length">
                                    <td colspan="4" class="text-center">لا يوجد نتائج</td>
                                </tr>
                                <tr
                                    v-for="customer in clients"
                                    :key="customer.id"
                                    class="customer-row"
                                    :class="{active: selectedClient && selectedClient.id === customer.id}"
                                    @click="loadProfile(customer)"
                                >
                                    <td>{{customer.name}}</td>
                                    <td>{{customer.phone}}</td>
                                    <td>{{customer.code}}</td>
                                    <td><strong>{{customer.reward_points || 0}}</strong></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </b-card>
                </b-col>

                <b-col lg="7" md="12" class="mb-3">
                    <b-card>
                        <div v-if="profileLoading" class="spinner spinner-primary mr-3"></div>
                        <div v-else-if="!selectedClient">
                            <p class="text-muted mb-0">اختار زبونة من الجدول عشان تشوف كل العمليات.</p>
                        </div>
                        <div v-else>
                            <div class="profile-head mb-3">
                                <div>
                                    <h4 class="mb-1">{{rewardProfile.client.name}}</h4>
                                    <div class="text-muted">{{rewardProfile.client.phone}} | بطاقة {{rewardProfile.client.code}}</div>
                                </div>
                                <div class="profile-points">
                                    <span>الرصيد</span>
                                    <strong>{{rewardProfile.client.reward_points || 0}}</strong>
                                    <small>{{rewardProfile.points_value || 0}} شيكل</small>
                                </div>
                            </div>

                            <b-row class="mb-3">
                                <b-col md="4" sm="12" class="mb-2">
                                    <div class="mini-stat">
                                        <span>مكتسبة</span>
                                        <strong>{{rewardProfile.client.reward_points_earned || 0}}</strong>
                                    </div>
                                </b-col>
                                <b-col md="4" sm="12" class="mb-2">
                                    <div class="mini-stat">
                                        <span>مستخدمة</span>
                                        <strong>{{rewardProfile.client.reward_points_redeemed || 0}}</strong>
                                    </div>
                                </b-col>
                                <b-col md="4" sm="12" class="mb-2">
                                    <div class="mini-stat">
                                        <span>الحالة</span>
                                        <strong>{{rewardProfile.client.reward_status == 'blocked' ? 'موقوف' : 'فعال'}}</strong>
                                    </div>
                                </b-col>
                            </b-row>

                            <h5 class="mb-2">عمليات النقاط</h5>
                            <div class="table-responsive reward-table mb-3">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>النوع</th>
                                        <th>النقاط</th>
                                        <th>الرصيد بعد العملية</th>
                                        <th>المرجع</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr v-if="!rewardProfile.transactions.length">
                                        <td colspan="5" class="text-center">لا يوجد عمليات نقاط</td>
                                    </tr>
                                    <tr v-for="transaction in rewardProfile.transactions" :key="transaction.id">
                                        <td>{{formatDate(transaction.created_at)}}</td>
                                        <td>{{rewardTypeLabel(transaction.type)}}</td>
                                        <td :class="transaction.points >= 0 ? 'text-success' : 'text-danger'">
                                            {{transaction.points}}
                                        </td>
                                        <td>{{transaction.balance_after}}</td>
                                        <td>{{transaction.sale ? transaction.sale.Ref : (transaction.sale_return ? transaction.sale_return.Ref : '-')}}</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h5 class="mb-2">آخر مشتريات</h5>
                            <div class="table-responsive reward-table">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>الفاتورة</th>
                                        <th>المبلغ</th>
                                        <th>حالة الدفع</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr v-if="!rewardProfile.last_sales.length">
                                        <td colspan="4" class="text-center">لا يوجد مشتريات</td>
                                    </tr>
                                    <tr v-for="sale in rewardProfile.last_sales" :key="sale.id">
                                        <td>{{formatDate(sale.date)}}</td>
                                        <td>{{sale.Ref}}</td>
                                        <td>{{sale.GrandTotal}}</td>
                                        <td>{{sale.payment_statut}}</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="mb-0">سجل التبديلات</h5>
                                <b-form-select
                                    v-model="exchangePeriod"
                                    :options="exchangePeriods"
                                    size="sm"
                                    class="exchange-period"
                                    @change="loadExchangeProfile"
                                ></b-form-select>
                            </div>
                            <b-row class="mb-3">
                                <b-col md="3" sm="6" class="mb-2">
                                    <div class="mini-stat">
                                        <span>عدد الشراء</span>
                                        <strong>{{exchangeProfile.stats.sales_count || 0}}</strong>
                                    </div>
                                </b-col>
                                <b-col md="3" sm="6" class="mb-2">
                                    <div class="mini-stat">
                                        <span>عدد التبديل</span>
                                        <strong>{{exchangeProfile.stats.exchange_count || 0}}</strong>
                                    </div>
                                </b-col>
                                <b-col md="3" sm="6" class="mb-2">
                                    <div class="mini-stat">
                                        <span>قطع مبدلة</span>
                                        <strong>{{exchangeProfile.stats.exchange_items || 0}}</strong>
                                    </div>
                                </b-col>
                                <b-col md="3" sm="6" class="mb-2">
                                    <div class="mini-stat">
                                        <span>نسبة القيمة</span>
                                        <strong>{{exchangeProfile.stats.value_ratio || 0}}%</strong>
                                    </div>
                                </b-col>
                            </b-row>
                            <div class="exchange-alert mb-3" :class="exchangeClass(exchangeProfile.stats.classification)">
                                {{exchangeLabel(exchangeProfile.stats.classification)}}
                                <span v-if="exchangeProfile.stats.last_exchange_ref">
                                    - آخر تبديل: {{exchangeProfile.stats.last_exchange_ref}}
                                </span>
                            </div>
                            <div class="table-responsive reward-table">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>فاتورة التبديل</th>
                                        <th>عدد القطع</th>
                                        <th>القيمة</th>
                                        <th>الكاشير</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr v-if="!exchangeProfile.timeline.length">
                                        <td colspan="5" class="text-center">لا يوجد تبديلات</td>
                                    </tr>
                                    <tr v-for="exchange in exchangeProfile.timeline" :key="exchange.id">
                                        <td>{{formatDate(exchange.date)}}</td>
                                        <td>{{exchange.Ref}}</td>
                                        <td>{{exchange.items_count}}</td>
                                        <td>{{exchange.GrandTotal}}</td>
                                        <td>{{exchange.cashier || '-'}}</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </b-card>
                </b-col>
            </b-row>
        </div>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Customer Points"
    },
    data() {
        return {
            isLoading: true,
            profileLoading: false,
            search: "",
            searchTimeout: null,
            clients: [],
            selectedClient: null,
            report: {},
            rewardProfile: {
                client: {},
                points_value: 0,
                transactions: [],
                last_sales: []
            },
            exchangePeriod: "all",
            exchangePeriods: [
                { value: "month", text: "آخر شهر" },
                { value: "3months", text: "آخر 3 أشهر" },
                { value: "6months", text: "آخر 6 أشهر" },
                { value: "year", text: "آخر سنة" },
                { value: "all", text: "كل الفترة" }
            ],
            exchangeProfile: {
                stats: {},
                timeline: []
            }
        };
    },
    methods: {
        loadReport() {
            return axios.get("clients/rewards/report").then(response => {
                this.report = response.data;
                this.clients = response.data.top_clients || [];
            });
        },
        searchClients() {
            NProgress.start();
            axios
                .get("clients/rewards/search?search=" + encodeURIComponent(this.search))
                .then(response => {
                    this.clients = response.data;
                    this.selectedClient = null;
                })
                .finally(() => {
                    NProgress.done();
                });
        },
        queueSearchClients() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.searchClients();
            }, 250);
        },
        loadProfile(client) {
            this.selectedClient = client;
            this.profileLoading = true;
            NProgress.start();
            axios
                .get("clients/" + client.id + "/rewards")
                .then(response => {
                    this.rewardProfile = response.data;
                    this.loadExchangeProfile();
                })
                .finally(() => {
                    this.profileLoading = false;
                    NProgress.done();
                });
        },
        formatDate(date) {
            if (!date) {
                return "-";
            }
            return String(date).substring(0, 10);
        },
        rewardTypeLabel(type) {
            const labels = {
                earn: "اكتساب",
                redeem: "استخدام",
                return_deduct: "خصم مرتجع",
                manual_add: "إضافة يدوية",
                manual_deduct: "خصم يدوي",
                expire: "انتهاء صلاحية"
            };
            return labels[type] || type;
        },
        loadExchangeProfile() {
            if (!this.selectedClient) {
                return;
            }
            axios
                .get("clients/" + this.selectedClient.id + "/exchanges?period=" + this.exchangePeriod)
                .then(response => {
                    this.exchangeProfile = response.data;
                });
        },
        exchangeLabel(type) {
            const labels = {
                normal: "تصنيف الزبون: طبيعي",
                medium: "تصنيف الزبون: متوسط التبديل",
                high: "تنبيه: تبديلات مرتفعة",
                critical: "تنبيه إداري: تبديلات متكررة جداً"
            };
            return labels[type] || "تصنيف الزبون: طبيعي";
        },
        exchangeClass(type) {
            return {
                normal: "exchange-normal",
                medium: "exchange-medium",
                high: "exchange-high",
                critical: "exchange-critical"
            }[type] || "exchange-normal";
        }
    },
    created() {
        NProgress.start();
        this.loadReport()
            .finally(() => {
                this.isLoading = false;
                NProgress.done();
            });
    }
};
</script>

<style scoped>
.customer-points-page .reward-card,
.customer-points-page .mini-stat {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 14px 16px;
}

.customer-points-page .reward-card span,
.customer-points-page .mini-stat span,
.customer-points-page .profile-points span {
    display: block;
    color: #70657b;
    margin-bottom: 6px;
}

.customer-points-page .reward-card strong {
    display: block;
    font-size: 24px;
    line-height: 1.2;
}

.customer-points-page .mini-stat strong {
    display: block;
    font-size: 18px;
}

.customer-points-page .reward-table {
    max-height: 360px;
    overflow: auto;
}

.customer-points-page .customer-row {
    cursor: pointer;
}

.customer-points-page .customer-row.active,
.customer-points-page .customer-row:hover {
    background: #f3f4f6;
}

.customer-points-page .profile-head {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    align-items: flex-start;
}

.customer-points-page .profile-points {
    min-width: 120px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px 12px;
    text-align: center;
}

.customer-points-page .profile-points strong {
    display: block;
    font-size: 24px;
    line-height: 1.2;
}

.customer-points-page .profile-points small {
    color: #70657b;
}

.customer-points-page .exchange-period {
    max-width: 170px;
}

.customer-points-page .exchange-alert {
    border-radius: 6px;
    padding: 10px 12px;
    border: 1px solid #e5e7eb;
}

.customer-points-page .exchange-normal {
    background: #f8fafc;
}

.customer-points-page .exchange-medium {
    background: #fff7ed;
    border-color: #fdba74;
}

.customer-points-page .exchange-high,
.customer-points-page .exchange-critical {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #991b1b;
}
</style>
