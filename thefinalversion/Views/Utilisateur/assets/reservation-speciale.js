(() => {
    const form = document.getElementById('special-reservation-form');
    if (!form) return;

    const rateDelivery = 2;
    const rateTourism = 5;
    const ratePriority = 5;
    const panels = [...form.querySelectorAll('[data-service-panel]')];
    const total = document.getElementById('reservation-total');
    const calculation = document.getElementById('reservation-calculation');
    const seatButtons = [...form.querySelectorAll('[data-seat-number]')];
    const seatInputs = document.getElementById('selected-seat-inputs');
    const seatCount = document.getElementById('selected-seat-count');
    const seatHelp = document.getElementById('seat-selection-help');
    const seatLabels = document.getElementById('selected-seat-labels');
    const seatError = document.getElementById('seat-selection-error');
    const selectedSeats = new Set(seatButtons.filter(button => button.classList.contains('is-selected')).map(button => Number(button.dataset.seatNumber)));

    const money = value => `${Number(value).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} DT`;
    const selectedType = () => form.querySelector('input[name="type_assistance"]:checked')?.value || 'livraison';
    const requiredSeats = () => selectedType() === 'touristique'
        ? Math.max(1, Number(form.querySelector('[name="nombre_membres"]')?.value || 1))
        : 1;

    function updatePrice() {
        const type = selectedType();
        let amount = 0;
        let detail = 'Complétez les informations pour calculer le tarif.';

        if (type === 'livraison') {
            const grams = Number(form.querySelector('[name="poids_grammes"]')?.value || 0);
            if (grams > 0) {
                amount = (grams / 1000) * rateDelivery;
                detail = `Poids du colis : ${grams.toLocaleString('fr-FR')} g`;
            }
        } else if (type === 'touristique') {
            const stations = form.querySelectorAll('[name="stations_touristiques[]"]:checked').length;
            const members = Number(form.querySelector('[name="nombre_membres"]')?.value || 0);
            if (stations > 0 && members > 0) {
                amount = stations * members * rateTourism;
                detail = `${stations} station(s) · ${members} membre(s)`;
            }
        } else {
            amount = ratePriority;
            detail = 'Forfait fixe pour un trajet prioritaire.';
        }

        total.textContent = money(amount);
        calculation.textContent = detail;
    }

    function renderSeats() {
        const seats = [...selectedSeats].sort((a, b) => a - b);
        seatButtons.forEach(button => {
            const number = Number(button.dataset.seatNumber);
            const selected = selectedSeats.has(number);
            if (!button.disabled) {
                button.classList.toggle('is-selected', selected);
                button.classList.toggle('is-available', !selected);
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');
                button.setAttribute('aria-label', `Siège ${number}, ${selected ? 'sélectionné' : 'libre'}`);
            }
        });
        seatInputs.replaceChildren();
        seats.forEach(number => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'places[]';
            input.value = String(number);
            seatInputs.appendChild(input);
        });
        seatCount.textContent = `${seats.length} siège${seats.length > 1 ? 's' : ''} sélectionné${seats.length > 1 ? 's' : ''}`;
        seatLabels.textContent = seats.length ? `Votre choix : ${seats.map(number => `N° ${number}`).join(' · ')}` : 'Aucun siège choisi';

        const needed = requiredSeats();
        if (selectedType() === 'touristique') {
            seatHelp.textContent = `Sélectionnez exactement ${needed} siège${needed > 1 ? 's' : ''}, un par membre du groupe.`;
        } else {
            seatHelp.textContent = 'Sélectionnez un seul siège vert pour votre réservation.';
        }
        if (!seatError.hidden) validateSeatCount(false);
    }

    function validateSeatCount(showMessage) {
        const needed = requiredSeats();
        const count = selectedSeats.size;
        const valid = count === needed;
        if (showMessage) {
            seatError.hidden = valid;
            seatError.textContent = valid
                ? ''
                : selectedType() === 'touristique'
                    ? `Votre groupe compte ${needed} membre(s) : choisissez exactement ${needed} siège(s). Vous en avez sélectionné ${count}.`
                    : 'Choisissez exactement un siège disponible dans le bus.';
        }
        return valid;
    }

    function switchService() {
        const type = selectedType();
        panels.forEach(panel => {
            const active = panel.dataset.servicePanel === type;
            panel.hidden = !active;
            panel.querySelectorAll('input, select, textarea, button').forEach(control => {
                control.disabled = !active;
            });
        });
        seatError.hidden = true;
        updatePrice();
        renderSeats();
    }

    seatButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (button.disabled) return;
            const number = Number(button.dataset.seatNumber);
            const needed = requiredSeats();
            if (selectedSeats.has(number)) {
                selectedSeats.delete(number);
            } else {
                if (selectedSeats.size >= needed) {
                    seatError.hidden = false;
                    seatError.textContent = selectedType() === 'touristique'
                        ? `Vous avez indiqué ${needed} membre(s). Retirez un siège ou augmentez le nombre de membres avant d'en choisir un autre.`
                        : 'Une seule place est nécessaire pour ce type de réservation.';
                    return;
                }
                selectedSeats.add(number);
            }
            seatError.hidden = true;
            renderSeats();
        });
    });

    form.addEventListener('change', event => {
        if (event.target.matches('input[name="type_assistance"]')) switchService();
        else {
            updatePrice();
            if (event.target.matches('[name="nombre_membres"]')) renderSeats();
        }
    });
    form.addEventListener('input', event => {
        updatePrice();
        if (event.target.matches('[name="nombre_membres"]')) renderSeats();
    });
    form.addEventListener('submit', event => {
        const memberCount = Number(form.querySelector('[name="nombre_membres"]')?.value || 1);
        if (selectedType() === 'touristique' && (memberCount < 1 || memberCount > 20)) {
            event.preventDefault();
            seatError.hidden = false;
            seatError.textContent = 'Le bus dispose de 20 sièges au maximum. Indiquez un groupe de 1 à 20 membres.';
            seatError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (!validateSeatCount(true)) {
            event.preventDefault();
            seatError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    switchService();
})();
