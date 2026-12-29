'use strict';
const eye = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
const eyeOff = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 3l18 18M10 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a16 16 0 0 1-3 4M6 6C3.5 8 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4-.8"/></svg>';
const gouvernorats = ['ariana','beja','ben arous','bizerte','gabes','gafsa','jendouba','kairouan','kasserine','kebili','kef','mahdia','manouba','medenine','monastir','nabeul','sfax','sidi bouzid','siliana','sousse','tataouine','tozeur','tunis','zaghouan'];
const cleGouvernorat = texte => texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim().replace(/\s+/g, ' ').replace(/^(le|la) (?=kef$|manouba$)/, '');
document.querySelectorAll('form[data-validate]').forEach((form, index) => {
  form.noValidate = true;
  const fields = [...form.querySelectorAll('input:not([type=hidden]), select')];
  const touched = new Set();
  const errors = new Map();
  function message(field) {
    const value = field.value, clean = value.trim();
    switch (field.name) {
      case 'code': return /^[0-9]{6}$/.test(value) ? '' : 'Le code doit contenir exactement 6 chiffres.';
      case 'username': return /^[a-zA-Z0-9_-]{3,50}$/.test(clean) ? '' : 'Saisissez 3 à 50 lettres, chiffres, tirets ou underscores.';
      case 'email': return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(clean) && clean.length <= 150 && !field.validity.typeMismatch ? '' : 'Saisissez un email valide contenant @ et un point (ex. nom@gmail.com).';
      case 'phone': return /^[0-9]{8}$/.test(value) ? '' : 'Le numéro de téléphone doit contenir exactement 8 chiffres.';
      case 'role': return [...field.options].some(option => option.value === value) ? '' : 'Sélectionnez un rôle valide.';
      case 'password': {
        if (form.dataset.validate === 'login') return value ? '' : 'Saisissez votre mot de passe.';
        if (!value && !field.required) return '';
        const missing = [];
        if ([...value].length < 6) missing.push('6 caractères minimum');
        if (!/[A-Z]/.test(value)) missing.push('une majuscule');
        if (!/[a-z]/.test(value)) missing.push('une minuscule');
        if (!/[0-9]/.test(value)) missing.push('un chiffre');
        if (!/[^A-Za-z0-9\s]/u.test(value)) missing.push('un symbole');
        if (/\s|\x00/u.test(value)) missing.push('aucun espace ni caractère nul');
        if (new TextEncoder().encode(value).length > 72) missing.push('72 octets maximum');
        return missing.length ? 'Mot de passe : ' + missing.join(', ') + '.' : '';
      }
      case 'password_confirm': return value !== form.elements.password.value ? 'Les mots de passe ne correspondent pas.' : (!value && field.required ? 'Confirmez votre mot de passe.' : '');
      case 'code_bus': return /^[A-Za-z0-9_-]{2,50}$/.test(clean) ? '' : (clean ? 'Saisissez 2 à 50 lettres, chiffres ou tirets (ex. BUS-001).' : 'Ce champ est obligatoire.');
      case 'immatriculation': {
        if (!clean) return '';
        const plaque = clean.match(/^([1-9][0-9]{0,2}) +TUNIS +([1-9][0-9]{0,3})$/i);
        return plaque && Number(plaque[1]) <= 268 ? '' : 'Format : 1 à 268, TUNIS, puis 1 à 9999 (ex. 123 TUNIS 4567).';
      }
      case 'ligne': {
        if (!clean) return '';
        const villes = clean.split(/[-–—]/).map(cleGouvernorat);
        if (villes.length !== 2 || !villes.every(ville => gouvernorats.includes(ville))) return 'Saisissez deux gouvernorats séparés par un tiret (ex. Tunis - Sfax).';
        return villes[0] === villes[1] ? 'Les deux gouvernorats doivent être différents.' : '';
      }
      default: {
        if (form.dataset.validate !== 'station') return '';
        if (field.validity.badInput) return 'Saisissez un nombre valide.';
        if (field.required && !clean) return field.tagName === 'SELECT' ? 'Sélectionnez une valeur.' : 'Ce champ est obligatoire.';
        if (['nom', 'localisation'].includes(field.name) && !/^[\p{L}\p{M}\p{N} '’.,°()\/&–—-]+$/u.test(clean)) return 'Caractères non autorisés : utilisez des lettres, des chiffres, des espaces et des tirets.';
        if (['nom', 'localisation'].includes(field.name) && !/\p{L}.*\p{L}/u.test(clean)) return 'Saisissez au moins deux lettres.';
        if (field.validity.rangeUnderflow || field.validity.rangeOverflow) return `Saisissez une valeur entre ${field.min} et ${field.max}.`;
        if (field.validity.stepMismatch) return 'Une seule décimale est acceptée.';
        return '';
      }
    }
  }
  function validate(field) {
    const error = message(field);
    errors.get(field).textContent = error;
    field.setAttribute('aria-invalid', String(Boolean(error)));
    return !error;
  }
  fields.forEach(field => {
    const label = field.closest('label');
    if (field.type === 'password') {
      const wrapper = document.createElement('span'); wrapper.className = 'password-wrap';
      field.before(wrapper); wrapper.append(field);
      const toggle = document.createElement('button'); toggle.type = 'button'; toggle.className = 'password-toggle'; toggle.innerHTML = eyeOff; toggle.setAttribute('aria-label', 'Afficher le mot de passe'); toggle.setAttribute('aria-pressed','false');
      toggle.addEventListener('click', () => { const visible = field.type === 'password'; field.type = visible ? 'text' : 'password'; toggle.innerHTML = visible ? eye : eyeOff; toggle.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'); toggle.setAttribute('aria-pressed', String(visible)); });
      wrapper.append(toggle);
    }
    const error = document.createElement('span'); error.className = 'field-error'; error.id = `error-${index}-${field.name}`; error.setAttribute('aria-live','polite'); label.append(error); field.setAttribute('aria-describedby',error.id); errors.set(field,error);
    function update() { touched.add(field); validate(field); const confirm = form.elements.password_confirm; if (field.name === 'password' && confirm && (touched.has(confirm) || confirm.value)) validate(confirm); }
    field.addEventListener('input',update); field.addEventListener('blur',update); field.addEventListener('change',update);
  });
  form.addEventListener('submit',event => { const invalid = fields.filter(field => { touched.add(field); return !validate(field); }); if (invalid.length) { event.preventDefault(); invalid[0].focus(); } });
});
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!window.confirm(form.dataset.confirm)) event.preventDefault(); }));


document.querySelectorAll('[data-resend-seconds]').forEach(form => {
 const end=Date.now()+Number(form.dataset.resendSeconds)*1000;
 const btn=form.querySelector('button'), clock=form.querySelector('.otp-clock');
 function tick(){const s=Math.max(0,Math.ceil((end-Date.now())/1000));clock.textContent='00:'+String(s).padStart(2,'0');btn.disabled=s>0;return s;}
 if(tick()>0){const timer=setInterval(()=>{if(tick()===0) clearInterval(timer);},250);}
 form.addEventListener('submit',e=>{if(tick()>0)e.preventDefault();});
});
