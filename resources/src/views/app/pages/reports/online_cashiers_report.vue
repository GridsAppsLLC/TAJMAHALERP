<template>
  <div class="main-content">
    <breadcumb :page="$t('new_ui_bfd60920ba')" :folder="$t('Reports')" />

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <b-card class="wrapper" v-if="!isLoading">
      <vue-good-table
        mode="remote"
        :columns="columns"
        :rtl="false"
        :totalRows="totalRows"
        :rows="cashiers"
        @on-page-change="onPageChange"
        @on-per-page-change="onPerPageChange"
        @on-sort-change="onSortChange"
        @on-search="onSearch"
        :search-options="{ placeholder: $t('Search_this_table'), enabled: true }"
        :pagination-options="{ enabled: true, mode: 'records', nextLabel: 'next', prevLabel: 'prev' }"
        :styleClass="'order-table vgt-table'"
      >
        <div slot="table-actions" class="mt-2 mb-3">
          <b-button variant="outline-info ripple m-1" size="sm" v-b-toggle.sidebar-right>
            <i class="i-Filter-2"></i>
            {{ $t("Filter") }}
          </b-button>
        </div>
      </vue-good-table>
    </b-card>

    <b-sidebar id="sidebar-right" :title="$t('Filter')" bg-variant="white" right shadow>
      <div class="px-3 py-2">
        <b-row>
          <b-col md="12">
            <b-form-group :label="$t('date_from')">
              <b-form-input type="datetime-local" v-model="Filter_date_from"></b-form-input>
            </b-form-group>
          </b-col>
          <b-col md="12">
            <b-form-group :label="$t('date_to')">
              <b-form-input type="datetime-local" v-model="Filter_date_to"></b-form-input>
            </b-form-group>
          </b-col>
          <b-col md="6" sm="12">
            <b-button @click="Get_Online_Cashiers(serverParams.page)" variant="primary ripple m-1" size="sm" block>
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
import { mapGetters } from "vuex";

export default {
  metaInfo: {
    title: "Online Report"
  },

  data() {
    return {
      isLoading: true,
      serverParams: {
        sort: {
          field: "cashier_name",
          type: "asc"
        },
        page: 1,
        perPage: 10
      },
      limit: "10",
      search: "",
      totalRows: "",
      Filter_date_from: "",
      Filter_date_to: "",
      cashiers: []
    };
  },

  computed: {
    ...mapGetters(["currentUser"]),
    columns() {
      return [
        { label: this.$t('new_ui_5293df9eb8'), field: "cashier_name", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_794f68a247'), field: "username", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_5197d024ba'), field: "sales_count", type: "decimal", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_dac8c7a168'), field: "sales_total", type: "decimal", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_e0cb8c698c'), field: "returns_count", type: "decimal", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_14cf68bab6'), field: "returns_total", type: "decimal", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_3b9c230646'), field: "discounts_total", type: "decimal", tdClass: "text-left", thClass: "text-left" },
        { label: this.$t('new_ui_5a6216669d'), field: "net_total", type: "decimal", tdClass: "text-left", thClass: "text-left" }
      ];
    }
  },

  methods: {
    updateParams(newProps) {
      this.serverParams = Object.assign({}, this.serverParams, newProps);
    },
    onPageChange({ currentPage }) {
      if (this.serverParams.page !== currentPage) {
        this.updateParams({ page: currentPage });
        this.Get_Online_Cashiers(currentPage);
      }
    },
    onPerPageChange({ currentPerPage }) {
      if (this.limit !== currentPerPage) {
        this.limit = currentPerPage;
        this.updateParams({ page: 1, perPage: currentPerPage });
        this.Get_Online_Cashiers(1);
      }
    },
    onSortChange(params) {
      this.updateParams({
        sort: {
          type: params[0].type,
          field: params[0].field
        }
      });
      this.Get_Online_Cashiers(this.serverParams.page);
    },
    onSearch(value) {
      this.search = value.searchTerm;
      this.Get_Online_Cashiers(this.serverParams.page);
    },
    Reset_Filter() {
      this.search = "";
      this.Filter_date_from = "";
      this.Filter_date_to = "";
      this.Get_Online_Cashiers(this.serverParams.page);
    },
    Get_Online_Cashiers(page) {
      NProgress.start();
      NProgress.set(0.1);

      const params = new URLSearchParams({
        page: page,
        date_from: this.Filter_date_from,
        date_to: this.Filter_date_to,
        SortField: this.serverParams.sort.field,
        SortType: this.serverParams.sort.type,
        search: this.search,
        limit: this.limit
      });

      axios
        .get("report/OnlineCashiers?" + params.toString())
        .then(response => {
          this.cashiers = response.data.cashiers;
          this.totalRows = response.data.totalRows;
          NProgress.done();
          this.isLoading = false;
        })
        .catch(() => {
          NProgress.done();
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
    }
  },

  created() {
    this.Get_Online_Cashiers(1);
  }
};
</script>
