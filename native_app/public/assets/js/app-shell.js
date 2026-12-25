(()=>{'use strict';
const p=location.pathname;
const roles=(document.body.dataset.appRoles||'').split(',').filter(Boolean);
const authenticated=document.body.dataset.appAuth==='1';
const admin=roles.includes('admin');
const seeker=roles.includes('seeker');
const helper=roles.includes('helper');
document.body.classList.toggle('app-admin',admin);
const icons={
home:'<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
list:'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
plus:'<path d="M12 5v14M5 12h14"/>',
car:'<path d="m5 11 1.5-5h11L19 11M3 11h18v7H3zM6 18v2m12-2v2"/>',
users:'<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
shield:'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/>',
download:'<path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>',
login:'<path d="m10 17 5-5-5-5m5 5H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
user:'<path d="M15 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6m-3-3h6"/>'
};
const svg=n=>'<svg viewBox="0 0 24 24" aria-hidden="true">'+icons[n]+'</svg>';
const is=(suffix)=>p.endsWith(suffix);
let items=[];
if(admin){
 items=[['/index.php','خانه','home',false],['/admin/','داشبورد','home',p.includes('/admin/')&&!p.includes('reviews')&&!p.includes('users')],['/admin/reviews.php','بررسی‌ها','shield',p.includes('reviews')],['/admin/users.php','کاربران','users',p.includes('users')]];
}else if(authenticated){
 items=[['/index.php','خانه','home',p==='/index.php'||p.endsWith('/')]];
 if(seeker){
  items.push(['/requests/index.php','درخواست‌های من','list',p.includes('/requests/')&&!is('/create.php')]);
  items.push(['/requests/create.php','ثبت درخواست','plus',is('/create.php')]);
 }
 if(helper){
  items.push(['/helper/requests.php','حرکت‌ها','list',p.includes('/helper/')]);
  items.push(['/profile/vehicle.php','خودرو','car',p.includes('/profile/vehicle.php')]);
 }
}else{
 items=[['/index.php','خانه','home',p==='/index.php'||p.endsWith('/')],['/auth/login.php','ورود','login',p.includes('login.php')||p.includes('forgot-password')],['/auth/register.php','ثبت‌نام','user',p.includes('register.php')]];
}
const oldDock=document.querySelector('.app-dock');
if(oldDock)oldDock.remove();
document.querySelectorAll('.mobile-app-nav').forEach(el=>el.remove());
const dock=document.createElement('nav');
dock.className='app-dock';
dock.setAttribute('aria-label','ناوبری برنامه');
items.forEach(([href,label,ico,active])=>{
 const a=document.createElement('a');a.href=href;
 a.innerHTML=svg(ico)+'<span class="app-dock-label"></span>';
 a.querySelector('span').textContent=label;
 if(active)a.setAttribute('aria-current','page');
 dock.appendChild(a);
});
const oldInstall=document.getElementById('pwa-install-button');
let installBtn=null;
if(!oldInstall){
 installBtn=document.createElement('button');installBtn.type='button';installBtn.className='dock-install';installBtn.hidden=true;
 installBtn.innerHTML=svg('download')+'<span class="app-dock-label">نصب برنامه</span>';dock.appendChild(installBtn);
}
document.body.appendChild(dock);
let promptEvent=null;
const standalone=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
const isIOS=/iphone|ipad|ipod/i.test(navigator.userAgent)&&!window.MSStream;
const show=()=>{if(installBtn&&!standalone)installBtn.hidden=false};
addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;show()});
addEventListener('appinstalled',()=>{promptEvent=null;if(installBtn)installBtn.hidden=true});
const help=()=>{
 const wrap=document.createElement('div');wrap.className='app-install-modal';wrap.setAttribute('role','dialog');wrap.setAttribute('aria-modal','true');
 const steps=isIOS?'<ol><li>دکمه اشتراک‌گذاری را در مرورگر بزن.</li><li>«افزودن به صفحه اصلی» یا Add to Home Screen را انتخاب کن.</li><li>در پایان Add را بزن.</li></ol>':'<p>از منوی مرورگر گزینه Install app یا افزودن به صفحه اصلی را انتخاب کن.</p>';
 wrap.innerHTML='<section class="app-install-panel"><div class="app-install-panel-head"><div class="app-install-logo">پ</div><div><h2>نصب پرچم سرخ</h2><p>دسترسی سریع و نمایش تمام‌صفحه</p></div></div>'+steps+'<div class="app-install-actions"><button class="secondary" type="button">بستن</button><button type="button">متوجه شدم</button></div></section>';
 wrap.addEventListener('click',e=>{if(e.target===wrap||e.target.tagName==='BUTTON')wrap.remove()});document.body.appendChild(wrap);
};
const install=async()=>{
 if(promptEvent){promptEvent.prompt();try{await promptEvent.userChoice}catch(_){}promptEvent=null;if(installBtn)installBtn.hidden=true}
 else help();
};
if(installBtn)installBtn.addEventListener('click',install);
if(isIOS&&!standalone)show();
if('serviceWorker'in navigator&&(location.protocol==='https:'||location.hostname==='localhost'||location.hostname==='127.0.0.1'))addEventListener('load',()=>navigator.serviceWorker.register('/sw.js',{scope:'/'}).catch(()=>{}));
})();