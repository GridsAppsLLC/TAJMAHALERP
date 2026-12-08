<template>
    <div class="main-content cash-additions-page">
        <breadcumb :page="$t('new_ui_d66f6eaba1')" :folder="$t('Takes')"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_2579ea4d75')">
                        <b-form-radio-group v-model="form.type" :options="movementTypeOptions" buttons button-variant="cash-movement" @change="onTypeChange"></b-form-radio-group>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_58935da43b')">
                        <b-input-group>
                            <b-form-input v-model="form.sale_ref" @keyup.enter="lookupSale"></b-form-input>
                            <b-input-group-append>
                                <b-button variant="outline-primary" @click="lookupSale">{{$t('new_ui_fe79250b3f')}}</b-button>
                            </b-input-group-append>
                        </b-input-group>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="form.type === 'deduction' ? $t('new_ui_41832f6edc') : $t('new_ui_ccddcd64fc')">
                        <b-form-input type="number" min="0" v-model.number="form.amount"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_7bf696118e')">
                        <b-form-input v-model="form.order_number"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="form.type === 'deduction' ? $t('new_ui_54ae9e86c6') : $t('new_ui_d700b15c05')">
                        <b-form-select v-model="form.reason" :options="reasonOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_d05f17815d')">
                        <b-form-input v-model="form.delivery_employee"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-form-group :label="$t('new_ui_4806563404')">
                        <b-form-textarea rows="2" v-model="form.notes"></b-form-textarea>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <div v-if="saleInfo.sale" class="sale-info mb-2" :class="{collected: saleInfo.collected}">
                        <div><strong>{{saleInfo.sale.Ref}}</strong> - {{saleInfo.sale.client_name}}</div>
                        <div>{{$t('new_ui_cff9f975a9')}} {{saleInfo.sale.GrandTotal}} {{$t('new_ui_0bf3bb2e78')}} {{saleInfo.sale.created_by || '-'}}</div>
                        <div v-if="saleInfo.collected">{{$t('new_ui_f63978541f')}} {{saleInfo.cash_addition.Ref}} - {{saleInfo.cash_addition.amount}} {{$t('new_ui_ca4c554bd8')}}</div>
                    </div>
                    <b-button variant="primary" :disabled="saving || saleInfo.collected" @click="save">
                        {{form.type === 'deduction' ? $t('new_ui_d31b501d89') : $t('new_ui_6c1c6a8b41')}}
                    </b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                <h5 class="mb-2">{{$t('new_ui_ff20972918')}}</h5>
                <b-button size="sm" variant="outline-primary" @click="resetReasonForm">{{$t('new_ui_4a5b0979ec')}}</b-button>
            </div>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_bcba8f1bb3')">
                        <b-form-select v-model="reasonForm.type" :options="movementTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="6" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_a3c81308ab')">
                        <b-form-input v-model="reasonForm.name"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="12" sm="12">
                    <b-button block variant="primary" @click="saveReason">{{reasonForm.id ? $t('new_ui_3bd203aba0') : $t('new_ui_7391dc5a27')}}</b-button>
                </b-col>
            </b-row>
            <div class="reason-list">
                <div v-for="reason in reasons" :key="reason.id" class="reason-item">
                    <span class="badge" :class="reason.type === 'deduction' ? 'badge-danger' : 'badge-success'">{{reason.type === 'deduction' ? $t('new_ui_754f1af477') : $t('new_ui_ea26c1bf94')}}</span>
                    <span>{{reason.name}}</span>
                    <div>
                        <b-button size="sm" variant="outline-secondary" @click="editReason(reason)">{{$t('new_ui_b4f76c3aa2')}}</b-button>
                        <b-button size="sm" variant="outline-danger" @click="deleteReason(reason)">{{$t('new_ui_2d2bbdc2d6')}}</b-button>
                    </div>
                </div>
            </div>
        </b-card>

        <b-card>
            <div v-show="showTopScrollbar" :class="{'d-flex': showTopScrollbar}" class="align-items-center mb-2" dir="ltr">
                <b-button type="button" size="sm" variant="outline-secondary" class="mr-1" :aria-label="horizontalScrollLabel('left')" @click="scrollTableBy(-1)">←</b-button>
                <div ref="topScrollbar" role="region" tabindex="0"
                     :aria-label="$t('new_ui_865491a2c5')" @scroll="syncTableFromTop"
                     style="flex:1;min-width:0;overflow-x:auto;overflow-y:hidden;min-height:12px">
                    <div :style="{width: tableScrollWidth + 'px', height: '1px'}"></div>
                </div>
                <b-button type="button" size="sm" variant="outline-secondary" class="ml-1" :aria-label="horizontalScrollLabel('right')" @click="scrollTableBy(1)">→</b-button>
            </div>
            <div ref="horizontalTable">
            <vue-good-table
                mode="remote"
                :columns="columns"
                :rows="cash_additions"
                :totalRows="totalRows"
                :search-options="{ enabled: true, placeholder: $t('Search_this_table') }"
                :pagination-options="{ enabled: true, mode: 'records', setCurrentPage: serverParams.page, nextLabel: 'next', prevLabel: 'prev' }"
                :styleClass="'order-table vgt-table'"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
            >
                <template slot="table-row" slot-scope="props">
                    <span v-if="props.column.field == 'type'">
                        <span :class="props.row.type == 'deduction' ? 'badge badge-danger' : 'badge badge-success'">{{props.row.type == 'deduction' ? $t('new_ui_754f1af477') : $t('new_ui_ea26c1bf94')}}</span>
                    </span>
                    <span v-else-if="props.column.field == 'signed_amount'" :class="props.row.type == 'deduction' ? 'text-danger' : 'text-success'">
                        {{props.row.type == 'deduction' ? '-' : '+'}}{{formatNumber(props.row.amount)}}
                    </span>
                    <span v-else-if="props.column.field == 'status'">
                        <span :class="props.row.status == 'active' ? 'badge badge-success' : 'badge badge-danger'">{{props.row.status == 'active' ? $t('new_ui_6f63796667') : $t('new_ui_91b1e14592')}}</span>
                    </span>
                    <span v-else-if="props.column.field == 'actions'">
                        <b-button size="sm" variant="outline-secondary" class="mr-1" @click="openEditHistory(props.row)">{{historyText('history')}}</b-button>
                        <span v-if="props.row.reservation_deposit_id" class="text-muted">{{$t('new_ui_062b2eee13')}}</span>
                        <template v-else-if="props.row.status == 'active'">
                            <b-button v-if="props.row.can_edit" size="sm" variant="outline-primary" class="mr-1" @click="openCashEdit(props.row)">{{$t('new_ui_b4f76c3aa2')}}</b-button>
                            <b-button size="sm" variant="outline-danger" @click="cancelCashAddition(props.row)">{{$t('new_ui_e776b0209b')}}</b-button>
                        </template>
                    </span>
                </template>
            </vue-good-table>
            </div>
            <div class="mt-3 font-weight-bold">{{$t('new_ui_88c6f01113')}} {{formatNumber(total_amount)}} {{$t('new_ui_ca4c554bd8')}}</div>
        </b-card>
        <b-modal id="cash-history-modal" :title="historyText('history')" hide-footer>
            <p v-if="historyLoading">{{historyText('loading')}}</p>
            <p v-else-if="historyError" class="text-danger">{{historyText('error')}}</p>
            <p v-else-if="!editHistory.length">{{historyText('empty')}}</p>
            <div v-for="entry in editHistory" :key="entry.id" class="border-bottom py-2">
                <strong>{{entry.created_at}} — {{entry.editor_name || entry.edited_by}}</strong>
                <div>{{historyText('before')}}: {{entry.before && entry.before.amount}}</div>
                <div>{{historyText('after')}}: {{entry.after && entry.after.amount}}</div>
                <div>{{historyText('reason')}}: {{entry.reason}}</div>
            </div>
        </b-modal>
        <b-modal id="cash-edit-modal" :title="$t('new_ui_b4f76c3aa2')" hide-footer :no-close-on-backdrop="editSaving">
            <form v-if="editForm" @submit.prevent="saveCashEdit">
                <p><strong>{{editForm.Ref}}</strong></p>
                <label>{{$t('new_ui_070521f0f9')}}</label>
                <input class="form-control mb-2" type="number" min="0.01" step="0.01" required v-model="editForm.amount">
                <label>{{$t('new_ui_a2e93da9b0')}}</label>
                <input class="form-control mb-2" maxlength="192" required v-model="editForm.reason">
                <label>{{$t('new_ui_4806563404')}}</label>
                <textarea class="form-control mb-2" maxlength="4000" v-model="editForm.notes"></textarea>
                <label>{{editReasonLabel()}}</label>
                <textarea class="form-control mb-3" required maxlength="1000" v-model="editForm.edit_reason"></textarea>
                <b-button type="submit" variant="primary" :disabled="editSaving">{{$t('new_ui_3bd203aba0')}}</b-button>
            </form>
        </b-modal>
    </div>
