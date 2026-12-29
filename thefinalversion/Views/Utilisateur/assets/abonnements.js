document.querySelectorAll('[data-plan-form]').forEach(f=>f.addEventListener('submit',e=>{
 const p=Number(f.elements.prix.value),m=Number(f.elements.mois.value),n=f.elements.nom.value.trim();
 const lettersOnly=/^\p{L}+(?:\s+\p{L}+)*$/u;
 if(!lettersOnly.test(n)){
  e.preventDefault();
  f.elements.nom.setCustomValidity('Le nom doit contenir uniquement des lettres et des espaces.');
  f.elements.nom.reportValidity();
  f.elements.nom.addEventListener('input',()=>f.elements.nom.setCustomValidity(''),{once:true});
  return;
 }
 if(!Number.isFinite(p)||p<=0||!Number.isInteger(m)||m<1||m>60){
  e.preventDefault();alert('Vérifiez le prix (> 0) et la durée (1 à 60 mois).');
 }
}));
document.querySelectorAll('[data-payment-form]').forEach(f=>f.addEventListener('submit',e=>{if(!f.elements.type.value){e.preventDefault();alert('Choisissez une formule valide.');}}));
document.addEventListener('submit',e=>{const form=e.target.closest('form[data-confirm]');if(form&&!window.confirm(form.dataset.confirm)){e.preventDefault();}});
