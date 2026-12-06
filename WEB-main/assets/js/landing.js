'use strict';
// Reservations are handled in the signed-in workspace.
try {sessionStorage.removeItem('r360ReservationIntent');} catch {}
document.querySelectorAll('#publicNav a[href^="#"]').forEach(link=>link.addEventListener('click',()=>bootstrap.Collapse.getInstance(document.querySelector('#publicNav'))?.hide()));
document.querySelector('#landingLogout')?.addEventListener('click',async event=>{
 const button=event.currentTarget;button.disabled=true;
 try {await R360.api('logout','POST',{});location.href='home.php';}
 catch(error){const box=document.querySelector('#landingError');box.textContent=error.message;box.classList.remove('d-none');box.scrollIntoView({behavior:'smooth'});}
 finally {button.disabled=false;}
});

const landingHeader = document.querySelector('.landing-header');
const landingHero = document.querySelector('.hero-section');
if (landingHeader && landingHero && 'IntersectionObserver' in window) {
 const headerObserver = new IntersectionObserver(([entry]) => {
  landingHeader.classList.toggle('landing-header-solid', !entry.isIntersecting);
 }, {rootMargin: `-${landingHeader.offsetHeight}px 0px 0px 0px`});
 headerObserver.observe(landingHero);
}

const photoGallery = document.querySelector('.resort-photo-gallery');
if (photoGallery) {
 const slides = Array.from(photoGallery.querySelectorAll('.resort-photo-card'));
 const pagination = document.createElement('div');
 pagination.className = 'landing-gallery-pagination';
 pagination.setAttribute('role', 'group');
 pagination.setAttribute('aria-label', 'Resort photo navigation');
 const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
 const dots = slides.map((slide, index) => {
  const dot = document.createElement('button');
  dot.type = 'button';
  dot.setAttribute('aria-label', `Show photo ${index + 1} of ${slides.length}`);
  dot.addEventListener('click', () => {
   const left = slide.getBoundingClientRect().left - photoGallery.getBoundingClientRect().left + photoGallery.scrollLeft;
   photoGallery.scrollTo({left, behavior: reducedMotion.matches ? 'instant' : 'smooth'});
  });
  pagination.append(dot);
  return dot;
 });
 function updatePhotoPagination() {
  const galleryLeft = photoGallery.getBoundingClientRect().left;
  const closest = slides.reduce((best, slide, index) => {
   const distance = Math.abs(slide.getBoundingClientRect().left - galleryLeft);
   return distance < best.distance ? {index, distance} : best;
  }, {index: 0, distance: Infinity});
  dots.forEach((dot, index) => dot.setAttribute('aria-current', index === closest.index ? 'true' : 'false'));
 }
 photoGallery.after(pagination);
 photoGallery.addEventListener('scroll', updatePhotoPagination, {passive: true});
 window.addEventListener('resize', updatePhotoPagination, {passive: true});
 updatePhotoPagination();
}
