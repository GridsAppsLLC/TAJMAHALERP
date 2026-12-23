<template>
    <div class="main-content">
        <breadcumb :page="'Update Product'" :folder="$t('Products')"/>
        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

        <validation-observer ref="Edit_Product" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Product" enctype="multipart/form-data">
                <b-row>
                    <b-col md="8">
                        <b-card>
                            <b-card-body>
                                <b-row>
                                    <TajProductFields v-if="tajCatalog" :catalog="tajCatalog" :category="product.category_id" @change="tajCatalog.selected = $event" />
                                    <!-- name -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="name"
                                            :rules="{required:true , min:3 , max:55}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('Name_product')">
                                                <b-form-input
                                                    :state="getValidationState(validationContext)"
                                                    aria-describedby="name-feedback"
                                                    label="name"
                                                    :placeholder="$t('Enter_Name_Product')"
                                                    v-model="product.name"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="name-feedback"
                                                >{{ validationContext.errors[0] }}
                                                </b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Code Product"-->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="Code Product"
                                            :rules="{ required: true}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('CodeProduct')">
                                                <div class="input-group">
                                                    <input
                                                        :state="getValidationState(validationContext)"
                                                        aria-describedby="CodeProduct-feedback"
                                                        type="text"
                                                        class="form-control"
                                                        v-model="product.code"
                                                    >

                                                    <b-form-invalid-feedback
                                                        id="CodeProduct-feedback"
                                                    >{{ validationContext.errors[0] }}
                                                    </b-form-invalid-feedback>
                                                </div>
                                                <span>{{$t('Scan_your_barcode_and_select_the_correct_symbology_below')}}</span>
                                                <b-alert
                                                    show
                                                    variant="danger"
                                                    class="error mt-1"
                                                    v-if="code_exist !=''"
                                                >{{code_exist}}
                                                </b-alert>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>


                                    <!-- Category -->
                                    <b-col md="4" class="mb-2">
                                        <validation-provider name="category" :rules="{ required: true}">

                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('Categorie')">

                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    :reduce="label => label.value"
                                                    :placeholder="$t('Choose_Category')"
                                                    @input="Selected_Category"
                                                    v-model="product.category_id"
                                                    :options="categories.map(categories => ({label: categories.name, value:
                                            categories.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>

                                            </b-form-group>
                                        </validation-provider>

                                    </b-col>


                                    <!-- SubCategory -->
                                    <b-col md="4" class="mb-2">
                                        <validation-provider name="sub_category" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('SubCategorie')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    :reduce="label => label.value"
                                                    @input="Selected_SubCategory"
                                                    :placeholder="$t('Choose_SubCategory')"
                                                    v-model="product.sub_category_id"
                                                    :options="subCategories.map(subCategories => ({label: subCategories.name, value:
                                            subCategories.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- SubSubCategory -->
                                    <b-col md="4" class="mb-2">
                                        <validation-provider name="sub_sub_category" :rules="{ required: false}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('SubSubCategorie')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    :reduce="label => label.value"
                                                    :placeholder="$t('Choose_SubSubCategory')"
                                                    v-model="product.sub_sub_category_id"
                                                    :options="sub_subCategories.map(sub_subCategories => ({label: sub_subCategories.name, value:
                                            sub_subCategories.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Brand  -->
                                    <b-col md="6" class="mb-2">
                                        <b-form-group :label="$t('Brand')">
                                            <v-select
                                                :placeholder="$t('Choose_Brand')"
                                                :reduce="label => label.value"
                                                v-model="product.brand_id"
                                                :options="brands.map(brands => ({label: brands.name, value: brands.id}))"
                                            />
                                        </b-form-group>
                                    </b-col>

                                    <!-- Barcode Symbology  -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider name="Barcode Symbology" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }"
                                                          :label="$t('BarcodeSymbology')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    v-model="product.Type_barcode"
                                                    :reduce="label => label.value"
                                                    :placeholder="$t('Choose_Symbology')"
                                                    :options="
                                                                  [
                                                                    {label: 'Code 128', value: 'CODE128'},
                                                                    {label: 'Code 39', value: 'CODE39'},
                                                                    {label: 'EAN8', value: 'EAN8'},
                                                                    {label: 'EAN13', value: 'EAN13'},
                                                                    {label: 'UPC', value: 'UPC'},
                                                                  ]"
                                                ></v-select>
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>


                                    <!-- Product Cost -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="Product Cost"
                                            :rules="{ required: true , regex: /^\d*\.?\d*$/}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('ProductCost')">
                                                <b-form-input
                                                    :state="getValidationState(validationContext)"
                                                    aria-describedby="ProductCost-feedback"
                                                    label="Cost"
                                                    :placeholder="$t('Enter_Product_Cost')"
                                                    v-model="product.cost"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="ProductCost-feedback"
                                                >{{ validationContext.errors[0] }}
                                                </b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Product Price -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="Product Price"
                                            :rules="{ required: true , regex: /^\d*\.?\d*$/}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('ProductPrice')">
                                                <b-form-input
                                                    :state="getValidationState(validationContext)"
                                                    aria-describedby="ProductPrice-feedback"
                                                    label="Price"
                                                    :placeholder="$t('Enter_Product_Price')"
                                                    v-model="product.price"
                                                ></b-form-input>

                                                <b-form-invalid-feedback
                                                    id="ProductPrice-feedback"
                                                >{{ validationContext.errors[0] }}
                                                </b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Stock Alert -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="Stock Alert"
                                            :rules="{ regex: /^\d*\.?\d*$/}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('StockAlert')">
                                                <b-form-input
                                                    :state="getValidationState(validationContext)"
                                                    aria-describedby="StockAlert-feedback"
                                                    label="Stock alert"
                                                    :placeholder="$t('Enter_Stock_alert')"
                                                    v-model="product.stock_alert"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="StockAlert-feedback"
                                                >{{ validationContext.errors[0] }}
                                                </b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Reward Points -->
                                    <b-col md="6" class="mb-2">
                                        <b-form-group :label="$t('RewardPoints')">
                                            <label class="checkbox checkbox-outline-primary mt-2">
                                                <input type="checkbox" v-model="product.reward_points_enabled">
                                                <span>{{ $t('ProductEarnsRewardPoints') }}</span>
                                                <span class="checkmark"></span>
                                            </label>
                                        </b-form-group>
                                    </b-col>

                                    <!-- Unit Product -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider name="Unit Product" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('UnitProduct')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    v-model="product.unit_id"
                                                    class="required"
                                                    required
                                                    @input="Selected_Unit"
                                                    :placeholder="$t('Choose_Unit_Product')"
                                                    :reduce="label => label.value"
                                                    :options="units.map(units => ({label: units.name, value: units.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Unit Sale -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider name="Unit Sale" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('UnitSale')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    v-model="product.unit_sale_id"
                                                    :placeholder="$t('Choose_Unit_Sale')"
                                                    :reduce="label => label.value"
                                                    :options="units_sub.map(units_sub => ({label: units_sub.name, value: units_sub.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Unit Purchase -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider name="Unit Purchase" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('UnitPurchase')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    v-model="product.unit_purchase_id"
                                                    :placeholder="$t('Choose_Unit_Purchase')"
                                                    :reduce="label => label.value"
                                                    :options="units_sub.map(units_sub => ({label: units_sub.name, value: units_sub.id}))"
                                                />
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>


                                    <!-- Order Tax -->
                                    <b-col md="6" class="mb-2">
                                        <validation-provider
                                            name="Order Tax"
                                            :rules="{regex: /^\d*\.?\d*$/}"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group :label="$t('OrderTax')">
                                                <div class="input-group">
                                                    <input
                                                        :state="getValidationState(validationContext)"
                                                        aria-describedby="OrderTax-feedback"
                                                        v-model="product.TaxNet"
                                                        type="number"
                                                        class="form-control"
                                                    >
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </div>
                                                <b-form-invalid-feedback
                                                    id="OrderTax-feedback"
                                                >{{ validationContext.errors[0] }}
                                                </b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Tax Method -->
                                    <b-col lg="6" md="6" sm="12" class="mb-2">
                                        <validation-provider name="Tax Method" :rules="{ required: true}">
                                            <b-form-group slot-scope="{ valid, errors }" :label="$t('TaxMethod')">
                                                <v-select
                                                    :class="{'is-invalid': !!errors.length}"
                                                    :state="errors[0] ? false : (valid ? true : null)"
                                                    v-model="product.tax_method"
                                                    :reduce="label => label.value"
                                                    :placeholder="$t('Choose_Method')"
                                                    :options="
                                                [
                                                  {label: 'Exclusive', value: '1'},
                                                  {label: 'Inclusive', value: '2'}
                                                ]"
                                                ></v-select>
                                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <b-col md="12" class="mb-2">
                                        <b-form-group :label="$t('Note')">
                      <textarea
                          rows="4"
                          class="form-control"
                          :placeholder="$t('Afewwords')"
                          v-model="product.note"
                      ></textarea>
                                        </b-form-group>
                                    </b-col>
                                </b-row>
                            </b-card-body>
                        </b-card>
                    </b-col>
                    <b-col md="4">
                        <b-card>
                            <div class="card-header">
                                <h5>{{$t('MultipleImage')}}</h5>
                            </div>
                            <div class="card-body">
                                <b-row class="form-group">
                                    <b-col md="12 mb-5">
                                        <div
                                            id="my-strictly-unique-vue-upload-multiple-image"
                                            class="d-flex justify-content-center"
                                        >
                                            <vue-upload-multiple-image
                                                @upload-success="uploadImageSuccess"
                                                @before-remove="beforeRemove"
                                                dragText="Drag & Drop Multiple images For product"
                                                dropText="Drag & Drop image"
                                                browseText="(or) Select"
                                                accept=image/gif,image/jpeg,image/png,image/bmp,image/jpg
                                                primaryText='success'
                                                markIsPrimaryText='success'
                                                popupText='have been successfully uploaded'
                                                :data-images="images"
                                                idUpload="myIdUpload"
                                                :showEdit="false"
                                            />
                                        </div>
                                    </b-col>
                                    <!-- Multiple Variants -->
                                    <b-col md="12 mb-2">
                                        <div class="form-check">
                                            <label class="checkbox checkbox-outline-primary">
                                                <input type="checkbox" v-model="product.is_variant">
                                                <span>{{$t('ProductHasMultiVariants')}}</span>
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </b-col>
                                    <!-- Color  -->
                                    <b-col md="12" class="mb-2" v-show="product.is_variant">
                                        <b-form-group :label="$t('Color')">
                                            <v-select :multiple="true"
                                                      :placeholder="$t('Choose_Color')" :reduce="label => label.value"
                                                      v-model="select_color"
                                                      :filter-by="filterColor"
                                                      :close-on-select="false"
                                                      :options="colors.map(colors => ({ label: colors.name, value: colors.id, name_en: colors.name_en, family: colors.family }))">
                                                <template #search="{ attributes, events }">
                                                    <input class="vs__search" v-bind="attributes" v-on="events" :placeholder="select_color.length ? $t('Search_Color') : $t('Choose_Color')">
                                                </template>
                                                <template #option="option">
                                                    <span class="color-swatch" :style="{ backgroundColor: option.value }"></span>
                                                    {{ option.label }}
                                                </template>
                                                <template #selected-option="option">
                                                    <span class="color-swatch" :style="{ backgroundColor: option.value }"></span>
                                                    {{ option.label }}
                                                </template>
                                            </v-select>
                                        </b-form-group>
                                    </b-col>
                                    <b-col md="12 mb-5" v-show="product.is_variant">
                                        <vue-tags-input
                                            placeholder="+ add"
                                            v-model="tag"
                                            :tags="variants"
                                            class="tag-custom text-15"
                                            @adding-duplicate="showNotifDuplicate()"
                                            @tags-changed="newTags => variants = newTags"
                                        />
                                    </b-col>
                                    <!-- Sub barcode of each variant -->
                                    <b-col md="12" class="mb-4" v-show="product.is_variant && variants.length">
                                        <label class="mb-2">باركود فرعي لكل متغير</label>
                                        <table class="table table-sm table-bordered mb-0">
                                            <tbody>
                                            <tr v-for="(variant, index) in variants" :key="variant.id || 'new-' + index">
                                                <td class="align-middle" style="width: 40%">{{ variant.text }}</td>
                                                <td>
                                                    <input v-if="variant.id" type="text" class="form-control form-control-sm"
                                                           v-model="variant.code" placeholder="تلقائي">
                                                    <small v-else class="text-muted">يتولد تلقائياً عند الحفظ</small>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </b-col>
                                    <!-- The stock the product had without variants is split between the new variants -->
                                    <b-col md="12" class="mb-4" v-if="needsStockSplit">
                                        <label class="mb-1">توزيع الكمية الحالية على المتغيرات</label>
                                        <p class="text-muted mb-2">
                                            المنتج عليه كمية بدون متغيرات. وزّعها على المتغيرات الجديدة، ويجب أن يساوي المجموع الكمية الحالية.
                                        </p>
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead>
                                            <tr>
                                                <th>المتغير</th>
                                                <th v-for="stock in stock_without_variants" :key="stock.warehouse_id">
                                                    {{ stock.warehouse }}
                                                </th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <tr v-for="name in newVariantNames" :key="name">
                                                <td class="align-middle">{{ name }}</td>
                                                <td v-for="stock in stock_without_variants" :key="stock.warehouse_id">
                                                    <input type="number" min="0" step="any" class="form-control form-control-sm"
                                                           :value="getVariantStock(name, stock.warehouse_id)"
                                                           @input="setVariantStock(name, stock.warehouse_id, $event.target.value)">
                                                </td>
                                            </tr>
                                            </tbody>
                                            <tfoot>
                                            <tr>
                                                <th>المجموع / الكمية الحالية</th>
                                                <th v-for="stock in stock_without_variants" :key="stock.warehouse_id"
                                                    :class="stockSplitMatches(stock) ? 'text-success' : 'text-danger'">
                                                    {{ formatQty(stockSplitTotal(stock.warehouse_id)) }} / {{ formatQty(stock.qty) }}
                                                </th>
                                            </tr>
                                            </tfoot>
                                        </table>
                                    </b-col>
                                </b-row>
                            </div>
                        </b-card>
                    </b-col>

                    <!-- Upsale section  -->
                    <b-col class="my-3" md="12">
                        <b-card>
                            <div class="card-header">
                                <h5>{{$t('upsale_products')}} <i class="i-Add-File" @click="addUpsale"></i>
                                </h5>
                            </div>
                            <div class="card-body">
                                <b-row class="form-group">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="bg-gray-300">
                                            <tr>
                                                <th scope="col">{{$t('Qty')}}</th>
                                                <th scope="col">{{$t('Discount')}}</th>
                                                <th scope="col" class="text-center">
                                                    <i class="fa fa-trash"></i>
                                                </th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <tr v-if="upsales.length <=0">
                                                <td colspan="9">{{$t('NodataAvailable')}}</td>
                                            </tr>
                                            <tr v-for="(upsale, index) in upsales">
                                                <td>
                                                    <input
                                                        class="form-control"
                                                        :min="1"
                                                        type="number"
                                                        v-model="upsale.quantity"
                                                    >
                                                </td>
                                                <td>
                                                    <input
                                                        class="form-control"
                                                        :min="1"
                                                        type="number"
                                                        v-model="upsale.discount"
                                                    >
                                                </td>
                                                <td>
                                                    <a
                                                        @click="deleteUpsale(index)"
                                                        class="btn btn-icon btn-sm"
                                                        title="Delete"
                                                    >
                                                        <i class="i-Close-Window text-25 text-danger"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </b-row>
                            </div>
                        </b-card>
                    </b-col>
                    <b-col md="12" class="my-3">
                        <b-button variant="primary" type="submit" :disabled="SubmitProcessing">{{$t('submit')}}
                        </b-button>
                        <div v-once class="typo__p" v-if="SubmitProcessing">
                            <div class="spinner sm spinner-primary mt-3"></div>
                        </div>
                    </b-col>
                </b-row>
            </b-form>
        </validation-observer>
    </div>
