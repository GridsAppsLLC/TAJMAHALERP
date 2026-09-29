<template>
    <div class="main-content customer-exchanges-report">
        <breadcumb page="الزبائن الأكثر تبديلًا" :folder="$t('Reports')"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="الفترة">
                        <b-form-select v-model="period" :options="periods"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="ترتيب حسب">
                        <b-form-select v-model="sort_by" :options="sortOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-button variant="primary" block @click="loadReport">عرض التقرير</b-button>
                </b-col>
            </b-row>
        </b-card>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <b-card v-else>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                    <tr>
                        <th>اسم الزبون</th>
                        <th>الهاتف</th>
                        <th>عدد الشراء</th>
                        <th>عدد التبديل</th>
                        <th>قطع مبدلة</th>
                        <th>قيمة المشتريات</th>
                        <th>قيمة التبديلات</th>
                        <th>نسبة التبديل</th>
                        <th>التصنيف</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!customers.length">
                        <td colspan="9" class="text-center text-muted">لا يوجد بيانات</td>
                    </tr>
                    <tr v-for="customer in customers" :key="customer.client_id">
                        <td>{{customer.name}}</td>
                        <td>{{customer.phone}}</td>
                        <td>{{customer.sales_count}}</td>
                        <td>{{customer.exchange_count}}</td>
                        <td>{{customer.exchange_items}}</td>
                        <td>{{formatNumber(customer.sales_value)}}</td>
                        <td>{{formatNumber(customer.exchange_value)}}</td>
                        <td>{{customer.value_ratio}}%</td>
                        <td>{{classificationLabel(customer.classification)}}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Customer Exchanges Report"
    },
    data() {
        return {
            isLoading: false,
            customers: [],
            period: "6months",
            sort_by: "exchange_count",
            periods: [
                { value: "month", text: "آخر شهر" },
                { value: "3months", text: "آخر 3 أشهر" },
                { value: "6months", text: "آخر 6 أشهر" },
                { value: "year", text: "آخر سنة" },
                { value: "all", text: "كل الفترة" }
            ],
            sortOptions: [
                { value: "exchange_count", text: "عدد عمليات التبديل" },
                { value: "exchange_items", text: "عدد القطع المبدلة" },
                { value: "exchange_value", text: "قيمة التبديلات" },
                { value: "value_ratio", text: "نسبة التبديل" }
            ]
        };
    },
    methods: {
        loadReport() {
            this.isLoading = true;
            NProgress.start();
            axios
                .get("report/customer_exchanges?period=" + this.period + "&sort_by=" + this.sort_by)
                .then(response => {
                    this.customers = response.data.customers || [];
                })
                .finally(() => {
                    this.isLoading = false;
                    NProgress.done();
                });
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        classificationLabel(type) {
            const labels = {
                normal: "طبيعي",
                medium: "متوسط التبديل",
                high: "مرتفع التبديل",
                critical: "تنبيه إداري"
            };
            return labels[type] || "طبيعي";
        }
    },
    created() {
        this.loadReport();
    }
};
</script>
