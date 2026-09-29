<template>
    <div class="main-content employee-purchases-page">
        <breadcumb page="مشتريات الموظفات" :folder="$t('Sales')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <div v-else>
            <b-card class="mb-3">
                <b-row class="align-items-end">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group label="اسم الموظفة">
                            <b-form-input v-model="account.employee_name" list="employee-purchase-employees"></b-form-input>
                            <datalist id="employee-purchase-employees">
                                <option v-for="employee in employees" :key="employee.employee_name + employee.employee_code" :value="employee.employee_name"></option>
                            </datalist>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group label="الرقم الوظيفي">
                            <b-form-input v-model="account.employee_code"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group label="الشهر">
                            <b-form-input type="month" v-model="account.month"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group label="المخزن">
                            <v-select
                                v-model="account.warehouse_id"
                                :reduce="warehouse => warehouse.id"
                                :options="warehouses"
                                label="name"
                                placeholder="اختر المخزن"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="12" sm="12">
                        <b-button block variant="primary" :disabled="saving" @click="openAccount">فتح حساب جديد</b-button>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group label="عرض حساب موجود">
                            <v-select
                                v-model="selectedAccountId"
                                :reduce="account => account.id"
                                :options="accounts"
                                :get-option-label="account => account.Ref + ' - ' + account.employee_name"
                                placeholder="اختر الحساب"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="12" sm="12">
                        <b-button block variant="outline-primary" :disabled="!selectedAccountId" @click="loadAccount(selectedAccountId)">عرض الحساب</b-button>
                    </b-col>
                </b-row>
            </b-card>

            <b-card v-if="selectedAccount" class="mb-3">
                <div class="account-head mb-3">
                    <div>
                        <h5 class="mb-1">{{selectedAccount.employee_name}} - {{selectedAccount.Ref}}</h5>
                        <div class="text-muted">{{selectedAccount.month}} | {{selectedAccount.warehouse_name || '-'}}</div>
                    </div>
                    <div>
                        <span :class="selectedAccount.status === 'open' ? 'badge badge-success' : 'badge badge-secondary'">
                            {{selectedAccount.status === 'open' ? 'مفتوح' : 'معتمد'}}
                        </span>
                    </div>
                </div>

                <b-row class="mb-3">
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>عدد القطع</span><strong>{{piecesCount}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>قبل الخصم</span><strong>{{formatNumber(selectedAccount.subtotal)}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>الخصم</span><strong>{{formatNumber(selectedAccount.discount_total)}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>المستحق</span><strong>{{formatNumber(selectedAccount.GrandTotal)}}</strong></div>
                    </b-col>
                </b-row>

                <b-row v-if="selectedAccount.status === 'open'" class="align-items-end mb-3">
                    <b-col lg="5" md="8" sm="12">
                        <b-form-group label="بحث قطعة">
                            <b-input-group>
                                <b-form-input v-model="productSearch" @keyup.enter="searchProducts" placeholder="كود أو باركود أو اسم القطعة"></b-form-input>
                                <b-input-group-append>
                                    <b-button variant="outline-primary" @click="searchProducts">بحث</b-button>
                                </b-input-group-append>
                            </b-input-group>
                        </b-form-group>
                    </b-col>
                </b-row>

                <div v-if="products.length && selectedAccount.status === 'open'" class="table-responsive mb-3">
                    <table class="table table-sm table-hover">
                        <thead>
                        <tr>
                            <th>القطعة</th>
                            <th>الكود</th>
                            <th>المتاح</th>
                            <th>السعر</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="product in products" :key="product.id + '-' + product.product_variant_id">
                            <td>{{product.name}}</td>
                            <td>{{product.code}}</td>
                            <td>{{formatNumber(product.qte_sale)}}</td>
                            <td>{{formatNumber(product.Net_price)}}</td>
                            <td><b-button size="sm" variant="success" @click="addProduct(product)">إضافة</b-button></td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                        <tr>
                            <th>الكود</th>
                            <th>الصنف</th>
                            <th>اللون</th>
                            <th>المقاس</th>
                            <th>الكمية</th>
                            <th>السعر</th>
                            <th>الخصم</th>
                            <th>الإجمالي</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-if="!selectedAccount.details.length">
                            <td colspan="10" class="text-center text-muted">لا توجد قطع على هذا الحساب</td>
                        </tr>
                        <tr v-for="detail in selectedAccount.details" :key="detail.id">
                            <td>{{detail.code}}</td>
                            <td>{{detail.name}}</td>
                            <td><b-form-input size="sm" v-model="detail.color" :disabled="!canEdit(detail)"></b-form-input></td>
                            <td><b-form-input size="sm" v-model="detail.size" :disabled="!canEdit(detail)"></b-form-input></td>
                            <td><b-form-input size="sm" type="number" min="0.01" v-model.number="detail.quantity" :disabled="!canEdit(detail)"></b-form-input></td>
                            <td><b-form-input size="sm" type="number" min="0" v-model.number="detail.price" :disabled="!canEdit(detail)"></b-form-input></td>
                            <td><b-form-input size="sm" type="number" min="0" v-model.number="detail.discount" :disabled="!canEdit(detail)"></b-form-input></td>
                            <td>{{formatNumber(detail.total)}}</td>
                            <td><span :class="'badge badge-' + detailVariant(detail.status)">{{detailLabel(detail.status)}}</span></td>
                            <td class="actions">
                                <b-button v-if="canEdit(detail)" size="sm" variant="outline-primary" @click="updateDetail(detail)">حفظ</b-button>
                                <b-button v-if="canEdit(detail)" size="sm" variant="outline-warning" @click="returnDetail(detail)">إرجاع</b-button>
                                <b-button v-if="canEdit(detail)" size="sm" variant="outline-danger" @click="removeDetail(detail)">حذف</b-button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <b-row class="align-items-end mt-3">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group label="المبلغ المقتطع من الراتب">
                            <b-form-input type="number" min="0" v-model.number="salary_deducted_amount"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-button variant="outline-primary" :disabled="savingDeduction" @click="saveSalaryDeduction">
                            {{ savingDeduction ? "جار الحفظ..." : "حفظ الاقتطاع" }}
                        </b-button>
                        <div v-if="salaryDeductionMessage" :class="'mt-2 text-' + salaryDeductionVariant">
                            {{ salaryDeductionMessage }}
                        </div>
                    </b-col>
                    <b-col lg="6" md="12" sm="12" class="text-right action-bar">
                        <b-button v-if="selectedAccount.status === 'approved'" variant="warning" @click="reopenAccount">تعديل الحساب</b-button>
                        <b-button v-if="selectedAccount.status === 'open'" variant="success" @click="approveAccount">اعتماد فاتورة الموظفة</b-button>
                        <b-button variant="outline-secondary" @click="printEmployeeInvoice(selectedAccount)">طباعة</b-button>
                    </b-col>
                </b-row>
            </b-card>

            <b-card>
                <b-row v-if="reportTotals" class="mb-3">
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>الحسابات</span><strong>{{reportTotals.accounts}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>المفتوحة</span><strong>{{reportTotals.open}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>المعتمدة</span><strong>{{reportTotals.approved}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>الإجمالي</span><strong>{{formatNumber(reportTotals.GrandTotal)}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>المقتطع</span><strong>{{formatNumber(reportTotals.salary_deducted_amount)}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>المتبقي</span><strong>{{formatNumber(reportTotals.salary_remaining_amount)}}</strong></div>
                    </b-col>
                </b-row>

                <b-row class="align-items-end mb-3">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group label="بحث">
                            <b-form-input
                                v-model="filter.search"
                                @input="debouncedLoadAccounts"
                                @keyup.enter="loadAccounts"
                                placeholder="رقم الحساب أو اسم الموظفة أو الرقم الوظيفي"
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group label="الشهر">
                            <b-form-input type="month" v-model="filter.month"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group label="الحالة">
                            <b-form-select v-model="filter.status" :options="statusOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-button block variant="primary" @click="loadAccounts">بحث</b-button>
                    </b-col>
                </b-row>

                <vue-good-table
                    mode="remote"
                    :columns="columns"
                    :rows="accounts"
                    :totalRows="totalRows"
                    :pagination-options="{ enabled: true, mode: 'records', nextLabel: 'next', prevLabel: 'prev' }"
                    :styleClass="'order-table vgt-table'"
                    @on-page-change="onPageChange"
                    @on-per-page-change="onPerPageChange"
                    @on-sort-change="onSortChange"
                >
                    <template slot="table-row" slot-scope="props">
                        <span v-if="props.column.field === 'status'">
                            <span :class="props.row.status === 'open' ? 'badge badge-success' : 'badge badge-secondary'">
                                {{props.row.status === 'open' ? 'مفتوح' : 'معتمد'}}
                            </span>
                        </span>
                        <span v-else-if="props.column.field === 'actions'">
                            <b-dropdown size="sm" variant="outline-primary" text="إجراءات" right>
                                <b-dropdown-item @click="loadAccount(props.row.id)">عرض</b-dropdown-item>
                                <b-dropdown-item @click="printEmployeeInvoice(props.row)">طباعة</b-dropdown-item>
                            </b-dropdown>
                        </span>
                    </template>
                </vue-good-table>
            </b-card>
        </div>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: { title: "Employee Purchases" },
    data() {
        const currentMonth = new Date().toISOString().slice(0, 7);
        return {
            isLoading: true,
            saving: false,
            warehouses: [],
            employees: [],
            products: [],
            accounts: [],
            selectedAccount: null,
            selectedAccountId: null,
            reportTotals: null,
            salary_deducted_amount: 0,
            savingDeduction: false,
            salaryDeductionMessage: "",
            salaryDeductionVariant: "muted",
            productSearch: "",
            searchTimer: null,
            totalRows: 0,
            limit: 10,
            account: {
                employee_name: "",
                employee_code: "",
                month: currentMonth,
                warehouse_id: "",
                notes: ""
            },
            filter: {
                search: "",
                month: currentMonth,
                status: ""
            },
            serverParams: {
                page: 1,
                sort: { field: "id", type: "desc" }
            },
            statusOptions: [
                { value: "", text: "الكل" },
                { value: "open", text: "مفتوح" },
                { value: "approved", text: "معتمد" }
            ]
        };
    },
    computed: {
        columns() {
            return [
                { label: "رقم الحساب", field: "Ref" },
                { label: "الموظفة", field: "employee_name" },
                { label: "الرقم الوظيفي", field: "employee_code" },
                { label: "الشهر", field: "month" },
                { label: "المخزن", field: "warehouse_name" },
                { label: "الإجمالي", field: "GrandTotal", type: "decimal" },
                { label: "المقتطع", field: "salary_deducted_amount", type: "decimal" },
                { label: "المتبقي", field: "salary_remaining_amount", type: "decimal" },
                { label: "الحالة", field: "status" },
                { label: "الإجراءات", field: "actions", sortable: false }
            ];
        },
        piecesCount() {
            if (!this.selectedAccount || !this.selectedAccount.details) {
                return 0;
            }
            return this.selectedAccount.details
                .filter(detail => detail.status === "held")
                .reduce((sum, detail) => sum + Number(detail.quantity || 0), 0);
        }
    },
    methods: {
        loadElements() {
            return axios.get("employee-purchases/elements").then(response => {
                this.warehouses = response.data.warehouses || [];
                this.employees = response.data.employees || [];
                if (this.warehouses.length && !this.account.warehouse_id) {
                    this.account.warehouse_id = this.warehouses[0].id;
                }
            });
        },
        loadAccounts() {
            const params = new URLSearchParams({
                page: this.serverParams.page,
                limit: this.limit,
                SortField: this.serverParams.sort.field,
                SortType: this.serverParams.sort.type,
                search: this.filter.search || "",
                month: this.filter.month || "",
                status: this.filter.status || ""
            });
            NProgress.start();
            return axios.get("employee-purchases?" + params.toString()).then(response => {
                this.accounts = response.data.accounts || [];
                this.totalRows = response.data.totalRows || 0;
                if (this.selectedAccount && !this.accounts.some(account => account.id === this.selectedAccount.id)) {
                    this.selectedAccountId = null;
                }
                return this.canReport() ? this.loadReport() : null;
            }).finally(() => NProgress.done());
        },
        debouncedLoadAccounts() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => {
                this.serverParams.page = 1;
                this.loadAccounts();
            }, 350);
        },
        loadReport() {
            return axios.get("report/employee-purchases?month=" + encodeURIComponent(this.filter.month || ""))
                .then(response => {
                    this.reportTotals = response.data.totals || null;
                });
            },
        openAccount() {
            if (!this.account.employee_name || !this.account.warehouse_id) {
                this.toast("أدخل اسم الموظفة واختر المخزن", "warning");
                return;
            }
            this.saving = true;
            NProgress.start();
            axios.post("employee-purchases", this.account).then(response => {
                return this.loadAccount(response.data.id);
            }).then(() => this.loadAccounts()).finally(() => {
                this.saving = false;
                NProgress.done();
            });
        },
        loadAccount(id) {
            NProgress.start();
            return axios.get("employee-purchases/" + id).then(response => {
                this.selectedAccount = response.data;
                this.selectedAccountId = this.selectedAccount.id;
                this.salary_deducted_amount = this.defaultSalaryDeduction(this.selectedAccount);
                this.products = [];
            }).finally(() => NProgress.done());
        },
        searchProducts() {
            if (!this.selectedAccount || !this.productSearch) {
                return;
            }
            NProgress.start();
            axios.get("GetProductsByParametre?warehouse_id=" + this.selectedAccount.warehouse_id + "&stock=1&query=" + encodeURIComponent(this.productSearch))
                .then(response => {
                    this.products = response.data.products || [];
                    const search = this.productSearch.trim().toLowerCase();
                    const exactProduct = this.products.find(product => String(product.code || "").toLowerCase() === search);
                    if (exactProduct || this.products.length === 1) {
                        this.addProduct(exactProduct || this.products[0]);
                        this.productSearch = "";
                        this.products = [];
                    }
                }).finally(() => NProgress.done());
        },
        addProduct(product) {
            const payload = {
                product_id: product.id,
                product_variant_id: product.product_variant_id,
                sale_unit_id: product.unitSale_id || product.sale_unit_id,
                quantity: 1,
                price: Number(product.Net_price || 0),
                discount: Number(product.Net_price || 0) * 0.10
            };
            axios.post("employee-purchases/" + this.selectedAccount.id + "/details", payload)
                .then(() => this.loadAccount(this.selectedAccount.id));
        },
        updateDetail(detail) {
            axios.put("employee-purchases/" + this.selectedAccount.id + "/details/" + detail.id, detail)
                .then(() => this.loadAccount(this.selectedAccount.id));
        },
        returnDetail(detail) {
            if (confirm("تأكيد إرجاع القطعة؟")) {
                axios.post("employee-purchases/" + this.selectedAccount.id + "/details/" + detail.id + "/return")
                    .then(() => this.loadAccount(this.selectedAccount.id));
            }
        },
        removeDetail(detail) {
            if (confirm("تأكيد حذف القطعة من حساب الموظفة؟")) {
                axios.post("employee-purchases/" + this.selectedAccount.id + "/details/" + detail.id + "/remove")
                    .then(() => this.loadAccount(this.selectedAccount.id));
            }
        },
        reopenAccount() {
            if (!confirm("سيتم فتح الحساب للتعديل وإلغاء فاتورة البيع السابقة. بعد التعديل يجب اعتماد الحساب من جديد. هل أنت متأكد؟")) {
                return;
            }
            axios.post("employee-purchases/" + this.selectedAccount.id + "/reopen")
                .then(() => this.loadAccount(this.selectedAccount.id))
                .then(() => this.loadAccounts());
        },
        approveAccount() {
            if (!confirm("هل أنت متأكد من اعتماد حساب الموظفة لهذا الشهر؟ بعد الاعتماد لن يكون من الممكن تعديل الفاتورة إلا بصلاحية إدارية خاصة.")) {
                return;
            }
            axios.post("employee-purchases/" + this.selectedAccount.id + "/approve", {
                salary_deducted_amount: this.salary_deducted_amount
            })
                .then(() => this.loadAccount(this.selectedAccount.id))
                .then(() => this.loadAccounts());
        },
        saveSalaryDeduction() {
            this.savingDeduction = true;
            this.salaryDeductionMessage = "";
            this.salaryDeductionVariant = "muted";
            NProgress.start();
            axios.post("employee-purchases/" + this.selectedAccount.id + "/salary-deduction", {
                salary_deducted_amount: this.salary_deducted_amount
            }).then(response => {
                this.selectedAccount = response.data;
                this.selectedAccountId = this.selectedAccount.id;
                this.salary_deducted_amount = Number(this.selectedAccount.salary_deducted_amount || 0);
                this.salaryDeductionMessage = "تم حفظ الاقتطاع";
                this.salaryDeductionVariant = "success";
                this.toast("تم حفظ الاقتطاع", "success");
            }).then(() => this.loadAccounts()).catch(error => {
                const message = error.response && error.response.data && error.response.data.message
                    ? error.response.data.message
                    : "تعذر حفظ الاقتطاع";
                this.salaryDeductionMessage = message;
                this.salaryDeductionVariant = "danger";
                this.toast(message, "danger");
            }).finally(() => {
                this.savingDeduction = false;
                NProgress.done();
            });
        },
        printEmployeeInvoice(account) {
            if (!account || !account.id) {
                return;
            }

            const printAccount = account.details ? Promise.resolve(account) : axios.get("employee-purchases/" + account.id).then(response => response.data);
            printAccount.then(invoiceAccount => {
                const details = (invoiceAccount.details || []).filter(detail => detail.status === "held");
                const rows = details.map(detail => `
                    <tr>
                        <td>${this.escapeHtml(detail.name || "")}</td>
                        <td>${this.escapeHtml(detail.code || "")}</td>
                        <td>${this.formatNumber(detail.quantity)}</td>
                        <td>${this.formatNumber(detail.price)}</td>
                        <td>${this.formatNumber(detail.discount)}</td>
                        <td>${this.formatNumber(detail.total)}</td>
                    </tr>
                `).join("");

                const divContents = `
                    <div class="employee-print-invoice">
                        <div class="print-header">
                            <img src="/images/logo_black.png" alt="">
                            <h2>فاتورة مشتريات موظفة</h2>
                            <p>0529007337 / 0597979072</p>
                            <p>www.tajmahal.ps</p>
                        </div>
                        <table class="meta-table">
                            <tr>
                                <td><span>رقم الفاتورة</span><strong>${this.escapeHtml(invoiceAccount.Ref || "")}</strong></td>
                                <td><span>الموظفة</span><strong>${this.escapeHtml(invoiceAccount.employee_name || "")}</strong></td>
                            </tr>
                            <tr>
                                <td><span>الرقم الوظيفي</span><strong>${this.escapeHtml(invoiceAccount.employee_code || "-")}</strong></td>
                                <td><span>الشهر</span><strong>${this.escapeHtml(invoiceAccount.month || "-")}</strong></td>
                            </tr>
                            <tr>
                                <td><span>المخزن</span><strong>${this.escapeHtml(invoiceAccount.warehouse_name || "-")}</strong></td>
                                <td><span>الحالة</span><strong>${invoiceAccount.status === "approved" ? "معتمدة" : "مفتوحة"}</strong></td>
                            </tr>
                        </table>
                        <table class="items-table">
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
                            <tbody>${rows || `<tr><td colspan="6">لا توجد قطع</td></tr>`}</tbody>
                        </table>
                        <table class="summary-table">
                            <tr><th>قبل الخصم</th><td>${this.formatNumber(invoiceAccount.subtotal)}</td></tr>
                            <tr><th>خصم الموظفة</th><td>${this.formatNumber(invoiceAccount.discount_total)}</td></tr>
                            <tr><th>الإجمالي</th><td>${this.formatNumber(invoiceAccount.GrandTotal)}</td></tr>
                            <tr><th>المقتطع من الراتب</th><td>${this.formatNumber(invoiceAccount.salary_deducted_amount)}</td></tr>
                            <tr><th>المتبقي</th><td>${this.formatNumber(invoiceAccount.salary_remaining_amount)}</td></tr>
                        </table>
                        <div class="print-footer">شكراً لكم</div>
                    </div>
                `;

                const printWindow = window.open("", "_blank", "height=500,width=500");
                if (!printWindow) {
                    alert("Please allow popups for this website.");
                    return;
                }

                printWindow.document.open();
                printWindow.document.write(`
                    <html dir="rtl">
                    <head>
                        <meta charset="UTF-8">
                        <style>
                            @page { size: 80mm auto; margin: 2mm; }
                            html, body { width: 80mm; min-height: 0; margin: 0; padding: 0; direction: rtl; }
                            body { font-family: Arial, Tahoma, sans-serif; color: #111; }
                            * { box-sizing: border-box; }
                            .employee-print-invoice { width: 72mm; margin: 0 auto; direction: rtl; }
                            .print-header { text-align: center; border-bottom: 1px solid #111; padding-bottom: 4px; margin-bottom: 5px; }
                            .print-header img { width: 38mm; height: 24mm; object-fit: contain; display: block; margin: 0 auto 1mm; }
                            .print-header h2 { font-size: 15px; margin: 0 0 2px; line-height: 1.25; }
                            .print-header p { font-size: 10px; margin: 1px 0; line-height: 1.2; }
                            table { width: 100%; border-collapse: collapse; page-break-inside: avoid; break-inside: avoid; }
                            .meta-table { margin: 5px 0; }
                            .items-table,
                            .summary-table { margin-top: 5px; }
                            td, th { border: 1px solid #111; padding: 3px 2px; text-align: center; font-size: 9px; line-height: 1.25; vertical-align: middle; }
                            th { background: #eee; font-weight: bold; }
                            td span { display: block; color: #666; font-size: 8px; text-align: right; line-height: 1.15; }
                            td strong { display: block; font-size: 10px; margin-top: 1px; text-align: right; line-height: 1.2; }
                            .summary-table th { text-align: right; width: 70%; }
                            .summary-table td { width: 30%; font-weight: bold; }
                            .print-footer { text-align: center; margin-top: 5px; border-top: 1px dashed #111; padding-top: 4px; font-size: 10px; }
                            @media print {
                                html, body { width: 80mm; height: auto; overflow: visible; }
                                .employee-print-invoice { page-break-after: avoid; }
                            }
                        </style>
                    </head>
                    <body>${divContents}</body>
                    </html>
                `);
                printWindow.document.close();
                printWindow.onload = function () {
                    printWindow.focus();
                    printWindow.print();
                    printWindow.close();
                };
            });
        },
        escapeHtml(value) {
            return String(value)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        },
        onPageChange({ currentPage }) {
            this.serverParams.page = currentPage;
            this.loadAccounts();
        },
        onPerPageChange({ currentPerPage }) {
            this.limit = currentPerPage;
            this.serverParams.page = 1;
            this.loadAccounts();
        },
        onSortChange(params) {
            this.serverParams.sort = {
                field: params[0].field,
                type: params[0].type
            };
            this.loadAccounts();
        },
        canEdit(detail) {
            return this.selectedAccount.status === "open" && detail.status === "held";
        },
        detailLabel(status) {
            return { held: "معلقة", returned: "مرجعة", removed: "محذوفة" }[status] || status;
        },
        detailVariant(status) {
            return { held: "primary", returned: "warning", removed: "danger" }[status] || "secondary";
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        defaultSalaryDeduction(account) {
            const savedDeduction = Number(account.salary_deducted_amount || 0);
            return savedDeduction > 0 ? savedDeduction : Number(account.GrandTotal || 0);
        },
        canReport() {
            const permissions = this.$store.getters.currentUserPermissions || [];
            return permissions.includes("employee_purchases_report");
        },
        toast(message, variant) {
            const toaster = this.$root && this.$root.$bvToast ? this.$root.$bvToast : this.$bvToast;
            if (toaster) {
                toaster.toast(message, {
                    title: variant === "success" ? "نجاح" : "تنبيه",
                    variant: variant || "info",
                    solid: true
                });
            }
        }
    },
    created() {
        Promise.all([this.loadElements(), this.loadAccounts()]).finally(() => {
            this.isLoading = false;
        });
    }
};
</script>

<style scoped>
.employee-purchases-page .account-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.employee-purchases-page .total-box {
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px 12px;
    background: #fff;
}

.employee-purchases-page .total-box span {
    display: block;
    color: #70657b;
    margin-bottom: 4px;
}

.employee-purchases-page .total-box strong {
    display: block;
    font-size: 20px;
}

.employee-purchases-page .report-box {
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 8px 10px;
    background: #f8fafc;
    margin-bottom: 8px;
}

.employee-purchases-page .report-box span {
    display: block;
    color: #70657b;
}

.employee-purchases-page .report-box strong {
    display: block;
    font-size: 17px;
}

.employee-purchases-page .actions,
.employee-purchases-page .action-bar {
    white-space: nowrap;
}

.employee-purchases-page .actions .btn,
.employee-purchases-page .action-bar .btn {
    margin-left: 4px;
}

.employee-purchases-page .form-control:disabled,
.employee-purchases-page .form-control[readonly] {
    background-color: #fff;
    color: #111827;
    opacity: 1;
}
</style>
