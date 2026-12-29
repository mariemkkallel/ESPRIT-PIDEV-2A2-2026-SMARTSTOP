
(() => {
  'use strict';
  const SELECTOR = 'form.obs-js-form';
  const $ = (form, name) => form.elements.namedItem(name);
  const text = (form, name) => String($(form, name)?.value ?? '').trim();
  const letters = value => (value.match(/\p{L}/gu) || []).length;
  const titleOK = value => letters(value) >= 3 &&
    /^[\p{L}\p{M}\p{N}\s.,'’\-!?():]+$/u.test(value.trim());
  const dateOK = value => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const [y,m,d] = value.split('-').map(Number);
    const dt = new Date(Date.UTC(y,m-1,d));
    return dt.getUTCFullYear()===y && dt.getUTCMonth()===m-1 && dt.getUTCDate()===d;
  };
  const monthDayOK = value => {
    if (!/^\d{2}-\d{2}$/.test(value)) return false;
    const [m,d] = value.split('-').map(Number);
    const dt = new Date(Date.UTC(2000,m-1,d));
    return dt.getUTCMonth()===m-1 && dt.getUTCDate()===d;
  };
  const integerOK = (v,min,max) => /^\d+$/.test(v) && Number.isSafeInteger(Number(v)) && Number(v)>=min && Number(v)<=max;

  function errorNode(field) {
    let node = field.parentElement?.querySelector(':scope > .obs-js-error');
    if (!node) {
      node = document.createElement('small');
      node.className = 'obs-js-error';
      node.setAttribute('role','alert');
      node.setAttribute('aria-live','polite');
      field.insertAdjacentElement('afterend',node);
    }
    return node;
  }
  function set(field,message) {
    if (!field) return !message;
    field.classList.toggle('obs-js-invalid',!!message);
    field.setAttribute('aria-invalid',message?'true':'false');
    errorNode(field).textContent=message||'';
    return !message;
  }
  function required(form,name,label,max) {
    const f=$(form,name),v=text(form,name);
    return set(f,!v?`${label} : ce champ est obligatoire.`:v.length>max?`${label} : maximum ${max} caractères.`:'');
  }
  function validateObservation(form,op) {
    let ok=true; const add=v=>{ok=v&&ok;};
    if(op==='date'){
      const f=$(form,'date'),v=text(form,'date');
      add(set(f,v&&!dateOK(v)?'Date invalide. Format attendu : AAAA-MM-JJ.':''));
    } else if(op==='event_save'){
      const title=$(form,'titre'),v=text(form,'titre');
      add(required(form,'titre','Titre',80));
      if(v) add(set(title,titleOK(v)?'':'Titre invalide : au moins 3 lettres sont nécessaires. Les symboles seuls ne sont pas acceptés.'));
      for(const n of ['debut','fin']) add(set($(form,n),monthDayOK(text(form,n))?'':'Date invalide. Format attendu : MM-JJ.'));
      add(set($(form,'reduction'),integerOK(text(form,'reduction'),0,100)?'':'La réduction doit être un entier entre 0 et 100.'));
      add(set($(form,'theme'),['normal','black','white','summer','winter'].includes(text(form,'theme'))?'':'Choisissez un thème valide.'));
    } else if(op==='ad_save'){
      add(required(form,'marque','Marque',80));
      add(required(form,'texte','Texte',200));
      const brand=text(form,'marque'),copy=text(form,'texte');
      if(brand) add(set($(form,'marque'),letters(brand)>=2?'':'La marque doit contenir au moins 2 lettres.'));
      if(copy) add(set($(form,'texte'),letters(copy)>=3?'':'Le texte doit contenir au moins 3 lettres.'));
      const link=text(form,'lien'); let urlOK=false;
      try { const u=new URL(link); urlOK=u.protocol==='https:'&&!!u.hostname&&link.length<=255; } catch(_){}
      add(set($(form,'lien'),urlOK?'':'Saisissez une URL HTTPS valide (maximum 255 caractères).'));
      const a=text(form,'debut'),b=text(form,'fin');
      add(set($(form,'debut'),!a||dateOK(a)?'':'Date invalide : AAAA-MM-JJ.'));
      add(set($(form,'fin'),!b||dateOK(b)?'':'Date invalide : AAAA-MM-JJ.'));
      if(a&&b&&dateOK(a)&&dateOK(b)) add(set($(form,'fin'),a<=b?'':'La date de fin doit être postérieure ou égale à la date de début.'));
    }
    return ok;
  }
  function validateCommunity(form,op) {
    let ok=true; const add=v=>{ok=v&&ok;};
    if(op==='save'){
      const title=text(form,'title');
      add(required(form,'title','Titre',100));
      if(title) add(set($(form,'title'),titleOK(title)?'':'Titre invalide : au moins 3 lettres, sans symboles isolés.'));
      const start=text(form,'start'),end=text(form,'end');
      add(set($(form,'start'),dateOK(start)?'':'Date invalide : AAAA-MM-JJ.'));
      add(set($(form,'end'),!dateOK(end)?'Date invalide : AAAA-MM-JJ.':start===end?'':'Pour cet événement, les dates de début et de fin doivent être identiques.'));
      for(const [n,label] of [['goal','Objectif arbres'],['planted','Plantés vérifiés']])
        add(set($(form,n),integerOK(text(form,n),0,10000000)?'':`${label} : entier entre 0 et 10 000 000.`));
      add(set($(form,'theme'),['fitr','adha','tree'].includes(text(form,'theme'))?'':'Choisissez un thème valide.'));
    } else if(op==='zone_save'){
      add(required(form,'name','Lieu',150));
      const lat=Number(text(form,'lat').replace(',','.')),lon=Number(text(form,'lon').replace(',','.'));
      add(set($(form,'governorate'),text(form,'governorate')?'':'Choisissez un gouvernorat.'));
      add(set($(form,'lat'),text(form,'lat')&&Number.isFinite(lat)&&lat>=30&&lat<=38?'':'Latitude invalide : valeur entre 30 et 38.'));
      add(set($(form,'lon'),text(form,'lon')&&Number.isFinite(lon)&&lon>=7&&lon<=12?'':'Longitude invalide : valeur entre 7 et 12.'));
    } else if(op==='status'){
      add(set($(form,'status'),['pending','approved','rejected'].includes(text(form,'status'))?'':'Statut invalide.'));
    }
    return ok;
  }
  function validateParticipant(form){
    let ok=true;const add=v=>{ok=v&&ok;};
    const name=text(form,'full_name'),phone=text(form,'phone'),gov=text(form,'governorate'),activity=text(form,'activity');
    add(required(form,'full_name','Nom et prénom',120));
    if(name) add(set($(form,'full_name'),letters(name)>=3&&/^[\p{L}\p{M}\s.'’\-]+$/u.test(name)?'':'Saisissez un nom valide (au moins 3 lettres, sans chiffres ni symboles).'));
    add(set($(form,'phone'),/^\d{8}$/.test(phone)?'':'Le téléphone doit contenir exactement 8 chiffres.'));
    add(set($(form,'governorate'),['Tunis','Ariana','Ben Arous','Manouba','Bizerte','Béja','Jendouba','Le Kef','Siliana','Nabeul','Zaghouan','Sousse','Monastir','Mahdia','Sfax','Kairouan','Kasserine','Sidi Bouzid','Gabès','Médenine','Tataouine','Gafsa','Tozeur','Kébili'].includes(gov)?'':'Choisissez un gouvernorat valide.'));
    add(set($(form,'activity'),['plantation','nettoyage','entretien','organisation','materiel'].includes(activity)?'':'Choisissez une activité valide.'));
    const trees=text(form,'trees');
    add(set($(form,'trees'),activity!=='plantation'||integerOK(trees,1,100)?'':'Pour une plantation, indiquez entre 1 et 100 arbres.'));
    add(set($(form,'comment'),text(form,'comment').length<=500?'':'Maximum 500 caractères.'));
    const zone=text(form,'zone');
    add(set($(form,'zone'),integerOK(zone,0,100000000)?'':'Zone invalide.'));
    return ok;
  }
  document.querySelectorAll(SELECTOR).forEach(form=>{
    form.noValidate=true;
    form.addEventListener('submit',event=>{
      const op=event.submitter?.value||text(form,'op')||'';
      
      if(op==='delete'||op==='event_delete'||op==='ad_delete'||op==='zone_delete') return;
      let valid=true;
      if(form.classList.contains('obs-participant-form')) valid=validateParticipant(form);
      else if(form.classList.contains('obs-community-event-form')||form.classList.contains('obs-community-zone-form')||op==='status') valid=validateCommunity(form,op);
      else valid=validateObservation(form,op);
      if(!valid){
        event.preventDefault();event.stopPropagation();
        const first=form.querySelector('.obs-js-invalid');
        if(first){first.focus();first.scrollIntoView({behavior:'smooth',block:'center'});}
      }
    });
    form.querySelectorAll('input:not([type=hidden]),select,textarea').forEach(field=>{
      const refresh=()=>{
        if(!field.classList.contains('obs-js-invalid')) return;
        const op=form.querySelector('button[name=op]')?.value||text(form,'op')||(form.classList.contains('obs-community-event-form')?'save':form.classList.contains('obs-community-zone-form')?'zone_save':'');
        if(form.classList.contains('obs-participant-form')) validateParticipant(form);
        else if(form.classList.contains('obs-community-event-form')||form.classList.contains('obs-community-zone-form')||op==='status') validateCommunity(form,op);
        else validateObservation(form,op);
      };
      field.addEventListener('input',refresh);field.addEventListener('change',refresh);
    });
  });
})();
