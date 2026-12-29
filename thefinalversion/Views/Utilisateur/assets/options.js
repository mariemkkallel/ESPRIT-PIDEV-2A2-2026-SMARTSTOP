(() => {
  'use strict';
  const settings=document.getElementById('ss-options');
  if (!settings) return;
  const csrf=settings.dataset.csrf;
  const select=document.getElementById('ss-language');
  if(select) select.addEventListener('change',()=>select.form.submit());
  function send(action,fields={}) {
    return fetch('index.php?action='+action,{method:'POST',credentials:'same-origin',body:new URLSearchParams({csrf_token:csrf,...fields}),cache:'no-store'});
  }
  let lastActivity=Date.now(), lastSent=0;
  function presence() {
    if(document.hidden||Date.now()-lastActivity>60000||Date.now()-lastSent<45000) return;
    lastSent=Date.now(); send('ss_presence').catch(()=>{});
  }
  for(const event of ['pointerdown','keydown','touchstart','scroll']) document.addEventListener(event,()=>{lastActivity=Date.now();presence();},{passive:true});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden){lastActivity=Date.now();presence();}});
  presence(); setInterval(presence,60000);
  const photoInput=document.querySelector('.ss-profile-photo input[type=file]');
  if(photoInput) photoInput.addEventListener('change',()=>{
    const file=photoInput.files[0]; if(!file||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>2097152)return;
    const reader=new FileReader(); reader.onload=()=>{
      let img=document.querySelector('.ss-profile-photo > .ss-avatar'); if(!img)return;
      if(img.tagName!=='IMG'){const replacement=document.createElement('img');replacement.className='ss-avatar';replacement.alt='Photo de profil';img.replaceWith(replacement);img=replacement;}
      img.src=reader.result;
    }; reader.readAsDataURL(file);
  });
  const dialog=document.getElementById('ss-review');
  if(!dialog||typeof dialog.showModal!=='function') return;
  
  const prefix='ss_review_v2_'+settings.dataset.reviewUser+'_';
  const memory={};
  function read(key){try{return sessionStorage.getItem(prefix+key)??memory[key]??'0';}catch{return memory[key]??'0';}}
  function write(key,value){memory[key]=String(value);try{sessionStorage.setItem(prefix+key,String(value));}catch{}}
  function legacyDuration(){try{return Number(sessionStorage.getItem('ss_review_duration'))||0;}catch{return 0;}}
  let duration=Number(read('duration'))||Math.min(90,legacyDuration());
  const form=dialog.querySelector('form');
  const submit=form.querySelector('[type=submit]');
  const later=dialog.querySelector('#ss-review-later');
  let sending=false;
  const DELAY=90; 
  const POSTPONE=10*60*1000; 
  function close(){if(dialog.open)dialog.close();}
  function done(){return Number(read('completedUntil'))>Date.now();}
  function maybeOpen(){
    if(done()||Number(read('laterUntil'))>Date.now()){close();return;}
    if(document.hidden||dialog.open||sending||document.querySelector('dialog[open]'))return;
    const pending=read('pending')==='1';
    if(!pending && (duration<DELAY || document.querySelector('input:focus,textarea:focus,select:focus')))return;
    write('pending',1);
    dialog.showModal();
  }
  
  dialog.addEventListener('cancel',event=>event.preventDefault());
  later.addEventListener('click',()=>{
    if(sending)return;
    write('pending',0);
    write('laterUntil',Date.now()+POSTPONE);
    duration=DELAY;write('duration',duration);
    close();
  });
  setInterval(()=>{
    if(!document.hidden&&!dialog.open&&Date.now()-lastActivity<300000){
      duration=Math.min(DELAY,duration+5);write('duration',duration);
    }
    maybeOpen();
  },5000);
  
  window.addEventListener('pageshow',()=>{duration=Math.max(duration,Number(read('duration'))||0);maybeOpen();});
  document.addEventListener('visibilitychange',maybeOpen);
  maybeOpen();
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    if(sending)return;
    sending=true;submit.disabled=true;later.disabled=true;
    const fields=Object.fromEntries(new FormData(form));
    try{
      const response=await send('ss_review',fields);
      if(response.status!==204)throw Error();
      write('pending',0);write('completedUntil',Date.now()+7*86400000);close();
    } catch {
      document.getElementById('ss-review-error').textContent='Envoi impossible. Réessayez.';
    } finally {
      sending=false;submit.disabled=false;later.disabled=false;
    }
  });
})();
