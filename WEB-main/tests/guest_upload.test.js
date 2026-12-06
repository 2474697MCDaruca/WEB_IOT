'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const calls=[];
let responses=[];
const context={FormData,document:{querySelector:()=>({content:'old-token'})},location:{},URLSearchParams,fetch:async(url,options)=>{calls.push({url,options});return responses.shift();}};
vm.createContext(context);
vm.runInContext(fs.readFileSync(__dirname+'/../assets/js/common.js','utf8')+'\nthis.api=R360;',context);
const response=(status,payload)=>({status,ok:status===200,json:async()=>payload});
(async()=>{
 const data=new FormData();data.append('id','12');data.append('photo',new Blob(['photo'],{type:'image/png'}),'photo.png');
 responses=[response(403,{success:false,message:'Security token expired. Reload the page.'}),response(200,{success:true,data:{csrf:'fresh-token'}}),response(200,{success:true,data:[]})];
 await context.api.api('request-attachment','POST',data);
 assert.equal(calls.length,3);
 for(const call of [calls[0],calls[2]]){
  assert.equal(call.options.body,data);
  assert.equal(call.options.headers.Accept,'application/json');
  assert.equal(call.options.headers['Content-Type'],undefined);
  assert.equal(call.options.credentials,'same-origin');
 }
 assert.equal(calls[2].options.headers['X-CSRF-Token'],'fresh-token');
 responses=[{status:413,ok:false,json:async()=>{throw new SyntaxError('HTML response');}}];
 await assert.rejects(context.api.api('request-attachment','POST',data),/too large/);
 responses=[{status:502,ok:false,json:async()=>{throw new SyntaxError('HTML response');}}];
 await assert.rejects(context.api.api('request-attachment','POST',data),/HTTP 502/);
 responses=[response(200,{success:true,data:{id:13}})];
 await context.api.api('guest-portal','POST',{subject:'Room assistance'});
 assert.equal(calls.at(-1).options.body,'{"subject":"Room assistance"}');
 assert.equal(calls.at(-1).options.headers['Content-Type'],'application/json');
 console.log('PASS: multipart upload, CSRF retry with original photo, HTML errors, and JSON requests.');
})().catch(error=>{console.error(error);process.exitCode=1;});
