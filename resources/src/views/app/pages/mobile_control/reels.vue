<template>
    <div class="main-content mobile-reels-page">
        <breadcumb page="الريلز" folder="التحكم بالموبايل"/>

        <b-card class="mb-3" :title="editingId ? 'تعديل ريل' : 'إضافة ريل جديد'">
            <b-row>
                <b-col lg="6" md="12">
                    <b-form-group
                        label="رابط الفيديو من Bunny"
                        description="ارفع الفيديو على Bunny أولاً، ثم الصق رابطه أو معرّفه هنا. يتم التحقق من الفيديو عند الحفظ."
                    >
                        <b-form-input
                            v-model="form.video"
                            placeholder="https://iframe.mediadelivery.net/play/..."
                            dir="ltr"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="3" md="6">
                    <b-form-group label="عنوان الريل (اختياري)">
                        <b-form-input v-model="form.title" placeholder="يظهر بدلاً من اسم المنتج"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="2" md="4">
                    <b-form-group label="الترتيب" description="الأصغر يظهر أولاً">
                        <b-form-input type="number" min="0" v-model.number="form.sort_order"></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col lg="1" md="2" class="d-flex align-items-center">
                    <b-form-checkbox v-model="form.is_active" switch>ظاهر</b-form-checkbox>
                </b-col>
            </b-row>

            <b-row>
                <b-col lg="6" md="12">
                    <b-form-group label="المنتج" description="السعر والكمية والمقاسات تؤخذ من المنتج نفسه.">
                        <b-form-input
                            v-model="productSearch"
                            placeholder="ابحث باسم المنتج أو الباركود"
                            @input="searchProducts"
                        ></b-form-input>
                        <b-list-group v-if="productResults.length" class="product-results">
                            <b-list-group-item
                                v-for="product in productResults"
                                :key="product.id"
                                button
                                @click="selectProduct(product)"
                            >
                                <div class="d-flex align-items-center">
                                    <img v-if="product.image" :src="product.image" class="product-thumb mr-2" alt="">
                                    <div class="flex-grow-1">
                                        <strong>{{ product.name }}</strong>
                                        <small class="text-muted d-block">{{ product.code }}</small>
                                    </div>
                                    <span>{{ formatNumber(product.price) }} ₪</span>
                                </div>
                            </b-list-group-item>
                        </b-list-group>
                    </b-form-group>
                </b-col>
                <b-col lg="6" md="12">
                    <div v-if="selectedProduct" class="selected-product d-flex align-items-center">
                        <img v-if="selectedProduct.image" :src="selectedProduct.image" class="product-thumb-lg mr-3" alt="">
                        <div class="flex-grow-1">
                            <h5 class="mb-1">{{ selectedProduct.name }}</h5>
                            <div class="text-muted">الباركود: {{ selectedProduct.code }}</div>
                            <div>
                                السعر: <strong>{{ formatNumber(selectedProduct.price) }} ₪</strong>
                                <span class="mx-2">|</span>
                                الكمية: <strong>{{ formatNumber(selectedProduct.stock) }}</strong>
                                <b-badge v-if="selectedProduct.stock <= 0" variant="danger" class="ml-2">نفدت الكمية</b-badge>
                            </div>
                        </div>
                        <b-button size="sm" variant="outline-secondary" @click="clearProduct">تغيير</b-button>
                    </div>
                    <div v-else class="text-muted pt-4">لم يتم اختيار منتج بعد.</div>
                </b-col>
            </b-row>

            <div class="d-flex mt-2">
                <b-button variant="primary" :disabled="saving" @click="saveReel">
                    <b-spinner small v-if="saving" class="mr-1"></b-spinner>
                    {{ editingId ? 'حفظ التعديل' : 'إضافة الريل' }}
                </b-button>
                <b-button v-if="editingId" variant="outline-secondary" class="ml-2" @click="resetForm">إلغاء</b-button>
            </div>
        </b-card>

        <b-card>
            <b-row class="mb-3 align-items-end">
                <b-col lg="4" md="6">
                    <b-form-group label="بحث" class="mb-0">
                        <b-form-input
                            v-model="search"
                            placeholder="اسم المنتج، الباركود أو العنوان"
                            @input="debouncedLoadReels"
                        ></b-form-input>
                    </b-form-group>
                </b-col>
                <b-col class="text-right text-muted">
                    {{ reels.length }} ريل
                </b-col>
            </b-row>

            <div v-if="loadingReels" class="text-center py-4"><b-spinner></b-spinner></div>
            <div v-else-if="!reels.length" class="text-center text-muted py-4">لا توجد ريلز بعد.</div>
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>الفيديو</th>
                            <th>المنتج</th>
                            <th>السعر</th>
                            <th>الكمية</th>
                            <th>الترتيب</th>
                            <th>الحالة في التطبيق</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="reel in reels" :key="reel.id">
                            <td>
                                <a :href="reel.video_url" target="_blank" rel="noopener" title="مشاهدة الفيديو">
                                    <img :src="reel.thumbnail_url" class="reel-thumb" alt="">
                                </a>
                            </td>
                            <td>
                                <template v-if="reel.product">
                                    <strong>{{ reel.title || reel.product.name }}</strong>
                                    <small class="text-muted d-block" v-if="reel.title">{{ reel.product.name }}</small>
                                    <small class="text-muted d-block">{{ reel.product.code }}</small>
                                </template>
                                <span v-else class="text-danger">المنتج محذوف</span>
                            </td>
                            <td>{{ reel.product ? formatNumber(reel.product.price) + ' ₪' : '-' }}</td>
                            <td>{{ reel.product ? formatNumber(reel.product.stock) : '-' }}</td>
                            <td>{{ reel.sort_order }}</td>
                            <td>
                                <b-badge :variant="appStatus(reel).variant">{{ appStatus(reel).label }}</b-badge>
                            </td>
                            <td class="text-nowrap">
                                <b-button size="sm" variant="outline-secondary" @click="toggleActive(reel)">
                                    {{ reel.is_active ? 'إخفاء' : 'إظهار' }}
                                </b-button>
                                <b-button size="sm" variant="outline-primary" class="ml-1" @click="editReel(reel)">تعديل</b-button>
                                <b-button size="sm" variant="outline-danger" class="ml-1" @click="deleteReel(reel)">حذف</b-button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </b-card>
    </div>
