(function () {
'use strict';

(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["OnlineEmployees"],{

/***/"./resources/src/views/app/pages/people/online_employees.vue":
function resourcesSrcViewsAppPagesPeopleOnlineEmployeesVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);

var component={
metaInfo:{title:"Online Employees"},
data:function data(){
return {isLoading:true,SubmitProcessing:false,online_employees:[],online_employee:{display_name:""}};
},
computed:{
currentUserPermissions:function currentUserPermissions(){return this.$store.getters.currentUserPermissions;},
columns:function columns(){
return [
{label:"موظف الأونلاين",field:"display_name",tdClass:"text-left",thClass:"text-left"},
{label:this.$t("Action"),field:"actions",html:true,tdClass:"text-right",thClass:"text-right",sortable:false}
];
}
},
methods:{
makeToast:function makeToast(variant,msg,title){this.$root.$bvToast.toast(msg,{title:title,variant:variant,solid:true});},
Get_Online_Employees:function Get_Online_Employees(){
var _this=this;
axios.get("users/online-employees").then(function(response){
_this.online_employees=response.data.online_employees;
_this.isLoading=false;
}).catch(function(){_this.isLoading=false;});
},
Create_Online_Employee:function Create_Online_Employee(){
var _this2=this;
if(!this.online_employee.display_name){
this.makeToast("warning","اكتب اسم موظف الأونلاين",this.$t("Warning"));
return;
}
this.SubmitProcessing=true;
axios.post("users/online-employees",this.online_employee).then(function(){
_this2.SubmitProcessing=false;
_this2.online_employee={display_name:""};
_this2.Get_Online_Employees();
_this2.makeToast("success","تم تحديث موظفي الأونلاين",_this2.$t("Success"));
}).catch(function(){
_this2.SubmitProcessing=false;
_this2.makeToast("danger",_this2.$t("InvalidData"),_this2.$t("Failed"));
});
},
Remove_Online_Employee:function Remove_Online_Employee(id){
var _this3=this;
this.$swal({title:this.$t("Delete.Title"),text:"سيتم حذفه من قائمة الأونلاين فقط",type:"warning",showCancelButton:true,confirmButtonColor:"#3085d6",cancelButtonColor:"#d33",cancelButtonText:this.$t("Delete.cancelButtonText"),confirmButtonText:this.$t("Delete.confirmButtonText")}).then(function(result){
if(result.value){
axios.delete("users/online-employees/"+id).then(function(){
_this3.Get_Online_Employees();
_this3.$swal(_this3.$t("Delete.Deleted"),"تم حذف الموظف من الأونلاين فقط","success");
});
}
});
}
},
created:function created(){this.Get_Online_Employees();},
render:function render(){
var _vm=this;
var _h=_vm.$createElement;
var _c=_vm._self._c||_h;
return _c("div",{staticClass:"main-content"},[
_c("breadcumb",{attrs:{page:"موظفو الأونلاين",folder:_vm.$t("People")}}),
_vm._v(" "),
_vm.isLoading?_c("div",{staticClass:"loading_page spinner spinner-primary mr-3"}):_c("div",[
_c("b-card",{staticClass:"mb-3"},[
_c("b-row",{attrs:{"align-v":"end"}},[
_c("b-col",{attrs:{md:"8",sm:"12"}},[
_c("b-form-group",{attrs:{label:"اسم موظف أونلاين"}},[
_c("b-form-input",{attrs:{placeholder:"اسم موظف الأونلاين"},model:{value:_vm.online_employee.display_name,callback:function callback($$v){_vm.$set(_vm.online_employee,"display_name",$$v);},expression:"online_employee.display_name"}})
],1)
],1),
_vm._v(" "),
_c("b-col",{attrs:{md:"2",sm:"12"}},[
_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("users_add")?_c("b-button",{attrs:{variant:"primary",size:"sm",block:"",disabled:_vm.SubmitProcessing},on:{click:function click($event){return _vm.Create_Online_Employee();}}},[
_c("i",{staticClass:"i-Add"}),
_vm._v(" "+_vm._s(_vm.$t("Add")))
]):_vm._e()
],1)
],1)
],1),
_vm._v(" "),
_c("vue-good-table",{attrs:{rtl:false,columns:_vm.columns,rows:_vm.online_employees,"search-options":{enabled:true,placeholder:_vm.$t("Search_this_table")},"pagination-options":{enabled:true,mode:"records",nextLabel:"next",prevLabel:"prev"},styleClass:"table-hover tableOne vgt-table"},scopedSlots:_vm._u([{key:"table-row",fn:function fn(props){return [props.column.field=="actions"?_c("span",[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("users_delete")?_c("a",{directives:[{name:"b-tooltip",rawName:"v-b-tooltip.hover",modifiers:{hover:true}}],attrs:{title:"Delete"},on:{click:function click($event){return _vm.Remove_Online_Employee(props.row.id);}}},[_c("i",{staticClass:"i-Close-Window text-25 text-danger"})]):_vm._e()]):_vm._e()];}}])})
],1)
],1);
},
staticRenderFns:[]
};

component.options=component;
component.options.__file="resources/src/views/app/pages/people/online_employees.vue";
__webpack_exports__["default"]=component;

/***/}}]);

}());
