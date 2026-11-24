<template>
    <div class="main-content employee-wages-page">
        <breadcumb :page="$t('new_ui_ff8382a81d')" :folder="$t('Takes')"/>

        <b-card class="mb-3 no-print">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_45d425acc3')">
                        <v-select
                            v-model="searchEmployee"
                            class="employee-search-select"
                            :options="searchOptions"
                            :get-option-label="searchOptionLabel"
                            :placeholder="$t('new_ui_f42ba036e5')"
                            @search="onEmployeeSearch"
                            @input="selectSearchOption"
                            @keydown.enter.native="loadAccounts"
                        />
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="loadAccounts">{{$t('new_ui_ba3add1420')}}</b-button>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-button block variant="success" @click="showAccountForm = !showAccountForm">{{$t('new_ui_aeafc1ee0b')}}</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card v-if="showAccountForm" class="mb-3 no-print">
            <h5 class="mb-3">{{$t('new_ui_3626f20e98')}}</h5>
            <b-row class="align-items-end">
                <b-col v-if="false" lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_1290ced29d')">
                        <v-select v-model="accountForm.employee_id" :reduce="employee => employee.id" :options="employees" :get-option-label="employeeLabel" :placeholder="$t('new_ui_af7df59216')"/>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="accountForm.employee_id ? $t('new_ui_e253d6dcb2') : $t('new_ui_d19e69ae66')">
                        <b-form-input
                            v-model="accountForm.employee_name"
                            :disabled="!!accountForm.employee_id"
                            :placeholder="accountForm.employee_id ? $t('new_ui_1d5e6991f2') : $t('new_ui_5a8654a119')"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_4679211ffe')">
                        <b-form-select v-model="accountForm.account_type" :options="accountTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_2d19cb9452')">
                        <b-form-input type="number" min="0" v-model.number="accountForm.default_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_44471a4924')">
                        <b-form-input type="number" min="0" v-model.number="accountForm.default_wage"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="10" md="12" sm="12">
                    <b-form-group :label="$t('new_ui_4806563404')">
                        <b-form-input v-model="accountForm.notes"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="12" sm="12">
                    <b-button block variant="primary" :disabled="savingAccount" @click="saveAccount">{{$t('new_ui_0d8c9f7308')}}</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-row>
            <b-col lg="4" md="12" class="no-print">
                <b-card>
                    <h5 class="mb-3">{{$t('new_ui_45ac2e441c')}}</h5>
                    <div class="table-responsive account-list">
                        <table class="table table-sm table-hover">
                            <tbody>
                            <tr v-if="!accounts.length">
                                <td class="text-center text-muted">{{$t('new_ui_fd9916ca1b')}}</td>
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
                                <b-button variant="outline-secondary" @click="printStatement">{{$t('new_ui_a8b422fcaf')}}</b-button>
                                <b-button variant="outline-danger" @click="closeCycle">{{$t('new_ui_502971757e')}}</b-button>
                            </div>
                        </div>
                        <b-row>
                            <b-col md="3" sm="6"><div class="total-box"><span>{{$t('new_ui_070e27acbb')}}</span><strong>{{money(totals.total_commissions, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6"><div class="total-box"><span>{{$t('new_ui_73b03509ac')}}</span><strong>{{money(totals.total_bonuses, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6"><div class="total-box"><span>{{$t('new_ui_13f44dd719')}}</span><strong>{{money(totals.total_additions, 'ILS')}}</strong></div></b-col>
                            <b-col md="3" sm="6">
                                <div class="total-box final">
                                    <span>{{$t('new_ui_4bd478c2fa')}}</span>
                                    <strong v-for="balance in balanceList(totals.by_currency)" :key="balance.currency">{{money(balance.amount, balance.currency)}}</strong>
                                    <strong v-if="!balanceList(totals.by_currency).length">{{money(0, 'ILS')}}</strong>
                                </div>
                            </b-col>
                        </b-row>
                    </b-card>

                    <b-card class="mb-3 no-print">
                        <b-row class="align-items-end">
                            <b-col lg="3" md="6" sm="12">
                                <b-form-group :label="$t('new_ui_42cd7d1464')">
                                    <b-form-select v-model="filter.period" :options="periodOptions" @change="loadAccount"></b-form-select>
                                </b-form-group>
                            </b-col>
                            <b-col v-if="filter.period === 'custom'" lg="3" md="6" sm="12">
                                <b-form-group :label="$t('new_ui_24ae935801')"><b-form-input type="date" v-model="filter.date_from"></b-form-input></b-form-group>
                            </b-col>
                            <b-col v-if="filter.period === 'custom'" lg="3" md="6" sm="12">
                                <b-form-group :label="$t('new_ui_67db7b1cb6')"><b-form-input type="date" v-model="filter.date_to"></b-form-input></b-form-group>
                            </b-col>
                            <b-col lg="3" md="6" sm="12">
                                <b-button block variant="primary" @click="loadAccount">{{$t('new_ui_b177f0b389')}}</b-button>
                            </b-col>
                        </b-row>
                    </b-card>

                    <b-card class="mb-3 no-print">
                        <h5 class="mb-3">{{$t('new_ui_17fd9eed42')}}</h5>
                        <b-row class="align-items-end">
                            <b-col lg="3" md="6" sm="12"><b-form-group :label="$t('new_ui_d94d702d83')"><b-form-input type="date" v-model="entryForm.date"></b-form-input></b-form-group></b-col>
                            <b-col lg="3" md="6" sm="12"><b-form-group :label="$t('new_ui_2579ea4d75')"><b-form-select v-model="entryForm.type" :options="entryTypeOptions"></b-form-select></b-form-group></b-col>
                            <b-col lg="3" md="6" sm="12"><b-form-group :label="$t('new_ui_7358ee1cde')"><b-form-select v-model="entryForm.calculation_method" :options="methodOptions"></b-form-select></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'percentage'" lg="3" md="6" sm="12"><b-form-group :label="$t('new_ui_5137243ed9')"><b-form-input type="number" min="0" v-model.number="entryForm.base_amount"></b-form-input></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'percentage'" lg="2" md="6" sm="12"><b-form-group :label="$t('new_ui_7c7c0432e3')"><b-form-input type="number" min="0" v-model.number="entryForm.rate"></b-form-input></b-form-group></b-col>
                            <b-col v-if="entryForm.calculation_method === 'fixed'" lg="2" md="6" sm="12"><b-form-group :label="$t('new_ui_070521f0f9')"><b-form-input type="number" min="0.01" v-model.number="entryForm.amount"></b-form-input></b-form-group></b-col>
                            <b-col lg="2" md="6" sm="12"><b-form-group :label="$t('new_ui_b9357d9161')"><b-form-select v-model="entryForm.currency" :options="currencyOptions"></b-form-select></b-form-group></b-col>
                            <b-col lg="4" md="8" sm="12"><b-form-group :label="$t('new_ui_5b7ba51138')"><b-form-input v-model="entryForm.notes"></b-form-input></b-form-group></b-col>
                            <b-col lg="2" md="4" sm="12"><b-button block variant="success" :disabled="savingEntry" @click="saveEntry">{{$t('new_ui_5e3a3fdfce')}}</b-button></b-col>
                        </b-row>
                        <div v-if="entryForm.calculation_method === 'percentage'" class="text-muted">{{$t('new_ui_72b98a1fe1')}} {{money(calculatedAmount, entryForm.currency)}}</div>
                    </b-card>

                    <b-card class="mb-3 statement-card">
                        <div class="print-title">
                            <h4>{{$t('new_ui_f291c358b8')}}</h4>
                            <div>{{$t('new_ui_c50d96aac8')}} {{today}}</div>
                            <div v-if="cycle">{{$t('new_ui_c21237f49b')}} {{cycle.started_at || '-'}} {{$t('new_ui_8ab80326e0')}} {{cycle.closed_at || $t('new_ui_e7ec579752')}}</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                <tr>
                                    <th>{{$t('new_ui_d94d702d83')}}</th>
                                    <th>{{$t('new_ui_033626158b')}}</th>
                                    <th>{{$t('new_ui_b92d8199fc')}}</th>
                                    <th>{{$t('new_ui_6179573f52')}}</th>
                                    <th>{{$t('new_ui_070521f0f9')}}</th>
                                    <th>{{$t('new_ui_130548604e')}}</th>
                                    <th>{{$t('new_ui_b172fc1d3b')}}</th>
                                    <th class="no-print">{{$t('new_ui_01ebe063d1')}}</th>
                                    <th class="no-print">{{$t('new_ui_732b0b6afc')}}</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-if="!entries.length"><td colspan="9" class="text-center text-muted">{{$t('new_ui_89d2b6f741')}}</td></tr>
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
                                        <b-button v-if="entry.type !== 'reversal' && !entry.reversal_of_id" size="sm" variant="outline-danger" @click="reverseEntry(entry)">{{$t('new_ui_def20622b0')}}</b-button>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="signatures">
                            <div>{{$t('new_ui_6d75721029')}}</div>
                            <div>{{$t('new_ui_9be500725e')}}</div>
                        </div>
                    </b-card>

                    <b-card class="no-print">
                        <h5 class="mb-3">{{$t('new_ui_7b16bfd04c')}}</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                <tr>
                                    <th>{{$t('new_ui_61c80eb87c')}}</th>
                                    <th>{{$t('new_ui_76f96eb943')}}</th>
                                    <th>{{$t('new_ui_4d4677688e')}}</th>
                                    <th>{{$t('new_ui_3d41b74c94')}}</th>
                                    <th>{{$t('new_ui_93a53ede4a')}}</th>
                                    <th>{{$t('new_ui_29fed45e05')}}</th>
                                    <th>{{$t('new_ui_a3819de5cb')}}</th>
                                    <th>{{$t('new_ui_9ee8dcf0f4')}}</th>
                                    <th>{{$t('new_ui_adfb5d0822')}}</th>
                                    <th>{{$t('new_ui_1cba3af75f')}}</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-if="!archive.length"><td colspan="10" class="text-center text-muted">{{$t('new_ui_b26429686a')}}</td></tr>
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
                                    <td><b-button size="sm" variant="outline-primary" @click="openCycle(item.id)">{{$t('new_ui_f8a9e7d05e')}}</b-button></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </b-card>
                </div>
                <b-card v-else>
                    <div class="text-center text-muted">{{$t('new_ui_79cf5555d3')}}</div>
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
                { value: "ILS", text: this.$t('new_ui_b9dd9fe93e') },
                { value: "USD", text: this.$t('new_ui_5639b1f66f') },
                { value: "JOD", text: this.$t('new_ui_8c4bfb7692') }
            ],
            filter: { period: "current_cycle", date_from: "", date_to: "", cycle_id: "" },
            accountTypeOptions: [
                { value: "percentage", text: this.$t('new_ui_dfc7fdfe5d') },
                { value: "fixed", text: this.$t('new_ui_06d6d22846') },
                { value: "mixed", text: this.$t('new_ui_26e869e7f6') }
            ],
            entryTypeOptions: [
                { value: "commission", text: this.$t('new_ui_7aacd4a8ab') },
                { value: "bonus", text: this.$t('new_ui_824b44b725') },
                { value: "monthly_extra", text: this.$t('new_ui_4acf405341') },
                { value: "extra_profit", text: this.$t('new_ui_21fc1cd523') },
                { value: "overtime", text: this.$t('new_ui_f77d674373') },
                { value: "incentive", text: this.$t('new_ui_8e0c1eae74') },
                { value: "other", text: this.$t('new_ui_f8d84a78e1') }
            ],
            methodOptions: [
                { value: "fixed", text: this.$t('new_ui_98046ae952') },
                { value: "percentage", text: this.$t('new_ui_90227f648a') }
            ],
            periodOptions: [
                { value: "current_cycle", text: this.$t('new_ui_0d942b0bbb') },
                { value: "this_month", text: this.$t('new_ui_b752386359') },
                { value: "last_month", text: this.$t('new_ui_1c63af8180') },
                { value: "custom", text: this.$t('new_ui_7f6599aee0') }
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
                this.toast(this.$t('new_ui_dbd9de5f98'), "warning");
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
            const reason = prompt(this.$t('new_ui_809ef34db0'));
            if (!reason) {
                return;
            }
            axios.post("employee-wages/entries/" + entry.id + "/reverse", { reversal_reason: reason }).then(() => this.loadAccount());
        },
        closeCycle() {
            if (!confirm(this.$t('new_ui_3f57ca7690'))) {
                return;
            }
            const settled = prompt(this.$t('new_ui_91a3b20221'), this.totals.net_total);
            if (settled === null) {
                return;
            }
            const notes = prompt(this.$t('new_ui_f449fd6d6a')) || "";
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
                    <title>${this.$t('new_ui_f291c358b8')}</title>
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
            return { percentage: this.$t('new_ui_dfc7fdfe5d'), fixed: this.$t('new_ui_06d6d22846'), mixed: this.$t('new_ui_26e869e7f6') }[type] || type;
        },
        entryTypeLabel(type) {
            return {
                commission: this.$t('new_ui_7aacd4a8ab'),
                bonus: this.$t('new_ui_824b44b725'),
                monthly_extra: this.$t('new_ui_4acf405341'),
                extra_profit: this.$t('new_ui_21fc1cd523'),
                overtime: this.$t('new_ui_f77d674373'),
                incentive: this.$t('new_ui_8e0c1eae74'),
                other: this.$t('new_ui_f8d84a78e1'),
                reversal: this.$t('new_ui_c66690972b')
            }[type] || type;
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        money(value, currency) {
            const symbol = { ILS: "₪", USD: "$", JOD: this.$t('new_ui_8c4bfb7692') }[currency || "ILS"] || currency;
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
            return this.$t('new_ui_2a8d89c205');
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
