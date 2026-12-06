'use strict';
const resetFromLink=new URLSearchParams(location.hash.slice(1)).get('reset');
const resetLinkValid=typeof resetFromLink==='string'&&/^[a-f0-9]{64}$/.test(resetFromLink);
let authMode=resetLinkValid||new URLSearchParams(location.search).get('mode')==='reset'?'reset':new URLSearchParams(location.search).get('mode')==='register'?'register':'login';
let resetEmail='';
const authForm=document.querySelector('#authForm');
try {sessionStorage.removeItem('r360ReservationIntent');} catch {}

const authIcons={name:'person',email:'envelope',phone:'telephone',token:'key',code:'shield-check',password_confirmation:'lock'};
function authField(name,label,type='text',extra=''){
 return `<div class="mb-3"><label class="form-label" for="${name}">${label}</label><div class="auth-input"><i class="bi bi-${authIcons[name]}" aria-hidden="true"></i><input class="form-control form-control-lg" id="${name}" name="${name}" type="${type}" required ${extra}></div></div>`;
}
function authPasswordField(label,extra,showToggle){
 return `<div class="mb-3"><label class="form-label" for="password">${label}</label><div class="auth-password-field auth-input"><i class="bi bi-lock" aria-hidden="true"></i><input class="form-control form-control-lg" id="password" name="password" type="password" required ${extra}>${showToggle?'<button class="btn auth-password-toggle" type="button" id="togglePassword" aria-label="Show password" aria-controls="password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>':''}</div></div>`;
}
function renderAuth(){
 document.querySelectorAll('[data-auth]').forEach(b=>{
  const selected=b.dataset.auth===authMode;
  b.classList.toggle('active',selected);
  if(b.closest('.auth-tabs'))b.setAttribute('aria-pressed',String(selected));
 });
 document.querySelector('#authTitle').textContent=authMode==='register'?'Create your guest account':authMode==='forgot'?'Recover your account':['email_reset','reset'].includes(authMode)?'Choose a new password':'Make yourself at home.';
 document.querySelector('#authSubtitle').textContent=authMode==='register'?'Create an account to reserve and manage your stay.':authMode==='forgot'?'Enter the email address linked to your account.':['email_reset','reset'].includes(authMode)?'Enter your verification details to reset your password.':'Sign in to manage your stay or your workday.';
 document.querySelector('#forgotPasswordLink').hidden=authMode!=='login';
 document.querySelector('#resendCodeLink').hidden=authMode!=='email_reset';
 document.querySelector('#backToLoginLink').hidden=!['forgot','email_reset','reset'].includes(authMode);
 document.querySelector('#authError').classList.add('d-none');
 const hasPassword=['login','register','email_reset','reset'].includes(authMode);
 const pw=authPasswordField(authMode==='login'?'Password':'New password',`${authMode==='login'?'':'minlength="8"'} maxlength="72" autocomplete="${authMode==='login'?'current-password':'new-password'}"`,['login','email_reset','reset'].includes(authMode));
 const fields=(authMode==='register'?authField('name','Full name','text','maxlength="100" autocomplete="name"'):'')+
  (authMode==='reset'?authField('token','One-use reset code','text','minlength="64" maxlength="64" autocomplete="off"'):authField('email','Email address','email','maxlength="190" autocomplete="email"'))+
  (authMode==='register'?authField('phone','Contact number','tel','maxlength="40" autocomplete="tel"'):'')+
  (authMode==='email_reset'?authField('code','8-digit verification code','text','inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" autocomplete="one-time-code"'):'')+
  (hasPassword?pw:'')+(['email_reset','reset'].includes(authMode)?authField('password_confirmation','Confirm new password','password','minlength="8" maxlength="72" autocomplete="new-password"'):'');
 document.querySelector('#authFields').innerHTML=fields;
 document.querySelector('#togglePassword')?.addEventListener('click',event=>{
  const input=document.querySelector('#password'),button=event.currentTarget,visible=input.type==='text';
  input.type=visible?'password':'text';
  const confirmation=document.querySelector('#password_confirmation');if(confirmation)confirmation.type=input.type;
  button.setAttribute('aria-pressed',String(!visible));
  button.setAttribute('aria-label',visible?'Show password':'Hide password');
  button.innerHTML=`<i class="bi ${visible?'bi-eye':'bi-eye-slash'}" aria-hidden="true"></i>`;
 });
 document.querySelector('#authSubmit').textContent={login:'Sign in →',register:'Create guest account →',forgot:'Send verification code →',email_reset:'Verify code & reset password →',reset:'Reset password →'}[authMode];
 document.querySelector('#authNote').textContent=authMode==='forgot'?'If an active account uses that email, a verification code will be sent.':authMode==='email_reset'?'Enter the 8-digit code sent to your email. It expires in 30 minutes and works once.':authMode==='reset'?'Use the one-use reset code provided by an administrator.':authMode==='register'?'Use at least 8 characters for your password. Guest accounts can access only their own reservations.':'Secure access for guests and authorized resort staff.';
}
document.addEventListener('click',event=>{
 const button=event.target.closest('[data-auth]');
 if(!button)return;
 if(authMode==='email_reset')resetEmail=document.querySelector('#email')?.value||resetEmail;
 authMode=button.dataset.auth;
 renderAuth();
 if(authMode==='forgot'&&resetEmail)document.querySelector('#email').value=resetEmail;
});
authForm.addEventListener('submit',async event=>{
 event.preventDefault();
 const button=document.querySelector('#authSubmit');button.disabled=true;
 const mode=authMode;
 try{
  const fields=Object.fromEntries(new FormData(authForm));
  if(['email_reset','reset'].includes(mode)&&fields.password!==fields.password_confirmation)throw Error('Passwords do not match. Please confirm your new password.');
  const route=mode==='forgot'?'reset-request':mode==='email_reset'?'reset-email':mode;
  await R360.api(route,'POST',fields);
  if(mode==='login'){location.href='index.php';return;}
  if(mode==='forgot'){
   resetEmail=fields.email;authMode='email_reset';renderAuth();document.querySelector('#email').value=resetEmail;
   R360.toast('If an active account uses that email, a verification code has been sent.');
   return;
  }
  R360.toast(mode==='register'?'Account created. Sign in to book your stay.':'Password updated. Sign in with your new password.');
  authMode='login';renderAuth();
  if(mode==='register'||mode==='email_reset')document.querySelector('#email').value=fields.email;
 }catch(error){
  const box=document.querySelector('#authError');box.textContent=error.message;box.classList.remove('d-none');
 }finally{
  button.disabled=false;
 }
});
renderAuth();
if(resetLinkValid){document.querySelector('#token').value=resetFromLink;history.replaceState(null,'',location.pathname+location.search);}
