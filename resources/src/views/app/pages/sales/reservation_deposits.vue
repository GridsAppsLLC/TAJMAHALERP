<template>
    <div class="main-content reservation-deposits-page">
        <breadcumb :page="$t('new_ui_faebe31a7d')" :folder="$t('Sales')"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_ba3add1420')">
                        <b-form-input v-model="filter.search" @keyup.enter="loadDeposits" :placeholder="$t('new_ui_1685ba052e')"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_d637040114')">
                        <b-form-select v-model="filter.status" :options="statusOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_ea898d3fa5')">
                        <b-form-input type="date" v-model="filter.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="loadDeposits">{{$t('new_ui_ba3add1420')}}</b-button>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="outline-danger" @click="resetFilter">{{$t('new_ui_000bc07ce3')}}</b-button>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-button block variant="success" @click="openAddDeposit">{{$t('new_ui_eac38e7f07')}}</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card>
            <div
                v-show="showTopScrollbar"
                ref="topScrollbar"
                class="deposits-top-scrollbar"
                role="region"
                :aria-label="$t('new_ui_865491a2c5')"
                @scroll="syncTableFromTop"
            >
                <div class="deposits-top-scrollbar-spacer" :style="{ width: tableScrollWidth + 'px' }"></div>
            </div>
            <div ref="depositsTable">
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
                            <b-button size="sm" variant="outline-info" @click="openDeposit(props.row)">{{$t('new_ui_3c77984f2d')}}</b-button>
                            <b-button v-if="props.row.status === 'active'" size="sm" variant="outline-danger" @click="refundDeposit(props.row)">{{$t('new_ui_cd14a163d7')}}</b-button>
                        </span>
                        <span v-else>{{props.formattedRow[props.column.field]}}</span>
                    </template>
                </vue-good-table>
            </div>
        </b-card>

        <b-modal id="deposit-details" :title="$t('new_ui_54528261be')" size="lg" hide-footer>
            <div v-if="selectedDeposit">
                <b-row>
                    <b-col md="6"><strong>{{$t('new_ui_8743bd9feb')}}</strong> {{selectedDeposit.Ref}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_c6b254bc83')}}</strong> {{selectedDeposit.reservation_ref || '-'}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_17cee9fd44')}}</strong> {{selectedDeposit.client_name}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_6e9e9810aa')}}</strong> {{selectedDeposit.client_phone}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_03e5a03f22')}}</strong> {{formatNumber(selectedDeposit.amount)}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_80e0b0b9b7')}}</strong> {{statusLabel(selectedDeposit.status)}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_737ef05a60')}}</strong> {{selectedDeposit.received_by_name || '-'}}</b-col>
                    <b-col md="6"><strong>{{$t('new_ui_c70729a1b9')}}</strong> {{selectedDeposit.paid_at || '-'}}</b-col>
                </b-row>
                <hr>
                <div class="d-flex justify-content-between flex-wrap align-items-center">
                    <h5>{{historyLabel('title')}} — {{selectedDeposit.root_ref}}</h5>
                    <b-button size="sm" variant="outline-primary" @click="printHistory">{{historyLabel('print')}}</b-button>
                </div>
                <p>{{historyLabel('original')}}: {{selectedDeposit.original_amount == null ? historyLabel('unknown') : selectedDeposit.original_amount}} | {{historyLabel('balance')}}: {{selectedDeposit.history_balance}}</p>
                <p v-if="!selectedDeposit.history_complete" class="text-warning">{{historyLabel('incomplete')}}</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th v-for="key in ['date','action','amount','balance','sale','actor']" :key="key">{{historyLabel(key)}}</th></tr></thead>
                        <tbody><tr v-for="event in selectedDeposit.history_events || []" :key="event.id">
                            <td>{{event.created_at}}</td><td>{{historyLabel(event.action)}}</td><td>{{event.amount}}</td><td>{{event.balance_after}}</td><td>{{event.sale_ref || '-'}}</td><td>{{event.actor || '-'}}</td>
                        </tr></tbody>
                    </table>
                </div>
                <h5>{{$t('new_ui_59d63bad0e')}}</h5>
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>{{$t('new_ui_15cf94ac2d')}}</th>
                        <th>{{$t('new_ui_d79fe04a04')}}</th>
                        <th>{{$t('new_ui_d94d702d83')}}</th>
                        <th>{{$t('new_ui_4806563404')}}</th>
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

        <b-modal id="add-deposit" :title="$t('new_ui_1c9ed3320f')" size="lg" hide-footer>
            <b-form @submit.prevent="saveDeposit">
                <b-row>
                    <b-col md="6">
                        <b-form-group :label="$t('new_ui_13d8519b88')">
                            <b-form-input
                                v-model="depositForm.client_name"
                                @input="onClientTyping"
                                @focus="focusClientSearch"
                                required
                            ></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col md="6">
                        <b-form-group :label="$t('new_ui_760c65a1fa')">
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
                        <b-form-group :label="$t('new_ui_070521f0f9')">
                            <b-form-input type="number" min="0.01" step="0.01" v-model.number="depositForm.amount" required></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col md="6">
                        <b-form-group :label="$t('new_ui_c37662744b')">
                            <b-form-select v-model="depositForm.Reglement" :options="paymentOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col md="12">
                        <b-form-group :label="$t('new_ui_4806563404')">
                            <b-form-textarea rows="3" v-model="depositForm.notes"></b-form-textarea>
                        </b-form-group>
                    </b-col>
                </b-row>
                <div class="text-left">
                    <b-button variant="secondary" @click="$bvModal.hide('add-deposit')">{{$t('new_ui_e776b0209b')}}</b-button>
                    <b-button type="submit" variant="success" :disabled="savingDeposit">
                        {{savingDeposit ? $t('new_ui_898769fc46') : $t('new_ui_1f8c8fd6df')}}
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
            tableScrollWidth: 0,
            showTopScrollbar: false,
            tableScrollElement: null,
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
                { value: "Cash", text: this.$t('new_ui_c1e277a758') },
                { value: "Credit card", text: this.$t('new_ui_2a1dc8c70b') },
                { value: "Cheque", text: this.$t('new_ui_687e70f84c') }
            ],
            statusOptions: [
                { value: "", text: this.$t('new_ui_11fdef2dc5') },
                { value: "active", text: this.$t('new_ui_6f63796667') },
                { value: "used", text: this.$t('new_ui_3ad79ec650') },
                { value: "refunded", text: this.$t('new_ui_7b8e79f605') },
                { value: "canceled", text: this.$t('new_ui_91b1e14592') }
            ],
            columns: [
                { label: this.$t('new_ui_216b8c2bea'), field: "Ref" },
                { label: this.$t('new_ui_f1f68df99d'), field: "reservation_ref" },
                { label: this.$t('new_ui_13d8519b88'), field: "client_first_name" },
                { label: this.$t('new_ui_cf0d23005e'), field: "client_family_name" },
                { label: this.$t('new_ui_760c65a1fa'), field: "client_phone" },
                { label: this.$t('new_ui_dd660c3a59'), field: "amount", type: "decimal" },
                { label: this.$t('new_ui_e6767f095f'), field: "reservation_total", type: "decimal" },
                { label: this.$t('new_ui_557f737dff'), field: "remaining_amount", type: "decimal" },
                { label: this.$t('new_ui_ea898d3fa5'), field: "paid_date" },
                { label: this.$t('new_ui_0dff3592bc'), field: "paid_time" },
                { label: this.$t('new_ui_0d8be0fd37'), field: "received_by_name" },
                { label: this.$t('new_ui_d637040114'), field: "status" },
                { label: this.$t('new_ui_732b0b6afc'), field: "actions", sortable: false }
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
                this.$nextTick(this.setupTableScrollbars);
            }).finally(() => NProgress.done());
        },
        setupTableScrollbars() {
            const tableRoot = this.$refs.depositsTable;
            const tableScrollElement = tableRoot
                ? tableRoot.querySelector(".vgt-responsive")
                : null;

            if (this.tableScrollElement && this.tableScrollElement !== tableScrollElement) {
                this.tableScrollElement.removeEventListener("scroll", this.syncTopFromTable);
            }

            this.tableScrollElement = tableScrollElement;
            if (!tableScrollElement) {
                this.tableScrollWidth = 0;
                this.showTopScrollbar = false;
                return;
            }

            tableScrollElement.removeEventListener("scroll", this.syncTopFromTable);
            tableScrollElement.addEventListener("scroll", this.syncTopFromTable);
            this.tableScrollWidth = tableScrollElement.scrollWidth;
            this.showTopScrollbar = tableScrollElement.scrollWidth > tableScrollElement.clientWidth;

            this.$nextTick(() => {
                if (this.$refs.topScrollbar) {
                    this.$refs.topScrollbar.scrollLeft = tableScrollElement.scrollLeft;
                }
            });
        },
        syncTableFromTop(event) {
            if (this.tableScrollElement) {
                this.tableScrollElement.scrollLeft = event.target.scrollLeft;
            }
        },
        syncTopFromTable(event) {
            if (this.$refs.topScrollbar) {
                this.$refs.topScrollbar.scrollLeft = event.target.scrollLeft;
            }
        },
        historyLabel(key){
var ar=String(this.$i18n.locale).toLowerCase().indexOf('ar')===0;
var labels={title:['كشف حساب العربون','Deposit statement'],original:['المبلغ الأصلي','Original amount'],balance:['الرصيد المتبقي','Remaining balance'],incomplete:['السجل التاريخي غير مكتمل؛ لا يمكن تأكيد المبلغ الأصلي.','Historical record incomplete; original receipt amount cannot be verified.'],unknown:['غير مؤكد','Unverified'],action:['الحركة','Movement'],date:['التاريخ','Date'],amount:['القيمة','Amount'],sale:['الفاتورة','Invoice'],actor:['الموظف','Employee'],print:['طباعة كشف العربون','Print deposit statement'],received:['استلام','Received'],opening:['رصيد افتتاحي موثق عند بدء التتبع','Opening balance at start of tracking'],adjusted:['تعديل','Adjustment'],used:['استخدام','Used'],refunded:['استرداد','Refunded']};
return labels[key]?labels[key][ar?0:1]:key;
},
        printHistory(){
var d=this.selectedDeposit;
if(!d)return;
var popup=window.open('','_blank','width=800,height=700');
if(!popup){if(this.$bvToast)this.$bvToast.toast(this.historyLabel('print'),{variant:'warning'});return;}
popup.opener=null;
var doc=popup.document;
doc.title=this.historyLabel('title')+' '+d.root_ref;
doc.documentElement.dir=String(this.$i18n.locale).toLowerCase().indexOf('ar')===0?'rtl':'ltr';
var style=doc.createElement('style');
style.textContent='*{box-sizing:border-box} body{font:12px Arial,sans-serif;color:#000;margin:12px auto;padding:0;width:calc(100% - 16px);max-width:72mm;overflow-wrap:anywhere} h1{font-size:16px;font-weight:700;text-align:center;margin:0 0 8px} p{margin:4px 0} .movement{border-top:1px solid #000;padding:5px 0;break-inside:avoid;page-break-inside:avoid} .movement dl{margin:0} .movement dt{font-weight:700;color:#000;margin:3px 0 0} .movement dd{margin:0} @page{size:portrait;margin:3mm} @media print{body{width:100%;margin:0 auto;padding:0;max-width:72mm}}';
// Print margins are defined in the document, not browser history.
style.textContent += '@page{margin-left:0.13in;margin-right:0.13in} @media print{body{margin-left:0;margin-right:0}}';
doc.head.appendChild(style);
var add=function(parent,tag,value){var el=doc.createElement(tag);el.textContent=value==null?'—':String(value);parent.appendChild(el);return el;};
add(doc.body,'h1',this.historyLabel('title')+' — '+(d.root_ref||d.Ref));
add(doc.body,'p',this.$t('new_ui_17cee9fd44')+' '+(d.client_name||''));
add(doc.body,'p',this.$t('new_ui_c70729a1b9')+' '+(d.paid_at||''));
add(doc.body,'p',this.historyLabel('original')+': '+(d.original_amount==null?this.historyLabel('unknown'):d.original_amount));
add(doc.body,'p',this.historyLabel('balance')+': '+d.history_balance);
if(!d.history_complete)add(doc.body,'p',this.historyLabel('incomplete'));
var self=this;
(d.history_events||[]).forEach(function(event){
    var movement=doc.createElement('section');
    movement.className='movement';
    doc.body.appendChild(movement);
    var fields=doc.createElement('dl');
    movement.appendChild(fields);
    var values=[event.created_at,self.historyLabel(event.action),event.amount,event.balance_after,event.sale_ref,event.actor];
    ['date','action','amount','balance','sale','actor'].forEach(function(key,index){
        add(fields,'dt',self.historyLabel(key));
        add(fields,'dd',values[index]);
    });
});
popup.focus();
popup.print();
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
                    this.$bvToast && this.$bvToast.toast(this.$t('new_ui_69ca834547'), { variant: "success" });
                })
                .catch(error => {
                    const message = error.response && error.response.data && error.response.data.message
                        ? error.response.data.message
                        : this.$t('new_ui_1bffd384e6');
                    this.$bvToast && this.$bvToast.toast(message, { variant: "danger" });
                })
                .finally(() => {
                    this.savingDeposit = false;
                });
        },
        refundDeposit(row) {
            const reason = prompt(this.$t('new_ui_0a279cd32f'));
            if (!reason) {
                return;
            }
            axios.post("reservation-deposits/" + row.id + "/refund", { refund_reason: reason })
                .then(() => this.loadDeposits())
                .catch(error => {
                    const message = error.response && error.response.data && error.response.data.message
                        ? error.response.data.message
                        : this.$t('new_ui_905141a000');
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
                active: this.$t('new_ui_6f63796667'),
                used: this.$t('new_ui_3ad79ec650'),
                refunded: this.$t('new_ui_7b8e79f605'),
                canceled: this.$t('new_ui_91b1e14592')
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
    },
    mounted() {
        window.addEventListener("resize", this.setupTableScrollbars);
        this.$nextTick(this.setupTableScrollbars);
    },
    beforeDestroy() {
        window.removeEventListener("resize", this.setupTableScrollbars);
        if (this.tableScrollElement) {
            this.tableScrollElement.removeEventListener("scroll", this.syncTopFromTable);
        }
        clearTimeout(this.clientSearchTimer);
    }
};
</script>

<style scoped>
.reservation-deposits-page .btn {
    margin-left: 4px;
}
.deposits-top-scrollbar {
    width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    margin-bottom: 8px;
}
.deposits-top-scrollbar-spacer {
    height: 1px;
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
