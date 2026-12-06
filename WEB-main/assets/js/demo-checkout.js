'use strict';
(async()=>{
 const token=new URLSearchParams(location.hash.slice(1)).get('token')||'';
 const box=document.querySelector('#demoCheckout'),errorBox=document.querySelector('#demoError'),form=document.querySelector('#demoPayForm');
 const call=async(route,data)=>{const response=await fetch('index.php?route='+route,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(data)});const body=await response.json();if(!response.ok||!body.success)throw Error(body.message||'Unable to load demo payment.');return body.data;};
 try{
  const d=await call('demo-inspect',{token});
  box.textContent=`${d.provider.toUpperCase()} simulation | ${d.reference} | PHP ${Number(d.amount).toFixed(2)} | ${d.state}`;
  if(d.state==='paid'){box.textContent+=' - Demo payment already received. No real money was charged. Return to the guest portal for your demo receipt.';return;}
  if(d.state!=='pending')throw Error('This QR has expired or was replaced. Generate a new QR in the guest portal.');
  form.hidden=false;document.querySelector('#demoProofWrap').hidden=d.provider==='cash';
  form.onsubmit=async event=>{event.preventDefault();const button=document.querySelector('#demoComplete');button.disabled=true;errorBox.textContent='';try{if(d.provider!=='cash')await uploadDemoProof('index.php',token,document.querySelector('#demoProof').files[0],document.querySelector('meta[name="csrf-token"]').content);await call('demo-complete',{token,accept_policy:document.querySelector('#demoAcknowledge').checked});form.hidden=true;box.textContent='Demo payment received. No real money was charged. Your guest and admin portals will update automatically. The demo receipt is available in the guest portal.';}catch(error){errorBox.textContent=error.message;button.disabled=false;}};
 }catch(error){errorBox.textContent=error.message;form.hidden=true;}
})();