</template>

<script>
function emptyForm() {
    return {
        video: "",
        title: "",
        sort_order: 0,
        is_active: true
    };
}

export default {
    metaInfo: {
        title: "Mobile Control - Reels"
    },
    data() {
        return {
            form: emptyForm(),
            selectedProduct: null,
            productSearch: "",
            productResults: [],
            reels: [],
            search: "",
            editingId: null,
            saving: false,
            loadingReels: false,
            productTimer: null,
            reelsTimer: null
        };
    },
    mounted() {
        this.loadReels();
    },
    beforeDestroy() {
        clearTimeout(this.productTimer);
        clearTimeout(this.reelsTimer);
    },
    methods: {
        loadReels() {
            this.loadingReels = true;
            axios.get("mobile-reels", { params: { search: this.search || undefined } }).then(response => {
                this.reels = response.data.reels || [];
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.loadingReels = false;
            });
        },
        debouncedLoadReels() {
            clearTimeout(this.reelsTimer);
            this.reelsTimer = setTimeout(this.loadReels, 400);
        },
        searchProducts() {
            clearTimeout(this.productTimer);
            const term = this.productSearch.trim();
            if (!term) {
                this.productResults = [];
                return;
            }
            this.productTimer = setTimeout(() => {
                axios.get("mobile-reels/products", { params: { search: term } }).then(response => {
                    this.productResults = response.data.products || [];
                }).catch(() => {
                    this.productResults = [];
                });
            }, 300);
        },
        selectProduct(product) {
            this.selectedProduct = product;
            this.productResults = [];
            this.productSearch = "";
        },
        clearProduct() {
            this.selectedProduct = null;
        },
        payload(overrides) {
            return Object.assign({
                video: this.form.video,
                product_id: this.selectedProduct ? this.selectedProduct.id : null,
                title: this.form.title || null,
                sort_order: this.form.sort_order || 0,
                is_active: this.form.is_active
            }, overrides || {});
        },
        saveReel() {
            if (!this.form.video.trim()) {
                this.toast("الصق رابط الفيديو من Bunny", "danger");
                return;
            }
            if (!this.selectedProduct) {
                this.toast("اختر المنتج المرتبط بالفيديو", "danger");
                return;
            }
            this.saving = true;
            const request = this.editingId
                ? axios.put("mobile-reels/" + this.editingId, this.payload())
                : axios.post("mobile-reels", this.payload());
            request.then(() => {
                this.toast(this.editingId ? "تم حفظ التعديل" : "تمت إضافة الريل", "success");
                this.resetForm();
                this.loadReels();
            }).catch(error => {
                this.toast(this.errorMessage(error), "danger");
            }).finally(() => {
                this.saving = false;
            });
        },
        editReel(reel) {
            this.editingId = reel.id;
            this.form = {
                video: reel.bunny_video_id,
                title: reel.title || "",
                sort_order: reel.sort_order,
                is_active: reel.is_active
            };
            this.selectedProduct = reel.product;
            window.scrollTo({ top: 0, behavior: "smooth" });
        },
        toggleActive(reel) {
            if (!reel.product) {
                this.toast("لا يمكن إظهار ريل منتجه محذوف، عدّل المنتج أولاً", "danger");
                return;
            }
            axios.put("mobile-reels/" + reel.id, {
                video: reel.bunny_video_id,
                product_id: reel.product.id,
                title: reel.title,
                sort_order: reel.sort_order,
                is_active: !reel.is_active
            }).then(() => {
                this.loadReels();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        deleteReel(reel) {
            if (!window.confirm("حذف الريل من التطبيق؟ الفيديو يبقى على Bunny والمنتج لا يتأثر.")) {
                return;
            }
            axios.delete("mobile-reels/" + reel.id).then(() => {
                this.toast("تم حذف الريل", "success");
                if (this.editingId === reel.id) {
                    this.resetForm();
                }
                this.loadReels();
            }).catch(error => this.toast(this.errorMessage(error), "danger"));
        },
        resetForm() {
            this.editingId = null;
            this.form = emptyForm();
            this.selectedProduct = null;
            this.productSearch = "";
            this.productResults = [];
        },
        // What the customer actually sees for this reel in the app.
        appStatus(reel) {
            if (!reel.is_active) {
                return { label: "مخفي", variant: "secondary" };
            }
            if (!reel.product || !reel.product_visible) {
                return { label: "لا يظهر: المنتج محذوف أو غير مفعّل", variant: "danger" };
            }
            if (reel.product.stock <= 0) {
                return { label: "يظهر: نفدت الكمية", variant: "warning" };
            }
            return { label: "يظهر في التطبيق", variant: "success" };
        },
        formatNumber(value) {
            return Number(value || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });
        },
        toast(message, variant) {
            if (this.$bvToast) {
                this.$bvToast.toast(message, { variant: variant || "info" });
            }
        },
        // The global axios interceptor (main.js) rejects with the response body itself,
        // not the axios error — accept both shapes.
        errorMessage(error) {
            const data = error && error.response ? error.response.data : error;
            if (data && typeof data === "object") {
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
.product-results {
    max-height: 280px;
    overflow-y: auto;
    position: relative;
    z-index: 5;
}
.product-thumb {
    width: 36px;
    height: 36px;
    object-fit: cover;
    border-radius: 6px;
}
.product-thumb-lg {
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 8px;
}
.selected-product {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 12px;
}
.reel-thumb {
    width: 54px;
    height: 96px;
    object-fit: cover;
    border-radius: 8px;
    background: #222;
}
</style>
