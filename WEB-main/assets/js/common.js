'use strict';
const R360 = {
 csrf: document.querySelector('meta[name="csrf-token"]').content,
 esc(value) { return String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); },
 async api(route, method='GET', data=null, params={}, csrfRetry=false) {
  const url='api/index.php?'+new URLSearchParams({route,...params});
  const multipart=data instanceof FormData;
  let response;
  try {response=await fetch(url,{method,credentials:'same-origin',headers:{'Accept':'application/json',...(method!=='GET'?{...(!multipart?{'Content-Type':'application/json'}:{}),'X-CSRF-Token':this.csrf}:{})},...(data!==null?{body:multipart?data:JSON.stringify(data)}:{})});}
  catch {throw new Error('Connection interrupted. Check your network and try again.');}
  let result;try{result=await response.json();}catch{
   if(response.status===413)throw new Error('The server rejected the upload because it is too large. Try a smaller photo.');
   if(response.redirected)throw new Error('The request was redirected. Reload the page and sign in again before retrying.');
   throw new Error(`The server returned an invalid response (HTTP ${response.status}). Please try again or contact the resort.`);
  }
  if(!response.ok||!result.success){
   if(response.status===403&&result.message==='Security token expired. Reload the page.'&&!csrfRetry){
    try{
     const fresh=await fetch('api/index.php?route=csrf',{credentials:'same-origin',headers:{'Accept':'application/json'}});
     const token=await fresh.json();
     if(fresh.ok&&token.success&&token.data?.csrf){this.csrf=token.data.csrf;return this.api(route,method,data,params,true);}
    }catch{}
   }
   if(response.status===401&&!['login','register','reset'].includes(route)){location.href='login.php';}const error=new Error(result.message||'Request failed.');error.fields=result.errors||{};throw error;
  }
  return result.data;
 },
 toast(message){const el=document.querySelector('#appToast');el.querySelector('.toast-body').textContent=message;bootstrap.Toast.getOrCreateInstance(el).show();},
 async confirm(title,text='This change will be recorded in the activity log.'){return (await Swal.fire({title,text,icon:'question',showCancelButton:true,confirmButtonText:'Confirm',confirmButtonColor:'#246650'})).isConfirmed;},
 error(error){Swal.fire({title:'Unable to complete',text:error.message,icon:'error',confirmButtonColor:'#246650'});},
 money(value){return new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(value||0));},
 label(value){return String(value??'').replaceAll('_',' ').replace(/\b\w/g,c=>c.toUpperCase());},
 badge(value){return `<span class="status-badge status-${this.esc(value)}">${this.esc(this.label(value))}</span>`;}
};