</template>

<script>
import NProgress from "nprogress";
import horizontalTableScroll from "../shared/horizontalTableScroll";
import {mapGetters} from "vuex";

export default {
    mixins: [horizontalTableScroll],
    metaInfo: {
        title: "Cash Movements"
    },
    data() {
        return {
            saving: false,
            editSaving: false,
            editForm: null,
            editHistory: [],
            historyLoading: false,
            historyError: false,
            historyRequest: 0,
            form: this.emptyForm(),
            movementTypeOptions: [
                { value: "addition", text: this.$t('new_ui_ea26c1bf94') },
                { value: "deduction", text: this.$t('new_ui_754f1af477') }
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
        ...mapGetters(["currentUserPermissions"]),
        showUserColumn() {
            return !!this.currentUserPermissions && this.currentUserPermissions.includes("record_view");
        },
        reasonOptions() {
            const placeholder = this.form.type === "deduction" ? this.$t('new_ui_c78a74edfb') : this.$t('new_ui_e7551e67fd');
            return [{ value: "", text: placeholder }].concat(
                this.reasons.filter(reason => reason.type === this.form.type).map(reason => ({ value: reason.name, text: reason.name }))
            );
        },
        columns() {
            return [
                { label: this.$t('new_ui_e74c58fcae'), field: "Ref" },
                { label: this.$t('new_ui_d94d702d83'), field: "date" },
                { label: this.$t('new_ui_033626158b'), field: "type" },
                { label: this.$t('new_ui_0d8be0fd37'), field: "cashier_name" },
                ...(this.showUserColumn ? [{ label: this.$t("username"), field: "created_by_name", sortable: false }] : []),
                { label: this.$t('new_ui_070521f0f9'), field: "signed_amount", type: "decimal" },
                { label: this.$t('new_ui_26abf90118'), field: "sale_ref" },
                { label: this.$t('new_ui_7bf696118e'), field: "order_number" },
                { label: this.$t('new_ui_a2e93da9b0'), field: "reason" },
                { label: this.$t('new_ui_d05f17815d'), field: "delivery_employee" },
                { label: this.$t('new_ui_d637040114'), field: "status" },
                { label: this.$t('new_ui_732b0b6afc'), field: "actions", sortable: false }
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
                        this.showToast("warning", this.$t('new_ui_3f877b4d81'));
                    } else if (!this.form.amount) {
                        this.form.amount = Number(this.saleInfo.sale.GrandTotal || 0);
                    }
                })
                .catch(error => this.showError(error))
                .finally(() => NProgress.done());
        },
        save() {
            if (!this.form.amount) {
                this.showToast("warning", this.$t('new_ui_f011d50e49'));
                return;
            }
            if (!this.form.reason) {
                this.showToast("warning", this.$t('new_ui_b359d9bf24'));
                return;
            }
            this.saving = true;
            NProgress.start();
            axios.post("cash-additions", this.form)
                .then(() => {
                    this.showToast("success", this.$t('new_ui_aecf95d195'));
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
        historyText(key) {
            const ar = String(this.$i18n.locale).toLowerCase().startsWith('ar');
            const labels = {history:['سجل التعديلات','Edit history'],loading:['جار التحميل','Loading'],empty:['لا توجد تعديلات مسجلة','No recorded edits'],error:['تعذر تحميل السجل','Unable to load history'],before:['قبل التعديل','Before'],after:['بعد التعديل','After'],reason:['سبب التعديل','Correction reason']};
            return labels[key][ar ? 0 : 1];
        },
        openEditHistory(row) {
            const request = ++this.historyRequest;
            this.editHistory = [];
            this.historyError = false;
            this.historyLoading = true;
            this.$bvModal.show('cash-history-modal');
            axios.get('cash-additions/' + row.id + '/edit-history').then(response => {
                if (request === this.historyRequest) this.editHistory = response.data.history || [];
            }).catch(() => {
                if (request === this.historyRequest) this.historyError = true;
            }).finally(() => {
                if (request === this.historyRequest) this.historyLoading = false;
            });
        },
        editReasonLabel() {
            return String(this.$i18n.locale).toLowerCase().startsWith('ar') ? 'سبب التعديل (إلزامي)' : 'Reason for correction (required)';
        },
        openCashEdit(row) {
            this.editForm = { id: row.id, Ref: row.Ref, amount: row.amount, reason: row.reason || '', notes: row.notes || '', edit_reason: '', edit_version: row.edit_version };
            this.$bvModal.show('cash-edit-modal');
        },
        saveCashEdit() {
            if (this.editSaving || !this.editForm) return;
            this.editSaving = true;
            const form = this.editForm;
            axios.put('cash-additions/' + form.id, {
                amount: form.amount, reason: form.reason, notes: form.notes, edit_reason: form.edit_reason, edit_version: form.edit_version
            }).then(() => {
                this.$bvModal.hide('cash-edit-modal');
                this.editForm = null;
                this.loadCashAdditions();
                this.showToast('success', this.$t('new_ui_aecf95d195'));
            }).catch(error => this.showError(error)).finally(() => { this.editSaving = false; });
        },
        cancelCashAddition(row) {
            const reason = prompt(this.$t('new_ui_cbc32642f1'));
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
                this.showToast("warning", this.$t('new_ui_7f47070ca3'));
                return;
            }
            const payload = { name: this.reasonForm.name, type: this.reasonForm.type };
            const request = this.reasonForm.id
                ? axios.put("cash-movement-reasons/" + this.reasonForm.id, payload)
                : axios.post("cash-movement-reasons", payload);

            request.then(() => {
                this.showToast("success", this.$t('new_ui_4688e67e10'));
                this.resetReasonForm();
                this.loadReasons();
            }).catch(error => this.showError(error));
        },
        editReason(reason) {
            this.reasonForm = { id: reason.id, name: reason.name, type: reason.type };
        },
        deleteReason(reason) {
            if (!confirm(this.$t('new_ui_9128808921'))) return;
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
            this.serverParams.page = 1;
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
                this.$root.$bvToast.toast(message, { title: variant == "success" ? this.$t('new_ui_2eb748dcb5') : this.$t('new_ui_a448590684'), variant, solid: true });
            } else if (this.$bvToast) {
                this.$bvToast.toast(message, { variant });
            }
        },
        showError(error) {
            const response = error && error.response ? error.response : {};
            const data = response.data || {};
            let message = data.message || this.$t('new_ui_c78058cb75');

            if (data.errors) {
                const firstKey = Object.keys(data.errors)[0];
                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                    message = data.errors[firstKey][0];
                }
            }

            if (response.status === 403) message = this.$t('new_ui_86484d46bf');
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
