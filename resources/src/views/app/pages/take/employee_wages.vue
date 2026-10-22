<template>
    <div class="main-content employee-wages-page">
        <breadcumb page="أجور العمال والموظفين" :folder="$t('Takes')"/>

        <b-card class="mb-3 no-print">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="بحث عن عامل">
                        <v-select
                            v-model="searchEmployee"
                            class="employee-search-select"
                            :options="searchOptions"
                            :get-option-label="searchOptionLabel"
                            placeholder="اكتب اسم الموظف أو الحساب"
                            @search="onEmployeeSearch"
                            @input="selectSearchOption"
                            @keydown.enter.native="loadAccounts"
                        />
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="loadAccounts">بحث</b-button>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-button block variant="success" @click="showAccountForm = !showAccountForm">إنشاء حساب عامل</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card v-if="showAccountForm" class="mb-3 no-print">
            <h5 class="mb-3">ملف عامل / موظف</h5>
            <b-row class="align-items-end">
                <b-col v-if="false" lg="3" md="6" sm="12">
                    <b-form-group label="اختيار موظف">
                        <v-select v-model="accountForm.employee_id" :reduce="employee => employee.id" :options="employees" :get-option-label="employeeLabel" placeholder="اختر موظف"/>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="accountForm.employee_id ? 'أو اسم يدوي (غير مطلوب)' : 'أو اسم يدوي'">
                        <b-form-input
                            v-model="accountForm.employee_name"
                            :disabled="!!accountForm.employee_id"
                            :placeholder="accountForm.employee_id ? 'تم اختيار موظف' : 'اكتب اسم عامل جديد'"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="نوع الحساب">
                        <b-form-select v-model="accountForm.account_type" :options="accountTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="النسبة الافتراضية">
                        <b-form-input type="number" min="0" v-model.number="accountForm.default_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الأجرة الافتراضية">
                        <b-form-input type="number" min="0" v-model.number="accountForm.default_wage"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="10" md="12" sm="12">
                    <b-form-group label="ملاحظات">
                        <b-form-input v-model="accountForm.notes"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="12" sm="12">
                    <b-button block variant="primary" :disabled="savingAccount" @click="saveAccount">حفظ الملف</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-row>
            <b-col lg="4" md="12" class="no-print">
                <b-card>
                    <h5 class="mb-3">حسابات العمال</h5>
                    <div class="table-responsive account-list">
                        <table class="table table-sm table-hover">
                            <tbody>
                            <tr v-if="!accounts.length">
                                <td class="text-center text-muted">لا توجد حسابات</td>
                            </tr>
                            <tr v-for="account in accounts" :key="account.id" :class="{ active: selectedAccount && selectedAccount.id === account.id }" @click="openAccount(account.id)">
                                <td>
                                    <strong>{{account.employee_name}}</strong>
                                    <div class="text-muted">{{account.Ref}} - {{accountTypeLabel(account.account_type)}}</div>
                                </td>
                                <td class="text-left">
                                    <div v-for="balance in balanceList(account.balances)" :key="balance.currency">{{money(balance.amount, balance.currency)}}</div>
                                    <div v-if="!balanceList(account.balances).length">{{money(0, 'ILS')}}</div>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </b-card>
            </b-col>

            <b-col lg="8" md="12">
                <div v-if="selectedAccount" id="wage-print-area">
                    <b-card class="mb-3">
                        <div class="account-head">
                            <div>
                                <h4>{{selectedAccount.employee_name}}</h4>
                                <div class="text-muted">{{selectedAccount.Ref}} - {{accountTypeLabel(selectedAccount.account_type)}}</div>
                            </div>
                            <div class="no-print">
                                <b-button variant="outline-secondary" @click="printStatement">طباعة كشف حساب</b-button>
                                <b-button variant="outline-danger" @click="closeCycle">تصفير الحساب</b-button>
                            </div>
                        </div>
                        <b-row>
                            <b-col md="3" sm="6"><div class="total-box"><span>إجمالي النسب (شيكل)</span><strong>{{money(totals.total_commissions, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6"><div class="total-box"><span>إجمالي المكافآت (شيكل)</span><strong>{{money(totals.total_bonuses, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6"><div class="total-box"><span>إجمالي الإضافات (شيكل)</span><strong>{{money(totals.total_additions, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6">
                                <div class="total-box final">
                                    <span>المستحق النهائي</span>
                                    <strong v-for="balance in balanceList(totals.by_currency)" :key="balance.currency">{{money(balance.amount, balance.currency)}}</strong>
                                    <strong v-if="!balanceList(totals.by_currency).length">{{money(0, 'ILS')}}</strong>
                                </div>
                            </b-col>
                        </b-row>
                    </b-card>

                    <b-card class="mb-3 no-print">
                        <b-row class="align-items-end">
                            <b-col lg="3" md="6" sm="12">
                                <b-form-group label="الفترة">
                                    <b-form-select v-model="filter.period" :options="periodOptions" @change="loadAccount"></b-form-select>
                                </b-form-group>
                            </b-col>
                            <b-col v-if="filter.period === 'custom'" lg="3" md="6" sm="12">
                                <b-form-group label="من تاريخ"><b-form-input type="date" v-model="filter.date_from"></b-form-input></b-form-group>
                            </b-col>
                            <b-col v-if="filter.period === 'custom'" lg="3" md="6" sm="12">
                                <b-form-group label="إلى تاريخ"><b-form-input type="date" v-model="filter.date_to"></b-form-input></b-form-group>
                            </b-col>
                            <b-col lg="3" md="6" sm="12">
                                <b-button block variant="primary" @click="loadAccount">تطبيق</b-button>
                            </b-col>
                        </b-row>
                    </b-card>

                    <b-card class="mb-3 no-print">
                        <h5 class="mb-3">إضافة مبلغ / مكافأة</h5>
                        <b-row class="align-items-end">
                            <b-col lg="3" md="6" sm="12"><b-form-group label="التاريخ"><b-form-input type="date" v-model="entryForm.date"></b-form-input></b-form-group></b-col>
                            <b-col lg="3" md="6" sm="12"><b-form-group label="نوع الحركة"><b-form-select v-model="entryForm.type" :options="entryTypeOptions"></b-form-select></b-form-group></b-col>
                            <b-col lg="3" md="6" sm="12"><b-form-group label="طريقة الحساب"><b-form-select v-model="entryForm.calculation_method" :options="methodOptions"></b-form-select></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'percentage'" lg="3" md="6" sm="12"><b-form-group label="المبلغ الأساسي"><b-form-input type="number" min="0" v-model.number="entryForm.base_amount"></b-form-input></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'percentage'" lg="2" md="6" sm="12"><b-form-group label="النسبة %"><b-form-input type="number" min="0" v-model.number="entryForm.rate"></b-form-input></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'fixed'" lg="2" md="6" sm="12"><b-form-group label="المبلغ"><b-form-input type="number" min="0.01" v-model.number="entryForm.amount"></b-form-input></b-form-group></b-col>
                            <b-col lg="2" md="6" sm="12"><b-form-group label="العملة"><b-form-select v-model="entryForm.currency" :options="currencyOptions"></b-form-select></b-form-group></b-col>
                            <b-col lg="4" md="8" sm="12"><b-form-group label="السبب / الملاحظات"><b-form-input v-model="entryForm.notes"></b-form-input></b-form-group></b-col>
                            <b-col lg="2" md="4" sm="12"><b-button block variant="success" :disabled="savingEntry" @click="saveEntry">إضافة</b-button></b-col>
                        </b-row>
                        <div v-if="entryForm.calculation_method === 'percentage'" class="text-muted">المبلغ المستحق: {{money(calculatedAmount, entryForm.currency)}}</div>
                    </b-card>

                    <b-card class="mb-3 statement-card">
                        <div class="print-title">
                            <h4>كشف حساب أجور</h4>
                            <div>تاريخ الطباعة: {{today}}</div>
                            <div v-if="cycle">الفترة: {{cycle.started_at || '-'}} إلى {{cycle.closed_at || 'الدورة الحالية'}}</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                <tr>
                                    <th>التاريخ</th>
                                    <th>النوع</th>
                                    <th>الأساس</th>
                                    <th>النسبة</th>
                                    <th>المبلغ</th>
                                    <th>الرصيد بعد الحركة</th>
                                    <th>الملاحظات</th>
                                    <th class="no-print">سجلها</th>
                                    <th class="no-print">الإجراءات</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-if="!entries.length"><td colspan="9" class="text-center text-muted">لا توجد حركات</td></tr>
                                <tr v-for="entry in entries" :key="entry.id">
                                    <td>{{entry.date}}</td>
                                    <td>{{entryTypeLabel(entry.type)}}</td>
                                    <td>{{formatNumber(entry.base_amount)}}</td>
                                    <td>{{entry.rate || '-'}}</td>
                                    <td>{{money(entry.signed_amount, entry.currency)}}</td>
                                    <td>{{money(entry.balance_after, entry.currency)}}</td>
                                    <td>{{entry.notes || entry.reversal_reason || '-'}}</td>
                                    <td class="no-print">{{entry.created_by_name || '-'}}</td>
                                    <td class="no-print">
                                        <b-button v-if="entry.type !== 'reversal' && !entry.reversal_of_id" size="sm" variant="outline-danger" @click="reverseEntry(entry)">عكس</b-button>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="signatures">
                            <div>توقيع المحاسبة</div>
                            <div>توقيع العامل / الموظف</div>
                        </div>
                    </b-card>

                    <b-card class="no-print">
                        <h5 class="mb-3">أرشيف الحسابات السابقة</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                <tr>
                                    <th>الدورة</th>
                                    <th>البداية</th>
                                    <th>النهاية</th>
                                    <th>النسب</th>
                                    <th>المكافآت</th>
                                    <th>الإضافات</th>
                                    <th>المبلغ المسوى (شيكل)</th>
                                    <th>الرصيد حسب العملة</th>
                                    <th>تاريخ التصفير</th>
                                    <th>إجراء</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-if="!archive.length"><td colspan="10" class="text-center text-muted">لا يوجد أرشيف</td></tr>
                                <tr v-for="item in archive" :key="item.id">
                                    <td>{{item.Ref}}</td>
                                    <td>{{item.started_at}}</td>
                                    <td>{{item.closed_at}}</td>
                                    <td>{{formatNumber(item.total_commissions)}}</td>
                                    <td>{{formatNumber(item.total_bonuses)}}</td>
                                    <td>{{formatNumber(item.total_additions)}}</td>
                                    <td>{{money(item.settled_amount, 'ILS')}}</td>
                                    <td>
                                        <div v-for="balance in balanceList(item.currency_totals)" :key="balance.currency">{{money(balance.amount, balance.currency)}}</div>
                                    </td>
                                    <td>{{item.closed_at}}</td>
                                    <td><b-button size="sm" variant="outline-primary" @click="openCycle(item.id)">فتح</b-button></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </b-card>
                </div>
                <b-card v-else>
                    <div class="text-center text-muted">اختر حساب عامل لعرض التفاصيل</div>
                </b-card>
            </b-col>
        </b-row>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: { title: "Employee Wages" },
    data() {
        return {
            search: "",
            searchEmployee: null,
            showAccountForm: false,
            savingAccount: false,
            savingEntry: false,
            employees: [],
            accounts: [],
            allAccounts: [],
            selectedAccount: null,
            cycle: null,
            entries: [],
            archive: [],
            totals: { total_commissions: 0, total_bonuses: 0, total_additions: 0, net_total: 0, by_currency: {} },
            accountForm: { employee_id: "", employee_name: "", account_type: "percentage", default_rate: "", default_wage: "", notes: "" },
            entryForm: { date: new Date().toISOString().slice(0, 10), type: "commission", calculation_method: "percentage", base_amount: "", rate: "", amount: "", currency: "ILS", notes: "" },
            currencyOptions: [
                { value: "ILS", text: "شيكل ₪" },
                { value: "USD", text: "دولار $" },
                { value: "JOD", text: "دينار" }
            ],
            filter: { period: "current_cycle", date_from: "", date_to: "", cycle_id: "" },
            accountTypeOptions: [
                { value: "percentage", text: "نسبة" },
                { value: "fixed", text: "أجرة ثابتة" },
                { value: "mixed", text: "مختلط" }
            ],
            entryTypeOptions: [
                { value: "commission", text: "نسبة مستحقة" },
                { value: "bonus", text: "مكافأة" },
                { value: "monthly_extra", text: "نسبة شهرية إضافية" },
                { value: "extra_profit", text: "أرباح إضافية" },
                { value: "overtime", text: "بدل عمل إضافي" },
                { value: "incentive", text: "حافز" },
                { value: "other", text: "مبلغ إضافي آخر" }
            ],
            methodOptions: [
                { value: "fixed", text: "مبلغ ثابت" },
                { value: "percentage", text: "نسبة مئوية" }
            ],
            periodOptions: [
                { value: "current_cycle", text: "منذ آخر تصفير" },
                { value: "this_month", text: "هذا الشهر" },
                { value: "last_month", text: "الشهر السابق" },
                { value: "custom", text: "فترة مخصصة" }
            ]
        };
    },
    computed: {
        calculatedAmount() {
            return Number(this.entryForm.base_amount || 0) * Number(this.entryForm.rate || 0) / 100;
        },
        today() {
            return new Date().toISOString().slice(0, 10);
        },
        searchOptions() {
            const accountOptions = this.allAccounts.map(account => Object.assign({ search_type: "account" }, account));
            const employeeOptions = this.employees.map(employee => Object.assign({ search_type: "employee" }, employee));
            const selectedAccountIds = this.accounts.map(account => account.employee_id).filter(Boolean);
            const options = accountOptions.concat(employeeOptions.filter(employee => !selectedAccountIds.includes(employee.id)));

            return options.filter(option => {
                const label = this.searchOptionLabel(option).toLowerCase();
                return !this.search || label.includes(String(this.search).toLowerCase());
            });
        }
    },
    watch: {
        "accountForm.employee_id"(value) {
            if (value) {
                this.accountForm.employee_name = "";
            }
        },
        "accountForm.employee_name"(value) {
            if (String(value || "").trim()) {
                this.accountForm.employee_id = "";
            }
        }
    },
    methods: {
        loadAccounts() {
            NProgress.start();
            axios.get("employee-wages?search=" + encodeURIComponent(this.search || "")).then(response => {
                this.accounts = response.data.accounts || [];
                this.employees = response.data.employees || [];
                if (!this.search) {
                    this.allAccounts = this.accounts;
                }
                if (!this.selectedAccount && this.accounts.length) {
                    this.openAccount(this.accounts[0].id);
                }
            }).finally(() => NProgress.done());
        },
        loadAllAccountsSilent() {
            axios.get("employee-wages").then(response => {
                this.allAccounts = response.data.accounts || [];
                this.employees = response.data.employees || this.employees;
            });
        },
        onEmployeeSearch(search) {
            this.search = search || "";
            if (!search) {
                this.searchEmployee = null;
            }
        },
        selectSearchOption(option) {
            if (!option) {
                return;
            }
            if (option.search_type === "account") {
                this.search = option.employee_name || option.Ref || "";
                this.openAccount(option.id);
                return;
            }
            this.search = option.username || option.firstname || option.lastname || this.employeeLabel(option);
            this.loadAccounts();
        },
        openAccount(id) {
            this.filter.cycle_id = "";
            this.selectedAccount = this.accounts.find(account => account.id === id) || this.selectedAccount;
            this.loadAccount();
        },
        openCycle(id) {
            this.filter.cycle_id = id;
            this.loadAccount();
        },
        loadAccount() {
            if (!this.selectedAccount) {
                return;
            }
            const params = new URLSearchParams(this.filter);
            axios.get("employee-wages/" + this.selectedAccount.id + "?" + params.toString()).then(response => {
                this.selectedAccount = response.data.account;
                this.cycle = response.data.cycle;
                this.entries = response.data.entries || [];
                this.archive = response.data.archive || [];
                this.totals = response.data.totals || this.totals;
                this.entryForm.rate = this.entryForm.rate || this.selectedAccount.default_rate || "";
                this.entryForm.amount = this.entryForm.amount || this.selectedAccount.default_wage || "";
                this.loadAccountsSilent();
            });
        },
        loadAccountsSilent() {
            axios.get("employee-wages?search=" + encodeURIComponent(this.search || "")).then(response => {
                this.accounts = response.data.accounts || this.accounts;
                if (!this.search) {
                    this.allAccounts = this.accounts;
                }
            });
        },
        saveAccount() {
            const manualName = String(this.accountForm.employee_name || "").trim();
            if (!this.accountForm.employee_id && !manualName) {
                this.toast("اختر الموظف أو أدخل الاسم", "warning");
                return;
            }
            const payload = Object.assign({}, this.accountForm, {
                employee_name: this.accountForm.employee_id ? "" : manualName
            });
            this.savingAccount = true;
            axios.post("employee-wages", payload).then(response => {
                this.showAccountForm = false;
                this.accountForm = { employee_id: "", employee_name: "", account_type: "percentage", default_rate: "", default_wage: "", notes: "" };
                this.search = "";
                this.loadAccounts();
                setTimeout(() => this.openAccount(response.data.id), 300);
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.savingAccount = false;
            });
        },
        saveEntry() {
            this.savingEntry = true;
            axios.post("employee-wages/" + this.selectedAccount.id + "/entries", this.entryForm).then(() => {
                this.entryForm.base_amount = "";
                this.entryForm.amount = "";
                this.entryForm.notes = "";
                this.loadAccount();
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.savingEntry = false;
            });
        },
        reverseEntry(entry) {
            const reason = prompt("سبب إلغاء / عكس الحركة");
            if (!reason) {
                return;
            }
            axios.post("employee-wages/entries/" + entry.id + "/reverse", { reversal_reason: reason }).then(() => this.loadAccount());
        },
        closeCycle() {
            if (!confirm("هل أنت متأكد من تصفير حساب العامل وفتح دورة جديدة برصيد صفر؟")) {
                return;
            }
            const settled = prompt("المبلغ النهائي الذي تم تسويته بالشيكل", this.totals.net_total);
            if (settled === null) {
                return;
            }
            const notes = prompt("ملاحظات التسوية") || "";
            axios.post("employee-wages/" + this.selectedAccount.id + "/close-cycle", {
                settled_amount: settled,
                closing_notes: notes
            }).then(() => {
                this.filter.cycle_id = "";
                this.loadAccount();
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            });
        },
        printStatement() {
            const printArea = document.getElementById("wage-print-area");
            if (!printArea) {
                return;
            }
            const printWindow = window.open("", "_blank", "width=900,height=700");
            if (!printWindow) {
                window.print();
                return;
            }
            printWindow.document.write(`
                <!doctype html>
                <html dir="rtl">
                <head>
                    <meta charset="utf-8">
                    <title>كشف حساب أجور</title>
                    <style>
                        body {
                            direction: rtl;
                            font-family: Arial, Tahoma, sans-serif;
                            color: #111;
                            margin: 24px;
                        }
                        .no-print,
                        button {
                            display: none !important;
                        }
                        .card {
                            border: 0;
                            box-shadow: none;
                            margin-bottom: 18px;
                        }
                        .card-body {
                            padding: 0;
                        }
                        .account-head {
                            display: flex;
                            justify-content: space-between;
                            gap: 12px;
                            margin-bottom: 18px;
                            border-bottom: 1px solid #ddd;
                            padding-bottom: 12px;
                        }
                        h4,
                        h5 {
                            margin: 0 0 8px;
                        }
                        .text-muted {
                            color: #555;
                        }
                        .row {
                            display: flex;
                            flex-wrap: wrap;
                            gap: 10px;
                            margin-bottom: 12px;
                        }
                        .col-md-3,
                        .col-sm-6 {
                            flex: 1 1 22%;
                        }
                        .total-box {
                            border: 1px solid #ddd;
                            padding: 10px;
                            min-height: 56px;
                        }
                        .total-box span {
                            display: block;
                            color: #555;
                            margin-bottom: 6px;
                        }
                        .total-box strong {
                            font-size: 18px;
                        }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-top: 12px;
                        }
                        th,
                        td {
                            border: 1px solid #ccc;
                            padding: 7px;
                            text-align: right;
                            vertical-align: top;
                        }
                        th {
                            background: #f2f2f2;
                        }
                        .print-title {
                            display: block !important;
                            margin-bottom: 16px;
                            text-align: center;
                        }
                        .signatures {
                            display: flex;
                            justify-content: space-between;
                            gap: 40px;
                            margin-top: 55px;
                        }
                        .signatures div {
                            width: 45%;
                            border-top: 1px solid #222;
                            padding-top: 8px;
                            text-align: center;
                        }
                    </style>
                </head>
                <body>${printArea.innerHTML}</body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 300);
        },
        employeeLabel(employee) {
            return [employee.username, employee.firstname, employee.lastname].filter(Boolean).join(" - ");
        },
        searchOptionLabel(option) {
            if (option.search_type === "account") {
                return [option.employee_name, option.Ref].filter(Boolean).join(" - ");
            }
            return this.employeeLabel(option);
        },
        accountTypeLabel(type) {
            return { percentage: "نسبة", fixed: "أجرة ثابتة", mixed: "مختلط" }[type] || type;
        },
        entryTypeLabel(type) {
            return {
                commission: "نسبة مستحقة",
                bonus: "مكافأة",
                monthly_extra: "نسبة شهرية إضافية",
                extra_profit: "أرباح إضافية",
                overtime: "بدل عمل إضافي",
                incentive: "حافز",
                other: "مبلغ إضافي آخر",
                reversal: "عكس حركة"
            }[type] || type;
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        money(value, currency) {
            const symbol = { ILS: "₪", USD: "$", JOD: "دينار" }[currency || "ILS"] || currency;
            return this.formatNumber(value) + " " + symbol;
        },
        // {ILS: 120, USD: 33.3} -> rows in a fixed order, skipping currencies with nothing in them
        balanceList(balances) {
            const map = balances || {};
            return ["ILS", "USD", "JOD"].concat(Object.keys(map).filter(code => !["ILS", "USD", "JOD"].includes(code)))
                .filter(code => map[code] !== undefined && Number(map[code]) !== 0)
                .map(code => ({ currency: code, amount: map[code] }));
        },
        toast(message, variant) {
            if (this.$bvToast) {
                this.$bvToast.toast(message, { variant: variant || "info" });
            }
        },
        errorMessage(error) {
            if (error.response && error.response.data) {
                const data = error.response.data;
                if (data.errors) {
                    const firstKey = Object.keys(data.errors)[0];
                    return data.errors[firstKey][0];
                }
                if (data.message) {
                    return data.message;
                }
            }
            return "تعذر حفظ البيانات، تحقق من الاتصال أو الصلاحيات";
        }
    },
    created() {
        this.loadAccounts();
        this.loadAllAccountsSilent();
    }
};
</script>

<style scoped>
.employee-wages-page .account-list tr {
    cursor: pointer;
}
.employee-wages-page .account-list tr.active {
    background: #eef6ff;
}
.employee-wages-page .employee-search-select /deep/ .vs__dropdown-menu {
    max-height: 260px;
    overflow-y: auto;
}
.employee-wages-page .account-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.employee-wages-page .total-box {
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px 12px;
    margin-bottom: 8px;
}
.employee-wages-page .total-box span {
    display: block;
    color: #70657b;
    margin-bottom: 4px;
}
.employee-wages-page .total-box strong {
    display: block;
    font-size: 20px;
}
.employee-wages-page .total-box.final strong {
    color: #15803d;
}
.employee-wages-page .print-title {
    display: none;
}
.employee-wages-page .signatures {
    display: flex;
    justify-content: space-between;
    gap: 40px;
    margin-top: 45px;
}
.employee-wages-page .signatures div {
    width: 45%;
    border-top: 1px solid #222;
    padding-top: 8px;
    text-align: center;
}
@media print {
    .no-print,
    .sidebar-left,
    .sidebar-left-secondary,
    .main-header,
    .breadcrumb {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .employee-wages-page .print-title {
        display: block;
        margin-bottom: 16px;
    }
    .card {
        box-shadow: none !important;
        border: 0 !important;
    }
}
</style>
