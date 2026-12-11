'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const today=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Manila',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const add=n=>{const d=new Date(today+'T00:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10);};
const input=()=>({value:'',addEventListener(){},removeEventListener(){}});
const arrival=input(),departure=input(),submit={},calendar={},status={},range={},calls=[],pending=[];
const form={elements:{arrival,departure},insertAdjacentHTML(){},querySelector:s=>({'[data-reschedule-calendar]':calendar,'[data-calendar-status]':status,'[data-range-status]':range}[s]||submit)};
const context={window:{},Intl,Date,setTimeout,clearTimeout,R360:{esc:String,api:async(route,method,data,q)=>{
 calls.push({route,q});
 if(route==='facility-dates')return {status:'available',reservations:[{arrival:add(2),departure:add(4)}]};
 return new Promise((resolve,reject)=>pending.push({resolve,reject}));
}}};
vm.createContext(context);vm.runInContext(fs.readFileSync('assets/js/room-booking-calendar.js','utf8'),context);
(async()=>{
 const ui=context.window.MNBRescheduleCalendar.mount(form,{id:7,facility_id:2,facility:'Room A',arrival:'2000-01-01',departure:'2000-01-02'});
 await new Promise(resolve=>setTimeout(resolve,0));
 assert.equal(calls[0].q.reservation_id,7);
 assert.match(calendar.innerHTML,/Available/);assert.equal(submit.disabled,true);
 arrival.value=today;departure.value=add(2);
 const first=ui.check();assert.equal(submit.disabled,true);pending.shift().resolve({available:true});assert.equal(await first,true);assert.equal(submit.disabled,false);
 const stale=ui.check();const staleReply=pending.shift();departure.value=add(3);const current=ui.check();pending.shift().reject(new Error('Dates are unavailable'));assert.equal(await current,false);staleReply.resolve({available:true});assert.equal(await stale,false);assert.equal(submit.disabled,true);assert.match(range.textContent,/unavailable/);
 departure.value=add(40);const crossMonth=ui.check();assert.equal(calls.at(-1).q.departure,add(40));pending.shift().resolve({available:true});assert.equal(await crossMonth,true);
 const closed=ui.check();ui.destroy();pending.shift().resolve({available:true});assert.equal(await closed,false);
 console.log('PASS reschedule calendar identity, available ranges, cross-month checks, stale responses, conflicts and closed dialog handling.');
})().catch(error=>{console.error(error);process.exitCode=1;});
