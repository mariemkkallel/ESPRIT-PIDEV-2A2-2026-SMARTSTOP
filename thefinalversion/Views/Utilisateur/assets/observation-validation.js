
(() => {
  'use strict';

  const forms = document.querySelectorAll('.obs-validation-form');
  const allowedThemes = ['normal', 'black', 'white', 'summer', 'winter'];
  const messages = {
    required: 'Ce champ est obligatoire.',
    title: 'Le titre doit contenir au moins 3 lettres et ne peut contenir que des lettres, chiffres, espaces et une ponctuation simple.',
    max: n => `Maximum ${n} caractères.`,
    monthDay: 'Date invalide : utilisez MM-JJ (ex. 05-24).',
    date: 'Date invalide : utilisez AAAA-MM-JJ.',
    reduction: 'La réduction doit être un nombre entier entre 0 et 100.',
    theme: 'Veuillez choisir un thème valide.',
    url: 'Veuillez saisir une URL HTTPS valide.',
    dateOrder: 'La date de fin doit être postérieure ou égale à la date de début.'
  };

  
  forms.forEach(form => { form.noValidate = true; });

  function errorNode(field) {
    let node = field.parentElement.querySelector(':scope > .obs-field-error');
    if (!node) {
      node = document.createElement('small');
      node.className = 'obs-field-error';
      node.setAttribute('role', 'alert');
      node.setAttribute('aria-live', 'polite');
      field.insertAdjacentElement('afterend', node);
    }
    return node;
  }

  function setError(field, message) {
    if (!field) return true;
    field.classList.toggle('obs-invalid', Boolean(message));
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    errorNode(field).textContent = message || '';
    return !message;
  }

  function requiredText(form, name, max) {
    const field = form.elements.namedItem(name);
    if (!field) return true;
    const value = field.value.trim();
    if (!value) return setError(field, messages.required);
    if (value.length > max) return setError(field, messages.max(max));
    return setError(field, '');
  }

  function validTitle(value) {
    const s = value.trim();
    
    if ((s.match(/\p{L}/gu) || []).length < 3) return false;
    
    return /^[\p{L}\p{M}\p{N}\s.,'’\-!?():]+$/u.test(s);
  }

  function validISODate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const [y, m, d] = value.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d));
    return dt.getUTCFullYear() === y && dt.getUTCMonth() === m - 1 && dt.getUTCDate() === d;
  }

  function validMonthDay(value) {
    if (!/^\d{2}-\d{2}$/.test(value)) return false;
    const [m, d] = value.split('-').map(Number);
    const dt = new Date(Date.UTC(2024, m - 1, d));
    return dt.getUTCMonth() === m - 1 && dt.getUTCDate() === d;
  }

  function validate(form, operation) {
    let valid = true;
    const add = result => { valid = result && valid; };

    if (operation === 'date') {
      const field = form.elements.namedItem('date');
      if (field && field.value.trim()) add(setError(field, validISODate(field.value.trim()) ? '' : messages.date));
      return valid;
    }

    if (operation === 'event_save') {
      const title = form.elements.namedItem('titre');
      add(requiredText(form, 'titre', 80));
      if (title && title.value.trim()) add(setError(title, validTitle(title.value) ? '' : messages.title));

      ['debut', 'fin'].forEach(name => {
        const field = form.elements.namedItem(name);
        add(setError(field, validMonthDay(field.value.trim()) ? '' : messages.monthDay));
      });

      const reduction = form.elements.namedItem('reduction');
      const raw = reduction.value.trim();
      add(setError(reduction, /^\d+$/.test(raw) && Number(raw) >= 0 && Number(raw) <= 100 ? '' : messages.reduction));

      const theme = form.elements.namedItem('theme');
      add(setError(theme, allowedThemes.includes(theme.value) ? '' : messages.theme));
    }

    if (operation === 'ad_save') {
      add(requiredText(form, 'marque', 80));
      add(requiredText(form, 'texte', 200));

      const url = form.elements.namedItem('lien');
      let urlOK = false;
      try {
        const parsed = new URL(url.value.trim());
        urlOK = parsed.protocol === 'https:' && Boolean(parsed.hostname) && url.value.trim().length <= 255;
      } catch (_) {}
      add(setError(url, urlOK ? '' : messages.url));

      const start = form.elements.namedItem('debut');
      const end = form.elements.namedItem('fin');
      const a = start.value.trim();
      const b = end.value.trim();
      if (a) add(setError(start, validISODate(a) ? '' : messages.date));
      else add(setError(start, ''));
      if (b) add(setError(end, validISODate(b) ? '' : messages.date));
      else add(setError(end, ''));
      if (a && b && validISODate(a) && validISODate(b) && a > b) add(setError(end, messages.dateOrder));
    }
    return valid;
  }

  forms.forEach(form => {
    const getOperation = submitter => submitter?.value ||
      form.querySelector('input[name="op"]')?.value || '';

    form.addEventListener('submit', event => {
      const operation = getOperation(event.submitter);
      if (operation.endsWith('_delete')) return;
      if (!validate(form, operation)) {
        event.preventDefault();
        event.stopPropagation();
        const firstInvalid = form.querySelector('.obs-invalid');
        if (firstInvalid) {
          firstInvalid.focus();
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
    });

    form.querySelectorAll('input:not([type="hidden"]), select').forEach(field => {
      const revalidate = () => {
        if (!field.classList.contains('obs-invalid')) return;
        const operation = form.querySelector('button[name="op"][value$="_save"]')?.value ||
          form.querySelector('input[name="op"]')?.value || '';
        validate(form, operation);
      };
      field.addEventListener('input', revalidate);
      field.addEventListener('change', revalidate);
    });
  });
})();
