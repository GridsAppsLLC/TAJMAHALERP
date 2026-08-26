<template>
    <div class="main-content">
        <breadcumb :page="$t('SubSubCategories')" :folder="$t('Settings')"/>

        <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
        <b-card class="wrapper" v-if="!isLoading">
            <vue-good-table
                mode="remote"
                :rtl="false"
                :columns="columns"
                :totalRows="totalRows"
                :rows="sub_sub_categories"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
                :search-options="{
        enabled: true,
        placeholder: $t('Search_this_table'),
      }"
                :select-options="{
          enabled: true ,
          clearSelectionText: '',
        }"
                @on-selected-rows-change="selectionChanged"
                :pagination-options="{
        enabled: true,
        mode: 'records',
        nextLabel: 'next',
        prevLabel: 'prev',
      }"
                styleClass="table-hover tableOne vgt-table"
            >
                <div slot="selected-row-actions">
                    <button class="btn btn-danger btn-sm" @click="delete_by_selected()">{{$t('Del')}}</button>
                </div>
                <div slot="table-actions" class="mt-2 mb-3">
                    <b-button
                        @click="New_sub_sub_category()"
                        class="btn-rounded"
                        variant="btn btn-primary btn-icon m-1"
                    >
                        <i class="i-Add"></i>
                        {{$t('Add')}}
                    </b-button>
                </div>

                <template slot="table-row" slot-scope="props">
          <span v-if="props.column.field == 'actions'">
            <a @click="Edit_sub_sub_category(props.row)" title="Edit" v-b-tooltip.hover>
              <i class="i-Edit text-25 text-success"></i>
            </a>
            <a title="Delete" v-b-tooltip.hover @click="Remove_Sub_Sub_Category(props.row.id)">
              <i class="i-Close-Window text-25 text-danger"></i>
            </a>
          </span>
                </template>
            </vue-good-table>
        </b-card>

        <validation-observer ref="Create_Sub_Sub_Category">
            <b-modal hide-footer size="md" id="New_Sub_Sub_Category" :title="editmode?$t('Edit'):$t('Add')">
                <b-form @submit.prevent="Submit_Sub_Sub_Category">
                    <b-row>
                        <!-- Code sub_sub_category -->
                        <b-col md="12">
                            <validation-provider
                                name="Code sub_sub_category"
                                :rules="{ required: true}"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('CodeSubSubcategorie')">
                                    <b-form-input
                                        :placeholder="$t('Enter_Code_sub_sub_category')"
                                        :state="getValidationState(validationContext)"
                                        aria-describedby="Code-feedback"
                                        label="Code"
                                        v-model="sub_sub_category.code"
                                    ></b-form-input>
                                    <b-form-invalid-feedback id="Code-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Name sub_sub_category -->
                        <b-col md="12">
                            <validation-provider
                                name="Name sub_sub_category"
                                :rules="{ required: true}"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('NameSubSubcategorie')">
                                    <b-form-input
                                        :placeholder="$t('Enter_name_sub_sub_category')"
                                        :state="getValidationState(validationContext)"
                                        aria-describedby="Name-feedback"
                                        label="Name"
                                        v-model="sub_sub_category.name"
                                    ></b-form-input>
                                    <b-form-invalid-feedback id="Name-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- SubCategory -->
                        <b-col md="12" class="mb-2">
                            <b-form-group :label="$t('SubCategorie')">
                                <v-select
                                    :reduce="label => label.value"
                                    :placeholder="$t('Choose_SubSubCategory')"
                                    v-model="sub_sub_category.sub_category_id"
                                    :options="sub_categories.map(sub_categories => ({label: sub_categories.name, value:
                                            sub_categories.id}))"
                                />

                            </b-form-group>
                        </b-col>


                        <b-col md="12" class="mt-3">
                            <b-button variant="primary" type="submit"  :disabled="SubmitProcessing">{{$t('submit')}}</b-button>
                            <div v-once class="typo__p" v-if="SubmitProcessing">
                                <div class="spinner sm spinner-primary mt-3"></div>
                            </div>
                        </b-col>

                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>
    </div>
</template>


