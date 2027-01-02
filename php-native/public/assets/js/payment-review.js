(() => {
 const digits=s=>String(s||'').replace(/[۰-۹٠-٩]/g,d=>{const p='۰۱۲۳۴۵۶۷۸۹'.indexOf(d);return String(p>=0?p:'٠١٢٣٤٥٦٧٨٩'.indexOf(d));});
 const small=['','یک','دو','سه','چهار','پنج','شش','هفت','هشت','نه'];
 const teens=['ده','یازده','دوازده','سیزده','چهارده','پانزده','شانزده','هفده','هجده','نوزده'];
 const tens=['','','بیست','سی','چهل','پنجاه','شصت','هفتاد','هشتاد','نود'];
 const hundreds=['','یکصد','دویست','سیصد','چهارصد','پانصد','ششصد','هفتصد','هشتصد','نهصد'];
 const scales=['','هزار','میلیون','میلیارد'];
 function chunk(n){const p=[];if(n>=100){p.push(hundreds[Math.floor(n/100)]);n%=100;}if(n>=10&&n<20)p.push(teens[n-10]);else{if(n>=20){p.push(tens[Math.floor(n/10)]);n%=10;}if(n)p.push(small[n]);}return p.join(' و ');}
 function words(value){let n=Number(digits(value).replace(/[^0-9]/g,''));if(!Number.isSafeInteger(n)||n<0)return '';if(n===0)return 'صفر';const out=[];let i=0;while(n>0&&i<scales.length){const part=n%1000;if(part)out.unshift(chunk(part)+(scales[i]?' '+scales[i]:''));n=Math.floor(n/1000);i++;}return out.join(' و ');}
 document.querySelectorAll('[data-payment-review]').forEach(form=>{
  const paid=form.querySelector('input[name="payment_choice"][value="paid"]'),notPaid=form.querySelector('input[name="payment_choice"][value="not_paid"]'),box=form.querySelector('.payment-amount-box'),support=form.querySelector('[data-voluntary-support]'),amount=form.querySelector('.payment-amount'),wordsLabel=form.querySelector('.payment-amount-words'),kind=form.querySelector('input[name="attributes[kind_companion]"]');
  function update(){const isPaid=!!paid?.checked;box.hidden=!isPaid;if(support)support.hidden=!(isPaid||!!notPaid?.checked);amount.required=isPaid;if(notPaid?.checked&&kind)kind.checked=true;if(!isPaid)amount.value='';updateWords();}
  function updateWords(){const raw=digits(amount.value).replace(/[^0-9]/g,'');if(raw!==amount.value)amount.value=raw;wordsLabel.textContent=raw?'مبلغ به حروف: '+words(raw)+' تومان':'مبلغ به حروف: —';}
  paid?.addEventListener('change',update);notPaid?.addEventListener('change',update);amount?.addEventListener('input',updateWords);
  form.addEventListener('submit',e=>{if(!paid.checked&&!notPaid.checked){e.preventDefault();alert('وضعیت پرداخت را انتخاب کن.');return;}if(paid.checked&&!amount.value.trim()){e.preventDefault();alert('مبلغ پرداخت‌شده را وارد کن.');amount.focus();}});
  update();
 });
})();
