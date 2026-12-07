(() => {
    const form = document.getElementById('special-reservation-form');
    if (!form) return;

    const rateDelivery = 2;
    const rateTourism = 5;
    const ratePriority = 5;
    const panels = [...form.querySelectorAll('[data-service-panel]')];
    const total = document.getElementById('reservation-total');
    const calculation = document.getElementById('reservation-calculation');

    const money = value => `${Number(value).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} DT`;
    const selectedType = () => form.querySelector('input[name="type_assistance"]:checked')?.value || 'livraison';

    function updatePrice() {
        const type = selectedType();
        let amount = 0;
        let detail = 'Complétez les informations pour calculer le tarif.';

        if (type === 'livraison') {
            const grams = Number(form.querySelector('[name="poids_grammes"]').value || 0);
            if (grams > 0) {
                amount = (grams / 1000) * rateDelivery;
                detail = `${grams.toLocaleString('fr-FR')} g × 2 DT / kg`;
            }
        } else if (type === 'touristique') {
            const stations = form.querySelectorAll('[name="stations_touristiques[]"]:checked').length;
            const members = Number(form.querySelector('[name="nombre_membres"]').value || 0);
            if (stations > 0 && members > 0) {
                amount = stations * members * rateTourism;
                detail = `${stations} station(s) × ${members} membre(s) × 5 DT`;
            }
        } else {
            amount = ratePriority;
            detail = 'Forfait fixe pour un trajet prioritaire.';
        }

        total.textContent = money(amount);
        calculation.textContent = detail;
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
        updatePrice();
    }

    form.addEventListener('change', event => {
        if (event.target.matches('input[name="type_assistance"]')) switchService();
        else updatePrice();
    });
    form.addEventListener('input', updatePrice);
    switchService();
})();
