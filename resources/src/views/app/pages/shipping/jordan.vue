<template>
    <div class="main-content jordan-shipping-page">
        <breadcumb page="شحنات الأردن" folder="الشحن"/>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الشحنة">
                        <b-form-input v-model="shipment.ref" disabled></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="تاريخ الشحنة">
                        <b-form-input type="date" v-model="shipment.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم عامل الشحن">
                        <b-form-input v-model="shipment.shipping_worker_name" list="jordan-shipping-workers"></b-form-input>
                        <datalist id="jordan-shipping-workers">
                            <option v-for="worker in workerAccounts" :key="worker.id" :value="worker.employee_name"></option>
                        </datalist>
                        <small v-if="shipment.shipping_worker_name && !selectedWorkerAccount" class="text-danger">
                            لا يوجد حساب أجور بهذا الاسم، لن تُضاف نسبة المتسوق
                        </small>
                        <small v-else-if="selectedWorkerAccount && summary.shopperFeesJod > 0" class="text-success">
                            سيُضاف {{formatNumber(summary.shopperFeesJod)}} دينار لأجور {{selectedWorkerAccount.employee_name}} عند الحفظ
                        </small>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="حالة الشحنة">
                        <b-form-select v-model="shipment.status" :options="statusOptions"></b-form-select>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="سعر صرف يدوي عند عدم وجود حوالات">
                        <b-form-input type="number" min="0" step="0.001" v-model.number="shipment.exchange_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="سعر شحن الفئة الأولى">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.first_class_shipping_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="سعر شحن الفئة الثانية">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.second_class_shipping_rate"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="أجور الحوالات - دينار">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.transfer_fees_jod"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="نسبة المتسوق">
                        <b-input-group append="%">
                            <b-form-input type="number" min="0" step="0.01" v-model.number="shipment.shopper_rate"></b-form-input>
                        </b-input-group>
                    </b-form-group>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <h6 class="mb-3">حوالات الدينار الأردني</h6>
            <b-row class="align-items-end">
                <b-col lg="4" md="6" sm="12">
                    <b-form-group label="المبلغ المحول بالدينار">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="transfer.amount_jod"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="4" md="6" sm="12">
                    <b-form-group label="المبلغ المدفوع بالشيكل">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="transfer.paid_nis"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="سعر الصرف">
                        <b-form-input :value="formatNumber(transferExchangeRate(transfer), 3)" disabled></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-button block variant="primary" @click="addTransfer">إضافة حوالة</b-button>
                </b-col>
            </b-row>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>المبلغ بالدينار</th>
                        <th>المدفوع بالشيكل</th>
                        <th>سعر الصرف</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!transfers.length">
                        <td colspan="4" class="text-center text-muted">لا توجد حوالات مضافة</td>
                    </tr>
                    <tr v-for="(row, index) in transfers" :key="index">
                        <td>{{formatNumber(row.amount_jod)}}</td>
                        <td>{{formatNumber(row.paid_nis)}}</td>
                        <td>{{formatNumber(transferExchangeRate(row), 3)}}</td>
                        <td>
                            <b-button size="sm" variant="danger" @click="transfers.splice(index, 1)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                    <tfoot v-if="transfers.length">
                    <tr>
                        <th>{{formatNumber(transferSummary.totalJod)}}</th>
                        <th>{{formatNumber(transferSummary.totalNis)}}</th>
                        <th>{{formatNumber(transferSummary.weightedExchangeRate, 3)}}</th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </b-card>

        <b-card class="mb-3">
            <h6 class="mb-3">الشركات والمشاغل داخل الشحنة</h6>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم الشركة أو المشغل">
                        <b-form-input v-model="supplier.name"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="قيمة المشتريات بالدينار">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="supplier.purchases_jod"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="عدد قطع الفئة الأولى">
                        <b-form-input type="number" min="0" v-model.number="supplier.first_class_pieces"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="عدد قطع الفئة الثانية">
                        <b-form-input type="number" min="0" v-model.number="supplier.second_class_pieces"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-button variant="primary" @click="addSupplier">إضافة شركة / مشغل</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>اسم الشركة / المشغل</th>
                        <th>قيمة المشتريات دينار</th>
                        <th>قطع الفئة الأولى</th>
                        <th>قطع الفئة الثانية</th>
                        <th>إجمالي القطع</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!suppliers.length">
                        <td colspan="6" class="text-center text-muted">لا توجد شركات أو مشاغل داخل الشحنة</td>
                    </tr>
                    <tr v-for="(row, index) in suppliers" :key="index">
                        <td>{{row.name}}</td>
                        <td>{{formatNumber(row.purchases_jod)}}</td>
                        <td>{{formatNumber(row.first_class_pieces)}}</td>
                        <td>{{formatNumber(row.second_class_pieces)}}</td>
                        <td>{{formatNumber(totalPieces(row))}}</td>
                        <td>
                            <b-button size="sm" variant="danger" @click="suppliers.splice(index, 1)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                    <tfoot v-if="suppliers.length">
                    <tr>
                        <th>المجموع</th>
                        <th>{{formatNumber(summary.totalPurchasesJod)}}</th>
                        <th>{{formatNumber(summary.totalFirstClassPieces)}}</th>
                        <th>{{formatNumber(summary.totalSecondClassPieces)}}</th>
                        <th>{{formatNumber(summary.totalPieces)}}</th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </b-card>

        <b-card class="mb-3">
            <b-row>
                <b-col lg="3" md="6" sm="12" v-for="item in summaryCards" :key="item.label" class="mb-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted">{{item.label}}</div>
                        <h5 class="mb-0">{{item.value}}</h5>
                    </div>
                </b-col>
            </b-row>
            <div class="text-right">
                <b-button variant="outline-success" @click="approveShipment">اعتماد الشحنة</b-button>
                <b-button variant="success" :disabled="saving || !suppliers.length" @click="saveShipment">
                    {{ editingId ? "تحديث الشحنة" : "حفظ الشحنة" }}
                </b-button>
                <b-button v-if="editingId" variant="outline-secondary" @click="resetForm">شحنة جديدة</b-button>
            </div>
        </b-card>

        <b-card class="mb-3">
            <h6 class="mb-3">فلترة شحنات الأردن السابقة</h6>
            <b-row class="align-items-end">
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="رقم الشحنة">
                        <b-form-input v-model="filters.ref"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="من تاريخ">
                        <b-form-input type="date" v-model="filters.date_from"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="إلى تاريخ">
                        <b-form-input type="date" v-model="filters.date_to"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="اسم الشركة / المشغل">
                        <b-form-input v-model="filters.supplier"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="مشتريات من">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="filters.total_purchases_min"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4" sm="12">
                    <b-form-group label="مشتريات إلى">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="filters.total_purchases_max"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-button variant="primary" @click="loadShipments">بحث</b-button>
                    <b-button variant="outline-secondary" @click="resetFilters">مسح الفلاتر</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card>
            <h6 class="mb-3">الشحنات المحفوظة</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>رقم الشحنة</th>
                        <th>التاريخ</th>
                        <th>إجمالي المشتريات</th>
                        <th>عدد الشركات / المشاغل</th>
                        <th>عامل الشحن</th>
                        <th>الحالة</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!shipments.length">
                        <td colspan="7" class="text-center text-muted">لا توجد شحنات مطابقة</td>
                    </tr>
                    <tr v-for="row in shipments" :key="row.id">
                        <td>{{row.ref}}</td>
                        <td>{{row.date}}</td>
                        <td>{{formatNumber(row.summary && row.summary.totalPurchasesJod)}}</td>
                        <td>{{row.suppliers_count}}</td>
                        <td>{{row.shipping_worker_name || "-"}}</td>
                        <td>{{row.status === "approved" ? "معتمدة" : "مسودة"}}</td>
                        <td>
                            <b-button size="sm" variant="primary" @click="loadShipment(row.id)">فتح</b-button>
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
        title: "Jordan Shipping"
    },
    data() {
        return {
            shipment: this.emptyShipment(),
            supplier: this.emptySupplier(),
            transfer: this.emptyTransfer(),
            suppliers: [],
            transfers: [],
            filters: this.emptyFilters(),
            statusOptions: [
                { value: "draft", text: "مسودة" },
                { value: "approved", text: "معتمدة" }
            ],
            shipments: [],
            workerAccounts: [],
            saving: false,
            editingId: null
        };
    },
    mounted() {
        this.loadWorkerAccounts();
        this.loadShipments();
    },
    computed: {
        transferSummary() {
            const totals = this.transfers.reduce((carry, row) => {
                carry.totalJod += Number(row.amount_jod || 0);
                carry.totalNis += Number(row.paid_nis || 0);
                return carry;
            }, { totalJod: 0, totalNis: 0 });

            totals.weightedExchangeRate = totals.totalJod > 0 ? totals.totalNis / totals.totalJod : 0;
            return totals;
        },
        effectiveExchangeRateBeforeExpenses() {
            return this.transferSummary.weightedExchangeRate > 0
                ? this.transferSummary.weightedExchangeRate
                : Number(this.shipment.exchange_rate || 0);
        },
        selectedWorkerAccount() {
            const name = (this.shipment.shipping_worker_name || "").trim();
            return this.workerAccounts.find(worker => worker.employee_name === name && worker.status === "active") || null;
        },
        summary() {
            const totals = this.suppliers.reduce((carry, row) => {
                carry.totalPurchasesJod += Number(row.purchases_jod || 0);
                carry.totalFirstClassPieces += Number(row.first_class_pieces || 0);
                carry.totalSecondClassPieces += Number(row.second_class_pieces || 0);
                return carry;
            }, {
                totalPurchasesJod: 0,
                totalFirstClassPieces: 0,
                totalSecondClassPieces: 0
            });

            totals.totalPieces = totals.totalFirstClassPieces + totals.totalSecondClassPieces;
            totals.shopperFeesJod = totals.totalPurchasesJod * (Number(this.shipment.shopper_rate || 0) / 100);
            totals.firstClassShippingJod = totals.totalFirstClassPieces * Number(this.shipment.first_class_shipping_rate || 0);
            totals.secondClassShippingJod = totals.totalSecondClassPieces * Number(this.shipment.second_class_shipping_rate || 0);
            totals.totalShippingJod = totals.firstClassShippingJod + totals.secondClassShippingJod;
            totals.totalExpensesJod = totals.shopperFeesJod + Number(this.shipment.transfer_fees_jod || 0) + totals.totalShippingJod;
            totals.expensesRate = totals.totalPurchasesJod > 0 ? totals.totalExpensesJod / totals.totalPurchasesJod : 0;
            totals.exchangeRateAfterExpenses = this.effectiveExchangeRateBeforeExpenses + (totals.expensesRate * this.effectiveExchangeRateBeforeExpenses);
            return totals;
        },
        summaryCards() {
            return [
                { label: "عدد الشركات أو المشاغل", value: this.formatNumber(this.suppliers.length) },
                { label: "إجمالي المشتريات دينار", value: this.formatNumber(this.summary.totalPurchasesJod) },
                { label: "إجمالي الحوالات دينار", value: this.formatNumber(this.transferSummary.totalJod) },
                { label: "إجمالي الحوالات شيكل", value: this.formatNumber(this.transferSummary.totalNis) },
                { label: "سعر الدينار قبل المصروف", value: this.formatNumber(this.effectiveExchangeRateBeforeExpenses, 3) },
                { label: "إجمالي عدد القطع", value: this.formatNumber(this.summary.totalPieces) },
                { label: "قطع الفئة الأولى", value: this.formatNumber(this.summary.totalFirstClassPieces) },
                { label: "قطع الفئة الثانية", value: this.formatNumber(this.summary.totalSecondClassPieces) },
                { label: "نسبة المتسوق دينار", value: this.formatNumber(this.summary.shopperFeesJod) },
                { label: "أجور الحوالات دينار", value: this.formatNumber(this.shipment.transfer_fees_jod) },
                { label: "أجور نقل الفئة الأولى", value: this.formatNumber(this.summary.firstClassShippingJod) },
                { label: "أجور نقل الفئة الثانية", value: this.formatNumber(this.summary.secondClassShippingJod) },
                { label: "إجمالي أجور النقل", value: this.formatNumber(this.summary.totalShippingJod) },
                { label: "إجمالي مصاريف الشحنة", value: this.formatNumber(this.summary.totalExpensesJod) },
                { label: "نسبة المصاريف", value: (this.summary.expensesRate * 100).toFixed(2) + "%" },
                { label: "سعر الدينار بعد المصروف", value: this.formatNumber(this.summary.exchangeRateAfterExpenses, 3) }
            ];
        }
    },
    methods: {
        emptyShipment() {
            return {
                ref: "",
                date: new Date().toISOString().slice(0, 10),
                shipping_worker_name: "",
                status: "draft",
                exchange_rate: 0,
                first_class_shipping_rate: 1.10,
                second_class_shipping_rate: 0.60,
                transfer_fees_jod: 0,
                shopper_rate: 10
            };
        },
        emptySupplier() {
            return {
                name: "",
                purchases_jod: 0,
                first_class_pieces: 0,
                second_class_pieces: 0
            };
        },
        emptyTransfer() {
            return {
                amount_jod: 0,
                paid_nis: 0
            };
        },
        emptyFilters() {
            return {
                ref: "",
                date_from: "",
                date_to: "",
                supplier: "",
                total_purchases_min: "",
                total_purchases_max: ""
            };
        },
        loadWorkerAccounts() {
            axios.get("employee-wages").then(response => {
                this.workerAccounts = response.data.accounts || [];
            }).catch(() => {
                this.workerAccounts = [];
            });
        },
        addSupplier() {
            if (!this.supplier.name) {
                return;
            }
            this.suppliers.push(Object.assign({}, this.supplier));
            this.supplier = this.emptySupplier();
        },
        addTransfer() {
            if (!Number(this.transfer.amount_jod || 0) && !Number(this.transfer.paid_nis || 0)) {
                return;
            }
            this.transfers.push(Object.assign({}, this.transfer));
            this.transfer = this.emptyTransfer();
        },
        transferExchangeRate(row) {
            const amount = Number(row.amount_jod || 0);
            return amount > 0 ? Number(row.paid_nis || 0) / amount : 0;
        },
        approveShipment() {
            this.shipment.status = "approved";
            this.$bvToast && this.$bvToast.toast("تم اعتماد شحنة الأردن حسابياً", { variant: "success" });
        },
        loadShipments() {
            axios.get("jordan-shipments", { params: this.filterParams() }).then(response => {
                this.shipments = response.data.shipments || [];
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        filterParams() {
            const params = {};
            Object.keys(this.filters).forEach(key => {
                if (this.filters[key] !== "" && this.filters[key] !== null && this.filters[key] !== undefined) {
                    params[key] = this.filters[key];
                }
            });
            return params;
        },
        resetFilters() {
            this.filters = this.emptyFilters();
            this.loadShipments();
        },
        payload() {
            return {
                ref: this.shipment.ref,
                date: this.shipment.date,
                shipping_worker_name: this.shipment.shipping_worker_name,
                status: this.shipment.status,
                exchange_rate: this.effectiveExchangeRateBeforeExpenses,
                first_class_shipping_rate: this.shipment.first_class_shipping_rate,
                second_class_shipping_rate: this.shipment.second_class_shipping_rate,
                transfer_fees_jod: this.shipment.transfer_fees_jod,
                shopper_rate: Number(this.shipment.shopper_rate || 0) / 100,
                suppliers: this.suppliers.map(row => ({
                    name: row.name,
                    purchases_jod: row.purchases_jod,
                    first_class_pieces: row.first_class_pieces,
                    second_class_pieces: row.second_class_pieces
                })),
                transfers: this.transfers.map(row => ({
                    amount_jod: row.amount_jod,
                    paid_nis: row.paid_nis
                }))
            };
        },
        saveShipment() {
            if (!this.suppliers.length) {
                this.toast("أضف شركة أو مشغلاً واحداً على الأقل", "danger");
                return;
            }
            this.saving = true;
            const request = this.editingId
                ? axios.put("jordan-shipments/" + this.editingId, this.payload())
                : axios.post("jordan-shipments", this.payload());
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
            axios.get("jordan-shipments/" + id).then(response => {
                const data = response.data.shipment;
                this.editingId = data.id;
                this.shipment = {
                    ref: data.ref,
                    date: data.date,
                    shipping_worker_name: data.shipping_worker_name || "",
                    status: data.status,
                    exchange_rate: data.exchange_rate,
                    first_class_shipping_rate: data.first_class_shipping_rate,
                    second_class_shipping_rate: data.second_class_shipping_rate,
                    transfer_fees_jod: data.transfer_fees_jod,
                    shopper_rate: Number(data.shopper_rate || 0) * 100
                };
                this.suppliers = (data.suppliers || []).map(row => ({
                    name: row.name,
                    purchases_jod: row.purchases_jod,
                    first_class_pieces: row.first_class_pieces,
                    second_class_pieces: row.second_class_pieces
                }));
                this.transfers = (data.transfers || []).map(row => ({
                    amount_jod: row.amount_jod,
                    paid_nis: row.paid_nis
                }));
                window.scrollTo({ top: 0, behavior: "smooth" });
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        deleteShipment(id) {
            if (!window.confirm("هل أنت متأكد من حذف الشحنة؟")) {
                return;
            }
            axios.delete("jordan-shipments/" + id).then(() => {
                this.toast("تم حذف الشحنة", "success");
                if (this.editingId === id) {
                    this.resetForm();
                }
                this.loadShipments();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetForm() {
            this.editingId = null;
            this.shipment = this.emptyShipment();
            this.supplier = this.emptySupplier();
            this.transfer = this.emptyTransfer();
            this.suppliers = [];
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
        },
        totalPieces(row) {
            return Number(row.first_class_pieces || 0) + Number(row.second_class_pieces || 0);
        },
        formatNumber(value, digits = 2) {
            return Number(value || 0).toLocaleString("en-US", {
                minimumFractionDigits: 0,
                maximumFractionDigits: digits
            });
        }
    }
};
</script>