<script>
    import NProgress from "nprogress";

    export default {
        metaInfo: {
            title: "Sub_Sub_Category"
        },
        data() {
            return {
                isLoading: true,
                SubmitProcessing:false,
                serverParams: {
                    columnFilters: {},
                    sort: {
                        field: "id",
                        type: "desc"
                    },
                    page: 1,
                    perPage: 10
                },
                categories: [],
                selectedIds: [],
                totalRows: "",
                search: "",
                limit: "10",
                sub_categories: [],
                sub_sub_categories: [],
                editmode: false,

                sub_sub_category: {
                    id: "",
                    name: "",
                    code: "",
                    sub_category_id: "",
                }
            };
        },
        computed: {
            columns() {
                return [
                    {
                        label: this.$t("CodeSubSubcategorie"),
                        field: "code",
                        tdClass: "text-left",
                        thClass: "text-left"
                    },
                    {
                        label: this.$t("NameSubSubcategorie"),
                        field: "name",
                        tdClass: "text-left",
                        thClass: "text-left"
                    },
                    {
                        label: this.$t("SubCategorie"),
                        field: this.fieldSubCategory,
                        sortable: false,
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
            fieldSubCategory(row) {
                return row.sub_category.name;
            },


            //---- update Params Table
            updateParams(newProps) {
                this.serverParams = Object.assign({}, this.serverParams, newProps);
            },

            //---- Event Page Change
            onPageChange({ currentPage }) {
                if (this.serverParams.page !== currentPage) {
                    this.updateParams({ page: currentPage });
                    this.Get_Sub_Sub_Categories(currentPage);
                }
            },

            //---- Event Per Page Change
            onPerPageChange({ currentPerPage }) {
                if (this.limit !== currentPerPage) {
                    this.limit = currentPerPage;
                    this.updateParams({ page: 1, perPage: currentPerPage });
                    this.Get_Sub_Sub_Categories(1);
                }
            },

            //---- Event Select Rows
            selectionChanged({ selectedRows }) {
                this.selectedIds = [];
                selectedRows.forEach((row, index) => {
                    this.selectedIds.push(row.id);
                });
            },

            //---- Event on Sort Change
            onSortChange(params) {
                this.updateParams({
                    sort: {
                        type: params[0].type,
                        field: params[0].field
                    }
                });
                this.Get_Sub_Sub_Categories(this.serverParams.page);
            },

            //---- Event on Search

            onSearch(value) {
                this.search = value.searchTerm;
                this.Get_Sub_Sub_Categories(this.serverParams.page);
            },

            //---- Validation State Form

            getValidationState({ dirty, validated, valid = null }) {
                return dirty || validated ? valid : null;
            },

            //------------- Submit Validation Create & Edit Sub_Sub_Category
            Submit_Sub_Sub_Category() {
                this.$refs.Create_Sub_Sub_Category.validate().then(success => {
                    if (!success) {
                        this.makeToast(
                            "danger",
                            this.$t("Please_fill_the_form_correctly"),
                            this.$t("Failed")
                        );
                    } else {
                        if (!this.editmode) {
                            this.Create_Sub_Sub_Category();
                        } else {
                            this.Update_Sub_Sub_Category();
                        }
                    }
                });
            },

            //------ Toast
            makeToast(variant, msg, title) {
                this.$root.$bvToast.toast(msg, {
                    title: title,
                    variant: variant,
                    solid: true
                });
            },

            //------------------------------ Modal  (create sub_sub_category) -------------------------------\\
            New_sub_sub_category() {
                this.reset_Form();
                this.editmode = false;
                this.$bvModal.show("New_Sub_Sub_Category");
            },

            //------------------------------ Modal (Update sub_sub_category) -------------------------------\\
            Edit_sub_sub_category(sub_sub_category) {
                this.Get_Sub_Sub_Categories(this.serverParams.page);
                this.reset_Form();
                this.sub_sub_category = sub_sub_category;
                this.editmode = true;
                this.$bvModal.show("New_Sub_Sub_Category");
            },

            //--------------------------Get ALL Categories & Sub sub_sub_category ---------------------------\\

            Get_Sub_Sub_Categories(page) {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                axios
                    .get(
                        "sub_sub_categories?page=" +
                        page +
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
                        this.sub_sub_categories = response.data.sub_sub_categories;
                        this.sub_categories = response.data.sub_categories;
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

            //----------------------------------Create new Sub_Sub_Category ----------------\\
            Create_Sub_Sub_Category() {
                this.SubmitProcessing = true;
                axios
                    .post("sub_sub_categories", {
                        name: this.sub_sub_category.name,
                        code: this.sub_sub_category.code,
                        sub_category_id: this.sub_sub_category.sub_category_id,
                    })
                    .then(response => {
                        this.SubmitProcessing = false;
                        Fire.$emit("Event_Sub_Sub_Category");
                        this.makeToast(
                            "success",
                            this.$t("Create.TitleCat"),
                            this.$t("Success")
                        );
                    })
                    .catch(error => {
                        this.SubmitProcessing = false;
                        this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                    });
            },

            //---------------------------------- Update Sub_Sub_Category ----------------\\
            Update_Sub_Sub_Category() {
                this.SubmitProcessing = true;
                axios
                    .put("sub_sub_categories/" + this.sub_sub_category.id, {
                        name: this.sub_sub_category.name,
                        code: this.sub_sub_category.code,
                        sub_category_id: this.sub_sub_category.sub_category_id,
                    })
                    .then(response => {
                        this.SubmitProcessing = false;
                        Fire.$emit("Event_Sub_Sub_Category");
                        this.makeToast(
                            "success",
                            this.$t("Update.TitleCat"),
                            this.$t("Success")
                        );
                    })
                    .catch(error => {
                        this.SubmitProcessing = false;
                        this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
                    });
            },

            //--------------------------- reset Form ----------------\\

            reset_Form() {
                this.sub_sub_category = {
                    id: "",
                    name: "",
                    code: "",
                    sub_category_id: ""
                };
            },

            //--------------------------- Remove Sub_Sub_Category----------------\\
            Remove_Sub_Sub_Category(id) {
                this.$swal({
                    title: this.$t("Delete.Title"),
                    text: this.$t("Delete.Text"),
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    cancelButtonText: this.$t("Delete.cancelButtonText"),
                    confirmButtonText: this.$t("Delete.confirmButtonText")
                }).then(result => {
                    if (result.value) {
                        axios
                            .delete("sub_sub_categories/" + id)
                            .then(() => {
                                this.$swal(
                                    this.$t("Delete.Deleted"),
                                    this.$t("Delete.CatDeleted"),
                                    "success"
                                );

                                Fire.$emit("Delete_Sub_Sub_Category");
                            })
                            .catch(() => {
                                this.$swal(
                                    this.$t("Delete.Failed"),
                                    this.$t("Delete.Therewassomethingwronge"),
                                    "warning"
                                );
                            });
                    }
                });
            },

            //---- Delete sub_sub_category by selection

            delete_by_selected() {
                this.$swal({
                    title: this.$t("Delete.Title"),
                    text: this.$t("Delete.Text"),
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    cancelButtonText: this.$t("Delete.cancelButtonText"),
                    confirmButtonText: this.$t("Delete.confirmButtonText")
                }).then(result => {
                    if (result.value) {
                        // Start the progress bar.
                        NProgress.start();
                        NProgress.set(0.1);
                        axios
                            .post("sub_sub_categories/delete/by_selection", {
                                selectedIds: this.selectedIds
                            })
                            .then(() => {
                                this.$swal(
                                    this.$t("Delete.Deleted"),
                                    this.$t("Delete.CatDeleted"),
                                    "success"
                                );

                                Fire.$emit("Delete_Sub_Sub_Category");
                            })
                            .catch(() => {
                                // Complete the animation of theprogress bar.
                                setTimeout(() => NProgress.done(), 500);
                                this.$swal(
                                    this.$t("Delete.Failed"),
                                    this.$t("Delete.Therewassomethingwronge"),
                                    "warning"
                                );
                            });
                    }
                });
            }
        }, //end Methods

        //----------------------------- Created function-------------------

        created: function() {
            this.Get_Sub_Sub_Categories(1);

            Fire.$on("Event_Sub_Sub_Category", () => {
                setTimeout(() => {
                    this.Get_Sub_Sub_Categories(this.serverParams.page);
                    this.$bvModal.hide("New_Sub_Sub_Category");
                }, 500);
            });

            Fire.$on("Delete_Sub_Sub_Category", () => {
                setTimeout(() => {
                    this.Get_Sub_Sub_Categories(this.serverParams.page);
                }, 500);
            });
        }
    };
</script>
