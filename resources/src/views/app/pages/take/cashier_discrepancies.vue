<template>
    <div class="main-content cashier-discrepancies-page">
        <breadcumb :page="$t('new_ui_5eac527908')" :folder="$t('Takes')"/>

        <b-card class="mb-3">
            <b-row>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box positive"><span>{{$t('new_ui_1f8c8d4196')}}</span><strong>{{formatNumber(totals.total_overage)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box negative"><span>{{$t('new_ui_f3f8bc4f94')}}</span><strong>{{formatNumber(totals.total_shortage)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <div class="total-box"><span>{{$t('new_ui_ef23877cae')}}</span><strong>{{formatNumber(totals.net_total)}}</strong></div>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="text-right">
                    <b-button variant="outline-danger" @click="closeCycle">{{$t('new_ui_217464b9d5')}}</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <h5 class="mb-3">{{$t('new_ui_9d098fcdbf')}}</h5>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_560bf927f7')">
                        <v-select
                            v-model="form.cashier_id"
                            :reduce="cashier => cashier.id"
                            :options="cashiers"
                            :get-option-label="cashierLabel"
                            :placeholder="$t('new_ui_117a6a5ac8')"
                        />
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="form.cashier_id ? $t('new_ui_e253d6dcb2') : $t('new_ui_d19e69ae66')">
                        <b-form-input
                            v-model="form.cashier_name"
                            :disabled="!!form.cashier_id"
                            :placeholder="form.cashier_id ? $t('new_ui_1d5e6991f2') : ''"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_69ef702099')">
                        <b-form-input type="date" v-model="form.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_e86802684e')">
                        <b-form-select v-model="form.shift" :options="shiftOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="1" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_033626158b')">
                        <b-form-select v-model="form.type" :options="typeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_070521f0f9')">
                        <b-form-input type="number" min="0.01" v-model.number="form.amount"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_4037a68f54')">
                        <b-form-input v-model="form.cash_closing_ref"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="7" md="12" sm="12">
                    <b-form-group :label="$t('new_ui_3e67c9a417')">
                        <b-form-input v-model="form.notes"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="12" sm="12">
                    <b-button block variant="primary" :disabled="saving" @click="save">{{$t('new_ui_56fbfb028d')}}</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_0d8be0fd37')">
                        <b-form-input v-model="filter.cashier"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_24ae935801')">
                        <b-form-input type="date" v-model="filter.date_from"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_67db7b1cb6')">
                        <b-form-input type="date" v-model="filter.date_to"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_b1472f66e2')">
                        <b-form-input type="month" v-model="filter.month"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group :label="$t('new_ui_033626158b')">
                        <b-form-select v-model="filter.type" :options="filterTypeOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="load">{{$t('new_ui_ba3add1420')}}</b-button>
                </b-col>
            </b-row>

            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>{{$t('new_ui_d94d702d83')}}</th>
                        <th>{{$t('new_ui_0d8be0fd37')}}</th>
                        <th>{{$t('new_ui_e86802684e')}}</th>
                        <th>{{$t('new_ui_033626158b')}}</th>
                        <th>{{$t('new_ui_070521f0f9')}}</th>
                        <th>{{$t('new_ui_130548604e')}}</th>
                        <th>{{$t('new_ui_de62503459')}}</th>
                        <th>{{$t('new_ui_b172fc1d3b')}}</th>
                        <th>{{$t('new_ui_01ebe063d1')}}</th>
                        <th>{{$t('new_ui_732b0b6afc')}}</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!entries.length">
                        <td colspan="10" class="text-center text-muted">{{$t('new_ui_89d2b6f741')}}</td>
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
                            <b-button v-if="entry.type !== 'reversal' && !entry.reversal_of_id" size="sm" variant="outline-danger" @click="reverseEntry(entry)">{{$t('new_ui_def20622b0')}}</b-button>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>

        <b-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">{{$t('new_ui_1084c04f46')}}</h5>
                <b-button size="sm" variant="primary" @click="closeCycle">{{$t('new_ui_4bcc349a36')}}</b-button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>{{$t('new_ui_61c80eb87c')}}</th>
                        <th>{{$t('new_ui_76f96eb943')}}</th>
                        <th>{{$t('new_ui_4d4677688e')}}</th>
                        <th>{{$t('new_ui_9ec186470e')}}</th>
                        <th>{{$t('new_ui_046bc67151')}}</th>
                        <th>{{$t('new_ui_d72beaf029')}}</th>
                        <th>{{$t('new_ui_cdd6c4e568')}}</th>
                        <th>{{$t('new_ui_f1d8917a65')}}</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!archive.length">
                        <td colspan="8" class="text-center text-muted">{{$t('new_ui_b26429686a')}}</td>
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
                { value: "shortage", text: this.$t('new_ui_f823bea2af') },
                { value: "overage", text: this.$t('new_ui_ea26c1bf94') }
            ],
            shiftOptions: [
                { value: "", text: this.$t('new_ui_6ec809ca62') },
                { value: this.$t('new_ui_871e19f899'), text: this.$t('new_ui_871e19f899') },
                { value: this.$t('new_ui_1925e3f6c6'), text: this.$t('new_ui_1925e3f6c6') },
                { value: this.$t('new_ui_4804f096ea'), text: this.$t('new_ui_4804f096ea') },
                { value: this.$t('new_ui_16b3e96188'), text: this.$t('new_ui_16b3e96188') },
                { value: this.$t('new_ui_c9b75c91f9'), text: this.$t('new_ui_c9b75c91f9') }
            ],
            filterTypeOptions: [
                { value: "", text: this.$t('new_ui_11fdef2dc5') },
                { value: "shortage", text: this.$t('new_ui_f823bea2af') },
                { value: "overage", text: this.$t('new_ui_ea26c1bf94') },
                { value: "reversal", text: this.$t('new_ui_def20622b0') }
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
                this.toast(this.$t('new_ui_81cc996c11'), "warning");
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
                this.toast(this.$t('new_ui_3523690419'), "success");
                this.load();
            }).catch(error => this.handleError(error))
                .finally(() => {
                    this.saving = false;
                });
        },
        reverseEntry(entry) {
            const reason = prompt(this.$t('new_ui_f78f6f1138'));
            if (!reason) {
                return;
            }
            axios.post("cashier-discrepancies/" + entry.id + "/reverse", { reversal_reason: reason })
                .then(() => {
                    this.toast(this.$t('new_ui_42571dd78b'), "success");
                    this.load();
                })
                .catch(error => this.handleError(error));
        },
        closeCycle() {
            if (!confirm(this.$t('new_ui_3041c380bc'))) {
                return;
            }
            const password = prompt(this.$t('new_ui_882bc69b60'));
            if (!password) {
                return;
            }
            const notes = prompt(this.$t('new_ui_4272159e6f')) || "";
            axios.post("cashier-discrepancies/close-cycle", { closing_notes: notes, password: password })
                .then(() => {
                    this.toast(this.$t('new_ui_fe8c6cc296'), "success");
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
            return { overage: this.$t('new_ui_ea26c1bf94'), shortage: this.$t('new_ui_f823bea2af'), reversal: this.$t('new_ui_def20622b0') }[type] || type;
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
            let message = data.message || this.$t('new_ui_c16671520c');

            if (data.errors) {
                const firstKey = Object.keys(data.errors)[0];
                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                    message = data.errors[firstKey][0];
                }
            }

            if (response.status === 403) {
                message = this.$t('new_ui_fd7cd77743');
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
