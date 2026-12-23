<template>
    <div
        class="side-content-wrap"
        @mouseenter="isMenuOver = true"
        @mouseleave="isMenuOver = false"
        @touchstart="isMenuOver = true"
    >
        <vue-perfect-scrollbar
            :settings="{ suppressScrollX: true, wheelPropagation: false }"
            :class="{ open: getSideBarToggleProperties.isSideNavOpen }"
            ref="myData"
            class="sidebar-left rtl-ps-none ps scroll"
        >
            <div>
                <ul class="navigation-left">
                    <li
                        @mouseenter="toggleSubMenu"
                        :class="{ active: selectedParentMenu == 'dashboard' }"
                        class="nav-item"
                        data-item="dashboard"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/dashboard">
                            <i class="nav-icon fi fi-rr-apps" style="line-height: 1;"></i>
                            <span class="nav-text">{{ $t("dashboard") }}</span>
                        </router-link>
                    </li>
                    <li
                        v-show="currentUserPermissions
            && (currentUserPermissions.includes('products_add')
            || currentUserPermissions.includes('products_view')
            || currentUserPermissions.includes('barcode_view'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'products' }"
                        data-item="products"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Box-Open"></i>
                            <span class="nav-text">{{$t('Products')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-if="currentUserPermissions && currentUserPermissions.includes('taj_catalog_manage')"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: $route.path === '/app/store-catalog' }"
                        data-item="store-catalog"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/store-catalog">
                            <i class="nav-icon i-Shopping-Bag"></i>
                            <span class="nav-text">{{ $t('TajCatalogMenu') }}</span>
                        </router-link>
                    </li>

                    <!--          <li-->
                    <!--            v-show="currentUserPermissions-->
                    <!--              && (currentUserPermissions.includes('adjustment_view')-->
                    <!--              || currentUserPermissions.includes('adjustment_add'))"-->
                    <!--            @mouseenter="toggleSubMenu"-->
                    <!--            class="nav-item"-->
                    <!--            :class="{ active: selectedParentMenu == 'adjustments' }"-->
                    <!--            data-item="adjustments"-->
                    <!--            :data-submenu="true"-->
                    <!--          >-->
                    <!--            <a class="nav-item-hold" href="#">-->
                    <!--              <i class="nav-icon i-Edit-Map"></i>-->
                    <!--              <span class="nav-text">{{$t('StockAdjustement')}}</span>-->
                    <!--            </a>-->
                    <!--            <div class="triangle"></div>-->
                    <!--          </li>-->

                    <!--          <li-->
                    <!--            v-show="currentUserPermissions && (currentUserPermissions.includes('transfer_view')-->
                    <!--                     || currentUserPermissions.includes('transfer_add'))"-->
                    <!--            @mouseenter="toggleSubMenu"-->
                    <!--            class="nav-item"-->
                    <!--            :class="{ active: selectedParentMenu == 'transfers' }"-->
                    <!--            data-item="transfers"-->
                    <!--            :data-submenu="true"-->
                    <!--          >-->
                    <!--            <a class="nav-item-hold" href="#">-->
                    <!--              <i class="nav-icon i-Back"></i>-->
                    <!--              <span class="nav-text">{{$t('StockTransfers')}}</span>-->
                    <!--            </a>-->
                    <!--            <div class="triangle"></div>-->
                    <!--          </li>-->

                    <li
                        v-show="currentUserPermissions && currentUserPermissions.includes('expense_view')"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'expenses' }"
                        data-item="expenses"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Wallet-2"></i>
                            <span class="nav-text">{{$t('Expenses')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>

                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('take_view')
              || currentUserPermissions.includes('take_add')
              || currentUserPermissions.includes('cash_additions_admin'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'takes' }"
                        data-item="takes"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Coins-3"></i>
                            <span class="nav-text">{{$t('Takes')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>

                    <li
                        v-show="currentUserPermissions && currentUserPermissions.includes('cash_additions_admin')"
                        class="nav-item"
                        :class="{ active: $route.path == '/app/cash-additions' }"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/cash-additions">
                            <i class="nav-icon i-Money-2"></i>
                            <span class="nav-text">{{$t('new_ui_0a827b887e')}}</span>
                        </router-link>
                    </li>
                    <li
                        v-show="canManageCashierDiscrepancies"
                        class="nav-item"
                        :class="{ active: $route.path == '/app/cashier-discrepancies' }"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/cashier-discrepancies">
                            <i class="nav-icon i-Danger"></i>
                            <span class="nav-text">{{$t('new_ui_5eac527908')}}</span>
                        </router-link>
                    </li>
                    <li
                        v-show="canManageEmployeeWages"
                        class="nav-item"
                        :class="{ active: $route.path == '/app/employee-wages' }"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/employee-wages">
                            <i class="nav-icon i-Money-Bag"></i>
                            <span class="nav-text">{{$t('new_ui_b2cb1e2f59')}}</span>
                        </router-link>
                    </li>

                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Quotations_view')
                      || currentUserPermissions.includes('Quotations_add'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'quotations' }"
                        data-item="quotations"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Tag-5"></i>
                            <span class="nav-text">{{$t('Quotations')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Purchases_view')
                        || currentUserPermissions.includes('Purchases_add'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'purchases' }"
                        data-item="purchases"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Full-Cart"></i>
                            <span class="nav-text">{{$t('Purchases')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('turkey_shipments_admin')
                        || currentUserPermissions.includes('china_containers_admin')
                        || currentUserPermissions.includes('jordan_shipments_admin'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'shipping' }"
                        data-item="shipping"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Truck"></i>
                            <span class="nav-text">{{$t('new_ui_ba880ada43')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && currentUserPermissions.includes('mobile_control_admin')"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'mobile-control' }"
                        data-item="mobile-control"
                    >
                        <router-link tag="a" class="nav-item-hold" to="/app/mobile-control">
                            <i class="nav-icon i-Smartphone-4"></i>
                            <span class="nav-text">{{$t('new_ui_d9c1ece0e5')}}</span>
                        </router-link>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Sales_view')
                        || currentUserPermissions.includes('Sales_add')
                        || currentUserPermissions.includes('employee_purchases_view')
                        || currentUserPermissions.includes('reservation_deposits_admin')
                        || currentUserPermissions.includes('reservations_admin'))"
                        class="nav-item"
                        @mouseenter="toggleSubMenu"
                        :class="{ active: selectedParentMenu == 'sales' }"
                        data-item="sales"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Full-Bag"></i>
                            <span class="nav-text">{{$t('Sales')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Sale_Returns_view')
                        || currentUserPermissions.includes('Sale_Returns_add'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'sale_return' }"
                        data-item="sale_return"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Right-4"></i>
                            <span class="nav-text">{{$t('SalesReturn')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Purchase_Returns_view')
                        || currentUserPermissions.includes('Purchase_Returns_add'))"
                        @mouseenter="toggleSubMenu"
                        class="nav-item"
                        :class="{ active: selectedParentMenu == 'purchase_return' }"
                        data-item="purchase_return"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Left-4"></i>
                            <span class="nav-text">{{$t('PurchasesReturn')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('Customers_view')
                        ||currentUserPermissions.includes('Suppliers_view')
                        ||currentUserPermissions.includes('users_view'))"
                        @mouseenter="toggleSubMenu"
                        :class="{ active: selectedParentMenu == 'People' }"
                        class="nav-item"
                        data-item="People"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-MaleFemale"></i>
                            <span class="nav-text">{{$t('People')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions && (currentUserPermissions.includes('setting_system')
                        || currentUserPermissions.includes('warehouse') || currentUserPermissions.includes('brand')
                        || currentUserPermissions.includes('backup')    || currentUserPermissions.includes('unit')
                        || currentUserPermissions.includes('currency')  || currentUserPermissions.includes('category')
                        || currentUserPermissions.includes('permissions_view'))"
                        @mouseenter="toggleSubMenu"
                        :class="{ active: selectedParentMenu == 'settings' }"
                        class="nav-item"
                        data-item="settings"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Gears"></i>
                            <span class="nav-text">{{$t('Settings')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                    <li
                        v-show="currentUserPermissions &&
                     (currentUserPermissions.includes('Reports_payments_Sales')
                     || currentUserPermissions.includes('Reports_payments_Purchases')
                     || currentUserPermissions.includes('Reports_payments_Sale_Returns')
                     || currentUserPermissions.includes('Reports_payments_purchase_Return')
                     || currentUserPermissions.includes('Warehouse_report')
                     || currentUserPermissions.includes('Reports_profit')
                     || currentUserPermissions.includes('Reports_purchase')
                     || currentUserPermissions.includes('Reports_quantity_alerts')
                     || currentUserPermissions.includes('Reports_sales')
                     || currentUserPermissions.includes('employee_purchases_report')
                     || currentUserPermissions.includes('Reports_suppliers')
                     || currentUserPermissions.includes('Reports_customers')
                     || currentUserPermissions.includes('Item_report'))"
                        @mouseenter="toggleSubMenu"
                        :class="{ active: selectedParentMenu == 'reports' }"
                        class="nav-item"
                        data-item="reports"
                        :data-submenu="true"
                    >
                        <a class="nav-item-hold" href="#">
                            <i class="nav-icon i-Bar-Chart5"></i>
                            <span class="nav-text">{{$t('Reports')}}</span>
                        </a>
                        <div class="triangle"></div>
                    </li>
                </ul>
            </div>
        </vue-perfect-scrollbar>

        <vue-perfect-scrollbar
            :class="{ open: getSideBarToggleProperties.isSecondarySideNavOpen }"
            :settings="{ suppressScrollX: true, wheelPropagation: false }"
            class="sidebar-left-secondary ps rtl-ps-none"
        >
            <div ref="sidebarChild">
                <ul
                    class="childNav d-none"
                    data-parent="products"
                    :class="{ 'd-block': selectedParentMenu == 'products' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('products_add')"
                    >
                        <router-link tag="a" class to="/app/products/store">
                            <i class="nav-icon i-Empty-Box"></i>
                            <span class="item-name">{{$t('AddProduct')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('products_view')"
                    >
                        <router-link tag="a" class to="/app/products/list">
                            <i class="nav-icon i-Box-Full"></i>
                            <span class="item-name">{{$t('productsList')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('barcode_view')"
                    >
                        <router-link tag="a" class to="/app/products/barcode">
                            <i class="nav-icon i-Bar-Code"></i>
                            <span class="item-name">{{$t('Printbarcode')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="adjustments"
                    :class="{ 'd-block': selectedParentMenu == 'adjustments' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('adjustment_add')"
                    >
                        <router-link tag="a" class to="/app/adjustments/store">
                            <i class="nav-icon i-Add-File"></i>
                            <span class="item-name">{{$t('CreateAdjustment')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('adjustment_view')"
                    >
                        <router-link tag="a" class to="/app/adjustments/list">
                            <i class="nav-icon i-Files"></i>
                            <span class="item-name">{{$t('ListAdjustments')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="transfers"
                    :class="{ 'd-block': selectedParentMenu == 'transfers' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('transfer_add')"
                    >
                        <router-link tag="a" class to="/app/transfers/store">
                            <i class="nav-icon i-Add-File"></i>
                            <span class="item-name">{{$t('CreateTransfer')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('transfer_view')"
                    >
                        <router-link tag="a" class to="/app/transfers/list">
                            <i class="nav-icon i-Files"></i>
                            <span class="item-name">{{$t('ListTransfers')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="expenses"
                    :class="{ 'd-block': selectedParentMenu == 'expenses' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('expense_view') && currentUserPermissions.includes('expense_add')"
                    >
                        <router-link tag="a" class to="/app/expenses/store">
                            <i class="nav-icon i-Wallet"></i>
                            <span class="item-name">{{$t('Create_Expense')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('expense_view')"
                    >
                        <router-link tag="a" class to="/app/expenses/list">
                            <i class="nav-icon i-Money-2"></i>
                            <span class="item-name">{{$t('ListExpenses')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('financial_categories_admin')"
                    >
                        <router-link tag="a" class to="/app/expenses/category">
                            <i class="nav-icon i-Coin"></i>
                            <span class="item-name">{{$t('Expense_Category')}}</span>
                        </router-link>
                    </li>
                </ul>
                <ul
                    class="childNav d-none"
                    data-parent="takes"
                    :class="{ 'd-block': selectedParentMenu == 'takes' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('take_add')"
                    >
                        <router-link tag="a" class to="/app/takes/store">
                            <i class="nav-icon i-Coins-2"></i>
                            <span class="item-name">{{$t('Create_Take')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('take_view')"
                    >
                        <router-link tag="a" class to="/app/takes/list">
                            <i class="nav-icon i-Coins-3"></i>
                            <span class="item-name">{{$t('ListTakes')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('financial_categories_admin')"
                    >
                        <router-link tag="a" class to="/app/takes/categories">
                            <i class="nav-icon i-Coin"></i>
                            <span class="item-name">{{$t('Take_Categories')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="quotations"
                    :class="{ 'd-block': selectedParentMenu == 'quotations' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Quotations_add')"
                    >
                        <router-link tag="a" class to="/app/quotations/store">
                            <i class="nav-icon i-Tag"></i>
                            <span class="item-name">{{$t('AddQuote')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Quotations_view')"
                    >
                        <router-link tag="a" class to="/app/quotations/list">
                            <i class="nav-icon i-Tag-4"></i>
                            <span class="item-name">{{$t('ListQuotations')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="purchases"
                    :class="{ 'd-block': selectedParentMenu == 'purchases' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Purchases_add')"
                    >
                        <router-link tag="a" class to="/app/purchases/store">
                            <i class="nav-icon i-Add-Cart"></i>
                            <span class="item-name">{{$t('AddPurchase')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Purchases_view')"
                    >
                        <router-link tag="a" class to="/app/purchases/list">
                            <i class="nav-icon i-Cart-Quantity"></i>
                            <span class="item-name">{{$t('ListPurchases')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="sales"
                    :class="{ 'd-block': selectedParentMenu == 'sales' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Sales_add')"
                    >
                        <router-link tag="a" class to="/app/sales/store">
                            <i class="nav-icon i-Add-Bag"></i>
                            <span class="item-name">{{$t('AddSale')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Sales_view')"
                    >
                        <router-link tag="a" class to="/app/sales/list">
                            <i class="nav-icon i-Bag-Quantity"></i>
                            <span class="item-name">{{$t('ListSales')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && (currentUserPermissions.includes('Sales_view') || currentUserPermissions.includes('reservations_admin'))"
                    >
                        <router-link tag="a" class to="/app/sales/reservations">
                            <i class="nav-icon i-Tag"></i>
                            <span class="item-name">{{$t('new_ui_fdf32a6cda')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('reservation_deposits_admin')"
                    >
                        <router-link tag="a" class to="/app/sales/reservation-deposits">
                            <i class="nav-icon i-Cash-register2"></i>
                            <span class="item-name">{{$t('new_ui_faebe31a7d')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('employee_purchases_view')"
                    >
                        <router-link tag="a" class to="/app/sales/employee-purchases">
                            <i class="nav-icon i-Receipt-4"></i>
                            <span class="item-name">{{$t('new_ui_3211f70200')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="sale_return"
                    :class="{ 'd-block': selectedParentMenu == 'sale_return' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Sale_Returns_add')"
                    >
                        <router-link tag="a" class to="/app/sale_return/store">
                            <i class="nav-icon i-Add-File"></i>
                            <span class="item-name">{{$t('AddReturn')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Sale_Returns_view')"
                    >
                        <router-link tag="a" class to="/app/sale_return/list">
                            <i class="nav-icon i-Files"></i>
                            <span class="item-name">{{$t('ListReturns')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="purchase_return"
                    :class="{ 'd-block': selectedParentMenu == 'purchase_return' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Purchase_Returns_add')"
                    >
                        <router-link tag="a" class to="/app/purchase_return/store">
                            <i class="nav-icon i-Add-File"></i>
                            <span class="item-name">{{$t('AddReturn')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Purchase_Returns_view')"
                    >
                        <router-link tag="a" class to="/app/purchase_return/list">
                            <i class="nav-icon i-Files"></i>
                            <span class="item-name">{{$t('ListReturns')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="shipping"
                    :class="{ 'd-block': selectedParentMenu == 'shipping' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('turkey_shipments_admin')"
                    >
                        <router-link tag="a" class to="/app/shipping/turkey">
                            <i class="nav-icon i-Ship"></i>
                            <span class="item-name">{{$t('new_ui_dfac1e74d2')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('china_containers_admin')"
                    >
                        <router-link tag="a" class to="/app/shipping/china">
                            <i class="nav-icon i-Ship-2"></i>
                            <span class="item-name">{{$t('new_ui_b1664a7c4a')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('jordan_shipments_admin')"
                    >
                        <router-link tag="a" class to="/app/shipping/jordan">
                            <i class="nav-icon i-Map-Marker"></i>
                            <span class="item-name">{{$t('new_ui_bdd0aaf649')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="People"
                    :class="{ 'd-block': selectedParentMenu == 'People' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Customers_view')"
                    >
                        <router-link tag="a" class to="/app/People/Customers">
                            <i class="nav-icon i-Business-ManWoman"></i>
                            <span class="item-name">{{$t('Customers')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Customers_view')"
                    >
                        <router-link tag="a" class to="/app/People/CustomerPoints">
                            <i class="nav-icon i-Coins"></i>
                            <span class="item-name">{{$t('new_ui_21b46116fd')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('reservation_deposits_admin')"
                    >
                        <router-link tag="a" class to="/app/sales/reservation-deposits">
                            <i class="nav-icon i-Cash-register2"></i>
                            <span class="item-name">{{$t('new_ui_faebe31a7d')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Suppliers_view')"
                    >
                        <router-link tag="a" class to="/app/People/Suppliers">
                            <i class="nav-icon i-Network"></i>
                            <span class="item-name">{{$t('Suppliers')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('users_view')"
                    >
                        <router-link tag="a" class to="/app/People/Users">
                            <i class="nav-icon i-ID-3"></i>
                            <span class="item-name">{{$t('Users')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('users_view')"
                    >
                        <router-link tag="a" class to="/app/People/OnlineEmployees">
                            <i class="nav-icon i-Headset"></i>
                            <span class="item-name">{{$t('new_ui_23745a9133')}}</span>
                        </router-link>
                    </li>
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="settings"
                    :class="{ 'd-block': selectedParentMenu == 'settings' }"
                >
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('setting_system')"
                    >
                        <router-link tag="a" class to="/app/settings/System_settings">
                            <i class="nav-icon i-Data-Settings"></i>
                            <span class="item-name">{{$t('SystemSettings')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('permissions_view')"
                    >
                        <router-link tag="a" class to="/app/settings/permissions">
                            <i class="nav-icon i-Key-2"></i>
                            <span class="item-name">{{$t('GroupPermissions')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('warehouse')"
                    >
                        <router-link tag="a" class to="/app/settings/Warehouses">
                            <i class="nav-icon i-Warehouse"></i>
                            <span class="item-name">{{$t('Warehouses')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('category')"
                    >
                        <router-link tag="a" class to="/app/settings/Categories">
                            <i class="nav-icon i-Folder-Archive"></i>
                            <span class="item-name">{{$t('Categories')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('category')"
                    >
                        <router-link tag="a" class to="/app/settings/SubCategories">
                            <i class="nav-icon i-Folder-Organizing"></i>
                            <span class="item-name">{{$t('SubCategories')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('category')"
                    >
                        <router-link tag="a" class to="/app/settings/SubSubCategories">
                            <i class="nav-icon i-Box-withFolders"></i>
                            <span class="item-name">{{$t('SubSubCategories')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('brand')"
                    >
                        <router-link tag="a" class to="/app/settings/Brands">
                            <i class="nav-icon i-Pantone"></i>
                            <span class="item-name">{{$t('Brand')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('currency')"
                    >
                        <router-link tag="a" class to="/app/settings/Currencies">
                            <i class="nav-icon i-Dollar-Sign"></i>
                            <span class="item-name">{{$t('Currencies')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('unit')"
                    >
                        <router-link tag="a" class to="/app/settings/Units">
                            <i class="nav-icon i-Scale"></i>
                            <span class="item-name">{{$t('Units')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('backup')"
                    >
                        <router-link tag="a" class to="/app/settings/Backup">
                            <i class="nav-icon i-Data-Backup"></i>
                            <span class="item-name">{{$t('Backup')}}</span>
                        </router-link>
                    </li>

                    <!-- <li
                     class="nav-item"
                     v-if="currentUserPermissions && currentUserPermissions.includes('setting_system')"
                   >
                     <router-link tag="a" class to="/app/settings/updates">
                       <i class="nav-icon i-Data-Upload"></i>
                       <span class="item-name">{{$t('Updates')}}</span>
                     </router-link>
                   </li> -->
                </ul>

                <ul
                    class="childNav d-none"
                    data-parent="reports"
                    :class="{ 'd-block': selectedParentMenu == 'reports' }"
                >
                    <li
                        v-if="currentUserPermissions &&
             (currentUserPermissions.includes('Reports_payments_Purchases')
           || currentUserPermissions.includes('Reports_payments_Sales')
           || currentUserPermissions.includes('Reports_payments_Sale_Returns')
           || currentUserPermissions.includes('Reports_payments_purchase_Return'))"
                        @click.prevent="toggleSidebarDropdwon($event)"
                        class="nav-item dropdown-sidemenu"
                    >
                        <a href="#">
                            <i class="nav-icon i-Credit-Card"></i>
                            <span class="item-name">{{$t('Payments')}}</span>
                            <i class="dd-arrow i-Arrow-Down"></i>
                        </a>
                        <ul class="submenu">
                            <li
                                v-if="currentUserPermissions && currentUserPermissions.includes('Reports_payments_Purchases')"
                            >
                                <router-link tag="a" class to="/app/reports/payments_purchase">
                                    <i class="nav-icon i-ID-Card"></i>
                                    <span class="item-name">{{$t('Purchases')}}</span>
                                </router-link>
                            </li>
                            <li
                                v-if="currentUserPermissions && currentUserPermissions.includes('Reports_payments_Sales')"
                            >
                                <router-link tag="a" class to="/app/reports/payments_sale">
                                    <i class="nav-icon i-ID-Card"></i>
                                    <span class="item-name">{{$t('Sales')}}</span>
                                </router-link>
                            </li>
                            <li
                                v-if="currentUserPermissions && currentUserPermissions.includes('Reports_payments_Sale_Returns')"
                            >
                                <router-link tag="a" class to="/app/reports/payments_sales_returns">
                                    <i class="nav-icon i-ID-Card"></i>
                                    <span class="item-name">{{$t('SalesReturn')}}</span>
                                </router-link>
                            </li>
                            <li
                                v-if="currentUserPermissions && currentUserPermissions.includes('Reports_payments_purchase_Return')"
                            >
                                <router-link tag="a" class to="/app/reports/payments_purchases_returns">
                                    <i class="nav-icon i-ID-Card"></i>
                                    <span class="item-name">{{$t('PurchasesReturn')}}</span>
                                </router-link>
                            </li>
                        </ul>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_profit')"
                    >
                        <router-link tag="a" class to="/app/reports/profit_and_loss">
                            <i class="nav-icon i-Safe-Box"></i>
                            <span class="item-name">{{$t('ProfitandLoss')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_quantity_alerts')"
                    >
                        <router-link tag="a" class to="/app/reports/quantity_alerts">
                            <i class="nav-icon i-Alarm"></i>
                            <span class="item-name">{{$t('ProductQuantityAlerts')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Warehouse_report')"
                    >
                        <router-link tag="a" class to="/app/reports/warehouse_report">
                            <i class="nav-icon i-Pie-Chart3"></i>
                            <span class="item-name">{{$t('Warehouse_report')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Item_report')"
                    >
                        <router-link tag="a" class to="/app/reports/item_report">
                            <i class="nav-icon i-Pie-Chart"></i>
                            <span class="item-name">{{$t('Item_report')}}</span>
                        </router-link>
                    </li>

                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_profit')"
                    >
                        <router-link tag="a" class to="/app/reports/income_list_report">
                            <i class="nav-icon i-Line-Chart"></i>
                            <span class="item-name">{{$t('income_list_report')}}</span>
                        </router-link>
                    </li>

                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_sales')"
                    >
                        <router-link tag="a" class to="/app/reports/sales_report">
                            <i class="nav-icon i-Line-Chart2"></i>
                            <span class="item-name">{{$t('SalesReport')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_sales')"
                    >
                        <router-link tag="a" class to="/app/reports/cashiers_report">
                            <i class="nav-icon i-Business-Mens"></i>
                            <span class="item-name">{{$t('new_ui_2d2a979820')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_online')"
                    >
                        <router-link tag="a" class to="/app/reports/online_cashiers_report">
                            <i class="nav-icon i-Business-Mens"></i>
                            <span class="item-name">{{$t('new_ui_bfd60920ba')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_purchase')"
                    >
                        <router-link tag="a" class to="/app/reports/purchase_report">
                            <i class="nav-icon i-Bar-Chart5"></i>
                            <span class="item-name">{{$t('PurchasesReport')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('employee_purchases_report')"
                    >
                        <router-link tag="a" class to="/app/reports/employee-purchases">
                            <i class="nav-icon i-Bar-Chart-2"></i>
                            <span class="item-name">{{$t('new_ui_8f9ce187e3')}}</span>
                        </router-link>
                    </li>

                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_customers')"
                    >
                        <router-link tag="a" class to="/app/reports/customers_report">
                            <i class="nav-icon i-Bar-Chart"></i>
                            <span class="item-name">{{$t('CustomersReport')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_customers')"
                    >
                        <router-link tag="a" class to="/app/reports/customer_exchanges">
                            <i class="nav-icon i-Repeat-3"></i>
                            <span class="item-name">{{$t('new_ui_ae2e28a021')}}</span>
                        </router-link>
                    </li>
                    <li
                        class="nav-item"
                        v-if="currentUserPermissions && currentUserPermissions.includes('Reports_suppliers')"
                    >
                        <router-link tag="a" class to="/app/reports/providers_report">
                            <i class="nav-icon i-Pie-Chart"></i>
                            <span class="item-name">{{$t('SuppliersReport')}}</span>
                        </router-link>
                    </li>
                </ul>
            </div>
        </vue-perfect-scrollbar>
        <div
            @click="removeOverlay()"
            class="sidebar-overlay"
            :class="{ open: getSideBarToggleProperties.isSecondarySideNavOpen }"
        ></div>
    </div>
    <!--=============== Left side End ================-->
</template>

<script>
    import Topnav from "./TopNav";
    import {isMobile} from "mobile-device-detect";

    import {mapGetters, mapActions} from "vuex";

    export default {
        components: {
            Topnav
        },

        data() {
            return {
                isDisplay: true,
                isMenuOver: false,
                isStyle: true,
                selectedParentMenu: "",
                isMobile
            };
        },
        mounted() {
            this.toggleSelectedParentMenu();
            window.addEventListener("resize", this.handleWindowResize);
            document.addEventListener("click", this.returnSelectedParentMenu);
            this.handleWindowResize();
        },

        beforeDestroy() {
            document.removeEventListener("click", this.returnSelectedParentMenu);
            window.removeEventListener("resize", this.handleWindowResize);
        },

        computed: {
            ...mapGetters(["getSideBarToggleProperties", "currentUserPermissions", "currentUser"]),
            canManageCashierDiscrepancies() {
                const permissions = this.currentUserPermissions || [];
                return permissions.includes("cashier_discrepancies_admin");
            },
            canManageEmployeeWages() {
                const permissions = this.currentUserPermissions || [];
                return permissions.includes("employee_wages_admin");
            }
        },

        methods: {
            ...mapActions([
                "changeSecondarySidebarProperties",
                "changeSecondarySidebarPropertiesViaMenuItem",
                "changeSecondarySidebarPropertiesViaOverlay",
                "changeSidebarProperties"
            ]),

            handleWindowResize() {
                if (window.innerWidth <= 1200) {
                    if (this.getSideBarToggleProperties.isSideNavOpen) {
                        this.changeSidebarProperties();
                    }
                    if (this.getSideBarToggleProperties.isSecondarySideNavOpen) {
                        this.changeSecondarySidebarProperties();
                    }
                } else {
                    if (!this.getSideBarToggleProperties.isSideNavOpen) {
                        this.changeSidebarProperties();
                    }
                }
            },
            toggleSelectedParentMenu() {
                const currentParentUrl = this.$route.path
                    .split("/")
                    .filter(x => x !== "")[1];
                if (currentParentUrl !== undefined || currentParentUrl !== null) {
                    this.selectedParentMenu = currentParentUrl.toLowerCase();
                } else {
                    this.selectedParentMenu = "dashboard";
                }
            },
            toggleSubMenu(e) {
                let hasSubmenu = e.target.dataset.submenu;
                let parent = e.target.dataset.item;

                if (hasSubmenu) {
                    this.selectedParentMenu = parent;

                    this.changeSecondarySidebarPropertiesViaMenuItem(true);
                } else {
                    this.selectedParentMenu = parent;
                    this.changeSecondarySidebarPropertiesViaMenuItem(false);
                }
            },

            removeOverlay() {
                this.changeSecondarySidebarPropertiesViaOverlay();
                if (window.innerWidth <= 1200) {
                    this.changeSidebarProperties();
                }
                this.toggleSelectedParentMenu();
            },
            returnSelectedParentMenu() {
                if (!this.isMenuOver) {
                    this.toggleSelectedParentMenu();
                }
            },

            toggleSidebarDropdwon(event) {
                let dropdownMenus = this.$el.querySelectorAll(".dropdown-sidemenu.open");

                event.currentTarget.classList.toggle("open");

                dropdownMenus.forEach(dropdown => {
                    dropdown.classList.remove("open");
                });
            }
        }
    };
</script>

<style lang="" scoped>
</style>
