<template>
    <div class="main-content reservation-deposits-page">
        <breadcumb page="العربونات" :folder="$t('Sales')"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="بحث">
                        <b-form-input v-model="filter.search" @keyup.enter="loadDeposits" placeholder="الاسم، الهاتف، رقم العربون أو رقم الحجز"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الحالة">
                        <b-form-select v-model="filter.status" :options="statusOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="تاريخ الدفع">
                        <b-form-input type="date" v-model="filter.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="loadDeposits">بحث</b-button>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="outline-danger" @click="resetFilter">إعادة ضبط</b-button>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-button block variant="success" @click="openAddDeposit">إضافة عربون</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card>
            <vue-good-table
                mode="remote"
                :columns="columns"
                :rows="deposits"
                :totalRows="totalRows"
                :search-options="{ enabled: false }"
                :pagination-options="{ enabled: true, mode: 'records', nextLabel: 'next', prevLabel: 'prev' }"
                :styleClass="'order-table vgt-table'"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
            >
                <template slot="table-row" slot-scope="props">
                    <span v-if="props.column.field === 'status'">
                        <span :class="'badge badge-' + statusVariant(props.row.status)">{{statusLabel(props.row.status)}}</span>
                    </span>
                    <span v-else-if="props.column.field === 'reservation_ref'">{{props.row.reservation_ref || '-'}}</span>
                    <span v-else-if="props.column.field === 'actions'">
                        <b-button size="sm" variant="outline-info" @click="openDeposit(props.row)">عرض</b-button>
                        <b-button v-if="props.row.status === 'active'" size="sm" variant="outline-danger" @click="refundDeposit(props.row)">إرجاع</b-button>
                    </span>
                    <span v-else>{{props.formattedRow[props.column.field]}}</span>
                </template>
            </vue-good-table>
        </b-card>

        <b-modal id="deposit-details" title="تفاصيل العربون" size="lg" hide-footer>
            <div v-if="selectedDeposit">
                <b-row>
                    <b-col md="6"><strong>رقم العربون:</strong> {{selectedDeposit.Ref}}</b-col>
                    <b-col md="6"><strong>رقم الحجز:</strong> {{selectedDeposit.reservation_ref || '-'}}</b-col>
                    <b-col md="6"><strong>الزبون:</strong> {{selectedDeposit.client_name}}</b-col>
                    <b-col md="6"><strong>الهاتف:</strong> {{selectedDeposit.client_phone}}</b-col>
                    <b-col md="6"><strong>المبلغ:</strong> {{formatNumber(selectedDeposit.amount)}}</b-col>
                    <b-col md="6"><strong>الحالة:</strong> {{statusLabel(selectedDeposit.status)}}</b-col>
                    <b-col md="6"><strong>المستلم:</strong> {{selectedDeposit.received_by_name || '-'}}</b-col>
                    <b-col md="6"><strong>وقت الدفع:</strong> {{selectedDeposit.paid_at || '-'}}</b-col>
                </b-row>
                <hr>
                <h5>سجل الحركة</h5>
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>الحركة</th>
                        <th>المستخدم</th>
                        <th>التاريخ</th>
                        <th>ملاحظات</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="(log, index) in selectedDeposit.logs || []" :key="index">
                        <td>{{log.action}}</td>
                        <td>{{log.user_name || '-'}}</td>
                        <td>{{log.created_at}}</td>
                        <td>{{log.notes || '-'}}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-modal>

        <b-modal id="add-deposit" title="إضافة عربون بدون حجز" size="lg" hide-footer>
            <b-form @submit.prevent="saveDeposit">
                <b-row>
                    <b-col md="6">
                        <b-form-group label="اسم الزبون">
                            <b-form-input
                                v-model="depositForm.client_name"
                                @input="onClientTyping"
                                @focus="focusClientSearch"
                                required
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col md="6">
                        <b-form-group label="الهاتف">
                            <b-form-input
                                v-model="depositForm.client_phone"
                                @input="onClientTyping"
                                @focus="focusClientSearch"
                                required
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col md="12" v-if="showClientSuggestions && clientSuggestions.length">
                        <div class="client-suggestions">
                            <button
                                type="button"
                                class="client-suggestion"
                                v-for="client in clientSuggestions"
                                :key="client.id"
                                @click="selectClient(client)"
                            >
                                <strong>{{client.name}}</strong>
                                <span>{{client.phone || client.phone2 || '-'}}</span>
                                <small v-if="client.code">#{{client.code}}</small>
                            </button>
                        </div>
                    </b-col>
                    <b-col md="6">
                        <b-form-group label="المبلغ">
                            <b-form-input type="number" min="0.01" step="0.01" v-model.number="depositForm.amount" required></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col md="6">
                        <b-form-group label="طريقة الدفع">
                            <b-form-select v-model="depositForm.Reglement" :options="paymentOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col md="12">
                        <b-form-group label="ملاحظات">
                            <b-form-textarea rows="3" v-model="depositForm.notes"></b-form-textarea>
                        </b-form-group>
                    </b-col>
                </b-row>
                <div class="text-left">
                    <b-button variant="secondary" @click="$bvModal.hide('add-deposit')">إلغاء</b-button>
                    <b-button type="submit" variant="success" :disabled="savingDeposit">
                        {{savingDeposit ? 'جاري الحفظ...' : 'حفظ العربون'}}
                    </b-button>
                </div>
            </b-form>
        </b-modal>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: { title: "Reservation Deposits" },
    data() {
        return {
            deposits: [],
            selectedDeposit: null,
            totalRows: 0,
            serverParams: {
                sort: { field: "id", type: "desc" },
                page: 1,
                perPage: 25
            },
            filter: { search: "", status: "", date: "" },
            savingDeposit: false,
            clients: [],
            showClientSuggestions: false,
            clientSearchTimer: null,
            depositForm: {
                client_id: null,
                client_name: "",
                client_phone: "",
                amount: null,
                Reglement: "Cash",
                notes: ""
            },
            paymentOptions: [
                { value: "Cash", text: "كاش" },
                { value: "Credit card", text: "بطاقة" },
                { value: "Cheque", text: "شيك" }
            ],
            statusOptions: [
                { value: "", text: "الكل" },
                { value: "active", text: "فعال" },
                { value: "used", text: "تم استخدامه" },
                { value: "refunded", text: "تم إرجاعه" },
                { value: "canceled", text: "ملغي" }
            ],
            columns: [
                { label: "رقم العربون", field: "Ref" },
                { label: "رقم الحجز", field: "reservation_ref" },
                { label: "اسم الزبون", field: "client_first_name" },
                { label: "اسم العائلة", field: "client_family_name" },
                { label: "الهاتف", field: "client_phone" },
                { label: "العربون", field: "amount", type: "decimal" },
                { label: "إجمالي الحجز", field: "reservation_total", type: "decimal" },
                { label: "المتبقي", field: "remaining_amount", type: "decimal" },
                { label: "تاريخ الدفع", field: "paid_date" },
                { label: "وقت الدفع", field: "paid_time" },
                { label: "الكاشير", field: "received_by_name" },
                { label: "الحالة", field: "status" },
                { label: "الإجراءات", field: "actions", sortable: false }
            ]
        };
    },
    computed: {
        clientSuggestions() {
            const search = [
                this.depositForm.client_name,
                this.depositForm.client_phone
            ].join(" ").trim().toLowerCase();

            if (search.length < 2) {
                return [];
            }

            const words = search.split(/\s+/).filter(Boolean);
            return this.clients
                .filter(client => {
                    const haystack = [
                        client.name,
                        client.phone,
                        client.phone2,
                        client.code
                    ].join(" ").toLowerCase();
                    return words.every(word => haystack.includes(word));
                })
                .slice(0, 8);
        }
    },
    methods: {
        loadDeposits() {
            const params = new URLSearchParams({
                page: this.serverParams.page,
                limit: this.serverParams.perPage,
                SortField: this.serverParams.sort.field,
                SortType: this.serverParams.sort.type,
                search: this.filter.search || "",
                status: this.filter.status || "",
                date: this.filter.date || ""
            });
            NProgress.start();
            axios.get("reservation-deposits?" + params.toString()).then(response => {
                this.deposits = response.data.deposits || [];
                this.totalRows = response.data.totalRows || 0;
            }).finally(() => NProgress.done());
        },
        openDeposit(row) {
            axios.get("reservation-deposits/" + row.id).then(response => {
                this.selectedDeposit = response.data.deposit;
                this.$bvModal.show("deposit-details");
            });
        },
        openAddDeposit() {
            this.depositForm = {
                client_id: null,
                client_name: "",
                client_phone: "",
                amount: null,
                Reglement: "Cash",
                notes: ""
            };
            this.showClientSuggestions = false;
            this.loadClients();
            this.$bvModal.show("add-deposit");
        },
        loadClients(search = "") {
            axios.get("reservation-deposits/clients/search", { params: { search } }).then(response => {
                this.clients = response.data.clients || [];
            });
        },
        focusClientSearch() {
            this.showClientSuggestions = true;
            if (!this.clients.length) {
                this.loadClients(this.depositForm.client_name || this.depositForm.client_phone || "");
            }
        },
        onClientTyping() {
            this.depositForm.client_id = null;
            this.showClientSuggestions = true;
            clearTimeout(this.clientSearchTimer);
            const search = [this.depositForm.client_name, this.depositForm.client_phone].join(" ").trim();
            if (search.length < 2) {
                this.clients = [];
                return;
            }
            this.clientSearchTimer = setTimeout(() => this.loadClients(search), 250);
        },
        selectClient(client) {
            this.depositForm.client_id = client.id;
            this.depositForm.client_name = client.name || "";
            this.depositForm.client_phone = client.phone || client.phone2 || "";
            this.showClientSuggestions = false;
        },
        saveDeposit() {
            this.savingDeposit = true;
            axios.post("reservation-deposits", this.depositForm)
                .then(() => {
                    this.$bvModal.hide("add-deposit");
                    this.loadDeposits();
                    this.$bvToast && this.$bvToast.toast("تم حفظ العربون", { variant: "success" });
                })
                .catch(error => {
                    const message = error.response && error.response.data && error.response.data.message
                        ? error.response.data.message
                        : "تعذر حفظ العربون";
                    this.$bvToast && this.$bvToast.toast(message, { variant: "danger" });
                })
                .finally(() => {
                    this.savingDeposit = false;
                });
        },
        refundDeposit(row) {
            const reason = prompt("سبب إرجاع العربون");
            if (!reason) {
                return;
            }
            axios.post("reservation-deposits/" + row.id + "/refund", { refund_reason: reason })
                .then(() => this.loadDeposits())
                .catch(error => {
                    const message = error.response && error.response.data && error.response.data.message
                        ? error.response.data.message
                        : "تعذر إرجاع العربون";
                    this.$bvToast && this.$bvToast.toast(message, { variant: "danger" });
                });
        },
        resetFilter() {
            this.filter = { search: "", status: "", date: "" };
            this.loadDeposits();
        },
        onPageChange({ currentPage }) {
            this.serverParams.page = currentPage;
            this.loadDeposits();
        },
        onPerPageChange({ currentPerPage }) {
            this.serverParams.perPage = currentPerPage;
            this.serverParams.page = 1;
            this.loadDeposits();
        },
        onSortChange(params) {
            this.serverParams.sort = { field: params[0].field, type: params[0].type };
            this.loadDeposits();
        },
        statusLabel(status) {
            return {
                active: "فعال",
                used: "تم استخدامه",
                refunded: "تم إرجاعه",
                canceled: "ملغي"
            }[status] || status;
        },
        statusVariant(status) {
            return {
                active: "primary",
                used: "success",
                refunded: "warning",
                canceled: "secondary"
            }[status] || "secondary";
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        }
    },
    created() {
        this.loadDeposits();
    }
};
</script>

<style scoped>
.reservation-deposits-page .btn {
    margin-left: 4px;
}
.client-suggestions {
    border: 1px solid #d8d8d8;
    border-radius: 6px;
    margin-bottom: 12px;
    max-height: 210px;
    overflow-y: auto;
    background: #fff;
}
.client-suggestion {
    width: 100%;
    border: 0;
    border-bottom: 1px solid #eee;
    background: #fff;
    padding: 10px 12px;
    text-align: right;
    display: flex;
    justify-content: space-between;
    gap: 12px;
}
.client-suggestion:hover {
    background: #f7f7f7;
}
.client-suggestion small {
    color: #777;
}
</style>
