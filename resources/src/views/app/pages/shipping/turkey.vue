<template>
    <div class="main-content turkey-shipping-page">
        <breadcumb page="مشتريات تركيا" folder="الشحن"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الشحنة">
                        <b-form-input v-model="shipment.ref"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="تاريخ الشحنة">
                        <b-form-input type="date" v-model="shipment.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم عامل الشحن">
                        <b-form-input v-model="shipment.shipping_worker_name" list="turkey-shipping-workers"></b-form-input>
                        <datalist id="turkey-shipping-workers">
                            <option v-for="worker in workerAccounts" :key="worker.id" :value="worker.employee_name"></option>
                        </datalist>
                        <small v-if="shipment.shipping_worker_name && !selectedWorkerAccount" class="text-danger">
                            لا يوجد حساب أجور بهذا الاسم، لن تُضاف الأجرة
                        </small>
                        <small v-else-if="selectedWorkerAccount && summary.workerFeesUsd > 0" class="text-success">
                            سيُضاف {{formatNumber(summary.workerFeesUsd)}} $ لأجور {{selectedWorkerAccount.employee_name}} عند الحفظ
                        </small>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="عدد الطرود">
                        <b-form-input type="number" min="0" v-model.number="shipment.packages"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="سعر الدولار قبل المصروف"
                                  :description="transfers.length ? 'المتوسط المرجح للحوالات' : ''">
                        <b-form-input v-if="transfers.length" :value="formatNumber(exchangeRate, 3)" disabled></b-form-input>
                        <b-form-input v-else type="number" min="0" step="0.001" v-model.number="shipment.exchange_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="رسوم الحوالات $">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.bank_fees_usd"></b-form-input>
                    </b-form-group>
                </b-col>
            </b-row>
            <b-row>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="النقل الداخلي - شيكل">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.local_transport_ils"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="النقل الخارجي / شركة الشحن - شيكل">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.external_transport_ils"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="الرصيد السابق لشركة الشحن $">
                        <b-form-input type="number" step="0.01" v-model.number="shipment.previous_shipping_balance_usd"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="المتبقي للتحويل لشركة الشحن $">
                        <b-form-input type="number" step="0.01" v-model.number="shipment.remaining_shipping_transfer_usd"></b-form-input>
                    </b-form-group>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3" title="الحوالات">
            <b-row class="align-items-end">
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="تاريخ الحوالة">
                        <b-form-input type="date" v-model="transfer.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="مبلغ الحوالة $">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="transfer.amount_usd"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="سعر الصرف">
                        <b-form-input type="number" min="0" step="0.001" v-model.number="transfer.exchange_rate" @keyup.enter="addTransfer"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="ملاحظات">
                        <b-form-input v-model="transfer.notes"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="12" sm="12" class="mb-3">
                    <b-button variant="primary" @click="addTransfer">إضافة حوالة</b-button>
                </b-col>
            </b-row>
            <div v-if="transfers.length" class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>المبلغ $</th>
                        <th>سعر الصرف</th>
                        <th>المبلغ شيكل</th>
                        <th>ملاحظات</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="(row, index) in transfers" :key="index">
                        <td>{{row.date || "-"}}</td>
                        <td>{{formatNumber(row.amount_usd)}}</td>
                        <td>{{formatNumber(row.exchange_rate, 3)}}</td>
                        <td>{{formatNumber(row.amount_usd * row.exchange_rate)}}</td>
                        <td>{{row.notes || "-"}}</td>
                        <td>
                            <b-button size="sm" variant="danger" @click="transfers.splice(index, 1)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th>المجموع</th>
                        <th>{{formatNumber(transferTotals.usd)}}</th>
                        <th>{{formatNumber(exchangeRate, 3)}}</th>
                        <th>{{formatNumber(transferTotals.ils)}}</th>
                        <th colspan="2" class="text-muted">سعر الصرف = المتوسط المرجح</th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </b-card>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم الشركة">
                        <b-form-input v-model="company.name"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="قيمة المشتريات $">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="company.purchases_usd"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="عدد قطع 3$ أو أكثر">
                        <b-form-input type="number" min="0" v-model.number="company.high_price_pieces"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="عدد قطع أقل من 3$">
                        <b-form-input type="number" min="0" v-model.number="company.low_price_pieces"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-button variant="primary" @click="addCompany">إضافة شركة</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>اسم الشركة</th>
                        <th>قيمة المشتريات $</th>
                        <th>قطع 3$ أو أكثر</th>
                        <th>قطع أقل من 3$</th>
                        <th>إجمالي القطع</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!companies.length">
                        <td colspan="6" class="text-center text-muted">لا توجد شركات داخل الشحنة</td>
                    </tr>
                    <tr v-for="(row, index) in companies" :key="index">
                        <td>{{row.name}}</td>
                        <td>{{formatNumber(row.purchases_usd)}}</td>
                        <td>{{formatNumber(row.high_price_pieces)}}</td>
                        <td>{{formatNumber(row.low_price_pieces)}}</td>
                        <td>{{formatNumber(totalPieces(row))}}</td>
                        <td>
                            <b-button size="sm" variant="danger" @click="companies.splice(index, 1)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                    <tfoot v-if="companies.length">
                    <tr>
                        <th>المجموع</th>
                        <th>{{formatNumber(summary.totalPurchasesUsd)}}</th>
                        <th>{{formatNumber(summary.totalHighPieces)}}</th>
                        <th>{{formatNumber(summary.totalLowPieces)}}</th>
                        <th>{{formatNumber(summary.totalPieces)}}</th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </b-card>

        <b-card class="mb-3">
            <b-row>
                <b-col lg="3" md="6" sm="12" v-for="(item, index) in summaryCards" :key="item.label" class="mb-3">
                    <div class="border rounded p-3 h-100" :class="{'exchange-rate-after-expenses': index === 10}">
                        <div class="text-muted">{{item.label}}</div>
                        <h5 class="mb-0">{{item.value}}</h5>
                    </div>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="9" md="8" sm="12">
                    <b-form-group label="ملاحظات">
                        <b-form-textarea v-model="shipment.notes" rows="2"></b-form-textarea>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="4" sm="12" class="mb-3">
                    <b-button variant="success" block :disabled="saving || !companies.length" @click="saveShipment">
                        {{ editingId ? "تحديث الشحنة" : "حفظ الشحنة" }}
                    </b-button>
                    <b-button v-if="editingId" variant="outline-secondary" block size="sm" @click="resetForm">
                        شحنة جديدة
                    </b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0">البحث والفلترة في شحنات تركيا السابقة</h6>
                <b-button size="sm" variant="outline-secondary" @click="resetFilters">مسح الفلاتر</b-button>
            </div>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الشحنة">
                        <b-form-input v-model.trim="filters.ref" @keyup.enter="loadShipments"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="تاريخ من">
                        <b-form-input type="date" v-model="filters.date_from"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="تاريخ إلى">
                        <b-form-input type="date" v-model="filters.date_to"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم الشركة">
                        <b-form-input v-model.trim="filters.company" @keyup.enter="loadShipments"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="إجمالي المشتريات من $">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="filters.total_purchases_min" @keyup.enter="loadShipments"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="إجمالي المشتريات إلى $">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="filters.total_purchases_max" @keyup.enter="loadShipments"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12" class="mb-3">
                    <b-button variant="primary" :disabled="loadingShipments" @click="loadShipments">
                        بحث
                    </b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card>
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0">الشحنات المحفوظة</h6>
                <small class="text-muted">{{shipments.length}} نتيجة</small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>رقم الشحنة</th>
                        <th>التاريخ</th>
                        <th>إجمالي المشتريات $</th>
                        <th>عدد الشركات</th>
                        <th>عامل الشحن</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="loadingShipments">
                        <td colspan="6" class="text-center text-muted">جاري تحميل الشحنات...</td>
                    </tr>
                    <tr v-else-if="!shipments.length">
                        <td colspan="6" class="text-center text-muted">لا توجد شحنات محفوظة</td>
                    </tr>
                    <tr v-for="row in shipments" :key="row.id" v-else>
                        <td>{{row.ref}}</td>
                        <td>{{row.date}}</td>
                        <td>{{formatNumber(row.summary && row.summary.totalPurchasesUsd)}}</td>
                        <td>{{row.companies_count}}</td>
                        <td>{{row.shipping_worker_name || "-"}}</td>
                        <td>
                            <b-button size="sm" variant="primary" @click="loadShipment(row.id)">فتح التفاصيل</b-button>
                            <b-button size="sm" variant="danger" @click="deleteShipment(row.id)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>
    </div>
