'use strict';

async function newCashSlip(prefill={}) {
 const data=await R360.api('lookups');
 const bookings=data.reservations||[];
 if(!bookings.length)throw new Error('There are no reservations with an outstanding balance.');
 const fields=formField('reservation_id','Reservation','select',prefill.reservation_id||'', [{value:'',label:'Choose a reservation'},...bookings.map(r=>({value:r.id,label:r.name}))])+
  formField('amount','Amount to collect (PHP)','number','',[],true,'min="0.01" step="0.01"')+
  formField('notes','Message for the guest','textarea','',[],false,'maxlength="500"');
 const el=modal('Generate payment slip',`<p>The guest will see this slip in <strong>Payment</strong> and pay at reception. Generating a slip does not mark the booking as paid.</p><form id="recordForm"><div id="formError" class="alert alert-danger d-none" role="alert"></div><div class="row g-3">${fields}</div><div id="cashQuote" class="report-summary mt-3" role="status"></div></form>`, '<button class="btn btn-light" data-bs-dismiss="modal">Close</button><button type="submit" form="recordForm" class="btn btn-primary">Generate slip</button>');
 const form=el.querySelector('#recordForm'),submit=el.querySelector('[type=submit]');
 const quote=()=>{
  const r=bookings.find(r=>String(r.id)===form.elements.reservation_id.value);
  const balance=r?(Math.round(Number(r.total)*100)-Math.round(Number(r.paid)*100))/100:0;
  form.elements.amount.value=r?balance.toFixed(2):'';form.elements.amount.max=balance;submit.disabled=!r;
  el.querySelector('#cashQuote').textContent=r?`Booking total: ${money(r.total)} ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Received: ${money(r.paid)} ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Balance: ${money(balance)}`:'Choose a reservation to calculate the amount.';
 };
 form.elements.reservation_id.addEventListener('change',quote);quote();
 form.onsubmit=async event=>{
  event.preventDefault();submit.disabled=true;
  try {
   const result=await R360.api('records','POST',Object.fromEntries(new FormData(form)),{module:'cash_requests'});
   R360.toast('Payment slip generated.');
   await showCashSlip(result.id);
   await refreshCashList();
  } catch(error){const box=form.querySelector('#formError');box.textContent=error.message;box.classList.remove('d-none');}
  finally{submit.disabled=false;}
 };
}

async function refreshCashList() {
 if(moduleName==='dashboard')await dashboard(requestVersion);
 else if(moduleName==='guest_payments')await guestPaymentStatus(requestVersion);
 else if($('#filterForm'))await loadTable();
}

