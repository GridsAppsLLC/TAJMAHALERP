(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["online_cashiers_report"],{

/***/"./resources/src/views/app/pages/reports/online_cashiers_report.vue":
/*!*****************************************************************!*\
  !*** ./resources/src/views/app/pages/reports/online_cashiers_report.vue ***!
  \*****************************************************************/
/*! exports provided: default */
/***/function(module,__webpack_exports__,__webpack_require__){
"use strict";
__webpack_require__.r(__webpack_exports__);
var NProgress=__webpack_require__(/*! nprogress */"./node_modules/nprogress/nprogress.js");
NProgress=NProgress&&NProgress.__esModule?NProgress["default"]:NProgress;

var component={
metaInfo:{title:"Online Report"},
data:function data(){
return {
isLoading:true,
serverParams:{sort:{field:"cashier_name",type:"asc"},page:1,perPage:10},
limit:"10",
search:"",
totalRows:"",
Filter_date_from:"",
Filter_date_to:"",
cashiers:[]};
},
computed:{
columns:function columns(){
return [
{label:"الكاشير",field:"cashier_name",tdClass:"text-left",thClass:"text-left"},
{label:"اسم المستخدم",field:"username",tdClass:"text-left",thClass:"text-left"},
{label:"عدد المبيعات",field:"sales_count",type:"decimal",tdClass:"text-left",thClass:"text-left"},
{label:"المبيعات",field:"sales_total",type:"decimal",tdClass:"text-left",thClass:"text-left"},
{label:"عدد المرتجعات",field:"returns_count",type:"decimal",tdClass:"text-left",thClass:"text-left"},
{label:"المرتجعات",field:"returns_total",type:"decimal",tdClass:"text-left",thClass:"text-left"},
{label:"الخصومات",field:"discounts_total",type:"decimal",tdClass:"text-left",thClass:"text-left"},
{label:"الإجمالي",field:"net_total",type:"decimal",tdClass:"text-left",thClass:"text-left"}];
}},
methods:{
updateParams:function updateParams(newProps){
this.serverParams=Object.assign({},this.serverParams,newProps);
},
onPageChange:function onPageChange(_ref){
var currentPage=_ref.currentPage;
if(this.serverParams.page!==currentPage){
this.updateParams({page:currentPage});
this.Get_Cashiers(currentPage);
}
},
onPerPageChange:function onPerPageChange(_ref2){
var currentPerPage=_ref2.currentPerPage;
if(this.limit!==currentPerPage){
this.limit=currentPerPage;
this.updateParams({page:1,perPage:currentPerPage});
this.Get_Cashiers(1);
}
},
onSortChange:function onSortChange(params){
this.updateParams({sort:{type:params[0].type,field:params[0].field}});
this.Get_Cashiers(this.serverParams.page);
},
onSearch:function onSearch(value){
this.search=value.searchTerm;
this.Get_Cashiers(this.serverParams.page);
},
Reset_Filter:function Reset_Filter(){
this.search="";
this.Filter_date_from="";
this.Filter_date_to="";
this.Get_Cashiers(this.serverParams.page);
},
Get_Cashiers:function Get_Cashiers(page){
var _this=this;
NProgress.start();
NProgress.set(0.1);
var params=new URLSearchParams({
page:page,
date_from:this.Filter_date_from,
date_to:this.Filter_date_to,
SortField:this.serverParams.sort.field,
SortType:this.serverParams.sort.type,
search:this.search,
limit:this.limit});
axios.get("report/OnlineCashiers?"+params.toString()).then(function(response){
_this.cashiers=response.data.cashiers;
_this.totalRows=response.data.totalRows;
NProgress.done();
_this.isLoading=false;
})["catch"](function(){
NProgress.done();
setTimeout(function(){
_this.isLoading=false;
},500);
});
}},
created:function created(){
this.Get_Cashiers(1);
}};

component.render=function render(){
var _vm=this;
var _h=_vm.$createElement;
var _c=_vm._self._c||_h;
return _c("div",{staticClass:"main-content"},[
_c("breadcumb",{attrs:{page:"تقرير الأونلاين",folder:_vm.$t("Reports")}}),
_vm._v(" "),
_vm.isLoading?_c("div",{staticClass:"loading_page spinner spinner-primary mr-3"}):_vm._e(),
_vm._v(" "),
!_vm.isLoading?_c("b-card",{staticClass:"wrapper"},[
_c("vue-good-table",{attrs:{
mode:"remote",
columns:_vm.columns,
rtl:false,
totalRows:_vm.totalRows,
rows:_vm.cashiers,
"search-options":{placeholder:_vm.$t("Search_this_table"),enabled:true},
"pagination-options":{enabled:true,mode:"records",nextLabel:"next",prevLabel:"prev"},
styleClass:"order-table vgt-table"},
on:{"on-page-change":_vm.onPageChange,"on-per-page-change":_vm.onPerPageChange,"on-sort-change":_vm.onSortChange,"on-search":_vm.onSearch},
scopedSlots:_vm._u([{key:"table-actions",fn:function(){
return [_c("div",{staticClass:"mt-2 mb-3"},[
_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.sidebar-right",modifiers:{"sidebar-right":true}}],attrs:{variant:"outline-info ripple m-1",size:"sm"}},[
_c("i",{staticClass:"i-Filter-2"}),
_vm._v(" "+_vm._s(_vm.$t("Filter")))])
])];
},proxy:true}],null,false,3866531224)})],1):_vm._e(),
_vm._v(" "),
_c("b-sidebar",{attrs:{id:"sidebar-right",title:_vm.$t("Filter"),"bg-variant":"white",right:"",shadow:""}},[
_c("div",{staticClass:"px-3 py-2"},[
_c("b-row",[
_c("b-col",{attrs:{md:"12"}},[_c("b-form-group",{attrs:{label:_vm.$t("date_from")}},[_c("b-form-input",{attrs:{type:"datetime-local"},model:{value:_vm.Filter_date_from,callback:function($$v){_vm.Filter_date_from=$$v;},expression:"Filter_date_from"}})],1)],1),
_vm._v(" "),
_c("b-col",{attrs:{md:"12"}},[_c("b-form-group",{attrs:{label:_vm.$t("date_to")}},[_c("b-form-input",{attrs:{type:"datetime-local"},model:{value:_vm.Filter_date_to,callback:function($$v){_vm.Filter_date_to=$$v;},expression:"Filter_date_to"}})],1)],1),
_vm._v(" "),
_c("b-col",{attrs:{md:"6",sm:"12"}},[_c("b-button",{attrs:{variant:"primary ripple m-1",size:"sm",block:""},on:{click:function($event){return _vm.Get_Cashiers(_vm.serverParams.page);}}},[_c("i",{staticClass:"i-Filter-2"}),_vm._v(" "+_vm._s(_vm.$t("Filter")))])],1),
_vm._v(" "),
_c("b-col",{attrs:{md:"6",sm:"12"}},[_c("b-button",{attrs:{variant:"danger ripple m-1",size:"sm",block:""},on:{click:function($event){return _vm.Reset_Filter();}}},[_c("i",{staticClass:"i-Power-2"}),_vm._v(" "+_vm._s(_vm.$t("Reset")))])],1)
],1)
],1)
])
],1);
};
component.staticRenderFns=[];
component.render._withStripped=true;

/* harmony default export */__webpack_exports__["default"]=component;

/***/}}
]);
