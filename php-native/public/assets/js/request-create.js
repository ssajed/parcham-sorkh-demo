(() => {
'use strict';
const form=document.getElementById('request-form');
if(!form)return;
const steps=[...document.querySelectorAll('.form-step')];
const indicators=[...document.querySelectorAll('[data-step-indicator]')];
const nextButton=document.getElementById('next-button');
const previousButton=document.getElementById('previous-button');
const submitButton=document.getElementById('submit-button');
const stepCount=document.getElementById('step-count');
const alertBox=document.getElementById('form-alert');
const toast=document.getElementById('toast');
let currentStep=1;
let toastTimer;
const field=name=>form.elements.namedItem(name);
const value=name=>(field(name)?.value||'').trim();
const selected=()=>[...form.querySelectorAll('input[name="movement_types[]"]:checked')].map(input=>input.value);
const hasOut=()=>selected().includes('out');
const hasBack=()=>selected().includes('back');
const maps={out:null,back:null};
const markers={out:null,back:null};
const mapCenter=[38.2498,48.2933];
const addressCache=new Map();
const addressTimers={out:null,back:null};
const addressRequestIds={out:0,back:0};

function showToast(message){toast.textContent=message;toast.classList.add('visible');window.clearTimeout(toastTimer);toastTimer=window.setTimeout(()=>toast.classList.remove('visible'),4200)}
function showAlert(message){alertBox.textContent=message;alertBox.hidden=false}
function clearAlert(){alertBox.hidden=true;alertBox.textContent=''}
function syncMovements(){
 document.querySelectorAll('.journey-option').forEach(option=>{
  const input=option.querySelector('input');
  option.classList.toggle('selected',input.checked);
 });
 document.getElementById('out-editor').hidden=!hasOut();
 document.getElementById('back-editor').hidden=!hasBack();
 ['out_destination','out_date_display','out_time_display','out_people'].forEach(name=>field(name).required=hasOut());
 ['back_origin','back_date_display','back_time_display','back_people'].forEach(name=>field(name).required=hasBack());
}
function loadLeafletFallback(){
 if(window.L)return Promise.resolve();
 if(window.__leafletFallbackPromise)return window.__leafletFallbackPromise;
 window.__leafletFallbackPromise=new Promise((resolve,reject)=>{
  const script=document.createElement('script');
  script.src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
  script.onload=()=>window.L?resolve():reject(new Error('Leaflet unavailable'));
  script.onerror=()=>reject(new Error('Leaflet CDN unavailable'));
  document.head.appendChild(script);
 });
 return window.__leafletFallbackPromise;
}
function initializeMap(kind){
 if(maps[kind]){maps[kind].invalidateSize();return;}
 const element=document.getElementById(kind+'-map');
 if(!element)return;
 if(!window.L){
  element.innerHTML='<div class="map-load-error"><strong>کتابخانه نقشه بارگذاری نشد.</strong><span>در حال تلاش برای اتصال به منبع جایگزین…</span></div>';
  loadLeafletFallback().then(()=>initializeMap(kind)).catch(()=>{
   element.innerHTML='<div class="map-load-error"><strong>نقشه در دسترس نیست.</strong><span>اتصال اینترنت یا دسترسی به سرویس نقشه را بررسی کن.</span><button type="button" class="map-retry">تلاش دوباره</button></div>';
   element.querySelector('.map-retry')?.addEventListener('click',()=>{element.innerHTML='';initializeMap(kind)});
  });
  return;
 }
 const map=L.map(element,{scrollWheelZoom:false}).setView(mapCenter,13);
 const attribution='© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
 let fallbackStarted=false;
 const primary=L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution});
 primary.addTo(map);
 let tileErrors=0;
 primary.on('tileerror',()=>{
  tileErrors++;
  if(tileErrors>=3&&!fallbackStarted){
   fallbackStarted=true;
   const fallback=L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',{maxZoom:19,attribution});
   fallback.addTo(map);
   primary.setOpacity(0);
   fallback.on('tileerror',()=>showToast('بارگذاری نقشه ممکن نیست؛ دسترسی اینترنت را بررسی کن.'));
  }
 });
 map.setMaxBounds([[38.13,48.13],[38.36,48.47]]);
 map.on('click',event=>{
  const {lat,lng}=event.latlng;
  if(markers[kind])markers[kind].setLatLng(event.latlng);
  else markers[kind]=L.marker(event.latlng).addTo(map);
  field(kind+'_lat').value=lat.toFixed(6);
  field(kind+'_lng').value=lng.toFixed(6);
  const status=document.getElementById(kind+'-coordinates');
  status.textContent='نقطه انتخاب شد؛ در حال دریافت نشانی…';
  const labelField=kind==='out'?field('out_origin_label'):field('back_destination_label');
  if(!labelField){showToast('کادر نشانی این حرکت پیدا نشد؛ صفحه را تازه‌سازی کن.');return;}
  labelField.value='';
  window.clearTimeout(addressTimers[kind]);
  const requestId=++addressRequestIds[kind];
  addressTimers[kind]=window.setTimeout(async()=>{
   try{
    const key=lat.toFixed(5)+','+lng.toFixed(5);
    let address=addressCache.get(key);
    if(!address){
     const response=await fetch('../api/reverse-geocode.php?lat='+encodeURIComponent(lat.toFixed(6))+'&lon='+encodeURIComponent(lng.toFixed(6)),{headers:{'Accept':'application/json'}});
     if(!response.ok)throw new Error('Reverse geocoding failed');
     const data=await response.json();
     if(!data.address)throw new Error('Address not found');
     address=data.address;
     addressCache.set(key,address);
    }
    if(requestId!==addressRequestIds[kind])return;
    labelField.value=address;
    status.textContent='نشانی نقطه انتخاب‌شده: '+address;
   }catch(error){
    if(requestId!==addressRequestIds[kind])return;
    status.textContent='نشانی خودکار دریافت نشد؛ مختصات: '+lat.toFixed(5)+'، '+lng.toFixed(5);
    showToast('دریافت نشانی ممکن نشد؛ می‌توانی نشانی را دستی وارد کنی.');
   }
  },450);
 });
 maps[kind]=map;
}
function setStep(step){
 currentStep=step;
 steps.forEach(item=>item.classList.toggle('active',Number(item.dataset.step)===step));
 indicators.forEach(item=>{
  const n=Number(item.dataset.stepIndicator);
  item.classList.toggle('active',n===step);
  item.classList.toggle('done',n<step);
 });
 stepCount.textContent='مرحله '+step+' از ۳';
 previousButton.hidden=step===1;
 nextButton.hidden=step===3;
 submitButton.hidden=step!==3;
 clearAlert();
 if(step===2){
  if(hasOut())initializeMap('out');
  if(hasBack())initializeMap('back');
 }
 if(step===3)renderReview();
}
function validateCurrentStep(){
 if(currentStep===1&&!selected().length){showAlert('حداقل یکی از گزینه‌های رفت یا برگشت را انتخاب کن.');return false;}
 if(currentStep!==2)return true;
 for(const kind of selected()){
  const prefix=kind==='out'?'out':'back';
  const required=kind==='out'?['out_destination','out_date_display','out_time_display','out_people']:['back_origin','back_date_display','back_time_display','back_people'];
  for(const name of required){const input=field(name);if(!input.value.trim()||!input.checkValidity()){input.focus();showAlert('لطفاً اطلاعات زمان، تعداد افراد و نقطه ثابت حرکت '+(kind==='out'?'رفت':'برگشت')+' را کامل کن.');return false;}}
  if(!field(prefix+'_lat').value||!field(prefix+'_lng').value){document.getElementById(prefix+'-map').scrollIntoView({behavior:'smooth',block:'center'});showAlert('برای حرکت '+(kind==='out'?'رفت':'برگشت')+' یک نقطه روی نقشه انتخاب کن.');return false;}
  const addressField=kind==='out'?field('out_origin_label'):field('back_destination_label');
  if(!addressField.value.trim()){
   addressField.focus();
   showAlert('نشانی '+(kind==='out'?'مبدأ رفت':'مقصد برگشت')+' هنوز دریافت نشده است. چند لحظه صبر کن یا نشانی را دستی وارد کن.');
   return false;
  }
  const dateISO=window.ParchamDateTime?.parseJalali(value(prefix+'_date_display'));
  const time24=window.ParchamDateTime?.parseTime(value(prefix+'_time_display'));
  if(!dateISO){field(prefix+'_date_display').focus();showAlert('تاریخ را به شمسی و با قالب سال/ماه/روز وارد کن؛ نمونه: ۱۴۰۵/۰۸/۲۵.');return false;}
  if(!time24){field(prefix+'_time_display').focus();showAlert('ساعت را با قالب ۲۴ ساعته وارد کن؛ نمونه: ۱۴:۳۰.');return false;}
  field(prefix+'_date').value=dateISO;
  field(prefix+'_time').value=time24;
  const dateTime=new Date(dateISO+'T'+time24+':00+03:30');
  if(Number.isNaN(dateTime.getTime())||dateTime<=new Date()){field(prefix+'_date_display').focus();showAlert('تاریخ و ساعت حرکت باید در آینده باشد.');return false;}
 }
 if(hasOut()&&hasBack()){
  const out=new Date(value('out_date')+'T'+value('out_time')+':00+03:30');
  const back=new Date(value('back_date')+'T'+value('back_time')+':00+03:30');
  if(back<=out){field('back_date_display').focus();showAlert('زمان حرکت برگشت باید بعد از حرکت رفت باشد.');return false;}
 }
 return true;
}
function faDate(dateValue){
 if(!dateValue)return '—';
 return window.ParchamDateTime?.formatJalali(dateValue)||'—';
}
function escapeHtml(input){return String(input).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));}
function routeCard(title,kind){
 const isOut=kind==='out';
 const origin=isOut?(value('out_origin_label')||'نقطه انتخاب‌شده روی نقشه') : value('back_origin');
 const destination=isOut?value('out_destination'):(value('back_destination_label')||'نقطه انتخاب‌شده روی نقشه');
 const prefix=kind;
 return '<article class="review-card"><div class="review-card-head"><strong>'+title+'</strong><span>حرکت مستقل</span></div><div class="review-route"><div class="review-place"><small>مبدأ</small><strong>'+escapeHtml(origin)+'</strong></div><div class="review-arrow">←</div><div class="review-place"><small>مقصد</small><strong>'+escapeHtml(destination)+'</strong></div></div><div class="review-meta"><span>تاریخ: <b>'+faDate(value(prefix+'_date'))+'</b></span><span>ساعت: <b>'+escapeHtml(window.ParchamDateTime?.formatTime(value(prefix+'_time'))||value(prefix+'_time'))+'</b></span><span>افراد: <b>'+escapeHtml(value(prefix+'_people'))+' نفر</b></span></div></article>';
}
function renderReview(){
 let html='';
 if(hasOut())html+=routeCard('حرکت رفت','out');
 if(hasBack())html+=routeCard('حرکت برگشت','back');
 const notes=value('notes');
 if(notes)html+='<p class="review-notes"><b>توضیحات:</b> '+escapeHtml(notes)+'</p>';
 document.getElementById('review-content').innerHTML=html;
}
document.querySelectorAll('input[name="movement_types[]"]').forEach(input=>input.addEventListener('change',syncMovements));
nextButton.addEventListener('click',()=>{
 if(!validateCurrentStep())return;
 setStep(Math.min(3,currentStep+1));
 document.getElementById('form-title').scrollIntoView({behavior:'smooth',block:'start'});
});
previousButton.addEventListener('click',()=>setStep(Math.max(1,currentStep-1)));
form.addEventListener('submit',event=>{
 event.preventDefault();
 showToast('این پیش‌نمایش به پایگاه داده متصل نیست؛ ثبت واقعی پس از پیاده‌سازی Backend فعال می‌شود.');
});
syncMovements();
setStep(1);
if('serviceWorker' in navigator&&(location.protocol==='https:'||location.hostname==='localhost'||location.hostname==='127.0.0.1')){
 navigator.serviceWorker.register('../sw.js').catch(()=>{});
}
})();