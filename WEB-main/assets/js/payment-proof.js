'use strict';
async function compactPaymentScreenshot(file){
 const supported=['image/jpeg','image/png','image/webp'].includes(file.type);
 if(file.size<=700*1024&&supported)return file;
 if(typeof createImageBitmap!=='function')throw Error('Please choose a JPG, PNG or WebP image under 700 KB.');
 let bitmap;try{bitmap=await createImageBitmap(file);}catch{throw Error('This picture format is not supported by this browser. Please choose a JPG, PNG, or WebP image.');}
 try{
  let scale=Math.min(1,1400/Math.max(bitmap.width,bitmap.height));
  for(let round=0;round<5;round++){
   const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
   const context=canvas.getContext('2d');context.fillStyle='#fff';context.fillRect(0,0,canvas.width,canvas.height);context.drawImage(bitmap,0,0,canvas.width,canvas.height);
   for(const quality of [.82,.72,.62]){
    const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',quality));
    if(blob&&blob.size<=700*1024)return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.jpg',{type:'image/jpeg'});
   }
   scale*=.8;
  }
 }finally{bitmap.close?.();}
 throw Error('This screenshot is still too large after compression. Please choose a smaller image.');
}
async function uploadDemoProof(endpoint,token,file,csrf){
 if(!file)throw Error('Please upload proof of payment.');
 file=await compactPaymentScreenshot(file);const data=new FormData();data.append('token',token);data.append('proof',file,file.name);
 const response=await fetch(endpoint+'?route=demo-proof',{method:'POST',headers:{'X-CSRF-Token':csrf},body:data});
 const result=await response.json();if(!response.ok||!result.success)throw Error(result.message||'Unable to upload screenshot.');
}
async function uploadCashPaymentProof(endpoint,id,file,csrf){
 if(!file)throw Error('Please upload a screenshot of your payment.');
 file=await compactPaymentScreenshot(file);const data=new FormData();data.append('id',String(id));data.append('proof',file,file.name);
 const response=await fetch(endpoint+'?route=payment-proof',{method:'POST',headers:{'X-CSRF-Token':csrf},body:data});
 const raw=await response.text(),jsonStart=raw.indexOf('{"success":');
 let result;try{if(jsonStart<0)throw Error('No JSON response');result=JSON.parse(raw.slice(jsonStart).trim());}catch{throw Error('The payment server returned an unreadable response while saving the screenshot. Please try again shortly.');}
 if(!response.ok||!result.success)throw Error(result.message||'Unable to upload payment screenshot.');
}