</template>

<script>
import TajProductFields from './TajProductFields.vue';
    import VueUploadMultipleImage from "vue-upload-multiple-image";
    import VueTagsInput from "@johmun/vue-tags-input";
    import NProgress from "nprogress";

    export default {
        metaInfo: {
            title: "Edit Product"
        },
        data() {
            return {
                tajCatalog: null,
                tag: "",
                len: 8,
                images: [],
                imageArray: [],
                change: false,
                isLoading: true,
                SubmitProcessing: false,
                data: new FormData(),
                categories: [],
                upsales: [],
                subCategories: [],
                sub_subCategories: [],
                units: [],
                units_sub: [],
                brands: [],
                colors: [],
                select_color: [],
                roles: {},
                variants: [],
                stock_without_variants: [],
                variant_stock: {},
                product: {
                    name: "",
                    code: "",
                    Type_barcode: "",
                    cost: "",
                    price: "",
                    brand_id: "",
                    category_id: "",
                    sub_category_id: "",
                    sub_sub_category_id: "",
                    TaxNet: "",
                    tax_method: "1",
                    unit_id: "",
                    unit_sale_id: "",
                    unit_purchase_id: "",
                    stock_alert: "",
                    image: "",
                    note: "",
                    is_variant: false,
                    reward_points_enabled: true
                },
                code_exist: ""
            };
        },

        components: {
            TajProductFields,
            VueUploadMultipleImage,
            VueTagsInput
        },

        computed: {
            // Names the server gives the new variants: each selected color with each new size (same as combineColorsAndSizes)
            newVariantNames() {
                const sizes = this.variants.filter(variant => !variant.id && variant.text).map(variant => variant.text);
                const colorNames = this.select_color.map(code => {
                    const color = this.colors.find(color => color.id === code);
                    return color ? color.name : code;
                });
                if (!colorNames.length) {
                    return sizes;
                }
                return colorNames.reduce((names, color) => names.concat(sizes.length ? sizes.map(size => color + '-' + size) : [color]), []);
            },

            needsStockSplit() {
                return this.product.is_variant && this.stock_without_variants.length > 0 && this.newVariantNames.length > 0;
            }
        },

        methods: {
            getVariantStock(name, warehouseId) {
                return (this.variant_stock[name] || {})[warehouseId];
            },

            setVariantStock(name, warehouseId, qty) {
                if (!this.variant_stock[name]) {
                    this.$set(this.variant_stock, name, {});
                }
                this.$set(this.variant_stock[name], warehouseId, qty);
            },

            stockSplitTotal(warehouseId) {
                return this.newVariantNames.reduce((total, name) => total + (parseFloat(this.getVariantStock(name, warehouseId)) || 0), 0);
            },

            stockSplitMatches(stock) {
                return Math.abs(this.stockSplitTotal(stock.warehouse_id) - stock.qty) < 0.0001;
            },

            formatQty(qty) {
                return parseFloat(qty.toFixed(4));
            },

            // Match colors by their Arabic or English name, or by family (e.g. "أحمر" lists every red shade)
            filterColor(option, label, search) {
                search = search.toLowerCase().trim();
                return [label, option.name_en, option.family].some(text => (text || '').toLowerCase().includes(search));
            },

            //----------------------------------------- Add add_product_upsale -------------------------\\
            addUpsale: function () {
                this.upsales.push({quantity: 1, discount: 1});
            },
            deleteUpsale: function (index) {
                this.upsales.splice(index, 1);
            },
            //----------------------------------------- end add_product_upsale -------------------------\\

            //------------- Submit Validation Update Product
            Submit_Product() {
                this.$refs.Edit_Product.validate().then(success => {
                    if (!success) {
                        this.makeToast(
                            "danger",
                            this.$t("Please_fill_the_form_correctly"),
                            this.$t("Failed")
                        );
                    } else {
                        this.Update_Product();
                    }
                });
            },

            //------ Validation state fields
            getValidationState({dirty, validated, valid = null}) {
                return dirty || validated ? valid : null;
            },

            //------ Toast
            makeToast(variant, msg, title) {
                this.$root.$bvToast.toast(msg, {
                    title: title,
                    variant: variant,
                    solid: true
                });
            },

            //------Show Notification If Variant is Duplicate
            showNotifDuplicate() {
                this.makeToast(
                    "warning",
                    this.$t("VariantDuplicate"),
                    this.$t("Warning")
                );
            },


            //------ event upload Image Success
            uploadImageSuccess(formData, index, fileList, imageArray) {
                this.images = fileList;
            },

            //------ event before Remove image
            beforeRemove(index, done, fileList) {
                var remove = confirm("remove image");
                if (remove == true) {
                    this.images.splice(index, 1);
                    done();
                } else {
                }
            },

            //---------------------------------------Get Product Elements ------------------------------\\
            GetElements() {
                let id = this.$route.params.id;
                axios
                    .get(`Products/${id}/edit`)
                    .then(response => {

                        this.Get_SubCategories_SubBase(response.data.product.category_id);
                        this.Get_SubSubCategories_SubBase(response.data.product.sub_category_id);
                        this.product = response.data.product;
                        this.variants = response.data.product.ProductVariant;
                        this.images = response.data.product.images;
                        this.categories = response.data.categories;
                    this.tajCatalog = response.data.taj_catalog || null;
                    if (this.tajCatalog) this.tajCatalog.original = JSON.stringify(this.tajCatalog.selected);
                        this.brands = response.data.brands;
                        this.units = response.data.units;
                        this.units_sub = response.data.units_sub;
                        this.upsales = response.data.upsales;
                        this.colors = response.data.colors;
                        this.stock_without_variants = response.data.stock_without_variants || [];

                        // this.Subcategories = response.data.Subcategories;

                        this.isLoading = false;
                    })
                    .catch(response => {
                        setTimeout(() => {
                            this.isLoading = false;
                        }, 500);
                    });
            },

            //---------------------- Get Sub Units with Unit id ------------------------------\\
            Get_Units_SubBase(value) {
                axios
                    .get("Get_Units_SubBase?id=" + value)
                    .then(({data}) => (this.units_sub = data));
            },

            //---------------------- Get Sub Categories with category id ------------------------------\\
            Get_SubCategories_SubBase(value) {
                axios
                    .get("Get_SubCategories_SubBase?id=" + value)
                    .then(({data}) => (this.subCategories = data));
            }
            ,  //---------------------- Get Sub Categories with category id ------------------------------\\
            Get_SubSubCategories_SubBase(value) {
                axios
                    .get("Get_SubSubCategories_SubBase?id=" + value)
                    .then(({data}) => (this.sub_subCategories = data));
            }
            ,


            //---------------------- Event Select Unit Product ------------------------------\\
            Selected_Unit(value) {
                this.units_sub = [];
                this.product.unit_sale_id = "";
                this.product.unit_purchase_id = "";
                this.Get_Units_SubBase(value);
            },

            //---------------------- Event Select Category Product ------------------------------\\
            Selected_Category(value) {
                this.subCategories = [];
                this.product.sub_category_id = "";
                this.Get_SubCategories_SubBase(value);
            }
            ,    //---------------------- Event Select SubCategory Product ------------------------------\\
            Selected_SubCategory(value) {
                this.sub_subCategories = [];
                this.product.sub_sub_category_id = "";
                this.Get_SubSubCategories_SubBase(value);
            }
            ,

            //------------------------------ Update Product ------------------------------\\
            Update_Product() {
                const splitMismatch = this.needsStockSplit && this.stock_without_variants.find(stock => !this.stockSplitMatches(stock));
                if (splitMismatch) {
                    this.makeToast(
                        "danger",
                        "مجموع كميات المتغيرات في " + splitMismatch.warehouse + " يجب أن يساوي " + this.formatQty(splitMismatch.qty),
                        this.$t("Failed")
                    );
                    return;
                }

                NProgress.start();
                NProgress.set(0.1);
                var self = this;
                self.SubmitProcessing = true;
                self.data = new FormData();
                if (self.product.is_variant && self.variants.length <= 0 && !self.select_color.length) {
                    self.product.is_variant = false;
                }

                if (self.tajCatalog) {
                    self.data.set("catalog_locale", self.$i18n.locale === "ar" ? "ar" : "en");
                } else {
                    self.data.delete("catalog_locale");
                }
                if (self.tajCatalog && JSON.stringify(self.tajCatalog.selected) !== self.tajCatalog.original) {
                    self.data.set("catalog_options", JSON.stringify(self.tajCatalog.selected));
                } else {
                    self.data.delete("catalog_options");
                }
                // append objet product
                Object.entries(self.product).forEach(([key, value]) => {
                    self.data.append(key, value);
                });

                //append array variants
                if (self.variants.length) {
                    for (var i = 0; i < self.variants.length; i++) {
                        Object.entries(self.variants[i]).forEach(([key, value]) => {
                            self.data.append("variants[" + i + "][" + key + "]", value);
                        });
                    }
                }

                if (self.select_color.length) {
                    self.data.append("select_colors", self.select_color);
                }

                if (self.needsStockSplit) {
                    self.data.append("variant_stock", JSON.stringify(self.newVariantNames.map(name => ({
                        name: name,
                        qty: self.variant_stock[name] || {}
                    }))));
                }

                if (self.upsales.length) {
                    for (var i = 0; i < self.upsales.length; i++) {
                        self.data.append("product_upsales[" + i + "][quantity]", self.upsales[i].quantity);
                        self.data.append("product_upsales[" + i + "][discount]", self.upsales[i].discount);
                    }
                }

                //append array images
                if (self.images.length > 0) {
                    for (var k = 0; k < self.images.length; k++) {
                        Object.entries(self.images[k]).forEach(([key, value]) => {
                            self.data.append("images[" + k + "][" + key + "]", value);
                        });
                    }
                }

                self.data.append("_method", "put");

                //send Data with axios
                axios
                    .post("Products/" + this.product.id, self.data)
                    .then(response => {
                        NProgress.done();
                        self.SubmitProcessing = false;
                        this.$router.push({name: "index_products"});
                        this.makeToast(
                            "success",
                            this.$t("Successfully_Updated"),
                            this.$t("Success")
                        );
                    })
                    .catch(error => {
                        const errors = (error && error.errors) || {};
                        if (errors.code && errors.code.length > 0) {
                            self.code_exist = errors.code[0];
                        }
                        NProgress.done();
                        const fieldError = errors.catalog_options || errors.name || errors.variant_code || errors.variant_stock || errors.code;
                        const message = fieldError ? fieldError[0] : this.$t("InvalidData");
                        this.makeToast("danger", message, this.$t("Failed"));
                        self.SubmitProcessing = false;
                    });
            }
        }, //end Methods

        //-----------------------------Created function-------------------

        created: function () {
            this.GetElements();
            this.imageArray = [];
            this.images = [];
        }
    };
</script>

<style>
    .color-swatch {
        display: inline-block;
        width: 14px;
        height: 14px;
        margin-inline-end: 6px;
        vertical-align: middle;
        border: 1px solid #ccc;
        border-radius: 3px;
    }
</style>
