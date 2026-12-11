'use strict';
window.Resort360Reservations=(()=>{
 const E=R360.esc,money=R360.money;
 const today=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Manila',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 const dateValue=date=>`${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
 const dateFrom=value=>new Date(`${value}T00:00:00`);
 const addDays=(value,count)=>{const date=dateFrom(value);date.setDate(date.getDate()+count);return dateValue(date);};
 const nightsBetween=(arrival,departure)=>(dateFrom(departure)-dateFrom(arrival))/86400000;
 const monthLabel=date=>new Intl.DateTimeFormat('en',{month:'long',year:'numeric',timeZone:'Asia/Manila'}).format(date);
 const fullDate=value=>new Intl.DateTimeFormat('en',{weekday:'long',month:'long',day:'numeric',year:'numeric',timeZone:'Asia/Manila'}).format(dateFrom(value));
 const amenities=[['wifi','WiFi'],['airconditioned','Air-conditioned'],['kitchen','Kitchen'],['griller','Griller'],['swimming pool','Pool access'],['beach front','Beachfront']];
 const hasAmenity=(facility,key)=>String(facility.description||'').toLowerCase().includes(key);
 const validDates=(arrival,departure)=>arrival>=today()&&departure>arrival&&nightsBetween(arrival,departure)<=365;
 function allocateGuests(selected,total){
  let remaining=total;
  return selected.map((item,index)=>{const unassignedRooms=selected.length-index-1;const assigned=Math.min(Number(item.capacity),Math.max(1,remaining-unassignedRooms));remaining-=assigned;return {...item,guests_count:assigned};});
 }
 function addRoom(selected,facility,total){
  if(selected.length>=total)return null;
  return allocateGuests([...selected,{id:facility.id,capacity:Number(facility.capacity),guests_count:1}],total);
 }
 function roomRecommendations(facilities,totalGuests,nights,budget,type,required){
  const score=facility=>((type&&facility.type===type)?50:0)+required.reduce((sum,key)=>sum+(hasAmenity(facility,key)?10:0),0);
  const sorted=[...facilities].sort((a,b)=>score(b)-score(a)||Number(a.nightly_rate)-Number(b.nightly_rate)||Number(a.capacity)-Number(b.capacity));
  const cheapest=[...facilities].sort((a,b)=>Number(a.nightly_rate)-Number(b.nightly_rate));
  const group=[];let capacity=0;
  for(const facility of cheapest){if(capacity>=totalGuests)break;group.push(facility);capacity+=Number(facility.capacity);}
  const groupCost=group.reduce((sum,facility)=>sum+Number(facility.nightly_rate)*nights,0);
  const groupFits=capacity>=totalGuests;
  const badges=new Map();
  const addBadge=(id,label)=>badges.set(id,[...(badges.get(id)||[]),label]);
  if(cheapest[0])addBadge(cheapest[0].id,'Lowest nightly price');
  const capacityMatch=facilities.filter(f=>Number(f.capacity)>=totalGuests).sort((a,b)=>Number(a.capacity)-Number(b.capacity)||Number(a.nightly_rate)-Number(b.nightly_rate))[0];
  if(capacityMatch)addBadge(capacityMatch.id,'Best capacity match');
  group.forEach(f=>addBadge(f.id,'Recommended group match'));
  const budgetValue=budget===''?null:Number(budget);
  if(budgetValue!==null&&groupFits&&groupCost<=budgetValue)group.forEach(f=>addBadge(f.id,'Best for your budget'));
  for(const facility of facilities){
   const unitCost=Number(facility.nightly_rate)*nights;
   if(budgetValue!==null&&unitCost<=budgetValue)addBadge(facility.id,'Within budget');
   if(required.length&&required.every(key=>hasAmenity(facility,key)))addBadge(facility.id,'Matches amenities');
   if(type&&facility.type===type)addBadge(facility.id,'Preferred type');
  }
  return {sorted,badges,group,groupCost,groupFits:capacity>=totalGuests};
 }
 function facilityCard(facility,selected,guestAllocation,badges,nights){
  const image=facility.image_path?`<img class="booking-room-photo" src="${E(facility.image_path)}" alt="${E(facility.name)}" loading="lazy">`:'<div class="booking-room-photo booking-room-photo-empty" aria-hidden="true"><i class="bi bi-house"></i></div>';
  const selectedAttrs=selected?'checked':'';
  return `<article class="booking-room-card ${selected?'is-selected':''}">${image}<div class="booking-room-info"><div class="d-flex justify-content-between align-items-start gap-2"><h3>${E(facility.name)}</h3><span class="status-badge status-available">Available</span></div><p>${E(R360.label(facility.type))} · Capacity ${E(facility.capacity)}</p><p class="booking-room-description">${E(facility.description||'No inclusions have been listed.')}</p><div class="booking-room-price"><strong>${E(money(facility.nightly_rate))}</strong><span> / night</span><small>${E(nights?money(Number(facility.nightly_rate)*nights):'—')} total</small></div><div class="booking-recommendations">${(badges||[]).map(label=>`<span class="booking-recommendation">${E(label)}</span>`).join('')}</div><label class="booking-room-select"><input type="checkbox" class="form-check-input" data-room-select="${E(facility.id)}" ${selectedAttrs}> Add this space</label>${selected?`<label class="booking-guests-label">Guests in this room<input class="form-control form-control-sm" type="number" min="1" max="${E(facility.capacity)}" value="${E(guestAllocation)}" data-room-guests="${E(facility.id)}"></label>`:''}</div></article>`;
 }
 async function openDirectBooking({user,prefill,onSaved}){
  const facility=await R360.api('records','GET',null,{module:'facilities',id:Number(prefill.facility_id)});
  const result=await Swal.fire({
   title:'Book '+facility.name,
   html:`<p>${E(money(facility.nightly_rate))} / night · Up to ${E(facility.capacity)} guests</p><p>Booking for ${E(user.name)}</p><form id="directBookingForm" class="text-start"><label for="directArrival" class="form-label">Arrival</label><input id="directArrival" class="form-control mb-3" type="date" min="${E(today())}" required><label for="directDeparture" class="form-label">Departure</label><input id="directDeparture" class="form-control mb-3" type="date" min="${E(addDays(today(),1))}" required><label for="directGuests" class="form-label">Number of guests</label><input id="directGuests" class="form-control" type="number" min="1" max="${E(facility.capacity)}" value="1" required><p id="directBookingTotal" class="mt-3" role="status">Choose your stay dates to see the total.</p><p class="small text-muted">Your reservation request will be sent to reception for confirmation.</p></form>`,
   confirmButtonText:'Submit reservation request',showCancelButton:true,cancelButtonText:'Cancel',showLoaderOnConfirm:true,confirmButtonColor:'#28664f',allowOutsideClick:()=>!Swal.isLoading(),
   didOpen:()=>{
    const popup=Swal.getPopup(),arrival=popup.querySelector('#directArrival'),departure=popup.querySelector('#directDeparture'),total=popup.querySelector('#directBookingTotal');
    const update=()=>{departure.min=addDays(arrival.value||today(),1);total.textContent=validDates(arrival.value,departure.value)?nightsBetween(arrival.value,departure.value)+' night(s) · Total '+money(Number(facility.nightly_rate)*nightsBetween(arrival.value,departure.value)):'Choose an arrival and a later departure date.';};
    arrival.onchange=update;departure.onchange=update;
    popup.querySelector('#directBookingForm').onsubmit=e=>{e.preventDefault();Swal.clickConfirm();};
   },
   preConfirm:async()=>{
    const popup=Swal.getPopup(),form=popup.querySelector('#directBookingForm');
    if(!form.reportValidity())return false;
    const arrival=popup.querySelector('#directArrival').value,departure=popup.querySelector('#directDeparture').value,guests=Number(popup.querySelector('#directGuests').value);
    if(!validDates(arrival,departure)){Swal.showValidationMessage('Choose an arrival from today onwards and a departure 1–365 nights later.');return false;}
    if(!Number.isInteger(guests)||guests<1||guests>Number(facility.capacity)){Swal.showValidationMessage('Enter a guest count within this room’s capacity.');return false;}
    try{return await R360.api('records','POST',{facility_id:Number(facility.id),arrival,departure,guests_count:guests,expected_nightly_rate:facility.nightly_rate,notes:''},{module:'reservations'});}
    catch(error){Swal.showValidationMessage(error.message);return false;}
   }
  });
  if(result.isConfirmed){await Swal.fire({icon:'success',title:'Reservation request received',text:facility.name+' · '+result.value.reference+' · Total '+money(result.value.total),confirmButtonColor:'#28664f'});await onSaved();}
 }
 async function openWizard({user,guestProfile,prefill={},onSaved=()=>{}}){
  if(user.role==='guest'&&Number(prefill.facility_id)>0)return window.MNBRoomBooking.open({user,prefill,onSaved});
  const lookups=await R360.api('lookups');
  const start=prefill.arrival&&prefill.departure?prefill.arrival:today();
  const initial={
   arrival:start,departure:prefill.departure||addDays(start,1),guests_count:'1',budget:'',type:'',required:[],notes:'',guest_id:prefill.guest_id?String(prefill.guest_id):'',facility_id:prefill.facility_id?String(prefill.facility_id):''
  };
  let step=1,facilities=[],selected=[],request=0,timer=null,saving=false;
  let modal=document.querySelector('#reservationWizardModal');
  if(!modal){document.body.insertAdjacentHTML('beforeend','<div class="modal fade" id="reservationWizardModal" tabindex="-1" aria-labelledby="reservationWizardTitle"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"></div></div></div>');modal=document.querySelector('#reservationWizardModal');}
  const render=()=>{
   const nights=validDates(initial.arrival,initial.departure)?nightsBetween(initial.arrival,initial.departure):0;
   const recommendations=roomRecommendations(facilities,Number(initial.guests_count)||1,nights,initial.budget,initial.type,initial.required);
   const selection=selected.map(item=>facilities.find(f=>Number(f.id)===Number(item.id))).filter(Boolean);
   const allocated=selected.reduce((sum,item)=>sum+Number(item.guests_count||0),0);
   const capacity=selected.reduce((sum,item)=>sum+Number(facilities.find(f=>Number(f.id)===Number(item.id))?.capacity||0),0);
   const total=selected.reduce((sum,item)=>sum+Number(facilities.find(f=>Number(f.id)===Number(item.id))?.nightly_rate||0)*nights,0);
   const guestSelect=user.role==='guest'
    ?`<div class="booking-guest-card"><strong>${E(user.name)}</strong><span>${E(user.email)}</span><span>${E(guestProfile?.phone||'No contact number on file')}</span></div>`
    :`<label class="form-label" for="bookingGuest">Guest *</label><select class="form-select" id="bookingGuest" required><option value="">Choose a guest</option>${(lookups.guests||[]).map(g=>`<option value="${g.id}" ${String(g.id)===initial.guest_id?'selected':''}>${E(g.name)} · ${E(g.email)}</option>`).join('')}</select><p class="form-text" id="bookingGuestContact"></p>`;
   modal.querySelector('.modal-content').innerHTML=`<div class="modal-header"><div><span class="eyebrow">MNB BEACH RESORT</span><h2 class="modal-title" id="reservationWizardTitle">${step===5?'Reservation request received':'Plan your stay'}</h2></div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">${step<5?`<ol class="booking-progress" aria-label="Booking steps">${['Select dates','Choose rooms','Guest details','Review'].map((name,index)=>`<li class="${step===index+1?'active':step>index+1?'complete':''}" aria-current="${step===index+1?'step':'false'}"><span>${index+1}</span>${E(name)}</li>`).join('')}</ol>`:''}<div id="bookingWizardError" class="alert alert-danger d-none" role="alert"></div>
    ${step===1?`<section class="booking-step"><h3>1. Select dates</h3><p>Choose your stay dates and group size. We’ll check live availability.</p><div class="row g-3"><div class="col-md-4"><label class="form-label" for="bookingArrival">Arrival *</label><input id="bookingArrival" class="form-control" type="date" min="${E(today())}" value="${E(initial.arrival)}"></div><div class="col-md-4"><label class="form-label" for="bookingDeparture">Departure *</label><input id="bookingDeparture" class="form-control" type="date" min="${E(addDays(initial.arrival,1))}" value="${E(initial.departure)}"><button type="button" class="btn btn-link btn-sm px-0" id="bookingOneNight">Set to one night</button></div><div class="col-md-4"><label class="form-label" for="bookingPartySize">Number of guests *</label><input id="bookingPartySize" class="form-control" type="number" min="1" max="1000" value="${E(initial.guests_count)}"></div><div class="col-md-6"><label class="form-label" for="bookingBudget">Budget per stay (PHP, optional)</label><input id="bookingBudget" class="form-control" type="number" min="0" step="0.01" value="${E(initial.budget)}" placeholder="No limit"></div><div class="col-md-6"><label class="form-label" for="bookingType">Preferred space (optional)</label><select id="bookingType" class="form-select"><option value="">Any type</option><option value="room" ${initial.type==='room'?'selected':''}>Room</option><option value="cottage" ${initial.type==='cottage'?'selected':''}>Cottage</option></select></div><fieldset class="col-12"><legend class="form-label">Required amenities (optional)</legend><div class="booking-amenity-list">${amenities.map(([key,label])=>`<label><input class="form-check-input" type="checkbox" value="${E(key)}" data-amenity ${initial.required.includes(key)?'checked':''}> ${E(label)}</label>`).join('')}</div></fieldset></div><div id="bookingAvailabilityStatus" class="booking-availability-status" role="status">${facilities.length?`${facilities.length} available spaces found.`:'Enter your dates to check availability.'}</div><button type="button" class="btn btn-outline-secondary" id="bookingCheckAvailability">Check availability</button></section>`:''}
    ${step===2?`<section class="booking-step"><h3>2. Choose room(s)</h3><p>Compare rooms and cottages, then choose one or more spaces. Assign each guest to a room.</p><div class="booking-party-summary"><strong>${E(initial.guests_count)} guests</strong><span>${E(nights)} night${nights===1?'':'s'} · ${E(initial.arrival)} to ${E(initial.departure)}</span><span>Capacity selected: ${E(capacity)} · Guests assigned: ${E(allocated)}/${E(initial.guests_count)}</span><span>Combined price: ${E(money(total))}</span></div><div id="bookingRoomResults" class="booking-room-grid">${facilities.length?recommendations.sorted.map(facility=>{const picked=selected.find(item=>Number(item.id)===Number(facility.id));return facilityCard(facility,Boolean(picked),picked?.guests_count,recommendations.badges.get(facility.id)||[],nights);}).join(''):'<div class="alert alert-warning">No rooms are available for the selected dates. Go back and choose other dates.</div>'}</div><div class="small text-muted mt-3">Recommendations use live availability, your preferred type/amenities, group capacity and nightly rates. Confirmed price is checked again when you submit.</div></section>`:''}
    ${step===3?`<section class="booking-step"><h3>3. Guest information</h3><p>Reservations and payments remain separate for each selected room; all rooms will share one group reference.</p><div class="row g-3">${user.role!=='guest'?`<div class="col-12">${guestSelect}</div>`:`<div class="col-md-6">${guestSelect}</div>`}<div class="col-12"><label class="form-label" for="bookingNotes">Special requests (optional)</label><textarea class="form-control" id="bookingNotes" rows="3" maxlength="1000" placeholder="Requests are subject to resort approval.">${E(initial.notes)}</textarea><div class="form-text">Maximum 1,000 characters. Add any room-specific requests to reception after submitting.</div></div></div></section>`:''}
    ${step===4?`<section class="booking-step"><h3>4. Review and confirm</h3><p>Check your dates, room allocations and total before sending the request.</p><div class="booking-review-summary"><div><strong>Stay</strong><span>${E(fullDate(initial.arrival))} to ${E(fullDate(initial.departure))} · ${E(nights)} night${nights===1?'':'s'}</span></div><div><strong>Guest</strong><span>${E(user.role==='guest'?user.name:(lookups.guests||[]).find(g=>String(g.id)===initial.guest_id)?.name||'Choose a guest')}</span></div>${selected.map(item=>{const facility=facilities.find(f=>Number(f.id)===Number(item.id));return facility?`<div class="booking-review-room"><strong>${E(facility.name)} · ${E(item.guests_count)} guest${Number(item.guests_count)===1?'':'s'}</strong><span>${E(money(facility.nightly_rate))} × ${E(nights)} nights = ${E(money(Number(facility.nightly_rate)*nights))}</span></div>`:'';}).join('')}<div class="booking-review-total"><strong>Combined total</strong><strong>${E(money(total))}</strong></div></div><div class="booking-policy-note"><strong>Before you confirm</strong><ul><li>Your request is pending until reception confirms it.</li><li>The listed nightly rates are used; no unapproved taxes, deposits or fees are added.</li><li>Payments are recorded by reception; this site does not collect online payments.</li><li>Each room has its own reservation status and payment balance. Contact reception about changes or any existing payments.</li></ul></div><label class="booking-confirm-check"><input class="form-check-input" id="bookingConfirmReviewed" type="checkbox"> I reviewed the rooms, dates, guest allocation and combined total.</label></section>`:''}
    ${step===5?`<section class="booking-success"><div class="booking-success-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></div><h3>Your reservation request is saved.</h3><p id="bookingSuccessSummary"></p><div id="bookingSuccessItems" class="booking-success-items"></div><p class="text-muted">Reception will review the request. You can pay the 50% reservation fee now; the booking remains pending until reception confirms it.</p></section>`:''}
   </div><div class="modal-footer">${step===5?'<button class="btn btn-primary" data-bs-dismiss="modal">Done</button>':`${step>1?'<button type="button" class="btn btn-light" id="bookingBack">Back</button>':''}<button type="button" class="btn btn-primary" id="bookingNext" ${saving?'disabled':''}>${step===4?'Submit reservation request':'Next'}</button>`}</div>`;
   const error=modal.querySelector('#bookingWizardError');
   const showError=message=>{error.textContent=message;error.classList.remove('d-none');};
   const updateSelection=()=>{
    const assigned=selected.reduce((sum,item)=>sum+Number(item.guests_count||0),0);
    const selectedCapacity=selected.reduce((sum,item)=>sum+Number(facilities.find(f=>Number(f.id)===Number(item.id))?.capacity||0),0);
    const totalPrice=selected.reduce((sum,item)=>sum+Number(facilities.find(f=>Number(f.id)===Number(item.id))?.nightly_rate||0)*nights,0);
    const summary=modal.querySelector('.booking-party-summary');
    if(summary)summary.innerHTML=`<strong>${E(initial.guests_count)} guests</strong><span>${E(nights)} night${nights===1?'':'s'} · ${E(initial.arrival)} to ${E(initial.departure)}</span><span>Capacity selected: ${E(selectedCapacity)} · Guests assigned: ${E(assigned)}/${E(initial.guests_count)}</span><span>Combined price: ${E(money(totalPrice))}</span>`;
    modal.querySelectorAll('[data-room-select]').forEach(input=>input.onchange=()=>{
     const id=Number(input.dataset.roomSelect),facility=facilities.find(f=>Number(f.id)===id);
     if(input.checked){const nextSelection=addRoom(selected,facility,Number(initial.guests_count));if(!nextSelection){input.checked=false;showError('Choose no more rooms than guests so everyone can be assigned.');return;}selected=nextSelection;}
     else selected=selected.filter(item=>Number(item.id)!==id);
     render();
    });
    modal.querySelectorAll('[data-room-guests]').forEach(input=>input.oninput=()=>{
     const item=selected.find(value=>Number(value.id)===Number(input.dataset.roomGuests));
     if(item)item.guests_count=Math.max(1,Math.min(Number(input.max),Number(input.value)||1));
     const assigned=selected.reduce((sum,value)=>sum+Number(value.guests_count||0),0);
     const summary=modal.querySelector('.booking-party-summary');
     if(summary){const selectedCapacity=selected.reduce((sum,value)=>sum+Number(facilities.find(f=>Number(f.id)===Number(value.id))?.capacity||0),0);const totalPrice=selected.reduce((sum,value)=>sum+Number(facilities.find(f=>Number(f.id)===Number(value.id))?.nightly_rate||0)*nights,0);summary.innerHTML=`<strong>${E(initial.guests_count)} guests</strong><span>${E(nights)} night${nights===1?'':'s'} · ${E(initial.arrival)} to ${E(initial.departure)}</span><span>Capacity selected: ${E(selectedCapacity)} · Guests assigned: ${E(assigned)}/${E(initial.guests_count)}</span><span>Combined price: ${E(money(totalPrice))}</span>`;}
    });
   };
   if(step===1){
    const arrival=modal.querySelector('#bookingArrival'),departure=modal.querySelector('#bookingDeparture'),party=modal.querySelector('#bookingPartySize');
    modal.querySelector('#bookingOneNight').onclick=()=>{if(!arrival.value)return;departure.value=addDays(arrival.value,1);departure.dispatchEvent(new Event('change',{bubbles:true}));};
    modal.querySelectorAll('#bookingArrival,#bookingDeparture,#bookingPartySize,#bookingBudget,#bookingType,[data-amenity]').forEach(input=>input.addEventListener('change',()=>{
     initial.arrival=arrival.value;initial.departure=departure.value;initial.guests_count=party.value;
     initial.budget=modal.querySelector('#bookingBudget').value;initial.type=modal.querySelector('#bookingType').value;
     initial.required=[...modal.querySelectorAll('[data-amenity]:checked')].map(item=>item.value);
     if(input===arrival){departure.min=addDays(arrival.value||today(),1);selected=[];facilities=[];request++;}
     if(input===departure){selected=[];facilities=[];request++;}
     if(input===party)request++;
     if(input===party)selected=allocateGuests(selected,Number(initial.guests_count)||1);
     clearTimeout(timer);timer=setTimeout(()=>checkAvailability(),250);
    }));
    modal.querySelector('#bookingCheckAvailability').onclick=()=>checkAvailability();
   }
   if(step===2)updateSelection();
   if(step===3&&user.role!=='guest'){
    const guestSelect=modal.querySelector('#bookingGuest'),contact=modal.querySelector('#bookingGuestContact');
    const updateGuest=()=>{initial.guest_id=guestSelect.value;const guest=(lookups.guests||[]).find(g=>String(g.id)===initial.guest_id);contact.textContent=guest?`${guest.email} · ${guest.phone}`:'Choose the guest who will own this reservation.';};
    guestSelect.onchange=updateGuest;updateGuest();
   }
   if(step===3)modal.querySelector('#bookingNotes').oninput=event=>{initial.notes=event.target.value;};
   modal.querySelector('#bookingBack')?.addEventListener('click',()=>{step--;render();});
   modal.querySelector('#bookingNext')?.addEventListener('click',async()=>{
    if(step===1){
     const arrival=modal.querySelector('#bookingArrival'),departure=modal.querySelector('#bookingDeparture'),party=modal.querySelector('#bookingPartySize');
     initial.arrival=arrival.value;initial.departure=departure.value;initial.guests_count=party.value;initial.budget=modal.querySelector('#bookingBudget').value;initial.type=modal.querySelector('#bookingType').value;initial.required=[...modal.querySelectorAll('[data-amenity]:checked')].map(item=>item.value);
     if(!validDates(initial.arrival,initial.departure)){showError('Choose a future arrival and a departure 1–365 nights later.');return;}
     if(!Number.isInteger(Number(initial.guests_count))||Number(initial.guests_count)<1||Number(initial.guests_count)>1000){showError('Enter a group size from 1 to 1,000 guests.');return;}
     if(!facilities.length)await checkAvailability();
     step=2;render();return;
    }
    if(step===2){
     const count=selected.reduce((sum,item)=>sum+Number(item.guests_count||0),0);
     const max=selected.reduce((sum,item)=>sum+Number(facilities.find(f=>Number(f.id)===Number(item.id))?.capacity||0),0);
     if(!selected.length){showError('Choose at least one available room or cottage.');return;}
     if(selected.length>Number(initial.guests_count)){showError('Choose no more rooms than guests so everyone can be assigned.');return;}
     if(max<Number(initial.guests_count)){showError('Add another room or cottage to fit the whole group.');return;}
     if(count!==Number(initial.guests_count)){showError(`Assign all ${initial.guests_count} guests. Currently assigned: ${count}.`);return;}
     step=3;render();return;
    }
    if(step===3){
     initial.notes=modal.querySelector('#bookingNotes').value;
     if(user.role!=='guest'){initial.guest_id=modal.querySelector('#bookingGuest').value;if(!initial.guest_id){showError('Choose the guest for this reservation.');return;}}
     step=4;render();return;
    }
    if(step===4){
     if(!modal.querySelector('#bookingConfirmReviewed').checked){showError('Confirm that you reviewed the dates, rooms and total.');return;}
     const units=selected.map(item=>{const facility=facilities.find(f=>Number(f.id)===Number(item.id));return {facility_id:Number(item.id),guests_count:Number(item.guests_count),expected_nightly_rate:facility.nightly_rate};});
     const payload={arrival:initial.arrival,departure:initial.departure,notes:initial.notes};
     if(units.length===1){payload.facility_id=units[0].facility_id;payload.guests_count=units[0].guests_count;payload.expected_nightly_rate=units[0].expected_nightly_rate;}
     else payload.units=units;
     if(user.role!=='guest')payload.guest_id=Number(initial.guest_id);
     saving=true;const button=modal.querySelector('#bookingNext');button.disabled=true;button.textContent='Saving request…';
     try{
      const result=await R360.api('records','POST',payload,{module:'reservations'});
      step=5;saving=false;render();modal.querySelector('#bookingSuccessSummary').textContent=`${initial.arrival} to ${initial.departure} · ${units.length} room${units.length===1?'':'s'} · Combined total ${money(result.total)}`;
      const items=result.reservations||[{reference:result.reference,facility:facilities.find(f=>Number(f.id)===Number(units[0].facility_id))?.name,total:result.total,payment_id:result.payment_id}];
      modal.querySelector('#bookingSuccessItems').innerHTML=`${result.group_reference?`<div class="booking-group-reference">Group reference <strong>${E(result.group_reference)}</strong></div>`:''}${items.map(item=>`<div><span>${E(item.facility||'Room / cottage')} · ${E(item.reference)}</span><strong>${E(money(item.total))}</strong>${item.payment_id?` <button type="button" class="btn btn-sm btn-primary ms-2" data-booking-pay="${Number(item.payment_id)}">Pay reservation fee</button>`:''}</div>`).join('')}`;
      modal.querySelectorAll('[data-booking-pay]').forEach(button=>button.onclick=()=>{const paymentId=Number(button.dataset.bookingPay);modal.addEventListener('hidden.bs.modal',()=>showCashSlip(paymentId),{once:true});bootstrap.Modal.getOrCreateInstance(modal).hide();});
      modal.addEventListener('hidden.bs.modal',()=>Promise.resolve(onSaved(result)).catch(R360.error),{once:true});
     }catch(error){saving=false;const box=modal.querySelector('#bookingWizardError');box.textContent=error.message;box.classList.remove('d-none');button.disabled=false;button.textContent='Submit reservation request';}
    }
   });
   if(step===5)modal.querySelector('#bookingSuccessSummary')?.focus();
  };
  const checkAvailability=async()=>{
   const arrival=modal.querySelector('#bookingArrival')?.value||initial.arrival,departure=modal.querySelector('#bookingDeparture')?.value||initial.departure;
   const status=modal.querySelector('#bookingAvailabilityStatus');if(!status)return;
   initial.arrival=arrival;initial.departure=departure;
   if(!validDates(arrival,departure)){status.textContent='Choose a future arrival and a departure 1–365 nights later.';return;}
   const seq=++request;status.textContent='Checking live availability…';
   try{
    const result=await R360.api('availability','GET',null,{arrival,departure,guests_count:1});
    if(seq!==request||!modal.isConnected)return;
    facilities=result;
    if(initial.facility_id&&!selected.length){const match=facilities.find(f=>String(f.id)===initial.facility_id);if(match)selected=[{id:match.id,capacity:Number(match.capacity),guests_count:1}];}
    if(selected.length)selected=selected.filter(item=>facilities.some(f=>Number(f.id)===Number(item.id)));
    status.textContent=facilities.length?`${facilities.length} spaces available for ${arrival} to ${departure}.`:'No room or cottage is available for those dates.';
    if(step===2)render();
   }catch(error){if(seq===request&&modal.isConnected)status.textContent=error.message;}
  };
  render();bootstrap.Modal.getOrCreateInstance(modal).show();
  if(validDates(initial.arrival,initial.departure))checkAvailability();
 }
 function calendarRange(date,view){
  const base=dateFrom(date);
  if(view==='day')return [date,date];
  if(view==='week'){const start=new Date(base);start.setDate(start.getDate()-start.getDay());return [dateValue(start),dateValue(new Date(start.getFullYear(),start.getMonth(),start.getDate()+6))];}
  const first=new Date(base.getFullYear(),base.getMonth(),1),start=new Date(first);start.setDate(1-first.getDay());
  return [dateValue(start),dateValue(new Date(start.getFullYear(),start.getMonth(),start.getDate()+41))];
 }
 function mountCalendar(container,{onNew,onView}){
  let view='month',focusDate=today(),type='',facilityId='',bookingStatus='',request=0;
  const datesIn=(from,to)=>{const list=[];for(let value=from;value<=to;value=addDays(value,1))list.push(value);return list;};
  const render=async()=>{
   const seq=++request,[from,to]=calendarRange(focusDate,view);
   container.innerHTML=`<section class="panel reservation-calendar-panel"><div class="calendar-toolbar"><div class="calendar-navigation"><button class="btn btn-light" data-cal-action="previous" aria-label="Previous ${E(view)}"><i class="bi bi-chevron-left"></i></button><button class="btn btn-outline-secondary" data-cal-action="today">Today</button><button class="btn btn-light" data-cal-action="next" aria-label="Next ${E(view)}"><i class="bi bi-chevron-right"></i></button><h2>${E(view==='month'?monthLabel(dateFrom(focusDate)):view==='week'?`${from} — ${to}`:fullDate(focusDate))}</h2></div><div class="calendar-filters"><label>Date<input class="form-control form-control-sm" type="date" value="${E(focusDate)}" data-cal-filter="date"></label><label>Room type<select class="form-select form-select-sm" data-cal-filter="type"><option value="">All types</option><option value="room" ${type==='room'?'selected':''}>Rooms</option><option value="cottage" ${type==='cottage'?'selected':''}>Cottages</option></select></label><label>Space<select class="form-select form-select-sm" data-cal-filter="facility"><option value="">All spaces</option></select></label><label>Booking status<select class="form-select form-select-sm" data-cal-filter="status"><option value="">All active</option><option value="pending" ${bookingStatus==='pending'?'selected':''}>Pending</option><option value="confirmed" ${bookingStatus==='confirmed'?'selected':''}>Confirmed</option><option value="checked_in" ${bookingStatus==='checked_in'?'selected':''}>Checked in</option></select></label><label>View<select class="form-select form-select-sm" data-cal-filter="view"><option value="month" ${view==='month'?'selected':''}>Month</option><option value="week" ${view==='week'?'selected':''}>Week</option><option value="day" ${view==='day'?'selected':''}>Day</option></select></label></div></div><div class="calendar-legend" aria-label="Calendar status legend"><span class="calendar-status available">Available</span><span class="calendar-status unavailable">Past date</span><span class="calendar-status reserved">Reserved</span><span class="calendar-status occupied">Occupied</span><span class="calendar-status maintenance">Maintenance</span></div><div class="calendar-body" role="status">Loading reservations…</div></section>`;
   const [start,end]=calendarRange(focusDate,view);
   try{
    const data=await R360.api('calendar','GET',null,{from:start,to:end,...(type?{type}:{}),...(facilityId?{facility_id:facilityId}:{})});
    if(seq!==request||!container.isConnected)return;
    const spaceSelect=container.querySelector('[data-cal-filter="facility"]');
    spaceSelect.innerHTML=`<option value="">All spaces</option>${data.facilities.map(f=>`<option value="${f.id}" ${String(f.id)===facilityId?'selected':''}>${E(f.name)}</option>`).join('')}`;
    const dates=datesIn(start,end),weeks=[];
    for(let i=0;i<dates.length;i+=7)weeks.push(dates.slice(i,i+7));
    const filteredFacilities=data.facilities.filter(f=>!facilityId||String(f.id)===facilityId);
    const markupDate=value=>{
     const dateBookings=data.reservations.filter(r=>r.arrival<=value&&r.departure>value);
     const statuses=filteredFacilities.map(f=>{
      const booking=dateBookings.find(r=>Number(r.facility_id)===Number(f.id)&&r.status==='checked_in')||dateBookings.find(r=>Number(r.facility_id)===Number(f.id));
      if(f.status==='maintenance')return {facility:f,state:'maintenance'};
      if(value<today()&&!booking)return {facility:f,state:'unavailable'};
      return booking?{facility:f,state:booking.status==='checked_in'?'occupied':'reserved',booking}:{facility:f,state:'available'};
     });
     const shown=bookingStatus?dateBookings.filter(r=>r.status===bookingStatus):dateBookings;
     const visibleIds=new Set(shown.map(r=>Number(r.id)));
     const eventHtml=statuses.map(item=>{
      const booking=item.booking,bookingVisible=booking&&visibleIds.has(Number(booking.id));
      const label=booking?`${R360.label(booking.status)} · ${booking.reference}${booking.group_reference?` (${booking.group_reference})`:''} · ${booking.guest}`:`${R360.label(item.state)} · ${item.facility.name}`;
      if(bookingVisible)return `<button type="button" class="calendar-item ${E(item.state)}" data-calendar-view="${booking.id}" aria-label="${E(label)}"><strong>${E(item.facility.name)}</strong><span>${E(R360.label(booking.status))} · ${E(booking.reference)}</span><small>${E(booking.guest)}</small></button>`;
      return `<button type="button" class="calendar-item ${E(item.state)}" ${item.state==='available'?`data-calendar-new="${item.facility.id}" data-calendar-date="${E(value)}"`:''} ${item.state!=='available'?'disabled':''} aria-label="${E(label)}"><strong>${E(item.facility.name)}</strong><span>${E(R360.label(item.state))}${item.state==='available'?` · Up to ${E(item.facility.capacity)} guests`:''}</span></button>`;
     }).join('');
     const counts=statuses.reduce((result,item)=>{result[item.state]++;return result;},{available:0,unavailable:0,reserved:0,occupied:0,maintenance:0});
     return `<article class="calendar-day ${value===today()?'is-today':''}"><header><time datetime="${E(value)}">${view==='month'?`<span class="calendar-day-number">${E(Number(value.slice(-2)))}</span><span class="calendar-day-name">${E(new Intl.DateTimeFormat('en',{weekday:'short',timeZone:'Asia/Manila'}).format(dateFrom(value)))}</span>`:`<span class="calendar-day-name">${E(fullDate(value))}</span>`}</time></header><div class="calendar-counts"><span class="available">${counts.available} available</span><span class="unavailable">${counts.unavailable} past</span><span class="reserved">${counts.reserved} reserved</span><span class="occupied">${counts.occupied} occupied</span><span class="maintenance">${counts.maintenance} maintenance</span></div><div class="calendar-items">${eventHtml||'<span class="calendar-empty">No bookable spaces</span>'}</div></article>`;
    };
    const titleRow=view==='month'?'<div class="calendar-weekdays" aria-hidden="true">'+['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(day=>`<span>${day}</span>`).join('')+'</div>':'';
    const dayHtml=view==='day'?`<div class="calendar-grid day-view">${markupDate(focusDate)}</div>`:`${titleRow}<div class="calendar-grid ${view}-view">${weeks.map(week=>week.map(markupDate).join('')).join('')}</div>`;
    container.querySelector('.calendar-body').innerHTML=dayHtml;
    container.querySelector('[data-cal-filter="type"]').onchange=event=>{type=event.target.value;facilityId='';render();};
    container.querySelector('[data-cal-filter="facility"]').onchange=event=>{facilityId=event.target.value;render();};
    container.querySelector('[data-cal-filter="status"]').onchange=event=>{bookingStatus=event.target.value;render();};
    container.querySelector('[data-cal-filter="view"]').onchange=event=>{view=event.target.value;render();};
    container.querySelector('[data-cal-filter="date"]').onchange=event=>{if(event.target.value){focusDate=event.target.value;render();}};
    container.querySelectorAll('[data-cal-action]').forEach(button=>button.onclick=()=>{
     const action=button.dataset.calAction;
     if(action==='today')focusDate=today();
     else if(view==='month'&&action==='previous'){const date=dateFrom(focusDate),target=new Date(date.getFullYear(),date.getMonth()-1,1);target.setDate(Math.min(date.getDate(),new Date(target.getFullYear(),target.getMonth()+1,0).getDate()));focusDate=dateValue(target);}
     else if(view==='month'&&action==='next'){const date=dateFrom(focusDate),target=new Date(date.getFullYear(),date.getMonth()+1,1);target.setDate(Math.min(date.getDate(),new Date(target.getFullYear(),target.getMonth()+1,0).getDate()));focusDate=dateValue(target);}
     else if(action==='previous')focusDate=addDays(focusDate,view==='day'?-1:-7);
     else if(action==='next')focusDate=addDays(focusDate,view==='day'?1:7);
     render();
    });
    container.querySelectorAll('[data-calendar-view]').forEach(button=>button.onclick=()=>onView(Number(button.dataset.calendarView)));
    container.querySelectorAll('[data-calendar-new]').forEach(button=>button.onclick=()=>onNew({facility_id:button.dataset.calendarNew,arrival:button.dataset.calendarDate,departure:addDays(button.dataset.calendarDate,1)}));
   }catch(error){if(seq===request)container.querySelector('.calendar-body').innerHTML=`<div class="alert alert-danger">${E(error.message)}</div>`;}
  };
  render();return render;
 }
 return {openWizard,mountCalendar,allocateGuests,addRoom,roomRecommendations,validDates};
})();
