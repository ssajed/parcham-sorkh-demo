(()=>{'use strict';
const p=location.pathname;
const roles=(document.body.dataset.appRoles||'').split(',').filter(Boolean);
const authenticated=document.body.dataset.appAuth==='1';
const admin=roles.includes('admin');
const seeker=roles.includes('seeker');
const helper=roles.includes('helper');
const requestedPanel=new URLSearchParams(location.search).get('panel');
const helperPanel=p.startsWith('/helper/')||(p==='/profile/vehicle.php'&&(requestedPanel==='helper'||(requestedPanel!=='seeker'&&helper&&!seeker)))||(p==='/index.php'&&helper&&!seeker);
const seekerPanel=p.startsWith('/requests/')||(p==='/profile/vehicle.php'&&!helperPanel)||(p==='/index.php'&&!helperPanel&&seeker);
document.body.classList.toggle('app-admin',admin);
document.body.classList.toggle('app-helper-panel',authenticated&&!admin&&helperPanel);
document.body.classList.toggle('app-seeker-panel',authenticated&&!admin&&seekerPanel);
const icons={
home:'<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
list:'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
plus:'<path d="M12 5v14M5 12h14"/>',
car:'<path d="m5 11 1.5-5h11L19 11M3 11h18v7H3zM6 18v2m12-2v2"/>',
users:'<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
shield:'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/>',
download:'<path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>',
login:'<path d="m10 17 5-5-5-5m5 5H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
user:'<path d="M15 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6m-3-3h6"/>',
profile:'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
bell:'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>'
};
const svg=n=>'<svg viewBox="0 0 24 24" aria-hidden="true">'+icons[n]+'</svg>';
const is=(suffix)=>p.endsWith(suffix);
let items=[];
if(admin){
 items=[['/index.php','\u062e\u0627\u0646\u0647','home',false],['/admin/','\u062f\u0627\u0634\u0628\u0648\u0631\u062f','home',p.includes('/admin/')&&!p.includes('reviews')&&!p.includes('users')],['/admin/reviews.php','\u0628\u0631\u0631\u0633\u06cc‌\u0647\u0627','shield',p.includes('reviews')],['/admin/users.php','\u06a9\u0627\u0631\u0628\u0631\u0627\u0646','users',p.includes('users')]];
}else if(authenticated){
 if(helperPanel){
  items=[['/index.php','\u062e\u0627\u0646\u0647','home',p==='/index.php'],['/helper/requests.php','\u062d\u0631\u06a9\u062a‌\u0647\u0627\u06cc \u0642\u0627\u0628\u0644 \u0647\u0645\u0631\u0627\u0647\u06cc','list',p.includes('/helper/')],['/profile/vehicle.php?panel=helper','\u062e\u0648\u062f\u0631\u0648 \u0645\u0646','car',p.includes('/profile/vehicle.php')], [seeker?'/requests/index.php':'/index.php','\u067e\u0646\u0644 \u0647\u0645\u0631\u0627\u0647‌\u062c\u0648','users',false]];
 }else if(seekerPanel){
  items=[['/index.php','\u062e\u0627\u0646\u0647','home',p==='/index.php'],['/requests/index.php','\u062f\u0631\u062e\u0648\u0627\u0633\u062a‌\u0647\u0627\u06cc \u0645\u0646','list',p==='/requests/index.php'],['/requests/create.php','\u062b\u0628\u062a \u062f\u0631\u062e\u0648\u0627\u0633\u062a','plus',p.endsWith('/create.php')], [helper?'/helper/requests.php':'/index.php','\u067e\u0646\u0644 \u0647\u0645\u0631\u0627\u0647‌\u06cc\u0627\u0631','car',false]];
 }else{
  items=[['/index.php','\u062e\u0627\u0646\u0647','home',p==='/index.php']];
  if(seeker)items.push(['/requests/index.php','\u067e\u0646\u0644 \u0647\u0645\u0631\u0627\u0647‌\u062c\u0648','users',false]);
  if(helper)items.push(['/helper/requests.php','\u067e\u0646\u0644 \u0647\u0645\u0631\u0627\u0647‌\u06cc\u0627\u0631','car',false]);
 }
}else{
 items=[['/index.php','\u062e\u0627\u0646\u0647','home',p==='/index.php'||p.endsWith('/')],['/auth/login.php','\u0648\u0631\u0648\u062f','login',p.includes('login.php')||p.includes('forgot-password')],['/auth/register.php','\u062b\u0628\u062a‌\u0646\u0627\u0645','user',p.includes('register.php')]];
}
if(authenticated)items.push(['/profile/index.php','\u067e\u0631\u0648\u0641\u0627\u06cc\u0644','profile',p==='/profile/index.php'||p==='/profile/avatar.php']);
const oldDock=document.querySelector('.app-dock');
if(oldDock)oldDock.remove();
document.querySelectorAll('.mobile-app-nav').forEach(el=>el.remove());
const dock=document.createElement('nav');
dock.className='app-dock';
dock.setAttribute('aria-label','\u0646\u0627\u0648\u0628\u0631\u06cc \u0628\u0631\u0646\u0627\u0645\u0647');
items.forEach(([href,label,ico,active])=>{
 const a=document.createElement('a');a.href=href;
 a.innerHTML=svg(ico)+'<span class="app-dock-label"></span>';
 a.querySelector('span').textContent=label;
 if(active)a.setAttribute('aria-current','page');
 dock.appendChild(a);
});
if(authenticated){
 const notificationNode=document.getElementById('app-notifications');
 let notifications=[];
 try{notifications=notificationNode?JSON.parse(notificationNode.textContent||'[]'):[]}catch(_){}
 const bell=document.createElement('button');
 bell.type='button';bell.className='dock-notifications';bell.setAttribute('aria-expanded','false');
 bell.innerHTML=svg('bell')+'<span class="app-dock-label">\u0627\u0639\u0644\u0627\u0646‌\u0647\u0627</span>';
 if(notifications.length){const count=document.createElement('b');count.className='dock-notification-count';count.textContent=String(notifications.length);bell.appendChild(count)}
 const panel=document.createElement('section');panel.className='dock-notification-panel';panel.hidden=true;panel.setAttribute('aria-label','\u0627\u0639\u0644\u0627\u0646‌\u0647\u0627');
 const heading=document.createElement('div');heading.className='dock-notification-heading';heading.textContent='\u0622\u062e\u0631\u06cc\u0646 \u0627\u0639\u0644\u0627\u0646‌\u0647\u0627';panel.appendChild(heading);
 if(!notifications.length){const empty=document.createElement('p');empty.className='dock-notification-empty';empty.textContent='\u0627\u0639\u0644\u0627\u0646 \u062a\u0627\u0632\u0647‌\u0627\u06cc \u0648\u062c\u0648\u062f \u0646\u062f\u0627\u0631\u062f.';panel.appendChild(empty)}
 notifications.forEach(item=>{
  const link=document.createElement('a');link.className='dock-notification-item';link.href=item.href|| (helperPanel?'/helper/requests.php':'/requests/index.php');
  const title=document.createElement('strong');title.textContent=item.title||'\u0627\u0639\u0644\u0627\u0646';
  const body=document.createElement('span');body.textContent=item.body||'';
  const date=document.createElement('small');date.textContent=item.date||'';
  link.append(title,body,date);panel.appendChild(link);
 });
 bell.addEventListener('click',()=>{const open=panel.hidden;panel.hidden=!open;bell.setAttribute('aria-expanded',String(open))});
 document.addEventListener('click',event=>{if(!panel.contains(event.target)&&!bell.contains(event.target)){panel.hidden=true;bell.setAttribute('aria-expanded','false')}});
 dock.appendChild(bell);document.body.appendChild(panel);
}
if(authenticated){
 fetch('/auth/logout-form.php',{credentials:'same-origin',headers:{'X-Requested-With':'fetch'}})
  .then(response=>{if(!response.ok)throw new Error('Logout form unavailable');return response.text()})
  .then(markup=>{
   const parsed=new DOMParser().parseFromString(markup,'text/html');
   const form=parsed.querySelector('form[action="/auth/logout.php"]');
   if(!form)return;
   const logoutWrap=document.createElement('div');logoutWrap.className='app-dock-logout';
   logoutWrap.appendChild(document.importNode(form,true));
   dock.appendChild(logoutWrap);
  })
  .catch(()=>{});
}
document.body.appendChild(dock);
if('serviceWorker'in navigator&&(location.protocol==='https:'||location.hostname==='localhost'||location.hostname==='127.0.0.1'))addEventListener('load',()=>navigator.serviceWorker.register('/sw.js',{scope:'/'}).catch(()=>{}));
})();