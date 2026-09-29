<template>
    <div class="main-content cash-additions-page">
        <breadcumb page="حركات كاش" :folder="$t('Takes')"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="نوع الحركة">
                        <b-form-radio-group v-model="form.type" :options="movementTypeOptions" buttons button-variant="cash-movement" @change="onTypeChange"></b-form-radio-group>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الفاتورة">
                        <b-input-group>
                            <b-form-input v-model="form.sale_ref" @keyup.enter="lookupSale"></b-form-input>
                            <b-input-group-append>
                                <b-button variant="outline-primary" @click="lookupSale">تحقق</b-button>
                            </b-input-group-append>
                        </b-input-group>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="form.type === 'deduction' ? 'المبلغ المخصوم' : 'المبلغ المستلم'">
                        <b-form-input type="number" min="0" v-model.number="form.amount"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الطلبية">
                        <b-form-input v-model="form.order_number"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="form.type === 'deduction' ? 'سبب التنقيص' : 'سبب الزيادة'">
                        <b-form-select v-model="form.reason" :options="reasonOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="موظف التوصيل">
                        <b-form-input v-model="form.delivery_employee"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-form-group label="ملاحظات">
                        <b-form-textarea rows="2" v-model="form.notes"></b-form-textarea>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <div v-if="saleInfo.sale" class="sale-info mb-2" :class="{collected: saleInfo.collected}">
                        <div><strong>{{saleInfo.sale.Ref}}</strong> - {{saleInfo.sale.client_name}}</div>
                        <div>قيمة الفاتورة: {{saleInfo.sale.GrandTotal}} | أنشأها: {{saleInfo.sale.created_by || '-'}}</div>
                        <div v-if="saleInfo.collected">تم تحصيلها مسبقاً: {{saleInfo.cash_addition.Ref}} - {{saleInfo.cash_addition.amount}} شيكل</div>
                    </div>
                    <b-button variant="primary" :disabled="saving || saleInfo.collected" @click="save">
                        {{form.type === 'deduction' ? 'حفظ تنقيص كاش' : 'حفظ زيادة كاش'}}
                    </b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                <h5 class="mb-2">إدارة أسباب الكاش</h5>
                <b-button size="sm" variant="outline-primary" @click="resetReasonForm">سبب جديد</b-button>
            </div>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="نوع السبب">
                        <b-form-select v-model="reasonForm.type" :options="movementTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="6" md="6" sm="12">
                    <b-form-group label="اسم السبب">
                        <b-form-input v-model="reasonForm.name"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="12" sm="12">
                    <b-button block variant="primary" @click="saveReason">{{reasonForm.id ? 'تعديل السبب' : 'إضافة سبب'}}</b-button>
                </b-col>
            </b-row>
            <div class="reason-list">
                <div v-for="reason in reasons" :key="reason.id" class="reason-item">
                    <span class="badge" :class="reason.type === 'deduction' ? 'badge-danger' : 'badge-success'">{{reason.type === 'deduction' ? 'تنقيص' : 'زيادة'}}</span>
                    <span>{{reason.name}}</span>
                    <div>
                        <b-button size="sm" variant="outline-secondary" @click="editReason(reason)">تعديل</b-button>
                        <b-button size="sm" variant="outline-danger" @click="deleteReason(reason)">حذف</b-button>
                    </div>
                </div>
            </div>
        </b-card>

        <b-card>
            <vue-good-table
                mode="remote"
                :columns="columns"
                :rows="cash_additions"
                :totalRows="totalRows"
                :search-options="{ enabled: true, placeholder: $t('Search_this_table') }"
                :pagination-options="{ enabled: true, mode: 'records', nextLabel: 'next', prevLabel: 'prev' }"
                :styleClass="'order-table vgt-table'"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
            >
                <template slot="table-row" slot-scope="props">
                    <span v-if="props.column.field == 'type'">
                        <span :class="props.row.type == 'deduction' ? 'badge badge-danger' : 'badge badge-success'">{{props.row.type == 'deduction' ? 'تنقيص' : 'زيادة'}}</span>
                    </span>
                    <span v-else-if="props.column.field == 'signed_amount'" :class="props.row.type == 'deduction' ? 'text-danger' : 'text-success'">
                        {{props.row.type == 'deduction' ? '-' : '+'}}{{formatNumber(props.row.amount)}}
                    </span>
                    <span v-else-if="props.column.field == 'status'">
                        <span :class="props.row.status == 'active' ? 'badge badge-success' : 'badge badge-danger'">{{props.row.status == 'active' ? 'فعال' : 'ملغي'}}</span>
                    </span>
                    <span v-else-if="props.column.field == 'actions'">
                        <b-button v-if="props.row.status == 'active'" size="sm" variant="outline-danger" @click="cancelCashAddition(props.row)">إلغاء</b-button>
                    </span>
                </template>
            </vue-good-table>
            <div class="mt-3 font-weight-bold">صافي حركات الكاش: {{formatNumber(total_amount)}} شيكل</div>
        </b-card>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Cash Movements"
    },
    data() {
        return {
            saving: false,
            form: this.emptyForm(),
            movementTypeOptions: [
                { value: "addition", text: "زيادة" },
                { value: "deduction", text: "تنقيص" }
            ],
            reasons: [],
            reasonForm: { id: null, name: "", type: "addition" },
            saleInfo: {},
            cash_additions: [],
            totalRows: 0,
            total_amount: 0,
            limit: 10,
            search: "",
            serverParams: {
                page: 1,
                sort: { field: "id", type: "desc" }
            }
        };
    },
    computed: {
        reasonOptions() {
            const placeholder = this.form.type === "deduction" ? "اختر سبب التنقيص" : "اختر سبب الزيادة";
            return [{ value: "", text: placeholder }].concat(
                this.reasons.filter(reason => reason.type === this.form.type).map(reason => ({ value: reason.name, text: reason.name }))
            );
        },
        columns() {
            return [
                { label: "رقم الحركة", field: "Ref" },
                { label: "التاريخ", field: "date" },
                { label: "النوع", field: "type" },
                { label: "الكاشير", field: "cashier_name" },
                { label: "المبلغ", field: "signed_amount", type: "decimal" },
                { label: "الفاتورة", field: "sale_ref" },
                { label: "رقم الطلبية", field: "order_number" },
                { label: "السبب", field: "reason" },
                { label: "موظف التوصيل", field: "delivery_employee" },
                { label: "الحالة", field: "status" },
                { label: "الإجراءات", field: "actions", sortable: false }
            ];
        }
    },
    methods: {
        emptyForm() {
            return { type: "addition", sale_ref: "", amount: "", order_number: "", reason: "", delivery_employee: "", notes: "" };
        },
        onTypeChange() {
            this.form.reason = "";
        },
        lookupSale() {
            if (!this.form.sale_ref) return;
            NProgress.start();
            axios.get("cash-additions/lookup-sale?sale_ref=" + encodeURIComponent(this.form.sale_ref))
                .then(response => {
                    this.saleInfo = response.data || {};
                    if (!this.saleInfo.sale) {
                        this.showToast("warning", "رقم الفاتورة غير موجود");
                    } else if (!this.form.amount) {
                        this.form.amount = Number(this.saleInfo.sale.GrandTotal || 0);
                    }
                })
                .catch(error => this.showError(error))
                .finally(() => NProgress.done());
        },
        save() {
            if (!this.form.amount) {
                this.showToast("warning", "الرجاء إدخال المبلغ");
                return;
            }
            if (!this.form.reason) {
                this.showToast("warning", "الرجاء اختيار سبب الحركة");
                return;
            }
            this.saving = true;
            NProgress.start();
            axios.post("cash-additions", this.form)
                .then(() => {
                    this.showToast("success", "تم حفظ حركة الكاش بنجاح");
                    this.form = this.emptyForm();
                    this.saleInfo = {};
                    this.loadCashAdditions();
                })
                .catch(error => this.showError(error))
                .finally(() => {
                    this.saving = false;
                    NProgress.done();
                });
        },
        cancelCashAddition(row) {
            const reason = prompt("سبب إلغاء حركة الكاش");
            if (!reason) return;
            axios.post("cash-additions/" + row.id + "/cancel", { cancel_reason: reason }).then(() => this.loadCashAdditions());
        },
        loadReasons() {
            axios.get("cash-movement-reasons").then(response => {
                this.reasons = response.data.reasons || [];
            });
        },
        saveReason() {
            if (!this.reasonForm.name) {
                this.showToast("warning", "الرجاء إدخال اسم السبب");
                return;
            }
            const payload = { name: this.reasonForm.name, type: this.reasonForm.type };
            const request = this.reasonForm.id
                ? axios.put("cash-movement-reasons/" + this.reasonForm.id, payload)
                : axios.post("cash-movement-reasons", payload);

            request.then(() => {
                this.showToast("success", "تم حفظ السبب");
                this.resetReasonForm();
                this.loadReasons();
            }).catch(error => this.showError(error));
        },
        editReason(reason) {
            this.reasonForm = { id: reason.id, name: reason.name, type: reason.type };
        },
        deleteReason(reason) {
            if (!confirm("حذف السبب؟")) return;
            axios.delete("cash-movement-reasons/" + reason.id).then(() => {
                if (this.form.reason === reason.name) this.form.reason = "";
                this.loadReasons();
            });
        },
        resetReasonForm() {
            this.reasonForm = { id: null, name: "", type: "addition" };
        },
        loadCashAdditions() {
            const params = new URLSearchParams({
                page: this.serverParams.page,
                limit: this.limit,
                SortField: this.serverParams.sort.field,
                SortType: this.serverParams.sort.type,
                search: this.search
            });
            axios.get("cash-additions?" + params.toString()).then(response => {
                this.cash_additions = response.data.cash_additions || [];
                this.totalRows = response.data.totalRows || 0;
                this.total_amount = response.data.total_amount || 0;
            });
        },
        onPageChange({ currentPage }) {
            this.serverParams.page = currentPage;
            this.loadCashAdditions();
        },
        onPerPageChange({ currentPerPage }) {
            this.limit = currentPerPage;
            this.serverParams.page = 1;
            this.loadCashAdditions();
        },
        onSortChange(params) {
            this.serverParams.sort = { field: params[0].field, type: params[0].type };
            this.loadCashAdditions();
        },
        onSearch(value) {
            this.search = value.searchTerm;
            this.loadCashAdditions();
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        showToast(variant, message) {
            if (this.$root && this.$root.$bvToast) {
                this.$root.$bvToast.toast(message, { title: variant == "success" ? "نجاح" : "تنبيه", variant, solid: true });
            } else if (this.$bvToast) {
                this.$bvToast.toast(message, { variant });
            }
        },
        showError(error) {
            const response = error && error.response ? error.response : {};
            const data = response.data || {};
            let message = data.message || "لم يتم الحفظ، يرجى التحقق من البيانات";

            if (data.errors) {
                const firstKey = Object.keys(data.errors)[0];
                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                    message = data.errors[firstKey][0];
                }
            }

            if (response.status === 403) message = "لا توجد صلاحية لتنفيذ العملية";
            this.showToast("danger", message);
        }
    },
    created() {
        this.loadReasons();
        this.loadCashAdditions();
    }
};
</script>

<style scoped>
.cash-additions-page .sale-info {
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 10px 12px;
    background: #f8fafc;
}

.cash-additions-page .sale-info.collected {
    border-color: #fca5a5;
    background: #fef2f2;
    color: #991b1b;
}

.cash-additions-page /deep/ .btn-cash-movement {
    background: #000;
    border-color: #000;
    color: #fff;
    min-width: 92px;
    font-weight: 700;
}

.cash-additions-page /deep/ .btn-cash-movement:hover,
.cash-additions-page /deep/ .btn-cash-movement:focus {
    background: #1f1f1f;
    border-color: #d4af37;
    color: #f7d45c;
}

.cash-additions-page /deep/ .btn-cash-movement.active,
.cash-additions-page /deep/ .btn-cash-movement:not(:disabled):not(.disabled).active {
    background: #f7d45c;
    border-color: #d4af37;
    color: #000;
    box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
}

.cash-additions-page .reason-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 8px;
}

.cash-additions-page .reason-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 8px 10px;
}
</style>
