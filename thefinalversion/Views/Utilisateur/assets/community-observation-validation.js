
(() => {
  'use strict';

  const eventForm = '.obs-community-event-form';
  const zoneForm = '.obs-community-zone-form';

  function errorFor(field) {
    let error = field.parentElement.querySelector(':scope > .js-validation-error');
    if (!error) {
      error = document.createElement('small');
      error.className = 'js-validation-error';
      error.setAttribute('role', 'alert');
      error.setAttribute('aria-live', 'polite');
      Object.assign(error.style, {
        display: 'block', color: '#b42332', fontSize: '12px',
        fontWeight: '600', marginTop: '5px', lineHeight: '1.4'
      });
      field.insertAdjacentElement('afterend', error);
    }
    return error;
  }

  function setError(field, message) {
    if (!field) return false;
    field.classList.toggle('js-validation-invalid', Boolean(message));
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    field.style.borderColor = message ? '#b42332' : '';
    errorFor(field).textContent = message || '';
    return !message;
  }

  function lettersCount(value) {
    return (value.match(/\p{L}/gu) || []).length;
  }

  function titleIsValid(value) {
    const title = value.trim();
    return lettersCount(title) >= 3 &&
      /^[\p{L}\p{M}\p{N}\s.,'’\-!?():]+$/u.test(title);
  }

  function validDate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));
    return date.getUTCFullYear() === year &&
      date.getUTCMonth() === month - 1 &&
      date.getUTCDate() === day;
  }

  function validateEvent(form) {
    let ok = true;
    const title = form.elements.namedItem('title');
    const start = form.elements.namedItem('start');
    const end = form.elements.namedItem('end');
    const goal = form.elements.namedItem('goal');
    const planted = form.elements.namedItem('planted');

    ok = setError(title,
      !title.value.trim() ? 'Le titre est obligatoire.' :
      title.value.trim().length > 100 ? 'Le titre ne doit pas dépasser 100 caractères.' :
      !titleIsValid(title.value) ? 'Titre invalide : saisissez au moins 3 lettres. Les symboles seuls ne sont pas acceptés.' : '') && ok;

    ok = setError(start,
      !validDate(start.value.trim()) ? 'Date invalide. Format attendu : AAAA-MM-JJ.' : '') && ok;
    ok = setError(end,
      !validDate(end.value.trim()) ? 'Date invalide. Format attendu : AAAA-MM-JJ.' :
      validDate(start.value.trim()) && start.value.trim() !== end.value.trim()
        ? 'La date de début et la date de fin doivent être identiques pour cet événement.' : '') && ok;

    for (const [field, label] of [[goal, 'L’objectif'], [planted, 'Le nombre d’arbres plantés']]) {
      const value = field.value.trim();
      ok = setError(field,
        !/^\d+$/.test(value) ? `${label} doit être un nombre entier positif ou nul.` :
        !Number.isSafeInteger(Number(value)) || Number(value) > 10000000
          ? `${label} doit être inférieur ou égal à 10 000 000.` : '') && ok;
    }
    return ok;
  }

  function validateZone(form) {
    let ok = true;
    const name = form.elements.namedItem('name');
    const lat = form.elements.namedItem('lat');
    const lon = form.elements.namedItem('lon');
    const governorate = form.elements.namedItem('governorate');

    ok = setError(name,
      !name.value.trim() ? 'Le lieu est obligatoire.' :
      name.value.trim().length > 150 ? 'Maximum 150 caractères.' : '') && ok;

    const latitude = Number(lat.value.trim().replace(',', '.'));
    const longitude = Number(lon.value.trim().replace(',', '.'));
    ok = setError(lat,
      !lat.value.trim() || !Number.isFinite(latitude) || latitude < 30 || latitude > 38
        ? 'Latitude invalide : valeur comprise entre 30 et 38.' : '') && ok;
    ok = setError(lon,
      !lon.value.trim() || !Number.isFinite(longitude) || longitude < 7 || longitude > 12
        ? 'Longitude invalide : valeur comprise entre 7 et 12.' : '') && ok;
    ok = setError(governorate,
      !governorate.value ? 'Veuillez choisir un gouvernorat.' : '') && ok;
    return ok;
  }

  function attach(selector, validator) {
    document.querySelectorAll(selector).forEach(form => {
      form.noValidate = true;
      form.addEventListener('submit', event => {
        if (event.submitter && event.submitter.value.includes('delete')) return;
        if (!validator(form)) {
          event.preventDefault();
          event.stopPropagation();
          const first = form.querySelector('.js-validation-invalid');
          if (first) {
            first.focus();
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      });
      form.querySelectorAll('input, select').forEach(field => {
        const refresh = () => {
          if (!field.classList.contains('js-validation-invalid')) return;
          validator(form);
        };
        field.addEventListener('input', refresh);
        field.addEventListener('change', refresh);
      });
    });
  }

  attach(eventForm, validateEvent);
  attach(zoneForm, validateZone);
})();
