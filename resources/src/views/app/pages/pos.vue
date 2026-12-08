<template>
    <div class="pos_page">
        <div class="container-fluid p-0 app-admin-wrap layout-sidebar-large clearfix" id="pos">
            <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
            <b-row v-if="!isLoading">
                <!-- Card Left Panel Details Sale-->
                <b-col md="6">
                    <b-card no-body class="card-order">
                        <div class="main-header">
                            <div class="logo">
                                <router-link to="/app/dashboard">
                                    <img :src="'/images/' + currentUser.logo" alt width="84" height="60">
                                </router-link>
                            </div>
                            <div class="mx-auto"></div>

                            <div class="header-part-right">
                                <!-- Full screen toggle -->
                                <i class="i-Full-Screen header-icon d-none  d-sm-inline-block"
                                   @click="handleFullScreen"></i>
                                <!-- Grid menu Dropdown -->

                                <div class="dropdown">
                                    <b-dropdown id="dropdown" text="Dropdown Button" class="m-md-2"
                                                toggle-class="text-decoration-none" no-caret right variant="link">
                                        <template slot="button-content">
                                            <i class="i-Globe  header-icon" role="button" id="dropdownMenuButton"
                                               data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></i>
                                        </template>
                                        <vue-perfect-scrollbar
                                            :settings="{ suppressScrollX: true, wheelPropagation: false }" ref="myData"
                                            class="dropdown-menu-left rtl-ps-none notification-dropdown ps scroll">
                                            <div class="menu-icon-grid">
                                                <a @click="SetLocal('en')">
                                                    <i title="en" class="flag-icon flag-icon-us"></i>
                                                    En
                                                </a>

                                                <a @click="SetLocal('ar')">
                                                    <i title="sa" class="flag-icon flag-icon-sa"></i>
                                                    <span class="title-lang">Ar</span>
                                                </a>


                                            </div>
                                        </vue-perfect-scrollbar>
                                    </b-dropdown>
                                </div>

                                <!-- User avatar dropdown -->
                                <div class="dropdown">
                                    <b-dropdown id="dropdown-1" text="Dropdown Button"
                                                class="m-md-2 user col align-self-end"
                                                toggle-class="text-decoration-none"
                                                no-caret variant="link" right>
                                        <template slot="button-content">
                                            <img src="/images/27428942tajmahallogo.png"
                                                 id="userDropdown" alt="Taj Mahal"
                                                 data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        </template>

                                        <div class="dropdown-menu-left" aria-labelledby="userDropdown">
                                            <div class="dropdown-header">
                                                <i class="i-Lock-User mr-1"></i>
                                                <span>{{ currentUser.username }}</span>
                                            </div>
                                            <router-link to="/app/profile" class="dropdown-item">{{ $t('profil') }}
                                            </router-link>
                                            <router-link
                                                v-if="currentUserPermissions && currentUserPermissions.includes('setting_system')"
                                                to="/app/settings/System_settings"
                                                class="dropdown-item">{{ $t('Settings') }}
                                            </router-link>
                                            <a class="dropdown-item" href="#"
                                               @click.prevent="logoutUser">{{ $t('logout') }}</a>
                                        </div>
                                    </b-dropdown>
                                </div>
                            </div>
                        </div>
                        <validation-observer ref="create_pos">
                            <b-form @submit.prevent="Submit_Pos">
                                <b-card-body>
                                    <b-row>
                                        <!-- Customer -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Customer" :rules="{ required: true }">
                                                <b-input-group slot-scope="{ valid, errors }" class="input-customer">
                                                    <v-select :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              v-model="sale.client_id" :reduce="label => label.value"
                                                              :placeholder="$t('Choose_Customer')" class="w-100"
                                                              :filter-by="filterCustomers"
                                                              @search="onCustomerSearch"
                                                              :options="customerOptions"/>
                                                    <b-input-group-append>
                                                        <b-button variant="primary" @click="New_Client()">
                                                            <span>
                                                                <i class="i-Add-User"></i>
                                                            </span>
                                                        </b-button>
                                                    </b-input-group-append>
                                                </b-input-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Online employee -->
                                        <b-col v-if="isOnlineUser" lg="12" md="12" sm="12" class="mt-2">
                                            <b-form-group label="موظفة الأونلاين">
                                                <v-select
                                                    v-model="sale.online_user_id"
                                                    :reduce="label => label.value"
                                                    placeholder="اختار موظفة الأونلاين"
                                                    class="w-100"
                                                    :options="online_users.map(user => ({
                                                        label: user.display_name || ((user.firstname || user.lastname)
                                                            ? `${user.firstname || ''} ${user.lastname || ''}`.trim()
                                                            : user.username),
                                                        value: user.id
                                                    }))"
                                                />
                                            </b-form-group>
                                        </b-col>

                                        <!-- warehouse -->
                                        <b-col style="display: none" lg="12" md="12" sm="12">
                                            <validation-provider name="warehouse" :rules="{ required: true }">
                                                <b-form-group slot-scope="{ valid, errors }" class="mt-2">
                                                    <v-select :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              :disabled="details.length > 0" @input="Selected_Warehouse"
                                                              v-model="sale.warehouse_id" :reduce="label => label.value"
                                                              :placeholder="$t('Choose_Warehouse')"
                                                              :options="warehouses.map(warehouses => ({ label: warehouses.name, value: warehouses.id }))"/>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- links -->
                                        <b-col class="mt-3" lg="12" md="12" sm="12">

                                            <b-dropdown variant="primary" :text="$t(typePosCurrent)" block
                                                        menu-class="w-100">

                                                <b-dropdown-item :active="typePosCurrent == 'create_sale'"
                                                                 @click="changeTypePos('create_sale')">
                                                    {{ $t('CreateSale') }}
                                                </b-dropdown-item>
                                                <b-dropdown-item href="/app/sale_return/store">
                                                    {{ $t('CreateSaleReturn') }}
                                                </b-dropdown-item>
                                                <b-dropdown-item @click="Open_Product_Check">
                                                    التحقق من المنتج
                                                </b-dropdown-item>

                                                <b-dropdown-divider></b-dropdown-divider>

                                                <b-dropdown-item href="/app/expenses/store">{{ $t('Create_Expense') }}
                                                </b-dropdown-item>

                                                <b-dropdown-item href="/app/takes/store">{{ $t('CreateTakes') }}
                                                </b-dropdown-item>
                                                <b-dropdown-item href="/app/cash-additions">إضافة كاش
                                                </b-dropdown-item>

                                            </b-dropdown>

                                        </b-col>

                                        <!-- Details Product  -->
                                        <b-col md="12" class="mt-2">
                                            <div class="pos-detail">
                                                <div class="table-responsive">
                                                    <table class="table table-striped">
                                                        <thead>
                                                        <tr>
                                                            <th scope="col">{{ $t('ProductName') }}</th>
                                                            <th scope="col">{{ $t('Price') }}</th>
                                                            <th scope="col" class="text-center">{{ $t('Qty') }}</th>
                                                            <th scope="col" class="text-center">{{ $t('Discount') }}
                                                            </th>
                                                            <th scope="col" class="text-center">{{ $t('SubTotal') }}
                                                            </th>
                                                            <th scope="col" class="text-center">
                                                                <i class="fa fa-trash"></i>
                                                            </th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        <tr v-if="details.length <= 0">
                                                            <td colspan="5">{{ $t('NodataAvailable') }}</td>
                                                        </tr>
                                                        <tr v-for="(detail, index) in details" :key="index">
                                                            <td>
                                                                <span>{{ detail.code }}</span>
                                                                <br>
                                                                <span
                                                                    class="badge badge-primary">{{ detail.name }}</span>
                                                                <i @click="Modal_Update_Detail_ICON(detail)"
                                                                   class="i-Edit"></i>
                                                                <div v-if="detail.Variant_Color_Name || detail.Variant_Size"
                                                                     class="text-small mt-1">
                                                                    <span v-if="detail.Variant_Color_Name">
                                                                        <span v-if="detail.Variant_Color"
                                                                              class="d-inline-block rounded-circle border align-middle"
                                                                              :style="{background: detail.Variant_Color, width: '10px', height: '10px'}"></span>
                                                                        اللون: {{ detail.Variant_Color_Name }}
                                                                    </span>
                                                                    <br v-if="detail.Variant_Color_Name && detail.Variant_Size">
                                                                    <span v-if="detail.Variant_Size">المقاس: {{ detail.Variant_Size }}</span>
                                                                </div>
                                                            </td>
                                                            <td>{{ currentUser.currency }}
                                                                {{ formatNumber(detail.Total_price, 2) }}
                                                            </td>
                                                            <td>
                                                                <div class="quantity">
                                                                    <b-input-group>
                                                                        <b-input-group-prepend>
                                                                                <span class="btn btn-primary btn-sm"
                                                                                      @click="decrement(detail, detail.detail_id)">-</span>
                                                                        </b-input-group-prepend>
                                                                        <input class="form-control"
                                                                               @keyup="Verified_Qty(detail, detail.detail_id)"
                                                                               @input="Verified_Qty(detail, detail.detail_id)"
                                                                               @change="Verified_Qty(detail, detail.detail_id)"
                                                                               @blur="Verified_Qty(detail, detail.detail_id)"
                                                                               min="1"
                                                                               :max="detail.current"
                                                                               v-model.number="detail.quantity">
                                                                        <b-input-group-append>
                                                                                <span class="btn btn-primary btn-sm"
                                                                                      @click="increment(detail.detail_id)">+</span>
                                                                        </b-input-group-append>
                                                                    </b-input-group>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="quantity">
                                                                    <b-input-group>
                                                                        <b-input-group-prepend>
                                                                                <span class="btn btn-primary btn-sm"
                                                                                      @click="decrement_discount(detail, detail.detail_id)">-</span>
                                                                        </b-input-group-prepend>
                                                                        <input class="form-control"
                                                                               @keyup="Verified_Extra_Discount(detail, detail.detail_id)"
                                                                               v-model.number="detail.extra_discount">
                                                                        <b-input-group-append>
                                                                                <span class="btn btn-primary btn-sm"
                                                                                      @click="increment_discount(detail.detail_id)">+</span>
                                                                        </b-input-group-append>
                                                                    </b-input-group>
                                                                </div>
                                                            </td>

                                                            <td class="text-center">{{ currentUser.currency }}
                                                                {{ formatNumber((detail.subtotal), 2)}}
                                                            </td>
                                                            <td>
                                                                <a @click="delete_Product_Detail(detail.detail_id)"
                                                                   title="Delete">
                                                                    <i
                                                                        class="i-Close-Window text-25 text-danger"></i>
                                                                </a>
                                                            </td>
                                                        </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </b-col>
                                    </b-row>

                                    <!-- Calcul Grand Total -->
                                    <div class="footer_panel">
                                        <b-row>
                                            <b-col md="12">
                                                <div class="grandtotal">
                                                    <span>{{ $t("Total") }} : {{ currentUser.currency }}
                                                        {{ formatNumber(GrandTotal, 2) }}</span>
                                                </div>
                                            </b-col>

                                            <!-- Order Tax  -->
                                            <b-col lg="4" md="4" sm="12">
                                                                                            <validation-provider
                                                                                                name="Order Tax"
                                                                                                :rules="{ regex: /^\d*\.?\d*$/}"
                                                                                                v-slot="validationContext"
                                                                                            >
                                                                                                <b-form-group :label="$t('Tax')" append="%">
                                                                                                    <b-input-group append="%">
                                                                                                        <b-form-input
                                                                                                            :state="getValidationState(validationContext)"
                                                                                                            aria-describedby="OrderTax-feedback"
                                                                                                            label="Order Tax"
                                                                                                            v-model.number="sale.tax_rate"
                                                                                                            @keyup="keyup_OrderTax()"
                                                                                                        ></b-form-input>
                                                                                                    </b-input-group>
                                                                                                    <b-form-invalid-feedback
                                                                                                        id="OrderTax-feedback"
                                                                                                    >{{ validationContext.errors[0] }}
                                                                                                    </b-form-invalid-feedback>
                                                                                                </b-form-group>
                                                                                            </validation-provider>
                                                                                        </b-col>

                                            <!-- Discount -->
                                            <b-col lg="4" md="4" sm="12">
                                                <validation-provider name="Discount" :rules="{ regex: /^\d*\.?\d*$/ }"
                                                                     v-slot="validationContext">
                                                    <b-form-group :label="$t('discount_order')" append="%">
                                                        <b-input-group :append="currentUser.currency">
                                                            <b-form-input :state="getValidationState(validationContext)"
                                                                          aria-describedby="Discount-feedback"
                                                                          label="Discount"
                                                                          v-model.number="sale.discount"
                                                                          @keyup="keyup_Discount()"></b-form-input>
                                                        </b-input-group>
                                                        <b-form-invalid-feedback id="Discount-feedback">{{
                                                            validationContext.errors[0]
                                                            }}
                                                        </b-form-invalid-feedback>
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <b-col md="6" sm="12">
                                                <b-button @click="Reset_Pos()" variant="primary ripple  btn-block mt-1">
                                                    <i class="i-Power-2"></i>
                                                    {{ $t("Reset") }}
                                                </b-button>
                                            </b-col>
                                            <b-col md="6" sm="12">
                                                <b-button
                                                    type="submit"
                                                    variant="primary ripple mt-1  btn-block"
                                                    :disabled="isOnlineEmployeeRequired"
                                                >
                                                    <i class="i-Checkout"></i>
                                                    {{ $t("payNow") }}
                                                </b-button>
                                            </b-col>
                                        </b-row>
                                    </div>
                                </b-card-body>
                            </b-form>
                        </validation-observer>

                        <!-- Update Detail Product -->
                        <validation-observer ref="Update_Detail">
                            <b-modal :no-close-on-backdrop="true" scrollable hide-footer size="md"
                                     id="form_Update_Detail" :title="detail.name">
                                <b-form @submit.prevent="submit_Update_Detail">
                                    <b-row>
                                        <!-- Unit Price -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Product Price"
                                                                 :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                                                                 v-slot="validationContext">
                                                <b-form-group :label="$t('ProductPrice')" id="Price-input">
                                                    <b-form-input label="Product Price" v-model="detail.Unit_price"
                                                                  :state="getValidationState(validationContext)"
                                                                  aria-describedby="Price-feedback"></b-form-input>
                                                    <b-form-invalid-feedback id="Price-feedback">{{
                                                        validationContext.errors[0]
                                                        }}
                                                    </b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Tax Method -->
                                        <b-col style="display: none" lg="12" md="12" sm="12">
                                            <validation-provider name="Tax Method" :rules="{ required: true }">
                                                <b-form-group slot-scope="{ valid, errors }" :label="$t('TaxMethod')">
                                                    <v-select :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              v-model="detail.tax_method" :reduce="label => label.value"
                                                              :placeholder="$t('Choose_Method')" :options="
                                                        [
                                                            { label: 'Exclusive', value: '1' },
                                                            { label: 'Inclusive', value: '2' }
                                                        ]"></v-select>
                                                    <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Tax -->
                                        <b-col style="display: none" lg="12" md="12" sm="12">
                                            <validation-provider name="Tax"
                                                                 :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                                                                 v-slot="validationContext">
                                                <b-form-group :label="$t('Tax')">
                                                    <b-input-group append="%">
                                                        <b-form-input label="Tax" v-model="detail.tax_percent"
                                                                      :state="getValidationState(validationContext)"
                                                                      aria-describedby="Tax-feedback"></b-form-input>
                                                    </b-input-group>
                                                    <b-form-invalid-feedback id="Tax-feedback">{{
                                                        validationContext.errors[0]
                                                        }}
                                                    </b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Discount Method -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Discount Method" :rules="{ required: true }">
                                                <b-form-group slot-scope="{ valid, errors }"
                                                              :label="$t('Discount_Method')">
                                                    <v-select v-model="detail.discount_Method"
                                                              :reduce="label => label.value"
                                                              :placeholder="$t('Choose_Method')"
                                                              :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              :options="
                                                        [
                                                            { label: 'Percent %', value: '1' },
                                                            { label: 'Fixed', value: '2' }
                                                        ]"></v-select>
                                                    <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Discount Rate -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Discount Rate"
                                                                 :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                                                                 v-slot="validationContext">
                                                <b-form-group :label="$t('Discount')">
                                                    <b-form-input label="Discount" v-model="detail.discount"
                                                                  :state="getValidationState(validationContext)"
                                                                  aria-describedby="Discount-feedback"></b-form-input>
                                                    <b-form-invalid-feedback id="Discount-feedback">{{
                                                        validationContext.errors[0]
                                                        }}
                                                    </b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Unit Sale -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Unit Sale" :rules="{ required: true }">
                                                <b-form-group slot-scope="{ valid, errors }" :label="$t('UnitSale')">
                                                    <v-select :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              v-model="detail.sale_unit_id"
                                                              :placeholder="$t('Choose_Unit_Sale')"
                                                              :reduce="label => label.value"
                                                              :options="units.map(units => ({ label: units.name, value: units.id }))"/>
                                                    <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <b-col md="12">
                                            <b-form-group>
                                                <b-button variant="primary" type="submit">{{ $t('submit') }}</b-button>
                                            </b-form-group>
                                        </b-col>
                                    </b-row>
                                </b-form>
                            </b-modal>
                        </validation-observer>
                    </b-card>
                </b-col>

                <!-- Card right Of Products -->
                <b-col md="6">
                    <b-alert v-if="offlineOrders.length && onLine" show variant="warning"><a href="#" class="alert-link"
                                                                                             @click="submit_offline_orders">{{
                        $t('Submit_Offline_Orders') }}</a></b-alert>
                    <b-card class="list-grid">
                        <b-row>
                            <b-col md="3">
                                <button v-b-toggle.sidebar-category class="btn btn-info mt-1 btn-block">
                                    <i class="i-Folder-Archive"></i>
                                    {{ $t('Categories') }}
                                </button>
                            </b-col>
                            <b-col md="3">
                                <button v-b-toggle.sidebar-sub_category class="btn btn-info mt-1 btn-block">
                                    <i class="i-Folder-Organizing"></i>
                                    {{ $t('SubCategories') }}
                                </button>
                            </b-col>
                            <b-col md="3">
                                <button v-b-toggle.sidebar-sub_sub_category  class="btn px-0 btn-info mt-1 btn-block">
                                    <i class="i-Box-withFolders"></i>
                                    {{ $t('SubSubCategories') }}
                                </button>
                            </b-col>
                            <b-col md="3">
                                <button v-b-toggle.sidebar-brand class="btn btn-success mt-1 btn-block">
                                    <i class="i-Library"></i>
                                    {{$t('ListofBrand')}}
                                </button>
                            </b-col>

                            <!-- Product -->
                            <b-col md="12" class="mt-2 mb-2">
                                <div @keydown.enter.capture="Scan_Barcode">
                                    <autocomplete :search="search" :placeholder="$t('Scan_Search_Product_by_Code_Name')"
                                                  aria-label="Search for a Product" :get-result-value="getResultValue"
                                                  @submit="Submit_SearchProduct" @update="Track_Search_Selection" ref="autocomplete" :debounce-time="300"/>
                                </div>
                            </b-col>
                            <!-- Filter By Params -->
                            <b-col lg="10" md="10" sm="12">

                                <b-dropdown variant="primary" :text="$t(typePosProductFilter)" block menu-class="w-100">

                                    <b-dropdown-item :active="typePosProductFilter == 'no_filter'"
                                                     @click="changeTypePosProductFilter('no_filter')">
                                        {{ $t('no_filter') }}
                                    </b-dropdown-item>

                                    <b-dropdown-item :active="typePosProductFilter == 'Qty'"
                                                     @click="changeTypePosProductFilter('Qty')">
                                        {{ $t('Qty') }}
                                    </b-dropdown-item>

                                    <b-dropdown-item :active="typePosProductFilter == 'Price'"
                                                     @click="changeTypePosProductFilter('Price')">
                                        {{ $t('Price') }}
                                    </b-dropdown-item>

                                </b-dropdown>

                            </b-col>
                            <b-col v-if="typePosProductFilter != 'no_filter'" lg="2" md="2" sm="12">

                                <b-dropdown variant="primary" :text="$t(typePosProductFilterSort)" block
                                            menu-class="w-100">

                                    <b-dropdown-item :active="typePosProductFilterSort == 'Highest'"
                                                     @click="changeTypePosProductFilterSort('Highest')">
                                        {{ $t('Highest') }}
                                    </b-dropdown-item>

                                    <b-dropdown-item :active="typePosProductFilterSort == 'Lowest'"
                                                     @click="changeTypePosProductFilterSort('Lowest')">
                                        {{ $t('Lowest') }}
                                    </b-dropdown-item>

                                </b-dropdown>

                            </b-col>

                            <div class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2">
                                <div @click="Add_Scanned_Product(product)" v-for="product in products"
                                     class="card o-hidden bd-highlight m-1"
                                     :class="{ 'pos-product-out': availableSaleQty(product) <= 0 }">
                                    <!-- The card has a fixed height: the image shrinks so color/size lines don't push the color strip out -->
                                    <div class="list-thumb d-flex" style="padding-top: 20px; min-height: 0; overflow: hidden;">
                                        <img alt :src="'/images/products/' + product.image"
                                             style="height: 100%; object-fit: contain;">
                                    </div>
                                    <!-- Variant color strip, with a dark line above so pale colors still show; plain products keep a blank strip so cards stay level -->
                                    <div class="flex-grow-1 d-flex align-items-end row m-0"
                                         :style="product.product_variant_id && product.Variant_Color
                                             ? {borderBottom: '10px solid ' + product.Variant_Color, boxShadow: 'inset 0 -1px 0 rgba(0, 0, 0, 0.35)'}
                                             : {borderBottom: '10px solid transparent'}">
                                        <div
                                            class="card-body text-center p-0 align-self-end py-1 d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="w-40 w-sm-100 item-title text-center px-3 py-1">
                                                {{ product.name }}
                                            </div>
                                            <div v-if="product.Variant_Color_Name" class="font-weight-bold text-dark mb-1"
                                                 style="font-size: 13px;">
                                                اللون: {{ product.Variant_Color_Name }}
                                            </div>
                                            <div v-if="product.Variant_Size" class="font-weight-bold text-dark mb-1"
                                                 style="font-size: 13px;">
                                                المقاس: {{ product.Variant_Size }}
                                            </div>
                                            <!--                                            <p class="text-muted text-small w-15 w-sm-100 mb-2">{{product.code}}</p>-->


                                            <p class="m-0 text-muted text-small w-15 w-sm-100 d-none d-lg-block item-badges"
                                               style="left: -1px;top: 0px;right:-1px">
                                                <span class="badge "
                                                      style="display: block;color: #fff; background: #3b3a3e;font-size:80%; padding:6px;">{{
                                                        formatNumber(product.qte_sale
                                                        , 2)
                                                    }} {{ product.unitSale }}</span>
                                            </p>
                                            <span style="font-size: 90%;padding: 0.4rem;"
                                                  class="badge badge-primary w-15 w-sm-100 m-0 col-12">{{ currentUser.currency }}
                                                {{ formatNumber(product.Net_price, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>
                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination @change="Product_onPageChanged" :total-rows="product_totalRows"
                                              :per-page="product_perPage" v-model="product_currentPage"
                                              class="my-0 gull-pagination align-items-center" align="center" first-text
                                              last-text>
                                    <p class="list-arrow m-0" slot="prev-text">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    <p class="list-arrow m-0" slot="next-text">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </b-card>
                </b-col>

                <!-- Sidebar Brand -->
                <b-sidebar id="sidebar-brand" :title="$t('ListofBrand')" bg-variant="white" right shadow>
                    <div class="px-3 py-2">
                        <b-row>
                            <div class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2">
                                <div @click="GetAllBrands()" :class="{ 'brand-Active': brand_id == '' }"
                                     class="card o-hidden bd-highlight m-1">
                                    <div class="list-thumb d-flex">
                                        <img alt :src="'/images/brands.png'" style="padding: 10px;">
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ $t('All_Brand') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card o-hidden bd-highlight m-1" v-for="brand in paginated_Brands"
                                     :key="brand.id" @click="Products_by_Brands(brand.id)"
                                     :class="{ 'brand-Active': brand.id === brand_id }">
                                    <img alt :src="'/images/brands/' + brand.image">
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ brand.name }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination @change="BrandonPageChanged" :total-rows="brand_totalRows"
                                              :per-page="brand_perPage" v-model="brand_currentPage"
                                              class="my-0 gull-pagination align-items-center" align="center" first-text
                                              last-text>
                                    <p class="list-arrow m-0" slot="prev-text">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    <p class="list-arrow m-0" slot="next-text">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                <!-- Sidebar category -->
                <b-sidebar id="sidebar-category" :title="$t('Categories')" bg-variant="white" right shadow>
                    <div class="px-3 py-2">
                        <b-row>
                            <div class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2">
                                <div @click="getAllCategory()" :class="{ 'brand-Active': category_id == '' }"
                                     class="card o-hidden bd-highlight m-1">
                                    <div class="list-thumb d-flex">
                                        <img alt :src="'/images/boxes.png'" style="padding: 10px;">
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ $t('All_Category') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card o-hidden bd-highlight m-1" v-for="category in paginated_Category"
                                     :key="category.id" @click="Products_by_Category(category.id)"
                                     :class="{ 'brand-Active': category.id === category_id }">
                                    <img alt :src="'/images/no-image.png'">
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ category.name }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination @change="Category_onPageChanged" :total-rows="category_totalRows"
                                              :per-page="category_perPage" v-model="category_currentPage"
                                              class="my-0 gull-pagination align-items-center" align="center" first-text
                                              last-text>
                                    <p class="list-arrow m-0" slot="prev-text">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    <p class="list-arrow m-0" slot="next-text">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                <!-- Sidebar sub_category -->
                <b-sidebar id="sidebar-sub_category" :title="$t('SubCategories')" bg-variant="white" right shadow>
                    <div class="px-3 py-2">
                        <b-row>
                            <div class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2">
                                <div @click="getAllSubCategory()" :class="{ 'brand-Active': sub_category_id == '' }"
                                     class="card o-hidden bd-highlight m-1">
                                    <div class="list-thumb d-flex">
                                        <img alt :src="'/images/boxes.png'" style="padding: 10px;">
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ $t('All_SubCategory') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card o-hidden bd-highlight m-1"
                                     v-for="sub_category in paginated_SubCategory" :key="sub_category.id"
                                     @click="Products_by_SubCategory(sub_category.id)"
                                     :class="{ 'brand-Active': sub_category.id === sub_category_id }">
                                    <img alt :src="'/images/no-image.png'">
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ sub_category.name }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination @change="SubCategory_onPageChanged" :total-rows="sub_category_totalRows"
                                              :per-page="sub_category_perPage" v-model="sub_category_currentPage"
                                              class="my-0 gull-pagination align-items-center" align="center" first-text
                                              last-text>
                                    <p class="list-arrow m-0" slot="prev-text">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    <p class="list-arrow m-0" slot="next-text">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                <!-- Sidebar sub_sub_category -->
                <b-sidebar id="sidebar-sub_sub_category" :title="$t('SubSubCategories')" bg-variant="white" right
                           shadow>
                    <div class="px-3 py-2">
                        <b-row>
                            <div class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2">
                                <div @click="getAllSubSubCategory()"
                                     :class="{ 'brand-Active': sub_sub_category_id == '' }"
                                     class="card o-hidden bd-highlight m-1">
                                    <div class="list-thumb d-flex">
                                        <img alt :src="'/images/boxes.png'" style="padding: 10px;">
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ $t('SubSubCategories') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card o-hidden bd-highlight m-1"
                                     v-for="sub_sub_category in paginated_SubSubCategory" :key="sub_sub_category.id"
                                     @click="Products_by_SubSubCategory(sub_sub_category.id)"
                                     :class="{ 'brand-Active': sub_sub_category.id === sub_sub_category_id }">
                                    <img alt :src="'/images/no-image.png'">
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center">
                                            <div class="item-title">{{ sub_sub_category.name }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination @change="SubSubCategory_onPageChanged"
                                              :total-rows="sub_sub_category_totalRows"
                                              :per-page="sub_sub_category_perPage"
                                              v-model="sub_sub_category_currentPage"
                                              class="my-0 gull-pagination align-items-center" align="center" first-text
                                              last-text>
                                    <p class="list-arrow m-0" slot="prev-text">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    <p class="list-arrow m-0" slot="next-text">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                <!-- Modal Show Invoice POS-->
                <b-modal :no-close-on-backdrop="true" scrollable hide-footer size="sm" id="Show_invoice"
                         :title="$t('Invoice_POS')">
                    <div id="invoice-POS">
                        <div style="max-width:400px;margin:0px auto;direction: rtl;">
                            <div class="info" style="text-align: center;">
                                <img :src="'/images/logo_black.png'" alt width="200" style="margin-bottom: 5px"
                                     height="150">
                                <!--                                <h2 class="text-center">{{invoice_pos.setting.CompanyName}}</h2>-->
                                <h6 style="font-size: 15px;" class="text-center">
                                    {{ invoice_pos.setting.CompanyAdress }}</h6>
                                <p style="font-size: 16px; line-height: 19px;">{{ $t('Phone') }} : {{ invoice_pos.setting.CompanyPhone
                                    }}<br>
                                </p>
                                <hr style="margin-top:0;margin-bottom: 0">
                                <p style="font-size: 16px; line-height: 19px;"> {{ $t('date') }} : {{ invoice_pos.sale.date }}<br>
                                    {{ $t('Customer') }} : {{ invoice_pos.sale.client_name }}<br>
                                    {{ $t('Cashier') }} : {{ currentUser.username }}<br>
                                </p>


                            </div>

                            <table style="border: 1px solid black;border-collapse: collapse;width: 100%;"
                                   class="table_data">
                                <thead>
                                <tr style="background: #eee; ">
                                    <th style="text-align: center;border: 1px solid;" colspan="3">{{ $t('item') }}
                                    </th>
                                    <th style="text-align: center;border: 1px solid;">{{ $t('Qty') }}</th>
                                    <th style="text-align: center;border: 1px solid;">السعر</th>
                                    <th style="text-align: center;border: 1px solid;">اللون</th>
                                    <th style="text-align: center;border: 1px solid;">المقاس</th>
                                    <!--                                    <th style="text-align: center;border: 1px solid;">{{$t('UnitDiscount')}}</th>-->
                                    <th style="text-align: center;border: 1px solid;">{{ $t('Discount') }}</th>
                                    <th style="text-align: center;border: 1px solid;">المجموع</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-for="detail_invoice in invoice_pos.details">
                                    <td style="border: 1px solid black;text-align: start;" colspan="3">
                                            <span>
                                                {{ detail_invoice.name }}
                                            </span>
                                    </td>


                                    <td style="text-align:center;border: 1px solid black;">
                                        {{ formatNumber(detail_invoice.quantity, 2) }}
                                        <!--                                        {{detail_invoice.unit_sale}}-->
                                    </td>

                                    <td style="text-align:center;border: 1px solid black;">
                                        {{ formatNumber(detail_invoice.price, 2) }}
                                    </td>

                                    <td style="text-align:center;border: 1px solid black;font-size: 11px;word-break: break-word;">
                                        {{ detail_invoice.color || '-' }}
                                    </td>

                                    <td style="text-align:center;border: 1px solid black;font-size: 11px;word-break: break-word;">
                                        {{ detail_invoice.size || '-' }}
                                    </td>


                                    <!--                                    <td-->
                                    <!--                                        style="text-align:center;border: 1px solid black;"-->
                                    <!--                                    >{{formatNumber(detail_invoice.DiscountNet,2)}}-->
                                    <!--                                    </td> -->

                                    <td style="text-align:center;border: 1px solid black;">
                                        {{ formatNumber(Math.round(((detail_invoice.DiscountNet || 0) * detail_invoice.quantity + (detail_invoice.extra_discount || 0) + (detail_invoice.extra_discount_dynamic || 0)) * 100) / 100, 2) }}
                                    </td>


                                    <!--                                    -->
                                    <!--                                    <td-->
                                    <!--                                        style="text-align:center;border: 1px solid black;"-->
                                    <!--                                    >{{formatNumber(detail_invoice.total/detail_invoice.quantity,2)}}-->
                                    <!--                                    </td>-->


                                    <td style="text-align:center;border: 1px solid black;">
                                        {{ formatNumber(detail_invoice.total, 2) }}
                                    </td>
                                </tr>

                                </tbody>
                            </table>

                            <table style="margin-top: 25px;border-collapse: collapse;width: 100%;">
                                <tbody>
                                <!--                                <tr style="margin-top:10px">-->
                                <!--                                    <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);" colspan="3" class="total">{{$t('OrderTax')}}</td>-->
                                <!--                                    <td-->
                                <!--                                        style="text-align:center;border: 1px solid black;"-->
                                <!--                                        class="total"-->
                                <!--                                    >-->
                                <!--                                        {{invoice_pos.symbol}} {{formatNumber(invoice_pos.sale.taxe , 2)}} ({{invoice_pos.sale.tax_rate}} %)-->
                                <!--                                    </td>-->
                                <!--                                </tr>-->

                                <tr style="margin-top:10px">
                                    <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                                        colspan="3" class="total">{{ $t('discount_order') }}
                                    </td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{ formatNumber(invoice_pos.sale.discount, 2) }}
                                    </td>
                                </tr>

                                <tr style="margin-top:10px" v-if="invoice_pos.sale.loyalty_discount > 0">
                                    <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);" colspan="3" class="total">خصم نقاط</td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{ formatNumber(invoice_pos.sale.loyalty_discount, 2) }}
                                    </td>
                                </tr>

                                <tr style="margin-top:10px" v-if="invoice_pos.sale.type_sale === 'online' && Number(invoice_pos.sale.shipping) !== 0">
                                    <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                                        colspan="3" class="total">{{ $t('Shipping') }}
                                    </td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{ formatNumber(invoice_pos.sale.shipping, 2) }}
                                    </td>
                                </tr>

                                <tr style="margin-top:10px">
                                    <td style="text-align:center;border: 1px solid black;background: rgb(238, 238, 238);"
                                        colspan="3" class="total">{{ $t('Total') }}
                                    </td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{ formatNumber(invoice_pos.sale.GrandTotal, 2) }}
                                    </td>
                                </tr>
                                <tr v-show="invoice_pos.sale.paid_amount < invoice_pos.sale.GrandTotal">
                                    <td style="text-align:center;border: 1px solid black;" colspan="3"
                                        class="total">
                                        {{ $t('Paid') }}
                                    </td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{ formatNumber(invoice_pos.sale.paid_amount, 2) }}
                                    </td>
                                </tr>

                                <tr v-show="invoice_pos.sale.paid_amount < invoice_pos.sale.GrandTotal">
                                    <td style="text-align:center;border: 1px solid black;" colspan="3"
                                        class="total">
                                        {{ $t('Due') }}
                                    </td>
                                    <td style="text-align:center;border: 1px solid black;" class="total">
                                        {{ invoice_pos.symbol }} {{
                                        parseFloat(invoice_pos.sale.GrandTotal -
                                        invoice_pos.sale.paid_amount).toFixed(2)
                                        }}
                                    </td>
                                </tr>
                                </tbody>
                            </table>

                            <!--                            <table-->
                            <!--                                class="change mt-3"-->
                            <!--                                style=" font-size: 10px;border-collapse: collapse;width: 100%;"-->
                            <!--                                v-show="invoice_pos.sale.paid_amount > 0"-->
                            <!--                            >-->
                            <!--                                <thead>-->
                            <!--                                <tr style="background: #eee; ">-->
                            <!--                                    <th style="text-align: start;" colspan="1">{{$t('PayeBy')}}:</th>-->
                            <!--                                    <th style="text-align: start;" colspan="2">{{$t('Amount')}}:</th>-->
                            <!--                                    <th style="text-align: start;" colspan="1">{{$t('Change')}}:</th>-->
                            <!--                                </tr>-->
                            <!--                                </thead>-->

                            <!--                                <tbody>-->
                            <!--                                <tr v-for="payment_pos in payments">-->
                            <!--                                    <td colspan="1">{{payment_pos.Reglement}}</td>-->
                            <!--                                    <td-->

                            <!--                                        colspan="2"-->
                            <!--                                    ><b>{{formatNumber(payment_pos.montant ,2)}}</b>-->
                            <!--                                    </td>-->
                            <!--                                    <td-->

                            <!--                                        colspan="1"-->
                            <!--                                    >{{formatNumber(payment_pos.change ,2)}}-->
                            <!--                                    </td>-->
                            <!--                                </tr>-->
                            <!--                                </tbody>-->
                            <!--                            </table>-->

                            <div id="legalcopy" style="text-align: center;">

                                <p class="legal" style="text-align: center;">
                                    <strong>{{ $t('Thank_you_for_your_business') }}</strong><br><br>
                                    <!--                                    <strong>ملاحظة : التبديل خلال 3 أيام من تاريخ الشراء</strong><br>-->
                                    <span>الرجاء الاحتفاظ بالوصل لغايات التبديل خلال 3 أيام من تاريخ الفاتورة</span><br>
                                </p>

                                <p class="legal" style="text-align: center;">
                                   <span>{{ invoice_pos.sale.notes }}</span>
                                </p>

                                <div style="text-align: center;" id="bar">
                                    <barcode class="barcode" :format="barcodeFormat" :value="invoice_pos.sale.Ref"
                                             textmargin="0" fontoptions="bold" fontSize="15" height="25"
                                             width="1"></barcode>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button @click="print_pos()" class="btn btn-outline-primary">
                        <i class="i-Billing"></i>
                        {{ $t('print') }}
                    </button>
                </b-modal>

                <!-- Modal Product Check: scan or type to see the remaining stock -->
                <b-modal size="lg" id="product_check" title="التحقق من المنتج" hide-footer
                         no-close-on-backdrop @shown="Focus_Product_Check">
                    <div class="position-relative">
                        <input ref="product_check_input" v-model="productCheck.query" type="text"
                               class="form-control" placeholder="امسح الباركود أو اكتب اسم المنتج"
                               autocomplete="off" @keydown.enter.prevent="Submit_Product_Check"
                               @keydown.down.prevent="Move_Product_Check(1)" @keydown.up.prevent="Move_Product_Check(-1)">
                        <ul v-if="productCheckResults.length && productCheck.query && !productCheck.selected"
                            class="list-group position-absolute w-100 shadow"
                            style="z-index: 10; max-height: 320px; overflow-y: auto;">
                            <li v-for="(item, index) in productCheckResults" :key="item.code"
                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                :class="{active: index === productCheck.index}" style="cursor: pointer;"
                                @mousedown.prevent="Select_Product_Check(item)">
                                <span>
                                    {{ item.name }}
                                    <span v-if="item.Variant" class="font-weight-bold">
                                        <span v-if="item.Variant_Color" class="d-inline-block rounded-circle border align-middle"
                                              :style="{background: item.Variant_Color, width: '10px', height: '10px'}"></span>
                                        {{ Variant_Label(item) }}
                                    </span>
                                    <span v-if="item.is_group" class="badge badge-info">{{ item.variants.length }} ألوان</span>
                                    <small class="d-block">{{ item.code }}</small>
                                </span>
                                <span class="font-weight-bold">
                                    {{ formatNumber(item.qte_sale, 2) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <div v-if="productCheck.loading" class="text-center mt-3">
                        <div class="spinner spinner-primary"></div>
                    </div>
                    <div v-else-if="productCheck.query && !productCheck.selected && !productCheckResults.length"
                         class="text-center text-muted mt-3">لا يوجد منتج مطابق
                    </div>
                    <div v-if="productCheck.selected" class="card mt-3">
                        <div class="card-body text-center">
                            <h4 class="mb-1">{{ productCheck.selected.name }}</h4>
                            <h5 v-if="productCheck.selected.Variant" class="font-weight-bold text-dark mb-2">
                                <span v-if="productCheck.selected.Variant_Color" class="d-inline-block rounded-circle border align-middle"
                                      :style="{background: productCheck.selected.Variant_Color, width: '14px', height: '14px'}"></span>
                                {{ Variant_Label(productCheck.selected) }}
                            </h5>
                            <p class="mb-1">{{ productCheck.selected.code }}</p>
                            <h4 class="mb-2 font-weight-bold text-dark">{{ $t('Price') }} : {{ formatNumber(productCheck.selected.Net_price, 2) }}</h4>
                            <h2 class="mb-0 font-weight-bold text-dark">
                                الكمية المتبقية : {{ formatNumber(productCheck.selected.qte_sale, 2) }}
                                {{ productCheck.selected.unitSale }}
                            </h2>
                            <!-- A main code lists each color with its own stock; click one to check it alone -->
                            <div v-if="productCheck.selected.is_group" class="table-responsive mt-3 text-left">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="bg-gray-300">
                                    <tr>
                                        <th>السب باركود</th>
                                        <th>اللون</th>
                                        <th>الكمية المتبقية</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr v-for="item in productCheck.selected.variants" :key="item.product_variant_id"
                                        style="cursor: pointer;" @click="Select_Product_Check(item)">
                                        <td>{{ item.code }}</td>
                                        <td class="font-weight-bold text-dark">
                                            <span v-if="item.Variant_Color" class="d-inline-block rounded-circle border align-middle mr-1"
                                                  :style="{background: item.Variant_Color, width: '14px', height: '14px'}"></span>
                                            {{ Variant_Label(item) }}
                                        </td>
                                        <td class="font-weight-bold text-dark">
                                            {{ formatNumber(item.qte_sale, 2) }}
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </b-modal>

                <!-- Modal Add Payment-->
                <validation-observer ref="Add_payment">
                    <b-modal :no-close-on-backdrop="true" scrollable hide-footer size="lg" id="Add_Payment"
                             :title="$t('AddPayment')">
                        <b-form @submit.prevent="Submit_Payment">
                            <b-row>
                                <b-col md="6">
                                    <b-row>
                                        <b-col lg="12" md="12" sm="12" v-if="clientDeposit > 0">
                                            <b-alert show variant="warning" class="pos-deposit-notice">
                                                لهذا الزبون رصيد عربون
                                                <strong>{{ formatNumber(clientDeposit, 2) }}</strong>
                                                <b-form-checkbox v-model="useDeposit" class="mt-1">
                                                    خصم العربون من الفاتورة
                                                </b-form-checkbox>
                                                <div v-if="useDeposit">
                                                    يُخصم من العربون {{ formatNumber(depositApplied, 2) }}
                                                    والمطلوب دفعه {{ formatNumber(cashPayable, 2) }}
                                                </div>
                                            </b-alert>
                                        </b-col>
                                        <!-- Received  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Received Amount"
                                                                 :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                                                                 v-slot="validationContext">
                                                <b-form-group :label="$t('Received_Amount')">
                                                    <b-form-input
                                                        @keyup="Verified_Received_Amount(payment.received_amount)"
                                                        label="Received_Amount" :placeholder="$t('Received_Amount')"
                                                        v-model.number="payment.received_amount"
                                                        :state="getValidationState(validationContext)"
                                                        aria-describedby="Received_Amount-feedback"></b-form-input>
                                                    <b-form-invalid-feedback id="Received_Amount-feedback">{{
                                                        validationContext.errors[0]
                                                        }}
                                                    </b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Paying  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Paying Amount"
                                                                 :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                                                                 v-slot="validationContext">
                                                <b-form-group :label="$t('Paying_Amount')">
                                                    <b-form-input label="Paying_Amount"
                                                                  @keyup="Verified_paidAmount(payment.amount)"
                                                                  :placeholder="$t('Paying_Amount')"
                                                                  v-model.number="payment.amount"
                                                                  :state="getValidationState(validationContext)"
                                                                  aria-describedby="Paying_Amount-feedback"></b-form-input>
                                                    <b-form-invalid-feedback id="Paying_Amount-feedback">{{
                                                        validationContext.errors[0]
                                                        }}
                                                    </b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- change  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
                                            <label>{{ $t('Change') }} :</label>
                                            <p class="change_amount">{{
                                                parseFloat(payment.received_amount -
                                                payment.amount).toFixed(2)
                                                }}</p>
                                        </b-col>

                                        <!-- Payment choice -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider name="Payment choice" :rules="{ required: true }">
                                                <b-form-group slot-scope="{ valid, errors }"
                                                              :label="$t('Paymentchoice')">
                                                    <v-select :class="{ 'is-invalid': !!errors.length }"
                                                              :state="errors[0] ? false : (valid ? true : null)"
                                                              v-model="payment.Reglement"
                                                              @input="Selected_PaymentMethod"
                                                              :reduce="label => label.value"
                                                              :placeholder="$t('PleaseSelect')"
                                                              :options="
                                                        [
                                                            { label: 'Cash', value: 'Cash' },
                                                            { label: 'credit card', value: 'credit card' },
                                                            { label: 'cheque', value: 'cheque' },
                                                            { label: 'Western Union', value: 'Western Union' },
                                                            { label: 'bank transfer', value: 'bank transfer' },
                                                            { label: 'other', value: 'other' },
                                                        ]"></v-select>
                                                    <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <b-col md="12" v-if="payment.Reglement == 'credit card'">
                                            <form id="payment-form">
                                                <label for="card-element"
                                                       class="leading-7 text-sm text-gray-600">{{ $t('Credit_Card_Info')
                                                    }}</label>
                                                <div id="card-element">
                                                    <!-- Elements will create input elements here -->
                                                </div>
                                                <!-- We'll put the error messages in this element -->
                                                <div id="card-errors" class="is-invalid" role="alert"></div>
                                            </form>
                                        </b-col>

                                        <!-- Note -->
                                        <b-col lg="12" md="12" sm="12" class="mt-2">
                                            <b-form-group :label="$t('Note')">
                                                <b-form-textarea id="textarea" v-model="payment.notes" rows="3"
                                                                 max-rows="6"></b-form-textarea>
                                            </b-form-group>
                                        </b-col>

                                        <!-- Redeem Reward Points -->
                                        <b-col lg="12" md="12" sm="12" class="mt-2" v-if="canRedeemPoints">
                                            <b-form-group>
                                                <label>
                                                    استخدام نقاط المكافآت
                                                    <small class="text-muted">
                                                        (المتاح: {{ availableRewardPoints }} نقطة)
                                                    </small>
                                                </label>
                                                <b-form-input type="number" min="0"
                                                              :max="availableRewardPoints"
                                                              v-model.number="sale.reward_points_to_redeem"
                                                              placeholder="0"></b-form-input>
                                                <small class="text-success"
                                                       v-if="sale.reward_points_to_redeem > 0">
                                                    قيمة الخصم: {{ currentUser.currency }} {{ rewardRedeemValue }}
                                                </small>
                                                <small class="text-danger d-block"
                                                       v-if="sale.reward_points_to_redeem > 0 &&
                                                             sale.reward_points_to_redeem < rewardSettings.minimum_redeem_points">
                                                    الحد الأدنى للاستخدام {{ rewardSettings.minimum_redeem_points }} نقطة
                                                </small>
                                                <small class="text-danger d-block"
                                                       v-if="sale.reward_points_to_redeem > availableRewardPoints">
                                                    النقاط المطلوبة أكبر من رصيد الزبون
                                                </small>
                                            </b-form-group>
                                        </b-col>
                                    </b-row>
                                </b-col>

                                <b-col md="6">
                                    <b-card>
                                        <b-list-group>
                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center">
                                                {{ $t('TotalProducts') }}
                                                <b-badge variant="primary" pill>{{ details.length }}</b-badge>
                                            </b-list-group-item>

                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center">
                                                {{ $t('OrderTax') }}
                                                <span class="font-weight-bold">{{ currentUser.currency }}
                                                    {{ formatNumber(sale.TaxNet, 2) }} ({{ sale.tax_rate }} %)</span>
                                            </b-list-group-item>
                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center">
                                                {{ $t('Discount') }}
                                                <span class="font-weight-bold">{{ currentUser.currency }}
                                                    {{ formatNumber(sale.discount, 2) }}</span>
                                            </b-list-group-item>

                                            <b-list-group-item v-if="rewardRedeemValue > 0"
                                                class="d-flex justify-content-between align-items-center">
                                                خصم النقاط ({{ sale.reward_points_to_redeem }} نقطة)
                                                <span class="font-weight-bold text-success">- {{ currentUser.currency }}
                                                    {{ formatNumber(rewardRedeemValue,2) }}</span>
                                            </b-list-group-item>

                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center">
                                                {{ $t('Total') }}
                                                <span class="font-weight-bold">{{ currentUser.currency }}
                                                    {{ formatNumber(netPayable,2) }}</span>
                                            </b-list-group-item>
                                        </b-list-group>
                                    </b-card>
                                </b-col>

                                <b-col md="12" class="mt-3">
                                    <b-button variant="primary" type="submit"
                                              :disabled="paymentProcessing">{{ $t('submit') }}
                                    </b-button>
                                    <div v-once class="typo__p" v-if="paymentProcessing">
                                        <div class="spinner sm spinner-primary mt-3"></div>
                                    </div>
                                </b-col>
                            </b-row>
                        </b-form>
                    </b-modal>
                </validation-observer>

                <validation-observer ref="Create_Customer">
                    <b-modal :no-close-on-backdrop="true" scrollable hide-footer size="lg" id="New_Customer"
                             :title="$t('Add')">
                        <b-form @submit.prevent="Submit_Customer">
                            <b-row>
                                <!-- Customer Name -->
                                <b-col md="6" sm="12">
                                    <validation-provider name="Name Customer" :rules="{ required: true }"
                                                         v-slot="validationContext">
                                        <b-form-group :label="$t('CustomerName')">
                                            <b-form-input :state="getValidationState(validationContext)"
                                                          aria-describedby="name-feedback" label="name"
                                                          v-model="client.name"></b-form-input>
                                            <b-form-invalid-feedback id="name-feedback">{{
                                                validationContext.errors[0]
                                                }}
                                            </b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Customer Email -->
                                <b-col md="6" sm="12">
                                                                <validation-provider
                                                                    name="Email customer"
                                                                    :rules="{ email: true }"
                                                                    v-slot="validationContext"
                                                                >
                                                                    <b-form-group :label="$t('Email')">
                                                                        <b-form-input
                                                                            :state="getValidationState(validationContext)"
                                                                            aria-describedby="Email-feedback"
                                                                            label="Email"
                                                                            v-model="client.email"
                                                                        ></b-form-input>
                                                                        <b-form-invalid-feedback id="Email-feedback">{{ validationContext.errors[0]
                                                                            }}
                                                                        </b-form-invalid-feedback>
                                                                    </b-form-group>
                                                                </validation-provider>
                                                            </b-col>

                                <!-- Customer Phone -->
                                <b-col md="6" sm="12">
                                    <validation-provider name="Phone Customer" :rules="{ required: true }"
                                                         v-slot="validationContext">
                                        <b-form-group :label="$t('Phone')">
                                            <b-form-input :state="getValidationState(validationContext)"
                                                          aria-describedby="Phone-feedback" label="Phone"
                                                          v-model="client.phone"></b-form-input>
                                            <b-form-invalid-feedback id="Phone-feedback">{{
                                                validationContext.errors[0]
                                                }}
                                            </b-form-invalid-feedback>
                                            <b-alert show variant="danger" class="error mt-1" v-if="phone_exist">{{ phone_exist }}</b-alert>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Customer Country -->
                                <b-col md="6" sm="12">
                                    <validation-provider name="Country customer" :rules="{ required: false }"
                                                         v-slot="validationContext">
                                        <b-form-group :label="$t('Country')">
                                            <b-form-input :state="getValidationState(validationContext)"
                                                          aria-describedby="Country-feedback" label="Country"
                                                          v-model="client.country"></b-form-input>
                                            <b-form-invalid-feedback id="Country-feedback">{{
                                                validationContext.errors[0]
                                                }}
                                            </b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Customer City -->
                                <b-col md="6" sm="12">
                                    <validation-provider name="City Customer" :rules="{ required: false }"
                                                         v-slot="validationContext">
                                        <b-form-group :label="$t('City')">
                                            <b-form-input :state="getValidationState(validationContext)"
                                                          aria-describedby="City-feedback" label="City"
                                                          v-model="client.city"></b-form-input>
                                            <b-form-invalid-feedback id="City-feedback">{{
                                                validationContext.errors[0]
                                                }}
                                            </b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Customer Phone2 -->
                                <b-col md="12" sm="12">
                                    <validation-provider name="Phone2 Customer" :rules="{ required: false }"
                                                         v-slot="validationContext">
                                        <b-form-group :label="$t('Phone2')">
                                            <b-form-input :state="getValidationState(validationContext)"
                                                          aria-describedby="Phone2-feedback" label="Phone2"
                                                          v-model="client.phone2"></b-form-input>
                                            <b-form-invalid-feedback id="Phone2-feedback">{{
                                                validationContext.errors[0]
                                                }}
                                            </b-form-invalid-feedback>
                                            <b-alert show variant="danger" class="error mt-1" v-if="phone2_exist">{{ phone2_exist }}</b-alert>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Customer Adress -->
                                        <b-col md="6" sm="12">
                                                                    <validation-provider
                                                                        name="Adress customer"
                                                                        :rules="{ required: false}"
                                                                        v-slot="validationContext"
                                                                    >
                                                                        <b-form-group :label="$t('Adress')">
                                                                            <b-form-input
                                                                                :state="getValidationState(validationContext)"
                                                                                aria-describedby="Adress-feedback"
                                                                                label="Adress"
                                                                                v-model="client.adresse"
                                                                            ></b-form-input>
                                                                            <b-form-invalid-feedback
                                                                                id="Adress-feedback"
                                                                            >{{ validationContext.errors[0] }}
                                                                            </b-form-invalid-feedback>
                                                                        </b-form-group>
                                                                    </validation-provider>
                                                                </b-col>

                                <b-col md="12" class="mt-3">
                                    <b-button variant="primary" type="submit">{{ $t('submit') }}</b-button>
                                </b-col>
                            </b-row>
                        </b-form>
                    </b-modal>
                </validation-observer>
            </b-row>
        </div>
        <vue-internet-checker @status="status" @event="event"/>

        <!-- Large notice for the cashier: never takes focus, so the scanner keeps working -->
        <div v-if="centerAlert && centerAlert.sticky" class="pos-center-alert-backdrop" @mousedown.prevent></div>
        <transition name="pos-center-alert">
            <div v-if="centerAlert" class="pos-center-alert" :class="'pos-center-alert-' + centerAlert.variant"
                 role="alert" @mousedown.prevent @click="Hide_Center_Alert">
                <button v-if="centerAlert.sticky" type="button" class="pos-center-alert-close"
                        tabindex="-1" :aria-label="$t('Close')">&times;</button>
                <i class="i-Danger"></i>
                <div class="pos-center-alert-title">{{ centerAlert.title }}</div>
                <div class="pos-center-alert-message" dir="auto">{{ centerAlert.message }}</div>
                <div v-if="centerAlert.sticky" class="pos-center-alert-hint">{{ $t("Press_Tab_To_Close") }}</div>
            </div>
        </transition>

    </div>
</template>

<script>
    import { byClosestMatch } from "../../../utils/productSearch";
    import NProgress from "nprogress";
    import {mapActions, mapGetters} from "vuex";
    import vueEasyPrint from "vue-easy-print";
    import VueBarcode from "vue-barcode";
    import FlagIcon from "vue-flag-icon";
    import Util from "./../../../utils";
    import {loadStripe} from "@stripe/stripe-js";
    import vueInternetChecker from 'vue-internet-checker';

    export default {
        components: {
            vueEasyPrint,
            barcode: VueBarcode,
            FlagIcon,
            vueInternetChecker
        },
        metaInfo: {
            title: "POS"

        },
        data() {
            return {
                productCheck: {query: "", products: [], selected: null, index: 0, loading: false},
                onLine: true,
                langs: [
                    "en",
                    "fr",
                    "ar",
                    "de",
                    "es",
                    "it",
                    "Ind",
                    "thai",
                    "tr_ch",
                    "sm_ch",
                    "tur",
                    "ru",
                    "hn",
                    "vn"
                ],
                stripe: {},
                stripe_key: "",
                cardElement: {},
                paymentProcessing: false,
                typePosCurrent: "create_sale",//default type
                typePosProductFilter: "no_filter",//default type filter
                typePosProductFilterSort: "Highest",//default type filter sort
                payment: {
                    amount: "",
                    received_amount: "",
                    Reglement: "",
                    notes: ""
                },
                isLoading: true,
                isShowModelUpdatePrice: false,
                GrandTotal: 0,
                total: 0,
                Ref: "",
                SearchProduct: "",
                SearchBarcode: "",
                scan_pending: {},
                scan_generation: 0,
                scan_lookups: 0,
                search_selection: null,
                scan_cleared: false,
                product_details_cache: {},
                clients: [],
                customerSearchTimeout: null,
                exchangeAlert: null,
                clientDeposit: 0,
                useDeposit: true,
                online_users: [],
                units: [],
                warehouses: [],
                payments: [],
                products: [],
                products_pos: [],
                details: [],
                detail: {},
                categories: [],
                sub_categories: [],
                sub_sub_categories: [],
                brands: [],
                product_currentPage: 1,
                paginated_Products: "",
                product_perPage: 8,//24 item in page pos
                product_totalRows: "",
                paginated_Brands: "",
                brand_currentPage: 1,
                brand_perPage: 3,
                paginated_Category: "",
                paginated_SubCategory: "",
                paginated_SubSubCategory: "",
                category_currentPage: 1,
                sub_category_currentPage: 1,
                sub_sub_category_currentPage: 1,
                category_perPage: 3,
                sub_category_perPage: 3,
                sub_sub_category_perPage: 3,
                barcodeFormat: "CODE128",
                invoice_pos: {
                    sale: {
                        Ref: "",
                        notes: "",
                        client_name: "",
                        discount: "",
                        taxe: "",
                        date: "",
                        type_sale: "",
                        tax_rate: "",
                        shipping: "",
                        GrandTotal: "",
                        paid_amount: ""
                    },

                    details: [],
                    setting: {
                        logo: "",
                        CompanyName: "",
                        CompanyAdress: "",
                        email: "",
                        CompanyPhone: ""
                    }
                },

                sale: {
                    warehouse_id: "",
                    client_id: "",
                    online_user_id: "",
                    tax_rate: 0,
                    shipping: 0,
                    discount: 0,
                    TaxNet: 0,
                    reward_points_to_redeem: 0
                },
                rewardSettings: {
                    is_enabled: false,
                    minimum_redeem_points: 0,
                    points_per_discount_currency: 100
                },
                centerAlert: null,
                phone_exist: "",
                phone2_exist: "",
                client: {
                    id: "",
                    name: "",
                    code: "",
                    email: "",
                    phone: "",
                    phone2: "",
                    country: "",
                    city: "",
                    adresse: ""
                },
                category_id: "",
                sub_category_id: "",
                sub_sub_category_id: "",
                brand_id: "",
                product: {
                    id: "",
                    code: "",
                    current: "",
                    quantity: "",
                    check_qty: "",
                    discount: "",
                    extra_discount: "",
                    extra_discount_dynamic: "",
                    DiscountNet: "",
                    discount_Method: "",
                    sale_unit_id: "",
                    fix_stock: "",
                    fix_price: "",
                    name: "",
                    unitSale: "",
                    upsales: "",
                    Net_price: "",
                    Unit_price: "",
                    Total_price: "",
                    subtotal: "",
                    product_id: "",
                    detail_id: "",
                    taxe: "",
                    tax_percent: "",
                    tax_method: "",
                    product_variant_id: ""
                },
                sound: "/audio/Beep.wav",
                audio: new Audio("/audio/Beep.wav"),
                offlineOrders: []
            };
        },

        computed: {
            ...mapGetters(["currentUser"]),

            // Closest matches first: exact code, then names starting with the text, then containing it (codes match only exactly)
            productCheckResults() {
                const term = this.productCheck.query.trim().toLowerCase();
                if (!term) {
                    return [];
                }
                return this.productCheck.products
                    .map(product => {
                        const name = (product.name + " " + (product.Variant || "")).toLowerCase();
                        const code = product.code.toLowerCase();
                        const main = (product.barcode || "").toLowerCase();
                        let rank = -1;
                        if (code === term || main === term) {
                            rank = 0;
                        } else if (name.startsWith(term)) {
                            rank = 1;
                        } else if (name.includes(term)) {
                            rank = 2;
                        }
                        return {product, rank};
                    })
                    .filter(entry => entry.rank >= 0)
                    .sort((a, b) => a.rank - b.rank || a.product.name.localeCompare(b.product.name))
                    .reduce((results, {product}) => {
                        // A scanned sub barcode stays a single color; otherwise one row per product under its main code
                        if (!product.product_variant_id || product.code.toLowerCase() === term) {
                            results.push(product);
                        } else if (!results.some(item => item.is_group && item.id === product.id)) {
                            const variants = this.productCheck.products
                                .filter(item => item.id === product.id && item.product_variant_id);
                            results.push({
                                ...product,
                                code: product.barcode,
                                Variant: null,
                                Variant_Color: null,
                                qte_sale: variants.reduce((sum, item) => sum + Number(item.qte_sale || 0), 0),
                                is_group: true,
                                variants
                            });
                        }
                        return results;
                    }, [])
                    .slice(0, 15);
            },

            brand_totalRows() {
                return this.brands.length;
            },
            category_totalRows() {
                return this.categories.length;
            },
            sub_category_totalRows() {
                return this.sub_categories.length;
            }, sub_sub_category_totalRows() {
                return this.sub_sub_categories.length;
            },
            isOnlineUser() {
                return (this.currentUser.username || "").toLowerCase() === "online";
            },
            isOnlineEmployeeRequired() {
                return this.isOnlineUser && !this.sale.online_user_id;
            },
            customerOptions() {
                return this.clients.map(client => ({
                    label: this.customerLabel(client),
                    value: client.id,
                    name: client.name || "",
                    phone: client.phone || "",
                    phone2: client.phone2 || "",
                    code: client.code || "",
                    reward_points: client.reward_points || 0
                }));
            },
            selectedCustomer() {
                return this.customerOptions.find(
                    option => option.value === this.sale.client_id
                ) || null;
            },
            availableRewardPoints() {
                return this.selectedCustomer
                    ? parseInt(this.selectedCustomer.reward_points) || 0
                    : 0;
            },
            canRedeemPoints() {
                return this.rewardSettings.is_enabled && this.availableRewardPoints > 0;
            },
            rewardRedeemValue() {
                const rate = parseInt(this.rewardSettings.points_per_discount_currency) || 0;
                if (!rate) {
                    return 0;
                }
                return Number(((parseInt(this.sale.reward_points_to_redeem) || 0) / rate).toFixed(2));
            },
            netPayable() {
                return Math.max(0, parseFloat(this.GrandTotal || 0) - this.rewardRedeemValue);
            },
            formattedNetPayable() {
                return this.formatNumber(this.netPayable, 2);
            },
            // Part of the invoice covered by the customer's deposit; the rest is paid now.
            depositApplied() {
                return this.useDeposit ? Math.min(this.clientDeposit, this.netPayable) : 0;
            },
            cashPayable() {
                return Number((this.netPayable - this.depositApplied).toFixed(2));
            }
        },

        watch: {
            // Typing again goes back to the suggestions list
            "productCheck.query"(query) {
                this.productCheck.index = 0;
                if (this.productCheck.selected && query !== this.productCheck.selected.code) {
                    this.productCheck.selected = null;
                }
            },
            "sale.client_id"(clientId) {
                this.checkCustomerExchangeAlert(clientId);
                this.loadClientDeposit();
            },
            useDeposit() {
                this.syncPaymentWithNetPayable();
            },
            "sale.reward_points_to_redeem"() {
                // Keep the amount due in sync with the points discount.
                this.syncPaymentWithNetPayable();
            }
        },

        mounted() {
            this.changeSidebarProperties();
            this.paginate_products(this.product_perPage, 0);
            this.Get_Reward_Settings();
        },

        methods: {
            ...mapActions(["changeSidebarProperties", "changeThemeMode", "logout"]),
            ...mapGetters(["currentUser"]),
            status(ele) {
                console.log(ele);
                this.onLine = ele;
                if (ele) {
                    let stored_data = null;
                    try {
                        stored_data = JSON.parse(localStorage.getItem('orders'));
                    } catch (e) {}
                    this.offlineOrders = Array.isArray(stored_data) ? stored_data : [];
                }

            },
            event(ele) {
                console.log(ele);
            },
            logoutUser() {
                this.$store.dispatch("logout");
            },
            changeTypePos(value) {
                this.typePosCurrent = value;
                if (this.isOnlineUser || value === "create_sale_online") {
                    this.sale.shipping = 0;
                    this.CaclulTotal();
                }
            },
            changeTypePosProductFilter(value) {
                this.typePosProductFilter = value;
                this.getProducts(1);
            },
            changeTypePosProductFilterSort(value) {
                this.typePosProductFilterSort = value;
                this.getProducts(1);
            },
            customerLabel(client) {
                let parts = [client.name];
                if (client.phone) {
                    parts.push(client.phone);
                }
                if (client.phone2) {
                    parts.push(client.phone2);
                }
                if (client.code) {
                    parts.push("بطاقة " + client.code);
                }
                if (client.reward_points) {
                    parts.push(client.reward_points + " نقطة");
                }
                return parts.filter(Boolean).join(" - ");
            },
            filterCustomers(option, label, search) {
                const keyword = (search || "").toString().toLowerCase().replace(/\s+/g, "");
                const haystack = [
                    label,
                    option.name,
                    option.phone,
                    option.phone2,
                    option.code
                ].join(" ").toLowerCase().replace(/\s+/g, "");

                return haystack.indexOf(keyword) > -1;
            },
            onCustomerSearch(search) {
                clearTimeout(this.customerSearchTimeout);
                this.customerSearchTimeout = setTimeout(() => {
                    const keyword = (search || "").trim();
                    if (keyword.length < 2) {
                        this.Get_Client_Without_Paginate();
                        return;
                    }

                    axios
                        .get("clients/rewards/search?search=" + encodeURIComponent(keyword))
                        .then(({data}) => {
                            this.clients = data;
                        });
                }, 250);
            },
            checkCustomerExchangeAlert(clientId) {
                this.exchangeAlert = null;
                if (!clientId) {
                    return;
                }
                axios
                    .get("clients/" + clientId + "/exchanges/alert")
                    .then(({data}) => {
                        this.exchangeAlert = data;
                        if (data && data.message) {
                            this.$bvToast && this.$bvToast.toast(data.message, {
                                title: "تنبيه تبديلات الزبون",
                                variant: "warning",
                                solid: true
                            });
                        }
                    });
            },
            async loadStripe_payment() {
                this.stripe = await loadStripe(`${this.stripe_key}`);
                const elements = this.stripe.elements();

                this.cardElement = elements.create("card", {
                    classes: {
                        base:
                            "bg-gray-100 rounded border border-gray-300 focus:border-indigo-500 text-base outline-none text-gray-700 p-3 leading-8 transition-colors duration-200 ease-in-out"
                    }
                });

                this.cardElement.mount("#card-element");
            },

            //---------------------- Event Select Payment Method ------------------------------\\

            Selected_PaymentMethod(value) {
                if (value == "credit card") {
                    setTimeout(() => {
                        this.loadStripe_payment();
                    }, 500);
                }
            },

            SetLocal(locale) {
                this.$i18n.locale = locale;
                this.$store.dispatch("language/setLanguage", locale);
                Fire.$emit("ChangeLanguage");
            },

            handleFullScreen() {
                Util.toggleFullScreen();
            },
            logoutUser() {
                this.logout();
            },

            // ------------------------ Paginate Products --------------------\\
            Product_paginatePerPage() {
                this.paginate_products(this.product_perPage, 0);
            },

            paginate_products(pageSize, pageNumber) {
                let itemsToParse = this.products;
                this.paginated_Products = itemsToParse.slice(
                    pageNumber * pageSize,
                    (pageNumber + 1) * pageSize
                );
            },

            Product_onPageChanged(page) {
                this.paginate_products(this.product_perPage, page - 1);
                this.getProducts(page);
            },

            // ------------------------ Paginate Brands --------------------\\

            BrandpaginatePerPage() {
                this.paginate_Brands(this.brand_perPage, 0);
            },

            paginate_Brands(pageSize, pageNumber) {
                let itemsToParse = this.brands;
                this.paginated_Brands = itemsToParse.slice(
                    pageNumber * pageSize,
                    (pageNumber + 1) * pageSize
                );
            },

            BrandonPageChanged(page) {
                this.paginate_Brands(this.brand_perPage, page - 1);
            },

            // ------------------------ Paginate Categories --------------------\\

            Category_paginatePerPage() {
                this.paginate_Category(this.category_perPage, 0);
            },

            paginate_Category(pageSize, pageNumber) {
                let itemsToParse = this.categories;
                this.paginated_Category = itemsToParse.slice(
                    pageNumber * pageSize,
                    (pageNumber + 1) * pageSize
                );
            },

            Category_onPageChanged(page) {
                this.paginate_Category(this.category_perPage, page - 1);
            },

            // ------------------------ Paginate SunCategories --------------------\\

            SubCategory_paginatePerPage() {
                this.paginate_SubCategory(this.sub_category_perPage, 0);
            },

            paginate_SubCategory(pageSize, pageNumber) {
                let itemsToParse = this.sub_categories;
                this.paginated_SubCategory = itemsToParse.slice(
                    pageNumber * pageSize,
                    (pageNumber + 1) * pageSize
                );
            },

            SubCategory_onPageChanged(page) {
                this.paginate_SubCategory(this.sub_category_perPage, page - 1);
            },

            // ------------------------ Paginate SubSunCategories --------------------\\

            SubSubCategory_paginatePerPage() {
                this.paginate_SubSubCategory(this.sub_sub_category_perPage, 0);
            },

            paginate_SubSubCategory(pageSize, pageNumber) {
                let itemsToParse = this.sub_sub_categories;
                this.paginated_SubSubCategory = itemsToParse.slice(
                    pageNumber * pageSize,
                    (pageNumber + 1) * pageSize
                );
            },

            SubSubCategory_onPageChanged(page) {
                this.paginate_SubSubCategory(this.sub_sub_category_perPage, page - 1);
            },

            //--- Submit Validate Create Sale
            Submit_Pos() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                if (this.isOnlineEmployeeRequired) {
                    NProgress.done();
                    this.makeToast("warning", "اختار موظفة الأونلاين", this.$t("Warning"));
                    return;
                }
                this.$refs.create_pos.validate().then(success => {
                    if (!success) {
                        NProgress.done();
                        if (this.sale.client_id == "" || this.sale.client_id === null) {
                            this.makeToast(
                                "danger",
                                this.$t("Choose_Customer"),
                                this.$t("Failed")
                            );
                        } else if (
                            this.sale.warehouse_id == "" ||
                            this.sale.warehouse_id === null
                        ) {
                            this.makeToast(
                                "danger",
                                this.$t("Choose_Warehouse"),
                                this.$t("Failed")
                            );
                        } else {
                            this.makeToast(
                                "danger",
                                this.$t("Please_fill_the_form_correctly"),
                                this.$t("Failed")
                            );
                        }
                    } else {
                        if (this.verifiedForm()) {
                            Fire.$emit("pay_now");
                        } else {
                            NProgress.done();
                        }
                    }
                });
            },
            //---Submit Validation Update Detail
            submit_Update_Detail() {
                this.$refs.Update_Detail.validate().then(success => {
                    if (!success) {
                        return;
                    } else {
                        this.Update_Detail();
                    }
                });
            },

            //------ Validate Form Submit_Payment
            Submit_Payment() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                this.$refs.Add_payment.validate().then(success => {
                    if (!success) {
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                        this.makeToast(
                            "danger",
                            this.$t("Please_fill_the_form_correctly"),
                            this.$t("Failed")
                        );
                    } else {
                        if (this.payment.amount > this.payment.received_amount) {
                            this.makeToast(
                                "warning",
                                this.$t("Paying_amount_is_greater_than_Received_amount"),
                                this.$t("Warning")
                            );
                            this.payment.received_amount = 0;
                            NProgress.done();
                        } else if (this.payment.amount > this.cashPayable) {
                            this.makeToast(
                                "warning",
                                this.$t("Paying_amount_is_greater_than_Grand_Total"),
                                this.$t("Warning")
                            );
                            this.payment.amount = 0;
                            NProgress.done();
                        } else {
                            NProgress.done();
                            this.$swal({
                                title: "تأكيد البيع",
                                text: "هل أنت متأكد من إتمام عملية البيع؟",
                                icon: "question",
                                showCancelButton: true,
                                confirmButtonText: "تأكيد",
                                cancelButtonText: "إلغاء",
                                customClass: {
                                    popup: "pos-sale-confirm-popup"
                                }
                            }).then(result => {
                                if (result.value) {
                                    this.CreatePOS();
                                }
                            });
                        }

                    }
                });
            },

            //------------- Submit Validation Create & Edit Customer
            Submit_Customer() {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                this.$refs.Create_Customer.validate().then(success => {
                    if (!success) {
                        NProgress.done();
                        this.makeToast(
                            "danger",
                            this.$t("Please_fill_the_form_correctly"),
                            this.$t("Failed")
                        );
                    } else {
                        this.Create_Client();
                    }
                });
            },

            //---------------------------------------- Create new Customer -------------------------------\\
            Create_Client() {
                axios
                    .post("clients", {
                        name: this.client.name,
                        email: this.client.email,
                        phone: this.client.phone,
                        phone2: this.client.phone2,
                        country: this.client.country,
                        city: this.client.city,
                        adresse: this.client.adresse
                    })
                    .then(response => {
                        NProgress.done();
                        this.makeToast(
                            "success",
                            this.$t("Create.TitleCustomer"),
                            this.$t("Success")
                        );
                        this.Get_Client_Without_Paginate();
                        this.$bvModal.hide("New_Customer");
                    })
                    .catch(error => {
                        NProgress.done();
                        const errors = (error && error.errors) || {};
                        this.phone_exist = errors.phone ? errors.phone[0] : "";
                        this.phone2_exist = errors.phone2 ? errors.phone2[0] : "";
                        this.makeToast("danger", this.phone_exist || this.phone2_exist || this.$t("InvalidData"), this.$t("Failed"));
                    });
            },

            //------------------------------ New Model (create Customer) -------------------------------\\
            New_Client() {
                this.reset_Form_client();
                this.$bvModal.show("New_Customer");
            },

            //-------------------------------- reset Form -------------------------------\\
            reset_Form_client() {
                this.phone_exist = "";
                this.phone2_exist = "";
                this.client = {
                    id: "",
                    name: "",
                    email: "",
                    phone: "",
                    phone2: "",
                    country: "",
                    city: "",
                    adresse: ""
                };
            },

            //------------------------------------ Get Clients Without Paginate -------------------------\\
            Get_Client_Without_Paginate() {
                axios
                    .get("Get_Clients_Without_Paginate")
                    .then(({data}) => (this.clients = data));
            },

            //---Validate State Fields
            getValidationState({dirty, validated, valid = null}) {
                return dirty || validated ? valid : null;
            },

            //------ Toast
            makeToast(variant, msg, title) {
                if (variant === "warning" || variant === "danger") {
                    this.Show_Center_Alert(variant, msg, title);
                    return;
                }
                this.$root.$bvToast.toast(msg, {
                    title: title,
                    variant: variant,
                    solid: true
                });
            },

            // A sticky alert stays until the cashier closes it, so a timed one cannot replace it
            Show_Center_Alert(variant, message, title, sticky = false) {
                if (!sticky && this.centerAlert && this.centerAlert.sticky) {
                    return;
                }
                clearTimeout(this.centerAlertTimer);
                this.centerAlert = {variant, message, title, sticky};
                if (!sticky) {
                    this.centerAlertTimer = setTimeout(this.Hide_Center_Alert, 4000);
                }
            },

            Hide_Center_Alert() {
                clearTimeout(this.centerAlertTimer);
                this.centerAlert = null;
            },

            // While a sticky alert is open every key is held back, so nothing can be scanned; Tab closes it
            Handle_Sticky_Alert_Keys(event) {
                if (!this.centerAlert || !this.centerAlert.sticky) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                if (event.key === "Tab") {
                    this.Hide_Center_Alert();
                }
            },

            // Names the product; a repeat only keeps the notice on screen
            lowStockToast(product, sticky = true) {
                const msg = product && product.name
                    ? this.$t("LowStock") + " : " + product.name
                    : this.$t("LowStock");
                this.Show_Center_Alert("warning", msg, this.$t("Warning"), sticky);
            },

            syncPaymentWithNetPayable() {
                this.payment.amount = this.formatNumber(this.cashPayable, 2);
                this.payment.received_amount = this.payment.amount;
            },

            loadClientDeposit() {
                this.clientDeposit = 0;
                this.useDeposit = true;
                if (!this.sale.client_id) {
                    return;
                }
                axios
                    .get("pos/client-deposit/" + this.sale.client_id)
                    .then(({data}) => {
                        this.clientDeposit = Number(data.balance) || 0;
                        this.syncPaymentWithNetPayable();
                    })
                    .catch(() => {});
            },

            //---------------------- Event Select Warehouse ------------------------------\\
            Selected_Warehouse(value) {
                // Pending responses belong to the previous cart/warehouse.
                this.scan_generation++;
                this.scan_pending = {};
                this.scan_lookups = 0;
                this.products_pos = [];
                this.Clear_Search_Input();
                this.Get_Products_By_Warehouse(value);
                this.getProducts(1);
            },

            //------------------------------------ Product Check -------------------------\\
            Open_Product_Check() {
                if (!this.sale.warehouse_id) {
                    this.makeToast("warning", this.$t("SelectWarehouse"), this.$t("Warning"));
                    return;
                }
                this.productCheck = {query: "", products: [], selected: null, index: 0, loading: true};
                this.$bvModal.show("product_check");
                // stock=0 also lists products that ran out, so they can be checked too
                axios
                    .get("Products/Warehouse/" + this.sale.warehouse_id + "?stock=" + 0)
                    .then(response => {
                        this.productCheck.products = response.data;
                        this.productCheck.loading = false;
                    })
                    .catch(() => {
                        this.productCheck.loading = false;
                    });
            },

            Focus_Product_Check() {
                if (this.$refs.product_check_input) {
                    this.$refs.product_check_input.focus();
                }
            },

            Move_Product_Check(step) {
                const count = this.productCheckResults.length;
                if (count) {
                    this.productCheck.index = (this.productCheck.index + step + count) % count;
                }
            },

            // Arabic color name and size of a variant, e.g. "أزرق - S"
            Variant_Label(item) {
                const parts = [item.Variant_Color_Name, item.Variant_Size].filter(part => part);
                return parts.length ? parts.join(' - ') : item.Variant;
            },

            Select_Product_Check(item) {
                this.productCheck.selected = item;
                this.productCheck.query = item.code;
                this.$nextTick(() => this.$refs.product_check_input.select());
            },

            // Enter: a scanned code shows its stock at once, otherwise the highlighted suggestion
            Submit_Product_Check() {
                const term = this.productCheck.query.trim().toLowerCase();
                const exact = this.productCheck.products.find(product => product.code.toLowerCase() === term);
                // A main code of a product with variants picks its group row, which lists every color
                const item = exact || this.productCheckResults[this.productCheck.index];
                if (item) {
                    this.Select_Product_Check(item);
                }
            },

            //------------------------------------ Get Products By Warehouse -------------------------\\

            Get_Products_By_Warehouse(id) {
                const generation = this.scan_generation;
                return axios
                    .get("Products/Warehouse/" + id + "?stock=1&pos_available=1")
                    .then(response => {
                        if (generation === this.scan_generation && String(id) === String(this.sale.warehouse_id)) {
                            this.products_pos = response.data;
                        }
                    })
                    .catch(response => {
                    });
            },

            //----------------------------------------- Add Detail of Sale -------------------------\\
            availableSaleQty(product) {
                if (!product) {
                    return 0;
                }
                const qty = product.qte_sale !== undefined && product.qte_sale !== null
                    ? product.qte_sale
                    : product.current;
                const available = Number(qty);
                return isNaN(available) ? 0 : available;
            },

            hasAvailableStock(product) {
                if (this.availableSaleQty(product) <= 0) {
                    this.lowStockToast(product);
                    NProgress.done();
                    return false;
                }
                return true;
            },

            canSetDetailQuantity(detail, quantity) {
                const requested = Number(quantity);
                const available = this.availableSaleQty(detail);
                if (isNaN(requested) || requested < 1) {
                    this.makeToast("warning", this.$t("AddQuantity"), this.$t("Warning"));
                    return false;
                }
                if (requested > available) {
                    this.lowStockToast(detail);
                    return false;
                }
                return true;
            },

            // Prefetch the four approved V2 sounds before the first scan.
            preloadScanSounds() {
                if (this._scanAudioFiles) return;
                this._scanAudioFiles = {
                    success: "/audio/pos-v2/success.mp3",
                    unknown: "/audio/pos-v2/unknown.mp3",
                    stock: "/audio/pos-v2/out_of_stock.mp3",
                    error: "/audio/pos-v2/error.mp3"
                };
                this._scanAudioBytes = {};
                this._scanAudioBuffers = {};
                for (const status of Object.keys(this._scanAudioFiles)) {
                    const url = this._scanAudioFiles[status];
                    this._scanAudioBytes[status] = Promise.resolve().then(() => fetch(url))
                        .then(response => {
                            if (!response.ok) throw new Error("Sound unavailable");
                            return response.arrayBuffer();
                        }).catch(() => null);
                }
            },

            // Unlock audio on a cashier gesture, never block product processing.
            unlockScanAudio() {
                try {
                    this.preloadScanSounds();
                    if (!this._scanAudioContext) {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (!AudioContext) return;
                        this._scanAudioContext = new AudioContext();
                        const ctx = this._scanAudioContext;
                        for (const status of Object.keys(this._scanAudioFiles)) {
                            this._scanAudioBuffers[status] = this._scanAudioBytes[status].then(bytes => {
                                if (!bytes || this._scanAudioDisposed || ctx.state === "closed") return null;
                                return new Promise((resolve, reject) => ctx.decodeAudioData(bytes, resolve, reject));
                            }).catch(() => null);
                        }
                    }
                    if (this._scanAudioContext.state === "suspended") {
                        this._scanAudioResume = this._scanAudioContext.resume().catch(() => {});
                    }
                } catch (_) {}
            },

            // File playback is primary. Queue start times so rapid scans remain distinguishable.
            playScanFeedback(status) {
                try {
                    if (this._scanAudioDisposed) return;
                    this.preloadScanSounds();
                    if (!Object.prototype.hasOwnProperty.call(this._scanAudioFiles, status)) status = "error";
                    const ctx = this._scanAudioContext;
                    const within = (promise, ms) => {
                        let timer;
                        return Promise.race([Promise.resolve(promise), new Promise(resolve => {
                            timer = setTimeout(() => resolve(null), ms);
                        })]).finally(() => clearTimeout(timer));
                    };
                    this._scanAudioDispatch = (this._scanAudioDispatch || Promise.resolve()).then(async () => {
                        if (this._scanAudioDisposed) return;
                        if (ctx && ctx.state === "suspended") await within(this._scanAudioResume, 250);
                        if (this._scanAudioDisposed) return;
                        if (!ctx || ctx.state !== "running") {
                            // On a browser without a usable AudioContext, try the matching file.
                            const audio = new Audio(this._scanAudioFiles[status]);
                            audio.play().catch(() => {
                                if (status === "success" && this.audio && !this._scanAudioDisposed) {
                                    this.audio.currentTime = 0;
                                    this.audio.play().catch(() => {});
                                }
                            });
                            return;
                        }
                        const buffer = await within(this._scanAudioBuffers[status], 250);
                        if (this._scanAudioDisposed || ctx.state !== "running") return;
                        if (buffer) {
                            const source = ctx.createBufferSource();
                            source.buffer = buffer;
                            source.connect(ctx.destination);
                            source.onended = () => source.disconnect();
                            const time = Math.max(ctx.currentTime + .01, this._scanAudioEnd || 0);
                            source.start(time);
                            this._scanAudioEnd = time + buffer.duration + .025;
                        } else {
                            this.playScanToneFallback(ctx, status);
                        }
                    }).catch(() => {});
                } catch (_) {}
            },

            // Distinct synthetic fallback when a file is unavailable or not decoded yet.
            playScanToneFallback(ctx, status) {
                const patterns = {
                    success: [["sine", 920, 920, .065], ["sine", 1540, 1540, .08]],
                    unknown: [["square", 790, 790, .06], ["square", 790, 790, .06], ["square", 790, 790, .06]],
                    stock: [["triangle", 490, 190, .37]],
                    error: [["sawtooth", 750, 330, .16], ["sawtooth", 750, 330, .16]]
                };
                let time = Math.max(ctx.currentTime + .01, this._scanAudioEnd || 0);
                for (const [type, frequency, endFrequency, duration] of patterns[status] || patterns.error) {
                    const tone = ctx.createOscillator();
                    const gain = ctx.createGain();
                    tone.type = type;
                    tone.frequency.setValueAtTime(frequency, time);
                    tone.frequency.exponentialRampToValueAtTime(endFrequency, time + duration);
                    gain.gain.setValueAtTime(.001, time);
                    gain.gain.exponentialRampToValueAtTime(type === "sine" ? .18 : .09, time + .008);
                    gain.gain.exponentialRampToValueAtTime(.001, time + duration);
                    tone.connect(gain);
                    gain.connect(ctx.destination);
                    tone.onended = () => { tone.disconnect(); gain.disconnect(); };
                    tone.start(time);
                    tone.stop(time + duration);
                    time += duration + (status === "unknown" ? .065 : .035);
                }
                this._scanAudioEnd = time;
            },

            add_product(code) {
                // scans of this code that came in while it was loading
                const pending_scans = this.scan_pending[code] || 0;
                delete this.scan_pending[code];
                if (!this.hasAvailableStock(this.product)) {
                    this.playScanFeedback("stock");
                    this.$refs.autocomplete.value = "";
                    return;
                }
                if (this.details.some(detail => detail.code === code)) {
                    this.increment_qty_scanner(code);
                    // this.makeToast("warning", this.$t("AlreadyAdd"), this.$t("Warning"));
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                } else {
                    if (this.details.length > 0) {
                        this.order_detail_id();
                    } else if (this.details.length === 0) {
                        this.product.detail_id = 1;
                    }
                    this.details.push(this.product);
                    this.playScanFeedback("success");
                }
                for (let i = 0; i < pending_scans; i++) {
                    this.increment_qty_scanner(code);
                }
                // this.SearchBarcode = '';
                this.$refs.autocomplete.value = "";
            },

            //-------------------------------- order detail id -------------------------\\
            order_detail_id() {
                this.product.detail_id = 0;
                var len = this.details.length;
                this.product.detail_id = this.details[len - 1].detail_id + 1;
            },

            //---------------------- Get_sales_units ------------------------------\\
            Get_sales_units(value) {
                axios
                    .get("Get_sales_units?id=" + value)
                    .then(({data}) => (this.units = data));
            },

            //---------------------- GetExtraDiscountDynamic ------------------------------\\
            GetExtraDiscountDynamic(product_id, qty) {
                for (var i = 0; i < this.details.length; i++) {
                    for (var j = 0; j < this.details[i].upsales.length; j++) {

                        if (this.details[i].upsales[j].product_id == product_id) {
                            if (this.details[i].upsales[j].qty == qty) {
                                this.details[i].extra_discount_dynamic = this.details[i].upsales[j].discount;
                                break;
                            } else
                                this.details[i].extra_discount_dynamic = 0;
                        }
                    }

                }
                this.CaclulTotal();
                this.$forceUpdate();
            },

            //Show Model Update Detail Product by icon edit
            Modal_Update_Detail_ICON(detail) {
                this.isShowModelUpdatePrice = true;
                this.Modal_Update_Detail(detail);
            },

            //------ Show Modal Update Detail Product
            Modal_Update_Detail(detail) {
                this.detail = {};
                this.Get_sales_units(detail.product_id);
                this.detail.detail_id = detail.detail_id;
                this.detail.sale_unit_id = detail.sale_unit_id;
                this.detail.name = detail.name;
                this.detail.Unit_price = detail.Unit_price;
                this.detail.fix_price = detail.fix_price;
                this.detail.fix_stock = detail.fix_stock;
                this.detail.current = detail.current;
                this.detail.tax_method = detail.tax_method;
                this.detail.discount_Method = detail.discount_Method;
                this.detail.discount = detail.discount;
                this.detail.extra_discount = detail.extra_discount;
                this.detail.extra_discount_dynamic = detail.extra_discount_dynamic;
                this.detail.quantity = detail.quantity;
                this.detail.tax_percent = detail.tax_percent;
                if (this.isShowModelUpdatePrice)
                    this.$bvModal.show("form_Update_Detail");
                this.Update_Detail();
            },

            //------ Submit Update Detail Product

            Update_Detail() {
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id === this.detail.detail_id) {
                        // this.convert_unit();
                        for (var k = 0; k < this.units.length; k++) {
                            if (this.units[k].id == this.detail.sale_unit_id) {
                                if (this.units[k].operator == "/") {
                                    this.details[i].current =
                                        this.detail.fix_stock * this.units[k].operator_value;
                                    this.details[i].unitSale = this.units[k].ShortName;
                                } else {
                                    this.details[i].current =
                                        this.detail.fix_stock / this.units[k].operator_value;
                                    this.details[i].unitSale = this.units[k].ShortName;
                                }
                            }
                        }

                        if (this.details[i].current < this.details[i].quantity) {
                            this.details[i].quantity = this.details[i].current;
                        } else if (!(this.details[i].quantity >= 1)) {
                            this.details[i].quantity = 1;
                        }

                        this.details[i].Unit_price = this.detail.Unit_price;
                        this.details[i].tax_percent = this.detail.tax_percent;
                        this.details[i].tax_method = this.detail.tax_method;
                        this.details[i].discount_Method = this.detail.discount_Method;
                        this.details[i].discount = this.detail.discount;
                        this.details[i].extra_discount = this.detail.extra_discount;
                        this.details[i].extra_discount_dynamic = this.detail.extra_discount_dynamic;
                        this.details[i].sale_unit_id = this.detail.sale_unit_id;

                        if (this.details[i].discount_Method == "2") {
                            //Fixed
                            this.details[i].DiscountNet = this.details[i].discount;
                        } else {
                            //Percentage %
                            this.details[i].DiscountNet = parseFloat(
                                (this.details[i].Unit_price * this.details[i].discount) / 100
                            );
                        }

                        if (this.details[i].tax_method == "1") {
                            //Exclusive
                            this.details[i].Net_price = parseFloat(
                                this.details[i].Unit_price - this.details[i].DiscountNet
                            );

                            this.details[i].taxe = parseFloat(
                                (this.details[i].tax_percent *
                                    (this.details[i].Unit_price - this.details[i].DiscountNet)) /
                                100
                            );
                            this.details[i].Total_price = parseFloat(
                                this.details[i].Net_price + this.details[i].taxe
                            );
                        } else {
                            //Inclusive
                            this.details[i].Net_price = parseFloat(
                                (this.details[i].Unit_price - this.details[i].DiscountNet) /
                                (this.details[i].tax_percent / 100 + 1)
                            );

                            this.details[i].taxe = parseFloat(
                                this.details[i].Unit_price -
                                this.details[i].Net_price -
                                this.details[i].DiscountNet
                            );
                            this.details[i].Total_price = parseFloat(
                                this.details[i].Net_price + this.details[i].taxe
                            );
                        }

                        this.$forceUpdate();
                    }
                }
                this.CaclulTotal();
                this.$bvModal.hide("form_Update_Detail");
                this.isShowModelUpdatePrice = false;
            },

            //-- check Qty of  details order if Null or zero
            verifiedForm() {
                if (Object.keys(this.scan_pending).length || this.scan_lookups > 0) {
                    this.makeToast("warning", "يرجى انتظار اكتمال إضافة المنتجات إلى الفاتورة.", this.$t("Warning"));
                    return false;
                }
                if (this.details.length <= 0) {
                    this.makeToast(
                        "warning",
                        this.$t("AddProductToList"),
                        this.$t("Warning")
                    );
                    return false;
                } else {
                    var count = 0;
                    for (var i = 0; i < this.details.length; i++) {
                        if (
                            this.details[i].quantity == "" ||
                            this.details[i].quantity === 0 ||
                            this.details[i].quantity < 1
                        ) {
                            count += 1;
                        } else if (this.details[i].quantity > this.details[i].current) {
                            this.details[i].quantity = this.details[i].current;
                            this.lowStockToast(this.details[i]);
                            return false;
                        }
                    }

                    if (count > 0) {
                        this.makeToast("warning", this.$t("AddQuantity"), this.$t("Warning"));

                        return false;
                    } else {
                        return true;
                    }
                }
            },


            //------------------------------ Print -------------------------\\
            print_pos() {
                var divContents = document.getElementById("invoice-POS").innerHTML;
                var printWindow = window.open("", "_blank", "height=500,width=500");

                if (printWindow) {
                    printWindow.document.open();
                    printWindow.document.write(`
                        <html>
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <meta http-equiv="X-UA-Compatible" content="ie=edge">
                            <link rel="stylesheet" href="/css/pos_print.css?v=20261207-margins">
                            <style>
                                @media print {
                                    body {
                                        direction: rtl;
                                    }
                                }
                            </style>
                        </head>
                        <body>
                            ${divContents}
                        </body>
                        </html>
                    `);
                    printWindow.document.close();

                    printWindow.onload = function() {
                        printWindow.focus();
                        printWindow.print();
                        printWindow.close();
                    };
                } else {
                    alert("Please allow popups for this website.");
                }
            },

            //-------------------------------- Invoice POS ------------------------------\\
            Invoice_POS(id) {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                axios
                    .get("Sales/Print_Invoice/" + id)
                    .then(response => {
                        this.invoice_pos = response.data;
                        this.payments = response.data.payments;
                        NProgress.done();
                        this.$bvModal.show("Show_invoice");
                        // setTimeout(() => this.print_pos(), 1000);//to load script
                    })
                    .catch(() => {
                        // Complete the animation of the  progress bar.
                        setTimeout(() => NProgress.done(), 500);
                    });
            },

            //----------------------------------Process Payment ------------------------------\\

            async processPayment() {
                this.paymentProcessing = true;

                const {token, error} = await this.stripe.createToken(this.cardElement);

                if (error) {
                    this.paymentProcessing = false;
                    NProgress.done();
                    this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                } else {
                    axios
                        .post("pos/CreatePOS", {
                            client_id: this.sale.client_id,
                            online_user_id: this.sale.online_user_id,
                            warehouse_id: this.sale.warehouse_id,
                            type_sale: this.typePosCurrent,
                            tax_rate: this.sale.tax_rate,
                            TaxNet: this.sale.TaxNet,
                            discount: this.sale.discount,
                            shipping: this.sale.shipping,
                            details: this.details,
                            GrandTotal: this.GrandTotal,
                            payment: this.payment,
                            change: parseFloat(this.payment.received_amount - this.payment.amount).toFixed(2),
                            reward_points_to_redeem: this.sale.reward_points_to_redeem || 0,
                            token: token.id
                        })
                        .then(response => {

                            if (response.data.success === true) {
                                // Complete the animation of theprogress bar.
                                NProgress.done();
                                this.Invoice_POS(response.data.id);
                                this.$bvModal.hide("Add_Payment");
                                this.Reset_Pos();
                            }
                            this.paymentProcessing = false;
                        })
                        .catch(error => {
                            this.paymentProcessing = false;
                            // Complete the animation of theprogress bar.
                            NProgress.done();
                            this.makeToast("danger", this.serverErrorMessage(error), this.$t("Failed"));
                        });
                }
            },

            // The axios interceptor rejects with the response body ({message, errors}) or a network
            // error string; errors is an object of arrays that a toast cannot show, so flatten it.
            serverErrorMessage(error) {
                if (error && error.errors) {
                    const messages = [].concat(...Object.values(error.errors)).filter(Boolean);
                    if (messages.length) {
                        return messages.join(" - ");
                    }
                }
                if (error && typeof error.message === "string" && error.message) {
                    return error.message;
                }
                if (typeof error === "string" && error) {
                    return error;
                }
                return this.$t("InvalidData");
            },

            //----------------------------------Create POS ------------------------------\\
            CreatePOS() {
                NProgress.start();
                NProgress.set(0.1);
                if (!this.verifiedForm()) {
                    NProgress.done();
                    return;
                }
                this.paymentProcessing = true;//to disable button confirm
                // Travels inside payment so the card and offline paths carry it too.
                this.payment.use_deposit = this.depositApplied > 0;
                if (this.payment.Reglement == "credit card") {
                    if (this.stripe_key != "") {
                        this.processPayment();
                    } else {
                        this.makeToast(
                            "danger",
                            this.$t("credit_card_account_not_available"),
                            this.$t("Failed")
                        );
                        NProgress.done();
                    }
                } else {
                    if (this.onLine) {
                        axios
                            .post("pos/CreatePOS", {
                                client_id: this.sale.client_id,
                                online_user_id: this.sale.online_user_id,
                                warehouse_id: this.sale.warehouse_id,
                                type_sale: this.typePosCurrent,
                                tax_rate: this.sale.tax_rate,
                                TaxNet: this.sale.TaxNet,
                                discount: this.sale.discount,
                                shipping: this.sale.shipping,
                                details: this.details,
                                GrandTotal: this.GrandTotal,
                                payment: this.payment,
                                change: parseFloat(this.payment.received_amount - this.payment.amount).toFixed(2),
                                reward_points_to_redeem: this.sale.reward_points_to_redeem || 0,
                            })
                            .then(response => {
                                if (response.data.success === true) {
                                    // Complete the animation of theprogress bar.
                                    NProgress.done();
                                    this.Invoice_POS(response.data.id);
                                    this.$bvModal.hide("Add_Payment");
                                    this.Reset_Pos();
                                }
                                this.paymentProcessing = false;
                            })
                            .catch(error => {
                                // Complete the animation of theprogress bar.
                                NProgress.done();
                                this.paymentProcessing = false;
                                this.makeToast("danger", this.serverErrorMessage(error), this.$t("Failed"));
                            });
                    } else {
                        let order = {
                            client_id: this.sale.client_id,
                            online_user_id: this.sale.online_user_id,
                            warehouse_id: this.sale.warehouse_id,
                            type_sale: this.typePosCurrent,
                            tax_rate: this.sale.tax_rate,
                            TaxNet: this.sale.TaxNet,
                            discount: this.sale.discount,
                            shipping: this.sale.shipping,
                            details: this.details,
                            GrandTotal: this.GrandTotal,
                            payment: this.payment,
                            change: parseFloat(this.payment.received_amount - this.payment.amount).toFixed(2),
                            reward_points_to_redeem: this.sale.reward_points_to_redeem || 0,
                        }
                        this.addOrder(order)
                    }
                }
            },
            // Sends the saved offline orders one by one; an order the server rejects stays saved
            // (and its reason is shown) instead of being dropped with the rest.
            async submit_offline_orders() {
                const failed = [];
                for (const order of this.offlineOrders) {
                    try {
                        const response = await axios.post("pos/CreatePOS", {
                            client_id: order.client_id,
                            online_user_id: order.online_user_id,
                            warehouse_id: order.warehouse_id,
                            type_sale: order.type_sale,
                            tax_rate: order.tax_rate,
                            TaxNet: order.TaxNet,
                            discount: order.discount,
                            shipping: order.shipping,
                            details: order.details,
                            GrandTotal: order.GrandTotal,
                            payment: order.payment,
                            change: order.change,
                            reward_points_to_redeem: order.reward_points_to_redeem || 0
                        });
                        if (response.data.success === true) {
                            this.Invoice_POS(response.data.id);
                        } else {
                            failed.push(order);
                        }
                    } catch (error) {
                        failed.push(order);
                        this.makeToast("danger", this.serverErrorMessage(error), this.$t("Failed"));
                    }
                }
                NProgress.done();
                this.paymentProcessing = false;
                this.offlineOrders = failed;
                localStorage.setItem('orders', JSON.stringify(failed));
            },
            addOrder(order) {
                this.offlineOrders.push(order)
                localStorage.setItem('orders', JSON.stringify(this.offlineOrders));
                // Reset pos:
                NProgress.done();
                this.$bvModal.hide("Add_Payment");
                this.paymentProcessing = false;
                this.typePosCurrent = "create_sale";
                this.details = [];
                this.product = {};
                this.payment = {
                    amount: "",
                    received_amount: "",
                    Reglement: "",
                    notes: "",
                };
                this.sale.tax_rate = 0;
                this.sale.TaxNet = 0;
                this.sale.online_user_id = "";
                this.sale.shipping = 0;
                this.sale.discount = 0;
                this.GrandTotal = 0;
                this.total = 0;
                this.category_id = "";
                this.sub_category_id = "";
                this.sub_sub_category_id = "";
                this.brand_id = "";
            },

            //------------------------------Formetted Numbers -------------------------\\
            formatNumber(number, dec) {
                const value = (typeof number === "string"
                        ? number
                        : number.toString()
                ).split(".");
                if (dec <= 0) return value[0];
                let formated = value[1] || "";
                if (formated.length > dec)
                    return `${value[0]}.${formated.substr(0, dec)}`;
                while (formated.length < dec) formated += "0";
                return `${value[0]}.${formated}`;
            },

            //---------------------------------Get Product Details ------------------------\\

            Get_Product_Details(product, product_id) {
                // keep this request's product even if another scan starts meanwhile
                const target = this.product;
                const generation = this.scan_generation;
                const cached = this.product_details_cache[product_id];
                const request = cached
                    ? Promise.resolve({data: cached})
                    : axios.get("Products/" + product_id);
                request.then(response => {
                    if (generation !== this.scan_generation) return;
                    this.product_details_cache[product_id] = response.data;
                    this.product = target;
                    this.product.discount = 0;
                    this.product.extra_discount = 0;
                    this.product.extra_discount_dynamic = 0;
                    this.product.DiscountNet = 0;
                    this.product.discount_Method = "2";
                    this.product.product_id = response.data.id;
                    this.product.name = response.data.name;
                    this.product.Net_price = response.data.Net_price;
                    this.product.Total_price = response.data.Total_price;
                    this.product.Unit_price = response.data.Unit_price;
                    this.product.taxe = response.data.tax_price;
                    this.product.tax_method = response.data.tax_method;
                    this.product.tax_percent = response.data.tax_percent;
                    this.product.unitSale = response.data.unitSale;
                    this.product.upsales = response.data.upsales;
                    this.product.product_variant_id = product.product_variant_id;
                    this.product.Variant_Color = product.Variant_Color;
                    this.product.Variant_Color_Name = product.Variant_Color_Name;
                    this.product.Variant_Size = product.Variant_Size;
                    this.product.code = product.code;
                    this.product.fix_price = response.data.fix_price;
                    this.product.sale_unit_id = response.data.sale_unit_id;
                    this.add_product(product.code);
                    this.CaclulTotal();
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                }).catch(() => {
                    if (generation !== this.scan_generation) return;
                    delete this.scan_pending[product.code];
                    this.playScanFeedback("error");
                    this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                    NProgress.done();
                });
            },

            //----------- Calcul Total
            CaclulTotal() {
                this.total = 0;
                for (var i = 0; i < this.details.length; i++) {
                    var tax = this.details[i].taxe * this.details[i].quantity;

                    this.details[i].subtotal = parseFloat(
                        this.details[i].quantity * this.details[i].Net_price + tax - this.details[i].extra_discount - this.details[i].extra_discount_dynamic
                    );

                    this.total = parseFloat(this.total + this.details[i].subtotal);
                }
                const total_without_discount = parseFloat(
                    this.total - this.sale.discount
                );
                this.sale.TaxNet = parseFloat(
                    (total_without_discount * this.sale.tax_rate) / 100
                );
                if (this.isOnlineUser || this.typePosCurrent === "create_sale_online") {
                    this.sale.shipping = 0;
                }
                this.GrandTotal = parseFloat(
                    total_without_discount + this.sale.TaxNet + this.sale.shipping
                );
                this.syncPaymentWithNetPayable();
            },

            //-------Verified QTY
            Verified_Qty(detail, id) {
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id === id) {
                        const available = this.availableSaleQty(detail);
                        if (isNaN(detail.quantity) || detail.quantity < 1) {
                            this.details[i].quantity = available > 0 ? 1 : 0;
                        } else if (detail.quantity > available) {
                            this.lowStockToast(detail);
                            this.details[i].quantity = available;
                        } else {
                            this.details[i].quantity = detail.quantity;
                        }
                        this.GetExtraDiscountDynamic(this.details[i].product_id, this.details[i].quantity);//to update extra_discount_dynamic

                    }
                }
                this.$forceUpdate();
                this.CaclulTotal();
            },

            //-------Verified Discount
            Verified_Discount(detail, id) {
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id === id) {

                        if (!isNaN(detail.discount)) {
                            this.details[i].discount = detail.discount;
                            this.details[i].discount_Method = "2";
                            this.Modal_Update_Detail(this.details[i]);

                        }
                    }
                }
                this.$forceUpdate();
                this.CaclulTotal();
            },

            //----------------------------------- Increment QTY with barcode scanner ------------------------------\\
            increment_qty_scanner: function (code) {
                let outcome = "error";
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].code === code) {
                        if (this.canSetDetailQuantity(this.details[i], this.details[i].quantity + 1)) {
                            this.details[i].quantity++;
                            outcome = "success";
                        } else {
                            outcome = "stock";
                        }
                        this.GetExtraDiscountDynamic(this.details[i].product_id, this.details[i].quantity);//to update extra_discount_dynamic
                        break;
                    }
                }
                this.CaclulTotal();
                this.$forceUpdate();
                this.playScanFeedback(outcome);
            },

            //----------------------------------- Increment QTY ------------------------------\\
            increment(id) {
                console.log(id);
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id == id) {
                        if (this.canSetDetailQuantity(this.details[i], this.details[i].quantity + 1)) {
                            this.details[i].quantity++;
                        }
                        this.GetExtraDiscountDynamic(this.details[i].product_id, this.details[i].quantity);//to update extra_discount_dynamic

                    }
                }
                this.CaclulTotal();
                this.$forceUpdate();
            },

            //----------------------------------- decrement QTY ------------------------------\\
            decrement(detail, id) {
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id == id) {
                        if (detail.quantity - 1 > detail.current || detail.quantity - 1 < 1) {
                            this.lowStockToast(detail, false);
                        } else {
                            this.details[i].quantity--;
                        }
                        this.GetExtraDiscountDynamic(this.details[i].product_id, this.details[i].quantity);//to update extra_discount_dynamic

                    }
                }
                this.CaclulTotal();
                this.$forceUpdate();
            },


            //-------Verified Extra_Discount Discount
            Verified_Extra_Discount(detail, id) {
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id === id) {

                        if (!isNaN(detail.extra_discount)) {
                            this.details[i].extra_discount = detail.extra_discount;
                            this.Modal_Update_Detail(this.details[i]);

                        }
                    }
                }
                this.$forceUpdate();
                this.CaclulTotal();
            },
            //----------------------------------- Increment Discount ------------------------------\\
            increment_discount(id) {
                console.log(id);
                for (var i = 0; i < this.details.length; i++) {
                    if (this.details[i].detail_id == id) {
                        this.details[i].extra_discount++;
                        // this.details[i].discount_Method = "2";
                        this.Modal_Update_Detail(this.details[i]);

                    }
                }
                this.CaclulTotal();
                this.$forceUpdate();
            },

            //----------------------------------- decrement Discount ------------------------------\\
            decrement_discount(detail, id) {
                for (var i = 0; i < this.details.length; i++) {

                    if (this.details[i].detail_id == id) {
                        this.details[i].extra_discount--;
                        // this.details[i].discount_Method = "2";
                        this.Modal_Update_Detail(this.details[i]);
                    }

                }
                this.CaclulTotal();
                this.$forceUpdate();
            },

            //---------- keyup OrderTax

            keyup_OrderTax() {
                if (isNaN(this.sale.tax_rate)) {
                    this.sale.tax_rate = 0;
                } else {
                    this.CaclulTotal();
                }
            },

            //---------- keyup Discount

            keyup_Discount() {
                if (isNaN(this.sale.discount)) {
                    this.sale.discount = 0;
                } else {
                    this.CaclulTotal();
                }
            },

            //---------- keyup Shipping

            keyup_Shipping() {
                if (isNaN(this.sale.shipping)) {
                    this.sale.shipping = 0;
                } else {
                    this.CaclulTotal();
                }
            },

            //---------- keyup paid Amount

            Verified_paidAmount() {
                if (isNaN(this.payment.amount)) {
                    this.payment.amount = 0;
                } else {
                    if (this.payment.amount > this.payment.received_amount) {
                        this.makeToast(
                            "warning",
                            this.$t("Paying_amount_is_greater_than_Received_amount"),
                            this.$t("Warning")
                        );
                        this.payment.amount = 0;
                    } else if (this.payment.amount > this.cashPayable) {
                        this.makeToast(
                            "warning",
                            this.$t("Paying_amount_is_greater_than_Grand_Total"),
                            this.$t("Warning")
                        );
                        this.payment.amount = 0;
                    }
                }
            },

            //---------- keyup Received Amount

            Verified_Received_Amount() {
                if (isNaN(this.payment.received_amount)) {
                    this.payment.received_amount = 0;
                }
            },

            //-----------------------------------Delete Detail Product ------------------------------\\
            delete_Product_Detail(id) {
                for (var i = 0; i < this.details.length; i++) {
                    if (id === this.details[i].detail_id) {
                        this.details.splice(i, 1);
                        this.CaclulTotal();
                    }
                }
            },

            //----------Reset Pos
            Reset_Pos() {
                this.typePosCurrent = "create_sale";
                this.details = [];
                this.product = {};
                this.payment = {
                    amount: "",
                    received_amount: "",
                    Reglement: "",
                    notes: "",
                };
                this.sale.tax_rate = 0;
                this.sale.TaxNet = 0;
                this.sale.shipping = 0;
                this.sale.discount = 0;
                this.GrandTotal = 0;
                this.total = 0;
                this.category_id = "";
                this.sub_category_id = "";
                this.sub_sub_category_id = "";
                this.brand_id = "";
                this.sale.reward_points_to_redeem = 0;
                this.Selected_Warehouse(this.sale.warehouse_id); // new to get new data and new qty
            },
            Get_Reward_Settings() {
                axios
                    .get("clients/rewards/settings")
                    .then(response => {
                        if (response.data) {
                            this.rewardSettings.is_enabled = !!response.data.is_enabled;
                            this.rewardSettings.minimum_redeem_points =
                                parseInt(response.data.minimum_redeem_points) || 0;
                            this.rewardSettings.points_per_discount_currency =
                                parseInt(response.data.points_per_discount_currency) || 100;
                        }
                    })
                    .catch(() => {
                        this.rewardSettings.is_enabled = false;
                    });
            },

            //------------------------- get Result Value Search Product

            getResultValue(result) {
                return result.code + " " + "(" + result.name + ")";
            },

            //------------------------- Submit Search Product

            Track_Search_Selection(results, selectedIndex) {
                const autocomplete = this.$refs.autocomplete;
                const input = autocomplete && autocomplete.$refs && autocomplete.$refs.input;
                const result = Array.isArray(results) && selectedIndex >= 0 ? results[selectedIndex] : null;
                this.search_selection = result && result.code && input
                    ? { result: result, input: String(input.value || "").trim() }
                    : null;
            },

            Submit_SearchProduct(result) {
                if (!result || !result.code) {
                    return;
                }
                this.Clear_Search_Input();
                this.Add_Scanned_Product(result);
            },

            //------------------------- Barcode scanner
            // exact sub barcode (color variant) first, then product barcode
            Find_Scanned_Product(code) {
                const exact_code = this.products_pos.filter(product => product.code === code);
                const product_filter = exact_code.length === 1 ? exact_code : this.products_pos.filter(
                    product => product.code === code || (product.barcode || "") === code
                );
                return product_filter.length === 1 ? product_filter[0] : null;
            },

            Clear_Search_Input() {
                this.search_selection = null;
                const autocomplete = this.$refs.autocomplete;
                if (!autocomplete) {
                    return;
                }
                autocomplete.value = "";
                if (autocomplete.$refs.input) {
                    autocomplete.$refs.input.value = "";
                }
                if (autocomplete.core && autocomplete.core.hideResults) autocomplete.core.hideResults();
                this.scan_cleared = true;
            },

            // Each scan counts at once: increment if in the list, otherwise queue it while the product loads
            Add_Scanned_Product(product) {
                this.unlockScanAudio();
                if (!product || !product.code || !this.sale.warehouse_id) return;
                const code = product.code;
                if (this.details.some(detail => detail.code === code)) {
                    this.increment_qty_scanner(code);
                    return;
                }
                if (this.scan_pending[code] !== undefined) {
                    this.scan_pending[code]++;
                    return;
                }
                if (!this.hasAvailableStock(product)) {
                    this.playScanFeedback("stock");
                    return;
                }
                this.scan_pending[code] = 0;
                this.Check_Product_Exist(product, product.id);
            },

            // Enter from the scanner: add the code right away instead of waiting for the search debounce
            Scan_Barcode(event) {
                const code = (event.target.value || "").trim();
                if (code === "" || this.sale.warehouse_id == "") {
                    return;
                }
                this.unlockScanAudio();
                // Submit the highlighted, still-current suggestion explicitly. Stop the
                // original keydown so the autocomplete cannot submit it a second time.
                const selected = this.search_selection;
                const expanded = event.target.getAttribute && event.target.getAttribute("aria-expanded");
                if (selected && selected.input === code && expanded !== "false") {
                    event.preventDefault();
                    event.stopPropagation();
                    this.Submit_SearchProduct(selected.result);
                    return;
                }
                // Compatibility fallback if the installed autocomplete did not emit update.
                const autocomplete = this.$refs.autocomplete;
                if (autocomplete && autocomplete.core && autocomplete.core.selectedIndex > -1 && expanded !== "false") {
                    return;
                }
                const product = this.Find_Scanned_Product(code);
                if (!product && this.Matches_Product_List(code)) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                this.Clear_Search_Input();
                if (product) {
                    this.Add_Scanned_Product(product);
                } else {
                    this.Check_Unavailable_Barcode(code);
                }
            },

            Matches_Product_List(text) {
                const term = text.toLowerCase();
                return this.products_pos.some(product =>
                    product.name.toLowerCase().includes(term) ||
                    product.code.toLowerCase() === term ||
                    String(product.barcode || "").toLowerCase() === term
                );
            },

            // The POS list only holds products in stock, so ask the server why this code is missing
            Check_Unavailable_Barcode(code) {
                const generation = this.scan_generation;
                this.scan_lookups++;
                return axios
                    .get("pos/barcode-status", {params: {code: code, warehouse_id: this.sale.warehouse_id}})
                    .then(({data}) => {
                        if (generation !== this.scan_generation) return;
                        if (data.status === "unknown") {
                            this.playScanFeedback("unknown");
                            this.Show_Center_Alert("danger", this.$t("Barcode_Not_Defined") + " : " + code, this.$t("Warning"), true);
                        } else if (data.status === "out_of_stock") {
                            this.playScanFeedback("stock");
                            this.Show_Center_Alert("danger", this.$t("Barcode_Out_Of_Stock") + " : " + data.name, this.$t("Warning"), true);
                        } else {
                            // Restocked after this screen loaded
                            return this.Get_Products_By_Warehouse(this.sale.warehouse_id).then(() => {
                                if (generation !== this.scan_generation) return;
                                const product = this.Find_Scanned_Product(data.code);
                                if (product) {
                                    this.Add_Scanned_Product(product);
                                } else {
                                    this.playScanFeedback("error");
                                    this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                                }
                            });
                        }
                    })
                    .catch(() => {
                        if (generation !== this.scan_generation) return;
                        this.playScanFeedback("error");
                        this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                    }).finally(() => {
                        if (generation === this.scan_generation) this.scan_lookups--;
                    });
            },

            //------------------------- Search Product
            search(input) {
                if (input.length < 1) {
                    // a scan just cleared the box: keep the list closed
                    if (this.scan_cleared) {
                        this.scan_cleared = false;
                        return [];
                    }
                    return this.products_pos;//view all products when click search bar
                }
                // stale debounced search for a code that was already scanned
                if (this.$refs.autocomplete && this.$refs.autocomplete.value !== input) {
                    return [];
                }
                if (this.sale.warehouse_id != "") {
                    // Typing only lists matches in the dropdown; a scanner's Enter adds the product (Scan_Barcode)
                    this.getProducts(1, input);
                    return this.products_pos.filter(product => {
                        return (
                            product.name.toLowerCase().includes(input.toLowerCase()) ||
                            product.code.toLowerCase() === input.toLowerCase() ||
                            String(product.barcode || "").toLowerCase() === input.toLowerCase()
                        );
                    }).sort(byClosestMatch(input));
                } else {
                    this.makeToast(
                        "warning",
                        this.$t("SelectWarehouse"),
                        this.$t("Warning")
                    );
                }
            },

            //---------------------------------- Check if Product Exist in Order List ---------------------\\

            Check_Product_Exist(product, id) {
                this.unlockScanAudio();
                if (!this.hasAvailableStock(product)) {
                    delete this.scan_pending[product.code];
                    this.playScanFeedback("stock");
                    return;
                }
                // this.audio.play();
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                this.product = {};
                this.product.current = product.qte_sale;
                this.product.fix_stock = product.qte_available !== undefined && product.qte_available !== null ? product.qte_available : product.qte;
                if (product.qte_sale < 1) {
                    this.product.quantity = product.qte_sale;
                } else {
                    this.product.quantity = 1;
                }
                this.Get_Product_Details(product, id);
                NProgress.done();
            },

            //--- Get Products by Category
            Products_by_Category(id) {
                this.category_id = id;
                this.getProducts(1);
            },
            //--- Get Products by Category
            Products_by_SubCategory(id) {
                this.sub_category_id = id;
                this.getProducts(1);
            },
            //--- Get Products by Category
            Products_by_SubSubCategory(id) {
                this.sub_sub_category_id = id;
                this.getProducts(1);
            },

            //--- Get Products by Brand
            Products_by_Brands(id) {
                this.brand_id = id;
                this.getProducts(1);
            },

            //--- Get All Category
            getAllCategory() {
                this.category_id = "";
                this.sub_category_id = "";
                this.getProducts(1);
            },
            //--- Get All SubCategory
            getAllSubCategory() {
                this.sub_category_id = "";
                this.getProducts(1);
            },

            //--- Get All SubSubCategory
            getAllSubSubCategory() {
                this.sub_sub_category_id = "";
                this.getProducts(1);
            },

            //--- Get All Brands
            GetAllBrands() {
                this.brand_id = "";
                this.getProducts(1);
            },


            //------------------------------- Get Products with Filters ------------------------------\\
            getProducts(page = 1, query = "") {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                axios
                    .get(
                        "GetProductsByParametre?page=" +
                        page +
                        "&category_id=" +
                        this.category_id +
                        "&sub_category_id=" +
                        this.sub_category_id +
                        "&sub_sub_category_id=" +
                        this.sub_sub_category_id +
                        "&brand_id=" +
                        this.brand_id +
                        "&typePosProductFilter=" +
                        this.typePosProductFilter +
                        "&typePosProductFilterSort=" +
                        this.typePosProductFilterSort +
                        "&warehouse_id=" +
                        this.sale.warehouse_id +
                        "&query=" +
                        query +
                        "&stock=" +
                        1
                    )
                    .then(response => {
                        this.products = response.data.products;
                        this.sub_categories = response.data.sub_categories;
                        this.sub_sub_categories = response.data.sub_sub_categories;
                        this.product_totalRows = response.data.totalRows;
                        this.Product_paginatePerPage();
                        this.Category_paginatePerPage();
                        this.SubCategory_paginatePerPage();
                        this.SubSubCategory_paginatePerPage();

                        // Complete the animation of theprogress bar.
                        NProgress.done();
                    })
                    .catch(response => {
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                    });
            },

            //---------------------------------------Get Elements ------------------------------\\
            GetElementsPos() {
                axios
                    .get("pos/GetELementPos")
                    .then(response => {
                        this.clients = response.data.clients;
                        this.online_users = response.data.online_users;
                        this.warehouses = response.data.warehouses;
                        this.categories = response.data.categories;
                        this.sub_categories = response.data.sub_categories;
                        this.sub_sub_categories = response.data.sub_sub_categories;
                        this.brands = response.data.brands;
                        this.sale.warehouse_id = response.data.defaultWarehouse;
                        this.sale.client_id = response.data.defaultClient;
                        this.getProducts();
                        if (response.data.defaultWarehouse != "") {
                            this.Get_Products_By_Warehouse(response.data.defaultWarehouse);
                        }
                        this.paginate_Brands(this.brand_perPage, 0);
                        this.paginate_Category(this.category_perPage, 0);
                        this.paginate_SubCategory(this.sub_category_perPage, 0);
                        this.paginate_SubSubCategory(this.sub_sub_category_perPage, 0);
                        this.stripe_key = response.data.stripe_key;
                        this.isLoading = false;
                    })
                    .catch(response => {
                        this.isLoading = false;
                    });
            }
        },

        //-------------------- Created Function -----\\

        created() {
            this.preloadScanSounds();
            this.GetElementsPos();
            Fire.$on("pay_now", () => {
                setTimeout(() => {
                    this.syncPaymentWithNetPayable();
                    // Refresh: the same customer may have just spent or added a deposit.
                    this.loadClientDeposit();

                    this.payment.Reglement = "Cash";
                    this.$bvModal.show("Add_Payment");
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                }, 500);
            });
            document.addEventListener("keydown", this.Handle_Sticky_Alert_Keys, true);
        },

        beforeDestroy() {
            this._scanAudioDisposed = true;
            this.scan_generation++;
            if (this._scanAudioContext) {
                try { this._scanAudioContext.close().catch(() => {}); } catch (_) {}
            }
            document.removeEventListener("keydown", this.Handle_Sticky_Alert_Keys, true);
            clearTimeout(this.centerAlertTimer);
        }
    };