async function showCashSlip(id) {
 const r=await R360.api('records','GET',null,{module:'cash_requests',id});
 if(user.role==='guest'&&r.status==='pending'&&r.demo_enabled)return showDemoPayment(r);
 const pending=r.status==='pending',paid=r.status==='paid',manage=false;
 if(user.role!=='guest'){
  const provider=r.payment_provider||'cash';
  const label=provider==='cash'?'Cash':(r.payment_options?.[provider]?.label||'E-payment');
  const details=`${Number(r.is_demo)?'<div class="demo-payment-label">DEMO - no real money received</div>':''}<div class="cash-slip-summary"><div><span class="eyebrow">${paid?'PAYMENT RECEIPT':'PAYMENT DETAILS'}</span><h3>${E(r.reference)}</h3>${R360.badge(r.status)}</div><div class="cash-slip-amount"><span>${paid?'Amount paid':'Amount due'}</span><strong>${E(money(r.amount))}</strong></div></div><p class="mt-3">${paid?'Payment received. The system receipt is ready to print.':pending?(r.transaction_reference?'Verify the reference and amount in the resort account before confirming.':'Waiting for the guest to upload the successful payment receipt.'):'This payment document is no longer valid.'}</p><dl class="detail-grid"><div><dt>Booking</dt><dd>${E(r.booking)}</dd></div><div><dt>Guest</dt><dd>${E(r.guest)}</dd></div><div><dt>Room / cottage</dt><dd>${E(r.facility_name)}</dd></div><div><dt>Stay</dt><dd>${E(r.arrival)} to ${E(r.departure)}</dd></div><div><dt>Current booking balance</dt><dd>${E(money(r.balance))}</dd></div><div><dt>Payment method</dt><dd>${E(label)}</dd></div><div><dt>Transaction reference</dt><dd>${E(r.transaction_reference||'Not submitted')}</dd></div>${paid?`<div><dt>Received at</dt><dd>${E(r.received_at)}</dd></div>`:''}</dl>${pending?`<section class="cash-receive-box mt-3"><h3>Verify payment</h3><p>Check that <strong>${E(money(r.amount))}</strong> was actually received in the resort account. A system receipt is issued after confirmation.</p><label class="d-flex gap-2 align-items-start"><input class="form-check-input" type="checkbox" id="cashReceivedCheck"><span>I verified the payment receipt and amount against the resort account.</span></label><button class="btn btn-primary mt-3" id="receiveCash" disabled>Confirm payment and issue receipt</button><details class="mt-3"><summary>Cancel this slip</summary><form id="cancelCashForm" class="mt-2"><label for="cashCancelReason" class="form-label">Reason</label><textarea id="cashCancelReason" class="form-control" maxlength="500" required></textarea><button type="submit" class="btn btn-outline-secondary mt-2">Cancel slip</button></form></details><div id="cashError" class="alert alert-danger d-none mt-3" role="alert"></div></section>`:''}`;
  const adminModal=modal(paid?'Payment receipt':'Payment details',details,`${pending&&Number(r.has_payment_proof)?`<a class="btn btn-outline-secondary" href="api/index.php?route=payment-proof&id=${Number(r.id)}" target="_blank" rel="noopener">View submitted proof</a>`:''}${paid?`<a class="btn btn-outline-secondary" href="cash-slip.php?id=${Number(r.id)}" target="_blank" rel="noopener">View payment receipt</a>`:''}<button class="btn btn-light" data-bs-dismiss="modal">Close</button>`);
  if(pending){
   const check=adminModal.querySelector('#cashReceivedCheck'),receive=adminModal.querySelector('#receiveCash'),cancel=adminModal.querySelector('#cancelCashForm');
   let busy=false,checking=false;
   check.onchange=()=>{receive.disabled=!check.checked||(provider!=='cash'&&!r.transaction_reference&&!r.has_payment_proof);};
   receive.onclick=async()=>{if(busy||!check.checked)return;busy=true;receive.disabled=true;try{await R360.api('records','PATCH',{action:'receive',expected_amount:r.amount,expected_method:r.payment_method,expected_reference:r.transaction_reference},{module:'cash_requests',id:r.id});bootstrap.Modal.getInstance(adminModal)?.hide();R360.toast('Payment verified. System receipt issued.');await refreshCashList();}catch(error){const box=adminModal.querySelector('#cashError');box.textContent=error.message;box.classList.remove('d-none');busy=false;check.onchange();}};
   cancel.onsubmit=async event=>{event.preventDefault();if(busy)return;busy=true;try{await R360.api('records','PATCH',{action:'cancel',reason:cancel.querySelector('#cashCancelReason').value},{module:'cash_requests',id:r.id});bootstrap.Modal.getInstance(adminModal)?.hide();R360.toast('Payment slip cancelled.');await refreshCashList();}catch(error){const box=adminModal.querySelector('#cashError');box.textContent=error.message;box.classList.remove('d-none');busy=false;}};
   const marker=adminModal.querySelector('.cash-slip-summary');
   const timer=setInterval(async()=>{
    if(adminModal.querySelector('.cash-slip-summary')!==marker||!marker.isConnected){clearInterval(timer);return;}
    if(checking)return;checking=true;
    try{const latest=await R360.api('records','GET',null,{module:'cash_requests',id:r.id});if(latest.status!==r.status&&adminModal.querySelector('.cash-slip-summary')===marker){clearInterval(timer);await showCashSlip(r.id);await refreshCashList();}}
    catch(error){/* Retry on the next poll during temporary connection issues. */}finally{checking=false;}
   },3000);
   adminModal.addEventListener('hidden.bs.modal',()=>clearInterval(timer),{once:true});
  }
  return;
 }
 const options=r.payment_options||{},savedProvider=r.payment_provider||'cash';
 const totalCents=Math.round(Number(r.booking_total)*100),paidCents=Math.round(Number(r.paid)*100),balanceCents=totalCents-paidCents;
 const halfCents=Math.min(balanceCents,Math.max(0,Math.ceil(totalCents/2)-paidCents));
 const policy='The reservation fee (50% of the booking total) is non-refundable if you cancel your reservation. For full payments, contact the resort about the remaining amount. Resort-initiated cancellations are handled separately.';
 const selectedAmount=()=>el.querySelector('#paymentPlan')?.value==='half'?halfCents/100:balanceCents/100;
 const providerName=savedProvider==='cash'?'Cash':(options[savedProvider]?.label||'E-payment');
   const message=pending?(r.has_payment_proof?'Payment receipt submitted. Reception will verify it and issue a system receipt after confirmation.':'Choose how to pay below. After sending the GCash payment, upload the successful transaction receipt.'):paid?'Payment verified and recorded. You can view or print your system receipt.':'This document is cancelled or voided and cannot be used to pay.';
  const choice=pending?`<section class="payment-choice"><h3>How would you like to pay?</h3><form id="paymentMethodForm"><label for="paymentPlan" class="form-label">Amount to pay</label><select id="paymentPlan" class="form-select mb-3"><option value="full">Full payment / remaining balance - ${E(money(balanceCents/100))}</option><option value="half" ${r.payment_plan==='half'?'selected':''} ${halfCents<=0?'disabled':''}>50% reservation fee - ${E(money(halfCents/100))}</option></select><div class="alert alert-warning">${E(policy)}</div><label class="d-flex gap-2 mb-3"><input id="acceptPaymentPolicy" type="checkbox" class="form-check-input" ${r.policy_accepted_at?'checked':''} ${user.role==='guest'?'required':''}><span>I understand the cancellation policy.</span></label><label for="paymentType" class="form-label">Payment method</label><select id="paymentType" class="form-select"><option value="cash">Cash</option><option value="electronic" ${savedProvider!=='cash'?'selected':''}>E-payment</option></select><div id="electronicOptions" class="mt-3"><label for="paymentProvider" class="form-label">E-payment provider</label><select id="paymentProvider" class="form-select">${Object.entries(options).map(([key,o])=>`<option value="${E(key)}" ${key===savedProvider?'selected':''}>${E(o.label)}</option>`).join('')}</select><div id="paymentQr" class="payment-qr mt-3"></div><div id="paymentProofWrap" class="mt-3"><label for="paymentProof" class="form-label">GCash payment proof</label><input id="paymentProof" class="form-control" type="file" accept="image/jpeg,image/png,image/webp" required><p class="small text-muted mt-2">Upload a screenshot or receipt showing the successful GCash payment. Do not upload the resort QR or pending payment slip.</p></div></div><p id="cashInstructions" class="mt-3">Pay the amount due at reception and present this slip reference.</p><button class="btn btn-primary mt-3" id="savePaymentMethod" type="submit">Upload payment proof</button><p class="small text-muted mt-2">A system receipt will be available after payment is received and confirmed.</p></form></section>`:'';
 const content=`${Number(r.is_demo)?'<div class="demo-payment-label">DEMO - no real money received</div>':''}<div class="cash-slip-summary"><div><span class="eyebrow">${paid?'PAYMENT RECEIPT':'PAYMENT SLIP'}</span><h3>${E(r.reference)}</h3>${R360.badge(r.status)}</div><div class="cash-slip-amount"><span>${paid?'Amount paid':'Amount due'}</span><strong id="paymentAmountPreview">${E(money(r.amount))}</strong></div></div><p class="mt-3">${E(message)}</p><dl class="detail-grid"><div><dt>Booking</dt><dd>${E(r.booking)}</dd></div><div><dt>Guest</dt><dd>${E(r.guest)}</dd></div><div><dt>Room / cottage</dt><dd>${E(r.facility_name)}</dd></div><div><dt>Stay</dt><dd>${E(r.arrival)} to ${E(r.departure)}</dd></div><div><dt>Current booking balance</dt><dd>${E(money(r.balance))}</dd></div><div><dt>Saved payment method</dt><dd>${E(providerName)}</dd></div>${r.transaction_reference?`<div><dt>Transaction reference</dt><dd>${E(r.transaction_reference)}</dd></div>`:''}${r.received_at?`<div><dt>Received by</dt><dd>${E(r.received_by)}</dd></div><div><dt>Received at</dt><dd>${E(r.received_at)}</dd></div>`:''}</dl>${choice}${r.notes?`<p class="cash-slip-note">${E(r.notes)}</p>`:''}${r.cancelled_reason||r.void_reason?`<div class="alert alert-warning">${E(r.cancelled_reason||r.void_reason)}</div>`:''}<div id="cashError" class="alert alert-danger d-none" role="alert"></div>${manage?`<section class="cash-receive-box" id="paymentVerification"><h3>Verify received payment</h3><p>Saved method: <strong>${E(providerName)}</strong>. Check the actual cash received or the resort account transaction before confirming.</p><label class="d-flex gap-2 align-items-start"><input class="form-check-input" type="checkbox" id="cashReceivedCheck"><span>I verified receipt of <strong>${E(money(r.amount))}</strong> for this slip.</span></label><button class="btn btn-primary mt-3" id="receiveCash" disabled>Confirm payment received</button><details class="mt-3"><summary>Cancel this slip</summary><form id="cancelCashForm" class="mt-2"><label for="cashCancelReason" class="form-label">Reason</label><textarea id="cashCancelReason" class="form-control" maxlength="500" required></textarea><button type="submit" class="btn btn-outline-secondary mt-2">Cancel slip</button></form></details></section>`:''}`;
  const el=modal(paid?'Payment receipt':'Payment details',content,`${pending&&Number(r.has_payment_proof)?`<a class="btn btn-outline-secondary" href="api/index.php?route=payment-proof&id=${Number(r.id)}" target="_blank" rel="noopener">View submitted proof</a>`:''}${paid?`<a class="btn btn-outline-secondary" href="cash-slip.php?id=${Number(r.id)}" target="_blank" rel="noopener">View payment receipt</a>`:''}<button class="btn btn-light" data-bs-dismiss="modal">Close</button>`);
 let busy=false;
 const act=async data=>{
  if(busy)return;busy=true;let refreshed=false;
  el.querySelectorAll('button,input,select,textarea').forEach(x=>x.disabled=true);
  try{
   await R360.api('records','PATCH',data,{module:'cash_requests',id:r.id});
   R360.toast(data.action==='receive'?'Payment verified. Receipt updated.':data.action==='cancel'?'Payment slip cancelled.':data.transaction_reference?'Reference submitted for verification.':'Payment method saved.');
   await showCashSlip(r.id);refreshed=true;await refreshCashList();
  }catch(error){el.querySelector('#cashError').textContent=error.message;el.querySelector('#cashError').classList.remove('d-none');}
  finally{busy=false;if(!refreshed){el.querySelectorAll('button,input,select,textarea').forEach(x=>x.disabled=false);if(pending)renderChoice();if(manage)el.querySelector('#receiveCash').disabled=!el.querySelector('#cashReceivedCheck').checked;}}
 };
 function renderChoice(){
  const electronic=el.querySelector('#paymentType').value==='electronic';
   const provider=electronic?el.querySelector('#paymentProvider').value:'cash',option=options[provider];
  el.querySelector('#electronicOptions').hidden=!electronic;
  el.querySelector('#cashInstructions').hidden=electronic;
   el.querySelector('#paymentProof').required=electronic;
  el.querySelector('#savePaymentMethod').disabled=(electronic&&!option?.available)||selectedAmount()<=0;
    el.querySelector('#savePaymentMethod').textContent=electronic?(r.has_payment_proof?'Proof submitted':'Upload payment proof'):'Save payment method';
  el.querySelector('#paymentAmountPreview').textContent=money(selectedAmount());
  if(electronic)el.querySelector('#paymentQr').innerHTML=option?.available?`<div class="alert alert-primary" role="status"><strong>Exact amount to enter in ${E(option.label)}: ${E(money(selectedAmount()))}</strong><div class="small mt-1">The QR is static, so enter this amount in the payment app after scanning.</div><button type="button" class="btn btn-sm btn-outline-primary mt-2" id="copyPaymentAmount" data-amount="${(selectedAmount()).toFixed(2)}">Copy exact amount</button></div>${option.account_name?`<p>Account: <strong>${E(option.account_name)}</strong></p>`:''}<img src="${E(option.qr_path)}" alt="${E(option.label)} payment QR" width="280" height="280"><a href="${E(option.qr_path)}" download class="btn btn-outline-secondary mt-2">Download QR</a>`:'<div class="alert alert-info">The resort has not added its QR for this option yet. Contact reception or choose Cash.</div>';
  const copyAmount=el.querySelector('#copyPaymentAmount');
  if(copyAmount)copyAmount.onclick=async()=>{try{await navigator.clipboard.writeText(copyAmount.dataset.amount);copyAmount.textContent='Amount copied';}catch{copyAmount.textContent=`Copy ${copyAmount.dataset.amount} manually`;}};
 }
 if(pending){
  el.querySelector('#paymentPlan').onchange=renderChoice;
  el.querySelector('#paymentType').onchange=renderChoice;
  el.querySelector('#paymentProvider').onchange=renderChoice;
  el.querySelector('#paymentMethodForm').onsubmit=async event=>{
   event.preventDefault();if(busy)return;
    const provider=el.querySelector('#paymentType').value==='cash'?'cash':el.querySelector('#paymentProvider').value;
    const file=provider==='cash'?null:el.querySelector('#paymentProof').files[0];
    if(provider!=='cash'&&!file){el.querySelector('#cashError').textContent='Upload the successful GCash payment receipt.';el.querySelector('#cashError').classList.remove('d-none');return;}
   
   busy=true;let refreshed=false;el.querySelectorAll('button,input,select,textarea').forEach(x=>x.disabled=true);
   try{
       await R360.api('records','PATCH',{action:'select_method',provider,payment_plan:el.querySelector('#paymentPlan').value,transaction_reference:'',accept_policy:el.querySelector('#acceptPaymentPolicy').checked},{module:'cash_requests',id:r.id});
      if(provider!=='cash'&&file)await uploadCashPaymentProof('api/index.php',r.id,file,R360.csrf);
      R360.toast(provider==='cash'?'Payment method saved.':'Payment receipt submitted for verification.');
    await showCashSlip(r.id);refreshed=true;await refreshCashList();
   }catch(error){el.querySelector('#cashError').textContent=error.message;el.querySelector('#cashError').classList.remove('d-none');}
   finally{busy=false;if(!refreshed){el.querySelectorAll('button,input,select,textarea').forEach(x=>x.disabled=false);renderChoice();}}
  };
  renderChoice();
 }
 if(manage){
  const check=el.querySelector('#cashReceivedCheck'),receive=el.querySelector('#receiveCash');
  check.onchange=()=>receive.disabled=!check.checked;
  receive.onclick=()=>{if(check.checked)act({action:'receive',expected_amount:r.amount,expected_method:r.payment_method,expected_reference:r.transaction_reference});};
  el.querySelector('#cancelCashForm').onsubmit=event=>{event.preventDefault();act({action:'cancel',reason:el.querySelector('#cashCancelReason').value});};
 }
}
