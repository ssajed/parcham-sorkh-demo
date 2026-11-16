(() => {
'use strict';
const form=document.getElementById('request-form'); if(!form)return;
const steps=[...document.querySelectorAll('.form-step')], indicators=[...document.querySelectorAll('[data-step-indicator]')];
const nextButton=document.getElementById('next-button'), previousButton=document.getElementById('previous-button'), submitButton=document.getElementById('submit-button');
const stepCount=document.getElementById('step-count'), alertBox=document.getElementById('form-alert'), returnPanel=document.getElementById('return-panel'), toast=document.getElementById('toast');
let currentStep=1,toastTimer;
const field=name=>form.elements.namedItem(name), value=name=>(field(name)?.value||'').trim(), isRoundTrip=()=>field('journey_type').value==='round_trip';
function showToast(message){toast.textContent=message;toast.classList.add('visible');window.clearTimeout(toastTimer);toastTimer=window.setTimeout(()=>toast.classList.remove('visible'),3600)}
function showAlert(message){alertBox.textContent=message;alertBox.hidden=false}
function clearAlert(){alertBox.hidden=true;alertBox.textContent=''}
function syncJourneyType(){
 document.querySelectorAll('.journey-option').forEach(option=>option.classList.toggle('selected',option.querySelector('input').checked));
 returnPanel.hidden=!isRoundTrip();
 ['back_origin_city','back_destination_city','back_date','back_time','back_people'].forEach(name=>field(name).required=isRoundTrip());
}
function setStep(step){
 currentStep=step;steps.forEach(item=>item.classList.toggle('active',Number(item.dataset.step)===step));
 indicators.forEach(item=>{const n=Number(item.dataset.stepIndicator);item.classList.toggle('active',n===step);item.classList.toggle('done',n<step)});
 stepCount.textContent='مرحله '+step+' از ۳';previousButton.hidden=step===1;nextButton.hidden=step===3;submitButton.hidden=step!==3;clearAlert();if(step===3)renderReview();
}
function validateCurrentStep(){
 const active=steps.find(item=>Number(item.dataset.step)===currentStep), required=[...active.querySelectorAll('[required]')].filter(input=>!input.disabled);
 for(const input of required){if(!input.value.trim()){input.focus();showAlert('لطفاً فیلدهای ستاره‌دار را کامل کن.');return false}if(!input.checkValidity()){input.focus();showAlert('یکی از اطلاعات واردشده معتبر نیست. لطفاً آن را بررسی کن.');return false}}
 if(currentStep===2){
  const out=new Date(value('out_date')+'T'+value('out_time'));
  if(Number.isNaN(out.getTime())||out<=new Date()){field('out_date').focus();showAlert('زمان حرکت رفت باید در آینده باشد.');return false}
  if(isRoundTrip()){const back=new Date(value('back_date')+'T'+value('back_time'));if(Number.isNaN(back.getTime())||back<=out){field('back_date').focus();showAlert('زمان حرکت برگشت باید بعد از زمان حرکت رفت باشد.');return false}}
 }
 return true;
}
function faDate(dateValue){if(!dateValue)return '—';const date=new Date(dateValue+'T12:00:00');return new Intl.DateTimeFormat('fa-IR',{year:'numeric',month:'long',day:'numeric'}).format(date)}
function escapeHtml(input){return String(input).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]))}
function movementCard(title,prefix){
 const origin=value(prefix+'_origin_city'),destination=value(prefix+'_destination_city'),originArea=value(prefix+'_origin_area'),destinationArea=value(prefix+'_destination_area');
 const areaText=(city,area)=>area?city+'، '+area:city;
 return '<article class="review-card"><div class="review-card-head"><strong>'+title+'</strong><span>حرکت مستقل</span></div><div class="review-route"><div class="review-place"><small>مبدأ</small><strong>'+escapeHtml(areaText(origin,originArea))+'</strong></div><div class="review-arrow">←</div><div class="review-place"><small>مقصد</small><strong>'+escapeHtml(areaText(destination,destinationArea))+'</strong></div></div><div class="review-meta"><span>تاریخ: <b>'+faDate(value(prefix+'_date'))+'</b></span><span>ساعت: <b>'+escapeHtml(value(prefix+'_time'))+'</b></span><span>همراهان: <b>'+escapeHtml(value(prefix+'_people'))+' نفر</b></span></div></article>';
}
function renderReview(){let html=movementCard('حرکت رفت','out');if(isRoundTrip())html+=movementCard('حرکت برگشت','back');const notes=value('notes');if(notes)html+='<p class="review-notes"><b>توضیحات:</b> '+escapeHtml(notes)+'</p>';document.getElementById('review-content').innerHTML=html}
document.querySelectorAll('input[name="journey_type"]').forEach(radio=>radio.addEventListener('change',syncJourneyType));
nextButton.addEventListener('click',()=>{if(!validateCurrentStep())return;setStep(Math.min(3,currentStep+1));document.getElementById('form-title').scrollIntoView({behavior:'smooth',block:'start'})});
previousButton.addEventListener('click',()=>setStep(Math.max(1,currentStep-1)));
form.addEventListener('submit',event=>{event.preventDefault();showToast('این پیش‌نمایش به پایگاه داده متصل نیست؛ ثبت واقعی در مرحله اتصال Backend فعال می‌شود.')});
field('out_origin_city').addEventListener('change',()=>{if(isRoundTrip()&&!value('back_destination_city'))field('back_destination_city').value=value('out_origin_city')});
field('out_destination_city').addEventListener('change',()=>{if(isRoundTrip()&&!value('back_origin_city'))field('back_origin_city').value=value('out_destination_city')});
syncJourneyType();setStep(1);

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
 navigator.serviceWorker.register('../sw.js').catch(() => {});
}
})();