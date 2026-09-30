<template>
    <div class="main-content china-shipping-page">
        <breadcumb page="شحنات الصين" folder="الشحن"/>

        <b-alert show variant="warning" class="mb-3">
            معامل المصروف المستخدم ثابت على 0.7، ويتم احتساب تكلفة الشيكل بعد المصروف من قيمة RMB مباشرة.
        </b-alert>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم الكونتينر">
                        <b-form-input :value="container.number || 'يتم إنشاؤه تلقائياً عند الحفظ'" disabled></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم الكونتينر">
                        <b-form-input v-model="container.name"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="تاريخ الكونتينر">
                        <b-form-input type="date" v-model="container.date"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم عامل الشحن">
                        <b-form-input v-model="container.shipping_worker_name" list="china-shipping-workers"></b-form-input>
                        <datalist id="china-shipping-workers">
                            <option v-for="worker in workerAccounts" :key="worker.id" :value="worker.employee_name"></option>
                        </datalist>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="معامل المصروف">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="container.expense_factor" disabled></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="6" md="12" sm="12">
                    <b-form-group label="ملاحظات">
                        <b-form-input v-model="container.notes"></b-form-input>
                    </b-form-group>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <b-row class="align-items-end">
                <b-col lg="4" md="6" sm="12">
                    <b-form-group label="تصنيف الصنف">
                        <b-input-group>
                            <b-form-select v-model="entry.category" :options="categoryOptions"></b-form-select>
                            <b-input-group-append>
                                <b-button variant="outline-secondary" @click="$bvModal.show('china-category-modal')">إدارة</b-button>
                            </b-input-group-append>
                        </b-input-group>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="الكمية">
                        <b-form-input type="number" min="0" v-model.number="entry.quantity"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="سعر القطعة RMB">
                        <b-form-input type="number" min="0" step="0.01" v-model.number="entry.unit_price_rmb"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="6" sm="12">
                    <b-form-group label="إجمالي القيمة RMB">
                        <b-form-input :value="formatNumber(entryTotal(entry))" disabled></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="12" sm="12">
                    <b-button variant="primary" block @click="addEntry">إضافة صنف</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h5 class="mb-0">إدخالات الكونتينر</h5>
                <b-button variant="outline-secondary" size="sm" @click="printSummary">طباعة الملخص</b-button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>تصنيف الصنف</th>
                        <th>الكمية</th>
                        <th>سعر القطعة RMB</th>
                        <th>إجمالي القيمة RMB</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!entries.length">
                        <td colspan="5" class="text-center text-muted">لا توجد أصناف داخل الكونتينر</td>
                    </tr>
                    <tr v-for="(row, index) in entries" :key="index">
                        <td><b-form-select v-model="row.category" :options="categoryOptions"></b-form-select></td>
                        <td><b-form-input type="number" min="0" v-model.number="row.quantity"></b-form-input></td>
                        <td><b-form-input type="number" min="0" step="0.01" v-model.number="row.unit_price_rmb"></b-form-input></td>
                        <td>{{formatNumber(entryTotal(row))}}</td>
                        <td><b-button size="sm" variant="danger" @click="entries.splice(index, 1)">حذف</b-button></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>

        <b-card class="mb-3">
            <h5 class="mb-2">نتيجة التصنيفات</h5>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>اسم الصنف</th>
                        <th>إجمالي عدد القطع</th>
                        <th>إجمالي القيمة RMB</th>
                        <th>معدل سعر القطعة RMB</th>
                        <th>معدل سعر القطعة بالشيكل بعد المصروف (NIS)</th>
                        <th>التكلفة النهائية بالشيكل بعد المصروف (NIS)</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!groupedCategories.length">
                        <td colspan="6" class="text-center text-muted">لا توجد نتائج بعد</td>
                    </tr>
                    <tr v-for="row in groupedCategories" :key="row.category">
                        <td>{{row.category}}</td>
                        <td>{{formatNumber(row.quantity)}}</td>
                        <td>{{formatNumber(row.totalRmb)}}</td>
                        <td>{{formatNumber(row.averageRmb)}}</td>
                        <td>{{formatNumber(row.averageNisAfterExpense)}}</td>
                        <td>{{formatNumber(row.finalCostNis)}}</td>
                    </tr>
                    </tbody>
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
                <b-button variant="outline-success" @click="approveContainer">اعتماد الكونتينر</b-button>
                <b-button variant="success" :disabled="saving" @click="saveContainer">
                    {{ editingId ? "تحديث الكونتينر" : "حفظ الكونتينر" }}
                </b-button>
                <b-button v-if="editingId" variant="outline-secondary" @click="resetForm">كونتينر جديد</b-button>
            </div>
        </b-card>

        <b-card class="mb-3">
            <h6 class="mb-3">فلترة كونتينرات الصين السابقة</h6>
            <b-row class="align-items-end">
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="رقم أو اسم الكونتينر">
                        <b-form-input v-model="filters.number" @keyup.enter="loadContainers"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="من تاريخ">
                        <b-form-input type="date" v-model="filters.date_from"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="إلى تاريخ">
                        <b-form-input type="date" v-model="filters.date_to"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6" sm="12">
                    <b-form-group label="اسم الصنف">
                        <b-form-input v-model="filters.category"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col cols="12">
                    <b-button variant="primary" @click="loadContainers">بحث</b-button>
                    <b-button variant="outline-secondary" @click="resetFilters">مسح الفلاتر</b-button>
                </b-col>
            </b-row>
        </b-card>

        <b-card>
            <h6 class="mb-3">الكونتينرات المحفوظة</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                    <tr>
                        <th>رقم الكونتينر</th>
                        <th>اسم الكونتينر</th>
                        <th>تاريخ الكونتينر</th>
                        <th>عدد التصنيفات / الأصناف</th>
                        <th>إجمالي عدد القطع</th>
                        <th>إجمالي قيمة البضاعة RMB</th>
                        <th>إجمالي التكلفة NIS بعد المصروف</th>
                        <th>معامل المصروف</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!containers.length">
                        <td colspan="9" class="text-center text-muted">لا توجد كونتينرات مطابقة</td>
                    </tr>
                    <tr v-for="row in containers" :key="row.id">
                        <td>{{row.number || row.ref}}</td>
                        <td>{{row.name || "-"}}</td>
                        <td>{{row.date}}</td>
                        <td>{{formatNumber(row.summary && row.summary.categoryCount)}}</td>
                        <td>{{formatNumber(row.summary && row.summary.totalPieces)}}</td>
                        <td>{{formatNumber(row.summary && row.summary.totalRmb)}}</td>
                        <td>{{formatNumber(row.summary && row.summary.finalTotalIls)}}</td>
                        <td>{{formatNumber(row.expense_factor)}}</td>
                        <td>
                            <b-button size="sm" variant="primary" @click="loadContainer(row.id)">فتح</b-button>
                            <b-button size="sm" variant="danger" @click="deleteContainer(row.id)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-card>

        <b-modal id="china-category-modal" title="إدارة تصنيفات الأصناف" hide-footer>
            <b-form-group label="اسم التصنيف">
                <b-input-group>
                    <b-form-input v-model.trim="categoryForm.name" @keyup.enter="saveCategory"></b-form-input>
                    <b-input-group-append>
                        <b-button variant="primary" :disabled="categorySaving || !categoryForm.name" @click="saveCategory">
                            {{ categoryForm.id ? "تعديل" : "إضافة" }}
                        </b-button>
                    </b-input-group-append>
                </b-input-group>
            </b-form-group>
            <b-button v-if="categoryForm.id" size="sm" variant="outline-secondary" class="mb-3" @click="resetCategoryForm">إلغاء التعديل</b-button>

            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                    <tr>
                        <th>التصنيف</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="!categories.length">
                        <td colspan="2" class="text-center text-muted">لا توجد تصنيفات</td>
                    </tr>
                    <tr v-for="category in categories" :key="category.id">
                        <td>{{category.name}}</td>
                        <td class="text-center">
                            <b-button size="sm" variant="outline-primary" @click="editCategory(category)">تعديل</b-button>
                            <b-button size="sm" variant="outline-danger" @click="deleteCategory(category)">حذف</b-button>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-modal>
    </div>
