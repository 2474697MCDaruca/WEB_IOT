'use strict';
async function showDemoPayment(r){
 const total=Math.round(Number(r.booking_total)*100),paid=Math.round(Number(r.paid)*100),balance=total-paid;
 const half=Math.min(balance,Math.max(0,Math.ceil(total/2)-paid));
 const content=`<h3>${E(r.booking)} - ${E(r.facility_name)}</h3><p>${E(r.arrival)} to ${E(r.departure)}</p><label for="demoPlan" class="form-label">Amount to pay</label><select id="demoPlan" class="form-select"><option value="full">Full payment / balance - ${E(money(balance/100))}</option><option value="half" ${half<=0?'disabled':''}>50% reservation fee - ${E(money(half/100))}</option></select><label for="demoMethod" class="form-label mt-3">Payment method</label><select id="demoMethod" class="form-select"><option value="cash">Cash</option><option value="electronic">E-payment</option></select><div id="demoProviderWrap" hidden><label for="demoProvider" class="form-label mt-3">E-payment provider</label><select id="demoProvider" class="form-select"><option value="gcash">GCash</option><option value="maya">Maya</option><option value="bank">Bank account</option></select></div><div class="payment-qr mt-3" id="demoPaymentPanel" role="status"></div><div id="demoProofWrap" hidden><label for="demoProof" class="form-label mt-3">Payment screenshot / proof</label><input type="file" id="demoProof" class="form-control" accept="image/*"><small>JPG, PNG or WebP, up to 2 MB. Use a sample image for this demo; no real payment is needed.</small></div><div class="alert alert-warning mt-3">The reservation fee (50% of the booking total) is non-refundable if you cancel your reservation. For a full payment, contact the resort about the remaining amount. Resort-initiated cancellations are handled separately by reception.</div><label class="d-flex gap-2"><input type="checkbox" id="demoPolicy" class="form-check-input"><span>I understand the cancellation policy and that no real money will be transferred.</span></label><button class="btn btn-primary mt-3" id="completeGuestDemo" disabled>Complete demo payment</button><div id="demoPaymentError" class="alert alert-danger mt-3 d-none" role="alert"></div>`;
 const el=modal('Payment details - Demo',content,'<button class="btn btn-light" data-bs-dismiss="modal">Close</button>');
 const panel=el.querySelector('#demoPaymentPanel'),method=el.querySelector('#demoMethod'),provider=el.querySelector('#demoProvider'),plan=el.querySelector('#demoPlan'),button=el.querySelector('#completeGuestDemo'),policy=el.querySelector('#demoPolicy');
 let version=0,current=null,busy=false,chain=Promise.resolve(),polling=false;
 const active=()=>el.querySelector('#demoPaymentPanel')===panel&&panel.isConnected;
 const showError=error=>{if(!active())return;const box=el.querySelector('#demoPaymentError');box.textContent=error.message;box.classList.remove('d-none');};
 const refreshButton=()=>{button.disabled=busy||!current||!policy.checked;};
 async function generate(){
  const mine=++version;current=null;refreshButton();el.querySelector('#demoPaymentError').classList.add('d-none');
  const electronic=method.value==='electronic';el.querySelector('#demoProofWrap').hidden=!electronic;el.querySelector('#demoProof').value='';el.querySelector('#demoProviderWrap').hidden=!electronic;
  panel.textContent=electronic?'Generating your unique demo QR...':'Preparing cash payment simulation...';
  const payload={id:r.id,provider:electronic?provider.value:'cash',payment_plan:plan.value};
  chain=chain.catch(()=>{}).then(async()=>{
   if(mine!==version||!active())return;
   try{
    const result=await R360.api('demo-start','POST',payload);
    if(mine!==version||!active())return;
    current=result;const url=new URL(result.path,location.href).href;
    panel.innerHTML=`<p><strong>${E(money(result.amount))}</strong><br>Demo transaction: ${E(result.reference)}<br>Expires: ${E(result.expires_at)} (Manila time)</p>`;
    if(electronic){
     const qr=qrcode(0,'M');qr.addData(url);qr.make();
     panel.insertAdjacentHTML('beforeend',qr.createSvgTag({cellSize:5,margin:20,scalable:true})+`<p class="mt-2">Unique to this payment attempt. Generating another QR replaces the previous one.</p>`);
    }else panel.insertAdjacentHTML('beforeend','<p>This simulates receiving cash. No actual cash receipt is being recorded.</p>');
    refreshButton();
   }catch(error){if(mine===version){panel.textContent='Unable to prepare payment.';showError(error);}}
  });
 }
 method.onchange=generate;provider.onchange=generate;plan.onchange=generate;policy.onchange=refreshButton;
 button.onclick=async()=>{
  if(!current||busy||!policy.checked)return;busy=true;refreshButton();method.disabled=provider.disabled=plan.disabled=true;
  try{if(method.value==='electronic')await uploadDemoProof('api/index.php',current.token,el.querySelector('#demoProof').files[0],R360.csrf);await R360.api('demo-complete','POST',{token:current.token,accept_policy:true});if(active()){clearInterval(timer);await showCashSlip(r.id);await refreshCashList();R360.toast('Demo payment received. No real money was charged.');}}
  catch(error){showError(error);}
  finally{busy=false;if(active()){method.disabled=provider.disabled=plan.disabled=false;refreshButton();}}
 };
 const timer=setInterval(async()=>{
  if(!active()){clearInterval(timer);return;}if(polling||busy)return;polling=true;
  try{const latest=await R360.api('records','GET',null,{module:'cash_requests',id:r.id});if(active()&&latest.status!=='pending'){clearInterval(timer);await showCashSlip(r.id);await refreshCashList();}}
  catch(error){/* Keep the controls available during a temporary network failure. */}
  finally{polling=false;}
 },3000);
 el.addEventListener('hidden.bs.modal',()=>{version++;clearInterval(timer);},{once:true});
 await generate();
}
