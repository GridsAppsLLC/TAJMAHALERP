<template>
  <div class="main-content">
    <breadcumb :page="$t('new_ui_23745a9133')" :folder="$t('People')" />
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <div v-else>
      <b-card class="mb-3">
        <b-row align-v="end">
          <b-col md="8" sm="12">
            <b-form-group :label="$t('new_ui_35fc300ccd')">
              <b-form-input
                v-model="online_employee.display_name"
                :placeholder="$t('new_ui_9f24cce7e7')"
              ></b-form-input>
            </b-form-group>
          </b-col>
          <b-col md="2" sm="12">
            <b-button
              @click="Create_Online_Employee()"
              variant="primary"
              size="sm"
              block
              :disabled="SubmitProcessing"
              v-if="currentUserPermissions && currentUserPermissions.includes('users_add')"
            >
              <i class="i-Add"></i>
              {{$t('Add')}}
            </b-button>
          </b-col>
        </b-row>
      </b-card>

      <vue-good-table
        :rtl="false"
        :columns="columns"
        :rows="online_employees"
        :search-options="{
          enabled: true,
          placeholder: $t('Search_this_table'),
        }"
        :pagination-options="{
          enabled: true,
          mode: 'records',
          nextLabel: 'next',
          prevLabel: 'prev',
        }"
        styleClass="table-hover tableOne vgt-table"
      >
        <template slot="table-row" slot-scope="props">
          <span v-if="props.column.field == 'actions'">
            <a
              @click="Remove_Online_Employee(props.row.id)"
              v-if="currentUserPermissions && currentUserPermissions.includes('users_delete')"
              title="Delete"
              v-b-tooltip.hover
            >
              <i class="i-Close-Window text-25 text-danger"></i>
            </a>
          </span>
        </template>
      </vue-good-table>
    </div>
  </div>
</template>

<script>
import { mapGetters } from "vuex";
import NProgress from "nprogress";

export default {
  metaInfo: {
    title: "Online Employees"
  },
  data() {
    return {
      isLoading: true,
      SubmitProcessing: false,
      online_employees: [],
      online_employee: {
        display_name: ""
      }
    };
  },

  computed: {
    ...mapGetters(["currentUserPermissions"]),
    columns() {
      return [
        {
          label: this.$t('new_ui_2427fda86c'),
          field: "display_name",
          tdClass: "text-left",
          thClass: "text-left"
        },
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
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },

    Get_Online_Employees() {
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get("users/online-employees")
        .then(response => {
          this.online_employees = response.data.online_employees;
          NProgress.done();
          this.isLoading = false;
        })
        .catch(() => {
          NProgress.done();
          this.isLoading = false;
        });
    },

    Create_Online_Employee() {
      if (!this.online_employee.display_name) {
        this.makeToast("warning", this.$t('new_ui_dc8607aabf'), this.$t("Warning"));
        return;
      }

      this.SubmitProcessing = true;
      axios
        .post("users/online-employees", this.online_employee)
        .then(() => {
          this.SubmitProcessing = false;
          this.online_employee = { display_name: "" };
          this.Get_Online_Employees();
          this.makeToast("success", this.$t('new_ui_8a70d92b73'), this.$t("Success"));
        })
        .catch(() => {
          this.SubmitProcessing = false;
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    Remove_Online_Employee(id) {
      this.$swal({
        title: this.$t("Delete.Title"),
        text: this.$t('new_ui_661548910c'),
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: this.$t("Delete.cancelButtonText"),
        confirmButtonText: this.$t("Delete.confirmButtonText")
      }).then(result => {
        if (result.value) {
          axios.delete("users/online-employees/" + id).then(() => {
            this.Get_Online_Employees();
            this.$swal(this.$t("Delete.Deleted"), this.$t('new_ui_e2cd19ff34'), "success");
          });
        }
      });
    }
  },

  created() {
    this.Get_Online_Employees();
  }
};
</script>