</template>

<script>
export default {
    metaInfo: {
        title: "China Shipping"
    },
    data() {
        return {
            container: this.emptyContainer(),
            entry: this.emptyEntry(),
            filters: this.emptyFilters(),
            categories: [],
            categoryForm: { id: null, name: "", originalName: "" },
            categorySaving: false,
            entries: [],
            containers: [],
            workerAccounts: [],
            saving: false,
            editingId: null
        };
    },
    mounted() {
        this.loadWorkerAccounts();
        this.loadCategories();
        this.loadContainers();
    },
    computed: {
        categoryNames() {
            const names = this.categories.map(category => typeof category === "string" ? category : category.name);
            this.entries.forEach(row => {
                if (row.category) {
                    names.push(row.category);
                }
            });
            return Array.from(new Set(names.filter(Boolean))).sort();
        },
        categoryOptions() {
            return [
                { value: "", text: "اختر التصنيف" },
                ...this.categoryNames.map(name => ({ value: name, text: name }))
            ];
        },
        groupedCategories() {
            const groups = {};
            this.entries.forEach(row => {
                const category = (row.category || "").trim();
                if (!category) {
                    return;
                }
                if (!groups[category]) {
                    groups[category] = { category, quantity: 0, totalRmb: 0 };
                }
                groups[category].quantity += Number(row.quantity || 0);
                groups[category].totalRmb += this.entryTotal(row);
            });

            return Object.values(groups).map(row => {
                const averageRmb = row.quantity > 0 ? row.totalRmb / row.quantity : 0;
                const averageNisAfterExpense = averageRmb * Number(this.container.expense_factor || 0);
                return Object.assign({}, row, {
                    averageRmb,
                    averageNisAfterExpense,
                    finalCostNis: row.quantity * averageNisAfterExpense
                });
            });
        },
        summary() {
            const totalPieces = this.entries.reduce((sum, row) => sum + Number(row.quantity || 0), 0);
            const totalRmb = this.entries.reduce((sum, row) => sum + this.entryTotal(row), 0);
            return {
                categoryCount: this.groupedCategories.length,
                totalPieces,
                totalRmb,
                finalTotalIls: totalRmb * Number(this.container.expense_factor || 0)
            };
        },
        summaryCards() {
            return [
                { label: "رقم الكونتينر", value: this.container.number || "يتم إنشاؤه تلقائياً" },
                { label: "اسم الكونتينر", value: this.container.name || "-" },
                { label: "تاريخ الكونتينر", value: this.container.date || "-" },
                { label: "عدد التصنيفات / الأصناف", value: this.formatNumber(this.summary.categoryCount) },
                { label: "إجمالي عدد القطع", value: this.formatNumber(this.summary.totalPieces) },
                { label: "إجمالي قيمة البضاعة RMB", value: this.formatNumber(this.summary.totalRmb) },
                { label: "إجمالي تكلفة البضاعة NIS بعد المصروف", value: this.formatNumber(this.summary.finalTotalIls) },
                { label: "معامل المصروف المستخدم", value: this.formatNumber(this.container.expense_factor) }
            ];
        }
    },
    methods: {
        emptyContainer() {
            return {
                number: "",
                name: "",
                date: new Date().toISOString().slice(0, 10),
                shipping_worker_name: "",
                expense_factor: 0.70,
                notes: "",
                approved: false
            };
        },
        emptyEntry() {
            return { category: "", quantity: 0, unit_price_rmb: 0, notes: "" };
        },
        emptyFilters() {
            return { number: "", date_from: "", date_to: "", category: "" };
        },
        loadWorkerAccounts() {
            axios.get("employee-wages").then(response => {
                this.workerAccounts = response.data.accounts || [];
            }).catch(() => {
                this.workerAccounts = [];
            });
        },
        loadCategories() {
            axios.get("china-item-categories").then(response => {
                this.categories = response.data.categories || [];
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        saveCategory() {
            if (!this.categoryForm.name) {
                return;
            }
            this.categorySaving = true;
            const payload = { name: this.categoryForm.name };
            const request = this.categoryForm.id
                ? axios.put("china-item-categories/" + this.categoryForm.id, payload)
                : axios.post("china-item-categories", payload);

            request.then(response => {
                const category = response.data.category;
                if (this.categoryForm.originalName) {
                    this.entries = this.entries.map(row => row.category === this.categoryForm.originalName
                        ? Object.assign({}, row, { category: category.name })
                        : row);
                }
                this.toast(this.categoryForm.id ? "تم تعديل التصنيف" : "تم إضافة التصنيف", "success");
                this.entry.category = category.name;
                this.resetCategoryForm();
                this.loadCategories();
            }).catch(error => this.toast(this.errorMessage(error), "danger"))
                .finally(() => {
                    this.categorySaving = false;
                });
        },
        editCategory(category) {
            this.categoryForm = { id: category.id, name: category.name, originalName: category.name };
        },
        deleteCategory(category) {
            if (!window.confirm("هل أنت متأكد من حذف التصنيف؟")) {
                return;
            }
            axios.delete("china-item-categories/" + category.id).then(() => {
                if (this.entry.category === category.name) {
                    this.entry.category = "";
                }
                this.toast("تم حذف التصنيف", "success");
                this.resetCategoryForm();
                this.loadCategories();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetCategoryForm() {
            this.categoryForm = { id: null, name: "", originalName: "" };
        },
        addEntry() {
            if (!this.entry.category && !Number(this.entry.quantity || 0) && !Number(this.entry.unit_price_rmb || 0)) {
                return;
            }
            this.entries.push(Object.assign({}, this.entry));
            this.entry = this.emptyEntry();
        },
        entryTotal(row) {
            return Number(row.quantity || 0) * Number(row.unit_price_rmb || 0);
        },
        approveContainer() {
            this.container.approved = true;
            this.$bvToast && this.$bvToast.toast("تم اعتماد الكونتينر حسابياً", { variant: "success" });
        },
        loadContainers() {
            axios.get("china-containers", { params: this.filterParams() }).then(response => {
                this.containers = response.data.containers || [];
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
            this.loadContainers();
        },
        payload() {
            return {
                name: this.container.name,
                date: this.container.date,
                shipping_worker_name: this.container.shipping_worker_name,
                expense_factor: this.container.expense_factor,
                approved: this.container.approved,
                notes: this.container.notes,
                entries: this.entries
                    .filter(row => row.category || Number(row.quantity || 0) || Number(row.unit_price_rmb || 0))
                    .map(row => ({
                        category: row.category || "غير مصنف",
                        quantity: row.quantity || 0,
                        unit_price_rmb: row.unit_price_rmb || 0,
                        notes: row.notes || ""
                    }))
            };
        },
        saveContainer() {
            this.saving = true;
            const request = this.editingId
                ? axios.put("china-containers/" + this.editingId, this.payload())
                : axios.post("china-containers", this.payload());
            request.then(() => {
                this.toast("تم حفظ الكونتينر", "success");
                this.resetForm();
                this.loadContainers();
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.saving = false;
            });
        },
        loadContainer(id) {
            axios.get("china-containers/" + id).then(response => {
                const data = response.data.container;
                this.editingId = data.id;
                this.container = {
                    number: data.number || data.ref || "",
                    name: data.name || "",
                    date: data.date,
                    shipping_worker_name: data.shipping_worker_name || "",
                    expense_factor: data.expense_factor || 0.70,
                    notes: data.notes || "",
                    approved: data.approved
                };
                this.entries = (data.entries || []).map(row => ({
                    category: row.category,
                    quantity: row.quantity,
                    unit_price_rmb: row.unit_price_rmb,
                    notes: row.notes || ""
                }));
                window.scrollTo({ top: 0, behavior: "smooth" });
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        deleteContainer(id) {
            if (!window.confirm("هل أنت متأكد من حذف الكونتينر؟")) {
                return;
            }
            axios.delete("china-containers/" + id).then(() => {
                this.toast("تم حذف الكونتينر", "success");
                if (this.editingId === id) {
                    this.resetForm();
                }
                this.loadContainers();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetForm() {
            this.editingId = null;
            this.container = this.emptyContainer();
            this.entry = this.emptyEntry();
            this.entries = [];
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
        printSummary() {
            window.print();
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