</template>

<script>
export default {
    metaInfo: {
        title: "Turkey Shipping"
    },
    data() {
        return {
            shipment: {
                ref: "",
                date: new Date().toISOString().slice(0, 10),
                shipping_worker_name: "",
                packages: 0,
                exchange_rate: 0,
                local_transport_ils: 0,
                external_transport_ils: 0,
                bank_fees_usd: 0,
                previous_shipping_balance_usd: 0,
                remaining_shipping_transfer_usd: 0,
                notes: ""
            },
            company: {
                name: "",
                purchases_usd: 0,
                high_price_pieces: 0,
                low_price_pieces: 0
            },
            companies: [],
            transfer: this.emptyTransfer(),
            transfers: [],
            shipments: [],
            filters: {
                ref: "",
                date_from: "",
                date_to: "",
                company: "",
                total_purchases_min: "",
                total_purchases_max: ""
            },
            workerAccounts: [],
            saving: false,
            loadingShipments: false,
            editingId: null
        };
    },
    mounted() {
        this.loadWorkerAccounts();
        this.loadShipments();
    },
    computed: {
        transferTotals() {
            return this.transfers.reduce((carry, row) => {
                carry.usd += Number(row.amount_usd || 0);
                carry.ils += Number(row.amount_usd || 0) * Number(row.exchange_rate || 0);
                return carry;
            }, { usd: 0, ils: 0 });
        },
        // With transfers, the rate before expenses is their weighted average: Σ(amount × rate) / Σ(amount).
        exchangeRate() {
            if (this.transfers.length) {
                return this.transferTotals.usd > 0 ? this.transferTotals.ils / this.transferTotals.usd : 0;
            }
            return Number(this.shipment.exchange_rate || 0);
        },
        summary() {
            const totals = this.companies.reduce((carry, row) => {
                carry.totalPurchasesUsd += Number(row.purchases_usd || 0);
                carry.totalHighPieces += Number(row.high_price_pieces || 0);
                carry.totalLowPieces += Number(row.low_price_pieces || 0);
                return carry;
            }, {
                totalPurchasesUsd: 0,
                totalHighPieces: 0,
                totalLowPieces: 0
            });
            totals.totalPieces = totals.totalHighPieces + totals.totalLowPieces;
            totals.workerFeesUsd = (totals.totalHighPieces * 0.15) + (totals.totalLowPieces * 0.075);
            totals.transportIls = Number(this.shipment.local_transport_ils || 0) + Number(this.shipment.external_transport_ils || 0);
            totals.transportUsd = this.exchangeRate > 0 ? totals.transportIls / this.exchangeRate : 0;
            totals.totalExpensesUsd = totals.workerFeesUsd + Number(this.shipment.bank_fees_usd || 0) + totals.transportUsd;
            totals.expensesRate = totals.totalPurchasesUsd > 0 ? totals.totalExpensesUsd / totals.totalPurchasesUsd : 0;
            totals.exchangeRateAfterExpenses = this.exchangeRate + (totals.expensesRate * this.exchangeRate);
            return totals;
        },
        selectedWorkerAccount() {
            const name = (this.shipment.shipping_worker_name || "").trim();
            return this.workerAccounts.find(worker => worker.employee_name === name && worker.status === "active") || null;
        },
        summaryCards() {
            return [
                { label: "عدد الشركات", value: this.formatNumber(this.companies.length) },
                { label: "إجمالي المشتريات $", value: this.formatNumber(this.summary.totalPurchasesUsd) },
                { label: "إجمالي عدد القطع", value: this.formatNumber(this.summary.totalPieces) },
                { label: "أجرة العمال $", value: this.formatNumber(this.summary.workerFeesUsd) },
                { label: "عدد الطرود", value: this.formatNumber(this.shipment.packages) },
                { label: "إجمالي النقل شيكل", value: this.formatNumber(this.summary.transportIls) },
                { label: "إجمالي النقل $", value: this.formatNumber(this.summary.transportUsd) },
                { label: "إجمالي مصاريف الشحنة $", value: this.formatNumber(this.summary.totalExpensesUsd) },
                { label: "نسبة المصاريف", value: (this.summary.expensesRate * 100).toFixed(2) + "%" },
                { label: "سعر الدولار قبل المصروف", value: this.formatNumber(this.exchangeRate, 3) },
                { label: "سعر الدولار بعد المصروف", value: this.formatNumber(this.summary.exchangeRateAfterExpenses, 3) },
                { label: "رصيد شركة الشحن السابق $", value: this.formatNumber(this.shipment.previous_shipping_balance_usd) },
                { label: "المتبقي للتحويل $", value: this.formatNumber(this.shipment.remaining_shipping_transfer_usd) }
            ];
        }
    },
    methods: {
        loadWorkerAccounts() {
            axios.get("employee-wages").then(response => {
                this.workerAccounts = response.data.accounts || [];
            }).catch(() => {
                this.workerAccounts = [];
            });
        },
        addCompany() {
            if (!this.company.name) {
                return;
            }
            this.companies.push({ ...this.company });
            this.company = {
                name: "",
                purchases_usd: 0,
                high_price_pieces: 0,
                low_price_pieces: 0
            };
        },
        emptyTransfer() {
            return {
                date: new Date().toISOString().slice(0, 10),
                amount_usd: 0,
                exchange_rate: 0,
                notes: ""
            };
        },
        addTransfer() {
            if (!(Number(this.transfer.amount_usd) > 0) || !(Number(this.transfer.exchange_rate) > 0)) {
                this.toast("اكتب مبلغ الحوالة وسعر الصرف", "warning");
                return;
            }
            this.transfers.push({ ...this.transfer });
            this.transfer = this.emptyTransfer();
        },
        totalPieces(row) {
            return Number(row.high_price_pieces || 0) + Number(row.low_price_pieces || 0);
        },
        formatNumber(value, digits = 2) {
            return Number(value || 0).toLocaleString("en-US", {
                minimumFractionDigits: 0,
                maximumFractionDigits: digits
            });
        },
        loadShipments() {
            this.loadingShipments = true;
            axios.get("turkey-shipments", { params: this.filterParams() }).then(response => {
                this.shipments = response.data.shipments || [];
            }).catch(error => this.toast(this.errorMessage(error), "danger"))
                .finally(() => {
                    this.loadingShipments = false;
                });
        },
        filterParams() {
            const params = {};
            Object.keys(this.filters).forEach(key => {
                const value = this.filters[key];
                if (value !== "" && value !== null && value !== undefined) {
                    params[key] = value;
                }
            });
            return params;
        },
        resetFilters() {
            this.filters = {
                ref: "",
                date_from: "",
                date_to: "",
                company: "",
                total_purchases_min: "",
                total_purchases_max: ""
            };
            this.loadShipments();
        },
        payload() {
            return {
                ref: this.shipment.ref,
                date: this.shipment.date,
                shipping_worker_name: this.shipment.shipping_worker_name,
                packages: this.shipment.packages,
                exchange_rate: this.shipment.exchange_rate,
                bank_fees_usd: this.shipment.bank_fees_usd,
                local_transport_ils: this.shipment.local_transport_ils,
                external_transport_ils: this.shipment.external_transport_ils,
                previous_shipping_balance_usd: this.shipment.previous_shipping_balance_usd,
                remaining_shipping_transfer_usd: this.shipment.remaining_shipping_transfer_usd,
                notes: this.shipment.notes,
                companies: this.companies,
                transfers: this.transfers
            };
        },
        saveShipment() {
            if (!this.companies.length) {
                this.toast("أضف شركة واحدة على الأقل", "danger");
                return;
            }
            this.saving = true;
            const request = this.editingId
                ? axios.put("turkey-shipments/" + this.editingId, this.payload())
                : axios.post("turkey-shipments", this.payload());
            request.then(() => {
                this.toast("تم حفظ الشحنة", "success");
                this.resetForm();
                this.loadShipments();
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.saving = false;
            });
        },
        loadShipment(id) {
            axios.get("turkey-shipments/" + id).then(response => {
                const data = response.data.shipment;
                this.editingId = data.id;
                this.shipment = {
                    ref: data.ref,
                    date: data.date,
                    shipping_worker_name: data.shipping_worker_name || "",
                    packages: data.packages,
                    exchange_rate: data.exchange_rate,
                    bank_fees_usd: data.bank_fees_usd,
                    local_transport_ils: data.local_transport_ils,
                    external_transport_ils: data.external_transport_ils,
                    previous_shipping_balance_usd: data.previous_shipping_balance_usd,
                    remaining_shipping_transfer_usd: data.remaining_shipping_transfer_usd,
                    notes: data.notes || ""
                };
                this.companies = (data.companies || []).map(row => ({
                    name: row.name,
                    purchases_usd: row.purchases_usd,
                    high_price_pieces: row.high_price_pieces,
                    low_price_pieces: row.low_price_pieces
                }));
                this.transfers = (data.transfers || []).map(row => ({
                    date: row.date || "",
                    amount_usd: row.amount_usd,
                    exchange_rate: row.exchange_rate,
                    notes: row.notes || ""
                }));
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        deleteShipment(id) {
            if (!window.confirm("هل أنت متأكد من حذف الشحنة؟")) {
                return;
            }
            axios.delete("turkey-shipments/" + id).then(() => {
                this.toast("تم حذف الشحنة", "success");
                if (this.editingId === id) {
                    this.resetForm();
                }
                this.loadShipments();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetForm() {
            this.editingId = null;
            this.shipment = {
                ref: "",
                date: new Date().toISOString().slice(0, 10),
                shipping_worker_name: "",
                packages: 0,
                exchange_rate: 0,
                local_transport_ils: 0,
                external_transport_ils: 0,
                bank_fees_usd: 0,
                previous_shipping_balance_usd: 0,
                remaining_shipping_transfer_usd: 0,
                notes: ""
            };
            this.companies = [];
            this.transfer = this.emptyTransfer();
            this.transfers = [];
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
            return "حدث خطأ غير متوقع";
        }
    }
};
</script>

<style scoped>
.exchange-rate-after-expenses h5 {
    color: #c82333;
    font-weight: 700;
}
</style>
