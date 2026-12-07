<template>
    <div class="main-content employee-purchases-page">
        <breadcumb :page="$t('new_ui_3211f70200')" :folder="$t('Sales')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <b-tabs v-else v-model="activeTab" content-class="mt-3">
            <b-tab :title="$t('new_ui_e0844ef2c5')">
            <b-card class="mb-3">
                <b-row class="align-items-end">
                    <b-col lg="4" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_130fe1f9a1')" :description="$t('new_ui_0e36e172ad')">
                            <v-select
                                v-model="account.employee_id"
                                :reduce="employee => employee.id"
                                :options="employees"
                                :get-option-label="employeeLabel"
                                :placeholder="$t('new_ui_e380b4be23')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_b1472f66e2')">
                            <b-form-input type="month" v-model="account.month"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_01d5584274')">
                            <v-select
                                v-model="account.warehouse_id"
                                :reduce="warehouse => warehouse.id"
                                :options="warehouses"
                                label="name"
                                :placeholder="$t('new_ui_4ecc6b65eb')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="12" sm="12">
                        <b-button block variant="primary" :disabled="saving" @click="openAccount">{{$t('new_ui_4c40957b4a')}}</b-button>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_f0684db9e2')">
                            <v-select
                                v-model="selectedAccountId"
                                :reduce="account => account.id"
                                :options="accounts"
                                :get-option-label="account => account.Ref + ' - ' + account.employee_name"
                                :placeholder="$t('new_ui_9cb55e1f39')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="12" sm="12">
                        <b-button block variant="outline-primary" :disabled="!selectedAccountId" @click="loadAccount(selectedAccountId)">{{$t('new_ui_3fb4f59322')}}</b-button>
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
                            {{selectedAccount.status === 'open' ? $t('new_ui_85e181e218') : $t('new_ui_b9e290a250')}}
                        </span>
                    </div>
                </div>

                <b-row class="mb-3">
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>{{$t('new_ui_b63040743f')}}</span><strong>{{piecesCount}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>{{$t('new_ui_4f0372c730')}}</span><strong>{{formatNumber(selectedAccount.subtotal)}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>{{$t('new_ui_57092dd218')}}</span><strong>{{formatNumber(selectedAccount.discount_total)}}</strong></div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box"><span>{{$t('new_ui_cfbd76b1a6')}}</span><strong>{{formatNumber(selectedAccount.GrandTotal)}}</strong></div>
                    </b-col>
                </b-row>

                <b-row v-if="selectedAccount.status === 'open'" class="align-items-end mb-3">
                    <b-col lg="5" md="8" sm="12">
                        <b-form-group :label="$t('new_ui_290fdabbca')">
                            <b-input-group>
                                <b-form-input v-model="productSearch" @keyup.enter="searchProducts" :placeholder="$t('new_ui_92c40894e0')"></b-form-input>
                                <b-input-group-append>
                                    <b-button variant="outline-primary" @click="searchProducts">{{$t('new_ui_5dded169a2')}}</b-button>
                                </b-input-group-append>
                            </b-input-group>
                        </b-form-group>
                    </b-col>
                </b-row>

                <div v-if="products.length && selectedAccount.status === 'open'" class="table-responsive mb-3">
                    <table class="table table-sm table-hover">
                        <thead>
                        <tr>
                            <th>{{$t('new_ui_4e5cac3b95')}}</th>
                            <th>{{$t('new_ui_9fcc5a6d60')}}</th>
                            <th>{{$t('new_ui_eccebf16eb')}}</th>
                            <th>{{$t('new_ui_b6aa0c7d7a')}}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="product in products" :key="product.id + '-' + product.product_variant_id">
                            <td>{{product.name}}</td>
                            <td>{{product.code}}</td>
                            <td>{{formatNumber(product.qte_sale)}}</td>
                            <td>{{formatNumber(product.Net_price)}}</td>
                            <td><b-button size="sm" variant="success" @click="addProduct(product)">{{$t('new_ui_5e3a3fdfce')}}</b-button></td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                        <tr>
                            <th>{{$t('new_ui_9fcc5a6d60')}}</th>
                            <th>{{$t('new_ui_2a4bfa9d9d')}}</th>
                            <th>{{$t('new_ui_bd59217a38')}}</th>
                            <th>{{$t('new_ui_560dc7aa21')}}</th>
                            <th>{{$t('new_ui_a95134401a')}}</th>
                            <th>{{$t('new_ui_b6aa0c7d7a')}}</th>
                            <th>{{$t('new_ui_57092dd218')}}</th>
                            <th>{{$t('new_ui_413c51af19')}}</th>
                            <th>{{$t('new_ui_d637040114')}}</th>
                            <th>{{$t('new_ui_732b0b6afc')}}</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-if="!selectedAccount.details.length">
                            <td colspan="10" class="text-center text-muted">{{$t('new_ui_68c734fa9c')}}</td>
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
                                <b-button v-if="canEdit(detail)" size="sm" variant="outline-primary" @click="updateDetail(detail)">{{$t('new_ui_56ee6e0d20')}}</b-button>
                                <b-button v-if="canEdit(detail)" size="sm" variant="outline-warning" @click="returnDetail(detail)">{{$t('new_ui_cd14a163d7')}}</b-button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <b-row class="align-items-end mt-3">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_f86f85fe25')">
                            <b-form-input type="number" min="0" v-model.number="salary_deducted_amount"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-button variant="outline-primary" :disabled="savingDeduction" @click="saveSalaryDeduction">
                            {{ savingDeduction ? $t('new_ui_722a69cdb0') : $t('new_ui_a31ed595e9') }}
                        </b-button>
                        <div v-if="salaryDeductionMessage" :class="'mt-2 text-' + salaryDeductionVariant">
                            {{ salaryDeductionMessage }}
                        </div>
                    </b-col>
                    <b-col lg="6" md="12" sm="12" class="text-right action-bar">
                        <b-button v-if="selectedAccount.status === 'approved'" variant="warning" @click="reopenAccount">{{$t('new_ui_f55b07f1ae')}}</b-button>
                        <b-button v-if="selectedAccount.status === 'open'" variant="success" @click="approveAccount">{{$t('new_ui_403cc7f6d9')}}</b-button>
                        <b-button variant="outline-secondary" @click="printEmployeeInvoice(selectedAccount)">{{$t('new_ui_a37bb682e5')}}</b-button>
                    </b-col>
                </b-row>
            </b-card>

            <b-card>
                <b-row v-if="reportTotals" class="mb-3">
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_e0844ef2c5')}}</span><strong>{{reportTotals.accounts}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_debb185726')}}</span><strong>{{reportTotals.open}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_7252c74e09')}}</span><strong>{{reportTotals.approved}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_413c51af19')}}</span><strong>{{formatNumber(reportTotals.GrandTotal)}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_d8aa5e1e93')}}</span><strong>{{formatNumber(reportTotals.salary_deducted_amount)}}</strong></div>
                    </b-col>
                    <b-col lg="2" md="4" sm="6">
                        <div class="report-box"><span>{{$t('new_ui_557f737dff')}}</span><strong>{{formatNumber(reportTotals.salary_remaining_amount)}}</strong></div>
                    </b-col>
                </b-row>

                <b-row class="align-items-end mb-3">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_ba3add1420')">
                            <b-form-input
                                v-model="filter.search"
                                @input="debouncedLoadAccounts"
                                @keyup.enter="loadAccounts"
                                :placeholder="$t('new_ui_f16cf5f4d8')"
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_130fe1f9a1')">
                            <v-select
                                v-model="filter.employee_id"
                                :reduce="employee => employee.id"
                                :options="employees"
                                :get-option-label="employeeLabel"
                                :placeholder="$t('new_ui_554f6d9641')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_b1472f66e2')">
                            <b-form-input type="month" v-model="filter.month"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_d637040114')">
                            <b-form-select v-model="filter.status" :options="statusOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="6" sm="12">
                        <b-button block variant="primary" @click="loadAccounts">{{$t('new_ui_ba3add1420')}}</b-button>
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
                                {{props.row.status === 'open' ? $t('new_ui_85e181e218') : $t('new_ui_b9e290a250')}}
                            </span>
                        </span>
                        <span v-else-if="props.column.field === 'actions'">
                            <b-dropdown size="sm" variant="outline-primary" :text="$t('new_ui_8edfb81a34')" right>
                                <b-dropdown-item @click="loadAccount(props.row.id)">{{$t('new_ui_3c77984f2d')}}</b-dropdown-item>
                                <b-dropdown-item @click="printEmployeeInvoice(props.row)">{{$t('new_ui_a37bb682e5')}}</b-dropdown-item>
                            </b-dropdown>
                        </span>
                    </template>
                </vue-good-table>
            </b-card>
            </b-tab>

            <b-tab :title="$t('new_ui_133f55fde6')" @click="loadEmployees">
                <b-card class="mb-3" :title="employeeForm.id ? $t('new_ui_515d6260e4') : $t('new_ui_de1b1f5432')">
                    <b-row class="align-items-end">
                        <b-col lg="3" md="6" sm="12">
                            <b-form-group :label="$t('new_ui_4712dd6b35')">
                                <b-form-input v-model="employeeForm.name"></b-form-input>
                            </b-form-group>
                        </b-col>
                        <b-col lg="2" md="6" sm="12">
                            <b-form-group :label="$t('new_ui_752e78af41')">
                                <b-form-input v-model="employeeForm.code"></b-form-input>
                            </b-form-group>
                        </b-col>
                        <b-col lg="2" md="6" sm="12">
                            <b-form-group :label="$t('new_ui_7adb151fa1')">
                                <b-form-input v-model="employeeForm.phone"></b-form-input>
                            </b-form-group>
                        </b-col>
                        <b-col lg="2" md="6" sm="12">
                            <b-form-group>
                                <b-form-checkbox v-model="employeeForm.is_active" switch>{{$t('new_ui_89a4c18a46')}}</b-form-checkbox>
                            </b-form-group>
                        </b-col>
                        <b-col lg="3" md="12" sm="12" class="action-bar">
                            <b-button variant="primary" :disabled="savingEmployee" @click="saveEmployee">
                                {{employeeForm.id ? $t('new_ui_861cd35948') : $t('new_ui_5e3a3fdfce')}}
                            </b-button>
                            <b-button v-if="employeeForm.id" variant="outline-secondary" @click="resetEmployeeForm">{{$t('new_ui_e776b0209b')}}</b-button>
                        </b-col>
                    </b-row>
                </b-card>

                <b-card>
                    <b-row class="mb-3">
                        <b-col lg="4" md="6" sm="12">
                            <b-form-input v-model="employeeSearch" :placeholder="$t('new_ui_0b084c0bbf')"></b-form-input>
                        </b-col>
                    </b-row>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>{{$t('new_ui_130fe1f9a1')}}</th>
                                <th>{{$t('new_ui_29f2692bb4')}}</th>
                                <th>{{$t('new_ui_760c65a1fa')}}</th>
                                <th>{{$t('new_ui_79d182d3f9')}}</th>
                                <th>{{$t('new_ui_8fb90959f0')}}</th>
                                <th>{{$t('new_ui_62e5021947')}}</th>
                                <th>{{$t('new_ui_d8aa5e1e93')}}</th>
                                <th>{{$t('new_ui_557f737dff')}}</th>
                                <th>{{$t('new_ui_d637040114')}}</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-if="!filteredEmployeeRows.length">
                                <td colspan="10" class="text-center text-muted">{{$t('new_ui_0947e763a1')}}</td>
                            </tr>
                            <tr v-for="row in filteredEmployeeRows" :key="row.id">
                                <td>{{row.name}}</td>
                                <td>{{row.code || '-'}}</td>
                                <td>{{row.phone || '-'}}</td>
                                <td>
                                    <span v-if="row.open_cycle">{{row.open_cycle.Ref}} ({{formatNumber(row.open_cycle.GrandTotal)}})</span>
                                    <span v-else class="text-muted">-</span>
                                </td>
                                <td>{{row.cycles_count}}</td>
                                <td>{{formatNumber(row.total_purchases)}}</td>
                                <td>{{formatNumber(row.total_deducted)}}</td>
                                <td>{{formatNumber(row.total_remaining)}}</td>
                                <td>
                                    <span :class="row.is_active ? 'badge badge-success' : 'badge badge-secondary'">
                                        {{row.is_active ? $t('new_ui_89a4c18a46') : $t('new_ui_a7ab0b32ed')}}
                                    </span>
                                </td>
                                <td class="actions">
                                    <b-button size="sm" variant="outline-info" @click="showEmployeeAccount(row)">{{$t('new_ui_ba9454f411')}}</b-button>
                                    <b-button size="sm" variant="outline-primary" @click="editEmployee(row)">{{$t('new_ui_b4f76c3aa2')}}</b-button>
                                    <b-button size="sm" variant="outline-danger" @click="deleteEmployee(row)">{{$t('new_ui_2d2bbdc2d6')}}</b-button>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </b-card>
            </b-tab>
        </b-tabs>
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
            activeTab: 0,
            employeeRows: [],
            employeeSearch: "",
            savingEmployee: false,
            employeeForm: { id: null, name: "", code: "", phone: "", is_active: true },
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
                employee_id: null,
                month: currentMonth,
                warehouse_id: "",
                notes: ""
            },
            filter: {
                search: "",
                employee_id: null,
                month: currentMonth,
                status: ""
            },
            serverParams: {
                page: 1,
                sort: { field: "id", type: "desc" }
            },
            statusOptions: [
                { value: "", text: this.$t('new_ui_11fdef2dc5') },
                { value: "open", text: this.$t('new_ui_85e181e218') },
                { value: "approved", text: this.$t('new_ui_b9e290a250') }
            ]
        };
    },
    computed: {
        columns() {
            return [
                { label: this.$t('new_ui_d249c7b6df'), field: "Ref" },
                { label: this.$t('new_ui_130fe1f9a1'), field: "employee_name" },
                { label: this.$t('new_ui_29f2692bb4'), field: "employee_code" },
                { label: this.$t('new_ui_b1472f66e2'), field: "month" },
                { label: this.$t('new_ui_01d5584274'), field: "warehouse_name" },
                { label: this.$t('new_ui_413c51af19'), field: "GrandTotal", type: "decimal" },
                { label: this.$t('new_ui_d8aa5e1e93'), field: "salary_deducted_amount", type: "decimal" },
                { label: this.$t('new_ui_557f737dff'), field: "salary_remaining_amount", type: "decimal" },
                { label: this.$t('new_ui_d637040114'), field: "status" },
                { label: this.$t('new_ui_732b0b6afc'), field: "actions", sortable: false }
            ];
        },
        filteredEmployeeRows() {
            const term = this.employeeSearch.trim();
            if (!term) {
                return this.employeeRows;
            }
            return this.employeeRows.filter(row =>
                [row.name, row.code, row.phone].some(value => String(value || "").includes(term))
            );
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
                employee_id: this.filter.employee_id || "",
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
            if (!this.account.employee_id || !this.account.warehouse_id) {
                this.toast(this.$t('new_ui_97955abb89'), "warning");
                return;
            }
            this.saving = true;
            NProgress.start();
            axios.post("employee-purchases", this.account).then(response => {
                return this.loadAccount(response.data.id);
            }).then(() => this.loadAccounts()).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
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
            if (confirm(this.$t('new_ui_ec579e736f'))) {
                axios.post("employee-purchases/" + this.selectedAccount.id + "/details/" + detail.id + "/return")
                    .then(() => this.loadAccount(this.selectedAccount.id));
            }
        },
        reopenAccount() {
            if (!confirm(this.$t('new_ui_5d087393f8'))) {
                return;
            }
            axios.post("employee-purchases/" + this.selectedAccount.id + "/reopen")
                .then(() => this.loadAccount(this.selectedAccount.id))
                .then(() => this.loadAccounts())
                .catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        approveAccount() {
            if (!confirm(this.$t('new_ui_c05162062f'))) {
                return;
            }
            axios.post("employee-purchases/" + this.selectedAccount.id + "/approve", {
                salary_deducted_amount: this.salary_deducted_amount
            })
                .then(() => this.loadAccount(this.selectedAccount.id))
                .then(() => this.loadAccounts())
                .catch(error => this.toast(this.errorMessage(error), "danger"));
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
                this.salaryDeductionMessage = this.$t('new_ui_c107252b0a');
                this.salaryDeductionVariant = "success";
                this.toast(this.$t('new_ui_c107252b0a'), "success");
            }).then(() => this.loadAccounts()).catch(error => {
                const message = this.errorMessage(error);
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
                        <td>${this.escapeHtml(detail.color || "-")}</td>
                        <td>${this.escapeHtml(detail.size || "-")}</td>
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
                            <h2>${this.$t('new_ui_bfd1a4fad0')}</h2>
                            <p>0529007337 / 0597979072</p>
                            <p>www.tajmahal.ps</p>
                        </div>
                        <table class="meta-table">
                            <tr>
                                <td><span>${this.$t('new_ui_58935da43b')}</span><strong>${this.escapeHtml(invoiceAccount.Ref || "")}</strong></td>
                                <td><span>${this.$t('new_ui_130fe1f9a1')}</span><strong>${this.escapeHtml(invoiceAccount.employee_name || "")}</strong></td>
                            </tr>
                            <tr>
                                <td><span>${this.$t('new_ui_29f2692bb4')}</span><strong>${this.escapeHtml(invoiceAccount.employee_code || "-")}</strong></td>
                                <td><span>${this.$t('new_ui_b1472f66e2')}</span><strong>${this.escapeHtml(invoiceAccount.month || "-")}</strong></td>
                            </tr>
                            <tr>
                                <td><span>${this.$t('new_ui_01d5584274')}</span><strong>${this.escapeHtml(invoiceAccount.warehouse_name || "-")}</strong></td>
                                <td><span>${this.$t('new_ui_d637040114')}</span><strong>${invoiceAccount.status === "approved" ? this.$t('new_ui_1cef0c8b33') : this.$t('new_ui_a036c9dfe3')}</strong></td>
                            </tr>
                        </table>
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>${this.$t('new_ui_2a4bfa9d9d')}</th>
                                    <th>${this.$t('new_ui_bd59217a38')}</th>
                                    <th>${this.$t('new_ui_560dc7aa21')}</th>
                                    <th>${this.$t('new_ui_a95134401a')}</th>
                                    <th>${this.$t('new_ui_b6aa0c7d7a')}</th>
                                    <th>${this.$t('new_ui_57092dd218')}</th>
                                    <th>${this.$t('new_ui_1e0455cba6')}</th>
                                </tr>
                            </thead>
                            <tbody>${rows || `<tr><td colspan="7">${this.$t('new_ui_7963aab887')}</td></tr>`}</tbody>
                        </table>
                        <table class="summary-table">
                            <tr><th>${this.$t('new_ui_4f0372c730')}</th><td>${this.formatNumber(invoiceAccount.subtotal)}</td></tr>
                            <tr><th>${this.$t('new_ui_a9e08f4878')}</th><td>${this.formatNumber(invoiceAccount.discount_total)}</td></tr>
                            <tr><th>${this.$t('new_ui_413c51af19')}</th><td>${this.formatNumber(invoiceAccount.GrandTotal)}</td></tr>
                            <tr><th>${this.$t('new_ui_40f058e3c4')}</th><td>${this.formatNumber(invoiceAccount.salary_deducted_amount)}</td></tr>
                            <tr><th>${this.$t('new_ui_557f737dff')}</th><td>${this.formatNumber(invoiceAccount.salary_remaining_amount)}</td></tr>
                        </table>
                        <div class="print-footer">${this.$t('new_ui_98c6011677')}</div>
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
                            @page { size: auto; margin: 2mm 0.13in; }
                            html, body { width: auto; min-height: 0; margin: 0; padding: 0; direction: rtl; }
                            body { font-family: Arial, Tahoma, sans-serif; color: #111; }
                            * { box-sizing: border-box; }
                            .employee-print-invoice { width: 100%; max-width: 72mm; margin: 0 auto; padding: 0; direction: rtl; }
                            .print-header { text-align: center; border-bottom: 1px solid #111; padding-bottom: 4px; margin-bottom: 5px; }
                            .print-header img { width: 38mm; height: 24mm; object-fit: contain; display: block; margin: 0 auto 1mm; }
                            .print-header h2 { font-size: 15px; margin: 0 0 2px; line-height: 1.25; }
                            .print-header p { font-size: 10px; margin: 1px 0; line-height: 1.2; }
                            table { width: 100%; max-width: 100%; table-layout: fixed; border-collapse: collapse; }
                            .meta-table { margin: 5px 0; }
                            .items-table,
                            .summary-table { margin-top: 5px; }
                            td, th { border: 1px solid #111; padding: 3px 2px; text-align: center; font-size: 9px; line-height: 1.25; vertical-align: middle; overflow-wrap: anywhere; word-break: normal; } .items-table td, .items-table th { padding: 3px 1px; font-size: 9px; } .items-table th:nth-child(1) { width: 24%; } .items-table th:nth-child(2), .items-table th:nth-child(3) { width: 10%; } .items-table th:nth-child(4) { width: 12%; } .items-table th:nth-child(5), .items-table th:nth-child(6) { width: 14%; } .items-table th:nth-child(7) { width: 16%; } .items-table td:nth-child(n+4), .summary-table td { direction: ltr; } tr { break-inside: avoid; page-break-inside: avoid; } .items-table thead { display: table-header-group; }
                            th { background: #fff; color: #000; font-weight: 900; }
                            .meta-table td span { display: block; color: #000; font-size: 12px; text-align: right; line-height: 1.25; font-weight: 900; }
                            td strong { display: block; font-size: 10px; margin-top: 1px; text-align: right; line-height: 1.2; }
                            .summary-table th { text-align: right; width: 70%; }
                            .summary-table td { width: 30%; font-weight: bold; }
                            .print-footer { text-align: center; margin-top: 5px; border-top: 1px dashed #111; padding-top: 4px; font-size: 10px; }
                            @media print {
                                html, body { width: auto; height: auto; overflow: visible; }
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
            return { held: this.$t('new_ui_5a187bc9da'), returned: this.$t('new_ui_242e447dac'), removed: this.$t('new_ui_2a51af2018') }[status] || status;
        },
        detailVariant(status) {
            return { held: "primary", returned: "warning", removed: "danger" }[status] || "secondary";
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        employeeLabel(employee) {
            return employee.code ? employee.name + " - " + employee.code : employee.name;
        },
        loadEmployees() {
            return axios.get("employee-purchase-employees").then(response => {
                this.employeeRows = response.data.employees || [];
            });
        },
        saveEmployee() {
            if (!this.employeeForm.name.trim()) {
                this.toast(this.$t('new_ui_073d25e844'), "warning");
                return;
            }
            if (!String(this.employeeForm.code || "").trim()) {
                this.toast(this.$t('new_ui_fc57a58f05'), "warning");
                return;
            }
            if (!String(this.employeeForm.phone || "").trim()) {
                this.toast(this.$t('new_ui_1c085e71e0'), "warning");
                return;
            }
            this.savingEmployee = true;
            const request = this.employeeForm.id
                ? axios.put("employee-purchase-employees/" + this.employeeForm.id, this.employeeForm)
                : axios.post("employee-purchase-employees", this.employeeForm);
            request.then(() => {
                this.toast(this.employeeForm.id ? this.$t('new_ui_47ca1dcf20') : this.$t('new_ui_f70c91aa28'), "success");
                this.resetEmployeeForm();
                return Promise.all([this.loadEmployees(), this.loadElements(), this.loadAccounts()]);
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.savingEmployee = false;
            });
        },
        editEmployee(row) {
            this.employeeForm = {
                id: row.id,
                name: row.name,
                code: row.code || "",
                phone: row.phone || "",
                is_active: row.is_active
            };
            window.scrollTo({ top: 0, behavior: "smooth" });
        },
        deleteEmployee(row) {
            if (!window.confirm(this.$t('new_ui_996bd330e5') + row.name + this.$t('new_ui_98bd1998d8'))) {
                return;
            }
            axios.delete("employee-purchase-employees/" + row.id).then(() => {
                this.toast(this.$t('new_ui_aa42c6ad15'), "success");
                return Promise.all([this.loadEmployees(), this.loadElements(), this.loadAccounts()]);
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetEmployeeForm() {
            this.employeeForm = { id: null, name: "", code: "", phone: "", is_active: true };
        },
        // All of one employee's cycles, across every month.
        showEmployeeAccount(row) {
            this.filter.employee_id = row.id;
            this.filter.month = "";
            this.filter.status = "";
            this.filter.search = "";
            this.serverParams.page = 1;
            this.activeTab = 0;
            this.loadAccounts();
        },
        // The global axios interceptor (main.js) rejects with the response body itself.
        errorMessage(error) {
            const data = error && error.response ? error.response.data : error;
            if (data && typeof data === "object") {
                if (data.errors) {
                    const firstKey = Object.keys(data.errors)[0];
                    const first = data.errors[firstKey];
                    return Array.isArray(first) ? first[0] : first;
                }
                if (data.message) {
                    return data.message;
                }
            }
            return this.$t('new_ui_9a42bd2220');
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
                    title: variant === "success" ? this.$t('new_ui_2eb748dcb5') : this.$t('new_ui_a448590684'),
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

<style>
/* Keep both employee-purchase tab labels white, active or inactive. */
.employee-purchases-page .nav-tabs .nav-item .nav-link,
.employee-purchases-page .nav-tabs .nav-item .nav-link:not(.disabled),
.employee-purchases-page .nav-tabs .nav-item .nav-link.active,
.employee-purchases-page .nav-tabs .nav-item .nav-link:hover,
.employee-purchases-page .nav-tabs .nav-item .nav-link:focus {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    opacity: 1 !important;
}
</style>
