(() => {
  document.querySelectorAll('.chat-panel[data-agreement-id]').forEach((panel) => {
    const agreementId=panel.dataset.agreementId, csrf=panel.dataset.csrf, list=panel.querySelector('.chat-messages'), form=panel.querySelector('.chat-compose'), input=form?.querySelector('[name="message"]'), quick=panel.querySelector('.chat-quick-messages');
    if(!agreementId||!list||!form||!input)return;
    let lastId=Number(panel.dataset.lastId||0),busy=false;
    const add=(m)=>{if(!m||Number(m.id)<=lastId)return;lastId=Number(m.id);const el=document.createElement('div');el.className='chat-message'+(Number(m.sender_id)===Number(panel.dataset.userId)?' mine':'');el.dataset.messageId=String(m.id);el.append(document.createTextNode(String(m.message||'')));const small=document.createElement('small');small.textContent=String(m.first_name||'')+' · '+String(m.created_at||'');el.append(small);list.append(el);list.scrollTop=list.scrollHeight;};
    list.querySelectorAll('[data-message-id]').forEach(el=>{lastId=Math.max(lastId,Number(el.dataset.messageId||0));});
    async function send(message){if(busy||!message.trim())return;busy=true;try{const r=await fetch('/api/chat.php',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({agreement_id:agreementId,csrf,message})});const d=await r.json();if(!r.ok)throw new Error(d.error||'ارسال پیام ناموفق بود.');add(d.message);if(input.value.trim()===message.trim())input.value='';}catch(e){window.alert(e.message||'ارتباط با گفت‌وگو برقرار نشد.');}finally{busy=false;}}
    ['در مبدأ منتظرتون هستم','رسیدم'].forEach(phrase=>{if(!quick)return;const b=document.createElement('button');b.type='button';b.className='chat-quick-button';b.textContent=phrase;b.addEventListener('click',()=>send(phrase));quick.append(b);});
    form.addEventListener('submit',e=>{e.preventDefault();send(input.value);});
    async function poll(){if(document.hidden)return;try{const r=await fetch('/api/chat.php?agreement_id='+encodeURIComponent(agreementId)+'&after_id='+lastId,{headers:{'Accept':'application/json'},cache:'no-store'});if(r.ok){const d=await r.json();(d.messages||[]).forEach(add);}}catch(_){}}
    list.scrollTop=list.scrollHeight;window.setInterval(poll,2500);
  });
})();
