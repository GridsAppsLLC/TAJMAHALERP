<template>
    <div class="main-content">
        <breadcumb :page="$t('ItemsReport')" :folder="$t('Reports')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <b-card class="wrapper" v-if="!isLoading">
            <div v-show="showTopScrollbar" :class="{'d-flex': showTopScrollbar}" class="align-items-center mb-2" dir="ltr">
                <b-button type="button" size="sm" variant="outline-secondary" class="mr-1" :aria-label="horizontalScrollLabel('left')" @click="scrollTableBy(-1)">←</b-button>
                <div ref="topScrollbar" role="region" tabindex="0"
                     :aria-label="$t('new_ui_865491a2c5')" @scroll="syncTableFromTop"
                     style="flex:1;min-width:0;overflow-x:auto;overflow-y:hidden;min-height:12px">
                    <div :style="{width: tableScrollWidth + 'px', height: '1px'}"></div>
                </div>
                <b-button type="button" size="sm" variant="outline-secondary" class="ml-1" :aria-label="horizontalScrollLabel('right')" @click="scrollTableBy(1)">→</b-button>
            </div>
            <div ref="horizontalTable">
            <vue-good-table
                mode="remote"
                :rtl="false"
                :columns="columns"
                :totalRows="totalRows"
                :rows="items"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
                :search-options="{
        placeholder: $t('Search_this_table'),
        enabled: true,
      }"
                :pagination-options="{
        enabled: true,
        mode: 'records',
        nextLabel: 'next',
        prevLabel: 'prev',
      }"
                :styleClass="'order-table vgt-table'"
            >
                <div slot="table-actions" class="mt-2 mb-3">
                    <b-button variant="outline-info ripple m-1" size="sm" v-b-toggle.sidebar-right>
                        <i class="i-Filter-2"></i>
                        {{ $t("Filter") }}
                    </b-button>
                    <b-button @click="Item_PDF()" size="sm" variant="outline-success ripple m-1">
                        <i class="i-File-Copy"></i> PDF
                    </b-button>
                    <b-button @click="Item_Excel()" size="sm" variant="outline-danger ripple m-1">
                        <i class="i-File-Excel"></i> EXCEL
                    </b-button>
                    <b-button @click="Sort_Out_Qty_Desc()" size="sm" variant="outline-primary ripple m-1">
                        {{ $t("out_qty") }} ↓
                    </b-button>
                </div>


                <template slot="table-row" slot-scope="props">
                      <span v-if="props.column.field == 'actions'">
                        <router-link
                            v-b-tooltip.hover
                            title="View"
                            :to="{ name:'detail_product', params: { id: props.row.id} }"
                        >
                          <i class="i-Eye text-25 text-info"></i>
                        </router-link>

                      </span>
                </template>

            </vue-good-table>
            </div>
        </b-card>

        <!-- Sidebar Filter -->
        <b-sidebar id="sidebar-right" :title="$t('Filter')" bg-variant="white" right shadow>
            <div class="px-3 py-2">
                <b-row>
                    <!-- date  -->
                    <b-col md="12">
                        <b-form-group :label="$t('date_from')">
                            <b-form-input type="datetime-local" v-model="Filter_date_from"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <!-- date  -->
                    <b-col md="12">
                        <b-form-group :label="$t('date_to')">
                            <b-form-input type="datetime-local" v-model="Filter_date_to"></b-form-input>
                        </b-form-group>
                    </b-col>
                    <!-- Name -->
                    <b-col md="12">
                        <b-form-group :label="$t('name')">
                            <b-form-input label="name" :placeholder="$t('name')" v-model="Filter_Name"></b-form-input>
                        </b-form-group>
                    </b-col>


                    <b-col md="6" sm="12">
                        <b-button
                            @click="Get_Items(serverParams.page)"
                            variant="primary ripple m-1"
                            size="sm"
                            block
                        >
                            <i class="i-Filter-2"></i>
                            {{ $t("Filter") }}
                        </b-button>
                    </b-col>
                    <b-col md="6" sm="12">
                        <b-button @click="Reset_Filter()" variant="danger ripple m-1" size="sm" block>
                            <i class="i-Power-2"></i>
                            {{ $t("Reset") }}
                        </b-button>
                    </b-col>
                </b-row>
            </div>
        </b-sidebar>
    </div>
</template>

<script>
import NProgress from "nprogress";
import horizontalTableScroll from "../shared/horizontalTableScroll";
import jsPDF from "jspdf";
import "jspdf-autotable";

