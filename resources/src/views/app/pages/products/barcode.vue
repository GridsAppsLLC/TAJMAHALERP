<template>
    <div class="main-content">
        <breadcumb :page="$t('Printbarcode')" :folder="$t('Products')"/>
        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <!-- <b-card v-if="!isLoading"> -->
        <b-row v-if="!isLoading">
            <!-- Warehouse -->
            <b-col md="6" class="mb-3">
                <validation-observer ref="show_Barcode">
                    <validation-provider name="warehouse" :rules="{ required: true}">
                        <b-form-group slot-scope="{ valid, errors }" :label="$t('warehouse')">
                            <v-select
                                :class="{'is-invalid': !!errors.length}"
                                :state="errors[0] ? false : (valid ? true : null)"
                                @input="Selected_Warehouse"
                                v-model="barcode.warehouse_id"
                                :reduce="label => label.value"
                                :placeholder="$t('Choose_Warehouse')"
                                :options="warehouses.map(warehouses => ({label: warehouses.name, value: warehouses.id}))"
                            />
                            <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                        </b-form-group>
                    </validation-provider>
                </validation-observer>
            </b-col>

            <!-- Product -->
            <b-col md="12" class="mb-3">
                <b-form-group :label="$t('ProductName')">
                    <autocomplete
                        :search="search"
                        :placeholder="$t('Search_Product_by_Code_Name_Purchase_Ref')"
                        aria-label="Search for a Product"
                        :get-result-value="getResultValue"
                        @submit="handleSubmit"
                        ref="autocomplete"
                    />
                </b-form-group>
            </b-col>
            <!-- Details Product  -->
            <b-col md="12">
                <div class="table-responsive">
                    <table class="table table-hover table-md">
                        <thead>
                        <tr>
                            <th scope="col">{{$t('ProductName')}}</th>
                            <th scope="col">{{$t('CodeProduct')}}</th>
                            <th scope="col">{{$t('Quantity')}}</th>
                            <th scope="col"></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-if="labels.length === 0">
                            <td colspan="4">{{$t('NodataAvailable')}}</td>
                        </tr>
                        <tr v-for="(label, index) in labels" :key="label.code">
                            <td>
                                {{label.name}}
                                <span v-if="label.Variant" class="badge badge-info">
                                    <span v-if="label.Variant_Color" class="d-inline-block rounded-circle border align-middle"
                                          :style="{background: label.Variant_Color, width: '10px', height: '10px'}"></span>
                                    {{label.Variant}}
                                </span>
                            </td>
                            <td>{{label.code}}</td>
                            <td>
                                <input
                                    v-model.number="label.qte"
                                    class="form-control w-50 h-25"
                                    type="number"
                                    min="1"
                                >
                            </td>
                            <td>
                                <a @click="Remove_Label(index)" class="cursor-pointer" title="Delete">
                                    <i class="i-Close-Window text-25 text-danger"></i>
                                </a>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </b-col>

            <!-- Paper_size  -->
            <b-col md="12">
                <b-form-group :label="$t('Paper_size')">
                    <v-select
                        v-model="paper_size"
                        @input="Selected_Paper_size"
                        :reduce="label => label.value"
                        :placeholder="$t('Paper_size')"
                        :options="
                      [
                        {label: '40 per sheet (a4) (1.799 * 1.003)', value: 'style40'},
                        {label: '30 per sheet (2.625 * 1)', value: 'style30'},
                        {label: '24 per sheet (a4) (2.48 * 1.334)', value: 'style24'},
                        {label: '20 per sheet (4 * 1)', value: 'style20'},
                        {label: '18 per sheet (a4) (2.5 * 1.835)', value: 'style18'},
                        {label: '14 per sheet (4 * 1.33)', value: 'style14'},
                        {label: '12 per sheet (a4) (2.5 * 2.834)', value: 'style12'},
                        {label: '10 per sheet (4 * 2)', value: 'style10'},
                        {label: '1 per label - roll (5 * 2.5 cm)', value: 'style_roll'},

                      ]"
                    ></v-select>
                </b-form-group>
            </b-col>
            <b-col md="12">
                <button @click="submit()" type="submit" class="btn btn-primary btn-sm m-1">
                    <i class="i-Edit"></i>
                    {{$t('Updat')}}
                </button>
                <button @click="reset()" type="submit" class="btn btn-danger btn-sm m-1">
                    <i class="i-Power-2"></i>
                    {{$t('Reset')}}
                </button>
                <button
                    @click="print_Bracode('print_barcode')"
                    value="Print"
                    type="submit"
                    class="btn btn-light btn-sm pull-right m-1"
                >
                    <i class="i-Billing"></i>
                    {{$t('print')}}
                </button>
            </b-col>


            <b-col md="12">
                <div class="barcode-row" v-if="ShowCard" id="print_barcode_label">
                    <div :class="class_type_page" v-for="(page, i) in pages" :key="i">
                        <div class="barcode-item" :class="class_sheet" v-for="(label, index) in page" :key="index"
                             :style="label ? null : {visibility: 'hidden'}">
                            <template v-if="label">
                                <barcode
                                    class="barcode"
                                    :format="label.Type_barcode"
                                    :value="label.code"
                                    textmargin="0"
                                    fontoptions="bold"
                                    fontSize="15"
                                    height="25"
                                    width="1"
                                ></barcode>
                                <span class="barcode-name" style="font-weight: bold">{{ Label_Details(label) }}</span>
                                <span class="barcode-price" style="font-weight: bold" v-if="Label_Price(label)">{{ Label_Price(label) }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </b-col>
        </b-row>

        <!-- Variants picker: choose how many labels to print for each sub barcode -->
        <b-modal size="lg" id="variants_picker" :title="variantPicker.name + ' - ' + variantPicker.code"
                 ok-title="إضافة" cancel-title="إلغاء" no-close-on-backdrop no-close-on-esc
                 @ok="Submit_Variants_Picker" @shown="Focus_Variant_Qty" @hidden="Variants_Picker_Hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="bg-gray-300">
                    <tr>
                        <th>السب باركود</th>
                        <th>اللون</th>
                        <th>{{$t('CurrentStock')}}</th>
                        <th style="width: 140px">عدد الباركود</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="(item, index) in variantPicker.items" :key="item.product_variant_id">
                        <td>{{item.code}}</td>
                        <td>
                            <span v-if="item.Variant_Color" class="d-inline-block rounded-circle border align-middle mr-1"
                                  :style="{background: item.Variant_Color, width: '14px', height: '14px'}"></span>
                            {{item.Variant}}
                            <span v-if="item.in_list" class="badge badge-outline-success ml-1">مضاف</span>
                        </td>
                        <td>{{item.qte_sale}} {{item.unitSale}}</td>
                        <td>
                            <input class="form-control form-control-sm" type="number" min="0"
                                   :ref="'variant_qty_' + index"
                                   v-model.number="item.pick_qty"
                                   @keyup.enter="Submit_Variants_Picker">
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </b-modal>
    </div>

</template>

<script>
import { byClosestMatch } from "../../../../utils/productSearch";
    import VueBarcode from "vue-barcode";
    import {mapGetters} from "vuex";

    export default {
        components: {
            barcode: VueBarcode
        },
        data() {
            return {
                isLoading: true,
                ShowCard: false,
                barcode: {
                    product_id: "",
                    warehouse_id: "",
                    qte: 10
                },
                paper_size: "",
                sheets: '',
                class_sheet: '',
                class_type_page: '',
                warehouses: [],
                submitStatus: null,
                products: [],
                labels: [],
                variantPicker: {product_id: "", name: "", code: "", items: []},
                variantPickerClosedAt: 0
            };
        },

        computed: {
            ...mapGetters(["currentUser"]),

            // Every label to print, split into sheets of the chosen paper size
            pages() {
                const items = [];
                this.labels.forEach(label => {
                    const qte = parseInt(label.qte) || 0;
                    // One blank label between products / colors
                    if (qte > 0 && items.length) {
                        items.push(null);
                    }
                    for (let i = 0; i < qte; i++) {
                        items.push(label);
                    }
                });
                const size = this.sheets || 40;
                const pages = [];
                for (let i = 0; i < items.length; i += size) {
                    pages.push(items.slice(i, i + size));
                }
                return pages;
            }
        },

        methods: {

            //---------------------- Event Selected_Paper_size------------------------------\\
            Selected_Paper_size(value) {
                if (value == 'style40') {
                    this.sheets = 40;
                    this.class_sheet = 'style40';
                    this.class_type_page = 'barcodea4';
                } else if (value == 'style30') {
                    this.sheets = 30;
                    this.class_type_page = 'barcode_non_a4';
                    this.class_sheet = 'style30';
                } else if (value == 'style24') {
                    this.sheets = 24;
                    this.class_sheet = 'style24';
                    this.class_type_page = 'barcodea4';
                } else if (value == 'style20') {
                    this.sheets = 20;
                    this.class_sheet = 'style20';
                    this.class_type_page = 'barcode_non_a4';
                } else if (value == 'style18') {
                    this.sheets = 18;
                    this.class_sheet = 'style18';
                    this.class_type_page = 'barcodea4';
                } else if (value == 'style14') {
                    this.sheets = 14;
                    this.class_sheet = 'style14';
                    this.class_type_page = 'barcode_non_a4';
                } else if (value == 'style12') {
                    this.sheets = 12;
                    this.class_sheet = 'style12';
                    this.class_type_page = 'barcodea4';
                } else if (value == 'style10') {
                    this.sheets = 10;
                    this.class_sheet = 'style10';
                    this.class_type_page = 'barcode_non_a4';
                } else if (value == 'style_roll') {
                    this.sheets = 1;
                    this.class_sheet = 'style_roll';
                    this.class_type_page = 'barcode_roll';
                }
            },


            //------ Validate Form
            submit() {
                this.$refs.show_Barcode.validate().then(success => {
                    if (!success) {
                        return;
                    } else {

                        this.showBarcode();
                        // this.Per_Page();
                    }
                });
            },

            //---Validate State Fields
            getValidationState({dirty, validated, valid = null}) {
                return dirty || validated ? valid : null;
            },

            //------ Search Product with code or name
            search(input) {
                if (input.length < 1) {
                    return [];
                }
                // Purchase reference (PR_5459, pr5459): offer every item of that purchase, named by its products
                const purchaseRef = input.trim().match(/^pr_?(\d+)$/i);
                if (purchaseRef) {
                    return axios
                        .get("Products/barcode/purchase", {params: {Ref: "PR_" + purchaseRef[1]}})
                        .then(({data}) => [{
                            is_purchase: true,
                            code: data.Ref,
                            name: [...new Set(data.items.map(item => item.name))].join("، ") || this.$t("PurchaseRef"),
                            items: data.items
                        }])
                        .catch(() => []);
                }
                if (this.barcode.warehouse_id != "") {
                    const term = input.toLowerCase();
                    const results = [];
                    const groups = {};
                    this.products.forEach(product => {
                        if (
                            !product.name.toLowerCase().includes(term) &&
                            product.code.toLowerCase() !== term &&
                            product.barcode.toLowerCase() !== term
                        ) {
                            return;
                        }
                        // A scanned sub barcode stays a single variant
                        if (product.product_variant_id && product.code.toLowerCase() !== term) {
                            // One entry per product with variants, under its main code
                            if (!groups[product.id]) {
                                groups[product.id] = {...product, code: product.barcode, Variant: null, is_group: true};
                                results.push(groups[product.id]);
                            }
                        } else {
                            results.push(product);
                        }
                    });
                    return results.sort(byClosestMatch(input));
                } else {
                    this.makeToast(
                        "warning",
                        this.$t("SelectWarehouse"),
                        this.$t("Warning")
                    );
                }
            },

            //------ Search Result value
            getResultValue(result) {
                return result.code + " " + "(" + result.name + ")";
            },

            //------ Submit Search Product
            handleSubmit(result) {
                this.$refs.autocomplete.value = "";
                if (!result) {
                    return;
                }
                if (result.is_purchase) {
                    this.Add_Purchase_Labels(result.items);
                } else if (result.is_group) {
                    this.Open_Variants_Picker(result);
                } else if (this.labels.some(label => label.code === result.code)) {
                    this.makeToast("warning", this.$t("AlreadyAdd"), this.$t("Warning"));
                } else {
                    this.Add_Label(result, this.barcode.qte || 10);
                }
            },

            Add_Label(product, qte) {
                const existing = this.labels.find(label => label.code === product.code);
                if (existing) {
                    existing.qte = (parseInt(existing.qte) || 0) + qte;
                    return;
                }
                this.labels.push({
                    name: product.name,
                    code: product.code,
                    Variant: product.Variant,
                    Variant_Color: product.Variant_Color,
                    Variant_Color_Name: product.Variant_Color_Name,
                    Variant_Size: product.Variant_Size,
                    Type_barcode: product.Type_barcode,
                    // Purchase items carry no price, so take it from the warehouse product list
                    price: product.Net_price !== undefined ? product.Net_price
                        : (this.products.find(item => item.code === product.code) || {}).Net_price,
                    qte: qte
                });
            },

            //------ Add a label for every item of a purchase, with the purchased quantity
            Add_Purchase_Labels(items) {
                if (items.length === 0) {
                    this.makeToast("warning", this.$t("NodataAvailable"), this.$t("Warning"));
                    return;
                }
                items.forEach(item => this.Add_Label(item, item.qte));
            },

            Remove_Label(index) {
                this.labels.splice(index, 1);
            },

            //------ Second label line: product name, color and size
            Label_Details(label) {
                // Only the first two words of the product name fit on the label
                const name = (label.name || '').trim().split(/\s+/).slice(0, 2).join(' ');
                const parts = [name];
                if (label.Variant) {
                    if (label.Variant_Color_Name || label.Variant_Size) {
                        parts.push(label.Variant_Color_Name, label.Variant_Size);
                    } else {
                        parts.push(label.Variant);
                    }
                }
                return parts.filter(part => part).join(' - ');
            },

            //------ Third label line: sale price
            Label_Price(label) {
                const price = parseFloat(label.price);
                if (!price) {
                    return '';
                }
                return parseFloat(price.toFixed(2)) + ' ' + (this.currentUser && this.currentUser.currency || '');
            },

            //------ Variants picker: list every sub barcode of the chosen main code
            Open_Variants_Picker(result) {
                // Ignore a reopen fired by the same keystroke or focus that just closed it
                if (Date.now() - this.variantPickerClosedAt < 800) {
                    return;
                }
                this.variantPicker = {
                    product_id: result.id,
                    name: result.name,
                    code: result.barcode,
                    items: this.products
                        .filter(product => product.id === result.id && product.product_variant_id)
                        .map(product => ({
                            ...product,
                            pick_qty: "",
                            in_list: this.labels.some(label => label.code === product.code)
                        }))
                };
                this.$bvModal.show("variants_picker");
            },

            Variants_Picker_Hidden() {
                this.variantPickerClosedAt = Date.now();
                if (this.$refs.autocomplete) {
                    this.$refs.autocomplete.setValue();
                }
            },

            Focus_Variant_Qty() {
                const input = this.$refs.variant_qty_0;
                if (input && input[0]) {
                    input[0].focus();
                }
            },

            Submit_Variants_Picker(event) {
                if (event && event.preventDefault) {
                    event.preventDefault();
                }
                // Only the first click adds; the picker must be reopened to add again
                if (this.variantPicker.submitted) {
                    return;
                }
                const picked = this.variantPicker.items.filter(item => parseInt(item.pick_qty) > 0);
                if (picked.length === 0) {
                    this.makeToast("warning", this.$t("AddQuantity"), this.$t("Warning"));
                    return;
                }
                this.variantPicker.submitted = true;
                picked.forEach(item => this.Add_Label(item, parseInt(item.pick_qty)));
                this.$bvModal.hide("variants_picker");
            },

            //------ Toast
            makeToast(variant, msg, title) {
                this.$root.$bvToast.toast(msg, {
                    title: title,
                    variant: variant,
                    solid: true
                });
            },

            //------------------------------------ Get Products By warehouse -------------------------\\

            Get_Products_By_Warehouse(id) {
                axios
                    .get("Products/Warehouse/" + id + "?stock=" + 0)
                    .then(({data}) => (this.products = data));
            },

            //---------------------------------Get Product Details ------------------------\\

            // get_Product_Details(product_id) {
            //   axios.get("Products/" + product_id).then(response => {
            //     this.product.name = response.data.name;
            //     this.product.code = response.data.code;
            //     this.product.Type_barcode = response.data.Type_barcode;
            //   });
            // },

            //-------------------------------------- Print Barcode -------------------------\\

            //------ Full HTML of the print window
            Print_Html() {
                var divContents = document.getElementById("print_barcode_label").innerHTML;
                var html = '<html><head><link rel="stylesheet" href="' + window.location.origin + '/assets_setup/css/print_label.css">'
                    // Every label is centered: barcode, number, name and price
                    + '<style>.barcode-item { text-align: center; } .barcode-item svg { display: block; margin: 0 auto; }'
                    + ' .barcode-name, .barcode-price { display: block; text-align: center; }'
                    // All label text is bold: barcode number, name and price
                    + ' .barcode-item, .barcode-item span, .barcode-item svg text { font-weight: bold; }</style>';
                // A roll prints one 5 x 2.5 cm label per page, centered, with no printer margins
                if (this.class_type_page === 'barcode_roll') {
                    html += '<style>@page { size: 50mm 25mm; margin: 0; } html, body { margin: 0; padding: 0; }'
                        + ' .barcode_roll { width: 50mm; height: 25mm; margin: 0; border: none; overflow: hidden; page-break-after: always; }'
                        + ' .barcode_roll .barcode-item { width: 50mm; height: 25mm; box-sizing: border-box; padding: 1mm;'
                        + ' display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; overflow: hidden; }'
                        + ' .barcode_roll .barcode-item svg { display: block; max-width: 100%; height: auto; margin: 0 auto; }'
                        + ' .barcode_roll .barcode-name, .barcode_roll .barcode-price { display: block; font-size: 9px; line-height: 10px; }</style>';
                }
                return html + "</head><body>" + divContents + "</body></html>";
            },

            print_Bracode() {
                var a = window.open("", "", "height=500, width=500");
                a.document.write(this.Print_Html());
                a.document.close();
                // Print only once the label stylesheet has loaded, otherwise the label prints unstyled in the corner
                let printed = false;
                const doPrint = () => {
                    if (printed) return;
                    printed = true;
                    a.focus();
                    a.print();
                };
                a.onload = doPrint;
                setTimeout(doPrint, 1000);
            },
            // print_Bracode(DivID) {
            //   var disp_setting = "toolbar=yes,location=no,";
            //   disp_setting += "directories=yes,menubar=yes,";
            //   disp_setting += "scrollbars=yes,width=650, height=600, left=100, top=25";
            //   var content_vlue = document.getElementById(DivID).innerHTML;
            //   var docprint = window.open("", "", disp_setting);
            //   docprint.document.open();
            //   docprint.document.write("<head><title>Print Barcode</title>");
            //   docprint.document.write('<style type="text/css">body{ margin:0px;');
            //   docprint.document.write("font-family:verdana,Arial;color:#000;");
            //   docprint.document.write(
            //     "font-family:Verdana, Geneva, sans-serif; font-size:12px;}"
            //   );
            //   docprint.document.write(
            //     ".card-barcode{ width: 8.25in;height: 100%;display: block;margin: 10px auto;padding: 0.1in 0 0 0.1in;page-break-after: always;}"
            //   );
            //   docprint.document.write(
            //     ".barcode-item{ margin-left: 0.079in;margin-bottom: 20px;padding-top: 0.05in;display: block;overflow: hidden;text-align: center;font-size: 12px;line-height: 14px;text-transform: uppercase;float: left;}"
            //   );
            //   docprint.document.write(
            //     ".barcode-text{ padding-left: 10px; padding-right: 10px;}"
            //   );
            //   docprint.document.write("a{color:#000;text-decoration:none;} </style>");
            //   docprint.document.write('</head><body onLoad="self.print()">');
            //   docprint.document.write(content_vlue);
            //   docprint.document.write("</body></html>");
            //   docprint.document.close();
            //   docprint.focus();
            // },

            //-------------------------------------- Show Barcode -------------------------\\
            showBarcode() {
                if (this.labels.length === 0) {
                    this.makeToast("warning", this.$t("AddProductToList"), this.$t("Warning"));
                    return;
                }
                this.ShowCard = true;
            },

            //---------------------- Event Select Warehouse ------------------------------\\
            Selected_Warehouse(value) {
                this.Get_Products_By_Warehouse(value);
            },

            //----------------------------------- GET Barcode Elements -------------------------\\
            Get_Elements: function () {
                axios
                    .get("Products/Get_element/barcode")
                    .then(response => {
                        this.warehouses = response.data.warehouses;
                        this.barcode = response.data.barcode;
                        this.paper_size = response.data.paper_size || 'style_roll';
                        this.Selected_Paper_size(this.paper_size);
                        this.Selected_Warehouse(this.barcode.warehouse_id);
                        this.isLoading = false;
                    })
                    .catch(response => {
                        setTimeout(() => {
                            this.isLoading = false;
                        }, 500);
                    });
            },

            //----------------------------------- Reset Data -------------------------\\
            reset() {
                this.ShowCard = false;
                this.products = [];
                this.labels = [];
                this.barcode.warehouse_id = "";
            }
        }, //end Methods

        //-----------------------------Created function-------------------

        created: function () {
            this.Get_Elements();
        }
    };
</script>
