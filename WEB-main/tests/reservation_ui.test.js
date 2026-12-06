'use strict';
const fs=require('node:fs');
const vm=require('node:vm');
const assert=require('node:assert/strict');
const context={R360:{esc:String,money:value=>`PHP ${value}`},window:{}};
vm.createContext(context);
vm.runInContext(fs.readFileSync('assets/js/reservations.js','utf8'),context);
const booking=context.window.Resort360Reservations;

const allocation=booking.allocateGuests([{id:1,capacity:2},{id:2,capacity:4}],5);
assert.equal(allocation[0].guests_count,2);
assert.equal(allocation[1].guests_count,3);
const twoRooms=booking.addRoom(booking.addRoom([],{id:1,capacity:8},2),{id:2,capacity:2},2);
assert.deepEqual(twoRooms.map(item=>item.guests_count),[1,1]);
assert.equal(booking.addRoom(twoRooms,{id:3,capacity:4},2),null);
assert.equal(allocation.reduce((sum,item)=>sum+item.guests_count,0),5);

assert.equal(booking.validDates('2099-01-01','2099-01-02'),true);
assert.equal(booking.validDates('2099-01-02','2099-01-02'),false);
assert.equal(booking.validDates('2099-01-03','2099-01-02'),false);

const rooms=[
 {id:1,name:'Small Room',type:'room',capacity:2,nightly_rate:100,description:'WiFi'},
 {id:2,name:'Family Cottage',type:'cottage',capacity:4,nightly_rate:200,description:'WiFi, Swimming Pool Access'},
];
const recommendations=booking.roomRecommendations(rooms,3,2,'700','cottage',['wifi']);
assert.equal(recommendations.groupFits,true);
assert.equal(recommendations.groupCost,600);
assert.equal(recommendations.sorted[0].type,'cottage');
assert.equal(recommendations.badges.get(1).includes('Lowest nightly price'),true);
assert.equal(recommendations.badges.get(1).includes('Best for your budget'),true);
console.log('PASS booking date, capacity allocation and explainable recommendation checks');