export default {
    mixins: [horizontalTableScroll],
    metaInfo: {
        title: "Report Items"
    },

    data() {
        return {
            isLoading: true,
            serverParams: {
                sort: {
                    field: "id",
                    type: "desc"
                },
                page: 1,
                perPage: 10
            },
            limit: "10",
            search: "",
            totalRows: "",
            Filter_Name: "",
            Filter_date_from: "",
            Filter_date_to: "",

            items: []
        };
    },

    computed: {
        columns() {
            return [
                {
                    label: this.$t("name"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: this.$t("code"),
                    field: "code",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: this.$t("in_qty"),
                    field: "in_qty",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: "خارج online",
                    field: "out_qty_online",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: "خارج offline",
                    field: "out_qty_offline",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: "خارج",
                    field: "out_qty",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: this.$t("old_qty"),
                    field: "old_qty",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                {
                    label: this.$t("end_qty"),
                    field: "end_qty",
                    tdClass: "text-left",
                    thClass: "text-left"
                },
                // {
                //     label: this.$t("current_qty"),
                //     field: "current_qty",
                //     tdClass: "text-left",
                //     thClass: "text-left"
                // },
                {
                    label: this.$t("Action"),
                    field: "actions",
                    html: true,
                    tdClass: "text-right",
                    thClass: "text-right",
                    sortable: false
                }
            ];
        }
    },

    methods: {
        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({currentPage}) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({page: currentPage});
                this.Get_Items(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({currentPerPage}) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({page: 1, perPage: currentPerPage});
                this.Get_Items(1);
            }
        },

        //---- Event on Sort Change
        onSortChange(params) {
            let field = params[0].field;


            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: field
                },
                page: 1
            });
            this.Get_Items(1);
        },

        Sort_Out_Qty_Desc() {
            this.updateParams({
                sort: {
                    type: "desc",
                    field: "out_qty"
                },
                page: 1
            });
            this.Get_Items(1);
        },

        //---- Event on Search

        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_Items(this.serverParams.page);
        },

        //------ Reset Filter
        Reset_Filter() {
            this.search = "";
            this.Filter_Name = "";
            this.Filter_date_from = "";
            this.Filter_date_to = "";
            this.Get_Items(this.serverParams.page);
        },

        //---------------------- Items PDF -------------------------------\\
        Item_PDF() {
            var self = this;

            let pdf = new jsPDF("p", "pt");
            let columns = [
                {title: this.$t("code"), dataKey: "code"},
                {title: this.$t("name"), dataKey: "name"},
                {title: this.$t("old_qty"), dataKey: "old_qty"},
                {title: this.$t("in_qty"), dataKey: "in_qty"},
                {title: "خارج online", dataKey: "out_qty_online"},
                {title: "خارج offline", dataKey: "out_qty_offline"},
                {title: "خارج", dataKey: "out_qty"},
                {title: this.$t("end_qty"), dataKey: "end_qty"},
                {title: this.$t("current_qty"), dataKey: "current_qty"}
            ];
            pdf.autoTable(columns, self.items);
            pdf.text("Item report", 40, 25);
            pdf.save("Item_report.pdf");
        },

        //----------------------- Items Excel -------------------------------\\
        Item_Excel() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get("items/export/Excel", {
                    responseType: "blob", // important
                    headers: {
                        "Content-Type": "application/json"
                    }
                })
                .then(response => {
                    const url = window.URL.createObjectURL(new Blob([response.data]));
                    const link = document.createElement("a");
                    link.href = url;
                    link.setAttribute("download", "List_Items.xlsx");
                    document.body.appendChild(link);
                    link.click();
                    // Complete the animation of the  progress bar.
                    NProgress.done();
                })
                .catch(() => {
                    // Complete the animation of the  progress bar.
                    NProgress.done();
                });
        },


        //------------------------------------------------ Get Report Purchases -------------------------------\\
        Get_Items(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    "/report/Items?page=" +
                    page +
                    "&name=" +
                    this.Filter_Name +
                    "&date_from=" +
                    this.Filter_date_from +
                    "&date_to=" +
                    this.Filter_date_to +
                    "&SortField=" +
                    this.serverParams.sort.field +
                    "&SortType=" +
                    this.serverParams.sort.type +
                    "&search=" +
                    this.search +
                    "&limit=" +
                    this.limit
                )
                .then(response => {
                    this.items = response.data.items;
                    this.totalRows = response.data.totalRows;

                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.isLoading = false;
                })
                .catch(response => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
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
        }
    },

    //-----------------------------Created function-------------------
    created: function () {
        this.Get_Items(1);
    }
};
</script>
