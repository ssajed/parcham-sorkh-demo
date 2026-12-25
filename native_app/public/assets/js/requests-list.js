(() => {
'use strict';
const cards=[...document.querySelectorAll('[data-request-card]')];
const filters=[...document.querySelectorAll('[data-filter]')];
const empty=document.getElementById('empty-state');
function applyFilter(status){
 let visible=0;
 cards.forEach(card=>{
  const statuses=(card.dataset.statuses||'').split(/\s+/);
  const show=status==='all'||statuses.includes(status);
  card.hidden=!show;if(show)visible++;
 });
 empty.hidden=visible!==0;
 filters.forEach(button=>{
  const active=button.dataset.filter===status;
  button.classList.toggle('active',active);
  button.setAttribute('aria-pressed',active?'true':'false');
 });
}
filters.forEach(button=>button.addEventListener('click',()=>applyFilter(button.dataset.filter)));
document.querySelectorAll('.details-toggle').forEach(button=>button.addEventListener('click',()=>{
 const card=button.closest('.request-card');
 const expanded=card.classList.toggle('expanded');
 button.setAttribute('aria-expanded',expanded?'true':'false');
 button.firstChild.textContent=expanded?'بستن جزئیات ':'جزئیات حرکت‌ها ';
 card.querySelector('.movement-list').hidden=!expanded;
 card.querySelector('.request-card-foot').hidden=!expanded;
}));
cards.forEach(card=>{
 const list=card.querySelector('.movement-list');
 const foot=card.querySelector('.request-card-foot');
 list.hidden=true;foot.hidden=true;
});
})();