</script>

<style>
    .pos_page {
        --taj-black: #000;
        --taj-panel: #050505;
        --taj-soft-black: #111;
        --taj-gold: #d5b72f;
        --taj-border: rgba(213, 183, 47, 0.45);
        --taj-muted: #000;
        background: #fff;
        color: #070707;
    }

    .pos_page .main-header {
        background: var(--taj-black);
        border-bottom: 1px solid var(--taj-border);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
    }

    .pos_page .main-header .header-icon {
        color: #fff;
    }

    .pos_page .main-header .header-icon:hover {
        color: var(--taj-gold);
    }

    .pos_page .card-order,
    .pos_page .list-grid {
        border: 0;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    }

    .pos_page .btn-primary,
    .pos_page .btn-info,
    .pos_page .btn-success,
    .pos_page .dropdown-toggle.btn-primary,
    .pos_page .dropdown-toggle.btn-info,
    .pos_page .dropdown-toggle.btn-success {
        background: var(--taj-muted) !important;
        border-color: var(--taj-muted) !important;
        color: #fff !important;
    }

    .pos_page .btn-primary:hover,
    .pos_page .btn-info:hover,
    .pos_page .btn-success:hover,
    .pos_page .dropdown-toggle.btn-primary:hover,
    .pos_page .dropdown-toggle.btn-info:hover,
    .pos_page .dropdown-toggle.btn-success:hover {
        background: var(--taj-black) !important;
        border-color: var(--taj-gold) !important;
        color: var(--taj-gold) !important;
    }

    .pos_page .grandtotal,
    .pos_page .pos-detail .table thead,
    .pos_page .pos-detail .table thead th {
        background: #000 !important;
        color: #fff !important;
    }

    .pos_page .grandtotal {
        border: 1px solid #000 !important;
        font-weight: 700;
    }

    .pos_page .pos-detail .table thead th {
        border-color: var(--taj-muted);
    }

    .pos_page .pos-detail .table td {
        border-color: #e7e7e7;
    }

    .pos_page .pos-detail .table-striped tbody tr:nth-of-type(odd) {
        background-color: #f4f4f4;
    }

    .pos_page .list-grid > .card-body {
        background: #fff;
    }

    .pos_page .list-grid .list-item > .card {
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 8px;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.08);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .pos_page .list-grid .list-item > .card:hover {
        border-color: var(--taj-border);
        box-shadow: 0 14px 30px rgba(0, 0, 0, 0.14);
        transform: translateY(-2px);
    }

    .pos_page .list-grid .list-item > .card.pos-product-out {
        opacity: 0.45;
        cursor: not-allowed;
        filter: grayscale(1);
    }

    .pos_page .list-grid .list-item > .card.pos-product-out:hover {
        border-color: rgba(0, 0, 0, 0.08);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.08);
        transform: none;
    }

    .pos_page .list-grid .item-badges .badge,
    .pos_page .list-grid .badge-primary {
        background: var(--taj-muted) !important;
        color: #fff !important;
    }

    .pos_page .list-grid .card:hover .badge-primary {
        background: var(--taj-black) !important;
        color: var(--taj-gold) !important;
    }

    .pos_page .pagination .page-item.active .page-link {
        background: var(--taj-muted);
        border-color: var(--taj-muted);
        color: #fff;
    }

    .pos_page .pagination .page-link {
        color: var(--taj-muted);
    }

    .pos_page .input-group-append .btn,
    .pos_page .input-group-prepend .btn,
    .pos_page .input-group-append .input-group-text,
    .pos_page .input-group-prepend .input-group-text {
        background: #000 !important;
        border-color: #000 !important;
        color: #fff !important;
    }

    /* Keep the customer's available deposit impossible to miss at checkout. */
    .pos-deposit-notice {
        background-color: #fff0d4 !important;
        border: 2px solid #f59e0b !important;
        border-radius: 10px;
        color: #783f07 !important;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.6;
        padding: 14px 16px;
        box-shadow: 0 3px 9px rgba(180, 83, 9, 0.12);
    }

    .pos-deposit-notice .custom-control-label {
        color: inherit;
        font-weight: 700;
    }

    .pos-center-alert {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 2000;
        width: min(560px, calc(100vw - 32px));
        padding: 28px 32px;
        border-radius: 16px;
        color: #fff;
        text-align: center;
        cursor: pointer;
        box-shadow: 0 16px 48px rgba(0, 0, 0, 0.45);
    }

    .pos-center-alert-warning {
        background: #b45309;
    }

    .pos-center-alert-danger {
        background: #b91c1c;
    }

    .pos-center-alert i {
        display: block;
        font-size: 48px;
        margin-bottom: 8px;
    }

    .pos-center-alert-title {
        font-size: 20px;
        opacity: 0.9;
        margin-bottom: 4px;
    }

    .pos-center-alert-message {
        font-size: 28px;
        font-weight: 700;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .pos-center-alert-backdrop {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 1999;
        background: rgba(0, 0, 0, 0.35);
    }

    .pos-center-alert-close {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 44px;
        height: 44px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
        font-size: 30px;
        line-height: 44px;
        cursor: pointer;
    }

    .pos-center-alert-close:hover {
        background: rgba(255, 255, 255, 0.35);
    }

    .pos-center-alert-hint {
        margin-top: 12px;
        font-size: 16px;
        opacity: 0.9;
    }

    .pos-center-alert-enter-active,
    .pos-center-alert-leave-active {
        transition: opacity 0.15s ease;
    }

    .pos-center-alert-enter,
    .pos-center-alert-leave-to {
        opacity: 0;
    }

    .total {
        font-weight: bold;
        font-size: 14px;
        /* text-transform: uppercase; */
        /* height: 50px; */
    }
</style>
