'use strict';
document.querySelectorAll('[data-rating]').forEach(star=>star.addEventListener('click',event=>{
 event.preventDefault();
 const rating=Number(star.dataset.rating);
 document.getElementById('feedbackRating').value=String(rating);
 document.querySelectorAll('[data-rating]').forEach(item=>{
  const selected=Number(item.dataset.rating);
  item.classList.toggle('active',selected<=rating);
  item.textContent=selected<=rating?'\u2605':'\u2606';
  item.setAttribute('aria-checked',String(selected===rating));
 });
}));

document.querySelector('form')?.addEventListener('submit',event=>{
 if(Number(document.getElementById('feedbackRating').value)<1){
  event.preventDefault();
  document.querySelector('[data-rating]').focus();
  alert('Please select a star rating before sending your feedback.');
 }
});