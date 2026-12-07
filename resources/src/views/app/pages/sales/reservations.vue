<template>
    <div class="main-content reservations-page">
        <breadcumb :page="$t('new_ui_fdf32a6cda')" :folder="$t('Sales')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <div v-else>
            <b-card class="mb-3">
                <b-row class="align-items-end">
                    <b-col lg="4" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_348dc87edc')">
                            <v-select
                                v-model="reservation.client_id"
                                :reduce="client => client.id"
                                :options="clients"
                                :get-option-label="customerLabel"
                                :placeholder="$t('new_ui_8567635ee6')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_01d5584274')">
                            <v-select
                                v-model="reservation.warehouse_id"
                                :reduce="warehouse => warehouse.id"
                                :options="warehouses"
                                label="name"
                                :placeholder="$t('new_ui_4ecc6b65eb')"
                            />
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="4" sm="12">
                        <b-form-group :label="$t('new_ui_a720cf0abb')">
                            <b-form-select v-model="reservation.duration_days" :options="availableDurationOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="8" sm="12">
                        <b-form-group :label="$t('new_ui_1ed0d3b2c9')">
                            <b-input-group>
                                <b-form-input
                                    v-model="productSearch"
                                    :disabled="!reservation.warehouse_id"
                                    @keyup.enter="searchProducts"
                                    :placeholder="$t('new_ui_4ecc22bcfb')"
                                ></b-form-input>
                                <b-input-group-append>
                                    <b-button variant="primary" @click="searchProducts">{{$t('new_ui_ba3add1420')}}</b-button>
                                </b-input-group-append>
                            </b-input-group>
                        </b-form-group>
                    </b-col>
                </b-row>

                <div v-if="products.length" class="table-responsive mb-3">
                    <table class="table table-sm table-hover">
                        <thead>
                        <tr>
                            <th>{{$t('new_ui_e91b56f11b')}}</th>
                            <th>{{$t('new_ui_9fcc5a6d60')}}</th>
                            <th>{{$t('new_ui_eccebf16eb')}}</th>
                            <th>{{$t('new_ui_d82b5a76ae')}}</th>
                            <th>{{$t('new_ui_b6aa0c7d7a')}}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="product in products" :key="product.id + '-' + product.product_variant_id">
                            <td>{{product.name}}<span v-if="product.Variant"> - {{product.Variant}}</span></td>
                            <td>{{product.code}}</td>
                            <td>{{formatNumber(product.qte_sale)}}</td>
                            <td>{{formatNumber(product.reserved_qte || 0)}}</td>
                            <td>{{formatNumber(product.Net_price)}}</td>
                            <td>
                                <b-button size="sm" variant="success" @click="addProduct(product)">{{$t('new_ui_5e3a3fdfce')}}</b-button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                        <tr>
                            <th>{{$t('new_ui_e91b56f11b')}}</th>
                            <th>{{$t('new_ui_a95134401a')}}</th>
                            <th>{{$t('new_ui_b6aa0c7d7a')}}</th>
                            <th>{{$t('new_ui_57092dd218')}}</th>
                            <th>{{$t('new_ui_1e0455cba6')}}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-if="!details.length">
                            <td colspan="6" class="text-center text-muted">{{$t('new_ui_c30e6ea811')}}</td>
                        </tr>
                        <tr v-for="(detail, index) in details" :key="index">
                            <td>{{detail.name}}</td>
                            <td>
                                <b-form-input type="number" min="1" v-model.number="detail.quantity" @input="calculateDetail(detail)"></b-form-input>
                            </td>
                            <td>
                                <b-form-input type="number" min="0" v-model.number="detail.Unit_price" @input="calculateDetail(detail)"></b-form-input>
                            </td>
                            <td>
                                <b-form-input type="number" min="0" v-model.number="detail.discount" @input="calculateDetail(detail)"></b-form-input>
                            </td>
                            <td>{{formatNumber(detail.subtotal)}}</td>
                            <td>
                                <b-button size="sm" variant="danger" @click="details.splice(index, 1); calculateTotals()">{{$t('new_ui_2d2bbdc2d6')}}</b-button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <b-row class="align-items-end">
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_dd660c3a59')">
                            <b-form-input type="number" min="0" v-model.number="reservation.deposit_amount" @input="calculateTotals"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <b-form-group :label="$t('new_ui_1277d53ab8')">
                            <b-form-select v-model="reservation.deposit_reglement" :options="paymentOptions"></b-form-select>
                        </b-form-group>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box">
                            <span>{{$t('new_ui_413c51af19')}}</span>
                            <strong>{{formatNumber(reservation.GrandTotal)}}</strong>
                        </div>
                    </b-col>
                    <b-col lg="3" md="6" sm="12">
                        <div class="total-box">
                            <span>{{$t('new_ui_557f737dff')}}</span>
                            <strong>{{formatNumber(remainingAmount)}}</strong>
                        </div>
                    </b-col>
                    <b-col cols="12" class="mt-2">
                        <b-button variant="primary" :disabled="saving" @click="saveReservation">
                            {{editingReservationId ? $t('new_ui_b29347446e') : $t('new_ui_2e578bde9e')}}
                        </b-button>
                        <b-button v-if="editingReservationId" variant="outline-secondary" class="ml-2" :disabled="saving" @click="resetReservationForm">{{$t('new_ui_5c3d18b690')}}</b-button>
                    </b-col>
                </b-row>
            </b-card>

            <b-card>
                <b-row class="align-items-end mb-3">
                    <b-col lg="4" md="8" sm="12">
                        <b-form-group :label="$t('new_ui_ea9b7c442c')">
                            <b-form-input v-model="filter.search" @keyup.enter="loadReservations" :placeholder="$t('new_ui_c1df956ce7')"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <b-col lg="2" md="4" sm="12">
                        <b-button block variant="primary" @click="loadReservations">{{$t('new_ui_ba3add1420')}}</b-button>
                    </b-col>
                </b-row>

                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead>
                        <tr>
                            <th>{{$t('new_ui_f1f68df99d')}}</th>
                            <th>{{$t('new_ui_348dc87edc')}}</th>
                            <th>{{$t('new_ui_760c65a1fa')}}</th>
                            <th>{{$t('new_ui_ee3403e4df')}}</th>
                            <th>{{$t('new_ui_79c202bbd7')}}</th>
                            <th>{{$t('new_ui_413c51af19')}}</th>
                            <th>{{$t('new_ui_dd660c3a59')}}</th>
                            <th>{{$t('new_ui_557f737dff')}}</th>
                            <th>{{$t('new_ui_d637040114')}}</th>
                            <th v-if="showUserColumn">{{$t("username")}}</th>
                            <th>{{$t('new_ui_732b0b6afc')}}</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-if="!reservations.length">
                            <td :colspan="showUserColumn ? 11 : 10" class="text-center text-muted">{{$t('new_ui_30716b218b')}}</td>
                        </tr>
                        <tr v-for="row in reservations" :key="row.id">
                            <td>{{row.Ref}}</td>
                            <td>{{row.client_name}}</td>
                            <td>{{row.client_phone}}</td>
                            <td>{{formatDate(row.date)}}</td>
                            <td>{{formatDate(row.expires_at)}}</td>
                            <td>{{row.GrandTotal}}</td>
                            <td>{{row.deposit_amount}}</td>
                            <td>{{row.remaining_amount}}</td>
                            <td><span :class="'badge badge-' + statusVariant(row.display_status)">{{statusLabel(row.display_status)}}</span></td>
                            <td v-if="showUserColumn">{{row.user_name}}</td>
                            <td class="actions">
                                <b-button size="sm" variant="outline-primary" @click="editReservation(row)">{{$t('new_ui_b4f76c3aa2')}}</b-button>
                                <b-button size="sm" variant="outline-info" @click="openReservation(row)">{{$t('new_ui_3c77984f2d')}}</b-button>
                                <b-button v-if="row.status === 'active'" size="sm" variant="outline-success" @click="deliverReservation(row)">{{$t('new_ui_bd2c9f99f6')}}</b-button>
                                <b-button v-if="row.status === 'active'" size="sm" variant="outline-danger" @click="cancelReservation(row)">{{$t('new_ui_e776b0209b')}}</b-button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </b-card>

            <b-modal id="reservation-details" :title="$t('new_ui_8763d39b0f')" size="sm" hide-footer>
                <div v-if="selectedReservation">
                    <div id="reservation-invoice" class="reservation-invoice">
                        <div class="invoice-header">
                            <img src="/images/logo_black.png" alt="" class="invoice-logo">
                            <h4>{{$t('new_ui_8763d39b0f')}}</h4>
                            <p>0529007337 / 0597979072</p>
                            <p>{{$t('new_ui_f5574bded7')}} <span dir="ltr">02 - 2794343</span></p>
                            <p>www.tajmahal.ps</p>
                        </div>

                        <div class="invoice-meta">
                            <div>
                                <span>{{$t('new_ui_f1f68df99d')}}</span>
                                <strong>{{selectedReservation.Ref}}</strong>
                            </div>
                            <div>
                                <span>{{$t('new_ui_348dc87edc')}}</span>
                                <strong>{{selectedReservation.client_name}}</strong>
                            </div>
                            <div>
                                <span>{{$t('new_ui_760c65a1fa')}}</span>
                                <strong>{{selectedReservation.client_phone}}</strong>
                            </div>
                            <div>
                                <span>{{$t('new_ui_ee3403e4df')}}</span>
                                <strong>{{formatDate(selectedReservation.date)}}</strong>
                            </div>
                            <div>
                                <span>{{$t('new_ui_79c202bbd7')}}</span>
                                <strong>{{formatDate(selectedReservation.expires_at)}}</strong>
                            </div>
                            <div>
                                <span>{{$t('new_ui_a720cf0abb')}}</span>
                                <strong>{{reservationDurationLabel(selectedReservation)}}</strong>
                            </div>
                        </div>

                        <table class="invoice-table">
                            <thead>
                            <tr>
                                <th>{{$t('new_ui_864c0780af')}}</th>
                                <th>{{$t('new_ui_a95134401a')}}</th>
                                <th>{{$t('new_ui_b6aa0c7d7a')}}</th>
                                <th>{{$t('new_ui_57092dd218')}}</th>
                                <th>{{$t('new_ui_1e0455cba6')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="detail in selectedReservation.details" :key="detail.id">
                                <td>{{detail.name}}</td>
                                <td>{{formatNumber(detail.quantity)}}</td>
                                <td>{{formatNumber(detail.price)}}</td>
                                <td>{{formatNumber(detail.discount)}}</td>
                                <td>{{formatNumber(detail.total)}}</td>
                            </tr>
                            </tbody>
                        </table>

                        <table class="invoice-totals">
                            <tbody>
                            <tr>
                                <td>{{$t('new_ui_05eda46382')}}</td>
                                <td>{{formatNumber(selectedReservation.GrandTotal)}}</td>
                            </tr>
                            <tr>
                                <td>{{$t('new_ui_dd660c3a59')}}</td>
                                <td>{{formatNumber(selectedReservation.deposit_amount)}}</td>
                            </tr>
                            <tr>
                                <td>{{$t('new_ui_5dcb82e9ed')}}</td>
                                <td>{{formatNumber(selectedReservation.remaining_amount)}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                    <b-button block variant="primary" class="mt-3" @click="printReservationInvoice">{{$t('new_ui_a37bb682e5')}}</b-button>
                </div>
            </b-modal>
        </div>
    </div>
</template>

<script>
import NProgress from "nprogress";
import {mapGetters} from "vuex";

export default {
    metaInfo: {
        title: "Reservations"
    },
    data() {
        return {
            isLoading: true,
            saving: false,
            clients: [],
            warehouses: [],
            products: [],
            reservations: [],
            selectedReservation: null,
            editingReservationId: null,
            originalDurationDays: null,
            productSearch: "",
            details: [],
            filter: {
                search: ""
            },
            reservation: {
                client_id: "",
                warehouse_id: "",
                duration_days: 1,
                deposit_amount: 0,
                deposit_reglement: "cash",
                tax_rate: 0,
                TaxNet: 0,
                discount: 0,
                shipping: 0,
                GrandTotal: 0,
                notes: ""
            },
            durationOptions: [
                { value: 1, text: this.$t('new_ui_bef1af5126') },
                { value: 2, text: this.$t('new_ui_b91bbb186b') },
                { value: 3, text: this.$t('new_ui_2fcbe13f86') },
                { value: 5, text: this.$t('new_ui_36633be71c') },
                { value: 7, text: this.$t('new_ui_b9028253de') },
                { value: 14, text: this.$t('new_ui_22160971aa') }
            ],
            paymentOptions: [
                { value: "cash", text: this.$t('new_ui_baaa80b22e') },
                { value: "cheque", text: this.$t('new_ui_687e70f84c') },
                { value: "credit card", text: this.$t('new_ui_2a1dc8c70b') },
                { value: "bank transfer", text: this.$t('new_ui_0326e4ed17') }
            ]
        };
    },
    computed: {
        ...mapGetters(["currentUserPermissions"]),
        showUserColumn() {
            return !!this.currentUserPermissions && this.currentUserPermissions.includes("record_view");
        },
        availableDurationOptions() {
            const days = this.originalDurationDays;
            if (!this.editingReservationId || this.durationOptions.some(option => option.value === days)) {
                return this.durationOptions;
            }
            return [{ value: days, text: days === null ? "-" : days + this.$t('new_ui_43562f9f1d') }].concat(this.durationOptions);
        },
        remainingAmount() {
            return Math.max(0, Number(this.reservation.GrandTotal || 0) - Number(this.reservation.deposit_amount || 0));
        }
    },
    methods: {
        getReservationDuration(data) {
            if (!data.date || !data.expires_at) return null;
            const start = Date.parse(String(data.date).replace(" ", "T") + "Z");
            const end = Date.parse(String(data.expires_at).replace(" ", "T") + "Z");
            const days = Math.round((end - start) / 86400000);
            return isFinite(days) ? Math.max(1, days) : null;
        },
        customerLabel(client) {
            return [client.name, client.phone, client.phone2].filter(Boolean).join(" - ");
        },
        loadElements() {
            return axios.get("reservations/elements").then(response => {
                this.clients = response.data.clients || [];
                this.warehouses = response.data.warehouses || [];
                if (this.warehouses.length && !this.reservation.warehouse_id) {
                    this.reservation.warehouse_id = this.warehouses[0].id;
                }
            });
        },
        loadReservations() {
            NProgress.start();
            axios
                .get("reservations?limit=25&SortField=id&SortType=desc&search=" + encodeURIComponent(this.filter.search || ""))
                .then(response => {
                    this.reservations = response.data.reservations || [];
                })
                .finally(() => NProgress.done());
        },
        searchProducts() {
            if (!this.reservation.warehouse_id || !this.productSearch) {
                return;
            }
            NProgress.start();
            axios
                .get(
                    "GetProductsByParametre?warehouse_id=" +
                    this.reservation.warehouse_id +
                    "&stock=1&query=" +
                    encodeURIComponent(this.productSearch)
                )
                .then(response => {
                    const products = response.data.products || [];
                    // Scanner behaviour like POS: one exact barcode match (sub barcode first, then main) is added at once
                    const term = this.productSearch.trim();
                    const exact = products.filter(product => product.code === term);
                    const matches = exact.length ? exact : products.filter(product => (product.barcode || "") === term);
                    if (matches.length === 1) {
                        this.addProduct(matches[0]);
                        this.products = [];
                        this.productSearch = "";
                        return;
                    }
                    this.products = products;
                })
                .finally(() => NProgress.done());
        },
        addProduct(product) {
            if (Number(product.qte_sale || 0) <= 0) {
                this.$bvToast && this.$bvToast.toast(this.$t('new_ui_889f800a20'), { variant: "warning" });
                return;
            }
            // Same product and same variant already on the reservation: bump its quantity
            // instead of adding a duplicate line.
            const variantId = product.product_variant_id || null;
            const existing = this.details.find(detail =>
                detail.product_id === product.id && (detail.product_variant_id || null) === variantId
            );
            if (existing) {
                if (Number(existing.quantity || 0) + 1 > Number(product.qte_sale)) {
                    this.$bvToast && this.$bvToast.toast(this.$t('new_ui_f1fe49f92a'), { variant: "warning" });
                    return;
                }
                existing.quantity = Number(existing.quantity || 0) + 1;
                this.calculateDetail(existing);
                return;
            }
            const detail = {
                product_id: product.id,
                product_variant_id: product.product_variant_id,
                sale_unit_id: product.unitSale_id || product.sale_unit_id,
                name: product.Variant ? product.name + " - " + product.Variant : product.name,
                code: product.code,
                quantity: 1,
                Unit_price: Number(product.Net_price || 0),
                tax_percent: product.TaxNet || 0,
                tax_method: product.tax_method || "1",
                discount: 0,
                discount_Method: "2",
                subtotal: Number(product.Net_price || 0)
            };
            this.details.push(detail);
            this.calculateTotals();
        },
        calculateDetail(detail) {
            const qty = Number(detail.quantity || 0);
            const price = Number(detail.Unit_price || 0);
            const discount = Number(detail.discount || 0);
            detail.subtotal = Math.max(0, (qty * price) - discount);
            this.calculateTotals();
        },
        calculateTotals() {
            this.reservation.GrandTotal = this.details.reduce((sum, detail) => sum + Number(detail.subtotal || 0), 0);
        },
        saveReservation() {
            if (!this.reservation.client_id || !this.reservation.warehouse_id || !this.details.length) {
                this.$bvToast && this.$bvToast.toast(this.$t('new_ui_28603dc144'), { variant: "warning" });
                return;
            }
            this.saving = true;
            NProgress.start();
            const payload = Object.assign({}, this.reservation, { details: this.details });
            if (this.editingReservationId && payload.duration_days === this.originalDurationDays) {
                delete payload.duration_days;
            }
            const request = this.editingReservationId
                ? axios.put("reservations/" + this.editingReservationId, payload)
                : axios.post("reservations", payload);

            request
                .then(() => {
                    this.resetReservationForm();
                    this.loadReservations();
                })
                .finally(() => {
                    this.saving = false;
                    NProgress.done();
                });
        },
        resetReservationForm() {
            this.editingReservationId = null;
            this.originalDurationDays = null;
            this.details = [];
            this.products = [];
            this.productSearch = "";
            this.reservation = {
                client_id: "",
                warehouse_id: this.warehouses.length ? this.warehouses[0].id : "",
                duration_days: 1,
                deposit_amount: 0,
                deposit_reglement: "cash",
                tax_rate: 0,
                TaxNet: 0,
                discount: 0,
                shipping: 0,
                GrandTotal: 0,
                notes: ""
            };
        },
        editReservation(row) {
            NProgress.start();
            axios
                .get("reservations/" + row.id)
                .then(response => {
                    const data = response.data;
                    this.editingReservationId = data.id;
                    this.originalDurationDays = this.getReservationDuration(data);
                    this.reservation = {
                        client_id: data.client_id,
                        warehouse_id: data.warehouse_id,
                        duration_days: this.originalDurationDays,
                        deposit_amount: Number(data.deposit_amount || 0),
                        deposit_reglement: data.deposit_reglement || "cash",
                        tax_rate: Number(data.tax_rate || 0),
                        TaxNet: Number(data.TaxNet || 0),
                        discount: Number(data.discount || 0),
                        shipping: Number(data.shipping || 0),
                        GrandTotal: Number(data.GrandTotal || 0),
                        notes: data.notes || ""
                    };
                    this.details = (data.details || []).map(detail => ({
                        id: detail.id,
                        product_id: detail.product_id,
                        product_variant_id: detail.product_variant_id,
                        sale_unit_id: detail.sale_unit_id,
                        name: detail.name,
                        code: detail.code,
                        quantity: Number(detail.quantity || 0),
                        Unit_price: Number(detail.Unit_price || detail.price || 0),
                        tax_percent: Number(detail.tax_percent || 0),
                        tax_method: detail.tax_method || "1",
                        discount: Number(detail.discount || 0),
                        discount_Method: detail.discount_Method || "1",
                        subtotal: Number(detail.subtotal || detail.total || 0)
                    }));
                    window.scrollTo({ top: 0, behavior: "smooth" });
                })
                .finally(() => {
                    NProgress.done();
                });
        },
        openReservation(row) {
            NProgress.start();
            axios
                .get("reservations/" + row.id)
                .then(response => {
                    this.selectedReservation = response.data;
                    this.$bvModal.show("reservation-details");
                })
                .finally(() => NProgress.done());
        },
        cancelReservation(row) {
            if (!confirm(this.$t('new_ui_661c3a1c28'))) {
                return;
            }
            axios.post("reservations/" + row.id + "/cancel").then(() => this.loadReservations());
        },
        deliverReservation(row) {
            const amount = prompt(this.$t('new_ui_bb68bb55d5'), row.remaining_amount);
            if (amount === null) {
                return;
            }
            axios
                .post("reservations/" + row.id + "/deliver", {
                    payment_amount: Number(amount || 0),
                    Reglement: "cash"
                })
                .then(() => this.loadReservations());
        },
        formatNumber(value) {
            return Number(value || 0).toFixed(2);
        },
        // "2026-09-21 21:50:15" (or an ISO "…T21:50…") -> "2026-09-21 – 21:50"
        formatDate(date) {
            if (!date) {
                return "-";
            }
            const [day, time] = String(date).replace("T", " ").split(" ");
            return time ? day + " – " + time.substring(0, 5) : day;
        },
        reservationDurationLabel(reservation) {
            if (!reservation || !reservation.date || !reservation.expires_at) {
                return "-";
            }

            const start = new Date(String(reservation.date).replace(" ", "T"));
            const end = new Date(String(reservation.expires_at).replace(" ", "T"));
            const hours = Math.max(0, Math.round((end - start) / (1000 * 60 * 60)));

            if (hours < 24) {
                return hours + this.$t('new_ui_4544fc859b');
            }

            const days = Math.round(hours / 24);
            return days === 1 ? this.$t('new_ui_bef1af5126') : days + this.$t('new_ui_43562f9f1d');
        },
        printReservationInvoice() {
            const invoice = document.getElementById("reservation-invoice");
            if (!invoice) {
                return;
            }

            const printWindow = window.open("", "_blank", "height=500,width=360");
            if (!printWindow) {
                return;
            }

            printWindow.document.open();
            printWindow.document.write(`
                <html dir="rtl">
                    <head>
                        <title>${this.$t('new_ui_8763d39b0f')}</title>
                        <style>
                            @page { size: auto; margin: 0 0.13in; }
                            * { box-sizing: border-box; }
                            html, body { width: 100%; margin: 0; padding: 0; }
                            body { font-family: Arial, sans-serif; direction: rtl; color: #111; font-size: 10px; line-height: 13px; }
                            .reservation-invoice { width: 100%; max-width: 72mm; margin: 0 auto; padding: 2mm 0; overflow: hidden; page-break-inside: avoid; break-inside: avoid; }
                            .invoice-header { text-align: center; border-bottom: 1px solid #222; padding-bottom: 3px; margin-bottom: 5px; }
                            .invoice-logo { width: 110px; height: 80px; object-fit: contain; margin-bottom: 2px; }
                            h4 { margin: 2px 0 4px; font-size: 16px; }
                            p { margin: 1px 0; font-size: 10px; }
                            .invoice-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 3px; margin: 5px 0; }
                            .invoice-meta div { border: 1px solid #222; padding: 3px; min-width: 0; }
                            .invoice-meta span { display: block; font-size: 12px; color: #000; font-weight: 900; line-height: 1.3; }
                            .invoice-meta strong { display: block; font-size: 10px; margin-top: 1px; word-break: break-word; }
                            table { border-collapse: collapse; width: 100%; max-width: 100%; margin-top: 5px; table-layout: fixed; page-break-inside: avoid; break-inside: avoid; }
                            tr, th, td { page-break-inside: avoid; break-inside: avoid; }
                            th, td { border: 1px solid #222; padding: 3px 2px; text-align: center; font-size: 9px; line-height: 12px; overflow-wrap: anywhere; word-break: break-word; }
                            .invoice-table th:nth-child(1), .invoice-table td:nth-child(1) { width: 34%; }
                            .invoice-table th:nth-child(2), .invoice-table td:nth-child(2) { width: 13%; }
                            .invoice-table th:nth-child(3), .invoice-table td:nth-child(3) { width: 17%; }
                            .invoice-table th:nth-child(4), .invoice-table td:nth-child(4) { width: 17%; }
                            .invoice-table th:nth-child(5), .invoice-table td:nth-child(5) { width: 19%; }
                            th, .invoice-totals td:first-child { background: #fff; color: #000; font-weight: 900; }
                            .invoice-totals { margin-top: 4px; page-break-before: avoid; break-before: avoid; page-break-inside: avoid; break-inside: avoid; }
                            .invoice-totals td:first-child { width: 64%; }
                            .invoice-totals td:last-child { width: 36%; }
                        </style>
                    </head>
                    <body>${invoice.outerHTML}</body>
                </html>
            `);
            printWindow.document.close();
            printWindow.onload = function () {
                printWindow.focus();
                printWindow.print();
                printWindow.close();
            };
        },
        statusLabel(status) {
            const labels = {
                active: this.$t('new_ui_6f63796667'),
                ends_today: this.$t('new_ui_4c9ae70065'),
                expired: this.$t('new_ui_a6ed2a7162'),
                delivered: this.$t('new_ui_ea16c0e6c0'),
                canceled: this.$t('new_ui_91b1e14592')
            };
            return labels[status] || status;
        },
        statusVariant(status) {
            const variants = {
                active: "primary",
                ends_today: "warning",
                expired: "danger",
                delivered: "success",
                canceled: "secondary"
            };
            return variants[status] || "secondary";
        }
    },
    created() {
        NProgress.start();
        Promise.all([this.loadElements(), this.loadReservations()])
            .finally(() => {
                this.isLoading = false;
                NProgress.done();
            });
    }
};
</script>

<style scoped>
.reservations-page .total-box {
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px 12px;
    background: #fff;
}

.reservations-page .total-box span {
    display: block;
    color: #70657b;
    margin-bottom: 4px;
}

.reservations-page .total-box strong {
    display: block;
    font-size: 20px;
}

.reservations-page .actions {
    white-space: nowrap;
}

.reservations-page .actions .btn {
    margin-left: 4px;
}

.reservation-invoice {
    width: 72mm;
    max-width: 72mm;
    margin: 0 auto;
    direction: rtl;
    color: #111827;
    box-sizing: border-box;
    overflow: hidden;
}

.reservation-invoice .invoice-header {
    text-align: center;
    border-bottom: 1px solid #111827;
    padding-bottom: 5px;
    margin-bottom: 6px;
}

.reservation-invoice .invoice-logo {
    width: 110px;
    height: 80px;
    object-fit: contain;
    margin-bottom: 2px;
}

.reservation-invoice h4 {
    margin: 2px 0 4px;
    font-size: 16px;
    font-weight: 700;
}

.reservation-invoice p {
    margin: 1px 0;
    font-size: 10px;
}

.reservation-invoice .invoice-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 3px;
    margin-bottom: 5px;
}

.reservation-invoice .invoice-meta div {
    border: 1px solid #111827;
    padding: 3px;
    min-width: 0;
}

.reservation-invoice .invoice-meta span {
    display: block;
    color: #6b7280;
    font-size: 11px; font-weight: 700;
}

.reservation-invoice .invoice-meta strong {
    display: block;
    font-size: 10px;
    margin-top: 1px;
    word-break: break-word;
}

.reservation-invoice .invoice-table,
.reservation-invoice .invoice-totals {
    width: 100%;
    max-width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    page-break-inside: avoid;
    break-inside: avoid;
    box-sizing: border-box;
}

.reservation-invoice .invoice-table th,
.reservation-invoice .invoice-table td,
.reservation-invoice .invoice-totals td {
    border: 1px solid #111827;
    padding: 3px 2px;
    text-align: center;
    font-size: 9px;
    line-height: 12px;
    overflow-wrap: anywhere;
    word-break: break-word;
    box-sizing: border-box;
}

/* اسم المنتج | الكمية | السعر | الخصم | المجموع */
.reservation-invoice .invoice-table th:nth-child(1),
.reservation-invoice .invoice-table td:nth-child(1) {
    width: 34%;
}

.reservation-invoice .invoice-table th:nth-child(2),
.reservation-invoice .invoice-table td:nth-child(2) {
    width: 13%;
}

.reservation-invoice .invoice-table th:nth-child(3),
.reservation-invoice .invoice-table td:nth-child(3),
.reservation-invoice .invoice-table th:nth-child(4),
.reservation-invoice .invoice-table td:nth-child(4) {
    width: 17%;
}

.reservation-invoice .invoice-table th:nth-child(5),
.reservation-invoice .invoice-table td:nth-child(5) {
    width: 19%;
}

.reservation-invoice .invoice-table th,
.reservation-invoice .invoice-totals td:first-child {
    background: #f3f4f6;
    font-weight: 700;
}

.reservation-invoice .invoice-totals {
    margin-top: 4px;
    page-break-before: avoid;
    break-before: avoid;
    page-break-inside: avoid;
    break-inside: avoid;
}

.reservation-invoice .invoice-totals td:first-child {
    width: 64%;
}

.reservation-invoice .invoice-totals td:last-child {
    width: 36%;
}
</style>
