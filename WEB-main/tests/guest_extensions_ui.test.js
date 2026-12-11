'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const app=fs.readFileSync('assets/js/app.js','utf8');
const escape=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const money=value=>`PHP ${Number(value).toFixed(2)}`;
const context={E:escape,money,user:{role:'guest'},moduleName:'reservations',can:()=>false,canWrite:()=>false,config:{reservations:{}},R360:{label:String,badge:String,esc:escape},window:{}};
vm.createContext(context);
for(const name of ['actionsHtml','extensionHistory','showExtendStay']){
 let start=app.indexOf(`function ${name}(`);if(app.slice(start-6,start)==='async ')start-=6;
 const tail=app.slice(start),end=tail.slice(1).search(/\r?\n(?:async )?function /);
 vm.runInContext(end<0?tail:tail.slice(0,end+1),context);
}
assert.match(context.actionsHtml({id:1,status:'checked_in'}),/Request Extend Stay/);
assert.match(context.actionsHtml({id:1,status:'confirmed'}),/data-action="extend-stay"/);
assert.match(context.actionsHtml({id:1,status:'pending'}),/data-action="extend-stay"/);
assert.doesNotMatch(context.actionsHtml({id:1,status:'checked_out'}),/Request Extend Stay/);
const extension={status:'requested',previous_departure:'2099-01-02',departure:'2099-01-04',extra_nights:2,additional:'4000.00',response:'<img src=x onerror=alert(1)>'};
assert.match(context.extensionHistory({extensions:[extension]}),/awaiting reception approval/);
assert.match(context.extensionHistory({extensions:[extension]}),/2 extra night\(s\)/);
assert.match(context.extensionHistory({extensions:[extension]}),/PHP 4000.00/);
assert.doesNotMatch(context.extensionHistory({extensions:[extension]}),/<img/);
extension.status='approved';
assert.match(context.extensionHistory({extensions:[extension]}),/Extension approved/);
const workspace={innerHTML:'',querySelectorAll:()=>[]};
Object.assign(context,{requestVersion:1,$:()=>workspace,titleBlock:()=>'',guestPortalDate:()=> '2099-01-01'});
context.R360.api=async()=>({rows:[{id:1,facility:'Room A',reference:'TEST',arrival:'2000-01-01',departure:'2000-01-02',status:'checked_in',extensions:[extension]}]});
vm.runInContext(fs.readFileSync('assets/js/guest-portal.js','utf8'),context);
(async()=>{
 await context.guestPortalLoad('my_upcoming_stay',1);
 assert.match(workspace.innerHTML,/Request Extend Stay/);
 assert.match(workspace.innerHTML,/Extension approved/);
 assert.match(workspace.innerHTML,/2099-01-04/);
 extension.status='requested';
 await context.guestPortalLoad('my_upcoming_stay',1);
 assert.match(workspace.innerHTML,/View extension request/);
 for(const bookingStatus of ['confirmed','checked_in'])for(const role of ['guest','receptionist']){
  context.user={role};const calls=[],confirm={},agreed={checked:false};
  const form={elements:{departure:{value:'2099-01-04'},note:{value:''}},querySelectorAll:()=>[]};
  const quoteBox={innerHTML:'',querySelector:s=>s==='#confirmExtension'?confirm:agreed};
  const error={textContent:'',classList:{add(){},remove(){}}};
  context.modal=()=>({querySelector:s=>({'#extensionForm':form,'#extensionQuote':quoteBox,'#extensionError':error}[s])});
  context.formField=()=>'';context.bootstrap={Modal:{getInstance:()=>({hide(){}})}};context.refreshExtensionView=async()=>{};context.R360.toast=()=>{};
  context.R360.api=async(route,method,data)=>{
   if(method==='GET')return {id:1,status:bookingStatus,reference:'TEST',facility:'Room A',departure:'2099-01-02',nightly_rate:'2000.00',extensions:[]};
   calls.push(data);
   return {extra_nights:2,nightly_rate:'2000.00',additional:'4000.00',total:'8000.00',paid:'4000.00',balance:'4000.00',departure:'2099-01-04',previous_departure:'2099-01-02',previous_total:'4000.00'};
  };
  await context.showExtendStay(1);
  await form.onsubmit({preventDefault(){}});
  assert.equal(calls[0].action,'quote_extension');
  assert.match(quoteBox.innerHTML,role==='guest'?/Send extension request/:/Confirm extension/);
  await confirm.onclick();assert.equal(calls.length,1,'Agreement is required before submitting');
  agreed.checked=true;await confirm.onclick();
  assert.equal(calls[1].action,role==='guest'?'request_extension':'extend_stay');
  assert.equal(calls[1].expected_departure,'2099-01-02');
  assert.equal(calls[1].guest_agreed,true);
 }
 console.log('PASS guest extension visibility, history, escaped replies, quote review, agreement and guest/reception submission actions.');
})().catch(error=>{console.error(error);process.exitCode=1;});
