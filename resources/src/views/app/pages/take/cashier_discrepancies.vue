<template>
    <div class="main-content cashier-discrepancies-page">
        <breadcumb page="خلل كاشير" :folder="$t('Takes')"/>

        <b-card class="mb-3">
            <b-row>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box positive"><span>إجمالي الزيادات</span><strong>{{formatNumber(totals.total_overage)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box negative"><span>إجمالي النواقص</span><strong>{{formatNumber(totals.total_shortage)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box"><span>صافي خلل الكاش</span><strong>{{formatNumber(totals.net_total)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="text-right">
                    <b-button variant="outline-danger" @click="closeCycle">تصفير خلل الكاش</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <h5 class="mb-3">إضافة خلل كاشير</h5>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم موظف الكاشير">
                        <v-select
                            v-model="form.cashier_id"
                            :reduce="cashier => cashier.id"
                            :options="cashiers"
                            :get-option-label="cashierLabel"
                            placeholder="اختر كاشير"
                        />
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="form.cashier_id ? 'أو اسم يدوي (غير مطلوب)' : 'أو اسم يدوي'">
                        <b-form-input
                            v-model="form.cashier_name"
                            :disabled="!!form.cashier_id"
                            :placeholder="form.cashier_id ? 'تم اختيار موظف' : ''"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="تاريخ الخلل">
                        <b-form-input type="date" v-model="form.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الوردية">
                        <b-form-select v-model="form.shift" :options="shiftOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="1" md="6" sm="12">
                    <b-form-group label="النوع">
                        <b-form-select v-model="form.type" :options="typeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="المبلغ">
                        <b-form-input type="number" min="0.01" v-model.number="form.amount"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم تسكيرة الكاش">
                        <b-form-input v-model="form.cash_closing_ref"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="7" md="12" sm="12">
                    <b-form-group label="ملاحظات / تفاصيل">
                        <b-form-input v-model="form.notes"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="12" sm="12">
                    <b-button block variant="primary" :disabled="saving" @click="save">حفظ الخلل</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الكاشير">
                        <b-form-input v-model="filter.cashier"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="من تاريخ">
                        <b-form-input type="date" v-model="filter.date_from"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="إلى تاريخ">
                        <b-form-input type="date" v-model="filter.date_to"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الشهر">
                        <b-form-input type="month" v-model="filter.month"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="النوع">
                        <b-form-select v-model="filter.type" :options="filterTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="load">بحث</b-button>
                </b-col>
            </b-row>

            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>الكاشير</th>
                        <th>الوردية</th>
                        <th>النوع</th>
                        <th>المبلغ</th>
                        <th>الرصيد بعد الحركة</th>
                        <th>تسكيرة الكاش</th>
                        <th>الملاحظات</th>
                        <th>سجلها</th>
                        <th>الإجراءات</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!entries.length">
                        <td colspan="10" class="text-center text-muted">لا توجد حركات</td>
                    </tr>
                    <tr v-for="entry in entries" :key="entry.id">
                        <td>{{entry.date}}</td>
                        <td>{{entry.cashier_name}}</td>
                        <td>{{entry.shift || '-'}}</td>
                        <td><span :class="'badge badge-' + typeVariant(entry.type)">{{typeLabel(entry.type)}}</span></td>
                        <td>{{formatNumber(entry.signed_amount)}}</td>
                        <td>{{formatNumber(entry.balance_after)}}</td>
                        <td>{{entry.cash_closing_ref || '-'}}</td>
                        <td>{{entry.notes || entry.reversal_reason || '-'}}</td>
                        <td>{{entry.created_by_name || '-'}}</td>
                        <td>
                            <b-button v-if="entry.type !== 'reversal' && !entry.reversal_of_id" size="sm" variant="outline-danger" @click="reverseEntry(entry)">عكس</b-button>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>

        <b-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">أرشيف خلل الكاشير</h5>
                <b-button size="sm" variant="primary" @click="closeCycle">أرشفة الدورة الحالية</b-button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>الدورة</th>
                        <th>البداية</th>
                        <th>النهاية</th>
                        <th>الزيادات</th>
                        <th>النواقص</th>
                        <th>الصافي</th>
                        <th>أغلقها</th>
                        <th>ملاحظات الجرد</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!archive.length">
                        <td colspan="8" class="text-center text-muted">لا يوجد أرشيف</td>
                    </tr>
                    <tr v-for="cycle in archive" :key="cycle.id">
                        <td>{{cycle.Ref}}</td>
                        <td>{{cycle.started_at}}</td>
                        <td>{{cycle.closed_at}}</td>
                        <td>{{formatNumber(cycle.total_overage)}}</td>
                        <td>{{formatNumber(cycle.total_shortage)}}</td>
                        <td>{{formatNumber(cycle.net_total)}}</td>
                        <td>{{cycle.closed_by_name || '-'}}</td>
                        <td>{{cycle.closing_notes || '-'}}</td>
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
    metaInfo: { title: "Cashier Discrepancies" },
    data() {
        return {
            saving: false,
            cashiers: [],
            entries: [],
            archive: [],
            totals: { total_overage: 0, total_shortage: 0, net_total: 0 },
            form: {
                cashier_id: "",
                cashier_name: "",
                date: new Date().toISOString().slice(0, 10),
                shift: "",
                type: "shortage",
                amount: "",
                cash_closing_ref: "",
                notes: ""
            },
            filter: {
                cashier: "",
                date_from: "",
                date_to: "",
                month: "",
                type: ""
            },
            typeOptions: [
                { value: "shortage", text: "نقص" },
                { value: "overage", text: "زيادة" }
            ],
            shiftOptions: [
                { value: "", text: "اختر الوردية" },
                { value: "صباحي", text: "صباحي" },
                { value: "ظهر", text: "ظهر" },
                { value: "مسائي", text: "مسائي" },
                { value: "كامل", text: "كامل" },
                { value: "اخرى", text: "اخرى" }
            ],
            filterTypeOptions: [
                { value: "", text: "الكل" },
                { value: "shortage", text: "نقص" },
                { value: "overage", text: "زيادة" },
                { value: "reversal", text: "عكس" }
            ]
        };
    },
    watch: {
        "form.cashier_id"(value) {
            if (value) {
                this.form.cashier_name = "";
            }
        }
    },
    methods: {
        load() {
            const params = new URLSearchParams(this.filter);
            NProgress.start();
            axios.get("cashier-discrepancies?" + params.toString()).then(response => {
                this.entries = response.data.entries || [];
                this.cashiers = response.data.cashiers || [];
                this.totals = response.data.totals || this.totals;
            }).catch(error => this.handleError(error))
                .finally(() => NProgress.done());
            this.loadArchive();
        },
        loadArchive() {
            axios.get("cashier-discrepancies/archive").then(response => {
                this.archive = response.data.cycles || [];
            }).catch(error => this.handleError(error));
        },
        save() {
            const cashierId = this.cashierIdValue(this.form.cashier_id);
            if (!cashierId && !String(this.form.cashier_name || "").trim()) {
                this.toast("اختر الكاشير أو أدخل الاسم", "warning");
                return;
            }
            const payload = Object.assign({}, this.form, {
                cashier_id: cashierId,
                cashier_name: cashierId ? "" : String(this.form.cashier_name || "").trim()
            });
            this.saving = true;
            axios.post("cashier-discrepancies", payload).then(() => {
                this.form.amount = "";
                this.form.notes = "";
                this.toast("تم حفظ خلل الكاشير بنجاح", "success");
                this.load();
            }).catch(error => this.handleError(error))
                .finally(() => {
                    this.saving = false;
                });
        },
        reverseEntry(entry) {
            const reason = prompt("سبب عكس الحركة");
            if (!reason) {
                return;
            }
            axios.post("cashier-discrepancies/" + entry.id + "/reverse", { reversal_reason: reason })
                .then(() => {
                    this.toast("تم عكس الحركة بنجاح", "success");
                    this.load();
                })
                .catch(error => this.handleError(error));
        },
        closeCycle() {
            if (!confirm("هل أنت متأكد من إغلاق دورة خلل الكاش الحالية وبدء دورة جديدة برصيد صفر؟")) {
                return;
            }
            const password = prompt("أدخل كلمة سر تصفير خلل الكاش");
            if (!password) {
                return;
            }
            const notes = prompt("ملاحظات الجرد / سبب التصفير") || "";
            axios.post("cashier-discrepancies/close-cycle", { closing_notes: notes, password: password })
                .then(() => {
                    this.toast("تم تصفير خلل الكاش وفتح دورة جديدة", "success");
                    this.load();
                })
                .catch(error => this.handleError(error));
        },
        cashierLabel(cashier) {
            return [cashier.username, cashier.firstname, cashier.lastname].filter(Boolean).join(" - ");
        },
        cashierIdValue(value) {
            return value && typeof value === "object" ? value.id : value;
        },
        typeLabel(type) {
            return { overage: "زيادة", shortage: "نقص", reversal: "عكس" }[type] || type;
        },
        typeVariant(type) {
            return { overage: "success", shortage: "danger", reversal: "warning" }[type] || "secondary";
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        toast(message, variant) {
            if (this.$bvToast) {
                this.$bvToast.toast(message, { variant: variant || "info" });
            }
        },
        handleError(error) {
            const response = error && error.response ? error.response : {};
            const data = response.data || {};
            let message = data.message || "لم تكتمل العملية، يرجى التحقق من البيانات";

            if (data.errors) {
                const firstKey = Object.keys(data.errors)[0];
                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                    message = data.errors[firstKey][0];
                }
            }

            if (response.status === 403) {
                message = "لا توجد صلاحية لإدارة خلل الكاشير";
            }

            this.toast(message, "danger");
        }
    },
    created() {
        this.load();
    }
};
</script>

<style scoped>
.cashier-discrepancies-page .total-box {
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px 12px;
    background: #fff;
    margin-bottom: 8px;
}

.cashier-discrepancies-page .total-box span {
    display: block;
    color: #70657b;
    margin-bottom: 4px;
}

.cashier-discrepancies-page .total-box strong {
    display: block;
    font-size: 20px;
}

.cashier-discrepancies-page .total-box.positive strong {
    color: #15803d;
}

.cashier-discrepancies-page .total-box.negative strong {
    color: #b91c1c;
}
</style>
